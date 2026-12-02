"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#kardex-app");
    if (!(root instanceof HTMLElement) || !window.SigimoInventory) return;

    const ui = window.SigimoInventory;
    const form = document.querySelector("#kardex-filters");
    const body = document.querySelector("#kardex-body");
    const alert = document.querySelector("#kardex-alert");
    const count = document.querySelector("#kardex-count");
    const pageLabel = document.querySelector("#kardex-page-label");
    const pagination = document.querySelector("#kardex-pagination");
    const fields = {
        product_id: document.querySelector("#kardex-product"),
        warehouse_id: document.querySelector("#kardex-warehouse"),
        type: document.querySelector("#kardex-type"),
        date_from: document.querySelector("#kardex-from"),
        date_to: document.querySelector("#kardex-to"),
    };
    const configuredPerPage = Number(root.dataset.preferredPerPage ?? "15");
    const preferredPerPage = [10, 15, 25, 50, 100].includes(configuredPerPage) ? configuredPerPage : 15;
    const preferredWarehouse = root.dataset.lastWarehouseId ?? "";
    let page = Number(ui.queryValue("page", "1")) || 1;
    let controller = null;

    function values() {
        return Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field?.value ?? ""]));
    }

    function restoreQuery() {
        Object.entries(fields).forEach(([key, field]) => {
            const defaultValue = key === "warehouse_id" ? preferredWarehouse : (field?.value ?? "");
            const value = ui.queryValue(key, defaultValue);
            if (field instanceof HTMLInputElement) field.value = value;
            if (field instanceof HTMLSelectElement && [...field.options].some((option) => option.value === value)) {
                field.value = value;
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

    function renderRows(items) {
        if (!(body instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-5">No hay movimientos para la combinación seleccionada.</td></tr>';
            return;
        }

        body.innerHTML = items.map((item) => {
            const positive = item.direccion === "entrada";
            const deltaClass = positive ? "text-success" : "text-danger";
            const compensation = item.es_compensatorio ? '<span class="badge text-bg-warning ms-1">Compensación</span>' : "";
            const state = item.estado === "ANULADO" ? '<span class="badge text-bg-secondary ms-1">Anulado</span>' : "";
            const route = item.tipo === "TRANSFERENCIA"
                ? `${ui.escapeHtml(item.origen?.codigo ?? "—")} → ${ui.escapeHtml(item.destino?.codigo ?? "—")}`
                : item.tipo === "ENTRADA"
                    ? `Destino ${ui.escapeHtml(item.destino?.codigo ?? "—")}`
                    : `Origen ${ui.escapeHtml(item.origen?.codigo ?? "—")}`;
            return `
                <tr>
                    <td>${ui.escapeHtml(ui.formatDateTime(item.fecha_movimiento))}</td>
                    <td><div class="font-monospace fw-semibold">${ui.escapeHtml(item.folio)}</div><div class="small text-secondary">${route}</div></td>
                    <td>${typeBadge(item.tipo)}${compensation}${state}</td>
                    <td><div>${ui.escapeHtml(item.motivo)}</div><div class="small text-secondary">${ui.escapeHtml(item.observaciones ?? "")}</div></td>
                    <td class="text-end fw-semibold ${deltaClass}">${positive ? "+" : ""}${ui.formatNumber(item.delta)}</td>
                    <td class="text-end">${item.stock_anterior === null ? "—" : ui.formatNumber(item.stock_anterior)}</td>
                    <td class="text-end fw-semibold">${item.stock_resultante === null ? "—" : ui.formatNumber(item.stock_resultante)}</td>
                    <td>${ui.escapeHtml(item.usuario_nombre)}</td>
                </tr>`;
        }).join("");
    }

    async function load() {
        const current = values();
        if (!current.product_id || !current.warehouse_id) {
            if (body) body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-5">Selecciona producto y almacén.</td></tr>';
            if (count) count.textContent = "Selecciona producto y almacén.";
            if (pagination) pagination.innerHTML = "";
            return;
        }

        controller?.abort();
        controller = new AbortController();
        ui.clearAlert(alert);
        if (body) body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando Kardex…</td></tr>';
        const url = new URL(root.dataset.kardexUrl ?? "/api/kardex", location.origin);
        Object.entries({...current, page, per_page: preferredPerPage}).forEach(([key, value]) => {
            if (value !== "" && value !== "all") url.searchParams.set(key, String(value));
        });
        ui.setQuery({...current, page});

        try {
            const {payload} = await ui.api(url.toString(), {signal: controller.signal});
            const data = payload.data ?? {};
            renderRows(data.items ?? []);
            const meta = data.meta ?? {};
            if (count) count.textContent = `${meta.total ?? 0} registro(s)`;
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
            const optionsUrl = new URL(root.dataset.optionsUrl ?? "/api/existencias/opciones", location.origin);
            optionsUrl.searchParams.set("include_inactive", "1");
            const {payload} = await ui.api(optionsUrl.toString());
            const data = payload.data ?? {};
            ui.fillSelect(fields.product_id, data.products ?? [], (item) => item.id, (item) => `${item.sku} · ${item.nombre}${item.activo === false ? " (inactivo)" : ""}`, "Selecciona un producto");
            ui.fillSelect(fields.warehouse_id, data.warehouses ?? [], (item) => item.id, (item) => `${item.codigo} · ${item.nombre}${item.activo === false ? " (inactivo)" : ""}`, "Selecciona un almacén");
            restoreQuery();
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    form?.addEventListener("submit", (event) => {
        event.preventDefault();
        if (!form.checkValidity()) {
            form.classList.add("was-validated");
            return;
        }
        const from = fields.date_from?.value ?? "";
        const to = fields.date_to?.value ?? "";
        if (from && to && from > to) {
            ui.showAlert(alert, "warning", "La fecha final debe ser igual o posterior a la fecha inicial.");
            return;
        }
        page = 1;
        load();
    });

    loadOptions();
});
