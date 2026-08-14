/* ============================================================
   NEBULA TCG - app.js
   JS general del sitio (fuera de las páginas de Breeze/dashboard,
   que usan su propio pipeline de Vite/Alpine).
   ============================================================ */

// Carrito de compras: agregar/actualizar/eliminar sin recargar,
// badge del navbar, toasts. Ver resources/js/cart.js.
import './cart.js';

// Checkout: protección de doble clic en "Confirmar pedido y pagar".
// Mismo patrón que cart.js — se importa aquí para no tener que agregar
// una segunda entrada @vite en las vistas de checkout.
import './checkout.js';
