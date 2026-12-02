"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#movements-app");
    if (!(root instanceof HTMLElement) || !window.SigimoInventory) return;

    const ui = window.SigimoInventory;
    const form = document.querySelector("#movements-filters");
    const body = document.querySelector("#movements-body");
    const alert = document.querySelector("#movements-alert");
    const count = document.querySelector("#movements-count");
    const pageLabel = document.querySelector("#movements-page-label");
    const pagination = document.querySelector("#movements-pagination");
    const clearButton = document.querySelector("#movements-clear");
    const canCancel = root.dataset.canCancel === "1";
    const canViewEvidence = root.dataset.canViewEvidence === "1";
    const detailElement = document.querySelector("#movement-detail-modal");
    const detailBody = document.querySelector("#movement-detail-body");
    const detailTitle = document.querySelector("#movement-detail-title");
    const detailModal = detailElement ? bootstrap.Modal.getOrCreateInstance(detailElement) : null;
    const cancelElement = document.querySelector("#movement-cancel-modal");
    const cancelModal = cancelElement ? bootstrap.Modal.getOrCreateInstance(cancelElement) : null;
    const cancelForm = document.querySelector("#movement-cancel-form");
    const cancelSubmit = document.querySelector("#movement-cancel-submit");
    const fields = {
        q: document.querySelector("#movement-q"),
        type: document.querySelector("#movement-type"),
        state: document.querySelector("#movement-state"),
        warehouse_id: document.querySelector("#movement-warehouse"),
        product_id: document.querySelector("#movement-product"),
        user_id: document.querySelector("#movement-user"),
        date_from: document.querySelector("#movement-from"),
        date_to: document.querySelector("#movement-to"),
        per_page: document.querySelector("#movement-per-page"),
    };
    const configuredPerPage = String(Number(root.dataset.preferredPerPage ?? "15"));
    const preferredPerPage = ["10", "15", "25", "50", "100"].includes(configuredPerPage)
        ? configuredPerPage
        : "15";
    if (fields.per_page instanceof HTMLSelectElement
        && [...fields.per_page.options].some((option) => option.value === preferredPerPage)) {
        fields.per_page.value = preferredPerPage;
    }
    let page = Number(ui.queryValue("page", "1")) || 1;
    let controller = null;
    let debounce = 0;
    let cancellationKey = null;

    function values() {
        return Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field?.value ?? ""]));
    }

    function restoreQuery() {
        Object.entries(fields).forEach(([key, field]) => {
            if (field instanceof HTMLInputElement) {
                field.value = ui.queryValue(key, field.value);
                return;
            }
            if (field instanceof HTMLSelectElement) {
                const value = ui.queryValue(key, field.value);
                if ([...field.options].some((option) => option.value === value)) field.value = value;
            }
        });
    }

    function typeBadge(type) {
        const map = {
            ENTRADA: ["success", "Entrada"],
            SALIDA: ["danger", "Salida"],
            TRANSFERENCIA: ["primary", "Transferencia"],
        };
        const [variant, label] = map[type] ?? ["secondary", type];
        return `<span class="badge text-bg-${variant}">${ui.escapeHtml(label)}</span>`;
    }

    function stateBadge(item) {
        if (item.estado === "ANULADO") return '<span class="badge text-bg-secondary">Anulado</span>';
        if (item.es_compensatorio) return '<span class="badge text-bg-warning">Compensatorio</span>';
        return '<span class="badge text-bg-success">Confirmado</span>';
    }

    function routeLabel(item) {
        if (item.tipo === "ENTRADA") {
            return `<span class="text-secondary">Destino:</span> ${ui.escapeHtml(item.destino?.codigo ?? "—")} · ${ui.escapeHtml(item.destino?.nombre ?? "")}`;
        }
        if (item.tipo === "SALIDA") {
            return `<span class="text-secondary">Origen:</span> ${ui.escapeHtml(item.origen?.codigo ?? "—")} · ${ui.escapeHtml(item.origen?.nombre ?? "")}`;
        }
        return `${ui.escapeHtml(item.origen?.codigo ?? "—")} → ${ui.escapeHtml(item.destino?.codigo ?? "—")}`;
    }

    function renderRows(items) {
        if (!(body instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            body.innerHTML = '<tr><td colspan="9" class="text-center text-secondary py-5">No hay movimientos que coincidan con los filtros.</td></tr>';
            return;
        }

        body.innerHTML = items.map((item) => {
            const cancelAllowed = canCancel
                && item.estado === "CONFIRMADO"
                && !item.es_compensatorio
                && !item.compensacion;
            const original = item.folio_original
                ? `<div class="small text-secondary">Compensa ${ui.escapeHtml(item.folio_original)}</div>`
                : "";
            const compensation = item.compensacion
                ? `<div class="small text-secondary">Compensación: ${ui.escapeHtml(item.compensacion.folio)}</div>`
                : "";
            return `
                <tr>
                    <td><div class="fw-semibold font-monospace">${ui.escapeHtml(item.folio)}</div>${original}${compensation}</td>
                    <td>${ui.escapeHtml(ui.formatDateTime(item.fecha_movimiento))}</td>
                    <td>${typeBadge(item.tipo)}</td>
                    <td>${routeLabel(item)}</td>
                    <td>${ui.escapeHtml(item.usuario?.nombre ?? "—")}</td>
                    <td class="text-end">${ui.escapeHtml(item.productos_count)}</td>
                    <td class="text-end">${ui.formatNumber(item.cantidad_total)}</td>
                    <td>${stateBadge(item)}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-primary" type="button" data-view-id="${item.id}">Ver</button>
                        ${canViewEvidence ? `<a class="btn btn-sm btn-outline-secondary" href="${ui.escapeHtml(`${root.dataset.evidenceUrl}?movement_id=${encodeURIComponent(item.id)}`)}">Evidencias</a>` : ""}
                        ${cancelAllowed ? `<button class="btn btn-sm btn-outline-danger" type="button" data-cancel-id="${item.id}" data-cancel-folio="${ui.escapeHtml(item.folio)}">Anular</button>` : ""}
                    </td>
                </tr>`;
        }).join("");

        body.querySelectorAll("[data-view-id]").forEach((button) => {
            button.addEventListener("click", () => showDetail(Number(button.dataset.viewId)));
        });
        body.querySelectorAll("[data-cancel-id]").forEach((button) => {
            button.addEventListener("click", () => openCancellation(Number(button.dataset.cancelId), button.dataset.cancelFolio ?? ""));
        });
    }

    function stockCell(before, after) {
        if (before === null || before === undefined) return "—";
        return `${ui.formatNumber(before)} → ${ui.formatNumber(after)}`;
    }

    function detailHtml(item) {
        const details = (item.detalles ?? []).map((detail) => `
            <tr>
                <td><div class="fw-semibold">${ui.escapeHtml(detail.producto_nombre)}</div><div class="small text-secondary">${ui.escapeHtml(detail.sku)}</div></td>
                <td class="text-end">${ui.formatNumber(detail.cantidad)} ${ui.escapeHtml(detail.unidad_medida)}</td>
                <td class="text-end">${ui.formatMoney(detail.precio_unitario_referencia ?? 0)}</td>
                <td class="text-end">${ui.escapeHtml(stockCell(detail.stock_origen_anterior, detail.stock_origen_resultante))}</td>
                <td class="text-end">${ui.escapeHtml(stockCell(detail.stock_destino_anterior, detail.stock_destino_resultante))}</td>
            </tr>`).join("");
        return `
            <div class="row g-3 mb-4">
                <div class="col-md-3"><div class="small text-secondary">Folio</div><div class="fw-semibold font-monospace">${ui.escapeHtml(item.folio)}</div></div>
                <div class="col-md-3"><div class="small text-secondary">Tipo</div><div>${typeBadge(item.tipo)}</div></div>
                <div class="col-md-3"><div class="small text-secondary">Estado</div><div>${stateBadge(item)}</div></div>
                <div class="col-md-3"><div class="small text-secondary">Fecha</div><div>${ui.escapeHtml(ui.formatDateTime(item.fecha_movimiento))}</div></div>
                <div class="col-md-6"><div class="small text-secondary">Origen</div><div>${ui.escapeHtml(item.origen ? `${item.origen.codigo} · ${item.origen.nombre}` : "No aplica")}</div></div>
                <div class="col-md-6"><div class="small text-secondary">Destino</div><div>${ui.escapeHtml(item.destino ? `${item.destino.codigo} · ${item.destino.nombre}` : "No aplica")}</div></div>
                <div class="col-md-6"><div class="small text-secondary">Responsable</div><div>${ui.escapeHtml(item.usuario?.nombre ?? "—")}</div></div>
                <div class="col-md-6"><div class="small text-secondary">Motivo</div><div>${ui.escapeHtml(item.motivo)}</div></div>
                <div class="col-12"><div class="small text-secondary">Observaciones</div><div>${ui.escapeHtml(item.observaciones ?? "Sin observaciones")}</div></div>
                ${item.folio_original ? `<div class="col-12"><div class="alert alert-warning mb-0">Este movimiento compensa al folio <strong>${ui.escapeHtml(item.folio_original)}</strong>.</div></div>` : ""}
                ${item.compensacion ? `<div class="col-12"><div class="alert alert-secondary mb-0">Fue anulado mediante <strong>${ui.escapeHtml(item.compensacion.folio)}</strong>.</div></div>` : ""}
                ${canViewEvidence ? `<div class="col-12"><a class="btn btn-outline-secondary btn-sm" href="${ui.escapeHtml(`${root.dataset.evidenceUrl}?movement_id=${encodeURIComponent(item.id)}`)}">Abrir evidencias de este movimiento</a></div>` : ""}
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light"><tr><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Precio ref.</th><th class="text-end">Stock origen</th><th class="text-end">Stock destino</th></tr></thead>
                    <tbody>${details || '<tr><td colspan="5" class="text-center text-secondary">Sin detalles.</td></tr>'}</tbody>
                </table>
            </div>`;
    }

    async function showDetail(id) {
        if (!detailModal || !(detailBody instanceof HTMLElement)) return;
        detailBody.innerHTML = '<div class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando…</div>';
        detailTitle.textContent = "Detalle del movimiento";
        detailModal.show();
        try {
            const {payload} = await ui.api(`${root.dataset.detailBaseUrl}/${id}`);
            const item = payload.data?.item ?? {};
            detailTitle.textContent = `Movimiento ${item.folio ?? ""}`;
            detailBody.innerHTML = detailHtml(item);
        } catch (error) {
            detailBody.innerHTML = `<div class="alert alert-danger">${ui.escapeHtml(ui.errorMessage(error))}</div>`;
        }
    }

    function openCancellation(id, folio) {
        if (!cancelModal || !(cancelForm instanceof HTMLFormElement)) return;
        cancelForm.reset();
        cancelForm.classList.remove("was-validated");
        ui.clearFieldErrors(cancelForm);
        document.querySelector("#movement-cancel-id").value = String(id);
        document.querySelector("#movement-cancel-title").textContent = `Anular ${folio}`;
        cancellationKey = ui.uuid();
        cancelModal.show();
    }

    cancelForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        ui.clearFieldErrors(cancelForm);
        if (!cancelForm.checkValidity()) {
            cancelForm.classList.add("was-validated");
            return;
        }

        const id = document.querySelector("#movement-cancel-id")?.value;
        const payload = {
            motivo: document.querySelector("#movement-cancel-reason")?.value ?? "",
            observaciones: document.querySelector("#movement-cancel-notes")?.value ?? "",
        };
        cancellationKey ??= ui.uuid();
        if (cancelSubmit instanceof HTMLButtonElement) {
            cancelSubmit.disabled = true;
            cancelSubmit.textContent = "Procesando…";
        }

        try {
            const {payload: responsePayload} = await ui.api(`${root.dataset.detailBaseUrl}/${id}/anulacion`, {
                method: "POST",
                headers: {"Idempotency-Key": cancellationKey},
                body: payload,
            });
            cancelModal?.hide();
            ui.showAlert(alert, "success", `${responsePayload.message} Folio: ${responsePayload.data?.compensation?.folio ?? ""}`);
            cancellationKey = null;
            await load();
        } catch (error) {
            ui.applyFieldErrors(cancelForm, error?.payload?.errors ?? {});
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        } finally {
            if (cancelSubmit instanceof HTMLButtonElement) {
                cancelSubmit.disabled = false;
                cancelSubmit.textContent = "Generar compensación";
            }
        }
    });

    async function load() {
        controller?.abort();
        controller = new AbortController();
        ui.clearAlert(alert);
        if (body) body.innerHTML = '<tr><td colspan="9" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando movimientos…</td></tr>';
        const current = values();
        const url = new URL(root.dataset.listUrl ?? "/api/movimientos", location.origin);
        Object.entries({...current, page}).forEach(([key, value]) => {
            if (value !== "" && value !== "all") url.searchParams.set(key, String(value));
        });
        ui.setQuery({...current, page});

        try {
            const {payload} = await ui.api(url.toString(), {signal: controller.signal});
            const data = payload.data ?? {};
            renderRows(data.items ?? []);
            const meta = data.meta ?? {};
            if (count) count.textContent = `${meta.total ?? 0} movimiento(s)`;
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
            const optionsUrl = new URL(root.dataset.optionsUrl ?? "/api/movimientos/opciones", location.origin);
            optionsUrl.searchParams.set("include_inactive", "1");
            const {payload} = await ui.api(optionsUrl.toString());
            const data = payload.data ?? {};
            ui.fillSelect(fields.warehouse_id, data.warehouses ?? [], (item) => item.id, (item) => `${item.codigo} · ${item.nombre}${item.activo === false ? " (inactivo)" : ""}`, "Todos");
            ui.fillSelect(fields.product_id, data.products ?? [], (item) => item.id, (item) => `${item.sku} · ${item.nombre}${item.activo === false ? " (inactivo)" : ""}`, "Todos");
            ui.fillSelect(fields.user_id, data.users ?? [], (item) => item.id, (item) => item.nombre, "Todos");
            restoreQuery();
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    form?.addEventListener("submit", (event) => {
        event.preventDefault();
        page = 1;
        load();
    });
    Object.entries(fields).forEach(([key, field]) => {
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement)) return;
        const eventName = key === "q" ? "input" : "change";
        field.addEventListener(eventName, () => {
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
        if (fields.per_page) fields.per_page.value = preferredPerPage;
        page = 1;
        load();
    });

    loadOptions();
});
