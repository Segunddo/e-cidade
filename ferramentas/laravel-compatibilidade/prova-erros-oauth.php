<?php
require getenv('VENDOR') . '/autoload.php';
require getenv('ERRORS_SOURCE');
$middleware = new App\Http\Middleware\Passport13LegacyErrors();
$cases = [
    ['path'=>'/v4/oauth/token', 'status'=>401, 'body'=>['error'=>'invalid_client','error_description'=>'Client authentication failed'], 'expected'=>['status'=>500,'json'=>['error'=>true,'message'=>'Client authentication failed']]],
    ['path'=>'/v4/oauth/token', 'status'=>400, 'body'=>['error'=>'unsupported_grant_type','error_description'=>'Grant not supported','hint'=>'synthetic'], 'expected'=>['status'=>500,'json'=>['error'=>true,'message'=>'Grant not supported']]],
    ['path'=>'/v4/oauth/token', 'status'=>400, 'body'=>['error'=>'invalid_grant','error_description'=>'Credentials incorrect'], 'expected'=>['status'=>500,'json'=>['error'=>true,'message'=>'Credentials incorrect']]],
    ['path'=>'/v4/oauth/token', 'status'=>200, 'body'=>['ok'=>true], 'unchanged'=>true],
    ['path'=>'/v4/outra-rota', 'status'=>401, 'body'=>['error'=>'invalid_client','error_description'=>'Client authentication failed'], 'unchanged'=>true],
    ['path'=>'/v4/oauth/token', 'status'=>500, 'body'=>['error'=>true,'message'=>'erro existente'], 'unchanged'=>true],
];
$out=[];
foreach ([Illuminate\Http\JsonResponse::class, Symfony\Component\HttpFoundation\JsonResponse::class] as $responseClass) {
foreach ($cases as $i=>$case) {
    $response = new $responseClass($case['body'], $case['status']);
    $headers = ['Access-Control-Allow-Origin'=>'https://origem.exemplo', 'Access-Control-Allow-Credentials'=>'true', 'Vary'=>'Origin', 'WWW-Authenticate'=>'Bearer realm="teste"', 'X-Prova'=>'preservado'];
    foreach ($headers as $key=>$value) { $response->headers->set($key,$value); }
    $response->headers->setCookie(new Symfony\Component\HttpFoundation\Cookie('prova','sintetica'));
    $response->headers->set('Content-Length', '999');
    $r = $middleware->handle(Illuminate\Http\Request::create($case['path']), function () use ($response) { return $response; });
    $actual=['status'=>$r->getStatusCode(),'json'=>json_decode($r->getContent(),true)];
    $ok=isset($case['unchanged']) ? ($r===$response) : ($actual===$case['expected']);
    foreach ($headers as $key=>$value) { $ok = $ok && $r->headers->get($key) === $value; }
    $ok = $ok && $r === $response && count($r->headers->getCookies()) === 1;
    if (!isset($case['unchanged'])) { $ok = $ok && !$r->headers->has('Content-Length'); }
    $out[$responseClass . $i]=['ok'=>$ok,'status'=>$r->getStatusCode()];
    if (!$ok) { echo json_encode($out),"\n"; exit(1); }
}
}
echo json_encode($out, JSON_PRETTY_PRINT),"\n";