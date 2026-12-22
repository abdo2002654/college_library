const categoryDialog = document.getElementById("category-dialog");
const openCategoryDialog = document.getElementById("open-category-dialog");
const categoryAction = document.getElementById("category-action");
const categoryId = document.getElementById("category-id");
const categoryName = document.getElementById("category-name");
const categoryDialogTitle = document.getElementById("category-dialog-title");
const saveCategoryButton = document.getElementById("save-category-button");

function openCategoryForm(action, id = "", name = "") {
    categoryAction.value = action;
    categoryId.value = id;
    categoryName.value = name;
    categoryDialogTitle.textContent =
        action === "update"
            ? categoryDialog.dataset.editTitle
            : categoryDialog.dataset.addTitle;
    saveCategoryButton.textContent =
        action === "update"
            ? categoryDialog.dataset.saveButton
            : categoryDialog.dataset.addButton;
    categoryDialog.showModal();
    categoryName.focus();
}

openCategoryDialog.addEventListener("click", () => openCategoryForm("add"));

document.getElementById("close-category-dialog").addEventListener("click", () => {
    categoryDialog.close();
});

document.getElementById("cancel-category-dialog").addEventListener("click", () => {
    categoryDialog.close();
});

document.querySelectorAll(".edit-category-button").forEach((button) => {
    button.addEventListener("click", () => {
        openCategoryForm(
            "update",
            button.dataset.categoryId,
            button.dataset.categoryName
        );
    });
});

if (categoryDialog.dataset.reopen === "true") {
    categoryDialog.showModal();
    categoryName.focus();
}
