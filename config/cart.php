<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Configuración del carrito de compras
    |--------------------------------------------------------------------------
    |
    | Un único lugar para los valores usados en los cálculos del carrito
    | (impuestos, envío, etc). Nunca se deben repetir estos números en
    | controladores, servicios o vistas: todos deben leer de aquí.
    |
    */

    // Tasa de impuesto (IVA Costa Rica = 13%).
    'tax_rate' => (float) env('CART_TAX_RATE', 0.13),

    // Costo de envío estándar (colones), aplicado cuando hay artículos
    // en el carrito y el subtotal no alcanza el envío gratis.
    'shipping_flat' => (float) env('CART_SHIPPING_FLAT', 2500),

    // Subtotal mínimo para envío gratuito.
    'free_shipping_threshold' => (float) env('CART_FREE_SHIPPING_THRESHOLD', 30000),

    // Cantidad máxima de un mismo producto que se puede tener en el carrito,
    // independientemente del stock (límite de sensatez / anti-abuso).
    'max_quantity_per_item' => (int) env('CART_MAX_QUANTITY_PER_ITEM', 99),
];
