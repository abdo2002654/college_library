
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
$modalToOpen = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = tr("Invalid request. Please refresh the page.");

    } else {
        try {

            // Add a book
            if ($action === "add") {

                $title = trim($_POST["title"] ?? "");
                $author = trim($_POST["author"] ?? "");
                $isbn = trim($_POST["isbn"] ?? "");
                $isbn = $isbn === "" ? null : $isbn;
                $categoryId = (int)($_POST["category_id"] ?? 0);
                $totalCopies = filter_var(
                    $_POST["total_copies"] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($title === "" || $author === "" ||
                    $categoryId < 1 || $totalCopies === false ||
                    $totalCopies < 1) {

                    $error = tr("Please enter valid book information.");

                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO books
                        (title, author, isbn, category_id, total_copies)
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $title,
                        $author,
                        $isbn,
                        $categoryId,
                        $totalCopies
                    ]);

                    header("Location: manage_books.php?added=1");
                    exit;
                }
            }

            // Update a book
            elseif ($action === "update") {

                $id = (int)($_POST["book_id"] ?? 0);
                $title = trim($_POST["title"] ?? "");
                $author = trim($_POST["author"] ?? "");
                $isbn = trim($_POST["isbn"] ?? "");
                $isbn = $isbn === "" ? null : $isbn;
                $categoryId = (int)($_POST["category_id"] ?? 0);
                $totalCopies = filter_var(
                    $_POST["total_copies"] ?? null,
                    FILTER_VALIDATE_INT
                );

                if ($id < 1 || $title === "" || $author === "" ||
                    $categoryId < 1 || $totalCopies === false ||
                    $totalCopies < 1) {

                    $error = tr("Please enter valid book information.");

                } else {
                    // Count copies currently borrowed
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM borrowings
                        WHERE book_id = ? AND status = 'borrowed'
                    ");

                    $stmt->execute([$id]);
                    $borrowedCopies = (int)$stmt->fetchColumn();

                    if ($totalCopies < $borrowedCopies) {
                        $error = tr("Total copies cannot be less than the number currently borrowed.");

                    } else {
                        $stmt = $pdo->prepare("
                            UPDATE books
                            SET title = ?, author = ?, isbn = ?,
                                category_id = ?, total_copies = ?
                            WHERE id = ? AND is_active = 1
                        ");

                        $stmt->execute([
                            $title,
                            $author,
                            $isbn,
                            $categoryId,
                            $totalCopies,
                            $id
                        ]);

                        header("Location: manage_books.php?updated=1");
                        exit;
                    }
                }
            }

            // Archive a book
            elseif ($action === "archive") {

                $id = (int)($_POST["book_id"] ?? 0);

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM borrowings
                    WHERE book_id = ? AND status = 'borrowed'
                ");

                $stmt->execute([$id]);
                $borrowedCopies = (int)$stmt->fetchColumn();

                if ($id < 1) {
                    $error = tr("Invalid book.");

                } elseif ($borrowedCopies > 0) {
                    $error = tr("You cannot archive a book while copies are borrowed.");

                } else {
                    $stmt = $pdo->prepare("
                        UPDATE books
                        SET is_active = 0
                        WHERE id = ?
                    ");

                    $stmt->execute([$id]);

                    header("Location: manage_books.php?archived=1");
                    exit;
                }
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());

            if ($e->getCode() === "23000") {
                $error = tr("This ISBN may already exist, or the selected category is invalid.");
            } else {
                $error = tr("Something went wrong. Please try again.");
            }
        }

    }

    if ($error !== "" && ($action === "add" || $action === "update")) {
        $modalToOpen = $action;
    }
}

// Display success messages
if (isset($_GET["added"])) {
    $success = tr("Book added successfully!");
} elseif (isset($_GET["updated"])) {
    $success = tr("Book updated successfully!");
} elseif (isset($_GET["archived"])) {
    $success = tr("Book archived successfully!");
}

// Get categories
$categories = $pdo->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();

// Get book to edit
$editBook = null;

if (isset($_GET["edit"])) {
    $editId = (int)$_GET["edit"];

    $stmt = $pdo->prepare("
        SELECT *
        FROM books
        WHERE id = ? AND is_active = 1
    ");

    $stmt->execute([$editId]);
    $editBook = $stmt->fetch();
}

$editFormData = $editBook;
if ($action === "update" && $error !== "") {
    $editFormData = [
        "id" => $_POST["book_id"] ?? "",
        "title" => $_POST["title"] ?? "",
        "author" => $_POST["author"] ?? "",
        "isbn" => $_POST["isbn"] ?? "",
        "category_id" => $_POST["category_id"] ?? "",
        "total_copies" => $_POST["total_copies"] ?? ""
    ];
}

// Search books
$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim($searchInput) : "";
$requestedCategory = $_GET["category"] ?? "";
$categoryFilter = is_scalar($requestedCategory)
    ? (int)$requestedCategory
    : 0;

$where = "WHERE b.is_active = 1";
$params = [];

if ($search !== "") {
    $where .= "
        AND (
            b.title LIKE ?
            OR b.author LIKE ?
            OR b.isbn LIKE ?
            OR c.category_name LIKE ?
        )
    ";

    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

if ($categoryFilter > 0) {
    $where .= " AND b.category_id = ?";
    $params[] = $categoryFilter;
}

$countStatement = $pdo->prepare("
    SELECT COUNT(*)
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    $where
");
$countStatement->execute($params);
$totalBooks = (int)$countStatement->fetchColumn();
$pageInfo = libraryTablePageInfo($totalBooks, 12);
$paginationQuery = [];

if ($search !== "") {
    $paginationQuery["q"] = $search;
}
if ($categoryFilter > 0) {
    $paginationQuery["category"] = $categoryFilter;
}

$sql = "
    SELECT
        b.id,
        b.title,
        b.author,
        b.isbn,
        b.category_id,
        b.total_copies,
        c.category_name,
        (
            SELECT COUNT(*)
            FROM borrowings br
            WHERE br.book_id = b.id
            AND br.status = 'borrowed'
        ) AS borrowed_copies
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.id
    $where
";
$sql .= " ORDER BY b.id DESC LIMIT " . (int)$pageInfo["per_page"]
    . " OFFSET " . (int)$pageInfo["offset"];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title><?= tr("Manage books") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/manage_books.css?v=2">
    <script src="../assets/js/app.js?v=2" defer></script>
    <script src="../assets/js/manage_books.js?v=3" defer></script>
</head>

<body>
    <a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
    <?php
    $navPrefix = "../";
    $currentPage = "books";
    require "../includes/navigation.php";
    ?>
<main id="main-content" class="page-main" tabindex="-1">
<div class="container">

    <div class="card">
        <div class="page-heading">
            <h1><?= tr("Manage books") ?></h1>
            <p><?= tr("Add titles, update copy counts, search the catalog, and archive books.") ?></p>
        </div>

        <?php if ($error !== "" && $modalToOpen === ""): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="message success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <button type="button" id="open-add-book-dialog"><?= tr("Add New Book") ?></button>
    </div>

    <dialog id="add-book-dialog"
            class="book-dialog"
            data-reopen="<?= $modalToOpen === "add" ? "true" : "false" ?>"
            aria-labelledby="add-book-title">
        <div class="dialog-header">
            <h2 id="add-book-title"><?= tr("Add new book") ?></h2>
            <button type="button"
                    class="modal-close"
                    id="close-add-book-dialog"
                    aria-label="<?= htmlspecialchars(tr("Close add book form"), ENT_QUOTES, "UTF-8") ?>">&times;</button>
        </div>

        <?php if ($modalToOpen === "add"): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="action" value="add">

            <label for="add-book-title-input"><?= tr("Book title") ?></label>
            <input type="text" id="add-book-title-input" name="title" required
                   autocomplete="off"
                   value="<?= $modalToOpen === "add" ? e($_POST["title"] ?? "") : "" ?>"
                   dir="auto">

            <label for="add-book-author"><?= tr("Author") ?></label>
            <input type="text" id="add-book-author" name="author" required
                   autocomplete="off"
                   value="<?= $modalToOpen === "add" ? e($_POST["author"] ?? "") : "" ?>"
                   dir="auto">

            <label for="add-book-isbn"><?= tr("ISBN") ?></label>
            <input type="text" id="add-book-isbn" name="isbn" autocomplete="off"
                   value="<?= $modalToOpen === "add" ? e($_POST["isbn"] ?? "") : "" ?>"
                   dir="ltr">

            <label for="add-book-category"><?= tr("Category") ?></label>
            <select id="add-book-category" name="category_id" required>
                <option value=""><?= tr("Select a category") ?></option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= e($category["id"]) ?>"
                        dir="auto"
                        <?= $modalToOpen === "add" &&
                            (int)($_POST["category_id"] ?? 0) === (int)$category["id"]
                            ? "selected" : "" ?>
                    >
                        <?= e($category["category_name"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="add-book-total-copies"><?= tr("Total physical copies") ?></label>
            <input type="number" id="add-book-total-copies" name="total_copies"
                   min="1" autocomplete="off" required
                   value="<?= $modalToOpen === "add" ? e($_POST["total_copies"] ?? 1) : 1 ?>">

            <div class="dialog-actions">
                <button type="button" class="secondary" id="cancel-add-book-dialog">
                    <?= tr("Cancel") ?>
                </button>
                <button type="submit"><?= tr("Add book") ?></button>
            </div>
        </form>
    </dialog>

    <dialog id="edit-book-dialog"
            class="book-dialog"
            data-reopen="<?= $modalToOpen === "update" || $editBook ? "true" : "false" ?>"
            aria-labelledby="edit-book-title">
        <div class="dialog-header">
            <h2 id="edit-book-title"><?= tr("Edit book") ?></h2>
            <button type="button"
                    class="modal-close"
                    id="close-edit-book-dialog"
                    aria-label="<?= htmlspecialchars(tr("Close edit book form"), ENT_QUOTES, "UTF-8") ?>">&times;</button>
        </div>

        <?php if ($modalToOpen === "update"): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="book_id" id="edit-book-id"
                   value="<?= e($editFormData["id"] ?? "") ?>">

            <label for="edit-book-title-input"><?= tr("Book title") ?></label>
            <input type="text" id="edit-book-title-input" name="title" required
                   autocomplete="off"
                   value="<?= e($editFormData["title"] ?? "") ?>"
                   dir="auto">

            <label for="edit-book-author"><?= tr("Author") ?></label>
            <input type="text" id="edit-book-author" name="author" required
                   autocomplete="off"
                   value="<?= e($editFormData["author"] ?? "") ?>"
                   dir="auto">

            <label for="edit-book-isbn"><?= tr("ISBN") ?></label>
            <input type="text" id="edit-book-isbn" name="isbn" autocomplete="off"
                   value="<?= e($editFormData["isbn"] ?? "") ?>"
                   dir="ltr">

            <label for="edit-book-category"><?= tr("Category") ?></label>
            <select id="edit-book-category" name="category_id" required>
                <option value=""><?= tr("Select a category") ?></option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= e($category["id"]) ?>"
                        dir="auto"
                        <?= isset($editFormData["category_id"]) &&
                            (string)$editFormData["category_id"] === (string)$category["id"]
                            ? "selected" : "" ?>
                    >
                        <?= e($category["category_name"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="edit-book-total-copies"><?= tr("Total physical copies") ?></label>
            <input type="number" id="edit-book-total-copies" name="total_copies"
                   min="1" autocomplete="off" required
                   value="<?= e($editFormData["total_copies"] ?? "") ?>">

            <div class="dialog-actions">
                <button type="button" class="secondary" id="cancel-edit-book-dialog">
                    <?= tr("Cancel") ?>
                </button>
                <button type="submit"><?= tr("Save changes") ?></button>
            </div>
        </form>
    </dialog>

    <div class="card">
        <div class="section-heading">
            <div>
                <h2><?= tr("Book catalog") ?></h2>
                <p class="muted"><?= tr("Search titles and filter by category.") ?></p>
            </div>
        </div>

        <form method="GET" id="book-catalog-filters"
              class="search-form table-controls has-filter book-catalog-controls">
            <label class="visually-hidden" for="book-catalog-search">
                <?= tr("Search books") ?>
            </label>
            <input type="search" name="q"
                   id="book-catalog-search"
                   placeholder="<?= htmlspecialchars(tr("Search title, author, ISBN or category…"), ENT_QUOTES, "UTF-8") ?>"
                   autocomplete="off"
                   dir="auto"
                   value="<?= e($search) ?>">
            <label class="visually-hidden" for="book-category-filter"><?= tr("Filter by category") ?></label>
            <select id="book-category-filter" name="category">
                <option value=""><?= tr("All categories") ?></option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category["id"]) ?>"
                        <?= $categoryFilter === (int)$category["id"] ? "selected" : "" ?>>
                        <?= e($category["category_name"]) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a class="button" href="manage_books.php"><?= tr("Clear") ?></a>
        </form>

        <div class="message error" id="book-catalog-error" role="alert"
             data-failure-message="<?= e(tr("The catalog could not be updated. Please try again.")) ?>"
             hidden></div>

        <div id="book-catalog-results">
        <p class="table-count" aria-live="polite" aria-atomic="true">
            <?php if ($pageInfo["total_rows"] > 0): ?>
                <?= tr(
                    "Showing %s–%s of %s",
                    formatLocaleNumber($pageInfo["first_row"]),
                    formatLocaleNumber($pageInfo["last_row"]),
                    formatLocaleNumber($pageInfo["total_rows"])
                ) ?> <?= tr("books") ?>
            <?php else: ?>
                <?= tr("%s books found", formatLocaleNumber(0)) ?>
            <?php endif; ?>
        </p>

        <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Book catalog"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
            <table class="wide-table">
                <caption class="visually-hidden"><?= tr("Active books and copy availability") ?></caption>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col"><?= tr("Title") ?></th>
                        <th scope="col"><?= tr("Author") ?></th>
                        <th scope="col"><?= tr("ISBN") ?></th>
                        <th scope="col"><?= tr("Category") ?></th>
                        <th scope="col"><?= tr("Total") ?></th>
                        <th scope="col"><?= tr("Borrowed") ?></th>
                        <th scope="col"><?= tr("Available") ?></th>
                        <th scope="col"><?= tr("Actions") ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($books) > 0): ?>

                        <?php foreach ($books as $book): ?>

                            <?php
                            $available = (int)$book["total_copies"]
                                - (int)$book["borrowed_copies"];
                            ?>

                            <tr>
                                <td><?= e($book["id"]) ?></td>
                                <td dir="auto"><?= e($book["title"]) ?></td>
                                <td dir="auto"><?= e($book["author"]) ?></td>
                                <td dir="ltr"><?= e($book["isbn"] ?? "-") ?></td>
                                <td dir="auto"><?= e($book["category_name"] ?? "-") ?></td>
                                <td><?= formatLocaleNumber($book["total_copies"]) ?></td>
                                <td><?= formatLocaleNumber($book["borrowed_copies"]) ?></td>
                                <td><?= formatLocaleNumber($available) ?></td>

                                <td>
                                    <div class="actions">

                                        <button type="button"
                                                class="button edit edit-book-button"
                                                data-book-id="<?= e($book["id"]) ?>"
                                                data-title="<?= e($book["title"]) ?>"
                                                data-author="<?= e($book["author"]) ?>"
                                                data-isbn="<?= e($book["isbn"] ?? "") ?>"
                                                data-category-id="<?= e($book["category_id"] ?? "") ?>"
                                                data-total-copies="<?= e($book["total_copies"]) ?>">
                                            <?= tr("Edit") ?>
                                        </button>

                                        <form method="POST"
                                              onsubmit="return confirm(<?= htmlspecialchars(json_encode(tr("Archive this book?"), JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>);">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e($_SESSION["csrf_token"]) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="archive">

                                            <input type="hidden"
                                                   name="book_id"
                                                   value="<?= e($book["id"]) ?>">

                                            <button class="archive" type="submit">
                                                <?= tr("Archive") ?>
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9"><?= tr("No books found.") ?></td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php renderLibraryPagination($pageInfo, $paginationQuery); ?>
        </div>
    </div>

</div>
</main>

</body>
</html>
