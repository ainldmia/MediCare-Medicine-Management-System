document.addEventListener("DOMContentLoaded", function () {

    // ==============================
    // LUCIDE ICONS
    // ==============================

    function refreshSidebarIcons() {
        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    // ==============================
    // LIGHT / DARK MODE
    // ==============================
    
    const themeToggle = document.getElementById("themeToggle");
    function applyTheme(theme) {
        const isDark = theme === "dark";
        document.body.classList.toggle("dark-mode", isDark);

        if (themeToggle) {
            themeToggle.innerHTML = isDark
                ? '<i data-lucide="sun"></i><span>Light Mode</span>'
                : '<i data-lucide="moon"></i><span>Dark Mode</span>';

            themeToggle.setAttribute(
                "aria-label",
                isDark ? "Light Mode" : "Dark Mode"
            );
        }

        refreshSidebarIcons();
    }

    // Load saved theme
    const savedTheme = localStorage.getItem("siteTheme") || "light";
    applyTheme(savedTheme);

    // Toggle theme
    if (themeToggle) {
        themeToggle.addEventListener("click", function () {
            const isDark = document.body.classList.contains("dark-mode");
            const newTheme = isDark ? "light" : "dark";
            localStorage.setItem("siteTheme", newTheme);
            applyTheme(newTheme);
        });

    }

});