<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Academy Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Academy module: tolerance, enrollment, plans, etc.
    |
    */

    // Attendance tolerance (minutes) — default per group, configurable
    'tolerance_minutes_default' => (int) env('ACADEMY_TOLERANCE_MINUTES', 15),
    'tolerance_minutes_min' => 0,
    'tolerance_minutes_max' => 120,

    // Enrollment rules
    'max_concurrent_enrollments' => (int) env('ACADEMY_MAX_ENROLLMENTS', 3),
    'freeze_requires_justification' => true,
    'freeze_justification_min_chars' => 10,

    // Seniority thresholds (months)
    'seniority_display_threshold' => 1,

    // Retention alert threshold (consecutive absences)
    'retention_alert_absences' => 3,

    // Plan types
    'plan_types' => [
        'monthly' => 'Mensual',
        'quarterly' => 'Trimestral',
        'semester' => 'Semestral',
        'annual' => 'Anual',
        'intensive' => 'Intensivo',
        'summer' => 'Verano',
        'private' => 'Privado',
        'therapeutic' => 'Terapéutico',
    ],

    // Receipt number format
    'receipt_format' => 'REC-%s-%03d', // REC-YYYYMMDD-NNN
];
