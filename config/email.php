<?php

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . "includes" .
    DIRECTORY_SEPARATOR . "env.php";
loadProjectEnvironment(dirname(__DIR__));

$mailerSourceDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . "vendor" .
    DIRECTORY_SEPARATOR . "phpmailer" . DIRECTORY_SEPARATOR . "phpmailer" .
    DIRECTORY_SEPARATOR . "src";
require_once $mailerSourceDirectory . DIRECTORY_SEPARATOR . "Exception.php";
require_once $mailerSourceDirectory . DIRECTORY_SEPARATOR . "PHPMailer.php";
require_once $mailerSourceDirectory . DIRECTORY_SEPARATOR . "SMTP.php";

use PHPMailer\PHPMailer\PHPMailer;

function requiredMailEnvironmentVariable($name, $trim = true) {
    $value = getenv($name);

    if ($value === false || trim($value) === "") {
        throw new RuntimeException("Required mail setting is missing: " . $name);
    }

    return $trim ? trim($value) : $value;
}

function getDueReminderMailSettings() {
    $encryption = strtolower(trim(getenv("MAIL_ENCRYPTION") ?: "tls"));
    if (!in_array($encryption, ["tls", "ssl"], true)) {
        throw new RuntimeException("MAIL_ENCRYPTION must be either tls or ssl.");
    }

    $portValue = getenv("MAIL_PORT");
    $port = $portValue === false || trim($portValue) === ""
        ? ($encryption === "ssl" ? 465 : 587)
        : filter_var($portValue, FILTER_VALIDATE_INT);

    if ($port === false || $port < 1 || $port > 65535) {
        throw new RuntimeException("MAIL_PORT must be a valid TCP port.");
    }

    $fromAddress = requiredMailEnvironmentVariable("MAIL_FROM_ADDRESS");
    if (!filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException("MAIL_FROM_ADDRESS must be a valid email address.");
    }

    return [
        "host" => requiredMailEnvironmentVariable("MAIL_HOST"),
        "port" => $port,
        "encryption" => $encryption,
        "username" => requiredMailEnvironmentVariable("MAIL_USERNAME"),
        "password" => requiredMailEnvironmentVariable("MAIL_PASSWORD", false),
        "from_address" => $fromAddress,
        "from_name" => trim(getenv("MAIL_FROM_NAME") ?: "College Library")
    ];
}

function createDueReminderMailer($settings) {
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $settings["host"];
    $mailer->Port = $settings["port"];
    $mailer->SMTPAuth = true;
    $mailer->Username = $settings["username"];
    $mailer->Password = $settings["password"];
    $mailer->SMTPSecure = $settings["encryption"] === "ssl"
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Timeout = 15;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->isHTML(false);
    $mailer->setFrom($settings["from_address"], $settings["from_name"]);

    return $mailer;
}
