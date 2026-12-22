<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";
require_once "../includes/table_tools.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim($searchInput) : "";
$where = "";
$params = [];

if ($search !== "") {
    $where = "
        WHERE s.uid LIKE ?
           OR s.full_name LIKE ?
           OR s.email LIKE ?
    ";
    $term = "%" . $search . "%";
    $params = [$term, $term, $term];
}

$countStatement = $pdo->prepare("
    SELECT COUNT(*)
    FROM students s
    $where
");
$countStatement->execute($params);
$totalStudents = (int)$countStatement->fetchColumn();
$pageInfo = libraryTablePageInfo($totalStudents, 12);
$paginationQuery = $search === "" ? [] : ["q" => $search];

$statement = $pdo->prepare("
    SELECT
        s.id,
        s.uid,
        s.full_name,
        s.email,
        s.created_at,
        COUNT(br.id) AS borrowing_count,
        COALESCE(SUM(br.status = 'borrowed'), 0) AS active_borrowings,
        MAX(br.borrowed_at) AS latest_borrowed_at
    FROM students s
    LEFT JOIN borrowings br ON br.student_id = s.id
    $where
    GROUP BY s.id, s.uid, s.full_name, s.email, s.created_at
    ORDER BY s.full_name, s.uid
    LIMIT " . (int)$pageInfo["per_page"] .
    " OFFSET " . (int)$pageInfo["offset"]
);
$statement->execute($params);
$students = $statement->fetchAll();
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="<?= htmlspecialchars(tr("Search registered students and review their current loans and borrowing history."), ENT_QUOTES, "UTF-8") ?>">
    <title><?= tr("Students") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/manage_students.css?v=1">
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
        <section class="card">
            <div class="page-heading">
                <h1><?= tr("Students") ?></h1>
                <p><?= tr("Search registered students and review their current loans and borrowing history.") ?></p>
            </div>
        </section>

        <section class="card" aria-labelledby="student-directory-title">
            <div class="section-heading">
                <div>
                    <h2 id="student-directory-title"><?= tr("Student directory") ?></h2>
                    <p class="muted"><?= tr("Student records are created when they first borrow a book.") ?></p>
                </div>
            </div>

            <form method="GET" class="search-form table-controls">
                <label class="visually-hidden" for="student-search"><?= tr("Search students") ?></label>
                <input type="search"
                       id="student-search"
                       name="q"
                       placeholder="<?= htmlspecialchars(tr("Search name, UID or email…"), ENT_QUOTES, "UTF-8") ?>"
                       autocomplete="off"
                       dir="auto"
                       value="<?= e($search) ?>">
                <button type="submit"><?= tr("Search") ?></button>
                <a class="button" href="manage_students.php"><?= tr("Clear") ?></a>
            </form>

            <p class="table-count">
                <?php if ($pageInfo["total_rows"] > 0): ?>
                    <?= tr(
                        "Showing %s–%s of %s",
                        formatLocaleNumber($pageInfo["first_row"]),
                        formatLocaleNumber($pageInfo["last_row"]),
                        formatLocaleNumber($pageInfo["total_rows"])
                    ) ?> <?= tr("students") ?>
                <?php else: ?>
                    <?= tr("%s students found", formatLocaleNumber(0)) ?>
                <?php endif; ?>
            </p>

            <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Student directory"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
                <table class="wide-table">
                    <caption class="visually-hidden"><?= tr("Registered students and borrowing summaries") ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= tr("UID") ?></th>
                            <th scope="col"><?= tr("Student") ?></th>
                            <th scope="col"><?= tr("Email") ?></th>
                            <th scope="col"><?= tr("Borrowings") ?></th>
                            <th scope="col"><?= tr("Current loan") ?></th>
                            <th scope="col"><?= tr("Latest borrowing") ?></th>
                            <th scope="col"><?= tr("History") ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($students): ?>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td class="student-uid" dir="ltr"><?= e($student["uid"]) ?></td>
                                    <td dir="auto"><?= e($student["full_name"]) ?></td>
                                    <td dir="ltr"><?= e($student["email"]) ?></td>
                                    <td><?= formatLocaleNumber((int)$student["borrowing_count"]) ?></td>
                                    <td><?= (int)$student["active_borrowings"] > 0 ? tr("Yes") : tr("No") ?></td>
                                    <td>
                                        <?php if ($student["latest_borrowed_at"] !== null): ?>
                                            <time dir="auto" datetime="<?= e(date("c", strtotime($student["latest_borrowed_at"]))) ?>">
                                                <?= e(formatLocaleDate($student["latest_borrowed_at"])) ?>
                                            </time>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="student-history-link"
                                           href="student_history.php?id=<?= e($student["id"]) ?>">
                                            <?= tr("View history") ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <?= $search === ""
                                        ? tr("No student records found. Students are added when they first borrow a book.")
                                        : tr("No students match your search.") ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php renderLibraryPagination($pageInfo, $paginationQuery); ?>
        </section>
    </div>
</main>
</body>
</html>
