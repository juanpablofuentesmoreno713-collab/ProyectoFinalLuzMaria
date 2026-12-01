"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const root = document.querySelector("#movement-form-app");
    if (!(root instanceof HTMLElement) || !window.SigimoInventory) return;

    const ui = window.SigimoInventory;
    const type = root.dataset.movementType ?? "ENTRADA";
    const form = document.querySelector("#movement-form");
    const rowsContainer = document.querySelector("#movement-detail-rows");
    const template = document.querySelector("#movement-row-template");
    const addButton = document.querySelector("#movement-add-row");
    const submitButton = document.querySelector("#movement-submit");
    const origin = document.querySelector("#movement-origin");
    const destination = document.querySelector("#movement-destination");
    const alert = document.querySelector("#movement-form-alert");
    const detailsError = document.querySelector("#movement-details-error");
    let products = [];
    let warehouses = [];
    let availability = new Map();
    let idempotencyKey = null;
    const preferredWarehouse = root.dataset.lastWarehouseId ?? "";

    const isSelect = (value) => value instanceof HTMLSelectElement;

    function warehouseOptions(select) {
        if (!isSelect(select)) return;
        ui.fillSelect(select, warehouses, (item) => item.id, (item) => `${item.codigo} · ${item.nombre}`, "Selecciona un almacén");
    }

    function selectPreferredWarehouse() {
        if (preferredWarehouse === "") return;
        const target = type === "ENTRADA" ? destination : origin;
        if (isSelect(target) && [...target.options].some((option) => option.value === preferredWarehouse)) {
            target.value = preferredWarehouse;
        }
        updateDestinationRestrictions();
    }

    async function persistLastWarehouse(value) {
        if (!value) return;
        try {
            await ui.api(root.dataset.preferencesUrl ?? "/api/preferencias", {
                method: "PUT",
                body: {last_warehouse_id: Number(value)},
            });
        } catch (error) {
            console.warn("No fue posible guardar el último almacén seleccionado.", error);
        }
    }

    function productOptions(select, current = "") {
        if (!isSelect(select)) return;
        ui.fillSelect(select, products, (item) => item.id, (item) => `${item.sku} · ${item.nombre}`, "Selecciona un producto");
        if ([...select.options].some((option) => option.value === String(current))) select.value = String(current);
    }

    function rows() {
        return [...(rowsContainer?.querySelectorAll("[data-detail-row]") ?? [])];
    }

    function productById(id) {
        return products.find((item) => String(item.id) === String(id)) ?? null;
    }

    function updateDestinationRestrictions() {
        if (!isSelect(origin) || !isSelect(destination)) return;
        [...destination.options].forEach((option) => {
            option.disabled = option.value !== "" && option.value === origin.value;
        });
        if (destination.value !== "" && destination.value === origin.value) destination.value = "";
    }

    function updateRow(row) {
        const select = row.querySelector("[data-product]");
        const quantity = row.querySelector("[data-quantity]");
        const unit = row.querySelector("[data-unit]");
        const meta = row.querySelector("[data-product-meta]");
        const available = row.querySelector("[data-available]");
        const product = productById(select?.value ?? "");

        if (unit) unit.textContent = product?.unidad_medida ?? "u.";
        if (meta) {
            meta.textContent = product
                ? `Precio de referencia: ${ui.formatMoney(product.precio_unitario)} · Stock mínimo: ${ui.formatNumber(product.stock_minimo)}`
                : "";
        }

        if (available) {
            const stock = availability.get(String(product?.id ?? "")) ?? "0.000";
            available.textContent = type === "ENTRADA"
                ? "No aplica"
                : (product ? `${ui.formatNumber(stock)} ${product.unidad_medida}` : "—");
            if (quantity instanceof HTMLInputElement) {
                if (type === "ENTRADA" || !product) {
                    quantity.removeAttribute("max");
                } else {
                    quantity.max = stock;
                }
            }
        }
    }

    function clearRowErrors(row) {
        row.querySelector("[data-product]")?.classList.remove("is-invalid");
        row.querySelector("[data-quantity]")?.classList.remove("is-invalid");
        const productError = row.querySelector("[data-product-error]");
        const quantityError = row.querySelector("[data-quantity-error]");
        if (productError) productError.textContent = "";
        if (quantityError) quantityError.textContent = "";
    }

    function addRow(productId = "", quantityValue = "") {
        if (!(template instanceof HTMLTemplateElement) || !(rowsContainer instanceof HTMLElement)) return;
        if (rows().length >= 100) {
            ui.showAlert(alert, "warning", "Un movimiento admite como máximo 100 productos.");
            return;
        }

        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector("[data-detail-row]");
        const select = fragment.querySelector("[data-product]");
        const quantity = fragment.querySelector("[data-quantity]");
        productOptions(select, productId);
        if (quantity instanceof HTMLInputElement) quantity.value = quantityValue;
        select?.addEventListener("change", () => {
            clearRowErrors(row);
            updateRow(row);
        });
        quantity?.addEventListener("input", () => clearRowErrors(row));
        fragment.querySelector("[data-remove-row]")?.addEventListener("click", () => {
            row.remove();
            if (rows().length === 0) addRow();
        });
        rowsContainer.append(fragment);
        updateRow(rows().at(-1));
    }

    async function loadAvailability() {
        availability = new Map();
        rows().forEach(updateRow);
        if (type === "ENTRADA" || !isSelect(origin) || origin.value === "") return;

        const url = new URL(root.dataset.availabilityUrl ?? "/api/existencias/disponibilidad", location.origin);
        url.searchParams.set("warehouse_id", origin.value);

        try {
            const {payload} = await ui.api(url.toString());
            (payload.data?.items ?? []).forEach((item) => availability.set(String(item.producto_id), String(item.cantidad)));
            rows().forEach(updateRow);
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
        }
    }

    function clientPayload() {
        const details = [];
        const seen = new Set();
        let valid = true;
        if (detailsError) detailsError.textContent = "";

        rows().forEach((row, index) => {
            clearRowErrors(row);
            const select = row.querySelector("[data-product]");
            const quantityInput = row.querySelector("[data-quantity]");
            const productError = row.querySelector("[data-product-error]");
            const quantityError = row.querySelector("[data-quantity-error]");
            const productId = select?.value ?? "";
            const quantity = quantityInput?.value ?? "";

            if (!productId) {
                select?.classList.add("is-invalid");
                if (productError) productError.textContent = "Selecciona un producto.";
                valid = false;
            } else if (seen.has(productId)) {
                select?.classList.add("is-invalid");
                if (productError) productError.textContent = "El producto está repetido.";
                valid = false;
            } else {
                seen.add(productId);
            }

            const numeric = Number.parseFloat(quantity);
            if (!Number.isFinite(numeric) || numeric <= 0) {
                quantityInput?.classList.add("is-invalid");
                if (quantityError) quantityError.textContent = "Indica una cantidad mayor que cero.";
                valid = false;
            }

            if (type !== "ENTRADA" && productId) {
                const stock = Number.parseFloat(availability.get(productId) ?? "0");
                if (Number.isFinite(numeric) && numeric > stock) {
                    quantityInput?.classList.add("is-invalid");
                    if (quantityError) quantityError.textContent = `La cantidad supera la existencia disponible (${ui.formatNumber(stock)}).`;
                    valid = false;
                }
            }

            details.push({
    producto_id: productId,
    cantidad: quantity,
    index
});
        });

        if (details.length === 0) {
            if (detailsError) detailsError.textContent = "Agrega al menos un producto.";
            valid = false;
        }

        const payload = {
            almacen_origen_id: isSelect(origin) ? origin.value : null,
            almacen_destino_id: isSelect(destination) ? destination.value : null,
            motivo: document.querySelector("#movement-reason")?.value ?? "",
            observaciones: document.querySelector("#movement-notes")?.value ?? "",
            detalles: details.map(({producto_id, cantidad}) => ({producto_id, cantidad})),
        };

        return {payload, valid};
    }

    function applyServerErrors(errors) {
        ui.applyFieldErrors(form, errors);
        if (!errors || typeof errors !== "object") return;

        Object.entries(errors).forEach(([field, messages]) => {
            const match = /^detalles\.(\d+)\.(producto_id|cantidad)$/.exec(field);
            if (!match) {
                if (field === "detalles" && detailsError) {
                    detailsError.textContent = Array.isArray(messages) ? messages[0] : String(messages);
                }
                return;
            }

            const row = rows()[Number(match[1])];
            if (!row) return;
            const isProduct = match[2] === "producto_id";
            const control = row.querySelector(isProduct ? "[data-product]" : "[data-quantity]");
            const target = row.querySelector(isProduct ? "[data-product-error]" : "[data-quantity-error]");
            control?.classList.add("is-invalid");
            if (target) target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
        });
    }

    async function loadOptions() {
        try {
            const {payload} = await ui.api(root.dataset.optionsUrl ?? "/api/movimientos/opciones");
            products = payload.data?.products ?? [];
            warehouses = payload.data?.warehouses ?? [];
            warehouseOptions(origin);
            warehouseOptions(destination);
            selectPreferredWarehouse();
            addRow();
            await loadAvailability();
        } catch (error) {
            ui.showAlert(alert, "danger", ui.errorMessage(error));
            if (submitButton instanceof HTMLButtonElement) submitButton.disabled = true;
        }
    }

    origin?.addEventListener("change", async () => {
        updateDestinationRestrictions();
        if (type !== "ENTRADA") void persistLastWarehouse(origin.value);
        await loadAvailability();
    });
    destination?.addEventListener("change", () => {
        updateDestinationRestrictions();
        if (type === "ENTRADA") void persistLastWarehouse(destination.value);
    });
    addButton?.addEventListener("click", () => addRow());

    form?.addEventListener("submit", async (event) => {
        event.preventDefault();
        ui.clearAlert(alert);
        ui.clearFieldErrors(form);
        form.classList.add("was-validated");

        if (!form.checkValidity()) return;
        const {payload, valid} = clientPayload();
        if (!valid) return;

        idempotencyKey ??= ui.uuid();
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
            submitButton.dataset.originalText = submitButton.textContent ?? "Confirmar";
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando…';
        }

        try {
            const {payload: responsePayload} = await ui.api(root.dataset.submitUrl, {
                method: "POST",
                headers: {"Idempotency-Key": idempotencyKey},
                body: payload,
            });
            const movement = responsePayload.data?.movement ?? {};
            const replayed = responsePayload.data?.replayed === true;
            ui.showAlert(
                alert,
                "success",
                `${replayed ? "La operación ya estaba registrada" : "Movimiento confirmado"}. Folio: ${movement.folio ?? "sin folio"}.`
            );
            form.querySelectorAll("input, select, textarea, button").forEach((control) => {
                if (control !== submitButton) control.disabled = true;
            });
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.textContent = "Movimiento registrado";
            }
            const historyLink = document.createElement("a");
            historyLink.className = "btn btn-outline-primary ms-2";
            historyLink.href = root.dataset.historyUrl ?? "/movimientos";
            historyLink.textContent = "Ver historial";
            submitButton?.insertAdjacentElement("afterend", historyLink);
            idempotencyKey = null;
        } catch (error) {
            applyServerErrors(error?.payload?.errors ?? {});
            ui.showAlert(alert, "danger", ui.errorMessage(error));
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = false;
                submitButton.textContent = submitButton.dataset.originalText ?? "Confirmar movimiento";
            }
        }
    });

    loadOptions();
});
