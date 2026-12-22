<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";
require_once "../includes/table_tools.php";
require_once "../includes/audit.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $borrowingId = (int)($_POST["borrowing_id"] ?? 0);
    $librarianId = (int)($_SESSION["user_id"] ?? 0);

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = tr("Invalid request. Please refresh the page.");
    } elseif ($borrowingId < 1) {
        $error = tr("Invalid borrowing record.");
    } elseif ($librarianId < 1) {
        $error = tr("Your librarian session could not be verified. Please log in again.");
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT id
                FROM borrowings
                WHERE id = ? AND status = 'borrowed'
                FOR UPDATE
            ");
            $stmt->execute([$borrowingId]);

            if (!$stmt->fetch()) {
                $pdo->rollBack();
                $error = tr("This borrowing has already been returned or could not be found.");
            } else {
                $stmt = $pdo->prepare("
                    UPDATE borrowings
                    SET status = 'returned',
                        returned_at = NOW(),
                        returned_by = ?
                    WHERE id = ? AND status = 'borrowed'
                ");
                $stmt->execute([$librarianId, $borrowingId]);

                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    $error = tr("This borrowing has already been returned.");
                } else {
                    $pdo->commit();
                    writeAuditLog($pdo, "book.returned", "Borrowing ID " . $borrowingId . " returned.");
                    header("Location: return_book.php?returned=1");
                    exit;
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($exception->getMessage());
            $error = tr("Could not return the book. Please try again.");
        }
    }
}

if (isset($_GET["returned"])) {
    $success = tr("Book returned successfully.");
}

$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim($searchInput) : "";
$requestedStatus = $_GET["status"] ?? "all";
$allowedStatuses = ["all", "overdue", "due_soon", "on_time"];
$statusFilter = is_string($requestedStatus) &&
    in_array($requestedStatus, $allowedStatuses, true)
    ? $requestedStatus
    : "all";

$where = "WHERE br.status = 'borrowed'";
$params = [];

if ($search !== "") {
    $where .= "
        AND (
            s.uid LIKE ?
            OR s.full_name LIKE ?
            OR bk.title LIKE ?
            OR bk.author LIKE ?
        )
    ";

    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

if ($statusFilter === "overdue") {
    $where .= " AND br.due_at < NOW()";
} elseif ($statusFilter === "due_soon") {
    $where .= " AND br.due_at >= NOW() AND br.due_at < DATE_ADD(NOW(), INTERVAL 2 DAY)";
} elseif ($statusFilter === "on_time") {
    $where .= " AND br.due_at >= DATE_ADD(NOW(), INTERVAL 2 DAY)";
}

$countStatement = $pdo->prepare("
    SELECT COUNT(*)
    FROM borrowings br
    INNER JOIN students s ON s.id = br.student_id
    INNER JOIN books bk ON bk.id = br.book_id
    $where
");
$countStatement->execute($params);
$totalBorrowings = (int)$countStatement->fetchColumn();
$pageInfo = libraryTablePageInfo($totalBorrowings, 12);
$paginationQuery = [];

if ($search !== "") {
    $paginationQuery["q"] = $search;
}
if ($statusFilter !== "all") {
    $paginationQuery["status"] = $statusFilter;
}

$sql = "
    SELECT
        br.id,
        br.borrowed_at,
        br.due_at,
        (br.due_at < NOW()) AS is_overdue,
        (br.due_at >= NOW() AND br.due_at < DATE_ADD(NOW(), INTERVAL 2 DAY)) AS is_due_soon,
        s.uid,
        s.full_name AS student_name,
        bk.title AS book_title,
        bk.author AS book_author
    FROM borrowings br
    INNER JOIN students s ON s.id = br.student_id
    INNER JOIN books bk ON bk.id = br.book_id
    $where
";
$sql .= " ORDER BY br.due_at ASC LIMIT " . (int)$pageInfo["per_page"]
    . " OFFSET " . (int)$pageInfo["offset"];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$borrowings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="<?= htmlspecialchars(tr("Find an active borrowing and record the book’s return."), ENT_QUOTES, "UTF-8") ?>">
    <title><?= tr("Return books") ?> | <?= tr("College Library") ?></title>
    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/return_book.css?v=4">
    <script src="../assets/js/app.js?v=2" defer></script>
</head>

<body>
<a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
<?php
$navPrefix = "../";
$currentPage = "return";
require "../includes/navigation.php";
?>
<main id="main-content" class="page-main" tabindex="-1">
<div class="container">
    <div class="card">
        <div class="page-heading">
            <h1><?= tr("Return books") ?></h1>
            <p><?= tr("Find an active borrowing and record the book’s return.") ?></p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="message success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="GET" class="search-form table-controls has-filter">
            <label class="visually-hidden" for="borrowing-search">
                <?= tr("Search active borrowings") ?>
            </label>
            <input type="search"
                   id="borrowing-search"
                   name="q"
                   placeholder="<?= htmlspecialchars(tr("Search student, book or author…"), ENT_QUOTES, "UTF-8") ?>"
                   autocomplete="off"
                   dir="auto"
                   value="<?= e($search) ?>">
            <label class="visually-hidden" for="borrowing-status"><?= tr("Filter by due status") ?></label>
            <select id="borrowing-status" name="status">
                <option value="all" <?= $statusFilter === "all" ? "selected" : "" ?>><?= tr("All due statuses") ?></option>
                <option value="overdue" <?= $statusFilter === "overdue" ? "selected" : "" ?>><?= tr("Overdue") ?></option>
                <option value="due_soon" <?= $statusFilter === "due_soon" ? "selected" : "" ?>><?= tr("Due within 2 days") ?></option>
                <option value="on_time" <?= $statusFilter === "on_time" ? "selected" : "" ?>><?= tr("Due later") ?></option>
            </select>
            <button type="submit"><?= tr("Apply filters") ?></button>
            <a class="button" href="return_book.php"><?= tr("Clear") ?></a>
        </form>

        <p class="table-count">
            <?php if ($pageInfo["total_rows"] > 0): ?>
                <?= tr(
                    "Showing %s–%s of %s",
                    formatLocaleNumber($pageInfo["first_row"]),
                    formatLocaleNumber($pageInfo["last_row"]),
                    formatLocaleNumber($pageInfo["total_rows"])
                ) ?> <?= tr("active loans") ?>
            <?php else: ?>
                <?= tr("%s active loans", formatLocaleNumber(0)) ?>
            <?php endif; ?>
        </p>

        <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Active borrowings"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
            <table class="wide-table">
                <caption class="visually-hidden"><?= tr("Active borrowings with return actions") ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= tr("Student UID") ?></th>
                        <th scope="col"><?= tr("Student") ?></th>
                        <th scope="col"><?= tr("Book") ?></th>
                        <th scope="col"><?= tr("Borrowed at") ?></th>
                        <th scope="col"><?= tr("Due at") ?></th>
                        <th scope="col"><?= tr("Status") ?></th>
                        <th scope="col"><?= tr("Action") ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($borrowings) > 0): ?>
                        <?php foreach ($borrowings as $borrowing): ?>
                            <tr>
                                <td dir="ltr"><?= e($borrowing["uid"]) ?></td>
                                <td dir="auto"><?= e($borrowing["student_name"]) ?></td>
                                <td>
                                    <span dir="auto"><?= e($borrowing["book_title"]) ?></span><br>
                                    <span class="hint" dir="auto"><?= e($borrowing["book_author"]) ?></span>
                                </td>
                                <td>
                                    <time dir="auto" datetime="<?= e(date("c", strtotime($borrowing["borrowed_at"]))) ?>">
                                        <?= e(formatLocaleDate($borrowing["borrowed_at"])) ?>
                                    </time>
                                </td>
                                <td>
                                    <time dir="auto" datetime="<?= e(date("c", strtotime($borrowing["due_at"]))) ?>">
                                        <?= e(formatLocaleDate($borrowing["due_at"])) ?>
                                    </time>
                                </td>
                                <td>
                                    <?php if ((int)$borrowing["is_overdue"] === 1): ?>
                                        <span class="status overdue"><?= tr("Overdue") ?></span>
                                    <?php elseif ((int)$borrowing["is_due_soon"] === 1): ?>
                                        <span class="status due-soon"><?= tr("Due soon") ?></span>
                                    <?php else: ?>
                                        <span class="status current"><?= tr("Borrowed") ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST"
                                          class="return-form"
                                          onsubmit="return confirm(<?= htmlspecialchars(json_encode(tr("Record this book as returned?"), JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, "UTF-8") ?>);">
                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= e($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden"
                                               name="borrowing_id"
                                               value="<?= e($borrowing["id"]) ?>">
                                        <button type="submit"><?= tr("Return book") ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="empty-state">
                                <?= $search === "" && $statusFilter === "all"
                                    ? tr("There are no active borrowings.")
                                    : tr("No active borrowings match those filters.") ?>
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
