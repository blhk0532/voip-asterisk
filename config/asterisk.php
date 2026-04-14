<?php

return [
    'ami' => [
        'host' => env('ASTERISK_AMI_HOST', '127.0.0.1'),
        'port' => env('ASTERISK_AMI_PORT', 5038),
        'username' => env('ASTERISK_AMI_USERNAME', 'admin'),
        'secret' => env('ASTERISK_AMI_SECRET', 'secret'),
    ],
    'ari' => [
        'enabled' => env('ASTERISK_ARI_ENABLED', false),
        'host' => env('ASTERISK_ARI_HOST', '127.0.0.1'),
        'port' => env('ASTERISK_ARI_PORT', 8088),
        'username' => env('ASTERISK_ARI_USERNAME', 'admin'),
        'password' => env('ASTERISK_ARI_PASSWORD', 'secret'),
        'app' => env('ASTERISK_ARI_APP', 'voip-dashboard'),
    ],
];
