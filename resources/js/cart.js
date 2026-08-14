/* ============================================================
   NEBULA TCG — Carrito de compras (cart.js)
   ------------------------------------------------------------
   Progressive enhancement: cada formulario del carrito (agregar,
   actualizar cantidad, eliminar, vaciar) funciona como un <form>
   normal si JS falla (recarga la página con el resultado vía
   sesión flash). Cuando JS está disponible, este archivo
   intercepta esos formularios y los envía por fetch() para que
   la experiencia sea instantánea: badge, subtotales y totales se
   actualizan sin recargar.

   Nada de precios ni totales se calcula aquí para "decidir" el
   carrito: los números que se pintan vienen siempre de la
   respuesta JSON del servidor (CartController + CartService).
   ============================================================ */

// Estilos propios del carrito (no toca resources/css/app.css). Vite lo
// empaqueta junto a este módulo, así que se carga automáticamente en
// cualquier página que ya incluya app.js — sin tener que agregar una
// segunda entrada @vite en cada vista.
import '../css/cart.css';

(function () {
    'use strict';

    /* ------------------------------------------------------------ */
    /* Toasts                                                        */
    /* ------------------------------------------------------------ */

    function getToastContainer() {
        let container = document.getElementById('cart-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'cart-toast-container';
            container.className = 'cart-toast-container';
            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-atomic', 'true');
            document.body.appendChild(container);
        }
        return container;
    }

    function showToast(mensaje, tipo) {
        tipo = tipo === 'error' ? 'error' : 'success';
        const container = getToastContainer();

        const toast = document.createElement('div');
        toast.className = 'cart-toast cart-toast--' + tipo;
        toast.setAttribute('role', 'status');

        const icon = document.createElement('span');
        icon.className = 'cart-toast__icon';
        icon.innerHTML = tipo === 'success'
            ? '<i class="bi bi-check-circle-fill"></i>'
            : '<i class="bi bi-exclamation-circle-fill"></i>';

        const text = document.createElement('span');
        text.textContent = mensaje;

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        requestAnimationFrame(() => toast.classList.add('is-visible'));

        setTimeout(() => {
            toast.classList.remove('is-visible');
            setTimeout(() => toast.remove(), 250);
        }, 3500);
    }

    /* ------------------------------------------------------------ */
    /* Badge del navbar                                              */
    /* ------------------------------------------------------------ */

    function actualizarBadge(cantidad) {
        document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
            badge.textContent = cantidad;
            badge.classList.toggle('d-none', cantidad < 1);
        });
    }

    /* ------------------------------------------------------------ */
    /* Formato de moneda (colones, igual que el backend: ₡ + 2 dec.) */
    /* ------------------------------------------------------------ */

    function formatoColones(valor) {
        return '₡' + Number(valor).toLocaleString('es-CR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    /* ------------------------------------------------------------ */
    /* Resumen (subtotal / impuesto / envío / total) en /carrito     */
    /* ------------------------------------------------------------ */

    function actualizarResumen(resumen) {
        const summary = document.querySelector('[data-cart-summary]');
        if (!summary || !resumen) {
            return;
        }

        const subtotalEl = summary.querySelector('[data-summary-subtotal]');
        const impuestoEl = summary.querySelector('[data-summary-impuesto]');
        const envioEl = summary.querySelector('[data-summary-envio]');
        const totalEl = summary.querySelector('[data-summary-total]');
        const envioHintEl = summary.querySelector('[data-summary-envio-hint]');

        if (subtotalEl) subtotalEl.textContent = formatoColones(resumen.subtotal);
        if (impuestoEl) impuestoEl.textContent = formatoColones(resumen.impuesto);
        if (envioEl) envioEl.textContent = resumen.envio > 0 ? formatoColones(resumen.envio) : 'Gratis';
        if (totalEl) totalEl.textContent = formatoColones(resumen.total);

        if (envioHintEl) {
            if (resumen.envio_gratis_restante > 0) {
                envioHintEl.style.display = '';
                envioHintEl.innerHTML = '<i class="bi bi-truck"></i> Agrega ' +
                    formatoColones(resumen.envio_gratis_restante) + ' más para envío gratis.';
            } else {
                envioHintEl.style.display = 'none';
            }
        }
    }

    /* ------------------------------------------------------------ */
    /* Fetch helper                                                  */
    /* ------------------------------------------------------------ */

    async function enviarFormulario(form) {
        const formData = new FormData(form);

        const respuesta = await fetch(form.action, {
            method: 'POST', // Laravel usa _method spoofing para PATCH/DELETE (ya viene en el form)
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });

        let datos = null;
        try {
            datos = await respuesta.json();
        } catch (e) {
            // Respuesta no-JSON (p. ej. sesión expirada -> redirect a login).
        }

        if (respuesta.status === 419) {
            // Sesión/CSRF token expirado: recargar renueva el token y el
            // carrito de invitado sigue intacto (vive en la sesión del
            // servidor, no se pierde al recargar). Ya no se redirige a
            // /login: tocar el carrito nunca requiere sesión iniciada.
            window.location.reload();
            throw new Error('Sesión expirada, recargando.');
        }

        if (!datos) {
            throw new Error('No se pudo procesar la respuesta del servidor.');
        }

        return { respuestaOk: respuesta.ok, datos };
    }

    /* ------------------------------------------------------------ */
    /* Agregar al carrito (catálogo, detalle de producto)            */
    /* ------------------------------------------------------------ */

    async function manejarAgregar(form) {
        const boton = form.querySelector('button[type="submit"]');
        setCargando(boton, true);

        try {
            const { respuestaOk, datos } = await enviarFormulario(form);
            showToast(datos.mensaje, respuestaOk ? 'success' : 'error');

            if (datos.resumen) {
                actualizarBadge(datos.resumen.cantidad_articulos);
            }

            // Si el formulario tiene su propio input de cantidad (detalle
            // de producto), lo regresamos a 1 tras un agregado exitoso.
            if (respuestaOk) {
                const qtyInput = form.querySelector('[data-qty-input]');
                if (qtyInput) qtyInput.value = 1;
            }
        } catch (error) {
            showToast('No se pudo agregar el producto. Intenta de nuevo.', 'error');
        } finally {
            setCargando(boton, false);
        }
    }

    function setCargando(boton, cargando) {
        if (!boton) return;
        boton.disabled = cargando;
        boton.classList.toggle('is-loading', cargando);
    }

    /* ------------------------------------------------------------ */
    /* Actualizar cantidad (página /carrito)                         */
    /* ------------------------------------------------------------ */

    async function manejarActualizarCantidad(form) {
        const card = form.closest('[data-cart-item]');
        const stepper = form.querySelector('.js-qty-stepper');
        if (stepper) stepper.classList.add('is-loading');

        try {
            const { respuestaOk, datos } = await enviarFormulario(form);

            if (!respuestaOk) {
                showToast(datos.mensaje, 'error');
                // El servidor es la fuente de verdad: si rechazó el cambio,
                // recargamos para no dejar el DOM desincronizado.
                window.location.reload();
                return;
            }

            actualizarBadge(datos.resumen.cantidad_articulos);
            actualizarResumen(datos.resumen);

            if (card) {
                const itemId = card.getAttribute('data-item-id');
                const itemActualizado = (datos.items || []).find((i) => String(i.id) === itemId);
                if (itemActualizado) {
                    const subtotalEl = card.querySelector('[data-item-subtotal]');
                    if (subtotalEl) subtotalEl.textContent = formatoColones(itemActualizado.subtotal);

                    const qtyInput = card.querySelector('[data-qty-input]');
                    if (qtyInput) qtyInput.value = itemActualizado.cantidad;
                }
            }

            if (datos.mensaje && datos.mensaje.includes('ajustó')) {
                showToast(datos.mensaje, 'success');
            }
        } catch (error) {
            showToast('No se pudo actualizar la cantidad.', 'error');
        } finally {
            if (stepper) stepper.classList.remove('is-loading');
        }
    }

    /* ------------------------------------------------------------ */
    /* Eliminar artículo / vaciar carrito                            */
    /* ------------------------------------------------------------ */

    async function manejarEliminar(form) {
        const card = form.closest('[data-cart-item]');
        if (card) card.classList.add('is-removing');

        try {
            const { respuestaOk, datos } = await enviarFormulario(form);
            showToast(datos.mensaje, respuestaOk ? 'success' : 'error');

            if (!respuestaOk) {
                if (card) card.classList.remove('is-removing');
                return;
            }

            actualizarBadge(datos.resumen.cantidad_articulos);

            if (datos.resumen.cantidad_articulos < 1) {
                // El carrito quedó vacío: recargamos para mostrar el
                // estado vacío oficial (sin duplicar esa plantilla en JS).
                setTimeout(() => window.location.reload(), 500);
                return;
            }

            actualizarResumen(datos.resumen);
            if (card) {
                setTimeout(() => card.remove(), 200);
            }
        } catch (error) {
            showToast('No se pudo eliminar el producto.', 'error');
            if (card) card.classList.remove('is-removing');
        }
    }

    async function manejarVaciar(form) {
        try {
            const { respuestaOk, datos } = await enviarFormulario(form);
            showToast(datos.mensaje, respuestaOk ? 'success' : 'error');
            if (respuestaOk) {
                actualizarBadge(0);
                setTimeout(() => window.location.reload(), 400);
            }
        } catch (error) {
            showToast('No se pudo vaciar el carrito.', 'error');
        }
    }

    /* ------------------------------------------------------------ */
    /* Steppers de cantidad (− 2 +)                                  */
    /* ------------------------------------------------------------ */

    let debounceTimer = null;

    function ajustarCantidad(stepper, delta) {
        const input = stepper.querySelector('[data-qty-input]');
        if (!input) return;

        const min = parseInt(input.min || '1', 10);
        const max = input.max ? parseInt(input.max, 10) : Infinity;
        let valor = parseInt(input.value, 10);
        if (Number.isNaN(valor)) valor = min;

        valor = Math.min(max, Math.max(min, valor + delta));
        input.value = valor;

        dispararCambioCantidad(stepper);
    }

    function dispararCambioCantidad(stepper) {
        const form = stepper.closest('form');
        if (!form) return;

        // El stepper del detalle de producto NO se auto-envía: solo se
        // envía cuando el usuario presiona "Agregar al carrito".
        if (form.classList.contains('js-add-to-cart-form')) {
            return;
        }

        // El stepper de /carrito sí se auto-envía (con un pequeño debounce
        // para no disparar una petición por cada clic rápido).
        if (form.classList.contains('js-update-qty-form')) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => manejarActualizarCantidad(form), 350);
        }
    }

    /* ------------------------------------------------------------ */
    /* Delegación de eventos                                         */
    /* ------------------------------------------------------------ */

    document.addEventListener('click', (event) => {
        const decreaseBtn = event.target.closest('[data-qty-decrease]');
        const increaseBtn = event.target.closest('[data-qty-increase]');

        if (decreaseBtn) {
            const stepper = decreaseBtn.closest('.js-qty-stepper');
            if (stepper) ajustarCantidad(stepper, -1);
        }

        if (increaseBtn) {
            const stepper = increaseBtn.closest('.js-qty-stepper');
            if (stepper) ajustarCantidad(stepper, 1);
        }
    });

    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-qty-input]');
        if (!input) return;

        // Sanitiza cualquier valor manipulado (negativos, 0, texto, etc.)
        const min = parseInt(input.min || '1', 10);
        const max = input.max ? parseInt(input.max, 10) : Infinity;
        let valor = parseInt(input.value, 10);
        if (Number.isNaN(valor) || valor < min) valor = min;
        if (valor > max) valor = max;
        input.value = valor;

        const stepper = input.closest('.js-qty-stepper');
        if (stepper) dispararCambioCantidad(stepper);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (form.classList.contains('js-add-to-cart-form')) {
            event.preventDefault();
            manejarAgregar(form);
        } else if (form.classList.contains('js-update-qty-form')) {
            event.preventDefault();
            manejarActualizarCantidad(form);
        } else if (form.classList.contains('js-remove-form')) {
            event.preventDefault();
            manejarEliminar(form);
        } else if (form.classList.contains('js-clear-cart-form')) {
            if (!window.confirm('¿Vaciar todo el carrito?')) {
                event.preventDefault();
                return;
            }
            event.preventDefault();
            manejarVaciar(form);
        }
    });
})();
