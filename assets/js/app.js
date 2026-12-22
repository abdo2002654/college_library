const sidebar = document.querySelector(".app-sidebar");
const sidebarToggle = document.querySelector(".sidebar-toggle");
const sidebarClose = document.querySelector(".sidebar-close");
const sidebarBackdrop = document.querySelector(".sidebar-backdrop");

if (sidebar && sidebarToggle && sidebarClose && sidebarBackdrop) {
    const sidebarLinks = Array.from(sidebar.querySelectorAll("a"));

    function setSidebarOpen(isOpen, restoreFocus = false) {
        sidebar.classList.toggle("is-open", isOpen);
        document.body.classList.toggle("sidebar-open", isOpen);
        sidebarToggle.setAttribute("aria-expanded", String(isOpen));
        sidebarToggle.setAttribute(
            "aria-label",
            isOpen
                ? sidebarToggle.dataset.closeLabel
                : sidebarToggle.dataset.openLabel
        );
        sidebarBackdrop.hidden = !isOpen;

        const main = document.querySelector("main");
        if (main) {
            main.inert = isOpen;
        }

        if (isOpen) {
            sidebarLinks[0]?.focus();
        } else if (restoreFocus) {
            sidebarToggle.focus();
        }
    }

    sidebarToggle.addEventListener("click", () => {
        setSidebarOpen(sidebarToggle.getAttribute("aria-expanded") !== "true");
    });

    sidebarClose.addEventListener("click", () => setSidebarOpen(false, true));
    sidebarBackdrop.addEventListener("click", () => setSidebarOpen(false, true));

    sidebar.addEventListener("click", (event) => {
        if (event.target.closest("a")) {
            setSidebarOpen(false);
        }
    });

    document.addEventListener("keydown", (event) => {
        if (!sidebar.classList.contains("is-open")) {
            return;
        }

        if (event.key === "Escape") {
            setSidebarOpen(false, true);
            return;
        }

        if (event.key === "Tab") {
            const focusable = [sidebarClose, ...sidebarLinks];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    window.matchMedia("(min-width: 901px)").addEventListener("change", (event) => {
        if (event.matches) {
            setSidebarOpen(false);
        }
    });
}
