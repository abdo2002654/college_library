<?php

function buildDueReminderEmail(array $borrowing) {
    $dueDate = new DateTimeImmutable($borrowing["due_at"]);
    $arabicMonths = [
        1 => "يناير", 2 => "فبراير", 3 => "مارس", 4 => "أبريل",
        5 => "مايو", 6 => "يونيو", 7 => "يوليو", 8 => "أغسطس",
        9 => "سبتمبر", 10 => "أكتوبر", 11 => "نوفمبر", 12 => "ديسمبر"
    ];
    $arabicDueDate = $dueDate->format("j") . " " .
        $arabicMonths[(int)$dueDate->format("n")] . " " .
        $dueDate->format("Y") . "، " . $dueDate->format("g:i") . " " .
        ($dueDate->format("A") === "AM" ? "ص" : "م");
    $arabicDueDate = strtr($arabicDueDate, [
        "0" => "٠", "1" => "١", "2" => "٢", "3" => "٣", "4" => "٤",
        "5" => "٥", "6" => "٦", "7" => "٧", "8" => "٨", "9" => "٩"
    ]);

    return [
        "subject" => "Library book due soon | تذكير بقرب موعد إرجاع الكتاب",
        "body" => sprintf(
            "Hello %s,\n\nThis is a reminder that the following library book is due within 24 hours.\n\nBook: %s\nDue: %s\n\nPlease return the book to the library by the due time.\n\nCollege Library\n\n---\n\nمرحبًا %s،\n\nهذا تذكير بأن موعد إرجاع كتاب المكتبة التالي يحين خلال ٢٤ ساعة.\n\nالكتاب: %s\nموعد الإرجاع: %s\n\nيرجى إعادة الكتاب إلى المكتبة قبل موعد استحقاقه.\n\nمكتبة الكلية",
            $borrowing["student_name"],
            $borrowing["book_title"],
            $dueDate->format("M j, Y g:i A"),
            $borrowing["student_name"],
            $borrowing["book_title"],
            $arabicDueDate
        )
    ];
}

function dueReminderWindow(PDO $pdo, ?DateTimeImmutable $now = null) {
    if ($now !== null) {
        $windowEnd = $now->modify("+1 day");

        return [
            $now->format("Y-m-d H:i:s"),
            $windowEnd->format("Y-m-d H:i:s")
        ];
    }

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === "mysql") {
        $bounds = $pdo->query("
            SELECT
                NOW() AS window_start,
                DATE_ADD(NOW(), INTERVAL 1 DAY) AS window_end
        ")->fetch(PDO::FETCH_ASSOC);

        if (!$bounds || !$bounds["window_start"] || !$bounds["window_end"]) {
            throw new RuntimeException("Could not read the database clock for due reminders.");
        }

        return [$bounds["window_start"], $bounds["window_end"]];
    }

    $databaseNow = $pdo->query("SELECT CURRENT_TIMESTAMP")->fetchColumn();
    if (!$databaseNow) {
        throw new RuntimeException("Could not read the database clock for due reminders.");
    }

    $windowStart = new DateTimeImmutable($databaseNow);
    $windowEnd = $windowStart->modify("+1 day");

    return [
        $windowStart->format("Y-m-d H:i:s"),
        $windowEnd->format("Y-m-d H:i:s")
    ];
}

function dueSoonRemindersInWindow(PDO $pdo, array $window) {
    $statement = $pdo->prepare("
        SELECT
            br.id AS borrowing_id,
            br.due_at,
            s.uid,
            s.full_name AS student_name,
            s.email AS student_email,
            bk.title AS book_title
        FROM borrowings br
        INNER JOIN students s ON s.id = br.student_id
        INNER JOIN books bk ON bk.id = br.book_id
        WHERE br.status = 'borrowed'
          AND br.reminder_sent_at IS NULL
          AND br.due_at > ?
          AND br.due_at <= ?
        ORDER BY br.due_at, br.id
    ");
    $statement->execute($window);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function findDueSoonReminders(PDO $pdo, ?DateTimeImmutable $now = null) {
    return dueSoonRemindersInWindow($pdo, dueReminderWindow($pdo, $now));
}

function sendDueSoonReminders(
    PDO $pdo,
    callable $sendReminder,
    ?DateTimeImmutable $now = null
) {
    $window = dueReminderWindow($pdo, $now);
    $candidates = dueSoonRemindersInWindow($pdo, $window);
    $counts = ["sent" => 0, "failed" => 0, "skipped" => 0];
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    foreach ($candidates as $candidate) {
        if ($pdo->inTransaction()) {
            throw new LogicException("Due reminder processing cannot run inside another transaction.");
        }

        try {
            $pdo->beginTransaction();
            $lockClause = $driver === "mysql" ? " FOR UPDATE" : "";
            $statement = $pdo->prepare("
                SELECT
                    br.id AS borrowing_id,
                    br.due_at,
                    s.uid,
                    s.full_name AS student_name,
                    s.email AS student_email,
                    bk.title AS book_title
                FROM borrowings br
                INNER JOIN students s ON s.id = br.student_id
                INNER JOIN books bk ON bk.id = br.book_id
                WHERE br.id = ?
                  AND br.status = 'borrowed'
                  AND br.reminder_sent_at IS NULL
                  AND br.due_at > ?
                  AND br.due_at <= ?
                $lockClause
            ");
            $statement->execute([
                $candidate["borrowing_id"],
                $window[0],
                $window[1]
            ]);
            $borrowing = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$borrowing) {
                $pdo->commit();
                $counts["skipped"]++;
                continue;
            }

            if (!filter_var($borrowing["student_email"], FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException("Student email address is invalid.");
            }

            $sendReminder($borrowing);

            $statement = $pdo->prepare("
                UPDATE borrowings
                SET reminder_sent_at = CURRENT_TIMESTAMP
                WHERE id = ?
                  AND status = 'borrowed'
                  AND reminder_sent_at IS NULL
            ");
            $statement->execute([$borrowing["borrowing_id"]]);

            if ($statement->rowCount() !== 1) {
                throw new RuntimeException("Reminder status could not be recorded.");
            }

            $pdo->commit();
            $counts["sent"]++;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                "Due reminder failed for borrowing " .
                (int)$candidate["borrowing_id"] . ": " .
                $exception->getMessage()
            );
            $counts["failed"]++;
        }
    }

    return $counts;
}
