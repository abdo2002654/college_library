const addBookDialog = document.getElementById("add-book-dialog");
const editBookDialog = document.getElementById("edit-book-dialog");
const bookCatalogFilters = document.getElementById("book-catalog-filters");
const bookCatalogSearch = document.getElementById("book-catalog-search");
const bookCategoryFilter = document.getElementById("book-category-filter");
const bookCatalogResults = document.getElementById("book-catalog-results");
const bookCatalogError = document.getElementById("book-catalog-error");

let bookSearchTimeout;
let bookSearchController;

async function updateBookCatalog() {
    window.clearTimeout(bookSearchTimeout);

    if (bookSearchController) {
        bookSearchController.abort();
    }

    const url = new URL(bookCatalogFilters.action, window.location.href);
    url.search = new URLSearchParams(new FormData(bookCatalogFilters)).toString();
    const controller = new AbortController();
    bookSearchController = controller;
    bookCatalogSearch.setAttribute("aria-busy", "true");
    bookCatalogError.hidden = true;

    try {
        const response = await fetch(url, { signal: controller.signal });
        if (!response.ok) {
            throw new Error(`Catalog request failed with status ${response.status}.`);
        }

        const html = await response.text();
        const parsedPage = new DOMParser().parseFromString(html, "text/html");
        const updatedResults = parsedPage.getElementById("book-catalog-results");

        if (!updatedResults) {
            throw new Error("The catalog results were missing from the response.");
        }

        bookCatalogResults.innerHTML = updatedResults.innerHTML;
        window.history.replaceState({}, "", url);
    } catch (error) {
        if (error.name !== "AbortError") {
            bookCatalogError.textContent = bookCatalogError.dataset.failureMessage;
            bookCatalogError.hidden = false;
            console.error(error);
        }
    } finally {
        if (bookSearchController === controller) {
            bookSearchController = null;
            bookCatalogSearch.removeAttribute("aria-busy");
        }
    }
}

bookCatalogFilters.addEventListener("submit", (event) => {
    event.preventDefault();
    updateBookCatalog();
});

bookCatalogSearch.addEventListener("input", () => {
    window.clearTimeout(bookSearchTimeout);
    if (bookSearchController) {
        bookSearchController.abort();
    }

    bookSearchTimeout = window.setTimeout(updateBookCatalog, 350);
});

bookCategoryFilter.addEventListener("change", updateBookCatalog);

document.getElementById("open-add-book-dialog").addEventListener("click", () => {
    addBookDialog.showModal();
});

document.getElementById("close-add-book-dialog").addEventListener("click", () => {
    addBookDialog.close();
});

document.getElementById("cancel-add-book-dialog").addEventListener("click", () => {
    addBookDialog.close();
});

document.getElementById("close-edit-book-dialog").addEventListener("click", () => {
    editBookDialog.close();
});

document.getElementById("cancel-edit-book-dialog").addEventListener("click", () => {
    editBookDialog.close();
});

bookCatalogResults.addEventListener("click", (event) => {
    const button = event.target.closest(".edit-book-button");
    if (!button) {
        return;
    }

    document.getElementById("edit-book-id").value = button.dataset.bookId;
    document.getElementById("edit-book-title-input").value = button.dataset.title;
    document.getElementById("edit-book-author").value = button.dataset.author;
    document.getElementById("edit-book-isbn").value = button.dataset.isbn;
    document.getElementById("edit-book-category").value = button.dataset.categoryId;
    document.getElementById("edit-book-total-copies").value =
        button.dataset.totalCopies;
    editBookDialog.showModal();
});

if (addBookDialog.dataset.reopen === "true") {
    addBookDialog.showModal();
}

if (editBookDialog.dataset.reopen === "true") {
    editBookDialog.showModal();
}
