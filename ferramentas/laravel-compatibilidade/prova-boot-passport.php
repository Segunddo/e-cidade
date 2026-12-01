<?php
chdir('/var/www/html');
require 'bootstrap.php';
$app = require 'bootstrap/app.php';
if (($argv[1] ?? '') === 'http') { $app->make(Illuminate\Contracts\Http\Kernel::class); }
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$alias = $app['router']->getMiddleware()['clientCredential'];
$modern = !method_exists(Laravel\Passport\Passport::class, 'routes');
$expected = $modern ? Laravel\Passport\Http\Middleware\CheckToken::class : Laravel\Passport\Http\Middleware\CheckClientCredentials::class;
$property = (new ReflectionObject($http))->getProperty('middleware');
if (PHP_VERSION_ID < 80100) { $property->setAccessible(true); }
$amount = count(array_filter($property->getValue($http), function ($m) { return $m === App\Http\Middleware\Passport13LegacyErrors::class; }));
$result = ['contexto'=>$argv[1] ?? 'console','alias'=>$alias,'classe_existe'=>class_exists($alias),'erros_oauth_registrado'=>$amount,'rotas'=>count($app['router']->getRoutes()),'comandos'=>count($app->make(Illuminate\Contracts\Console\Kernel::class)->all())];
echo json_encode($result), "\n";
exit($alias === $expected && class_exists($alias) && $amount === ($modern ? 1 : 0) ? 0 : 1);