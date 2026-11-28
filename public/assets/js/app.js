"use strict";

/**
 * Diagnóstico asíncrono mínimo. Los CRUD con Fetch se desarrollarán en la
 * etapa 04; aquí se verifica el contrato JSON y el enrutamiento API.
 */
document.addEventListener("DOMContentLoaded", () => {
    const panel = document.querySelector("#health-panel");
    const button = document.querySelector("#health-button");
    const result = document.querySelector("#health-result");

    if (!(panel instanceof HTMLElement)
        || !(button instanceof HTMLButtonElement)
        || !(result instanceof HTMLElement)) {
        return;
    }

    button.addEventListener("click", async () => {
        button.disabled = true;
        result.className = "alert alert-info mt-3 mb-0";
        result.textContent = "Consultando la aplicación...";

        try {
            const response = await fetch(panel.dataset.healthUrl ?? "/api/health", {
                headers: {"Accept": "application/json"},
            });
            const payload = await response.json();

            result.className = response.ok
                ? "alert alert-success mt-3 mb-0"
                : "alert alert-warning mt-3 mb-0";

            const databaseStatus = payload?.data?.database?.status ?? "desconocido";
            result.textContent = `${payload.message} Base de datos: ${databaseStatus}.`;
        } catch (error) {
            result.className = "alert alert-danger mt-3 mb-0";
            result.textContent = "No se pudo interpretar la respuesta del servidor.";
            console.error(error);
        } finally {
            button.disabled = false;
        }
    });
});
