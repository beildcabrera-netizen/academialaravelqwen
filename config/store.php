<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Store Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Store/POS module: stock, discounts, categories.
    |
    */

    // Negative stock control
    'negative_stock_allowed' => (bool) env('STORE_NEGATIVE_STOCK', false),

    // Discount authorization threshold (Bs)
    'discount_threshold' => (float) env('STORE_DISCOUNT_THRESHOLD', 1.00),

    // Low stock alert
    'low_stock_alert_enabled' => true,

    // Product categories (default seeded values)
    'default_categories' => [
        'Accesorios',
        'Nutrición',
        'Equipamiento',
        'Ropa',
    ],

    // Ticket number format
    'ticket_format' => 'TKT-%s-%03d', // TKT-YYYYMMDD-NNN

    // Max variants per product
    'max_variants_per_product' => 50,
];
