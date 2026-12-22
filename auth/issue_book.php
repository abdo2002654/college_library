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
$maxActiveBorrowings = 3;
$formStep = 1;

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function getBorrowingEligibilityError(array $activeBorrowings, int $maxActiveBorrowings): ?string {
    foreach ($activeBorrowings as $activeBorrowing) {
        $dueTimestamp = strtotime($activeBorrowing["due_at"]);
        $isOverdue = $dueTimestamp !== false && $dueTimestamp < time();

        if ($isOverdue) {
            return tr(
                "This student has an overdue book: %s. The book must be returned before another book can be issued.",
                isolateBidiText($activeBorrowing["title"])
            );
        }
    }

    if (count($activeBorrowings) >= $maxActiveBorrowings) {
        return tr(
            "This student has reached the maximum of %s active borrowings. Return a book before issuing another.",
            formatLocaleNumber($maxActiveBorrowings)
        );
    }

    return null;
}

function sendBorrowingEligibilityResponse(array $payload, int $status = 200) {
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    header("Cache-Control: no-store");
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["action"] ?? "") === "check_borrowing_eligibility"
) {
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !hash_equals($_SESSION["csrf_token"], $token)) {
        sendBorrowingEligibilityResponse(
            ["error" => tr("Invalid request. Please refresh the page.")],
            403
        );
    }

    $uid = $_POST["uid"] ?? "";
    if (!is_string($uid) || trim($uid) === "") {
        sendBorrowingEligibilityResponse(
            ["error" => tr("Student UID is required.")],
            400
        );
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id
            FROM students
            WHERE uid = ?
            LIMIT 1
        ");
        $stmt->execute([trim($uid)]);
        $student = $stmt->fetch();

        if (!$student) {
            $fullName = $_POST["full_name"] ?? "";
            $email = $_POST["email"] ?? "";

            if (
                !is_string($fullName) ||
                trim($fullName) === "" ||
                !is_string($email) ||
                trim($email) === ""
            ) {
                sendBorrowingEligibilityResponse([
                    "allowed" => false,
                    "message" => tr(
                        "This student UID is not registered. Enter the student's full name and email."
                    )
                ]);
            }

            if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
                sendBorrowingEligibilityResponse([
                    "allowed" => false,
                    "message" => tr("Please enter a valid student email address.")
                ]);
            }

            sendBorrowingEligibilityResponse(["allowed" => true]);
        }

        $stmt = $pdo->prepare("
            SELECT b.due_at, bk.title
            FROM borrowings b
            INNER JOIN books bk ON bk.id = b.book_id
            WHERE b.student_id = ?
              AND b.status = 'borrowed'
            ORDER BY b.due_at, b.id
        ");
        $stmt->execute([(int)$student["id"]]);
        $activeBorrowings = $stmt->fetchAll();
        $eligibilityError = getBorrowingEligibilityError(
            $activeBorrowings,
            $maxActiveBorrowings
        );

        if ($eligibilityError !== null) {
            sendBorrowingEligibilityResponse([
                "allowed" => false,
                "message" => $eligibilityError
            ]);
        }

        sendBorrowingEligibilityResponse(["allowed" => true]);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        sendBorrowingEligibilityResponse(
            ["error" => tr("Unable to check this student's borrowing limit. Please try again.")],
            500
        );
    }
}

// Issue a book
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $postedStep = $_POST["form_step"] ?? "1";
    $formStep = is_string($postedStep) && $postedStep === "2" ? 2 : 1;

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = tr("Invalid request. Please refresh the page.");
    } else {
        $uid = trim($_POST["uid"] ?? "");
        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $bookId = (int)($_POST["book_id"] ?? 0);

        if ($uid === "") {
            $formStep = 1;
            $error = tr("Student UID is required.");
        } elseif ($bookId < 1) {
            $formStep = 2;
            $error = tr("Please select a book.");
        } else {
            try {
                /*
                 * Find the student. If this is a new UID, save the student
                 * before attempting the borrowing, as required.
                 */
                $stmt = $pdo->prepare("
                    SELECT id, uid, full_name, email
                    FROM students
                    WHERE uid = ?
                    LIMIT 1
                ");
                $stmt->execute([$uid]);
                $student = $stmt->fetch();

                if (!$student) {
                    $formStep = 1;

                    if ($fullName === "" || $email === "") {
                        throw new RuntimeException(tr(
                            "This student UID is not registered. Enter the student's full name and email."
                        ));
                    }

                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new RuntimeException(tr("Please enter a valid student email address."));
                    }

                    $stmt = $pdo->prepare("
                        INSERT INTO students (uid, full_name, email)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$uid, $fullName, $email]);

                    $studentId = (int)$pdo->lastInsertId();
                } else {
                    $studentId = (int)$student["id"];
                }

                $formStep = 2;

                /*
                 * Lock the student row so two librarians cannot issue
                 * separate books to the same student simultaneously.
                 */
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT id
                    FROM students
                    WHERE id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$studentId]);

                if (!$stmt->fetch()) {
                    throw new RuntimeException(tr("Student record could not be found."));
                }

                // Locking the student row serializes this limit check for concurrent issue requests.
                $stmt = $pdo->prepare("
                    SELECT
                        b.id,
                        b.due_at,
                        bk.title
                    FROM borrowings b
                    INNER JOIN books bk ON bk.id = b.book_id
                    WHERE b.student_id = ?
                      AND b.status = 'borrowed'
                    ORDER BY b.due_at, b.id
                ");
                $stmt->execute([$studentId]);
                $activeBorrowings = $stmt->fetchAll();

                $eligibilityError = getBorrowingEligibilityError(
                    $activeBorrowings,
                    $maxActiveBorrowings
                );
                if ($eligibilityError !== null) {
                    $formStep = 1;
                    throw new RuntimeException($eligibilityError);
                }

                // Lock the selected book and confirm it is active.
                $stmt = $pdo->prepare("
                    SELECT id, title, total_copies
                    FROM books
                    WHERE id = ?
                      AND is_active = 1
                    FOR UPDATE
                ");
                $stmt->execute([$bookId]);
                $book = $stmt->fetch();

                if (!$book) {
                    throw new RuntimeException(tr("The selected book was not found or is archived."));
                }

                // Count current active borrowings while the book row is locked.
                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM borrowings
                    WHERE book_id = ?
                      AND status = 'borrowed'
                ");
                $stmt->execute([$bookId]);
                $borrowedCount = (int)$stmt->fetchColumn();

                $availableCopies = (int)$book["total_copies"] - $borrowedCount;

                if ($availableCopies < 1) {
                    throw new RuntimeException(tr("This book is currently unavailable."));
                }

                // Get the logged-in librarian's ID from the session.
                $librarianId = (int)($_SESSION["user_id"] ?? 0);

                if ($librarianId < 1) {
                    throw new RuntimeException(tr(
                        "Your librarian session could not be verified. Please log out and log in again."
                    ));
                }

                // Create a seven-day borrowing period.
                $stmt = $pdo->prepare("
                    INSERT INTO borrowings
                        (student_id, book_id, borrowed_at, due_at, status, issued_by)
                    VALUES
                        (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), 'borrowed', ?)
                ");
                $stmt->execute([$studentId, $bookId, $librarianId]);

                $pdo->commit();
                writeAuditLog($pdo, "book.issued", "Borrowing ID " . (int)$pdo->lastInsertId() . " issued.");

                header("Location: issue_book.php?issued=1");
                exit;

            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $exception->getMessage();

            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log($exception->getMessage());

                $error = tr("The book could not be issued. Please try again.");
            }
        }
    }
}

if (isset($_GET["issued"])) {
    $success = tr("Book issued successfully. The borrowing period is 7 days.");
}

// Retrieve active books and calculate available copies.
$stmt = $pdo->query("
    SELECT
        bk.id,
        bk.title,
        bk.author,
        bk.isbn,
        bk.category_id,
        c.category_name,
        bk.total_copies,
        (
            SELECT COUNT(*)
            FROM borrowings br
            WHERE br.book_id = bk.id
              AND br.status = 'borrowed'
        ) AS borrowed_copies
    FROM books bk
    LEFT JOIN categories c ON c.id = bk.category_id
    WHERE bk.is_active = 1
    ORDER BY bk.title
");

$books = $stmt->fetchAll();

$availableBooks = array_filter($books, function ($book) {
    return (int)$book["total_copies"] > (int)$book["borrowed_copies"];
});

$availabilityTotalRows = (int)$pdo->query("
    SELECT COUNT(*)
    FROM books
    WHERE is_active = 1
")->fetchColumn();
$availabilityPageInfo = libraryTablePageInfo($availabilityTotalRows, 12);

$stmt = $pdo->prepare("
    SELECT
        bk.id,
        bk.title,
        bk.author,
        bk.total_copies,
        (
            SELECT COUNT(*)
            FROM borrowings br
            WHERE br.book_id = bk.id
              AND br.status = 'borrowed'
        ) AS borrowed_copies
    FROM books bk
    WHERE bk.is_active = 1
    ORDER BY bk.title
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(":limit", $availabilityPageInfo["per_page"], PDO::PARAM_INT);
$stmt->bindValue(":offset", $availabilityPageInfo["offset"], PDO::PARAM_INT);
$stmt->execute();
$availabilityBooks = $stmt->fetchAll();

$categories = $pdo->query("
    SELECT id, category_name
    FROM categories
    ORDER BY category_name
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="<?= currentLanguage() ?>" dir="<?= currentDirection() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="<?= htmlspecialchars(tr("Register the student, select an available title, and record a seven day borrowing."), ENT_QUOTES, "UTF-8") ?>">
    <title><?= tr("Issue a book") ?> | <?= tr("College Library") ?></title>

    <link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/fonts.css?v=5">
    <script src="../assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=10">
    <link rel="stylesheet" href="../assets/css/issue_book.css?v=3">
    <script src="../assets/js/app.js?v=2" defer></script>
    <script src="../assets/js/issue_book.js?v=4" defer></script>
</head>

<body>
<a class="skip-link" href="#main-content"><?= tr("Skip to content") ?></a>
<?php
$navPrefix = "../";
$currentPage = "issue";
require "../includes/navigation.php";
?>
<main id="main-content" class="page-main" tabindex="-1">
<div class="container">

    <div class="card">
        <div class="page-heading">
            <h1><?= tr("Issue a book") ?></h1>
            <p><?= tr("Register the student, select an available title, and record a seven day borrowing.") ?></p>
        </div>

        <?php if ($success !== ""): ?>
            <div class="message success" role="status"><?= e($success) ?></div>
        <?php endif; ?>

        <p class="hint">
            <?= tr(
                "Students can borrow up to %s books at a time. Each borrowing lasts 7 days.",
                formatLocaleNumber($maxActiveBorrowings)
            ) ?>
        </p>

        <button type="button" id="open-issue-dialog"><?= tr("Issue a book") ?></button>
    </div>

    <dialog id="issue-book-dialog"
            class="issue-book-dialog"
            data-reopen="<?= $error !== "" ? "true" : "false" ?>"
            data-form-step="<?= $formStep ?>"
            aria-labelledby="issue-book-title">
        <div class="dialog-header">
            <h2 id="issue-book-title"><?= tr("Issue a book") ?></h2>
            <button type="button"
                    class="modal-close"
                    id="close-issue-dialog"
                    aria-label="<?= htmlspecialchars(tr("Close issue book form"), ENT_QUOTES, "UTF-8") ?>">&times;</button>
        </div>

        <?php if ($error !== ""): ?>
            <div class="message error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <ol class="issue-step-indicators" aria-label="<?= htmlspecialchars(tr("Issue book steps"), ENT_QUOTES, "UTF-8") ?>">
            <li class="<?= $formStep === 1 ? "is-current" : "is-complete" ?>"
                data-step-indicator="1"
                <?= $formStep === 1 ? 'aria-current="step"' : "" ?>>
                <span>1</span><?= tr("Student details") ?>
            </li>
            <li class="<?= $formStep === 2 ? "is-current" : "" ?>"
                data-step-indicator="2"
                <?= $formStep === 2 ? 'aria-current="step"' : "" ?>>
                <span>2</span><?= tr("Choose a book") ?>
            </li>
        </ol>

        <form method="POST">
            <input type="hidden"
                   name="csrf_token"
                   value="<?= e($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="form_step" id="issue-form-step" value="<?= $formStep ?>">

            <section class="issue-form-step"
                     data-step-panel="1"
                     <?= $formStep === 1 ? "" : "hidden" ?>
                     aria-labelledby="student-step-title">
                <h3 id="student-step-title"><?= tr("Student details") ?></h3>

                <label for="uid"><?= tr("Student UID") ?></label>
                <input type="text"
                       id="uid"
                       name="uid"
                       value="<?= e($_POST["uid"] ?? "") ?>"
                       autocomplete="off"
                       placeholder="<?= htmlspecialchars(tr("Enter student UID…"), ENT_QUOTES, "UTF-8") ?>"
                       dir="ltr"
                       required>

                <p class="hint">
                    <?= tr("If the UID is already registered, the saved student details will be used. Otherwise, enter the student's details below.") ?>
                </p>

                <label for="full_name"><?= tr("Student full name for new students") ?></label>
                <input type="text"
                       id="full_name"
                       name="full_name"
                       value="<?= e($_POST["full_name"] ?? "") ?>"
                       autocomplete="name"
                       placeholder="<?= htmlspecialchars(tr("Enter the student’s full name…"), ENT_QUOTES, "UTF-8") ?>"
                       dir="auto">

                <label for="email"><?= tr("Student email for new students") ?></label>
                <input type="email"
                       id="email"
                       name="email"
                       value="<?= e($_POST["email"] ?? "") ?>"
                       autocomplete="email"
                       placeholder="student@example.com"
                       dir="ltr">

                <p class="hint" id="borrowing-limit-checking" role="status" hidden>
                    <?= tr("Checking the student's borrowing limit…") ?>
                </p>
                <p class="message error"
                   id="borrowing-limit-error"
                   role="alert"
                   data-request-error="<?= e(tr("Unable to check this student's borrowing limit. Please try again.")) ?>"
                   hidden></p>

                <div class="issue-form-step-actions">
                    <button type="button" id="continue-to-books">
                        <?= tr("Continue to book selection") ?>
                    </button>
                </div>
            </section>

            <section class="issue-form-step"
                     data-step-panel="2"
                     <?= $formStep === 2 ? "" : "hidden" ?>
                     aria-labelledby="book-step-title">
                <h3 id="book-step-title"><?= tr("Choose a book") ?></h3>

                <fieldset class="book-picker">
                    <legend><?= tr("Select an available book") ?></legend>

                    <div class="book-filters">
                        <div>
                            <label for="book_search"><?= tr("Search title, author or ISBN") ?></label>
                            <input type="search"
                                   id="book_search"
                                   placeholder="<?= htmlspecialchars(tr("Search title, author or ISBN…"), ENT_QUOTES, "UTF-8") ?>"
                                   dir="auto"
                                   autocomplete="off">
                        </div>

                        <div>
                            <label for="category_filter"><?= tr("Filter by category") ?></label>
                            <select id="category_filter">
                                <option value=""><?= tr("All categories") ?></option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= e($category["id"]) ?>" dir="auto">
                                        <?= e($category["category_name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <p class="hint" id="book-results"
                       data-single-result="<?= e(tr("One available book is shown.")) ?>"
                       data-plural-results="<?= e(tr("%s available books are shown.")) ?>"
                       aria-live="polite"></p>

                    <div class="book-options" id="book-options" role="radiogroup"
                         aria-label="<?= htmlspecialchars(tr("Available books"), ENT_QUOTES, "UTF-8") ?>">
                        <?php foreach ($availableBooks as $book): ?>
                            <?php
                                $available = (int)$book["total_copies"] -
                                             (int)$book["borrowed_copies"];
                                $searchText = implode(" ", [
                                    $book["title"],
                                    $book["author"],
                                    $book["isbn"] ?? "",
                                    $book["category_name"] ?? ""
                                ]);
                            ?>
                            <label class="book-option"
                                   data-search="<?= e($searchText) ?>"
                                   data-category="<?= e($book["category_id"] ?? "") ?>">
                                <input type="radio"
                                       name="book_id"
                                       value="<?= e($book["id"]) ?>"
                                       <?= (int)($_POST["book_id"] ?? 0) === (int)$book["id"] ? "checked" : "" ?>
                                       required>
                                <span class="book-option-details">
                                    <strong dir="auto"><?= e($book["title"]) ?></strong>
                                    <span dir="auto"><?= e($book["author"]) ?></span>
                                    <span class="hint">
                                        <bdi dir="auto"><?= e($book["category_name"] ?? tr("Uncategorized")) ?></bdi>
                                        &middot;
                                        <?= tr("%s available", formatLocaleNumber($available)) ?>
                                    </span>
                                </span>
                            </label>
                        <?php endforeach; ?>

                        <?php if (count($availableBooks) === 0): ?>
                            <p><?= tr("No books are currently available to issue.") ?></p>
                        <?php endif; ?>

                        <p class="hint" id="no-book-matches" hidden>
                            <?= tr("No available books match those filters.") ?>
                        </p>
                    </div>
                </fieldset>

                <div class="issue-form-step-actions issue-form-step-actions-end">
                    <button type="button" class="secondary" id="back-to-student">
                        <?= tr("Back to student details") ?>
                    </button>
                    <button type="button" class="secondary" id="cancel-issue-dialog">
                        <?= tr("Cancel") ?>
                    </button>
                    <button type="submit"><?= tr("Issue Book") ?></button>
                </div>
            </section>
        </form>
    </dialog>

    <div class="card">
        <h2><?= tr("Book availability") ?></h2>

        <p class="table-count">
            <?php if ($availabilityPageInfo["total_rows"] > 0): ?>
                <?= tr(
                    "Showing %s–%s of %s",
                    formatLocaleNumber($availabilityPageInfo["first_row"]),
                    formatLocaleNumber($availabilityPageInfo["last_row"]),
                    formatLocaleNumber($availabilityPageInfo["total_rows"])
                ) ?> <?= tr("active books") ?>
            <?php else: ?>
                <?= tr("%s active books", formatLocaleNumber(0)) ?>
            <?php endif; ?>
        </p>

        <div class="table-wrapper" role="region" aria-label="<?= htmlspecialchars(tr("Book availability"), ENT_QUOTES, "UTF-8") ?>" tabindex="0">
            <table class="book-list">
                <caption class="visually-hidden"><?= tr("Available and borrowed copies of active books") ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?= tr("Book") ?></th>
                        <th scope="col"><?= tr("Author") ?></th>
                        <th scope="col"><?= tr("Total copies") ?></th>
                        <th scope="col"><?= tr("Borrowed") ?></th>
                        <th scope="col"><?= tr("Available") ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($availabilityBooks as $book): ?>
                    <?php
                        $available = (int)$book["total_copies"] -
                                     (int)$book["borrowed_copies"];
                    ?>
                    <tr>
                        <td dir="auto"><?= e($book["title"]) ?></td>
                        <td dir="auto"><?= e($book["author"]) ?></td>
                        <td><?= formatLocaleNumber($book["total_copies"]) ?></td>
                        <td><?= formatLocaleNumber($book["borrowed_copies"]) ?></td>
                        <td class="<?= $available < 1 ? "unavailable" : "" ?>">
                            <?= formatLocaleNumber($available) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if ($availabilityPageInfo["total_rows"] === 0): ?>
                    <tr>
                        <td colspan="5"><?= tr("No active books found. Add books before issuing.") ?></td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php renderLibraryPagination($availabilityPageInfo, []); ?>
    </div>

</div>
</main>
</body>
</html>
