<?php

$config = require __DIR__ . '/config/defaults.php';
$db = $config['db'];

$migrations = ['%%PHINX_CONFIG_DIR%%/db/migrations'];
$seeds = ['%%PHINX_CONFIG_DIR%%/db/seeds'];

$modulesPath = __DIR__ . '/modules';
if (is_dir($modulesPath)) {
    foreach (scandir($modulesPath) as $dir) {
        if ($dir === '.' || $dir === '..') {
            continue;
        }
        $moduleMigrationPath = $modulesPath . '/' . $dir . '/db/migrations';
        if (is_dir($moduleMigrationPath)) {
            $migrations[] = $moduleMigrationPath;
        }
        $moduleSeedPath = $modulesPath . '/' . $dir . '/db/seeds';
        if (is_dir($moduleSeedPath)) {
            $seeds[] = $moduleSeedPath;
        }
    }
}

return
[
    'paths' => [
        'migrations' => $migrations,
        'seeds' => $seeds
    ],
    'environments' => [
        'default_migration_table' => 'phinxlog',
        'default_environment' => 'development',
        'development' => [
            'adapter' => $db['driver'],
            'name' => $db['database'],
            'suffix' => '',
            'host' => $db['host'] ?? null,
            'user' => $db['username'] ?? null,
            'pass' => $db['password'] ?? null,
            'port' => $db['port'] ?? null,
            'charset' => 'utf8',
        ],
    ],
    'version_order' => 'creation'
];
