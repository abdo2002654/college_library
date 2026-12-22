(function () {
    const storageKey = "college-library-theme";
    let savedTheme = null;

    try {
        savedTheme = window.localStorage.getItem(storageKey);
    } catch (error) {
        console.error("Could not read the saved theme preference.", error);
    }

    const initialTheme =
        savedTheme === "light" || savedTheme === "dark"
            ? savedTheme
            : window.matchMedia("(prefers-color-scheme: dark)").matches
              ? "dark"
              : "light";

    document.documentElement.dataset.theme = initialTheme;

    document.addEventListener("DOMContentLoaded", function () {
        const themeButtons = document.querySelectorAll("[data-theme-toggle]");

        function updateThemeButtons(theme) {
            themeButtons.forEach(function (button) {
                const nextThemeLabel =
                    theme === "dark"
                        ? button.dataset.lightLabel
                        : button.dataset.darkLabel;

                button.setAttribute("aria-label", nextThemeLabel);
                button.setAttribute("title", nextThemeLabel);
                button.setAttribute("aria-pressed", String(theme === "dark"));
            });
        }

        updateThemeButtons(document.documentElement.dataset.theme);

        themeButtons.forEach(function (button) {
            button.addEventListener("click", function () {
                const nextTheme =
                    document.documentElement.dataset.theme === "dark"
                        ? "light"
                        : "dark";

                document.documentElement.dataset.theme = nextTheme;
                updateThemeButtons(nextTheme);

                try {
                    window.localStorage.setItem(storageKey, nextTheme);
                } catch (error) {
                    console.error("Could not save the theme preference.", error);
                }
            });
        });
    });
})();
