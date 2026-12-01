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
foreach ($cases as $i=>$case) {
    $response = new Illuminate\Http\JsonResponse($case['body'], $case['status']);
    $r = $middleware->handle(Illuminate\Http\Request::create($case['path']), function () use ($response) { return $response; });
    $actual=['status'=>$r->getStatusCode(),'json'=>json_decode($r->getContent(),true)];
    $ok=isset($case['unchanged']) ? ($r===$response) : ($actual===$case['expected']);
    $out[$i]=['ok'=>$ok,'status'=>$r->getStatusCode()];
    if (!$ok) { echo json_encode($out),"\n"; exit(1); }
}
echo json_encode($out, JSON_PRETTY_PRINT),"\n";