<?php

return [
    'template' => [
        'path' => __DIR__ . '/../templates',
        'temp' => __DIR__ . '/../tmp/templates',
        'auto_refresh' => true,
    ],
    'db' => [
        'driver' => 'sqlite',
        'database' => __DIR__ . '/../var/database.sqlite',
    ],
    'app' => [
        'env' => 'development', // or 'production'
        'debug' => true,
    ],
    'asterisk' => [
        'ami' => [
            'host' => '192.168.1.253',
            'port' => 5038,
            'username' => 'admin',
            'secret' => 'admin',
            'timeout' => 10,
            'ws_port' => 8081,
        ],
        'cdr_db' => [
            'driver' => 'mysql',
            'host' => '192.168.1.8',
            'database' => 'asterisk',
            'username' => 'asterisk',
            'password' => 'asterisk',
        ],
        'ari' => [
            'host' => '192.168.1.253',
            'port' => 8088,
            'username' => 'admin',
            'password' => 'admin',
            'app_name' => 'jezebel',
        ],
        'config_path' => '/etc/asterisk/',
    ],
    'geoip' => [
        'database_path' => __DIR__ . '/../db/geoip/GeoLite2-City.mmdb',
        'license_key' => '', // MaxMind License Key
        'update_url' => 'https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&suffix=tar.gz&license_key=',
    ],
    'cache' => [
        'driver' => 'file', // 'file' or 'redis'
        'path' => __DIR__ . '/../tmp/cache',
        'redis' => [
            'host' => '127.0.0.1',
            'port' => 6379,
            'password' => null,
            'database' => 0,
        ],
    ],
];
