"use strict";

(() => {
    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ?? "";

    const escapeHtml = (value) => String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");

    const number = new Intl.NumberFormat("es-MX", {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    });
    const money = new Intl.NumberFormat("es-MX", {
        style: "currency",
        currency: "MXN",
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
    const dateTime = new Intl.DateTimeFormat("es-MX", {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
    });

    async function api(url, options = {}) {
        const method = String(options.method ?? "GET").toUpperCase();
        const headers = new Headers(options.headers ?? {});
        headers.set("Accept", "application/json");

        if (!["GET", "HEAD"].includes(method)) {
            headers.set("X-CSRF-Token", csrfToken());
        }

        let body = options.body;

        if (body && typeof body === "object" && !(body instanceof FormData) && !(body instanceof URLSearchParams)) {
            headers.set("Content-Type", "application/json");
            body = JSON.stringify(body);
        }

        const response = await fetch(url, {
            ...options,
            method,
            headers,
            body,
            credentials: "same-origin",
        });
        let payload;

        try {
            payload = await response.json();
        } catch {
            payload = {
                success: false,
                message: "El servidor devolvió una respuesta que no puede interpretarse.",
                data: null,
                errors: {},
            };
        }

        if (!response.ok || payload?.success !== true) {
            const error = new Error(payload?.message ?? `La solicitud falló con HTTP ${response.status}.`);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return {response, payload};
    }

    function showAlert(element, type, message) {
        if (!(element instanceof HTMLElement)) return;
        element.className = `alert alert-${type}`;
        element.textContent = message;
        element.classList.remove("d-none");
        element.scrollIntoView({behavior: "smooth", block: "nearest"});
    }

    function clearAlert(element) {
        if (!(element instanceof HTMLElement)) return;
        element.className = "alert d-none";
        element.textContent = "";
    }

    function formatNumber(value) {
        const parsed = Number.parseFloat(String(value ?? "0"));
        return Number.isFinite(parsed) ? number.format(parsed) : "0";
    }

    function formatMoney(value) {
        const parsed = Number.parseFloat(String(value ?? "0"));
        return Number.isFinite(parsed) ? money.format(parsed) : money.format(0);
    }

    function formatDateTime(value) {
        const normalized = String(value ?? "").replace(" ", "T");
        const parsed = new Date(normalized);
        return Number.isNaN(parsed.getTime()) ? String(value ?? "—") : dateTime.format(parsed);
    }

    function fillSelect(select, items, valueBuilder, labelBuilder, placeholder = null) {
        if (!(select instanceof HTMLSelectElement)) return;
        const current = select.value;
        const options = [];

        if (placeholder !== null) {
            options.push(`<option value="">${escapeHtml(placeholder)}</option>`);
        }

        items.forEach((item) => {
            options.push(
                `<option value="${escapeHtml(valueBuilder(item))}">${escapeHtml(labelBuilder(item))}</option>`
            );
        });
        select.innerHTML = options.join("");

        if ([...select.options].some((option) => option.value === current)) {
            select.value = current;
        }
    }

    function pagination(container, meta, onPage) {
        if (!(container instanceof HTMLElement)) return;
        const page = Number(meta?.page ?? 1);
        const last = Number(meta?.last_page ?? 1);
        const pages = new Set([1, last, page - 2, page - 1, page, page + 1, page + 2]);
        const valid = [...pages].filter((item) => item >= 1 && item <= last).sort((a, b) => a - b);
        const parts = [];

        const button = (label, target, disabled = false, active = false) => `
            <li class="page-item ${disabled ? "disabled" : ""} ${active ? "active" : ""}">
                <button class="page-link" type="button" data-page="${target}" ${disabled ? "disabled" : ""}>${label}</button>
            </li>`;

        parts.push(button("Anterior", Math.max(1, page - 1), !meta?.has_previous));
        let previous = 0;
        valid.forEach((item) => {
            if (previous && item - previous > 1) {
                parts.push('<li class="page-item disabled"><span class="page-link">…</span></li>');
            }
            parts.push(button(String(item), item, false, item === page));
            previous = item;
        });
        parts.push(button("Siguiente", Math.min(last, page + 1), !meta?.has_next));
        container.innerHTML = parts.join("");
        container.querySelectorAll("button[data-page]").forEach((control) => {
            control.addEventListener("click", () => onPage(Number(control.dataset.page ?? 1)));
        });
    }

    function clearFieldErrors(form) {
        if (!(form instanceof HTMLFormElement)) return;
        form.querySelectorAll(".is-invalid").forEach((field) => field.classList.remove("is-invalid"));
        form.querySelectorAll("[data-error-for]").forEach((element) => {
            element.textContent = "";
        });
    }

    function applyFieldErrors(form, errors) {
        clearFieldErrors(form);
        if (!(form instanceof HTMLFormElement) || !errors || typeof errors !== "object") return;

        Object.entries(errors).forEach(([field, messages]) => {
            const control = form.elements.namedItem(field);
            const message = Array.isArray(messages) ? messages[0] : messages;
            if (control instanceof HTMLElement) control.classList.add("is-invalid");
            const target = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
            if (target instanceof HTMLElement) target.textContent = String(message ?? "Dato no válido.");
        });
    }

    function uuid() {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();
        const random = Math.random().toString(36).slice(2);
        return `sigimo-${Date.now()}-${random}-${Math.random().toString(36).slice(2)}`;
    }

    function setQuery(values) {
        const params = new URLSearchParams();
        Object.entries(values).forEach(([key, value]) => {
            const isDefaultPage = key === "page" && String(value) === "1";
            if (value !== null && value !== undefined && value !== "" && value !== "all" && !isDefaultPage) {
                params.set(key, String(value));
            }
        });
        const query = params.toString();
        history.replaceState(null, "", `${location.pathname}${query ? `?${query}` : ""}`);
    }

    function queryValue(key, fallback = "") {
        return new URLSearchParams(location.search).get(key) ?? fallback;
    }

    function errorMessage(error) {
        if (error?.status === 401) return "La sesión terminó. Inicia sesión nuevamente.";
        if (error?.status === 403) return "No tienes permiso para realizar esta operación o el token CSRF expiró.";
        return error instanceof Error ? error.message : "Ocurrió un error inesperado.";
    }

    window.SigimoInventory = {
        api,
        escapeHtml,
        showAlert,
        clearAlert,
        formatNumber,
        formatMoney,
        formatDateTime,
        fillSelect,
        pagination,
        clearFieldErrors,
        applyFieldErrors,
        uuid,
        setQuery,
        queryValue,
        errorMessage,
    };
})();
