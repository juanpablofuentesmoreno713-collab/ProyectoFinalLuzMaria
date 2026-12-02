"use strict";

(() => {
    class ApiError extends Error {
        constructor(message, errors = {}, status = 0) {
            super(message);
            this.name = "ApiError";
            this.errors = errors && typeof errors === "object" ? errors : {};
            this.status = status;
        }
    }

    const escapeHtml = (value) => String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");

    const formatDate = (value) => {
        if (!value) {
            return "—";
        }

        const parsed = new Date(String(value).replace(" ", "T"));

        if (Number.isNaN(parsed.getTime())) {
            return escapeHtml(value);
        }

        return new Intl.DateTimeFormat("es-MX", {
            dateStyle: "medium",
            timeStyle: "short",
        }).format(parsed);
    };

    const formatNumber = (value, maximumFractionDigits = 3) => {
        const number = Number(value);

        if (!Number.isFinite(number)) {
            return "0";
        }

        return new Intl.NumberFormat("es-MX", {
            minimumFractionDigits: 0,
            maximumFractionDigits,
        }).format(number);
    };

    const statusBadge = (active) => active
        ? '<span class="badge text-bg-success">Activo</span>'
        : '<span class="badge text-bg-secondary">Inactivo</span>';

    const definitions = {
        categories: {
            singular: "categoría",
            createTitle: "Nueva categoría",
            editTitle: "Editar categoría",
            submitLabel: "Guardar categoría",
            payload(form) {
                return {
                    nombre: form.elements.nombre.value.trim(),
                    descripcion: form.elements.descripcion.value.trim(),
                };
            },
            fill(form, item) {
                form.elements.nombre.value = item.nombre ?? "";
                form.elements.descripcion.value = item.descripcion ?? "";
            },
            reset(form) {
                form.elements.nombre.value = "";
                form.elements.descripcion.value = "";
            },
        },
        products: {
            singular: "producto",
            createTitle: "Nuevo producto",
            editTitle: "Editar producto",
            submitLabel: "Guardar producto",
            payload(form) {
                return {
                    sku: form.elements.sku.value.trim().toUpperCase(),
                    nombre: form.elements.nombre.value.trim(),
                    descripcion: form.elements.descripcion.value.trim(),
                    categoria_id: form.elements.categoria_id.value,
                    unidad_medida: form.elements.unidad_medida.value,
                    precio_unitario: form.elements.precio_unitario.value,
                    stock_minimo: form.elements.stock_minimo.value,
                };
            },
            fill(form, item) {
                form.elements.sku.value = item.sku ?? "";
                form.elements.nombre.value = item.nombre ?? "";
                form.elements.descripcion.value = item.descripcion ?? "";
                form.elements.categoria_id.value = String(item.categoria_id ?? "");
                form.elements.unidad_medida.value = item.unidad_medida ?? "";
                form.elements.precio_unitario.value = item.precio_unitario ?? "0.00";
                form.elements.stock_minimo.value = item.stock_minimo ?? "0.000";
            },
            reset(form) {
                form.elements.sku.value = "";
                form.elements.nombre.value = "";
                form.elements.descripcion.value = "";
                form.elements.categoria_id.value = "";
                form.elements.unidad_medida.value = "";
                form.elements.precio_unitario.value = "0.00";
                form.elements.stock_minimo.value = "0.000";
            },
        },
        warehouses: {
            singular: "almacén",
            createTitle: "Nuevo almacén",
            editTitle: "Editar almacén",
            submitLabel: "Guardar almacén",
            payload(form) {
                return {
                    codigo: form.elements.codigo.value.trim().toUpperCase(),
                    nombre: form.elements.nombre.value.trim(),
                    ubicacion: form.elements.ubicacion.value.trim(),
                    responsable_usuario_id: form.elements.responsable_usuario_id.value || null,
                };
            },
            fill(form, item) {
                form.elements.codigo.value = item.codigo ?? "";
                form.elements.nombre.value = item.nombre ?? "";
                form.elements.ubicacion.value = item.ubicacion ?? "";
                form.elements.responsable_usuario_id.value = String(item.responsable_usuario_id ?? "");
            },
            reset(form) {
                form.elements.codigo.value = "";
                form.elements.nombre.value = "";
                form.elements.ubicacion.value = "";
                form.elements.responsable_usuario_id.value = "";
            },
        },
    };

    class CatalogCrud {
        constructor(root) {
            this.root = root;
            this.kind = root.dataset.catalog ?? "";
            this.definition = definitions[this.kind];
            this.apiUrl = root.dataset.apiUrl ?? "";
            this.optionsUrl = root.dataset.optionsUrl ?? "";
            this.canCreate = root.dataset.canCreate === "1";
            this.canEdit = root.dataset.canEdit === "1";
            this.canState = root.dataset.canState === "1";
            this.loginUrl = root.dataset.loginUrl || this.deriveUrl("/login");
            this.csrfUrl = root.dataset.csrfUrl || this.deriveUrl("/api/csrf");
            this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ?? "";
            this.filters = root.querySelector("#catalog-filters");
            this.tableBody = root.querySelector("#catalog-table-body");
            this.empty = root.querySelector("#catalog-empty");
            this.loading = root.querySelector("#catalog-loading");
            this.summary = root.querySelector("#catalog-summary");
            this.pageInfo = root.querySelector("#catalog-page-info");
            this.pagination = root.querySelector("#catalog-pagination");
            this.message = root.querySelector("#catalog-message");
            this.form = root.querySelector("#catalog-form");
            this.formModalElement = root.querySelector("#catalog-form-modal");
            this.confirmModalElement = root.querySelector("#catalog-confirm-modal");
            this.confirmMessage = root.querySelector("#catalog-confirm-message");
            this.confirmButton = root.querySelector("#catalog-confirm-button");
            this.formTitle = root.querySelector("#catalog-form-title");
            this.formModal = null;
            this.confirmModal = null;
            this.pendingStateChange = null;
            this.page = 1;
            this.meta = null;
            this.listController = null;
            this.searchTimer = null;
            this.unitLabels = new Map();
            const preferred = Number(root.dataset.preferredPerPage ?? "15");
            this.preferredPerPage = [10, 15, 25, 50, 100].includes(preferred) ? String(preferred) : "15";

            if (window.bootstrap?.Modal && this.formModalElement && this.confirmModalElement) {
                this.formModal = window.bootstrap.Modal.getOrCreateInstance(this.formModalElement);
                this.confirmModal = window.bootstrap.Modal.getOrCreateInstance(this.confirmModalElement);
            }
        }

        async init() {
            if (!this.definition || !this.apiUrl || !this.filters || !this.tableBody || !this.form) {
                return;
            }

            this.bindEvents();

            try {
                await this.loadOptions();
                this.restoreFiltersFromUrl();
                await this.load();
            } catch (error) {
                this.handleError(error, "No fue posible inicializar el catálogo.");
            }
        }

        bindEvents() {
            this.filters.addEventListener("submit", (event) => {
                event.preventDefault();
                this.page = 1;
                void this.load();
            });

            this.filters.querySelectorAll("select").forEach((select) => {
                select.addEventListener("change", () => {
                    this.page = 1;
                    void this.load();
                });
            });

            const search = this.filters.elements.q;

            if (search instanceof HTMLInputElement) {
                search.addEventListener("input", () => {
                    window.clearTimeout(this.searchTimer);
                    this.searchTimer = window.setTimeout(() => {
                        this.page = 1;
                        void this.load();
                    }, 450);
                });
            }

            this.root.addEventListener("click", (event) => {
                const target = event.target instanceof Element
                    ? event.target.closest("[data-action]")
                    : null;

                if (!(target instanceof HTMLElement)) {
                    return;
                }

                const action = target.dataset.action;

                if (action === "create") {
                    this.openCreate();
                } else if (action === "clear-filters") {
                    this.clearFilters();
                } else if (action === "edit") {
                    void this.openEdit(Number(target.dataset.id));
                } else if (action === "deactivate") {
                    this.askStateChange(Number(target.dataset.id), true, target.dataset.label ?? "");
                } else if (action === "reactivate") {
                    this.askStateChange(Number(target.dataset.id), false, target.dataset.label ?? "");
                } else if (action === "page") {
                    const nextPage = Number(target.dataset.page);

                    if (Number.isInteger(nextPage) && nextPage > 0 && nextPage !== this.page) {
                        this.page = nextPage;
                        void this.load();
                    }
                }
            });

            this.form.addEventListener("submit", (event) => {
                event.preventDefault();
                void this.submitForm();
            });

            this.form.addEventListener("input", (event) => {
                const field = event.target;

                if (field instanceof HTMLInputElement
                    || field instanceof HTMLTextAreaElement
                    || field instanceof HTMLSelectElement) {
                    this.clearFieldError(field.name);
                }
            });

            this.form.querySelectorAll("input.text-uppercase").forEach((input) => {
                input.addEventListener("input", () => {
                    input.value = input.value.toUpperCase();
                });
            });

            this.confirmButton?.addEventListener("click", () => {
                void this.executeStateChange();
            });

            this.formModalElement?.addEventListener("hidden.bs.modal", () => {
                this.clearFormValidation();
                this.hideFormMessage();
            });
        }

        async loadOptions() {
            if (!this.optionsUrl) {
                return;
            }

            const payload = await this.request(this.optionsUrl);

            if (this.kind === "products") {
                this.populateProductOptions(payload.data ?? {});
            } else if (this.kind === "warehouses") {
                this.populateWarehouseOptions(payload.data ?? {});
            }
        }

        populateProductOptions(data) {
            const categories = Array.isArray(data.categories) ? data.categories : [];
            const units = Array.isArray(data.units) ? data.units : [];
            const filter = this.filters.elements.category_id;
            const formSelect = this.form.elements.categoria_id;

            if (filter instanceof HTMLSelectElement) {
                filter.innerHTML = '<option value="">Todas</option>' + categories.map((category) => {
                    const suffix = category.activo ? "" : " (inactiva)";
                    return `<option value="${escapeHtml(category.id)}">${escapeHtml(category.nombre)}${suffix}</option>`;
                }).join("");
            }

            if (formSelect instanceof HTMLSelectElement) {
                formSelect.innerHTML = '<option value="">Selecciona una categoría</option>' + categories.map((category) => {
                    const disabled = category.activo ? "" : " disabled";
                    const suffix = category.activo ? "" : " (inactiva)";
                    return `<option value="${escapeHtml(category.id)}"${disabled}>${escapeHtml(category.nombre)}${suffix}</option>`;
                }).join("");
            }

            const unitSelect = this.form.elements.unidad_medida;

            if (unitSelect instanceof HTMLSelectElement) {
                this.unitLabels.clear();
                unitSelect.innerHTML = '<option value="">Selecciona una unidad</option>' + units.map((unit) => {
                    this.unitLabels.set(String(unit.value), String(unit.label));
                    return `<option value="${escapeHtml(unit.value)}">${escapeHtml(unit.label)}</option>`;
                }).join("");
            }
        }

        populateWarehouseOptions(data) {
            const users = Array.isArray(data.users) ? data.users : [];
            const filter = this.filters.elements.responsible_id;
            const formSelect = this.form.elements.responsable_usuario_id;
            const renderOption = (user, forForm) => {
                const inactive = !user.activo;
                const suffix = inactive ? " (inactivo)" : "";
                const disabled = forForm && inactive ? " disabled" : "";
                const label = `${user.nombre}${suffix}`;
                return `<option value="${escapeHtml(user.id)}"${disabled}>${escapeHtml(label)}</option>`;
            };

            if (filter instanceof HTMLSelectElement) {
                filter.innerHTML = '<option value="">Todos</option>' + users.map((user) => renderOption(user, false)).join("");
            }

            if (formSelect instanceof HTMLSelectElement) {
                formSelect.innerHTML = '<option value="">Sin responsable asignado</option>' + users.map((user) => renderOption(user, true)).join("");
            }
        }

        restoreFiltersFromUrl() {
            const params = new URLSearchParams(window.location.search);

            for (const element of this.filters.elements) {
                if (!element.name || !params.has(element.name)) {
                    continue;
                }

                element.value = params.get(element.name) ?? "";
            }

            if (!params.has("per_page")) {
                const perPage = this.filters.elements.per_page;
                if (perPage instanceof HTMLSelectElement
                    && [...perPage.options].some((option) => option.value === this.preferredPerPage)) {
                    perPage.value = this.preferredPerPage;
                }
            }

            const page = Number(params.get("page") ?? "1");
            this.page = Number.isInteger(page) && page > 0 ? page : 1;
        }

        clearFilters() {
            this.filters.reset();
            const perPage = this.filters.elements.per_page;
            if (perPage instanceof HTMLSelectElement
                && [...perPage.options].some((option) => option.value === this.preferredPerPage)) {
                perPage.value = this.preferredPerPage;
            }
            this.page = 1;
            void this.load();
        }

        async load() {
            this.listController?.abort();
            this.listController = new AbortController();
            const controller = this.listController;
            const parameters = new URLSearchParams();
            const formData = new FormData(this.filters);

            for (const [name, value] of formData.entries()) {
                const normalized = String(value).trim();

                if (normalized !== "" && normalized !== "all") {
                    parameters.set(name, normalized);
                }
            }

            parameters.set("page", String(this.page));
            const url = `${this.apiUrl}?${parameters.toString()}`;
            this.setLoading(true);

            try {
                const payload = await this.request(url, {signal: controller.signal});
                const data = payload.data ?? {};
                const items = Array.isArray(data.items) ? data.items : [];
                this.meta = data.meta && typeof data.meta === "object" ? data.meta : null;

                if (this.meta && this.page > Number(this.meta.last_page ?? 1)) {
                    this.page = Math.max(1, Number(this.meta.last_page ?? 1));
                    await this.load();
                    return;
                }

                this.renderRows(items);
                this.renderMeta();
                this.syncBrowserUrl(parameters);
            } catch (error) {
                if (error?.name !== "AbortError") {
                    this.handleError(error, "No fue posible cargar los registros.");
                    this.renderRows([]);
                    this.renderMeta();
                }
            } finally {
                if (this.listController === controller) {
                    this.setLoading(false);
                }
            }
        }

        renderRows(items) {
            this.tableBody.innerHTML = items.map((item) => this.renderRow(item)).join("");
            const hasItems = items.length > 0;
            this.empty?.classList.toggle("d-none", hasItems);
            this.tableBody.closest(".table-responsive")?.classList.toggle("d-none", !hasItems);
        }

        renderRow(item) {
            const actions = this.renderActions(item);

            if (this.kind === "categories") {
                const description = item.descripcion
                    ? escapeHtml(item.descripcion)
                    : '<span class="text-secondary">Sin descripción</span>';

                return `
                    <tr>
                        <td><div class="fw-semibold">${escapeHtml(item.nombre)}</div><small class="text-secondary">ID ${escapeHtml(item.id)}</small></td>
                        <td class="catalog-description">${description}</td>
                        <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(item.productos_activos_count)} activos / ${escapeHtml(item.productos_count)}</span></td>
                        <td>${statusBadge(Boolean(item.activo))}</td>
                        <td class="text-nowrap">${formatDate(item.updated_at)}</td>
                        <td class="text-end text-nowrap">${actions}</td>
                    </tr>`;
            }

            if (this.kind === "products") {
                const unitLabel = this.unitLabels.get(String(item.unidad_medida)) ?? item.unidad_medida;
                const categoryState = item.categoria_activa
                    ? ""
                    : ' <span class="badge text-bg-warning">inactiva</span>';
                const description = item.descripcion
                    ? `<small class="text-secondary catalog-description d-block">${escapeHtml(item.descripcion)}</small>`
                    : "";

                return `
                    <tr>
                        <td><code>${escapeHtml(item.sku)}</code></td>
                        <td><div class="fw-semibold">${escapeHtml(item.nombre)}</div>${description}<small class="text-secondary">Existencia: ${formatNumber(item.existencia_total, 3)}</small></td>
                        <td>${escapeHtml(item.categoria_nombre)}${categoryState}</td>
                        <td>${escapeHtml(unitLabel)}</td>
                        <td class="text-end text-nowrap">${formatNumber(item.precio_unitario, 2)}</td>
                        <td class="text-end text-nowrap">${formatNumber(item.stock_minimo, 3)}</td>
                        <td>${statusBadge(Boolean(item.activo))}</td>
                        <td class="text-end text-nowrap">${actions}</td>
                    </tr>`;
            }

            const responsible = item.responsable_nombre
                ? `<div>${escapeHtml(item.responsable_nombre)}</div>${item.responsable_activo === false ? ' <span class="badge text-bg-warning">inactivo</span>' : ""}`
                : '<span class="text-secondary">Sin asignar</span>';

            return `
                <tr>
                    <td><code>${escapeHtml(item.codigo)}</code></td>
                    <td><div class="fw-semibold">${escapeHtml(item.nombre)}</div><small class="text-secondary">${escapeHtml(item.productos_con_stock)} productos con stock</small></td>
                    <td>${item.ubicacion ? escapeHtml(item.ubicacion) : '<span class="text-secondary">Sin ubicación</span>'}</td>
                    <td>${responsible}</td>
                    <td class="text-end text-nowrap">${formatNumber(item.existencia_total, 3)}</td>
                    <td>${statusBadge(Boolean(item.activo))}</td>
                    <td class="text-end text-nowrap">${actions}</td>
                </tr>`;
        }

        renderActions(item) {
            const buttons = [];
            const id = escapeHtml(item.id);
            const label = escapeHtml(item.nombre ?? item.sku ?? item.codigo ?? "registro");

            if (this.canEdit) {
                buttons.push(`<button type="button" class="btn btn-sm btn-outline-primary" data-action="edit" data-id="${id}">Editar</button>`);
            }

            if (this.canState && item.activo) {
                buttons.push(`<button type="button" class="btn btn-sm btn-outline-danger" data-action="deactivate" data-id="${id}" data-label="${label}">Desactivar</button>`);
            }

            if (this.canState && !item.activo) {
                buttons.push(`<button type="button" class="btn btn-sm btn-outline-success" data-action="reactivate" data-id="${id}" data-label="${label}">Reactivar</button>`);
            }

            return buttons.length > 0
                ? `<div class="btn-group btn-group-sm" role="group">${buttons.join("")}</div>`
                : '<span class="text-secondary">Solo lectura</span>';
        }

        renderMeta() {
            const total = Number(this.meta?.total ?? 0);
            const page = Number(this.meta?.page ?? this.page);
            const perPage = Number(this.meta?.per_page ?? 10);
            const lastPage = Math.max(1, Number(this.meta?.last_page ?? 1));
            const from = total === 0 ? 0 : ((page - 1) * perPage) + 1;
            const to = Math.min(page * perPage, total);

            if (this.summary) {
                this.summary.textContent = `${total} registro${total === 1 ? "" : "s"}`;
            }

            if (this.pageInfo) {
                this.pageInfo.textContent = total === 0
                    ? "Sin resultados"
                    : `Mostrando ${from}–${to} de ${total}`;
            }

            if (!this.pagination) {
                return;
            }

            const entries = [];
            const addPage = (number, label = String(number), active = false, disabled = false) => {
                entries.push(`
                    <li class="page-item${active ? " active" : ""}${disabled ? " disabled" : ""}">
                        <button class="page-link" type="button" data-action="page" data-page="${number}"${disabled ? " disabled" : ""}>${escapeHtml(label)}</button>
                    </li>`);
            };

            addPage(Math.max(1, page - 1), "Anterior", false, page <= 1);
            const start = Math.max(1, page - 2);
            const end = Math.min(lastPage, page + 2);

            if (start > 1) {
                addPage(1, "1", page === 1);

                if (start > 2) {
                    entries.push('<li class="page-item disabled"><span class="page-link">…</span></li>');
                }
            }

            for (let number = start; number <= end; number += 1) {
                addPage(number, String(number), number === page);
            }

            if (end < lastPage) {
                if (end < lastPage - 1) {
                    entries.push('<li class="page-item disabled"><span class="page-link">…</span></li>');
                }

                addPage(lastPage, String(lastPage), page === lastPage);
            }

            addPage(Math.min(lastPage, page + 1), "Siguiente", false, page >= lastPage);
            this.pagination.innerHTML = entries.join("");
        }

        openCreate() {
            if (!this.canCreate || !this.formModal) {
                return;
            }

            this.form.reset();
            this.clearFormValidation();
            this.hideFormMessage();
            this.form.elements.id.value = "";
            this.definition.reset(this.form);
            this.formTitle.textContent = this.definition.createTitle;
            this.updateSubmitLabel(this.definition.submitLabel);
            this.formModal.show();
            window.setTimeout(() => this.firstEditableField()?.focus(), 150);
        }

        async openEdit(id) {
            if (!this.canEdit || !Number.isInteger(id) || id <= 0 || !this.formModal) {
                return;
            }

            this.setLoading(true);

            try {
                const payload = await this.request(`${this.apiUrl}/${id}`);
                const item = payload.data?.item;

                if (!item || typeof item !== "object") {
                    throw new ApiError("El servidor no devolvió el registro solicitado.");
                }

                this.form.reset();
                this.clearFormValidation();
                this.hideFormMessage();
                this.form.elements.id.value = String(id);
                this.definition.fill(this.form, item);
                this.formTitle.textContent = this.definition.editTitle;
                this.updateSubmitLabel(this.definition.submitLabel);
                this.formModal.show();
                window.setTimeout(() => this.firstEditableField()?.focus(), 150);
            } catch (error) {
                this.handleError(error, `No fue posible abrir el ${this.definition.singular}.`);
            } finally {
                this.setLoading(false);
            }
        }

        async submitForm() {
            this.clearFormValidation();
            this.hideFormMessage();
            this.form.classList.add("was-validated");

            if (!this.form.checkValidity()) {
                this.firstInvalidField()?.focus();
                return;
            }

            const id = Number(this.form.elements.id.value || 0);
            const editing = Number.isInteger(id) && id > 0;

            if ((editing && !this.canEdit) || (!editing && !this.canCreate)) {
                this.showFormMessage("No tienes permiso para realizar esta operación.", "danger");
                return;
            }

            const submit = this.form.querySelector('button[type="submit"]');
            const originalLabel = submit?.textContent ?? this.definition.submitLabel;

            if (submit instanceof HTMLButtonElement) {
                submit.disabled = true;
                submit.textContent = "Guardando...";
            }

            try {
                const payload = await this.request(
                    editing ? `${this.apiUrl}/${id}` : this.apiUrl,
                    {
                        method: editing ? "PUT" : "POST",
                        body: this.definition.payload(this.form),
                    }
                );
                this.formModal?.hide();
                this.showMessage(payload.message ?? "Operación completada.", "success");
                await this.load();
            } catch (error) {
                if (error instanceof ApiError && error.status === 422) {
                    this.showFieldErrors(error.errors);
                    this.showFormMessage(error.message, "danger");
                    this.firstInvalidField()?.focus();
                } else {
                    this.showFormMessage(this.errorMessage(error, "No fue posible guardar el registro."), "danger");
                }
            } finally {
                if (submit instanceof HTMLButtonElement) {
                    submit.disabled = false;
                    submit.textContent = originalLabel.trim();
                }
            }
        }

        askStateChange(id, currentlyActive, label) {
            if (!this.canState || !Number.isInteger(id) || id <= 0 || !this.confirmModal) {
                return;
            }

            this.pendingStateChange = {id, currentlyActive};
            const action = currentlyActive ? "desactivar" : "reactivar";
            this.confirmMessage.textContent = `¿Deseas ${action} “${label}”? El registro y su historial permanecerán en la base de datos.`;
            this.confirmButton.textContent = currentlyActive ? "Desactivar" : "Reactivar";
            this.confirmButton.className = currentlyActive ? "btn btn-danger" : "btn btn-success";
            this.confirmModal.show();
        }

        async executeStateChange() {
            const pending = this.pendingStateChange;

            if (!pending) {
                return;
            }

            this.confirmButton.disabled = true;

            try {
                const payload = await this.request(
                    pending.currentlyActive
                        ? `${this.apiUrl}/${pending.id}`
                        : `${this.apiUrl}/${pending.id}/reactivar`,
                    {
                        method: pending.currentlyActive ? "DELETE" : "PUT",
                        body: pending.currentlyActive ? undefined : {},
                    }
                );
                this.confirmModal?.hide();
                this.pendingStateChange = null;
                this.showMessage(payload.message ?? "Estado actualizado.", "success");
                await this.load();
            } catch (error) {
                this.confirmModal?.hide();
                this.pendingStateChange = null;
                this.handleError(error, "No fue posible actualizar el estado del registro.");
            } finally {
                this.confirmButton.disabled = false;
            }
        }

        async request(url, options = {}, retryCsrf = true) {
            const method = String(options.method ?? "GET").toUpperCase();
            const mutation = !["GET", "HEAD", "OPTIONS"].includes(method);
            const headers = {
                "Accept": "application/json",
                "X-Requested-With": "XMLHttpRequest",
                ...(options.headers ?? {}),
            };
            const fetchOptions = {
                method,
                headers,
                credentials: "same-origin",
                signal: options.signal,
            };

            if (mutation) {
                headers["X-CSRF-Token"] = this.csrfToken;

                if (options.body !== undefined) {
                    headers["Content-Type"] = "application/json";
                    fetchOptions.body = JSON.stringify(options.body);
                }
            }

            let response;

            try {
                response = await fetch(url, fetchOptions);
            } catch (error) {
                if (error?.name === "AbortError") {
                    throw error;
                }

                throw new ApiError("No fue posible conectar con el servidor. Revisa tu conexión e inténtalo nuevamente.");
            }

            const text = await response.text();
            let payload = null;

            if (text.trim() !== "") {
                try {
                    payload = JSON.parse(text);
                } catch {
                    throw new ApiError("El servidor devolvió una respuesta que no es JSON.", {}, response.status);
                }
            }

            if (response.status === 401) {
                window.location.assign(this.loginUrl);
                throw new ApiError("La sesión terminó. Vuelve a iniciar sesión.", payload?.errors ?? {}, 401);
            }

            if (response.status === 403
                && retryCsrf
                && payload?.errors?.code === "csrf_invalid") {
                await this.refreshCsrfToken();
                return this.request(url, options, false);
            }

            if (!response.ok || payload?.success === false) {
                throw new ApiError(
                    payload?.message ?? `La solicitud terminó con HTTP ${response.status}.`,
                    payload?.errors ?? {},
                    response.status
                );
            }

            return payload ?? {
                success: true,
                message: "Operación completada.",
                data: {},
                errors: [],
            };
        }

        async refreshCsrfToken() {
            const response = await fetch(this.csrfUrl, {
                headers: {"Accept": "application/json"},
                credentials: "same-origin",
            });
            const payload = await response.json();
            const token = payload?.data?.csrf_token;

            if (!response.ok || typeof token !== "string" || token.length < 32) {
                throw new ApiError("No fue posible renovar la protección CSRF.", payload?.errors ?? {}, response.status);
            }

            this.csrfToken = token;
            const meta = document.querySelector('meta[name="csrf-token"]');
            meta?.setAttribute("content", token);
        }

        showFieldErrors(errors) {
            for (const [fieldName, messages] of Object.entries(errors ?? {})) {
                const field = this.form.elements.namedItem(fieldName);

                if (!(field instanceof HTMLInputElement)
                    && !(field instanceof HTMLTextAreaElement)
                    && !(field instanceof HTMLSelectElement)) {
                    continue;
                }

                const message = Array.isArray(messages)
                    ? String(messages[0] ?? "Dato no válido.")
                    : String(messages ?? "Dato no válido.");
                field.classList.add("is-invalid");
                field.setCustomValidity(message);
                const feedback = this.form.querySelector(`[data-error-for="${fieldName}"]`);

                if (feedback instanceof HTMLElement) {
                    feedback.textContent = message;
                    feedback.classList.remove("visually-hidden");
                }
            }
        }

        clearFieldError(fieldName) {
            const field = this.form.elements.namedItem(fieldName);

            if (field instanceof HTMLInputElement
                || field instanceof HTMLTextAreaElement
                || field instanceof HTMLSelectElement) {
                field.classList.remove("is-invalid");
                field.setCustomValidity("");
            }

            const feedback = this.form.querySelector(`[data-error-for="${fieldName}"]`);

            if (feedback instanceof HTMLElement && feedback.classList.contains("d-block")) {
                feedback.classList.add("visually-hidden");
            }
        }

        clearFormValidation() {
            this.form.classList.remove("was-validated");
            this.form.querySelectorAll(".is-invalid").forEach((field) => field.classList.remove("is-invalid"));
            this.form.querySelectorAll("input, textarea, select").forEach((field) => field.setCustomValidity(""));
            this.form.querySelectorAll("[data-error-for].d-block").forEach((feedback) => {
                feedback.classList.add("visually-hidden");
            });
        }

        showFormMessage(message, type) {
            const body = this.form.querySelector(".modal-body");

            if (!body) {
                return;
            }

            let box = body.querySelector("[data-form-message]");

            if (!(box instanceof HTMLElement)) {
                box = document.createElement("div");
                box.dataset.formMessage = "1";
                box.setAttribute("role", "alert");
                body.prepend(box);
            }

            box.className = `alert alert-${type}`;
            box.textContent = message;
        }

        hideFormMessage() {
            const box = this.form.querySelector("[data-form-message]");

            if (box instanceof HTMLElement) {
                box.remove();
            }
        }

        showMessage(message, type = "info") {
            if (!this.message) {
                return;
            }

            this.message.className = `alert alert-${type}`;
            this.message.textContent = message;
            this.message.classList.remove("d-none");
            this.message.scrollIntoView({behavior: "smooth", block: "nearest"});
        }

        handleError(error, fallback) {
            this.showMessage(this.errorMessage(error, fallback), "danger");
            console.error(error);
        }

        errorMessage(error, fallback) {
            return error instanceof ApiError && error.message
                ? error.message
                : fallback;
        }

        setLoading(active) {
            this.loading?.classList.toggle("d-none", !active);
            this.root.setAttribute("aria-busy", active ? "true" : "false");
        }

        firstEditableField() {
            return this.form.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
        }

        firstInvalidField() {
            return this.form.querySelector(":invalid, .is-invalid");
        }

        updateSubmitLabel(label) {
            const submit = this.form.querySelector('button[type="submit"]');

            if (submit instanceof HTMLButtonElement) {
                submit.textContent = label;
            }
        }

        syncBrowserUrl(apiParameters) {
            const parameters = new URLSearchParams(apiParameters);

            if (this.page <= 1) {
                parameters.delete("page");
            }

            const query = parameters.toString();
            const url = `${window.location.pathname}${query ? `?${query}` : ""}`;
            window.history.replaceState({}, "", url);
        }

        deriveUrl(path) {
            const marker = this.apiUrl.indexOf("/api/");
            const base = marker >= 0 ? this.apiUrl.slice(0, marker) : "";
            return `${base}${path}`;
        }
    }

    document.addEventListener("DOMContentLoaded", () => {
        const root = document.querySelector("#catalog-app");

        if (root instanceof HTMLElement) {
            void new CatalogCrud(root).init();
        }
    });
})();
