<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";
require_once "../includes/table_tools.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";
$action = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = tr("Invalid request. Please refresh the page.");

    } else {
        $action = $_POST["action"] ?? "";

        if ($action === "delete") {
            $id = (int)($_POST["category_id"] ?? 0);

            if ($id < 1) {
                $error = tr("Invalid category.");
            } else {
                try {
                    // Do not delete a category that is assigned to any book.
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM books
                        WHERE category_id = ?
                    ");
                    $stmt->execute([$id]);
                    $bookCount = (int)$stmt->fetchColumn();

                    if ($bookCount > 0) {
                        $error = tr("Cannot delete this category because books are assigned to it.");
                    } else {
                        $stmt = $pdo->prepare("
                            DELETE FROM categories
                            WHERE id = ?
                        ");
                        $stmt->execute([$id]);

                        if ($stmt->rowCount() > 0) {
                            header("Location: manage_categories.php?deleted=1");
                            exit;
                        } else {
                            $error = tr("Category not found.");
                        }
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $error = tr("Could not delete category.");
                }
            }

        } elseif ($action === "add" || $action === "update") {
            $categoryName = trim($_POST["category_name"] ?? "");

            if ($categoryName === "") {
                $error = tr("Category name is required.");

            } elseif ($action === "add") {

                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO categories (category_name)
                        VALUES (?)
                    ");

                    $stmt->execute([$categoryName]);

                    header("Location: manage_categories.php?added=1");
                    exit;

                } catch (PDOException $exception) {
                    if ($exception->getCode() === "23000") {
                        $error = tr("This category already exists.");
                    } else {
                        error_log($exception->getMessage());
                        $error = tr("Could not add category.");
                    }
                }

            } elseif ($action === "update") {
                $id = (int)($_POST["category_id"] ?? 0);

                if ($id < 1) {
                    $error = tr("Invalid category.");
                } else {
                    try {
                        $stmt = $pdo->prepare("
                            UPDATE categories
                            SET category_name = ?
                            WHERE id = ?
                        ");

                        $stmt->execute([$categoryName, $id]);

                        if ($stmt->rowCount() > 0) {
                            header("Location: manage_categories.php?updated=1");
                            exit;
                        }

                        // A zero row count can also mean the name was unchanged.
                        $check = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
                        $check->execute([$id]);

                        if ($check->fetch()) {
                            header("Location: manage_categories.php?updated=1");
                            exit;
                        } else {
                            $error = tr("Category not found.");
                        }

                    } catch (PDOException $exception) {
                        if ($exception->getCode() === "23000") {
                            $error = tr("Another category already has this name.");
                        } else {
                            error_log($exception->getMessage());
                            $error = tr("Could not update category.");
                        }
                    }
                }
            }
        }
    }
}

// Success messages
if (isset($_GET["added"])) {
    $success = tr("Category added successfully!");
} elseif (isset($_GET["updated"])) {
    $success = tr("Category updated successfully!");
} elseif (isset($_GET["deleted"])) {
    $success = tr("Category deleted successfully!");
}

// Retrieve category for editing
$editCategory = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];

    $stmt = $pdo->prepare("
        SELECT * FROM categories WHERE id = ?
    ");

    $stmt->execute([$id]);
    $editCategory = $stmt->fetch();
}

// Search and paginate categories
$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim($searchInput) : "";
$where = "";
$params = [];

if ($search !== "") {
    $where = "WHERE c.category_name LIKE ?";
    $params = ["%$search%"];
}

$countStatement = $pdo->prepare("
    SELECT COUNT(DISTINCT c.id)
    FROM categories c
    LEFT JOIN books b ON b.category_id = c.id
    $where
");
$countStatement->execute($params);
$totalCategories = (int)$countStatement->fetchColumn();
$pageInfo = libraryTablePageInfo($totalCategories, 12);
$paginationQuery = $search === "" ? [] : ["q" => $search];

$stmt = $pdo->prepare("
    SELECT
        c.id,
        c.category_name,
        COUNT(b.id) AS book_count
    FROM categories c
    LEFT JOIN books b ON b.category_id = c.id
    $where
    GROUP BY c.id, c.category_name
    ORDER BY c.category_name
    LIMIT " . (int)$pageInfo["per_page"] . " OFFSET " . (int)$pageInfo["offset"]);
$stmt->execute($params);

$categories = $stmt->fetchAll();
$categoryModalOpen = is_array($editCategory) ||
    ($error !== "" && in_array($action, ["add", "update"], true));
$categoryFormData = is_array($editCategory) ? $editCategory : null;
$categoryFormAction = $editCategory ? "update" : "add";

if ($error !== "" && in_array($action, ["add", "update"], true)) {
    $categoryFormAction = $action;
    $categoryFormData = [
        "id" => $_POST["category_id"] ?? "",
        "category_name" => $_POST["category_name"] ?? ""
    ];
}

?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title><?= tr("Manage categories") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/manage_categories.css?v=3">
    <script src="../assets/js/app.js?v=2" defer></script>
    <script src="../assets/js/manage_categories.js?v=1" defer></script>
</head>

<body>
    <a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
    <?php
    $navPrefix = "../";
    $currentPage = "categories";
    require "../includes/navigation.php";
    ?>
<main id="main-content" class="page-main" tabindex="-1">
<div class="container">

    <div class="card">
        <div class="page-heading">
            <h1><?= tr("Manage categories") ?></h1>
            <p><?= tr("Organize books into categories for easier catalog browsing.") ?></p>
        </div>

        <?php if ($error !== "" && !$categoryModalOpen): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="message success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <button type="button" id="open-category-dialog"><?= tr("Add category") ?></button>
    </div>

    <dialog id="category-dialog"
            class="category-dialog"
            data-reopen="<?= $categoryModalOpen ? "true" : "false" ?>"
            data-action="<?= e($categoryFormAction) ?>"
            data-add-title="<?= e(tr("Add category")) ?>"
            data-edit-title="<?= e(tr("Edit category")) ?>"
            data-add-button="<?= e(tr("Add category")) ?>"
            data-save-button="<?= e(tr("Save changes")) ?>"
            aria-labelledby="category-dialog-title">
        <div class="dialog-header">
            <h2 id="category-dialog-title">
                <?= tr($categoryFormAction === "update" ? "Edit category" : "Add category") ?>
            </h2>
            <button type="button" class="modal-close" id="close-category-dialog"
                    aria-label="<?= htmlspecialchars(tr("Close category form"), ENT_QUOTES, "UTF-8") ?>">&times;</button>
        </div>

        <?php if ($categoryModalOpen && $error !== ""): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" id="category-action" value="<?= e($categoryFormAction) ?>">
            <input type="hidden" name="category_id" id="category-id"
                   value="<?= e($categoryFormData["id"] ?? "") ?>">

            <label for="category-name"><?= tr("Category name") ?></label>
            <input type="text" id="category-name" name="category_name"
                   value="<?= e($categoryFormData["category_name"] ?? "") ?>"
                   autocomplete="off" dir="auto" required>

            <div class="dialog-actions">
                <button type="button" class="secondary" id="cancel-category-dialog"><?= tr("Cancel") ?></button>
                <button type="submit" id="save-category-button">
                    <?= tr($categoryFormAction === "update" ? "Save changes" : "Add category") ?>
                </button>
            </div>
        </form>
    </dialog>

    <div class="card">

        <div class="section-heading">
            <div>
                <h2><?= tr("Existing categories") ?></h2>
                <p class="muted"><?= tr("Search and update the library’s category list.") ?></p>
            </div>
        </div>

        <form method="GET" class="search-form table-controls">
            <label class="visually-hidden" for="category-search"><?= tr("Search categories") ?></label>
            <input type="search" id="category-search" name="q"
                   placeholder="<?= htmlspecialchars(tr("Search category names…"), ENT_QUOTES, "UTF-8") ?>"
                   autocomplete="off"
                   dir="auto"
                   value="<?= e($search) ?>">
            <button type="submit"><?= tr("Search") ?></button>
            <a class="button" href="manage_categories.php"><?= tr("Clear") ?></a>
        </form>

        <p class="table-count">
            <?php if ($pageInfo["total_rows"] > 0): ?>
                <?= tr(
                    "Showing %s–%s of %s",
                    formatLocaleNumber($pageInfo["first_row"]),
                    formatLocaleNumber($pageInfo["last_row"]),
                    formatLocaleNumber($pageInfo["total_rows"])
                ) ?> <?= tr("categories") ?>
            <?php else: ?>
                <?= tr("%s categories found", formatLocaleNumber(0)) ?>
            <?php endif; ?>
        </p>

        <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Library categories"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
        <table>
            <caption class="visually-hidden"><?= tr("Library categories and their book counts") ?></caption>
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col"><?= tr("Category name") ?></th>
                    <th scope="col"><?= tr("Books") ?></th>
                    <th scope="col"><?= tr("Action") ?></th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($categories as $category): ?>

                    <tr>
                        <td><?= e($category["id"]) ?></td>

                        <td dir="auto"><?= e($category["category_name"]) ?></td>

                        <td><?= formatLocaleNumber($category["book_count"]) ?></td>

                        <td>
                            <button type="button" class="button edit edit-category-button"
                                    data-category-id="<?= e($category["id"]) ?>"
                                    data-category-name="<?= e($category["category_name"]) ?>">
                                <?= tr("Edit") ?>
                            </button>

                            <?php if ((int)$category["book_count"] === 0): ?>
                                <form method="POST"
                                      class="action-form"
                                      onsubmit="return confirm(<?= htmlspecialchars(json_encode(tr("Are you sure you want to delete this category?"), JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>);">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e($_SESSION["csrf_token"]) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="delete">

                                    <input type="hidden"
                                           name="category_id"
                                           value="<?= e($category["id"]) ?>">

                                    <button type="submit" class="delete">
                                        <?= tr("Delete") ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (count($categories) === 0): ?>
                    <tr>
                        <td colspan="4"><?= tr("No categories found.") ?></td>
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
