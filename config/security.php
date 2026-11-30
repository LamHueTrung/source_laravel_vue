<?php

return [
    'session_idle_timeout_minutes' => (int) env('SECURITY_SESSION_IDLE_MINUTES', 60),
    'ip_block_max_violations' => (int) env('SECURITY_IP_MAX_VIOLATIONS', 10),
    'ip_block_minutes' => (int) env('SECURITY_IP_BLOCK_MINUTES', 30),
    'two_factor_step_up_minutes' => (int) env('SECURITY_2FA_STEP_UP_MINUTES', 15),
    'upload' => [
        'max_file_size_kb' => (int) env('UPLOAD_MAX_FILE_KB', 10240), // 10MB
        'max_image_size_kb' => (int) env('UPLOAD_MAX_IMAGE_KB', 5120), // 5MB
        'allowed_file_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'xml', 'zip'],
        'allowed_image_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'allowed_file_mimes' => [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/csv',
            'text/plain',
            'application/xml',
            'text/xml',
            'application/zip',
        ],
        'allowed_image_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
        ],
    ],
];
