/* ============================================================
   NEBULA TCG — Checkout (checkout.js)
   ------------------------------------------------------------
   El formulario de checkout es un <form> clásico (POST normal,
   sin fetch/AJAX): al confirmar, el servidor puede redirigir a
   una URL EXTERNA (la página alojada de Stripe/PayPal), y eso
   solo funciona con una navegación real del navegador, no con
   una petición fetch(). Este archivo solo agrega protección
   contra doble clic: deshabilita el botón y muestra un estado de
   carga apenas se envía el formulario, para que el usuario no
   pueda generar dos pedidos presionando "Confirmar pedido y
   pagar" dos veces. La protección real contra duplicados vive en
   el servidor (CheckoutService, con idempotency_key) — esto es
   solo la capa de experiencia de usuario.
   ============================================================ */

// Estilos propios del checkout (no toca resources/css/app.css). Vite lo
// empaqueta junto a este módulo, igual que cart.js hace con cart.css.
import '../css/checkout.css';

(function () {
    'use strict';

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('[data-checkout-form]')) {
            return;
        }

        const boton = form.querySelector('[data-checkout-submit]');
        if (!boton || boton.disabled) {
            // Ya se envió una vez: ignora envíos adicionales (doble clic /
            // Enter repetido) en vez de dejar que el navegador mande el
            // formulario dos veces.
            event.preventDefault();
            return;
        }

        boton.disabled = true;
        boton.querySelector('[data-checkout-submit-label]')?.classList.add('d-none');
        boton.querySelector('[data-checkout-submit-loading]')?.classList.remove('d-none');
    });
})();
