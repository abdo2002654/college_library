const createLibrarianDialog = document.getElementById("create-librarian-dialog");
const openCreateLibrarianDialog = document.getElementById("open-create-librarian-dialog");
const closeCreateLibrarianDialog = document.getElementById("close-create-librarian-dialog");
const cancelCreateLibrarianDialog = document.getElementById("cancel-create-librarian-dialog");

openCreateLibrarianDialog.addEventListener("click", () => {
    createLibrarianDialog.showModal();
});

closeCreateLibrarianDialog.addEventListener("click", () => {
    createLibrarianDialog.close();
});

cancelCreateLibrarianDialog.addEventListener("click", () => {
    createLibrarianDialog.close();
});

if (createLibrarianDialog.dataset.reopen === "true") {
    createLibrarianDialog.showModal();
}
