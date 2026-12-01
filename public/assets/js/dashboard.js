"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#dashboard-app");
    if (!(root instanceof HTMLElement) || !window.SigimoInventory) return;

    const ui = window.SigimoInventory;
    const alert = document.querySelector("#dashboard-alert");
    const form = document.querySelector("#dashboard-filters");
    const dateFrom = document.querySelector("#dashboard-date-from");
    const dateTo = document.querySelector("#dashboard-date-to");
    const generatedAt = document.querySelector("#dashboard-generated-at");
    const movementsBody = document.querySelector("#dashboard-movements-body");
    const lowStock = document.querySelector("#dashboard-low-stock");
    let movementChart = null;
    let warehouseChart = null;
    let controller = null;

    const bytes = new Intl.NumberFormat("es-MX", {
        style: "unit",
        unit: "megabyte",
        maximumFractionDigits: 2,
    });

    function metric(id, value, title = "") {
        const element = document.querySelector(`#metric-${CSS.escape(id)}`);
        if (!(element instanceof HTMLElement)) return;
        element.textContent = String(value);
        if (title) element.title = title;
    }

    function typeBadge(type, compensatory = false) {
        const variants = {
            ENTRADA: ["success", "Entrada"],
            SALIDA: ["danger", "Salida"],
            TRANSFERENCIA: ["primary", "Transferencia"],
        };
        const [variant, label] = variants[type] ?? ["secondary", type];
        return `<span class="badge text-bg-${variant}">${ui.escapeHtml(label)}</span>${compensatory ? '<span class="badge text-bg-warning ms-1">Compensatorio</span>' : ""}`;
    }

    function renderMetrics(metrics) {
        metric("products", Number(metrics?.productos_activos ?? 0).toLocaleString("es-MX"));
        metric("inventory-value", ui.formatMoney(metrics?.valor_inventario ?? 0));
        metric("low-stock", Number(metrics?.productos_stock_bajo ?? 0).toLocaleString("es-MX"));
        metric("out-of-stock", Number(metrics?.productos_agotados ?? 0).toLocaleString("es-MX"));
        metric("warehouses", Number(metrics?.almacenes_activos ?? 0).toLocaleString("es-MX"));
        metric("categories", Number(metrics?.categorias_activas ?? 0).toLocaleString("es-MX"));
        metric("users", Number(metrics?.usuarios_activos ?? 0).toLocaleString("es-MX"));
        const evidenceBytes = Number(metrics?.evidencias_bytes ?? 0) / (1024 * 1024);
        metric(
            "evidences",
            Number(metrics?.evidencias_activas ?? 0).toLocaleString("es-MX"),
            `${bytes.format(Number.isFinite(evidenceBytes) ? evidenceBytes : 0)} almacenados`
        );
    }

    function renderMovements(items) {
        if (!(movementsBody instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            movementsBody.innerHTML = '<tr><td colspan="7" class="text-center text-secondary py-5">No hay movimientos registrados.</td></tr>';
            return;
        }

        movementsBody.innerHTML = items.map((item) => {
            const origin = item.origen ? ui.escapeHtml(item.origen) : "—";
            const destination = item.destino ? ui.escapeHtml(item.destino) : "—";
            const route = item.tipo === "TRANSFERENCIA" ? `${origin}<br><span class="text-secondary">→ ${destination}</span>`
                : item.tipo === "ENTRADA" ? destination : origin;
            const href = `${root.dataset.movementsUrl ?? "/movimientos"}?q=${encodeURIComponent(item.folio ?? "")}`;
            const folio = root.dataset.canViewMovements === "1"
                ? `<a class="fw-semibold text-decoration-none" href="${ui.escapeHtml(href)}">${ui.escapeHtml(item.folio)}</a>`
                : `<span class="fw-semibold">${ui.escapeHtml(item.folio)}</span>`;
            return `<tr>
                <td class="text-nowrap">${ui.escapeHtml(ui.formatDateTime(item.fecha_movimiento))}</td>
                <td>${folio}</td>
                <td>${typeBadge(item.tipo, item.es_compensatorio)}</td>
                <td>${route}</td>
                <td class="text-end">${ui.escapeHtml(ui.formatNumber(item.cantidad_total))}</td>
                <td>${ui.escapeHtml(item.usuario)}</td>
                <td class="text-center"><span class="badge text-bg-secondary">${Number(item.evidencias ?? 0)}</span></td>
            </tr>`;
        }).join("");
    }

    function renderLowStock(items) {
        if (!(lowStock instanceof HTMLElement)) return;
        if (!Array.isArray(items) || items.length === 0) {
            lowStock.innerHTML = '<div class="list-group-item text-center text-secondary py-5">No hay alertas de abastecimiento.</div>';
            return;
        }

        lowStock.innerHTML = items.map((item) => {
            const variant = item.estado === "agotado" ? "danger" : "warning";
            const label = item.estado === "agotado" ? "Agotado" : "Stock bajo";
            const kardex = `${root.dataset.kardexUrl ?? "/kardex"}?product_id=${encodeURIComponent(item.id ?? "")}`;
            const tag = root.dataset.canViewKardex === "1" ? "a" : "div";
            const href = root.dataset.canViewKardex === "1" ? ` href="${ui.escapeHtml(kardex)}"` : "";
            const actionClass = root.dataset.canViewKardex === "1" ? " list-group-item-action" : "";
            return `<${tag} class="list-group-item${actionClass}"${href}>
                <div class="d-flex justify-content-between gap-3">
                    <div>
                        <div class="fw-semibold">${ui.escapeHtml(item.nombre)}</div>
                        <div class="small text-secondary">${ui.escapeHtml(item.sku)} · mínimo ${ui.escapeHtml(ui.formatNumber(item.stock_minimo))}</div>
                    </div>
                    <div class="text-end">
                        <span class="badge text-bg-${variant}">${label}</span>
                        <div class="small mt-1">${ui.escapeHtml(ui.formatNumber(item.cantidad_total))}</div>
                    </div>
                </div>
            </${tag}>`;
        }).join("");
    }

    function chartDefaults() {
        const dark = document.documentElement.getAttribute("data-bs-theme") === "dark";
        return {
            text: dark ? "#dee2e6" : "#495057",
            grid: dark ? "rgba(255,255,255,.08)" : "rgba(0,0,0,.08)",
        };
    }

    function renderCharts(series, warehouses) {
        if (typeof window.Chart !== "function") {
            ui.showAlert(alert, "warning", "Los indicadores se cargaron, pero Chart.js no está disponible. Verifica la conexión o CHART_JS_URL.");
            return;
        }

        const colors = chartDefaults();
        window.Chart.defaults.color = colors.text;
        movementChart?.destroy();
        warehouseChart?.destroy();
        const movementCanvas = document.querySelector("#movement-chart");
        const warehouseCanvas = document.querySelector("#warehouse-chart");

        if (movementCanvas instanceof HTMLCanvasElement) {
            movementChart = new window.Chart(movementCanvas, {
                type: "line",
                data: {
                    labels: series.map((item) => item.etiqueta),
                    datasets: [
                        {label: "Entradas", data: series.map((item) => Number(item.entradas ?? 0)), borderColor: "#198754", backgroundColor: "rgba(25,135,84,.12)", tension: .25, fill: true},
                        {label: "Salidas", data: series.map((item) => Number(item.salidas ?? 0)), borderColor: "#dc3545", backgroundColor: "rgba(220,53,69,.08)", tension: .25, fill: true},
                        {label: "Transferencias", data: series.map((item) => Number(item.transferencias ?? 0)), borderColor: "#0d6efd", backgroundColor: "rgba(13,110,253,.06)", tension: .25, fill: false},
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {mode: "index", intersect: false},
                    scales: {
                        y: {beginAtZero: true, grid: {color: colors.grid}},
                        x: {grid: {display: false}},
                    },
                    plugins: {legend: {position: "bottom"}},
                },
            });
        }

        if (warehouseCanvas instanceof HTMLCanvasElement) {
            warehouseChart = new window.Chart(warehouseCanvas, {
                type: "bar",
                data: {
                    labels: warehouses.map((item) => item.codigo),
                    datasets: [{
                        label: "Valor referencial",
                        data: warehouses.map((item) => Number(item.valor ?? 0)),
                        backgroundColor: "rgba(13,110,253,.65)",
                        borderColor: "#0d6efd",
                        borderWidth: 1,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: "y",
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {color: colors.grid},
                            ticks: {callback: (value) => ui.formatMoney(value)},
                        },
                        y: {grid: {display: false}},
                    },
                    plugins: {
                        legend: {display: false},
                        tooltip: {callbacks: {label: (context) => ui.formatMoney(context.raw)}},
                    },
                },
            });
        }
    }

    async function load() {
        controller?.abort();
        controller = new AbortController();
        ui.clearAlert(alert);
        const url = new URL(root.dataset.apiUrl ?? "/api/dashboard", location.origin);
        if (dateFrom?.value) url.searchParams.set("date_from", dateFrom.value);
        if (dateTo?.value) url.searchParams.set("date_to", dateTo.value);
        if (movementsBody) movementsBody.innerHTML = '<tr><td colspan="7" class="text-center text-secondary py-5"><span class="spinner-border spinner-border-sm me-2"></span>Cargando…</td></tr>';

        try {
            const {payload} = await ui.api(url.toString(), {signal: controller.signal});
            const data = payload.data ?? {};
            if (dateFrom instanceof HTMLInputElement) dateFrom.value = data.filters?.date_from ?? "";
            if (dateTo instanceof HTMLInputElement) dateTo.value = data.filters?.date_to ?? "";
            ui.setQuery(data.filters ?? {});
            renderMetrics(data.metrics ?? {});
            renderMovements(data.latest_movements ?? []);
            renderLowStock(data.low_stock_products ?? []);
            renderCharts(data.movement_series ?? [], data.warehouse_distribution ?? []);
            if (generatedAt) generatedAt.textContent = ui.formatDateTime(data.generated_at);
        } catch (error) {
            if (error?.name === "AbortError") return;
            ui.showAlert(alert, "danger", ui.errorMessage(error));
            renderMovements([]);
            renderLowStock([]);
        }
    }

    form?.addEventListener("submit", (event) => {
        event.preventDefault();
        load();
    });

    const params = new URLSearchParams(location.search);
    if (dateFrom instanceof HTMLInputElement) dateFrom.value = params.get("date_from") ?? "";
    if (dateTo instanceof HTMLInputElement) dateTo.value = params.get("date_to") ?? "";
    load();
});
