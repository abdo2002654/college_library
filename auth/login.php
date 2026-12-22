
<?php
require_once "../includes/security.php";
configureSecurityRuntime();

require_once "../includes/language.php";
require_once "../config/database.php";
require_once "../includes/audit.php";

// Generate a CSRF token for the login form
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = tr("Invalid request. Please refresh the page.");
    } else {
        $clientIp = $_SERVER["REMOTE_ADDR"] ?? "unknown";
        $attemptStatement = $pdo->prepare("
            SELECT COUNT(*)
            FROM login_attempts
            WHERE ip_address = ?
              AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        $attemptStatement->execute([$clientIp]);
        $recentAttempts = (int)$attemptStatement->fetchColumn();

        if ($recentAttempts >= 5) {
            $error = tr("Too many sign-in attempts. Please try again later.");
        } else {
        $stmt = $pdo->prepare(
            "SELECT id, username, full_name, password_hash, role
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["role"] = $user["role"] ?? "librarian";
            $clearStatement = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ?");
            $clearStatement->execute([$clientIp]);
            writeAuditLog($pdo, "login.success", "User signed in.");

            header("Location: ../index.php");
            exit;
        } else {
            $attemptStatement = $pdo->prepare("
                INSERT INTO login_attempts (username, ip_address)
                VALUES (?, ?)
            ");
            $attemptStatement->execute([$username, $clientIp]);
            writeAuditLog($pdo, "login.failed", "Invalid credentials.");
            $error = tr("Incorrect username or password.");
        }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="<?= htmlspecialchars(tr("Use your librarian account to continue."), ENT_QUOTES, "UTF-8") ?>">
    <title><?= tr("Staff sign in") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/login.css?v=4">
</head>

<body class="login-page">
<a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>

<main id="main-content" class="login-container" tabindex="-1">
    <div class="login-toolbar">
        <button class="theme-toggle" type="button"
                data-theme-toggle
                data-dark-label="<?= htmlspecialchars(tr("Switch to dark mode"), ENT_QUOTES, "UTF-8") ?>"
                data-light-label="<?= htmlspecialchars(tr("Switch to light mode"), ENT_QUOTES, "UTF-8") ?>"
                aria-label="<?= htmlspecialchars(tr("Switch to dark mode"), ENT_QUOTES, "UTF-8") ?>"
                title="<?= htmlspecialchars(tr("Switch to dark mode"), ENT_QUOTES, "UTF-8") ?>" aria-pressed="false">
            <svg class="theme-icon-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.985 12.486A9 9 0 1 1 11.514 3.015a7 7 0 0 0 9.471 9.471z"></path></svg>
            <svg class="theme-icon-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
        </button>
        <a class="language-switcher"
           href="<?= htmlspecialchars(languageToggleUrl(languageToggleTarget()), ENT_QUOTES, "UTF-8") ?>"
           lang="<?= languageToggleTarget() ?>"
           hreflang="<?= languageToggleTarget() ?>"
           aria-label="<?= htmlspecialchars(languageToggleLabel(), ENT_QUOTES, "UTF-8") ?>"><?= languageToggleText() ?></a>
    </div>
    <div class="login-brand" aria-hidden="true">
        <span class="brand-mark">CL</span>
        <span><?= tr("College Library") ?></span>
    </div>

    <?php if (isset($_GET["setup"])): ?>
        <p class="message success" role="status"><?= tr("Administrator account created successfully. Please sign in.") ?></p>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <p class="message error" role="alert">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <h1><?= tr("Sign in") ?></h1>
    <p class="login-intro"><?= tr("Use your librarian account to continue.") ?></p>

    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
        >

        <label for="username"><?= tr("Username") ?></label>
        <input type="text" id="username" name="username" autocomplete="username" dir="ltr" required>

        <label for="password"><?= tr("Password") ?></label>
        <input type="password" id="password" name="password" autocomplete="current-password" dir="ltr" required>

        <button type="submit"><?= tr("Sign in") ?></button>
    </form>
</main>

</body>
</html>
