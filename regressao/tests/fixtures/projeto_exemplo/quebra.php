<?php
// Quebra de verdade na migracao 7.4 -> 8: 0 == 'abc' era true no 7.4 e e false no 8. A resposta muda.
$tipo = isset($_GET['t']) ? $_GET['t'] : 0;
$rotulo = 'padrao';
if ($tipo == 'abc') {
    $rotulo = 'especial';
}
echo "rotulo=" . $rotulo . "\n";
