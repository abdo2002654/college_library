const bookSearch = document.getElementById("book_search");
const categoryFilter = document.getElementById("category_filter");
const bookOptions = Array.from(document.querySelectorAll(".book-option"));
const bookResults = document.getElementById("book-results");
const noBookMatches = document.getElementById("no-book-matches");
const issueDialog = document.getElementById("issue-book-dialog");
const openIssueDialog = document.getElementById("open-issue-dialog");
const closeIssueDialog = document.getElementById("close-issue-dialog");
const cancelIssueDialog = document.getElementById("cancel-issue-dialog");
const issueStepPanels = Array.from(
    document.querySelectorAll("[data-step-panel]")
);
const issueStepIndicators = Array.from(
    document.querySelectorAll("[data-step-indicator]")
);
const issueForm = issueDialog.querySelector("form");
const issueFormStep = document.getElementById("issue-form-step");
const studentUid = document.getElementById("uid");
const studentEmail = document.getElementById("email");
const borrowingLimitChecking = document.getElementById("borrowing-limit-checking");
const borrowingLimitError = document.getElementById("borrowing-limit-error");
const continueToBooks = document.getElementById("continue-to-books");
const backToStudent = document.getElementById("back-to-student");

function showIssueStep(step, focusTarget = null) {
    issueStepPanels.forEach((panel) => {
        panel.hidden = Number(panel.dataset.stepPanel) !== step;
    });

    issueStepIndicators.forEach((indicator) => {
        const indicatorStep = Number(indicator.dataset.stepIndicator);
        const isCurrent = indicatorStep === step;

        indicator.classList.toggle("is-current", isCurrent);
        indicator.classList.toggle("is-complete", indicatorStep < step);

        if (isCurrent) {
            indicator.setAttribute("aria-current", "step");
        } else {
            indicator.removeAttribute("aria-current");
        }
    });

    issueFormStep.value = String(step);

    if (focusTarget) {
        focusTarget.focus();
    }
}

function filterBooks() {
    const searchTerm = bookSearch.value.trim().toLocaleLowerCase();
    const selectedCategory = categoryFilter.value;
    let visibleBooks = 0;

    bookOptions.forEach((option) => {
        const matchesSearch =
            option.dataset.search.toLocaleLowerCase().includes(searchTerm);
        const matchesCategory =
            selectedCategory === "" || option.dataset.category === selectedCategory;
        const isVisible = matchesSearch && matchesCategory;

        option.hidden = !isVisible;
        if (!isVisible) {
            const radio = option.querySelector('input[type="radio"]');
            radio.checked = false;
        } else {
            visibleBooks += 1;
        }
    });

    const formattedCount = new Intl.NumberFormat(
        document.documentElement.lang
    ).format(visibleBooks);
    bookResults.textContent = visibleBooks === 1
        ? bookResults.dataset.singleResult
        : bookResults.dataset.pluralResults.replace("%s", formattedCount);
    noBookMatches.hidden = visibleBooks > 0;
}

bookSearch.addEventListener("input", filterBooks);
categoryFilter.addEventListener("change", filterBooks);
filterBooks();

openIssueDialog.addEventListener("click", () => issueDialog.showModal());
closeIssueDialog.addEventListener("click", () => issueDialog.close());
cancelIssueDialog.addEventListener("click", () => issueDialog.close());

continueToBooks.addEventListener("click", async () => {
    borrowingLimitError.hidden = true;

    if (!studentUid.reportValidity()) {
        return;
    }

    if (studentEmail.value.trim() !== "" && !studentEmail.checkValidity()) {
        studentEmail.reportValidity();
        return;
    }

    const uid = studentUid.value.trim();
    const requestError = borrowingLimitError.dataset.requestError;
    const csrfToken = issueForm.querySelector('input[name="csrf_token"]').value;
    const requestBody = new URLSearchParams({
        action: "check_borrowing_eligibility",
        csrf_token: csrfToken,
        uid,
        full_name: document.getElementById("full_name").value.trim(),
        email: studentEmail.value.trim()
    });

    continueToBooks.disabled = true;
    studentUid.disabled = true;
    borrowingLimitChecking.hidden = false;

    try {
        const response = await fetch("issue_book.php", {
            method: "POST",
            headers: {
                "Accept": "application/json",
                "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
            },
            credentials: "same-origin",
            body: requestBody
        });
        const result = await response.json();

        if (!response.ok) {
            borrowingLimitError.textContent =
                typeof result.error === "string" ? result.error : requestError;
            borrowingLimitError.hidden = false;
            return;
        }

        if (typeof result.allowed !== "boolean") {
            borrowingLimitError.textContent = requestError;
            borrowingLimitError.hidden = false;
            return;
        }

        if (!result.allowed) {
            borrowingLimitError.textContent =
                typeof result.message === "string" ? result.message : requestError;
            borrowingLimitError.hidden = false;
            return;
        }

        showIssueStep(2, bookSearch);
    } catch {
        borrowingLimitError.textContent = requestError;
        borrowingLimitError.hidden = false;
    } finally {
        borrowingLimitChecking.hidden = true;
        studentUid.disabled = false;
        continueToBooks.disabled = false;
    }
});

studentUid.addEventListener("input", () => {
    borrowingLimitError.hidden = true;
});

backToStudent.addEventListener("click", () => showIssueStep(1, studentUid));

issueForm.addEventListener("submit", (event) => {
    if (studentEmail.value.trim() !== "" && !studentEmail.checkValidity()) {
        event.preventDefault();
        showIssueStep(1, studentEmail);
        studentEmail.reportValidity();
    }
});

showIssueStep(Number(issueDialog.dataset.formStep) || 1);

if (issueDialog.dataset.reopen === "true") {
    issueDialog.showModal();
}
