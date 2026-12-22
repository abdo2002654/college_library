<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$userId = (int)$_SESSION["user_id"];
$profileStatement = $pdo->prepare("
    SELECT id, username, full_name, email, password_hash
    FROM users
    WHERE id = ?
    LIMIT 1
");
$profileStatement->execute([$userId]);
$profile = $profileStatement->fetch();

if (!$profile) {
    header("Location: logout.php");
    exit;
}

$error = "";
$success = !empty($_SESSION["profile_updated"])
    ? tr("Profile updated successfully.")
    : "";
unset($_SESSION["profile_updated"]);
$formEmail = $profile["email"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";
    $emailInput = $_POST["email"] ?? "";
    $currentPasswordInput = $_POST["current_password"] ?? "";
    $newPasswordInput = $_POST["new_password"] ?? "";
    $confirmPasswordInput = $_POST["confirm_new_password"] ?? "";

    $submittedToken = is_string($submittedToken) ? $submittedToken : "";
    $formEmail = is_string($emailInput) ? trim($emailInput) : "";
    $currentPassword = is_string($currentPasswordInput) ? $currentPasswordInput : "";
    $newPassword = is_string($newPasswordInput) ? $newPasswordInput : "";
    $confirmPassword = is_string($confirmPasswordInput) ? $confirmPasswordInput : "";

    if (!hash_equals($_SESSION["csrf_token"], $submittedToken)) {
        $error = tr("Invalid request. Please refresh the page.");
    } elseif (
        strlen($formEmail) > 150 ||
        !filter_var($formEmail, FILTER_VALIDATE_EMAIL)
    ) {
        $error = tr("Please enter a valid email address.");
    } elseif ($newPassword !== "" && strlen($newPassword) < 8) {
        $error = tr("Password must be at least 8 characters.");
    } elseif ($newPassword !== $confirmPassword) {
        $error = tr("Passwords do not match.");
    } elseif ($formEmail === $profile["email"] && $newPassword === "") {
        $success = tr("There are no profile changes to save.");
    } elseif ($currentPassword === "") {
        $error = tr("Enter your current password to confirm changes.");
    } elseif (!password_verify($currentPassword, $profile["password_hash"])) {
        $error = tr("Your current password is incorrect.");
    } else {
        $duplicateEmailStatement = $pdo->prepare("
            SELECT id
            FROM users
            WHERE email = ? AND id <> ?
            LIMIT 1
        ");
        $duplicateEmailStatement->execute([$formEmail, $userId]);

        if ($duplicateEmailStatement->fetch()) {
            $error = tr("This email address is already in use.");
        } else {
            $passwordHash = $newPassword === ""
                ? $profile["password_hash"]
                : password_hash($newPassword, PASSWORD_DEFAULT);

            try {
                $updateStatement = $pdo->prepare("
                    UPDATE users
                    SET email = ?, password_hash = ?
                    WHERE id = ?
                ");
                $updateStatement->execute([$formEmail, $passwordHash, $userId]);

                if ($newPassword !== "") {
                    session_regenerate_id(true);
                }

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                $_SESSION["profile_updated"] = true;
                header("Location: profile.php");
                exit;
            } catch (PDOException $exception) {
                $isDuplicateEmail = $exception->getCode() === "23000"
                    && isset($exception->errorInfo[1])
                    && (int)$exception->errorInfo[1] === 1062;

                if ($isDuplicateEmail) {
                    $error = tr("This email address is already in use.");
                } else {
                    error_log($exception->getMessage());
                    $error = tr("Could not update your profile. Please try again.");
                }
            }
        }
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= tr("Edit profile") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/profile.css?v=1">
    <script src="../assets/js/app.js?v=2" defer></script>
</head>

<body>
    <a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
    <?php
    $navPrefix = "../";
    $currentPage = "profile";
    require "../includes/navigation.php";
    ?>

    <main id="main-content" class="page-main" tabindex="-1">
        <div class="container">
            <section class="page-heading">
                <h1><?= tr("Edit profile") ?></h1>
                <p><?= tr("Update your email address and password.") ?></p>
            </section>

            <?php if ($error !== ""): ?>
                <div class="message error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($success !== ""): ?>
                <div class="message success" role="status"><?= e($success) ?></div>
            <?php endif; ?>

            <div class="profile-layout">
                <section class="card profile-summary" aria-labelledby="profile-summary-title">
                    <h2 id="profile-summary-title"><?= tr("Account details") ?></h2>
                    <dl>
                        <div>
                            <dt><?= tr("Full name") ?></dt>
                            <dd dir="auto"><?= e($profile["full_name"]) ?></dd>
                        </div>
                        <div>
                            <dt><?= tr("Username") ?></dt>
                            <dd dir="ltr"><?= e($profile["username"]) ?></dd>
                        </div>
                    </dl>
                </section>

                <section class="card" aria-labelledby="profile-settings-title">
                    <h2 id="profile-settings-title"><?= tr("Profile and security") ?></h2>
                    <p class="muted"><?= tr("Enter your current password to confirm changes.") ?></p>

                    <form method="POST" class="profile-form">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">

                        <label for="email"><?= tr("Email address") ?></label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="<?= e($formEmail) ?>"
                               autocomplete="email"
                               maxlength="150"
                               dir="ltr"
                               required>

                        <h3><?= tr("Change password") ?></h3>
                        <p class="muted"><?= tr("Leave the new password fields blank to keep your current password.") ?></p>

                        <label for="current_password"><?= tr("Current password") ?></label>
                        <input type="password"
                               id="current_password"
                               name="current_password"
                               autocomplete="current-password"
                               dir="ltr">

                        <label for="new_password"><?= tr("New password") ?></label>
                        <input type="password"
                               id="new_password"
                               name="new_password"
                               autocomplete="new-password"
                               minlength="8"
                               dir="ltr">

                        <label for="confirm_new_password"><?= tr("Confirm new password") ?></label>
                        <input type="password"
                               id="confirm_new_password"
                               name="confirm_new_password"
                               autocomplete="new-password"
                               minlength="8"
                               dir="ltr">

                        <button type="submit"><?= tr("Save profile") ?></button>
                    </form>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
