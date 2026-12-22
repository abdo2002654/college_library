<?php

require_once __DIR__ . "/env.php";
loadProjectEnvironment(dirname(__DIR__));

function configureSecurityRuntime() {
    $environment = strtolower(trim(getenv("APP_ENV") ?: "development"));

    if ($environment === "production") {
        ini_set("display_errors", "0");
        ini_set("log_errors", "1");
    }

    if (session_status() === PHP_SESSION_NONE) {
        $secure = !empty($_SERVER["HTTPS"]) && strtolower($_SERVER["HTTPS"]) !== "off";
        session_set_cookie_params([
            "lifetime" => 0,
            "path" => "/",
            "domain" => "",
            "secure" => $secure,
            "httponly" => true,
            "samesite" => "Lax"
        ]);
        session_start();
    }

    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: geolocation=(), camera=(), microphone=()");
    header(
        "Content-Security-Policy: default-src 'self'; script-src 'self'; " .
        "style-src 'self'; img-src 'self' data:; font-src 'self'; " .
        "form-action 'self'; frame-ancestors 'none'; base-uri 'self'"
    );

    if (!empty($_SERVER["HTTPS"]) && strtolower($_SERVER["HTTPS"]) !== "off") {
        header("Strict-Transport-Security: max-age=31536000; includeSubDomains");
    }
}
