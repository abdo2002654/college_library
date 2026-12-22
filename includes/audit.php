<?php

function writeAuditLog(PDO $pdo, $action, $details = null) {
    $statement = $pdo->prepare("
        INSERT INTO audit_log (user_id, action, details, ip_address)
        VALUES (?, ?, ?, ?)
    ");
    $statement->execute([
        isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null,
        (string)$action,
        $details === null ? null : (string)$details,
        $_SERVER["REMOTE_ADDR"] ?? null
    ]);
}
