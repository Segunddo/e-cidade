<?php
// uso: php teste_refeisul.php <phar> <saida.xls>  -- issue #84: o mesmo caminho do EmissaoArquivoRefeisul::gerar()
// (PHPExcel + AdvancedValueBinder + escritor Excel5) com dados fixos, sem banco. Compara o .phar original e o portado
// nos dois runtimes. scratchpad/ nao e montado: docker cp para /tmp antes.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING & ~2048);
ini_set('display_errors', '1');
require_once("phar://{$argv[1]}/PHPExcel.php");
$x = new PHPExcel();
$x->getProperties()->setCreated(1700000000)->setModified(1700000000);
PHPExcel_Cell::setValueBinder(new PHPExcel_Cell_AdvancedValueBinder());
$p = $x->setActiveSheetIndex(0);
foreach (array('A','B','C','D','E','F','G','J','k') as $c) { $x->getActiveSheet()->getColumnDimension($c)->setAutoSize(true); }
$cab = array('Nome','Matricula','CPF','CNPJ','Farmacia','Sacola','Padrao','Servico','CodigoSetor','NomeSetor','CodigoEmpresa','TipoOperacao');
foreach ($cab as $i => $v) { $p->setCellValue(chr(65 + $i) . '1', $v); }
$lin = array("JO\xc3\x83O DA SILVA", '1234', '012.345.678-90', '12345678000199', '1', '0', '15,50', 'S', '10', "SETOR SA\xc3\x9aDE", '987', 'I');
foreach ($lin as $i => $v) { $p->setCellValue(chr(65 + $i) . '2', $v); }
$p->setCellValue('A3', '25%'); $p->setCellValue('C3', 'R$ 1.234,56');
$w = PHPExcel_IOFactory::createWriter($x, 'Excel5');
$w->save($argv[2]);
echo "bytes: ", filesize($argv[2]), "\n";
