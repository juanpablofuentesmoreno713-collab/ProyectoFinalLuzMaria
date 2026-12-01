"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#reports-app");
    if (!(root instanceof HTMLElement) || !window.SigimoInventory) return;

    const ui = window.SigimoInventory;
    const alert = document.querySelector("#reports-alert");
    const form = document.querySelector("#reports-filters");
    const reportSelect = document.querySelector("#report-select");
    const description = document.querySelector("#report-description");
    const title = document.querySelector("#report-title");
    const generated = document.querySelector("#report-generated");
    const head = document.querySelector("#report-head");
    const body = document.querySelector("#report-body");
    const summary = document.querySelector("#report-summary");
    const count = document.querySelector("#report-count");
    const pageLabel = document.querySelector("#report-page-label");
    const pagination = document.querySelector("#report-pagination");
    const clearButton = document.querySelector("#report-clear");
    const fields = {
        q: document.querySelector("#report-q"),
        date_from: document.querySelector("#report-date-from"),
        date_to: document.querySelector("#report-date-to"),
        product_id: document.querySelector("#report-product"),
        category_id: document.querySelector("#report-category"),
        warehouse_id: document.querySelector("#report-warehouse"),
        user_id: document.querySelector("#report-user"),
        status: document.querySelector("#report-status"),
        movement_type: document.querySelector("#report-movement-type"),
        movement_status: document.querySelector("#report-movement-status"),
        module: document.querySelector("#report-module"),
        action: document.querySelector("#report-action"),
        per_page: document.querySelector("#report-per-page"),
    };
    let reports = [];
    let page = Number(ui.queryValue("page", "1")) || 1;
    let controller = null;
    let debounce = 0;
    let currentDefinition = null;

    const preferred = String(Number(root.dataset.preferredPerPage ?? "25"));
    if (fields.per_page instanceof HTMLSelectElement
        && [...fields.per_page.options].some((option) => option.value === preferred)) {
        fields.per_page.value = preferred;
    }

    function values() {
        return Object.fromEntries(Object.entries(fields).map(([key, field]) => [key, field?.value ?? ""]));
    }

    function selectedReport() {
        return reportSelect instanceof HTMLSelectElement ? reportSelect.value : "inventario-general";
    }

    function definition() {
        return reports.find((item) => item.id === selectedReport()) ?? reports[0] ?? null;
    }

    function visibleFilters() {
        return new Set(definition()?.filters ?? []);
    }

    function updateFilterVisibility() {
        currentDefinition = definition();
        const visible = visibleFilters();
        document.querySelectorAll("[data-filter]").forEach((container) => {
            const key = container.getAttribute("data-filter") ?? "";
            const always = ["report", "per_page"].includes(key);
            container.classList.toggle("d-none", !always && !visible.has(key));
        });
        if (description) description.textContent = currentDefinition?.description ?? "";
    }

    function query(includePage = true) {
        const params = new URLSearchParams();
        params.set("report", selectedReport());
        const allowed = visibleFilters();
        Object.entries(values()).forEach(([key, value]) => {
            if ((allowed.has(key) || key === "per_page") && value !== "" && value !== "all") {
                params.set(key, String(value));
            }
        });
        if (includePage && page > 1) params.set("page", String(page));
        return params;
    }

    function dataUrl() {
        const url = new URL(`${root.dataset.reportBaseUrl}/${encodeURIComponent(selectedReport())}`, location.origin);
        const params = query(true);
        params.delete("report");
        params.forEach((value, key) => url.searchParams.set(key, value));
        return url;
    }

    function exportUrl(format) {
        const url = new URL(`${root.dataset.reportBaseUrl}/${encodeURIComponent(selectedReport())}/exportar`, location.origin);
        const params = query(false);
        params.delete("report");
        params.delete("per_page");
        params.forEach((value, key) => url.searchParams.set(key, value));
        url.searchParams.set("format", format);
        return url;
    }

    function format(value, type) {
        if (value === null || value === undefined || value === "") return "—";
        switch (type) {
            case "integer": return Number(value).toLocaleString("es-MX", {maximumFractionDigits: 0});
            case "decimal": return ui.formatNumber(value);
            case "signed_decimal": {
                const numeric = Number(value);
                return `${numeric >= 0 ? "+" : ""}${ui.formatNumber(numeric)}`;
            }
            case "currency": return ui.formatMoney(value);
            case "datetime": return ui.formatDateTime(value);
            case "active": return Number(value) === 1 ? "Activo" : "Inactivo";
            case "stock_status": return {AGOTADO: "Agotado", STOCK_BAJO: "Stock bajo", DISPONIBLE: "Disponible"}[value] ?? value;
            case "movement_type": return {ENTRADA: "Entrada", SALIDA: "Salida", TRANSFERENCIA: "Transferencia"}[value] ?? value;
            case "movement_status": return {CONFIRMADO: "Confirmado", ANULADO: "Anulado", BORRADOR: "Borrador"}[value] ?? value;
            default: return String(value);
        }
    }

    function isNumeric(type) {
        return ["integer", "decimal", "signed_decimal", "currency"].includes(type);
    }

    function badge(value, type) {
        if (type === "active") {
            const active = Number(value) === 1;
            return `<span class="badge text-bg-${active ? "success" : "secondary"}">${active ? "Activo" : "Inactivo"}</span>`;
        }
        if (type === "stock_status") {
            const variants = {AGOTADO: "danger", STOCK_BAJO: "warning", DISPONIBLE: "success"};
            return `<span class="badge text-bg-${variants[value] ?? "secondary"}">${ui.escapeHtml(format(value, type))}</span>`;
        }
        if (type === "movement_status") {
            const variants = {CONFIRMADO: "success", ANULADO: "danger", BORRADOR: "secondary"};
            return `<span class="badge text-bg-${variants[value] ?? "secondary"}">${ui.escapeHtml(format(value, type))}</span>`;
        }
        if (type === "movement_type") {
            const variants = {ENTRADA: "success", SALIDA: "danger", TRANSFERENCIA: "primary"};
            return `<span class="badge text-bg-${variants[value] ?? "secondary"}">${ui.escapeHtml(format(value, type))}</span>`;
        }
        return null;
    }

    function renderTable(report, items) {
        const columns = report?.columns ?? [];
        if (head) head.innerHTML = columns.map((column) => `<th class="${isNumeric(column.type) ? "text-end" : ""}">${ui.escapeHtml(column.label)}</th>`).join("");
        if (!(body instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            body.innerHTML = `<tr><td colspan="${Math.max(1, columns.length)}" class="text-center text-secondary py-5">No hay registros para los filtros aplicados.</td></tr>`;
            return;
        }
        body.innerHTML = items.map((item) => `<tr>${columns.map((column) => {
            const value = item?.[column.key];
            const special = badge(value, column.type);
            return `<td class="${isNumeric(column.type) ? "text-end text-nowrap" : ""}">${special ?? ui.escapeHtml(format(value, column.type))}</td>`;
        }).join("")}</tr>`).join("");
    }

    function renderSummary(report, values) {
        if (!(summary instanceof HTMLElement)) return;
        const definitions = report?.summary ?? [];
        summary.innerHTML = definitions.map((item) => `
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-secondary">${ui.escapeHtml(item.label)}</div>
                        <div class="h5 mb-0 mt-1">${ui.escapeHtml(format(values?.[item.key], item.type))}</div>
                    </div>
                </div>
            </div>`).join("");
    }

    function restoreQuery() {
        const params = new URLSearchParams(location.search);
        if (reportSelect instanceof HTMLSelectElement) {
            const requested = params.get("report") ?? "inventario-general";
            reportSelect.value = [...reportSelect.options].some((option) => option.value === requested)
                ? requested
                : (reports[0]?.id ?? "");
        }
        Object.entries(fields).forEach(([key, field]) => {
            const value = params.get(key);
            if (value !== null && field instanceof HTMLInputElement) field.value = value;
            if (value !== null && field instanceof HTMLSelectElement && [...field.options].some((option) => option.value === value)) field.value = value;
        });
        page = Number(params.get("page") ?? "1") || 1;
        updateFilterVisibility();
    }

    async function load() {
        const reportId = selectedReport();
        if (reportId === "kardex" && !fields.product_id?.value) {
            ui.showAlert(alert, "info", "Selecciona un producto para generar el Kardex.");
            renderTable({columns: currentDefinition?.columns ?? []}, []);
            return;
        }
        controller?.abort();
        controller = new AbortController();
        ui.clearAlert(alert);
        if (body) body.innerHTML = `<tr><td colspan="${Math.max(1, currentDefinition?.columns?.length ?? 1)}" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Generando informe…</td></tr>`;
        const queryParams = query(true);
        history.replaceState(null, "", `${location.pathname}?${queryParams.toString()}`);

        try {
            const {payload} = await ui.api(dataUrl().toString(), {signal: controller.signal});
            const data = payload.data ?? {};
            currentDefinition = data.report ?? currentDefinition;
            if (title) title.textContent = currentDefinition?.title ?? "Informe";
            if (generated) generated.textContent = `Generado: ${ui.formatDateTime(data.generated_at)} · Los totales consideran todo el conjunto filtrado.`;
            renderTable(currentDefinition, data.items ?? []);
            renderSummary(currentDefinition, data.summary ?? {});
            const meta = data.meta ?? {};
            if (count) count.textContent = `${Number(meta.total ?? 0).toLocaleString("es-MX")} registro(s)`;
            if (pageLabel) pageLabel.textContent = `Página ${meta.page ?? 1} de ${meta.last_page ?? 1}`;
            ui.pagination(pagination, meta, (nextPage) => {
                page = nextPage;
                load();
            });
        } catch (error) {
            if (error?.name === "AbortError") return;
            ui.showAlert(alert, "danger", ui.errorMessage(error));
            renderTable(currentDefinition, []);
            if (count) count.textContent = "No disponible";
        }
    }

    async function loadOptions() {
        try {
            const {payload} = await ui.api(root.dataset.optionsUrl ?? "/api/reportes/opciones");
            const data = payload.data ?? {};
            reports = Array.isArray(data.reports) ? data.reports : [];
            ui.fillSelect(reportSelect, reports, (item) => item.id, (item) => item.title);
            ui.fillSelect(fields.product_id, data.products ?? [], (item) => item.id, (item) => `${item.sku} · ${item.nombre}${item.activo ? "" : " (inactivo)"}`, "Todos");
            ui.fillSelect(fields.category_id, data.categories ?? [], (item) => item.id, (item) => `${item.nombre}${item.activo ? "" : " (inactiva)"}`, "Todas");
            ui.fillSelect(fields.warehouse_id, data.warehouses ?? [], (item) => item.id, (item) => `${item.codigo} · ${item.nombre}${item.activo ? "" : " (inactivo)"}`, "Todos");
            ui.fillSelect(fields.user_id, data.users ?? [], (item) => item.id, (item) => `${item.nombre}${item.activo ? "" : " (inactivo)"}`, "Todos");
            ui.fillSelect(fields.module, data.modules ?? [], (item) => item, (item) => item, "Todos");
            ui.fillSelect(fields.action, data.actions ?? [], (item) => item, (item) => item, "Todas");
            restoreQuery();
            await load();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    async function download(format, button) {
        const original = button.textContent;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generando';
        ui.clearAlert(alert);
        try {
            const response = await fetch(exportUrl(format), {
                credentials: "same-origin",
                headers: {Accept: "application/octet-stream, application/json"},
            });
            if (!response.ok) {
                let message = `La exportación falló con HTTP ${response.status}.`;
                try {
                    const payload = await response.json();
                    message = payload?.message ?? message;
                } catch {}
                throw new Error(message);
            }
            const blob = await response.blob();
            const disposition = response.headers.get("Content-Disposition") ?? "";
            const utf = disposition.match(/filename\*=UTF-8''([^;]+)/i);
            const simple = disposition.match(/filename="([^"]+)"/i);
            const filename = utf ? decodeURIComponent(utf[1]) : simple?.[1] ?? `informe.${format}`;
            const objectUrl = URL.createObjectURL(blob);
            const anchor = document.createElement("a");
            anchor.href = objectUrl;
            anchor.download = filename;
            document.body.append(anchor);
            anchor.click();
            anchor.remove();
            URL.revokeObjectURL(objectUrl);
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        } finally {
            button.disabled = false;
            button.textContent = original;
        }
    }

    form?.addEventListener("submit", (event) => {
        event.preventDefault();
        page = 1;
        load();
    });

    reportSelect?.addEventListener("change", () => {
        page = 1;
        updateFilterVisibility();
        load();
    });

    Object.entries(fields).forEach(([key, field]) => {
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement)) return;
        const eventName = key === "q" ? "input" : "change";
        field.addEventListener(eventName, () => {
            page = 1;
            if (key === "q") {
                window.clearTimeout(debounce);
                debounce = window.setTimeout(load, 450);
            } else {
                load();
            }
        });
    });

    clearButton?.addEventListener("click", () => {
        form?.reset();
        if (fields.per_page) fields.per_page.value = preferred;
        page = 1;
        updateFilterVisibility();
        load();
    });

    document.querySelectorAll("[data-export-format]").forEach((button) => {
        button.addEventListener("click", () => download(button.dataset.exportFormat ?? "csv", button));
    });

    loadOptions();
});
