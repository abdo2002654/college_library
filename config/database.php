

<?php

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . "includes" .
    DIRECTORY_SEPARATOR . "env.php";
loadProjectEnvironment(dirname(__DIR__));

$host = trim(getenv("DB_HOST") ?: "localhost");
$port = trim(getenv("DB_PORT") ?: "3306");
$dbname = trim(getenv("DB_NAME") ?: "college_library");
$username = trim(getenv("DB_USER") ?: "root");
$password = getenv("DB_PASSWORD");
$password = $password === false ? "" : $password;

$environment = strtolower(trim(getenv("APP_ENV") ?: "development"));
if ($environment === "production" && ($dbname === "" || $username === "" || $password === "")) {
    throw new RuntimeException("Production database environment variables are incomplete.");
}

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    error_log($e->getMessage());

    if (PHP_SAPI === "cli") {
        fwrite(STDERR, "Database connection failed. Please check the configuration." . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    die("Database connection failed. Please check the configuration.");
}
