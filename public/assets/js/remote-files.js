"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#remote-files-app");
    const ui = window.SigimoInventory;

    if (!(root instanceof HTMLElement) || !ui) return;

    const alert = document.querySelector("#remote-alert");
    const body = document.querySelector("#remote-body");
    const count = document.querySelector("#remote-count");
    const currentLabel = document.querySelector("#remote-current-path");
    const breadcrumb = document.querySelector("#remote-breadcrumb");
    const refresh = document.querySelector("#remote-refresh");
    const openDirectory = document.querySelector("#remote-open-directory");
    const modalElement = document.querySelector("#remote-directory-modal");
    const modal = modalElement ? bootstrap.Modal.getOrCreateInstance(modalElement) : null;
    const directoryForm = document.querySelector("#remote-directory-form");
    const directoryName = document.querySelector("#remote-directory-name");
    const directoryParent = document.querySelector("#remote-directory-parent");
    const directorySubmit = document.querySelector("#remote-directory-submit");
    const statusBadge = document.querySelector("#remote-status-badge");
    const statusDetail = document.querySelector("#remote-status-detail");
    let currentPath = ui.queryValue("path", "");

    function formatBytes(bytes) {
        if (bytes === null || bytes === undefined) return "—";
        const value = Number(bytes);
        if (!Number.isFinite(value) || value < 0) return "—";
        if (value === 0) return "0 B";
        const units = ["B", "KB", "MB", "GB", "TB"];
        const index = Math.min(Math.floor(Math.log(value) / Math.log(1024)), units.length - 1);
        return `${(value / (1024 ** index)).toLocaleString("es-MX", {maximumFractionDigits: 2})} ${units[index]}`;
    }

    function downloadUrl(path) {
        const url = new URL(root.dataset.downloadUrl ?? "/api/archivos/descargar", location.origin);
        url.searchParams.set("path", path);
        return url.toString();
    }

    function renderBreadcrumb(path) {
        if (!(breadcrumb instanceof HTMLElement)) return;
        const parts = path ? path.split("/") : [];
        const items = [{label: "Raíz", path: ""}];
        let accumulated = "";
        parts.forEach((part) => {
            accumulated = accumulated ? `${accumulated}/${part}` : part;
            items.push({label: part, path: accumulated});
        });
        breadcrumb.innerHTML = items.map((item, index) => {
            const active = index === items.length - 1;
            return active
                ? `<li class="breadcrumb-item active" aria-current="page">${ui.escapeHtml(item.label)}</li>`
                : `<li class="breadcrumb-item"><button class="btn btn-link btn-sm p-0 align-baseline" type="button" data-path="${ui.escapeHtml(item.path)}">${ui.escapeHtml(item.label)}</button></li>`;
        }).join("");
        breadcrumb.querySelectorAll("[data-path]").forEach((button) => {
            button.addEventListener("click", () => navigate(button.dataset.path ?? ""));
        });
    }

    function renderRows(items) {
        if (!(body instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            body.innerHTML = '<tr><td colspan="5" class="text-center text-secondary py-5">El directorio está vacío.</td></tr>';
            return;
        }

        body.innerHTML = items.map((item) => {
            const directory = item.type === "directory";
            const name = directory
                ? `<button type="button" class="btn btn-link p-0 fw-semibold text-decoration-none" data-open-path="${ui.escapeHtml(item.path)}">📁 ${ui.escapeHtml(item.name)}</button>`
                : `<span class="fw-semibold">📄 ${ui.escapeHtml(item.name)}</span>`;
            const actions = directory
                ? `<button type="button" class="btn btn-sm btn-outline-primary" data-open-path="${ui.escapeHtml(item.path)}">Abrir</button>
                   <button type="button" class="btn btn-sm btn-outline-danger" data-remove-directory="${ui.escapeHtml(item.path)}">Eliminar</button>`
                : `<a class="btn btn-sm btn-outline-primary" href="${ui.escapeHtml(downloadUrl(item.path))}">Descargar</a>
                   <button type="button" class="btn btn-sm btn-outline-danger" data-remove-file="${ui.escapeHtml(item.path)}">Eliminar</button>`;
            return `
                <tr>
                    <td>${name}<div class="small text-secondary font-monospace text-break">${ui.escapeHtml(item.path)}</div></td>
                    <td>${directory ? '<span class="badge text-bg-info">Directorio</span>' : '<span class="badge text-bg-secondary">Archivo</span>'}</td>
                    <td class="text-end">${ui.escapeHtml(formatBytes(item.size))}</td>
                    <td>${ui.escapeHtml(item.modified_at ? ui.formatDateTime(item.modified_at) : "—")}</td>
                    <td class="text-end"><div class="btn-group btn-group-sm">${actions}</div></td>
                </tr>`;
        }).join("");

        body.querySelectorAll("[data-open-path]").forEach((button) => {
            button.addEventListener("click", () => navigate(button.dataset.openPath ?? ""));
        });
        body.querySelectorAll("[data-remove-directory]").forEach((button) => {
            button.addEventListener("click", () => deleteDirectory(button.dataset.removeDirectory ?? ""));
        });
        body.querySelectorAll("[data-remove-file]").forEach((button) => {
            button.addEventListener("click", () => deleteFile(button.dataset.removeFile ?? ""));
        });
    }

    async function load() {
        ui.clearAlert(alert);
        if (body) body.innerHTML = '<tr><td colspan="5" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando directorio…</td></tr>';
        const url = new URL(root.dataset.listUrl ?? "/api/archivos", location.origin);
        if (currentPath) url.searchParams.set("path", currentPath);
        ui.setQuery({path: currentPath});

        try {
            const {payload} = await ui.api(url.toString());
            const data = payload.data ?? {};
            currentPath = data.current_path ?? "";
            if (currentLabel) currentLabel.textContent = currentPath ? `/${currentPath}` : "/";
            if (directoryParent) directoryParent.textContent = currentPath ? `/${currentPath}` : "/";
            renderBreadcrumb(currentPath);
            renderRows(data.items ?? []);
            if (count) count.textContent = `${(data.items ?? []).length} elemento(s) · ${String(data.driver ?? "").toUpperCase()}`;
        } catch (error) {
            renderRows([]);
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    function navigate(path) {
        currentPath = path;
        load();
    }

    async function deleteDirectory(path) {
        if (!path || !window.confirm(`¿Eliminar el directorio vacío /${path}?`)) return;
        try {
            const {payload} = await ui.api(root.dataset.directoryUrl ?? "/api/archivos/directorios", {
                method: "DELETE",
                body: {path},
            });
            ui.showAlert(alert, "success", payload.message);
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    async function deleteFile(path) {
        if (!path || !window.confirm(`¿Eliminar el archivo remoto /${path}? Esta acción solo procede si no es una evidencia activa.`)) return;
        try {
            const {payload} = await ui.api(root.dataset.fileUrl ?? "/api/archivos/archivo", {
                method: "DELETE",
                body: {path},
            });
            ui.showAlert(alert, "success", payload.message);
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    async function loadStatus() {
        try {
            const {payload} = await ui.api(root.dataset.statusUrl ?? "/api/archivos/estado");
            const storage = payload.data?.storage ?? {};
            if (statusBadge) {
                statusBadge.className = "badge text-bg-success";
                statusBadge.textContent = "Disponible";
            }
            if (statusDetail) statusDetail.textContent = `${String(storage.driver ?? "").toUpperCase()} · ${storage.encrypted === true ? "cifrado" : storage.encrypted === false ? "sin cifrado" : "local"}`;
        } catch (error) {
            const storage = error?.payload?.data?.storage ?? {};
            if (statusBadge) {
                statusBadge.className = "badge text-bg-danger";
                statusBadge.textContent = "No disponible";
            }
            if (statusDetail) statusDetail.textContent = storage.message ?? ui.errorMessage(error);
        }
    }

    openDirectory?.addEventListener("click", () => {
        if (!modal || !(directoryForm instanceof HTMLFormElement)) return;
        directoryForm.reset();
        directoryForm.classList.remove("was-validated");
        ui.clearFieldErrors(directoryForm);
        modal.show();
        window.setTimeout(() => directoryName?.focus(), 150);
    });

    directoryForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!(directoryForm instanceof HTMLFormElement)) return;
        ui.clearFieldErrors(directoryForm);
        if (!directoryForm.checkValidity()) {
            directoryForm.classList.add("was-validated");
            return;
        }
        if (directorySubmit instanceof HTMLButtonElement) {
            directorySubmit.disabled = true;
            directorySubmit.textContent = "Creando…";
        }
        try {
            const {payload} = await ui.api(root.dataset.directoryUrl ?? "/api/archivos/directorios", {
                method: "POST",
                body: {parent: currentPath, nombre: directoryName?.value ?? ""},
            });
            modal?.hide();
            ui.showAlert(alert, "success", payload.message);
            await load();
        } catch (error) {
            ui.applyFieldErrors(directoryForm, error?.payload?.errors ?? {});
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        } finally {
            if (directorySubmit instanceof HTMLButtonElement) {
                directorySubmit.disabled = false;
                directorySubmit.textContent = "Crear carpeta";
            }
        }
    });

    refresh?.addEventListener("click", load);
    loadStatus();
    load();
});
