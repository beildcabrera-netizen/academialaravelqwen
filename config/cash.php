<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Cash Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for cash session management, shifts, reconciliation.
    |
    */

    // Shift definitions
    'shifts' => [
        'morning' => [
            'label' => 'Mañana',
            'start' => '06:00',
            'end' => '12:59',
        ],
        'afternoon' => [
            'label' => 'Tarde',
            'start' => '13:00',
            'end' => '18:59',
        ],
        'night' => [
            'label' => 'Noche',
            'start' => '19:00',
            'end' => '01:59',
        ],
    ],

    // Reconciliation rules
    'allow_discrepancy_on_close' => true,
    'discrepancy_requires_review' => true,

    // Force close settings
    'force_close_requires_notes' => true,
    'force_close_notes_min_chars' => 10,
    'force_close_notes_max_chars' => 500,

    // Max offline sales before blocking
    'max_offline_sales' => 50,
];
