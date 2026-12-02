<?php
// uso: php teste_fpdf_align.php <raiz com as copias do FPDF> <caso>  -- issue #102
// Gera um PDF chamando Cell/MultiCell/VCell com varios valores de alinhamento e imprime o md5 do PDF
// (sem a data de criacao). Rodar o ORIGINAL no 7.4, o NOVO no 7.4 e o NOVO no 8.5: os tres md5 devem ser iguais.
// casos: fpdf151 | dbagata | fpdfns | pdfns | mcb (FpdfMultiCellBorder, com o scpdf trocado por uma classe vazia)
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING & ~2048);
ini_set('display_errors', '1');
$r = rtrim($argv[1], '/'); $caso = $argv[2];
if (!function_exists('modification')) { function modification($f) { return $f; } }   // as copias antigas carregam as fontes por modification()
switch ($caso) {
  case 'fpdf151': define('FPDF_FONTPATH', '/var/www/html/fpdf151/font/'); require "$r/fpdf151/fpdf.php"; $p = new FPDF(); break;
  case 'dbagata': define('FPDF_FONTPATH', '/var/www/html/dbagata/classes/fpdf151/font/'); require "$r/dbagata/classes/fpdf151/fpdf.php"; $p = new FPDF(); break;
  case 'fpdfns':  define('FPDF_FONTPATH', '/var/www/html/fpdf/font/'); require "$r/fpdf/Fpdf.php"; $p = new \Fpdf\Fpdf(); break;
  case 'pdfns':   define('FPDF_FONTPATH', '/var/www/html/fpdf/font/'); require "$r/fpdf/Fpdf.php"; require "$r/fpdf/Pdf.php"; $p = new \Fpdf\Pdf(); break;
  case 'mcb':
    define('FPDF_FONTPATH', '/var/www/html/fpdf151/font/'); require "$r/fpdf151/fpdf.php";
    eval('class scpdf extends FPDF {}');
    $src = file_get_contents("$r/fpdf151/FpdfMultiCellBorder.php");
    $src = preg_replace('/^<\?php\s*/', '', $src);
    $src = preg_replace('/require_once\(modification\("fpdf151\/scpdf\.php"\)\);/', '', $src);
    eval($src); $p = new FpdfMultiCellBorder(); break;
}
$p->AddPage(); $p->SetFont('Arial', '', 9);
$aligns = array(0, 0.0, 'R', 'C', 'L', '', 'J', 'U', 'D', null, 1, '0');
foreach ($aligns as $a) {
  $p->Cell(40, 5, 'cel ' . var_export($a, true), 1, 1, $a);
  $p->MultiCell(80, 4, 'texto longo o bastante para quebrar a linha e justificar ' . var_export($a, true), 1, $a);
  if (method_exists($p, 'VCell')) { $p->VCell(8, 25, 'vert', 1, 1, $a); }
}
$p->Close();
$s = (function () { return $this->buffer; })->call($p);   // o Output() muda de assinatura entre as copias
$s = preg_replace('/\/CreationDate \(D:[0-9]+\)/', '', $s);
echo "$caso ", strlen($s), " ", md5($s), "\n";
