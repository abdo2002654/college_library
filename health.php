<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

$checks = [];
$healthy = true;

try {
    require_once __DIR__ . "/config/database.php";
    $pdo->query("SELECT 1");
    $checks["database"] = "ok";
} catch (Throwable $exception) {
    $checks["database"] = "unavailable";
    $healthy = false;
}

http_response_code($healthy ? 200 : 503);
echo json_encode([
    "status" => $healthy ? "ok" : "unhealthy",
    "checks" => $checks
], JSON_UNESCAPED_SLASHES);
