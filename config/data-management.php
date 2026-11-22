<?php
return [
    'source_root' => env('DATA_SOURCE_ROOT', '/mnt/maintenance-source'),
    'protected_admin_path' => base_path('data/protected-admin.json'),
    'inventory_root' => base_path('data/resultado'),
    'mapping_path' => base_path('data/correspondencias.json'),
    'mapping_template' => base_path('data/correspondencias.json.example'),
];
