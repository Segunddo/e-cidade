<?php
// O dado diverge no meio (a versao do PHP entra numa variavel) mas a resposta final e a mesma: correto.
$maior = PHP_MAJOR_VERSION;
$marca = $maior >= 8 ? 'novo' : 'antigo';
$resposta = 'ok';
echo "resposta=" . $resposta . "\n";
