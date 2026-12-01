<?php

$ecidadeConfigPath = __DIR__ . '/../../../../configuration';
$config = [];

foreach (glob($ecidadeConfigPath . '/*.php') as $file) {
    $config[basename($file, '.php')] = require $file;
}

$config['app'] = require __DIR__ . '/app.php';
$config['database'] = [
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ],
    ],
];
$config['passport'] = [
    'path' => 'v4/oauth',
    'middleware' => [],
];

return $config;
