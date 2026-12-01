<?php

$vendorDir = getenv('BOOT_TEST_VENDOR_DIR');
$ecidadePath = realpath(__DIR__ . '/../../..');
$cachePath = getenv('BOOT_TEST_CACHE');
$configCachePath = __DIR__ . '/configuration/config-cache.php';
$kernelType = getenv('BOOT_TEST_KERNEL') ?: 'http';

if ($vendorDir === false || $vendorDir === '' || $ecidadePath === false || $cachePath === false || $cachePath === '') {
    throw new RuntimeException('Caminhos do teste de boot nao foram configurados.');
}

if (!defined('ECIDADE_PATH')) {
    define('ECIDADE_PATH', $ecidadePath . DIRECTORY_SEPARATOR);
}

if (!function_exists('modification')) {
    function modification($path)
    {
        return $path;
    }
}

require $vendorDir . '/autoload.php';
require_once $ecidadePath . '/libs/db_autoload.php';

if (!in_array($kernelType, ['http', 'console'], true)) {
    throw new InvalidArgumentException('Tipo de kernel de teste desconhecido.');
}

$bootstrapCachePath = $cachePath . '/bootstrap/cache';

if (!is_dir($bootstrapCachePath) && !mkdir($bootstrapCachePath, 0777, true) && !is_dir($bootstrapCachePath)) {
    throw new RuntimeException('Nao foi possivel criar o cache temporario do teste.');
}

$storagePath = $cachePath . '/storage';

if (!is_dir($storagePath) && !mkdir($storagePath, 0777, true) && !is_dir($storagePath)) {
    throw new RuntimeException('Nao foi possivel criar o storage temporario do teste.');
}

putenv('APP_CONFIG_CACHE=' . $configCachePath);

$app = require $ecidadePath . '/bootstrap/app.php';
$app->useBootstrapPath($cachePath . '/bootstrap');
$app->useStoragePath($cachePath . '/storage');

if ($app->configPath() !== $ecidadePath . '/configuration') {
    throw new RuntimeException('O caminho customizado de configuracao do e-cidade foi alterado.');
}

$app->instance('request', Illuminate\Http\Request::create('/'));

$kernelContract = $kernelType === 'http'
    ? Illuminate\Contracts\Http\Kernel::class
    : Illuminate\Contracts\Console\Kernel::class;
$expectedKernel = $kernelType === 'http' ? App\Http\Kernel::class : App\Console\Kernel::class;
$kernel = $app->make($kernelContract);

if (!$kernel instanceof $expectedKernel) {
    throw new RuntimeException('O bootstrap nao vinculou o kernel esperado da aplicacao.');
}

$middlewareClasses = [];
$kernelReflection = new ReflectionObject($kernel);

foreach (['middleware', 'middlewareGroups', 'routeMiddleware', 'middlewareAliases'] as $propertyName) {
    if (!$kernelReflection->hasProperty($propertyName)) {
        continue;
    }

    $property = $kernelReflection->getProperty($propertyName);
    $middlewareDefinitions = $property->getValue($kernel);

    foreach ($middlewareDefinitions as $definition) {
        foreach (is_array($definition) ? $definition : [$definition] as $middleware) {
            if (!is_string($middleware) || strpos($middleware, '\\') === false) {
                continue;
            }

            $middlewareClass = explode(':', $middleware, 2)[0];

            if (!class_exists($middlewareClass)) {
                throw new RuntimeException('Middleware configurado nao pode ser carregado: ' . $middlewareClass);
            }

            $middlewareClasses[$middlewareClass] = true;
        }
    }
}

try {
    $kernel->bootstrap();
} catch (Throwable $exception) {
    fwrite(STDERR, $exception . PHP_EOL);
    exit(1);
}

$routeCount = count($app['router']->getRoutes());

if ($routeCount === 0) {
    throw new RuntimeException('O boot nao registrou rotas da aplicacao.');
}

if ($kernelType === 'http') {
    $passportTokenRoute = $app['router']->getRoutes()->getByName('passport.token');
    $clientCredentialMiddleware = $app['router']->getMiddleware()['clientCredential'] ?? null;

    if ($passportTokenRoute === null || $passportTokenRoute->uri() !== 'v4/oauth/token') {
        throw new RuntimeException('A rota de token do Passport nao preservou o caminho v4/oauth/token.');
    }

    if ($clientCredentialMiddleware !== \Laravel\Passport\Http\Middleware\CheckToken::class) {
        throw new RuntimeException('O alias clientCredential nao foi sincronizado com o middleware Passport 13.');
    }

    echo sprintf(
        "OK: PHP %s + Laravel %s; kernel HTTP, %d middlewares e providers completos; %d rotas; Passport em v4/oauth/token.\n",
        PHP_VERSION,
        Illuminate\Foundation\Application::VERSION,
        count($middlewareClasses),
        $routeCount
    );
} else {
    if (getenv('BOOT_TEST_ENUMERATE_COMMANDS') === '1') {
        try {
            $commands = $kernel->all();
        } catch (Throwable $exception) {
            fwrite(STDERR, $exception . PHP_EOL);
            exit(1);
        }

        if (count($commands) === 0) {
            throw new RuntimeException('O kernel de console nao carregou comandos.');
        }

        echo sprintf(
            "OK: PHP %s + Laravel %s; kernel de console e %d comandos carregados; %d rotas.\n",
            PHP_VERSION,
            Illuminate\Foundation\Application::VERSION,
            count($commands),
            $routeCount
        );
    } else {
        echo sprintf(
            "OK: PHP %s + Laravel %s; kernel de console inicializado; %d rotas.\n",
            PHP_VERSION,
            Illuminate\Foundation\Application::VERSION,
            $routeCount
        );
    }
}
