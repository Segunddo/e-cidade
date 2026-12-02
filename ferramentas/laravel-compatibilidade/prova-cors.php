<?php
// Real CORS middleware, response classes and synthetic origins. No database or network.
require getenv('VENDOR') . '/autoload.php';
require getenv('CORS_SOURCE');
$middleware = new App\Http\Middleware\CorsMiddleware();
$types = [
    'illuminate' => function () { return new Illuminate\Http\Response('conteudo', 202, ['Vary' => 'Accept-Encoding']); },
    'json' => function () { return new Illuminate\Http\JsonResponse(['ok' => true], 202); },
    'redirect' => function () { return new Illuminate\Http\RedirectResponse('/destino', 302); },
    'symfony' => function () { return new Symfony\Component\HttpFoundation\Response('conteudo', 202); },
    'stream' => function () { return new Symfony\Component\HttpFoundation\StreamedResponse(function () {}, 202); },
    'binary' => function () { return new Symfony\Component\HttpFoundation\BinaryFileResponse(__FILE__); },
];
$origins = [
    ['permitidas' => null, 'origem' => null, 'esperada' => '*'],
    ['permitidas' => null, 'origem' => 'https://cliente.example', 'esperada' => 'https://cliente.example'],
    ['permitidas' => '*', 'origem' => 'https://cliente.example', 'esperada' => 'https://cliente.example'],
    ['permitidas' => 'https://a.example,https://b.example', 'origem' => 'https://b.example', 'esperada' => 'https://b.example'],
    ['permitidas' => 'https://a.example,https://b.example', 'origem' => 'https://fora.example', 'esperada' => 'https://a.example'],
];
$out = [];
foreach ($origins as $i => $origin) {
    if ($origin['permitidas'] === null) { unset($_ENV['ALLOWED_ORIGINS'], $_SERVER['ALLOWED_ORIGINS']); putenv('ALLOWED_ORIGINS'); }
    else { $_ENV['ALLOWED_ORIGINS'] = $_SERVER['ALLOWED_ORIGINS'] = $origin['permitidas']; putenv('ALLOWED_ORIGINS=' . $origin['permitidas']); }
    if ($origin['origem'] === null) { unset($_SERVER['HTTP_ORIGIN']); }
    else { $_SERVER['HTTP_ORIGIN'] = $origin['origem']; }
    foreach ($types as $name => $make) {
        $response = $make(); $body = $response->getContent(); $status = $response->getStatusCode();
        try {
            $r = $middleware->handle(new Illuminate\Http\Request(), function () use ($response) { return $response; });
            if ($r !== $response || $r->getContent() !== $body || $r->getStatusCode() !== $status) { throw new RuntimeException('Response changed'); }
            $headers = [];
            foreach (['Access-Control-Allow-Origin','Access-Control-Allow-Methods','Access-Control-Allow-Headers','Vary','Access-Control-Allow-Credentials'] as $h) { $headers[$h] = $r->headers->get($h); }
            $expected = [
                'Access-Control-Allow-Origin' => $origin['esperada'],
                'Access-Control-Allow-Methods' => 'PUT, POST, DELETE, GET, OPTIONS',
                'Access-Control-Allow-Headers' => 'Accept, Authorization, Content-Type, x-requested-with',
                'Vary' => 'Origin',
                'Access-Control-Allow-Credentials' => 'true',
            ];
            if ($headers !== $expected) { throw new RuntimeException('CORS headers changed'); }
            $out[$i . ':' . $name] = ['status' => $status, 'headers' => $headers];
        } catch (Throwable $e) { $out[$i . ':' . $name] = ['erro' => get_class($e) . ': ' . $e->getMessage()]; }
    }
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
foreach ($out as $result) { if (isset($result['erro'])) { exit(1); } }
