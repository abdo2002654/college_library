
<?php
require_once __DIR__ . "/security.php";
configureSecurityRuntime();

require_once __DIR__ . "/language.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

function currentUserIsAdmin() {
    return ($_SESSION["role"] ?? "") === "admin";
}

function requireAdmin() {
    if (!currentUserIsAdmin()) {
        http_response_code(403);
        exit("Forbidden");
    }
}
