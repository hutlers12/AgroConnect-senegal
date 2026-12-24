<?php
declare(strict_types=1);

return [
    'name'         => env('APP_NAME', 'AgroConnect Sénégal'),
    'env'          => env('APP_ENV', 'production'),
    'debug'        => (bool) env('APP_DEBUG', false),
    'url'          => env('APP_URL', ''),
    'timezone'     => 'Africa/Dakar',
    // Déconnexion automatique après 2 h d'inactivité
    'session_idle' => 7200,
];
