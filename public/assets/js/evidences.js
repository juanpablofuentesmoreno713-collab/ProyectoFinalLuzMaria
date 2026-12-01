"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#evidence-app");
    const ui = window.SigimoInventory;

    if (!(root instanceof HTMLElement) || !ui) return;

    const alert = document.querySelector("#evidence-alert");
    const form = document.querySelector("#evidence-filters");
    const body = document.querySelector("#evidence-body");
    const count = document.querySelector("#evidence-count");
    const total = document.querySelector("#evidence-total");
    const pageLabel = document.querySelector("#evidence-page-label");
    const pagination = document.querySelector("#evidence-pagination");
    const clearButton = document.querySelector("#evidence-clear");
    const openUpload = document.querySelector("#evidence-open-upload");
    const uploadModalElement = document.querySelector("#evidence-upload-modal");
    const uploadModal = uploadModalElement ? bootstrap.Modal.getOrCreateInstance(uploadModalElement) : null;
    const uploadForm = document.querySelector("#evidence-upload-form");
    const uploadSubmit = document.querySelector("#evidence-upload-submit");
    const uploadMovement = document.querySelector("#evidence-upload-movement");
    const uploadHelp = document.querySelector("#evidence-upload-help");
    const storageIndicator = document.querySelector("#evidence-storage-indicator");
    const storageStatus = document.querySelector("#evidence-storage-status");
    const storageDetail = document.querySelector("#evidence-storage-detail");
    const preferredPerPage = String(root.dataset.preferredPerPage ?? "15");
    const canUpload = root.dataset.canUpload === "1";
    const canDelete = root.dataset.canDelete === "1";
    const fields = {
        q: document.querySelector("#evidence-q"),
        movement_id: document.querySelector("#evidence-movement"),
        status: document.querySelector("#evidence-status"),
        per_page: document.querySelector("#evidence-per-page"),
        date_from: document.querySelector("#evidence-date-from"),
        date_to: document.querySelector("#evidence-date-to"),
    };
    let page = Number(ui.queryValue("page", "1")) || 1;
    let controller = null;
    let debounce = null;

    function formatBytes(bytes) {
        const value = Number(bytes ?? 0);
        if (!Number.isFinite(value) || value <= 0) return "0 B";
        const units = ["B", "KB", "MB", "GB"];
        const index = Math.min(Math.floor(Math.log(value) / Math.log(1024)), units.length - 1);
        return `${(value / (1024 ** index)).toLocaleString("es-MX", {maximumFractionDigits: 2})} ${units[index]}`;
    }

    function values() {
        return Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field?.value ?? ""]));
    }

    function restoreQuery() {
        Object.entries(fields).forEach(([key, field]) => {
            if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement)) return;
            const fallback = key === "status" ? "ACTIVA" : key === "per_page" ? preferredPerPage : "";
            const value = ui.queryValue(key, fallback);
            if (field instanceof HTMLInputElement) {
                field.value = value;
            } else if ([...field.options].some((option) => option.value === value)) {
                field.value = value;
            }
        });
    }

    function movementLabel(item) {
        const countLabel = Number(item.evidencias_count ?? 0) > 0 ? ` · ${item.evidencias_count} archivo(s)` : "";
        return `${item.folio} · ${item.tipo} · ${item.estado}${countLabel}`;
    }

    function renderRows(items) {
        if (!(body instanceof HTMLElement)) return;

        if (!Array.isArray(items) || items.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-5">No se encontraron evidencias con los filtros actuales.</td></tr>';
            return;
        }

        body.innerHTML = items.map((item) => {
            const active = item.estado === "ACTIVA";
            const downloadUrl = `${root.dataset.detailBaseUrl}/${item.id}/descargar`;
            const deleteButton = canDelete && active
                ? `<button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${item.id}" data-delete-name="${ui.escapeHtml(item.nombre_original)}">Eliminar</button>`
                : "";
            const description = item.descripcion
                ? `<div class="small text-secondary text-truncate" style="max-width: 24rem" title="${ui.escapeHtml(item.descripcion)}">${ui.escapeHtml(item.descripcion)}</div>`
                : '<div class="small text-secondary">Sin descripción</div>';
            const state = active
                ? '<span class="badge text-bg-success">Activa</span>'
                : '<span class="badge text-bg-secondary">Eliminada</span>';

            return `
                <tr class="${active ? "" : "opacity-75"}">
                    <td>
                        <div class="fw-semibold text-break">${ui.escapeHtml(item.nombre_original)}</div>
                        ${description}
                        <div class="small font-monospace text-secondary" title="SHA-256">${ui.escapeHtml((item.checksum_sha256 ?? "sin-checksum").slice(0, 16))}…</div>
                    </td>
                    <td>
                        <div class="fw-semibold font-monospace">${ui.escapeHtml(item.movimiento?.folio ?? "—")}</div>
                        <div class="small text-secondary">${ui.escapeHtml(item.movimiento?.tipo ?? "")} · ${ui.escapeHtml(item.movimiento?.estado ?? "")}</div>
                    </td>
                    <td>
                        <div>${ui.escapeHtml(item.mime_type)}</div>
                        <div class="small text-secondary">${ui.escapeHtml(formatBytes(item.tamano_bytes))}</div>
                    </td>
                    <td>
                        <div>${ui.escapeHtml(item.usuario?.nombre ?? "—")}</div>
                        <div class="small text-secondary">${ui.escapeHtml(ui.formatDateTime(item.created_at))}</div>
                    </td>
                    <td>
                        ${state}
                        ${item.eliminado_at ? `<div class="small text-secondary mt-1">${ui.escapeHtml(ui.formatDateTime(item.eliminado_at))}</div>` : ""}
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm" role="group">
                            ${active ? `<a class="btn btn-outline-primary" href="${ui.escapeHtml(downloadUrl)}">Descargar</a>` : ""}
                            ${deleteButton}
                        </div>
                    </td>
                </tr>`;
        }).join("");

        body.querySelectorAll("[data-delete-id]").forEach((button) => {
            button.addEventListener("click", () => removeEvidence(
                Number(button.dataset.deleteId),
                button.dataset.deleteName ?? "esta evidencia"
            ));
        });
    }

    async function removeEvidence(id, name) {
        if (!Number.isInteger(id) || id <= 0) return;
        if (!window.confirm(`¿Eliminar ${name}? El metadato histórico permanecerá en la bitácora.`)) return;

        try {
            const {payload} = await ui.api(`${root.dataset.detailBaseUrl}/${id}`, {method: "DELETE"});
            ui.showAlert(alert, "success", payload.message);
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    async function load() {
        controller?.abort();
        controller = new AbortController();
        ui.clearAlert(alert);
        if (body) body.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando evidencias…</td></tr>';
        const current = values();
        const url = new URL(root.dataset.listUrl ?? "/api/evidencias", location.origin);
        Object.entries({...current, page}).forEach(([key, value]) => {
            if (value !== "" && value !== "all") url.searchParams.set(key, String(value));
        });
        ui.setQuery({...current, page});

        try {
            const {payload} = await ui.api(url.toString(), {signal: controller.signal});
            const data = payload.data ?? {};
            const meta = data.meta ?? {};
            renderRows(data.items ?? []);
            if (count) count.textContent = `${meta.total ?? 0} evidencia(s)`;
            if (total) total.textContent = String(meta.total ?? 0);
            if (pageLabel) pageLabel.textContent = `Página ${meta.page ?? 1} de ${meta.last_page ?? 1}`;
            ui.pagination(pagination, meta, (nextPage) => {
                page = nextPage;
                load();
            });
        } catch (error) {
            if (error?.name === "AbortError") return;
            renderRows([]);
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    async function loadOptions() {
        try {
            const {payload} = await ui.api(root.dataset.optionsUrl ?? "/api/evidencias/opciones");
            const data = payload.data ?? {};
            const movements = data.movements ?? [];
            ui.fillSelect(fields.movement_id, movements, (item) => item.id, movementLabel, "Todos");
            ui.fillSelect(uploadMovement, movements, (item) => item.id, movementLabel, "Selecciona un movimiento");
            const extensions = Array.isArray(data.allowed_extensions) ? data.allowed_extensions.join(", ") : "pdf, jpg, jpeg, png, webp";
            const maxMb = Number(data.max_bytes ?? 10485760) / 1048576;
            if (uploadHelp) uploadHelp.textContent = `Formatos: ${extensions}. Tamaño máximo: ${maxMb.toLocaleString("es-MX", {maximumFractionDigits: 2})} MB.`;
            restoreQuery();
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    async function loadStorageStatus() {
        try {
            const {payload} = await ui.api(root.dataset.storageStatusUrl ?? "/api/evidencias/estado-almacenamiento");
            const storage = payload.data?.storage ?? {};
            storageIndicator?.classList.remove("spinner-border", "spinner-border-sm");
            storageIndicator?.classList.add("badge", "rounded-pill", "text-bg-success");
            if (storageIndicator) storageIndicator.textContent = "OK";
            if (storageStatus) storageStatus.textContent = "Disponible";
            if (storageDetail) storageDetail.textContent = `${String(storage.driver ?? "").toUpperCase()} · conexión operativa`;
        } catch (error) {
            const storage = error?.payload?.data?.storage ?? {};
            storageIndicator?.classList.remove("spinner-border", "spinner-border-sm");
            storageIndicator?.classList.add("badge", "rounded-pill", "text-bg-danger");
            if (storageIndicator) storageIndicator.textContent = "Error";
            if (storageStatus) storageStatus.textContent = "No disponible";
            if (storageDetail) storageDetail.textContent = storage.message ?? ui.errorMessage(error);
        }
    }

    openUpload?.addEventListener("click", () => {
        if (!canUpload || !uploadModal || !(uploadForm instanceof HTMLFormElement)) return;
        uploadForm.reset();
        uploadForm.classList.remove("was-validated");
        ui.clearFieldErrors(uploadForm);
        const selected = fields.movement_id?.value ?? "";
        if (uploadMovement instanceof HTMLSelectElement && selected) uploadMovement.value = selected;
        uploadModal.show();
    });

    uploadForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!(uploadForm instanceof HTMLFormElement)) return;
        ui.clearFieldErrors(uploadForm);

        if (!uploadForm.checkValidity()) {
            uploadForm.classList.add("was-validated");
            return;
        }

        const movementId = uploadMovement?.value ?? "";
        const data = new FormData(uploadForm);
        data.delete("movement_id");
        if (uploadSubmit instanceof HTMLButtonElement) {
            uploadSubmit.disabled = true;
            uploadSubmit.textContent = "Cargando…";
        }

        try {
            const {payload} = await ui.api(`${root.dataset.uploadBaseUrl}/${encodeURIComponent(movementId)}/evidencias`, {
                method: "POST",
                body: data,
            });
            uploadModal?.hide();
            ui.showAlert(alert, "success", payload.message);
            if (fields.movement_id instanceof HTMLSelectElement) fields.movement_id.value = movementId;
            page = 1;
            await load();
        } catch (error) {
            ui.applyFieldErrors(uploadForm, error?.payload?.errors ?? {});
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        } finally {
            if (uploadSubmit instanceof HTMLButtonElement) {
                uploadSubmit.disabled = false;
                uploadSubmit.textContent = "Cargar evidencia";
            }
        }
    });

    form?.addEventListener("submit", (event) => {
        event.preventDefault();
        page = 1;
        load();
    });
    Object.entries(fields).forEach(([key, field]) => {
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement)) return;
        field.addEventListener(key === "q" ? "input" : "change", () => {
            page = 1;
            if (key === "q") {
                clearTimeout(debounce);
                debounce = setTimeout(load, 400);
            } else {
                load();
            }
        });
    });
    clearButton?.addEventListener("click", () => {
        form?.reset();
        if (fields.status) fields.status.value = "ACTIVA";
        if (fields.per_page) fields.per_page.value = preferredPerPage;
        page = 1;
        load();
    });

    loadStorageStatus();
    loadOptions();
});
