"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#inventory-app");
    if (!(root instanceof HTMLElement) || !window.SigimoInventory) return;

    const ui = window.SigimoInventory;
    const form = document.querySelector("#inventory-filters");
    const body = document.querySelector("#inventory-body");
    const alert = document.querySelector("#inventory-alert");
    const count = document.querySelector("#inventory-count");
    const pageLabel = document.querySelector("#inventory-page-label");
    const pagination = document.querySelector("#inventory-pagination");
    const clearButton = document.querySelector("#inventory-clear");
    const fields = {
        q: document.querySelector("#inventory-q"),
        warehouse_id: document.querySelector("#inventory-warehouse"),
        category_id: document.querySelector("#inventory-category"),
        product_id: document.querySelector("#inventory-product"),
        stock_status: document.querySelector("#inventory-status"),
        per_page: document.querySelector("#inventory-per-page"),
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

    function values() {
        return Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field?.value ?? ""]));
    }

    function restoreQuery() {
        Object.entries(fields).forEach(([key, field]) => {
            if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement)) return;
            const value = ui.queryValue(key, field.value);
            if (field instanceof HTMLInputElement) {
                field.value = value;
            } else if ([...field.options].some((option) => option.value === value)) {
                field.value = value;
            }
        });
    }

    function stockBadge(status) {
        const variants = {
            disponible: ["success", "Disponible"],
            bajo: ["warning", "Stock bajo"],
            agotado: ["danger", "Agotado"],
        };
        const [variant, label] = variants[status] ?? ["secondary", status];
        return `<span class="badge text-bg-${variant}">${ui.escapeHtml(label)}</span>`;
    }

    function renderRows(items) {
        if (!(body instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-5">No hay existencias que coincidan con los filtros.</td></tr>';
            return;
        }

        body.innerHTML = items.map((item) => {
            const kardex = `${root.dataset.kardexUrl}?product_id=${encodeURIComponent(item.producto_id)}&warehouse_id=${encodeURIComponent(item.almacen_id)}`;
            return `
                <tr>
                    <td>
                        <div class="fw-semibold">${ui.escapeHtml(item.producto_nombre)}</div>
                        <div class="small text-secondary">${ui.escapeHtml(item.sku)} · ${ui.escapeHtml(item.unidad_medida)}</div>
                    </td>
                    <td>${ui.escapeHtml(item.categoria_nombre)}</td>
                    <td>
                        <div class="fw-semibold">${ui.escapeHtml(item.almacen_nombre)}</div>
                        <div class="small text-secondary">${ui.escapeHtml(item.almacen_codigo)}</div>
                    </td>
                    <td class="text-end fw-semibold">${ui.formatNumber(item.cantidad)}</td>
                    <td class="text-end">${ui.formatNumber(item.stock_minimo)}</td>
                    <td>${stockBadge(item.estado_stock)}</td>
                    <td class="text-end">${ui.formatMoney(item.valor_referencial)}</td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="${ui.escapeHtml(kardex)}">Kardex</a></td>
                </tr>`;
        }).join("");
    }

    function renderSummary(summary) {
        const mapping = {
            "summary-products": summary?.productos ?? 0,
            "summary-warehouses": summary?.almacenes ?? 0,
            "summary-units": ui.formatNumber(summary?.unidades_totales ?? 0),
            "summary-low": summary?.stock_bajo ?? 0,
            "summary-out": summary?.agotados ?? 0,
            "summary-value": ui.formatMoney(summary?.valor_referencial ?? 0),
        };
        Object.entries(mapping).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) element.textContent = String(value);
        });
    }

    async function load() {
        controller?.abort();
        controller = new AbortController();
        ui.clearAlert(alert);
        if (body) body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando existencias…</td></tr>';

        const current = values();
        const url = new URL(root.dataset.listUrl ?? "/api/existencias", location.origin);
        Object.entries({...current, page}).forEach(([key, value]) => {
            if (value !== "" && value !== "all") url.searchParams.set(key, String(value));
        });
        ui.setQuery({...current, page});

        try {
            const {payload} = await ui.api(url.toString(), {signal: controller.signal});
            const data = payload.data ?? {};
            renderRows(data.items ?? []);
            renderSummary(data.summary ?? {});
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
            if (count) count.textContent = "No disponible";
        }
    }

    async function loadOptions() {
        try {
            const {payload} = await ui.api(root.dataset.optionsUrl ?? "/api/existencias/opciones");
            const data = payload.data ?? {};
            ui.fillSelect(fields.warehouse_id, data.warehouses ?? [], (item) => item.id, (item) => `${item.codigo} · ${item.nombre}`, "Todos");
            ui.fillSelect(fields.category_id, data.categories ?? [], (item) => item.id, (item) => item.nombre, "Todas");
            ui.fillSelect(fields.product_id, data.products ?? [], (item) => item.id, (item) => `${item.sku} · ${item.nombre}`, "Todos");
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
                window.clearTimeout(debounce);
                debounce = window.setTimeout(load, 400);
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
