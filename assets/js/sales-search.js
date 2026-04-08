/**
 * sales-search.js
 * Maneja la búsqueda con modales y tarjetas para Vehículos y Clientes en el módulo de ventas.
 */

(function () {
    'use strict';

    function setupModalSearch(inputId, resultsId, modalId, searchUrl, type, onSelectCallback) {
        const input = document.getElementById(inputId);
        const resultsContainer = document.getElementById(resultsId);
        const modal = document.getElementById(modalId);

        if (!input || !resultsContainer || !modal) return;

        let debounceTimer;

        input.addEventListener('input', function () {
            const query = this.value.trim();
            clearTimeout(debounceTimer);

            if (query.length < 2) {
                resultsContainer.innerHTML = '<div style="text-align:center; padding: 20px; color:#64748b;">Escribe al menos 2 caracteres para buscar...</div>';
                return;
            }

            resultsContainer.innerHTML = '<div style="text-align:center; padding: 20px; color:#64748b;"><i class="fa-solid fa-spinner fa-spin"></i> Buscando...</div>';

            // Agregar un delay visible para mejorar UX de carga
            debounceTimer = setTimeout(() => {
                fetch(`${searchUrl}?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        renderModalResults(data, resultsContainer, type, modal, onSelectCallback);
                    })
                    .catch(err => {
                        console.error('Error buscando:', err);
                        resultsContainer.innerHTML = '<div style="text-align:center; padding: 20px; color:#ef4444;">Error en la búsqueda.</div>';
                    });
            }, 400);
        });

        // Asegurar que el input del modal haga focus cuando se abre el modal
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.attributeName === 'style' && modal.style.display === 'flex') {
                    input.focus();
                    if (input.value.trim().length === 0) {
                        resultsContainer.innerHTML = '';
                    } else {
                        // Triggerear búsqueda de lo que ya estaba escrito si se vuelve a abrir
                        input.dispatchEvent(new Event('input'));
                    }
                }
            });
        });
        observer.observe(modal, { attributes: true });

        // Cerrar al hacer click fuera
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    }

    function renderModalResults(data, container, type, modal, onSelectCallback) {
        container.innerHTML = '';

        const items = Array.isArray(data) ? data : (data.results || []);

        if (items.length === 0) {
            container.innerHTML = '<div style="text-align:center; padding: 30px; color:#64748b; background: #fff; border-radius: 12px; border: 1px dashed #cbd5e1;"><i class="fa-solid fa-ghost" style="font-size: 2rem; color: #e2e8f0; margin-bottom: 12px; display: block;"></i> No se encontraron resultados.</div>';
            return;
        }

        const grid = document.createElement('div');
        // Grid responsive
        grid.style.display = 'grid';
        grid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(280px, 1fr))';
        grid.style.gap = '16px';

        items.forEach(item => {
            const card = document.createElement('div');
            card.className = 'bento-card result-card'; // Clase genérica para estilos
            card.style.padding = '16px';
            card.style.cursor = 'pointer';
            card.style.transition = 'all 0.2s ease';
            card.style.border = '2px solid transparent';

            card.onmouseover = function () {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 10px 15px -3px rgba(0, 0, 0, 0.1)';
                this.style.borderColor = type === 'vehiculo' ? '#3b82f6' : '#10b981';
            };
            card.onmouseout = function () {
                this.style.transform = 'none';
                this.style.boxShadow = 'var(--shadow-md)';
                this.style.borderColor = 'transparent';
            };

            let cardContent = '';

            if (type === 'vehiculo') {
                const title = `${item.marca} ${item.modelo}`;
                const badgeStyle = "background:#f1f5f9; color:#475569; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600;";
                let seniaBadge = item.tiene_senia ? `<span style="margin-left:8px;background:rgba(245,158,11,0.1);color:#f59e0b; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600;">Señado</span>` : '';

                const formatMoney = (val) => Number(val).toLocaleString('es-AR', { minimumFractionDigits: 0 });

                cardContent = `
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                        <h4 style="margin: 0; font-size: 1.1rem; color: #0f172a; font-weight: 700;">${title}</h4>
                        <div style="text-align: right;">
                            <div style="${badgeStyle}; display: inline-block;">${item.estado}</div>
                            <div style="margin-top: 4px;">${seniaBadge}</div>
                        </div>
                    </div>
                    <div style="color: #475569; font-size: 0.9rem; margin-bottom: 12px;">
                        ${item.anio} • Patente: <span style="font-family: monospace; background: #e2e8f0; padding: 2px 6px; border-radius: 4px; color: #0f172a;">${item.patente || 'S/P'}</span>
                    </div>
                    <div style="background: #f8fafc; border-radius: 8px; padding: 10px; border: 1px solid #e2e8f0;">
                         <div style="font-size: 1.1rem; font-weight: 700; color: #10b981;">U$S ${formatMoney(item.precio_venta_usd)}</div>
                         <div style="font-size: 0.85rem; color: #64748b;">$ ${formatMoney(item.precio_venta_ars)} ARS</div>
                    </div>
                `;

            } else {
                // cliente
                cardContent = `
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                        <div style="width: 44px; height: 44px; border-radius: 12px; background: #ecfdf5; color: #10b981; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div>
                            <h4 style="margin: 0; font-size: 1.1rem; color: #0f172a; font-weight: 700;">${item.nombre_completo}</h4>
                        </div>
                    </div>
                    <div style="color: #475569; font-size: 0.95rem; display: flex; flex-direction: column; gap: 6px; padding-left: 56px;">
                        <div><i class="fa-solid fa-id-card text-emerald" style="width: 20px;"></i> <strong>${item.dni || 'N/A'}</strong></div>
                        ${item.telefono ? `<div><i class="fa-solid fa-phone text-indigo" style="width: 20px;"></i> <strong>${item.telefono}</strong></div>` : ''}
                    </div>
                `;
            }

            card.innerHTML = cardContent;

            card.addEventListener('click', function () {
                modal.style.display = 'none';
                if (typeof onSelectCallback === 'function') {
                    onSelectCallback(item);
                }
            });

            grid.appendChild(card);
        });

        container.appendChild(grid);
    }

    // Inicializar cuando el DOM esté listo
    document.addEventListener('DOMContentLoaded', function () {

        const vehiculoBoxText = document.getElementById('vehiculo_seleccionado_text');
        const hiddenVehiculo = document.getElementById('id_vehiculo');

        // 1. Buscar Vehículo Modal
        setupModalSearch(
            'modal_input_vehiculo',
            'modal_results_vehiculo',
            'modal-buscar-vehiculo',
            '../vehiculos/vehiculo_buscar.php',
            'vehiculo',
            function (item) {
                // UI - Actualizar la caja principal
                if (vehiculoBoxText) {
                    vehiculoBoxText.innerHTML = `<strong>${item.marca} ${item.modelo}</strong> (${item.anio}) - Patente: <span style="font-family:monospace; background:#cbd5e1; padding:2px 6px; border-radius:4px;">${item.patente || 'S/P'}</span>`;
                    vehiculoBoxText.style.color = '#0f172a';
                    const box = document.getElementById('vehiculo_seleccionado_box');
                    if (box) {
                        box.style.borderColor = '#3b82f6';
                        box.style.background = '#eff6ff';
                    }
                }
                if (hiddenVehiculo) hiddenVehiculo.value = item.id_vehiculo;

                // Actualizar precios y recalcular en venta_registrar.php
                const precioArs = document.getElementById('precio_lista_ars');
                if (precioArs) {
                    precioArs.value = item.precio_venta_ars || '';
                    precioArs.dispatchEvent(new Event('input'));
                }

                if (item.costo_total_ars) {
                    window.vehiculoCostoTotal = parseFloat(item.costo_total_ars);
                    if (precioArs) precioArs.dispatchEvent(new Event('input'));
                }

                // Aplicar Seña Activa
                if (typeof window.setSeniaActiva === 'function') {
                    if (item.tiene_senia) {
                        window.setSeniaActiva(
                            parseFloat(item.senia_ars) || 0,
                            parseFloat(item.senia_usd) || 0
                        );
                    } else {
                        window.setSeniaActiva(0, 0);
                    }
                }

                // Actualizar panel de Resumen (Derecho)
                const sumVehiculo = document.getElementById('summary-vehiculo');
                if (sumVehiculo) {
                    sumVehiculo.innerHTML = `
                        <div style="font-weight:700; color:#0f172a; font-size: 1.1rem; margin-bottom: 6px;">${item.marca} ${item.modelo}</div>
                        <div style="font-size:0.95rem; color:#64748b;"><i class="fa-solid fa-hashtag text-indigo"></i> Patente: <span style="font-family:monospace; background:#e2e8f0; padding:2px 6px; border-radius:4px; color:#0f172a;">${item.patente || 'S/P'}</span> &nbsp;|&nbsp; <i class="fa-solid fa-calendar text-indigo"></i> Año: ${item.anio}</div>
                    `;
                }
            }
        );

        const clienteBoxText = document.getElementById('cliente_seleccionado_text');
        const hiddenCliente = document.getElementById('id_cliente');

        // 2. Buscar Cliente Modal
        setupModalSearch(
            'modal_input_cliente',
            'modal_results_cliente',
            'modal-buscar-cliente',
            '../clientes/cliente_buscar.php',
            'cliente',
            function (item) {
                // UI - Actualizar la caja principal
                if (clienteBoxText) {
                    clienteBoxText.innerHTML = `<strong><i class="fa-solid fa-user-check text-emerald"></i> ${item.nombre_completo}</strong> <span style="margin-left: 8px; color: #64748b; font-size: 0.9em;">DNI: ${item.dni || 'N/A'}</span>`;
                    clienteBoxText.style.color = '#0f172a';
                    const box = document.getElementById('cliente_seleccionado_box');
                    if (box) {
                        box.style.borderColor = '#10b981';
                        box.style.background = '#ecfdf5';
                    }
                }
                if (hiddenCliente) hiddenCliente.value = item.id_cliente;

                // Actualizar panel de Resumen (Derecho)
                const sumCliente = document.getElementById('summary-cliente');
                if (sumCliente) {
                    sumCliente.innerHTML = `
                        <div style="font-weight:700; color:#0f172a; font-size: 1.1rem; margin-bottom: 6px;">${item.nombre_completo}</div>
                        <div style="font-size:0.95rem; color:#64748b;"><i class="fa-solid fa-id-card text-emerald"></i> DNI: <strong style="color:#0f172a;">${item.dni || 'S/D'}</strong></div>
                    `;
                }
            }
        );
    });

})();
