<?php
// Atribuicoes que o v1 nao via (propriedade, posicao de array, ramo sem chaves, dentro de condicao) e comparacoes
// frouxas com literal (0 == 't' muda no PHP 8): tudo isto precisa de sonda e NAO pode mudar o comportamento.
class O { public $p; public $arr = []; public static $est = 0; }
$o = new O;
$o->p = 'a';
$o->arr['k'] = strlen('abc');
$o->arr[] = 2;
O::$est = 7;
$a = [];
$a['x'] = strlen('abc');
$a[] = 5;
$a['x'] .= 'z';
if (count($a) > 1) $br = 'sem chaves'; else $br = 'else sem chaves';
$s = [];
$fila = [4, 5];
while ($r = array_shift($fila)) { $s[] = $r; }
if (($m = strlen('ab')) > 1) { $mm = $m; }
for ($i = 0; $i < 2; $i++) $acc[] = $i;
foreach ([1, 2] as $k => $v) $z[$k] = $v * 2;
$n = null;
$n ??= 'padrao';
$c1 = ('t' == 0);
$c2 = (0 == 't') ? 'igual' : 'diferente';
$c3 = '' == 0;
$c4 = ($o->p != '');
$c5 = [1, 2][0] == 1;
$c6 = strlen('') != '';
switch (true) { case ($o->p == 'a'): $sw = 'a'; break; default: $sw = 'd'; }
$g = function ($v) { $loc = []; $loc['q'] = $v . 'x'; return $loc; };
// switch com `case` de texto: `switch (0) { case 'a': }` casa no 7.4 e nao casa no 8.x; o que muda e QUAL case roda
function disp($v) {
    switch ($v) {
        case 'a': return 'A';
        case 'b':
        case 'c': $r = 'BC'; break;
        default: $r = 'D';
    }
    return $r;
}
$sw2 = [disp(0), disp('b'), disp('c'), disp('z')];
echo json_encode([$o, O::$est, $a, $br, $s, $mm, $acc, $z, $n, $c1, $c2, $c3, $c4, $c5, $c6, $sw, $g('w'), $sw2]), "\n";
