<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";
require_once "../includes/table_tools.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$requestedStudentId = $_GET["id"] ?? null;
$validatedStudentId = is_scalar($requestedStudentId)
    ? filter_var((string)$requestedStudentId, FILTER_VALIDATE_INT)
    : false;
$studentId = $validatedStudentId !== false && $validatedStudentId > 0
    ? $validatedStudentId
    : 0;

$student = null;
$history = [];
$pageInfo = libraryTablePageInfo(0, 12);
$studentStats = ["total" => 0, "active" => 0, "returned" => 0];

if ($studentId > 0) {
    $statement = $pdo->prepare("
        SELECT id, uid, full_name, email, created_at
        FROM students
        WHERE id = ?
        LIMIT 1
    ");
    $statement->execute([$studentId]);
    $student = $statement->fetch();
}

if ($student) {
    $statement = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(status = 'borrowed'), 0) AS active,
            COALESCE(SUM(status = 'returned'), 0) AS returned
        FROM borrowings
        WHERE student_id = ?
    ");
    $statement->execute([$studentId]);
    $studentStats = $statement->fetch();

    $statement = $pdo->prepare("
        SELECT COUNT(*)
        FROM borrowings
        WHERE student_id = ?
    ");
    $statement->execute([$studentId]);
    $totalHistory = (int)$statement->fetchColumn();
    $pageInfo = libraryTablePageInfo($totalHistory, 12);

    $statement = $pdo->prepare("
        SELECT
            br.id,
            br.borrowed_at,
            br.due_at,
            br.returned_at,
            br.status,
            (br.status = 'borrowed' AND br.due_at < NOW()) AS is_overdue,
            bk.title AS book_title,
            bk.author AS book_author
        FROM borrowings br
        INNER JOIN books bk ON bk.id = br.book_id
        WHERE br.student_id = ?
        ORDER BY br.borrowed_at DESC, br.id DESC
        LIMIT " . (int)$pageInfo["per_page"] .
        " OFFSET " . (int)$pageInfo["offset"]
    );
    $statement->execute([$studentId]);
    $history = $statement->fetchAll();
}

if (!$student) {
    http_response_code(404);
}
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="<?= htmlspecialchars(tr("Review the complete borrowing history for a library student."), ENT_QUOTES, "UTF-8") ?>">
    <title><?= $student ? e($student["full_name"]) . " | " . tr("Student history") : tr("Student not found") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/student_history.css?v=1">
    <script src="../assets/js/app.js?v=2" defer></script>
</head>

<body>
<a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
<?php
$navPrefix = "../";
$currentPage = "students";
require "../includes/navigation.php";
?>
<main id="main-content" class="page-main" tabindex="-1">
    <div class="container">
        <p class="student-back-link">
            <a href="manage_students.php">&larr; <?= tr("Back to students") ?></a>
        </p>

        <?php if (!$student): ?>
            <section class="card">
                <h1><?= tr("Student not found") ?></h1>
                <p class="muted"><?= tr("The requested student record could not be found.") ?></p>
                <a class="button" href="manage_students.php"><?= tr("Return to students") ?></a>
            </section>
        <?php else: ?>
            <section class="card">
                <div class="page-heading">
                    <p class="eyebrow"><?= tr("Student record") ?></p>
                    <h1 dir="auto"><?= e($student["full_name"]) ?></h1>
                    <p><?= tr("Borrowing history and current loan status.") ?></p>
                </div>

                <dl class="student-profile">
                    <div>
                        <dt><?= tr("University ID") ?></dt>
                        <dd dir="ltr"><?= e($student["uid"]) ?></dd>
                    </div>
                    <div>
                        <dt><?= tr("Email") ?></dt>
                        <dd dir="ltr"><?= e($student["email"]) ?></dd>
                    </div>
                    <div>
                        <dt><?= tr("Registered") ?></dt>
                        <dd>
                            <time dir="auto" datetime="<?= e(date("c", strtotime($student["created_at"]))) ?>">
                                <?= e(formatLocaleDate($student["created_at"])) ?>
                            </time>
                        </dd>
                    </div>
                </dl>

                <div class="student-history-stats" aria-label="<?= htmlspecialchars(tr("Borrowing summary"), ENT_QUOTES, "UTF-8") ?>">
                    <p><?= tr(
                        "%s total borrowings",
                        "<strong>" . formatLocaleNumber((int)$studentStats["total"]) . "</strong>"
                    ) ?></p>
                    <p><?= tr(
                        "%s current loans",
                        "<strong>" . formatLocaleNumber((int)$studentStats["active"]) . "</strong>"
                    ) ?></p>
                    <p><?= tr(
                        "%s returned",
                        "<strong>" . formatLocaleNumber((int)$studentStats["returned"]) . "</strong>"
                    ) ?></p>
                </div>
            </section>

            <section class="card" aria-labelledby="borrowing-history-title">
                <div class="section-heading">
                    <div>
                        <h2 id="borrowing-history-title"><?= tr("Borrowing history") ?></h2>
                        <p class="muted"><?= tr("Active and returned book records are shown below.") ?></p>
                    </div>
                </div>

                <p class="table-count">
                    <?php if ($pageInfo["total_rows"] > 0): ?>
                        <?= tr(
                            "Showing %s–%s of %s",
                            formatLocaleNumber($pageInfo["first_row"]),
                            formatLocaleNumber($pageInfo["last_row"]),
                            formatLocaleNumber($pageInfo["total_rows"])
                        ) ?> <?= tr("borrowings") ?>
                    <?php else: ?>
                        <?= tr("%s borrowings", formatLocaleNumber(0)) ?>
                    <?php endif; ?>
                </p>

                <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Student borrowing history"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
                    <table class="wide-table">
                        <caption class="visually-hidden">
                            <?= tr("Borrowing records for") ?> <bdi dir="auto"><?= e($student["full_name"]) ?></bdi> (<bdi dir="ltr"><?= e($student["uid"]) ?></bdi>)
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col"><?= tr("Book") ?></th>
                                <th scope="col"><?= tr("Borrowed") ?></th>
                                <th scope="col"><?= tr("Due") ?></th>
                                <th scope="col"><?= tr("Returned") ?></th>
                                <th scope="col"><?= tr("Status") ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($history): ?>
                                <?php foreach ($history as $borrowing): ?>
                                    <tr>
                                        <td>
                                            <strong dir="auto"><?= e($borrowing["book_title"]) ?></strong><br>
                                            <span class="hint" dir="auto"><?= e($borrowing["book_author"]) ?></span>
                                        </td>
                                        <td>
                                            <time dir="auto" datetime="<?= e(date("c", strtotime($borrowing["borrowed_at"]))) ?>">
                                                <?= e(formatLocaleDate($borrowing["borrowed_at"], true)) ?>
                                            </time>
                                        </td>
                                        <td>
                                            <time dir="auto" datetime="<?= e(date("c", strtotime($borrowing["due_at"]))) ?>">
                                                <?= e(formatLocaleDate($borrowing["due_at"], true)) ?>
                                            </time>
                                        </td>
                                        <td>
                                            <?php if ($borrowing["returned_at"] !== null): ?>
                                                <time dir="auto" datetime="<?= e(date("c", strtotime($borrowing["returned_at"]))) ?>">
                                                    <?= e(formatLocaleDate($borrowing["returned_at"], true)) ?>
                                                </time>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($borrowing["status"] === "returned"): ?>
                                                <span class="status current"><?= tr("Returned") ?></span>
                                            <?php elseif ((int)$borrowing["is_overdue"] === 1): ?>
                                                <span class="status overdue"><?= tr("Overdue") ?></span>
                                            <?php else: ?>
                                                <span class="status current"><?= tr("Borrowed") ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="empty-state"><?= tr("This student has no borrowing records yet.") ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php renderLibraryPagination($pageInfo, ["id" => $studentId]); ?>
            </section>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
