<?php

return [
    'pagination' => [
        'default_per_page' => 15,
        'max_per_page' => 100,
    ],

    'validation' => [
        'decimal_scale' => 2,
        'coordinate_scale' => 7,
        'password_min_length' => 8,
    ],

    'import_export' => [
        'max_import_rows' => 5000,
        'export_chunk_size' => 500,
    ],

    'modules' => [
        'co_so' => [
            'id_module' => 'irrigation.co_so',
            'actions' => ['view', 'create', 'update', 'delete', 'import', 'export'],
        ],
        'cong_trinh' => [
            'id_module' => 'irrigation.cong_trinh',
            'actions' => ['view', 'create', 'update', 'delete', 'import', 'export'],
        ],
        'kenh_rach' => [
            'id_module' => 'irrigation.kenh_rach',
            'actions' => ['view', 'create', 'update', 'delete', 'import', 'export'],
        ],
    ],
];
