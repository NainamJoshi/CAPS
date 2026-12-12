document.addEventListener("DOMContentLoaded", function () {
    // =========================================================
    // DARK / LIGHT MODE
    // =========================================================

    const themeToggle = document.getElementById("themeToggle");

    // Apply the saved theme when the page opens
    const savedTheme = localStorage.getItem("caps-theme");

    if (savedTheme === "dark") {
        document.body.setAttribute("data-theme", "dark");

        if (themeToggle) {
            themeToggle.textContent = "☀️";
            themeToggle.title = "Switch to light mode";
        }
    } else {
        document.body.removeAttribute("data-theme");

        if (themeToggle) {
            themeToggle.textContent = "🌙";
            themeToggle.title = "Switch to dark mode";
        }
    }

    // Change theme when the button is clicked
    if (themeToggle) {
        themeToggle.addEventListener("click", function () {
            const currentTheme = document.body.getAttribute("data-theme");

            if (currentTheme === "dark") {
                // Switch to light mode
                document.body.removeAttribute("data-theme");

                localStorage.setItem("caps-theme", "light");

                themeToggle.textContent = "🌙";
                themeToggle.title = "Switch to dark mode";
            } else {
                // Switch to dark mode
                document.body.setAttribute("data-theme", "dark");

                localStorage.setItem("caps-theme", "dark");

                themeToggle.textContent = "☀️";
                themeToggle.title = "Switch to light mode";
            }
        });
    }

    // =========================================================
    // MOBILE SIDEBAR
    // =========================================================

    const mobileMenuButton = document.querySelector(".mobile-menu-button");

    const sidebar = document.querySelector(".sidebar");

    const sidebarOverlay = document.querySelector(".sidebar-overlay");

    if (mobileMenuButton && sidebar) {
        mobileMenuButton.addEventListener("click", function () {
            sidebar.classList.toggle("open");

            if (sidebarOverlay) {
                sidebarOverlay.classList.toggle("active");
            }
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener("click", function () {
            if (sidebar) {
                sidebar.classList.remove("open");
            }

            sidebarOverlay.classList.remove("active");
        });
    }
});
