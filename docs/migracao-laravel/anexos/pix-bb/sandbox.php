<?php
// Uso: php sandbox.php <vendor/autoload.php> <corpo.json>; credenciais somente por variaveis de ambiente.
use App\Domain\Tributario\Arrecadacao\Pix\Bancos\BancoDoBrasil;
use GuzzleHttp\Client;
use Swagger\Client\Api\Oauth2Api;
use Swagger\Client\Api\QrCodesApi;
use Swagger\Client\Configuration;
use Swagger\Client\Model\ArrecadacaoqrcodesBody;
use Swagger\Client\Model\InlineResponse201;
use Swagger\Client\Model\InlineResponse2001;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$etapa = 'configuracao';
try {
    if ($argc !== 3 || !is_file($argv[1]) || !is_file($argv[2])) {
        throw new RuntimeException('Uso: php sandbox.php <vendor/autoload.php> <corpo.json>');
    }
    foreach (['PIX_BB_CLIENT_ID', 'PIX_BB_CLIENT_SECRET', 'PIX_BB_APP_KEY'] as $nome) {
        if (getenv($nome) === false || trim(getenv($nome)) === '') {
            throw new RuntimeException("Variavel obrigatoria ausente: $nome");
        }
    }
    $dados = json_decode(file_get_contents($argv[2]), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($dados) || empty($dados['numero_convenio'])) {
        throw new RuntimeException('O corpo deve conter os campos do SDK, incluindo numero_convenio.');
    }
    require $argv[1];
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
    ini_set('display_errors', '0');

    $config = new Configuration();
    $config->setAmbienteBB('T');
    $config->setHost(BancoDoBrasil::BASE_URL['sandbox']);
    $config->setUrlAutenticacaoOauth2(BancoDoBrasil::BASE_AUTH_URL['sandbox']);
    $config->setChaveAplicacaoBB(getenv('PIX_BB_APP_KEY'));
    $config->setUsername(getenv('PIX_BB_CLIENT_ID'));
    $config->setPassword(getenv('PIX_BB_CLIENT_SECRET'));
    $cliente = new Client(['connect_timeout' => 10, 'timeout' => 30, 'allow_redirects' => false]);

    $etapa = 'autenticacao';
    $token = (new Oauth2Api($cliente, $config))->gerarAccessToken();
    if (!is_string($token) || $token === '') {
        throw new RuntimeException('Token ausente.');
    }
    $config->setAccessToken($token);
    echo "OK autenticacao\n";

    $etapa = 'geracao';
    $api = new QrCodesApi($cliente, $config);
    $resposta = $api->criaBoletoBancarioId(new ArrecadacaoqrcodesBody($dados), $token, $config->getChaveAplicacaoBB());
    if (!$resposta instanceof InlineResponse201 || !$resposta->getQrCode()
        || !$resposta->getLinkQrCode() || !$resposta->getCodigoConciliacaoSolicitante()) {
        throw new RuntimeException('Resposta sem QR Code ou identificador.');
    }
    echo "OK geracao\n";

    $etapa = 'consulta';
    $consulta = $api->consultaQrCodeArrecadacao(
        $resposta->getCodigoConciliacaoSolicitante(), $token, $config->getChaveAplicacaoBB(), $dados['numero_convenio']
    );
    if (!$consulta instanceof InlineResponse2001 || $consulta->getQrCode() !== $resposta->getQrCode()
        || $consulta->getLinkQrCode() !== $resposta->getLinkQrCode()) {
        throw new RuntimeException('Consulta divergente da geracao.');
    }
    echo "OK consulta\n";
} catch (Throwable $e) {
    // A mensagem do SDK pode conter app-key na URL e dados do contribuinte.
    $detalhe = $etapa === 'configuracao' ? $e->getMessage() : get_class($e) . ' (codigo ' . $e->getCode() . ')';
    fwrite(STDERR, "FALHA $etapa: $detalhe\n");
    exit(1);
}
