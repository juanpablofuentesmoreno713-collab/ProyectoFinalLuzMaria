"use strict";

(() => {
    const root = document.documentElement;
    const media = window.matchMedia("(prefers-color-scheme: dark)");

    function apply(theme) {
        const normalized = ["auto", "light", "dark"].includes(theme) ? theme : "auto";
        const resolved = normalized === "auto" ? (media.matches ? "dark" : "light") : normalized;
        root.dataset.themePreference = normalized;
        root.setAttribute("data-bs-theme", resolved);
    }

    apply(root.dataset.themePreference ?? "auto");
    media.addEventListener?.("change", () => {
        if ((root.dataset.themePreference ?? "auto") === "auto") apply("auto");
    });

    window.SigimoTheme = {apply};
})();
