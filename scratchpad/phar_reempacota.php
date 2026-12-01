<?php
// reempacota o PHPExcel.phar portado (issue #84) com o MESMO stub, alias e assinatura SHA-1 do original.
// Rodar no 7.4 (a referencia), como root: docker cp scratchpad/phar_reempacota.php ecidade_php74:/tmp/r.php && docker exec -u root ecidade_php74 php -d phar.readonly=0 /tmp/r.php
// Entrada: o .phar ORIGINAL em ext/php/PHPExcel.phar (o de antes da PR #84; depois dela, use o do git) e os arquivos portados em
// tmp/phar_porte/novo/. Saida: tmp/phar_porte/PHPExcel.phar, a copiar para ext/php/.
$orig = '/var/www/html/ext/php/PHPExcel.phar';
$novo = '/var/www/html/tmp/phar_porte/PHPExcel.phar';
$dir  = '/var/www/html/tmp/phar_porte/novo';
@unlink($novo);
$o = new Phar($orig);
$stub = $o->getStub(); $rels = array();
foreach (new RecursiveIteratorIterator($o) as $f) {           // mesma ordem de entradas do original
    $rels[] = substr($f->getPathname(), strlen("phar://$orig/"));
}
unset($o, $f);                                                 // libera o alias antes de criar o novo
$p = new Phar($novo, 0, 'PHPExcel.phar');
$p->startBuffering();
foreach ($rels as $rel) { $p->addFile("$dir/$rel", $rel); }
$p->setStub($stub);
$p->setSignatureAlgorithm(Phar::SHA1);
$p->stopBuffering();
$n = new Phar($novo);
echo count($n), " entradas; alias=", $n->getAlias(), "; assinatura=", $n->getSignature()['hash_type'], "; stub igual=", var_export($n->getStub() === $stub, true), "\n";
