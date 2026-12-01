<?php
require getenv('VENDOR') . '/autoload.php';
foreach ([
    App\Providers\Passport13CompatibilityServiceProvider::class,
    App\Auth\SegredoClienteTextoPuro::class,
    App\Auth\AccessTokenComDatasInteiras::class,
    App\Http\Middleware\Passport13LegacyErrors::class,
] as $class) {
    if (!class_exists($class)) {
        fwrite(STDERR, $class . " AUSENTE\n");
        exit(1);
    }
    echo $class, " OK\n";
}