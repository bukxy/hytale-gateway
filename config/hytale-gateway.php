<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Hytale Gateway Servers
    |--------------------------------------------------------------------------
    |
    | Define one or multiple gateway servers.
    |
    */

    'servers' => [

        'default' => [
            'host'    => '127.0.0.1',
            'port'    => 8080,
            'timeout' => 3,
        ],

        // Exemple server
        // 'freebuild' => [
        //     'servername' => 'Hytale Freebuild', // Used when server status offline
        //     'host' => '127.0.0.1',
        //     'port' => 8081,
        //     'timeout' => 3,
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default server key
    |--------------------------------------------------------------------------
    */

    'default' => 'default',
];