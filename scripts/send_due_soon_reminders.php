<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

$projectRoot = dirname(__DIR__);
require_once $projectRoot . DIRECTORY_SEPARATOR . "includes" .
    DIRECTORY_SEPARATOR . "env.php";
loadProjectEnvironment($projectRoot);
$lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR .
    "college-library-reminders-" . hash("sha256", $projectRoot) . ".lock";
$lockHandle = fopen($lockPath, "c");

if ($lockHandle === false) {
    fwrite(STDERR, "Could not open the due-reminder lock file." . PHP_EOL);
    exit(1);
}

if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
    fclose($lockHandle);
    fwrite(STDOUT, "A due-reminder task is already running." . PHP_EOL);
    exit(0);
}

$exitCode = 0;

try {
    require_once $projectRoot . DIRECTORY_SEPARATOR . "config" . DIRECTORY_SEPARATOR . "database.php";
    require_once $projectRoot . DIRECTORY_SEPARATOR . "includes" . DIRECTORY_SEPARATOR . "due_reminders.php";

    if (in_array("--dry-run", $argv, true)) {
        $eligible = findDueSoonReminders($pdo);
        fwrite(STDOUT, count($eligible) . " reminder(s) are eligible; none were sent." . PHP_EOL);
    } else {
        require_once $projectRoot . DIRECTORY_SEPARATOR . "config" .
            DIRECTORY_SEPARATOR . "email.php";

        $settings = getDueReminderMailSettings();
        $counts = sendDueSoonReminders(
            $pdo,
            static function ($borrowing) use ($settings) {
                $mailer = createDueReminderMailer($settings);
                $mailer->addAddress(
                    $borrowing["student_email"],
                    $borrowing["student_name"]
                );
                $email = buildDueReminderEmail($borrowing);
                $mailer->Subject = $email["subject"];
                $mailer->Body = $email["body"];

                $mailer->send();
            }
        );

        fwrite(
            STDOUT,
            sprintf(
                "Due reminders: %d sent, %d failed, %d skipped." . PHP_EOL,
                $counts["sent"],
                $counts["failed"],
                $counts["skipped"]
            )
        );

        if ($counts["failed"] > 0) {
            $exitCode = 1;
        }
    }
} catch (Throwable $exception) {
    error_log("Due-reminder task failed: " . $exception->getMessage());
    fwrite(STDERR, "Due-reminder task failed: " . $exception->getMessage() . PHP_EOL);
    $exitCode = 1;
} finally {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}

exit($exitCode);
