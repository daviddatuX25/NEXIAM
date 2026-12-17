<?php

return [
    'admin_key' => env('TAM_ADMIN_KEY'),
    'admin_key_file' => env('TAM_ADMIN_KEY_FILE', storage_path('app/private/research-tam/admin-key')),
    'collection_pause_file' => storage_path('app/private/research-tam/collection-paused'),
];
