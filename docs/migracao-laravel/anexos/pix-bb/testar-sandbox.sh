#!/usr/bin/env bash
# Autenticacao, geracao e consulta do runner sandbox, usando o SDK real e somente o duble local.
# Uso: bash testar-sandbox.sh <imagem-php> <vendor>
set -euo pipefail
P=$(cd "$(dirname "$0")" && pwd)
R=$(git rev-parse --show-toplevel)
V=$(realpath "${2:?vendor}")
docker run -i --rm --network none -v "$P:/pix:ro" -v "$R/ecidade:/app:ro" -v "$V:/app/vendor:ro" "${1:?imagem}" sh -es <<'SH'
cat > /tmp/autoload.php <<'PHP'
<?php
class BancoDoBrasilDuble {
    const BASE_URL = ['sandbox' => 'http://127.0.0.1:8099/pix'];
    const BASE_AUTH_URL = ['sandbox' => 'http://127.0.0.1:8099/oauth/token'];
}
class_alias(BancoDoBrasilDuble::class, 'App\Domain\Tributario\Arrecadacao\Pix\Bancos\BancoDoBrasil');
require '/app/vendor/autoload.php';
PHP
echo '{"numero_convenio":1234567,"valor_original_solicitacao":10.50,"quantidade_segundo_expiracao":3600}' > /tmp/corpo.json
export PIX_BB_CLIENT_ID=usuario-de-teste PIX_BB_CLIENT_SECRET=senha-de-teste PIX_BB_APP_KEY=chave-de-teste
php -S 127.0.0.1:8099 /pix/double.php >/tmp/server.log 2>&1 &
sleep 1
php /pix/sandbox.php /tmp/autoload.php /tmp/corpo.json > /tmp/saida.txt
printf 'OK autenticacao\nOK geracao\nOK consulta\n' > /tmp/esperado.txt
cmp /tmp/esperado.txt /tmp/saida.txt
echo erro400 > /tmp/duble.modo
if php /pix/sandbox.php /tmp/autoload.php /tmp/corpo.json > /tmp/saida.txt 2>&1; then exit 1; fi
grep -q 'FALHA autenticacao:' /tmp/saida.txt
if grep -Eq 'usuario-de-teste|senha-de-teste|chave-de-teste' /tmp/saida.txt; then exit 1; fi
echo erro400qrcode > /tmp/duble.modo
if php /pix/sandbox.php /tmp/autoload.php /tmp/corpo.json > /tmp/saida.txt 2>&1; then exit 1; fi
grep -q 'FALHA geracao:' /tmp/saida.txt
if grep -Eq 'usuario-de-teste|senha-de-teste|chave-de-teste' /tmp/saida.txt; then exit 1; fi
unset PIX_BB_CLIENT_SECRET
if php /pix/sandbox.php /tmp/autoload.php /tmp/corpo.json > /tmp/saida.txt 2>&1; then exit 1; fi
grep -q 'Variavel obrigatoria ausente: PIX_BB_CLIENT_SECRET' /tmp/saida.txt
echo 'OK runner sandbox: sucesso, falha HTTP e credencial ausente (sem rede)'
SH
