<?php

$config = require __DIR__ . '/../../../../configuration/app.php';
$config['env'] = 'production';
$config['debug'] = false;
$config['key'] = 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=';

return $config;
