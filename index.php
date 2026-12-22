<?php
require_once __DIR__ . "/includes/security.php";
configureSecurityRuntime();

require_once __DIR__ . "/includes/language.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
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

require_once "config/database.php";

$statsStatement = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM books WHERE is_active = 1) AS active_titles,
        (SELECT COALESCE(SUM(total_copies), 0) FROM books WHERE is_active = 1) AS physical_copies,
        (SELECT COUNT(*) FROM borrowings WHERE status = 'borrowed') AS borrowed_copies,
        (SELECT COUNT(*) FROM borrowings
         WHERE status = 'borrowed' AND due_at < NOW()) AS overdue_copies
");
$dashboardStats = $statsStatement->fetch();
$dashboardStats["available_copies"] =
    (int)$dashboardStats["physical_copies"] - (int)$dashboardStats["borrowed_copies"];

$recentStatement = $pdo->query("
    SELECT
        br.id,
        br.due_at,
        (br.due_at < NOW()) AS is_overdue,
        s.uid,
        s.full_name AS student_name,
        bk.title AS book_title
    FROM borrowings br
    INNER JOIN students s ON s.id = br.student_id
    INNER JOIN books bk ON bk.id = br.book_id
    WHERE br.status = 'borrowed'
    ORDER BY br.borrowed_at DESC
    LIMIT 5
");
$recentBorrowings = $recentStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="<?= htmlspecialchars(tr("College library staff workspace for managing books, students, and borrowing."), ENT_QUOTES, "UTF-8") ?>">
    <meta name="theme-color" content="#f8fafc">
    <title><?= tr("Library overview") ?> | <?= tr("College Library") ?></title>
    <link rel="icon" href="assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/css/fonts.css?v=5">
    <script src="assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=10">
    <link rel="stylesheet" href="assets/css/index.css?v=2">
    <script src="assets/js/app.js?v=2" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
    <?php
    $navPrefix = "";
    $currentPage = "dashboard";
    require "includes/navigation.php";
    ?>

    <main id="main-content" class="page-main dashboard-page" tabindex="-1">
        <div class="container">
            <section class="dashboard-welcome" aria-labelledby="dashboard-title">
                <div>
                    <p class="eyebrow"><?= tr("Library workspace") ?></p>
                    <h1 id="dashboard-title">
                        <?= tr(
                            "Welcome back, %s",
                            '<bdi dir="auto">' .
                                htmlspecialchars($_SESSION["full_name"], ENT_QUOTES, "UTF-8") .
                            '</bdi>'
                        ) ?>
                    </h1>
                    <p><?= tr("Keep the collection organized and every borrowing on track.") ?></p>
                </div>
                <a class="button" href="auth/issue_book.php">
                    <span aria-hidden="true">+</span>
                    <?= tr("Issue a book") ?>
                </a>
            </section>

            <section class="dashboard-overview" aria-labelledby="overview-title">
                <div class="section-heading dashboard-section-heading">
                    <div>
                        <h2 id="overview-title"><?= tr("Library at a glance") ?></h2>
                        <p class="muted"><?= tr("A live view of your current collection and loans.") ?></p>
                    </div>
                    <span class="overview-date"><?= htmlspecialchars(formatLocaleDate(date("Y-m-d"), false, true), ENT_QUOTES, "UTF-8") ?></span>
                </div>

                <div class="metric-grid">
                    <article class="metric-card">
                        <span class="metric-label"><?= tr("Active titles") ?></span>
                        <strong class="metric-value"><?= formatLocaleNumber((int)$dashboardStats["active_titles"]) ?></strong>
                        <span class="metric-note"><?= tr("Books in the catalog") ?></span>
                        <span class="metric-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        </span>
                    </article>
                    <article class="metric-card">
                        <span class="metric-label"><?= tr("Available copies") ?></span>
                        <strong class="metric-value"><?= formatLocaleNumber((int)$dashboardStats["available_copies"]) ?></strong>
                        <span class="metric-note"><?= tr("Ready to be borrowed") ?></span>
                        <span class="metric-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M5 12.5 9.5 17 19 7"></path><circle cx="12" cy="12" r="9"></circle></svg>
                        </span>
                    </article>
                    <article class="metric-card">
                        <span class="metric-label"><?= tr("On loan") ?></span>
                        <strong class="metric-value"><?= formatLocaleNumber((int)$dashboardStats["borrowed_copies"]) ?></strong>
                        <span class="metric-note"><?= tr("Currently with students") ?></span>
                        <span class="metric-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 8v4l3 2"></path><circle cx="12" cy="12" r="9"></circle></svg>
                        </span>
                    </article>
                    <article class="metric-card<?= (int)$dashboardStats["overdue_copies"] > 0 ? " metric-alert" : "" ?>">
                        <span class="metric-label"><?= tr("Overdue") ?></span>
                        <strong class="metric-value"><?= formatLocaleNumber((int)$dashboardStats["overdue_copies"]) ?></strong>
                        <span class="metric-note"><?= tr("Need a follow-up") ?></span>
                        <span class="metric-mark" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 8v4"></path><path d="M12 16h.01"></path><path d="M10.3 3.9 2.7 17a2 2 0 0 0 1.7 3h15.2a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg>
                        </span>
                    </article>
                </div>
            </section>

            <div class="dashboard-columns">
                <section class="dashboard-panel" aria-labelledby="recent-loans-title">
                    <div class="panel-heading">
                        <div>
                            <h2 id="recent-loans-title"><?= tr("Recent active loans") ?></h2>
                            <p class="muted"><?= tr("The latest books issued to students.") ?></p>
                        </div>
                        <a class="text-link" href="auth/return_book.php"><?= tr("View all loans") ?></a>
                    </div>

                    <div class="table-wrapper dashboard-table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Recent active loans"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
                        <table class="dashboard-table">
                            <caption class="visually-hidden"><?= tr("Five most recent active loans") ?></caption>
                            <thead>
                                <tr>
                                    <th scope="col"><?= tr("Student") ?></th>
                                    <th scope="col"><?= tr("Book") ?></th>
                                    <th scope="col"><?= tr("Due date") ?></th>
                                    <th scope="col"><?= tr("Status") ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recentBorrowings) > 0): ?>
                                    <?php foreach ($recentBorrowings as $borrowing): ?>
                                        <tr>
                                            <td>
                                                <strong dir="auto"><?= htmlspecialchars($borrowing["student_name"], ENT_QUOTES, "UTF-8") ?></strong>
                                                <span class="table-subtext" dir="ltr"><?= htmlspecialchars($borrowing["uid"], ENT_QUOTES, "UTF-8") ?></span>
                                            </td>
                                            <td dir="auto"><?= htmlspecialchars($borrowing["book_title"], ENT_QUOTES, "UTF-8") ?></td>
                                            <td dir="auto"><?= htmlspecialchars(formatLocaleDate($borrowing["due_at"]), ENT_QUOTES, "UTF-8") ?></td>
                                            <td>
                                                <?php if ((int)$borrowing["is_overdue"] === 1): ?>
                                                    <span class="status overdue"><?= tr("Overdue") ?></span>
                                                <?php else: ?>
                                                    <span class="status current"><?= tr("Borrowed") ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-state"><?= tr("No active loans yet. Issued books will appear here.") ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <aside class="dashboard-panel quick-actions" aria-labelledby="quick-actions-title">
                    <div class="panel-heading">
                        <div>
                            <h2 id="quick-actions-title"><?= tr("Quick actions") ?></h2>
                            <p class="muted"><?= tr("Common tasks, one click away.") ?></p>
                        </div>
                    </div>
                    <a class="quick-action" href="auth/issue_book.php">
                        <span class="quick-action-icon" aria-hidden="true">+</span>
                        <span><strong><?= tr("Issue a book") ?></strong><small><?= tr("Start a new borrowing") ?></small></span>
                        <span class="quick-action-arrow" aria-hidden="true"><?= currentDirection() === "rtl" ? "←" : "→" ?></span>
                    </a>
                    <a class="quick-action" href="auth/return_book.php">
                        <span class="quick-action-icon" aria-hidden="true">↩</span>
                        <span><strong><?= tr("Record a return") ?></strong><small><?= tr("Close an active loan") ?></small></span>
                        <span class="quick-action-arrow" aria-hidden="true"><?= currentDirection() === "rtl" ? "←" : "→" ?></span>
                    </a>
                    <a class="quick-action" href="auth/manage_books.php">
                        <span class="quick-action-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                        </span>
                        <span><strong><?= tr("Browse the catalog") ?></strong><small><?= tr("Search and manage titles") ?></small></span>
                        <span class="quick-action-arrow" aria-hidden="true"><?= currentDirection() === "rtl" ? "←" : "→" ?></span>
                    </a>
                </aside>
            </div>
        </div>
    </main>
</body>
</html>
