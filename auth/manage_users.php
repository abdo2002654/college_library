
<?php
require_once "../includes/auth_check.php";
requireAdmin();
require_once "../config/database.php";
require_once "../includes/table_tools.php";
require_once "../includes/audit.php";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

if (isset($_GET["created"])) {
    $success = tr("Librarian account created successfully!");
}

// Create a new librarian account
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST["full_name"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = tr("Invalid request. Please refresh the page.");

    } elseif (
        $fullName === "" ||
        $username === "" ||
        $email === "" ||
        $password === ""
    ) {
        $error = tr("Please complete all fields.");

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = tr("Please enter a valid email address.");

    } elseif (strlen($password) < 8) {
        $error = tr("Password must be at least 8 characters.");

    } elseif ($password !== $confirmPassword) {
        $error = tr("Passwords do not match.");

    } else {
        // Check for existing username or email
        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE username = ? OR email = ?
            LIMIT 1
        ");

        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            $error = tr("Username or email already exists.");

        } else {
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {
                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (username, full_name, email, password_hash, created_by)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $username,
                    $fullName,
                    $email,
                    $passwordHash,
                    $_SESSION["user_id"]
                ]);
                writeAuditLog($pdo, "librarian.created", "Created librarian account: " . $username);

                header("Location: manage_users.php?created=1");
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $error = tr("Could not create the account. Please try again.");
            }
        }
    }
}

// Retrieve librarian accounts
$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim($searchInput) : "";
$where = "";
$params = [];

if ($search !== "") {
    $where = "
        WHERE u.full_name LIKE ?
           OR u.username LIKE ?
           OR u.email LIKE ?
           OR creator.full_name LIKE ?
    ";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

$countStatement = $pdo->prepare("
    SELECT COUNT(DISTINCT u.id)
    FROM users u
    LEFT JOIN users creator ON u.created_by = creator.id
    $where
");
$countStatement->execute($params);
$totalLibrarians = (int)$countStatement->fetchColumn();
$pageInfo = libraryTablePageInfo($totalLibrarians, 12);
$paginationQuery = $search === "" ? [] : ["q" => $search];

$stmt = $pdo->prepare("
    SELECT
        u.id,
        u.full_name,
        u.username,
        u.email,
        u.created_at,
        creator.full_name AS creator_name
    FROM users u
    LEFT JOIN users creator ON u.created_by = creator.id
    $where
    ORDER BY u.id DESC
    LIMIT " . (int)$pageInfo["per_page"] . " OFFSET " . (int)$pageInfo["offset"]);
$stmt->execute($params);

$librarians = $stmt->fetchAll();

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

    <title><?= tr("Manage librarians") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/manage_users.css?v=2">
    <script src="../assets/js/app.js?v=2" defer></script>
    <script src="../assets/js/manage_users.js" defer></script>
</head>

<body>
    <a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
    <?php
    $navPrefix = "../";
    $currentPage = "librarians";
    require "../includes/navigation.php";
    ?>
<main id="main-content" class="page-main" tabindex="-1">
<div class="container">

    <div class="card">
        <div class="page-heading">
            <h1><?= tr("Manage librarians") ?></h1>
            <p><?= tr("Create staff accounts and review registered librarians.") ?></p>
        </div>

        <?php if ($success !== ""): ?>
            <div class="message success" role="status">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <button type="button" id="open-create-librarian-dialog">
            <?= tr("Create librarian account") ?>
        </button>
    </div>

    <dialog id="create-librarian-dialog"
            class="librarian-dialog"
            data-reopen="<?= $error !== "" ? "true" : "false" ?>"
            aria-labelledby="create-librarian-title">
        <div class="dialog-header">
            <h2 id="create-librarian-title"><?= tr("Create librarian account") ?></h2>
            <button type="button"
                    class="modal-close"
                    id="close-create-librarian-dialog"
                    aria-label="<?= htmlspecialchars(tr("Close create librarian form"), ENT_QUOTES, "UTF-8") ?>">&times;</button>
        </div>

        <?php if ($error !== ""): ?>
            <div class="message error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION["csrf_token"]) ?>"
            >

            <label for="full_name"><?= tr("Full name") ?></label>
            <input type="text" id="full_name" name="full_name" autocomplete="name"
                   value="<?= e($_POST["full_name"] ?? "") ?>" dir="auto" required>

            <label for="username"><?= tr("Username") ?></label>
            <input type="text" id="username" name="username" autocomplete="username"
                   value="<?= e($_POST["username"] ?? "") ?>" dir="ltr" required>

            <label for="email"><?= tr("Email address") ?></label>
            <input type="email" id="email" name="email" autocomplete="email"
                   value="<?= e($_POST["email"] ?? "") ?>" dir="ltr" required>

            <label for="password"><?= tr("Password") ?></label>
            <input type="password" id="password" name="password"
                   autocomplete="new-password" minlength="8" dir="ltr" required>

            <label for="confirm_password"><?= tr("Confirm password") ?></label>
            <input type="password" id="confirm_password" name="confirm_password"
                   autocomplete="new-password" minlength="8" dir="ltr" required>

            <div class="dialog-actions">
                <button type="button"
                        class="secondary"
                        id="cancel-create-librarian-dialog">
                    <?= tr("Cancel") ?>
                </button>
                <button type="submit"><?= tr("Create account") ?></button>
            </div>

        </form>
    </dialog>

    <div class="card">
        <div class="section-heading">
            <div>
                <h2><?= tr("Registered librarians") ?></h2>
                <p class="muted"><?= tr("Search account details and account creators.") ?></p>
            </div>
        </div>

        <form method="GET" class="search-form table-controls">
            <label class="visually-hidden" for="librarian-search"><?= tr("Search librarians") ?></label>
            <input type="search" id="librarian-search" name="q"
                   placeholder="<?= htmlspecialchars(tr("Search name, username or email…"), ENT_QUOTES, "UTF-8") ?>"
                   autocomplete="off"
                   dir="auto"
                   value="<?= e($search) ?>">
            <button type="submit"><?= tr("Search") ?></button>
            <a class="button" href="manage_users.php"><?= tr("Clear") ?></a>
        </form>

        <p class="table-count">
            <?php if ($pageInfo["total_rows"] > 0): ?>
                <?= tr(
                    "Showing %s–%s of %s",
                    formatLocaleNumber($pageInfo["first_row"]),
                    formatLocaleNumber($pageInfo["last_row"]),
                    formatLocaleNumber($pageInfo["total_rows"])
                ) ?> <?= tr("librarians") ?>
            <?php else: ?>
                <?= tr("%s librarians found", formatLocaleNumber(0)) ?>
            <?php endif; ?>
        </p>

        <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Registered librarians"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
            <table>
                <caption class="visually-hidden"><?= tr("Registered librarian accounts and account creators") ?></caption>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col"><?= tr("Full name") ?></th>
                        <th scope="col"><?= tr("Username") ?></th>
                        <th scope="col"><?= tr("Email") ?></th>
                        <th scope="col"><?= tr("Created by") ?></th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($librarians) > 0): ?>

                        <?php foreach ($librarians as $librarian): ?>
                            <tr>
                                <td><?= e($librarian["id"]) ?></td>
                                <td dir="auto"><?= e($librarian["full_name"]) ?></td>
                                <td dir="ltr"><?= e($librarian["username"]) ?></td>
                                <td dir="ltr"><?= e($librarian["email"]) ?></td>
                                <td>
                                    <span dir="auto"><?= e($librarian["creator_name"] ?? tr("Initial Administrator")) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty-state">
                                <?= $search === ""
                                    ? tr("No librarian accounts found.")
                                    : tr("No librarians match your search.") ?>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php renderLibraryPagination($pageInfo, $paginationQuery); ?>
    </div>

</div>
</main>

</body>
</html>
