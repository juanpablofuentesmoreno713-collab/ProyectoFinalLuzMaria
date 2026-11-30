"use strict";

(() => {
    const app = document.querySelector("#preferences-app");
    const api = window.SigimoInventory?.api;

    window.SigimoPreferences = {
        async save(values) {
            if (typeof api !== "function") return null;
            const {payload} = await api(app?.dataset.apiUrl ?? "/api/preferencias", {
                method: "PUT",
                body: values,
            });
            const preferences = payload.data?.preferences ?? {};
            window.SigimoTheme?.apply(preferences.theme ?? "auto");
            document.body.classList.toggle("density-compact", preferences.density === "compact");
            return preferences;
        },
    };

    if (!(app instanceof HTMLElement) || typeof api !== "function") return;
    const form = app.querySelector("#preferences-form");
    const reset = app.querySelector("#preferences-reset");
    const alert = app.querySelector("#preferences-alert");

    function message(type, text) {
        if (!(alert instanceof HTMLElement)) return;
        alert.className = `alert alert-${type}`;
        alert.textContent = text;
    }

    form?.addEventListener("submit", async (event) => {
        event.preventDefault();
        const submit = form.querySelector("button[type='submit']");
        if (submit instanceof HTMLButtonElement) submit.disabled = true;
        try {
            const data = new FormData(form);
            const preferences = await window.SigimoPreferences.save({
                theme: data.get("theme"),
                density: data.get("density"),
                per_page: Number(data.get("per_page")),
                last_warehouse_id: data.get("last_warehouse_id") || null,
            });
            message("success", "Las preferencias se guardaron correctamente.");
            if (preferences) {
                form.elements.theme.value = preferences.theme;
                form.elements.density.value = preferences.density;
                form.elements.per_page.value = String(preferences.per_page);
                form.elements.last_warehouse_id.value = preferences.last_warehouse_id ?? "";
            }
        } catch (error) {
            message("danger", window.SigimoInventory.errorMessage(error));
        } finally {
            if (submit instanceof HTMLButtonElement) submit.disabled = false;
        }
    });

    reset?.addEventListener("click", async () => {
        if (!window.confirm("¿Restablecer todas las preferencias de visualización?")) return;
        reset.disabled = true;
        try {
            const {payload} = await api(app.dataset.apiUrl ?? "/api/preferencias", {method: "DELETE"});
            const preferences = payload.data?.preferences ?? {};
            window.SigimoTheme?.apply(preferences.theme ?? "auto");
            document.body.classList.remove("density-compact");
            form.elements.theme.value = preferences.theme ?? "auto";
            form.elements.density.value = preferences.density ?? "comfortable";
            form.elements.per_page.value = String(preferences.per_page ?? 15);
            form.elements.last_warehouse_id.value = preferences.last_warehouse_id ?? "";
            message("success", "Las preferencias se restablecieron.");
        } catch (error) {
            message("danger", window.SigimoInventory.errorMessage(error));
        } finally {
            reset.disabled = false;
        }
    });
})();
