<?php
/*
 *     E-cidade Software Publico para Gestao Municipal
 *  Copyright (C) 2009  DBSeller Servicos de Informatica
 *                            www.dbseller.com.br
 *                         e-cidade@dbseller.com.br
 *
 *  Este programa e software livre; voce pode redistribui-lo e/ou
 *  modifica-lo sob os termos da Licenca Publica Geral GNU, conforme
 *  publicada pela Free Software Foundation; tanto a versao 2 da
 *  Licenca como (a seu criterio) qualquer versao mais nova.
 *
 *  Este programa e distribuido na expectativa de ser util, mas SEM
 *  QUALQUER GARANTIA; sem mesmo a garantia implicita de
 *  COMERCIALIZACAO ou de ADEQUACAO A QUALQUER PROPOSITO EM
 *  PARTICULAR. Consulte a Licenca Publica Geral GNU para obter mais
 *  detalhes.
 *
 *  Voce deve ter recebido uma copia da Licenca Publica Geral GNU
 *  junto com este programa; se nao, escreva para a Free Software
 *  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA
 *  02111-1307, USA.
 *
 *  Copia da licenca no diretorio licenca/licenca_en.txt
 *                                licenca/licenca_pt.txt
 */

//programas
require(modification("libs/db_stdlib.php"));
require(modification("libs/db_conecta.php"));
include(modification("libs/db_sessoes.php"));
include(modification("libs/db_usuariosonline.php"));
include(modification("classes/db_db_sysprikey_classe.php"));
include(modification("classes/db_db_sysarqcamp_classe.php"));
include(modification("classes/db_db_sysarquivo_classe.php"));
include(modification("classes/db_db_sysarqmod_classe.php"));
$cldb_sysarqcamp = new cl_db_sysarqcamp ( );
$cldb_sysprikey = new cl_db_sysprikey ( );
$cldb_sysarquivo = new cl_db_sysarquivo ( );
$cldb_sysarqmod = new cl_db_sysarqmod ( );
?>
<html>
<head>
<title>DBSeller Inform&aacute;tica Ltda - P&aacute;gina Inicial</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<meta http-equiv="Expires" CONTENT="0">
<script language="JavaScript" type="text/javascript"
	src="scripts/scripts.js"></script>
<link href="estilos.css" rel="stylesheet" type="text/css">
</head>
<body bgcolor=#CCCCCC leftmargin="0" topmargin="0" marginwidth="0"
	marginheight="0" onLoad="a=1">
<?php

parse_str($HTTP_SERVER_VARS["QUERY_STRING"] ?? '', $queryString);
if (isset($queryString['codarq'])) {
	$codarq = $queryString['codarq'];
}
if (isset($queryString['codfilhos'])) {
	$codfilhos = $queryString['codfilhos'];
}
// Tabelas
$codarqpai = $codarq;

//pega os dados ta tabela db_sysarquivo
$result01 = $cldb_sysarquivo->sql_record ( $cldb_sysarquivo->sql_query_file ( $codarq, "nomearq as nometab, tipotabela" ) );
db_fieldsmemory ( $result01, 0 );

$arr_nometabfilho = array ();
$arr_codarqfilho = explode( "XX", $codfilhos );
for($i = 0; $i < count ( $arr_codarqfilho ); $i ++) {
	$result01 = $cldb_sysarquivo->sql_record ( $cldb_sysarquivo->sql_query_file ( $arr_codarqfilho [$i], "nomearq as tabfilho, tipotabela as tipotabelafilho" ) );
	db_fieldsmemory ( $result01, 0 );
	$arr_nometabfilho [$i] = $tabfilho;
}

for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
	$arr_nometabfilho [$l] = trim ( $arr_nometabfilho [$l] );
}

$result = $cldb_sysarqmod->sql_record ( $cldb_sysarqmod->sql_query ( null, $codarq, "db_sysarqmod.codarq,db_sysarquivo.nomearq,db_sysarqmod.codmod,db_sysmodulo.nomemod,db_sysarquivo.rotulo" ) );

//rotina que gera abas
$RecordsetTabMod = $result;
$root = substr ( $HTTP_SERVER_VARS ['SCRIPT_FILENAME'], 0, strrpos ( $HTTP_SERVER_VARS ['SCRIPT_FILENAME'], "/" ) );
$siglamod = strtolower(pg_result ( $result, 0, 'nomemod' ));

umask ( 74 );
$siglamod = substr ( $siglamod, 0, 3 );
$arr_arqaba = array ("0" => "001.php", "1" => "002.php", "2" => "003.php" );
$arr_arqpro = array ("0" => "004.php", "1" => "005.php", "2" => "006.php" );
$arr_arqnom = array ("0" => "incluir", "1" => "alterar", "2" => "excluir" );

$nometab = trim ( $nometab );
for($u = 0; $u < count ( $arr_arqaba ); $u ++) {
	//////////////////////////////////////////////////////////////////////////////////////////////////////////////////
	//rotina  que gera as abas de manutenção
	$arq = $root . "/" . $siglamod . "1_" . $nometab . $arr_arqaba [$u];
	$fd1 = fopen ( strtolower ( $arq ), "w" );
	($fd1 ? fputs ( $fd1, "<?\n" ) : false);
	($fd1 ? fputs ( $fd1, 'require(modification("libs/db_stdlib.php"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, 'require(modification("libs/db_conecta.php"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, 'include(modification("libs/db_sessoes.php"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, 'include(modification("libs/db_usuariosonline.php"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, 'include(modification("dbforms/db_funcoes.php"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, 'include(modification("dbforms/db_classesgenericas.php"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '$clcriaabas     = new cl_criaabas;' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '$db_opcao = 1;' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '?>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<html>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<head>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <title>DBSeller Inform&aacute;tica Ltda - P&aacute;gina Inicial</title>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <meta http-equiv="Expires" CONTENT="0">' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <script language="JavaScript" type="text/javascript" src="scripts/scripts.js"></script>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <link href="estilos.css" rel="stylesheet" type="text/css">' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '</head>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<body bgcolor=#CCCCCC leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" >' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<table width="790" height="18"  border="0" cellpadding="0" cellspacing="0" bgcolor="#5786B2">' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <tr> ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '    <td width="360">&nbsp;</td>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '    <td width="263">&nbsp;</td>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '    <td width="25">&nbsp;</td>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '    <td width="140">&nbsp;</td>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  </tr>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '</table>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<table valign="top" marginwidth="0" width="790" border="0" cellspacing="0" cellpadding="0">' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  <tr> ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '    <td height="430" align="left" valign="top" bgcolor="#CCCCCC"> ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '     <?' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '	     $clcriaabas->identifica = array("' . $nometab . '"=>"' . $nometab . '"' ) : false);
	//for para colocar todas as tabelhas filhas
	for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
		($fd1 ? fputs ( $fd1, ',"' . $arr_nometabfilho [$l] . '"=>"' . $arr_nometabfilho [$l] . '"' ) : false);
	}
	($fd1 ? fputs ( $fd1, '); ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '	     $clcriaabas->src = array("' . $nometab . '"=>"' . strtolower ( $siglamod . '1_' . $nometab . $arr_arqpro [$u] ) . '");' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '	     $clcriaabas->disabled   =  array(' ) : false);

	//for para colocar todas as tabelhas filhas
	$pri = '';
	for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
		($fd1 ? fputs ( $fd1, $pri . '"' . $arr_nometabfilho [$l] . '"=>"true"' ) : false);
		$pri = ',';
	}
	($fd1 ? fputs ( $fd1, '); ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '	     $clcriaabas->cria_abas(); ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '     ?> ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '    </td>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '  </tr>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '</table>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<form name="form1">' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '</form>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '<?php ' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '	db_menu(db_getsession("DB_id_usuario"),db_getsession("DB_modulo"),db_getsession("DB_anousu"),db_getsession("DB_instit"));' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '?>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '</body>' . "\n" ) : false);
	($fd1 ? fputs ( $fd1, '</html>' . "\n" ) : false);
	($fd1 ? fclose ( $fd1 ) : false);
}
/*************************************************************************************************************************/
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//rotina que gera os programas de manutenção da tabela pai
for($u = 0; $u < count ( $arr_arqaba ); $u ++) {
	umask ( 74 );
	$arq002 = $root . "/" . $siglamod . "1_" . $nometab . $arr_arqpro [$u];
	$fd1 = fopen ( strtolower ( $arq002 ), "w" );
	($fd1 ? fputs ( $fd1, "<?\n" ) : false);
	//$resultpkfilho   = $cldb_sysprikey->sql_record($cldb_sysprikey->sql_query(null,$codarqfilho,null,"db_syscampo.nomecam as nomecamfilho","db_sysprikey.sequen"));
	//$numrowspkfilho =  $cldb_sysprikey->numrows;


	$resultpk = $cldb_sysprikey->sql_record ( $cldb_sysprikey->sql_query ( null,
                                                                         $codarq,
                                                                         null,
                                                                         "db_sysarquivo.nomearq,db_syscampo.nomecam,db_sysprikey.sequen",
                                                                         "db_sysprikey.sequen" )
                                          );
	$numrowspk = $cldb_sysprikey->numrows;

	$resultcamp = $cldb_sysarqcamp->sql_record ( $cldb_sysarqcamp->sql_query ( $codarq, null, null, "db_syscampo.*", "db_sysarqcamp.seqarq" ) );
	$numrowscamp = $cldb_sysarqcamp->numrows;
	if ($numrowscamp > 0) {
		($fd1 ? fputs ( $fd1, 'require(modification("libs/db_stdlib.php"));' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, 'require(modification("libs/db_conecta.php"));' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, 'include(modification("libs/db_sessoes.php"));' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, 'include(modification("libs/db_usuariosonline.php"));' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, 'include(modification("dbforms/db_funcoes.php"));' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, 'include(modification("classes/db_' . $nometab . '_classe.php"));' . "\n" ) : false);

		//rotina que inclui todas as classes filhas
		for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
			($fd1 ? fputs ( $fd1, 'include(modification("classes/db_' . $arr_nometabfilho [$l] . '_classe.php"));' . "\n" ) : false);
		}

		($fd1 ? fputs ( $fd1, '$cl' . $nometab . ' = new cl_' . $nometab . ';' . "\n" ) : false);

		($fd1 ? fputs ( $fd1, '  /*' . "\n" ) : false);
		for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
			($fd1 ? fputs ( $fd1, '$cl' . $arr_nometabfilho [$l] . ' = new cl_' . $arr_nometabfilho [$l] . ';' . "\n" ) : false);
		}
		($fd1 ? fputs ( $fd1, '  */' . "\n" ) : false);

		($fd1 ? fputs ( $fd1, 'db_postmemory($HTTP_POST_VARS);' . "\n" ) : false);
		if ($arr_arqnom [$u] == "incluir") {
			($fd1 ? fputs ( $fd1, '   $db_opcao = 1;' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '$db_botao = true;' . "\n" ) : false);
		} else if ($arr_arqnom [$u] == "alterar") {
			($fd1 ? fputs ( $fd1, '   $db_opcao = 22;' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '$db_botao = false;' . "\n" ) : false);
		} else if ($arr_arqnom [$u] == "excluir") {
			($fd1 ? fputs ( $fd1, '   $db_opcao = 33;' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '$db_botao = false;' . "\n" ) : false);
		}

		($fd1 ? fputs ( $fd1, 'if(isset($' . $arr_arqnom [$u] . ')){' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  $sqlerro=false;' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  db_inicio_transacao();' . "\n" ) : false);

		//////////////////////////////////////////////////////////////////////////////////
		//quando for o programa de exclusão, ele irá montar para excluir das tabelas filhas
		if ($arr_arqnom [$u] == "excluir") {

			for($l = 0; $l < count ( $arr_codarqfilho ); $l ++) {
				$codarqfilho = $arr_codarqfilho [$l];
				$nometabfilho = $arr_nometabfilho [$l];

				$resultpkfilho = $cldb_sysprikey->sql_record ( $cldb_sysprikey->sql_query ( null, $codarqfilho, null, "db_syscampo.nomecam as nomecamfilho", "db_sysprikey.sequen" ) );
				$numrowspkfilho = $cldb_sysprikey->numrows;
				if ($numrowspk > 0) {
					for($p = 0; $p < $numrowspk; $p ++) {
						db_fieldsmemory ( $resultpkfilho, $p );
						db_fieldsmemory ( $resultpk, $p );
						($fd1 ? fputs ( $fd1, '  $cl' . $nometabfilho . '->' . trim ( $nomecamfilho ) . '=$' . $nomecam . ';' . "\n" ) : false);
					}
				}
				($fd1 ? fputs ( $fd1, '  $cl' . $nometabfilho . '->' . $arr_arqnom [$u] . '(' ) : false);
				if ($numrowspkfilho > 0) {
					$virgula = "";
					for($p = 0; $p < $numrowspk; $p ++) {
						db_fieldsmemory ( $resultpk, $p );
						($fd1 ? fputs ( $fd1, $virgula . '$' . trim ( $nomecam ) ) : false);
						$virgula = ",";
					}
				}
				($fd1 ? fputs ( $fd1, ');' . "\n\n" ) : false);
				($fd1 ? fputs ( $fd1, '  if($cl' . $nometabfilho . '->erro_status==0){' . "\n" ) : false);
				($fd1 ? fputs ( $fd1, '    $sqlerro=true;' . "\n" ) : false);
				($fd1 ? fputs ( $fd1, '  } ' . "\n" ) : false);
				($fd1 ? fputs ( $fd1, '  $erro_msg = $cl' . $nometabfilho . '->erro_msg; ' . "\n" ) : false);
			}
		}
		//fim
		//////////////////////////////////////////////////
		($fd1 ? fputs ( $fd1, '  $cl' . $nometab . '->' . $arr_arqnom [$u] . '(' ) : false);
		if ($numrowspk > 0) {
			$virgula = "";
			for($p = 0; $p < $numrowspk; $p ++) {
				db_fieldsmemory ( $resultpk, $p );
				($fd1 ? fputs ( $fd1, $virgula . '$' . trim ( $nomecam ) ) : false);
				$virgula = ",";
			}
		}
		($fd1 ? fputs ( $fd1, ');' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  if($cl' . $nometab . '->erro_status==0){' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    $sqlerro=true;' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  } ' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  $erro_msg = $cl' . $nometab . '->erro_msg; ' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  db_fim_transacao($sqlerro);' . "\n" ) : false);
		if ($arr_arqnom [$u] == "alterar") {
			($fd1 ? fputs ( $fd1, '   $db_opcao = 2;' . "\n" ) : false);
		} else if ($arr_arqnom [$u] == "excluir") {
			($fd1 ? fputs ( $fd1, '   $db_opcao = 3;' . "\n" ) : false);
		} else {
			if ($numrowspk > 0) {
				$virgula = "";
				for($p = 0; $p < $numrowspk; $p ++) {
					db_fieldsmemory ( $resultpk, $p );
					($fd1 ? fputs ( $fd1, '   $' . trim ( $nomecam ) . '= $cl' . $nometab . '->' . $nomecam . ';' . "\n" ) : false);
					$virgula = ",";
				}
			}
			($fd1 ? fputs ( $fd1, '   $db_opcao = 1;' . "\n" ) : false);
		}
		($fd1 ? fputs ( $fd1, '   $db_botao = true;' . "\n" ) : false);

		if ($arr_arqnom [$u] == "alterar" || $arr_arqnom [$u] == "excluir") {
			($fd1 ? fputs ( $fd1, '}else if(isset($chavepesquisa)){' . "\n" ) : false);

			if ($arr_arqnom [$u] == "alterar") {
				($fd1 ? fputs ( $fd1, '   $db_opcao = 2;' . "\n" ) : false);
			} else {
				($fd1 ? fputs ( $fd1, '   $db_opcao = 3;' . "\n" ) : false);
			}
			($fd1 ? fputs ( $fd1, '   $db_botao = true;' . "\n" ) : false);

			($fd1 ? fputs ( $fd1, '   $result = $cl' . $nometab . '->sql_record($cl' . $nometab . '->sql_query($chavepesquisa' ) : false);

			if ($numrowspk > 1) {
				$virgula = "";
				for($p = 1; $p < $numrowspk; $p ++) {
					($fd1 ? fputs ( $fd1, ',$chavepesquisa' . $p ) : false);
					$virgula = ",";
				}
			}

			($fd1 ? fputs ( $fd1, ')); ' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '   db_fieldsmemory($result,0);' . "\n" ) : false);
		}

		($fd1 ? fputs ( $fd1, '}' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '?>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<html>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<head>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<title>DBSeller Inform&aacute;tica Ltda - P&aacute;gina Inicial</title>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<meta http-equiv="Expires" CONTENT="0">' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<script language="JavaScript" type="text/javascript" src="scripts/scripts.js"></script>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<link href="estilos.css" rel="stylesheet" type="text/css">' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '</head>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<body bgcolor=#CCCCCC leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" onLoad="a=1" >' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<table width="790" border="0" cellspacing="0" cellpadding="0">' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  <tr> ' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    <td height="430" align="left" valign="top" bgcolor="#CCCCCC"> ' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    <center>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '	<?' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '	include(modification("forms/db_frm' . $nometab . '.php"));' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '	?>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    </center>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '	</td>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  </tr>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '</table>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '</body>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '</html>' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '<?' . "\n" ) : false);

		($fd1 ? fputs ( $fd1, 'if(isset($' . $arr_arqnom [$u] . ')){' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  if($sqlerro==true){' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    db_msgbox($erro_msg);' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    if($cl' . $nometab . '->erro_campo!=""){' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '      echo "<script> document.form1.".$cl' . $nometab . '->erro_campo.".style.backgroundColor=\'#99A9AE\';</script>";' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '      echo "<script> document.form1.".$cl' . $nometab . '->erro_campo.".focus();</script>";' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '    };' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '  }else{' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '   db_msgbox($erro_msg);' . "\n" ) : false);
		if ($arr_arqnom [$u] == "incluir") {
			if ($numrowspk > 0) {
				$query = '';
				$virgula = "";
				$cont = '';
				for($p = 0; $p < $numrowspk; $p ++) {
					db_fieldsmemory ( $resultpk, $p );
					$query .= $virgula . "chavepesquisa=$" . trim ( $nomecam ) . "";
					$virgula = "&";
				}

			}
		 // aqui tem que mexer para arrumar bug
			($fd1 ? fputs ( $fd1, '   db_redireciona("' . $siglamod . "1_" . $nometab . '005.php?liberaaba=true&' . $query . '");' . "\n" ) : false);
		}
		if ($arr_arqnom [$u] == "excluir") {
			($fd1 ? fputs ( $fd1, ' echo "' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '  <script>' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '    function js_db_tranca(){' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '      parent.location.href=\'' . strtolower ( $siglamod . '1_' . $nometab ) . '003.php\';' . "\n" ) : false);

			($fd1 ? fputs ( $fd1, '    }\n' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '    js_db_tranca();' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '  </script>\n' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, ' ";' . "\n" ) : false);

		}
		($fd1 ? fputs ( $fd1, '  }' . "\n" ) : false);
		($fd1 ? fputs ( $fd1, '}' . "\n" ) : false);

		///rotina usada somente na alteração e na exclusão
		if ($arr_arqnom [$u] == "alterar" || $arr_arqnom [$u] == "excluir") {
			$resultp = $cldb_sysprikey->sql_record ( $cldb_sysprikey->sql_query ( null, $codarq, null, "db_syscampo.nomecam as nomecam", "db_sysprikey.sequen" ) );
			db_fieldsmemory ( $resultp, 0 );

			($fd1 ? fputs ( $fd1, 'if(isset($chavepesquisa)){' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, ' echo "' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '  <script>' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '      function js_db_libera(){' . "\n" ) : false);
			//rotina que direciona as abas
			for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
				$codarqfilho = $arr_codarqfilho [$l];
				$nometabfilho = $arr_nometabfilho [$l];

				$resultpkfilho = $cldb_sysprikey->sql_record ( $cldb_sysprikey->sql_query ( null, $codarqfilho, null, "db_syscampo.nomecam as nomecamfilho", "db_sysprikey.sequen" ) );
				db_fieldsmemory ( $resultpkfilho, 0 );

				($fd1 ? fputs ( $fd1, '         parent.document.formaba.' . $nometabfilho . '.disabled=false;' . "\n" ) : false);
				($fd1 ? fputs ( $fd1, '         (window.CurrentWindow || parent.CurrentWindow).corpo.iframe_' . $nometabfilho . '.location.href=\'' . strtolower ( $siglamod . '1_' . $nometabfilho ) . '001.php?' . ($arr_arqnom [$u] == "excluir" ? "db_opcaoal=33&" : "") . $nomecamfilho . '=".@$' . $nomecam . '."\';' . "\n" ) : false);
			}
			($fd1 ? fputs ( $fd1, '     ";' . "\n" ) : false);

			//rotina que simula um clique na primeira  aba
			($fd1 ? fputs ( $fd1, '         if(isset($liberaaba)){' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '           echo "  parent.mo_camada(\'' . $arr_nometabfilho [0] . '\');";' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '         }' . "\n" ) : false);

			($fd1 ? fputs ( $fd1, ' echo"}\n' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '    js_db_libera();' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '  </script>\n' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, ' ";' . "\n" ) : false);
			($fd1 ? fputs ( $fd1, '}' . "\n" ) : false);

			if ($arr_arqnom [$u] == "alterar" || $arr_arqnom [$u] == "excluir") {
				($fd1 ? fputs ( $fd1, ' if($db_opcao==22||$db_opcao==33){' . "\n" ) : false);
				($fd1 ? fputs ( $fd1, '    echo "<script>document.form1.pesquisar.click();</script>";' . "\n" ) : false);
				($fd1 ? fputs ( $fd1, ' }' . "\n" ) : false);
			}
		}
		////////////////////////////
		//fim


		($fd1 ? fputs ( $fd1, '?>' . "\n" ) : false);
		// fim dos java scripts
	}
	($fd1 ? fclose ( $fd1 ) : false);
}
//final dos programas de manutenção
/********************************************************************************************************************/
//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//rotina que gera a manutenção das tabelas filhas
for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
	$codarqfilho = $arr_codarqfilho [$l];
	$nometabfilho = $arr_nometabfilho [$l];

	// Tabelas
	$qr = "where nomearq = '$nometab'";
	$sql = "select a.codarq,a.nomearq,m.codmod,m.nomemod, a.rotulo
			   from db_sysmodulo m
			   inner join db_sysarqmod am
			   on am.codmod = m.codmod
			   inner join db_sysarquivo a
			   on a.codarq = am.codarq
			   $qr
			   order by codmod";
	$result = db_query ( $sql );
	$numrows = pg_numrows ( $result );

	$arq003 = $root . "/" . substr ( $siglamod, 0, 3 ) . "1_" . trim ( $nometabfilho ) . "001.php";
	if (file_exists ( $arq003 ) && ! is_writable ( $arq003 )) {
		?>
            <table width="100%">
	<tr>
		<td align="center">
		<h6>Sem permissão para gravar "<?=substr ( $siglamod, 0, 3 ) . "1_" . trim ( $nometab )?>002"</h6>
		</td>
	</tr>
</table>
</body>
</html>
<?php
		exit ();
	}
	umask ( 74 );
	$fd2 = fopen ( strtolower ( $arq003 ), "w" );
	($fd2 ? fputs ( $fd2, "<?\n" ) : false);

	$resultpk = $cldb_sysprikey->sql_record ( $cldb_sysprikey->sql_query ( null, $codarqfilho, null, "db_sysarquivo.nomearq,db_syscampo.nomecam,db_sysprikey.sequen", "db_sysprikey.sequen" ) );
	$numrowspk = $cldb_sysprikey->numrows;

	$resultcamp = $cldb_sysarqcamp->sql_record ( $cldb_sysarqcamp->sql_query ( $codarqfilho, null, null, "db_syscampo.*", "db_sysarqcamp.seqarq" ) );
	$numrowscamp = $cldb_sysarqcamp->numrows;

	if ($numrowscamp > 0) {
		($fd2 ? fputs ( $fd2, 'require(modification("libs/db_stdlib.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'require(modification("libs/db_conecta.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'include(modification("libs/db_sessoes.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'include(modification("libs/db_usuariosonline.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'include(modification("classes/db_' . $nometabfilho . '_classe.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'include(modification("classes/db_' . $nometab . '_classe.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'include(modification("dbforms/db_funcoes.php"));' . "\n" ) : false);
		($fd2 ? fputs($fd2, "parse_str(\$HTTP_SERVER_VARS[\"QUERY_STRING\"] ?? '', \$queryString);\n") : false);
		$queryKeys = ['alterar', 'excluir', 'incluir', 'opcao'];
		for ($iQueryKey = 0; $iQueryKey < $numrowspk; $iQueryKey++) {
			$queryKeys[] = trim(pg_result($resultpk, $iQueryKey, 'nomecam'));
		}
		foreach ($queryKeys as $queryKey) {
			$queryIndex = var_export($queryKey, true);
			($fd2 ? fputs($fd2, "if (isset(\$queryString[{$queryIndex}])) {\n") : false);
			($fd2 ? fputs($fd2, "  \${$queryKey} = \$queryString[{$queryIndex}];\n}\n") : false);
		}
		($fd2 ? fputs ( $fd2, 'db_postmemory($HTTP_POST_VARS);' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '$cl' . $nometabfilho . ' = new cl_' . $nometabfilho . ';' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '$cl' . $nometab . ' = new cl_' . $nometab . ';' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '$db_opcao = 22;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '$db_botao = false;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'if(isset($alterar) || isset($excluir) || isset($incluir)){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  $sqlerro = false;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  /*' . "\n" ) : false);
		for($r = 0; $r < $numrowscamp; $r ++) {
			db_fieldsmemory ( $resultcamp, $r );
			($fd2 ? fputs ( $fd2, '$cl' . $nometabfilho . '->' . $nomecam . ' = $' . $nomecam . ';' . "\n" ) : false);
		}
		($fd2 ? fputs ( $fd2, '  */' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '}' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'if(isset($incluir)){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  if($sqlerro==false){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_inicio_transacao();' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    $cl' . $nometabfilho . '->incluir(' ) : false);
		if ($numrowspk > 0) {
			$virgula = "";
			for($p = 0; $p < $numrowspk; $p ++) {
				db_fieldsmemory ( $resultpk, $p );
				($fd2 ? fputs ( $fd2, $virgula . '$' . trim ( $nomecam ) ) : false);
				$virgula = ",";
			}
		}
		($fd2 ? fputs ( $fd2, ');' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    $erro_msg = $cl' . $nometabfilho . '->erro_msg;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    if($cl' . trim ( $nometabfilho ) . '->erro_status==0){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '      $sqlerro=true;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_fim_transacao($sqlerro);' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '}else if(isset($alterar)){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  if($sqlerro==false){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_inicio_transacao();' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    $cl' . trim ( $nometabfilho ) . '->alterar(' ) : false);
		if ($numrowspk > 0) {
			$virgula = "";
			for($p = 0; $p < $numrowspk; $p ++) {
				db_fieldsmemory ( $resultpk, $p );
				($fd2 ? fputs ( $fd2, $virgula . '$' . trim ( $nomecam ) ) : false);
				$virgula = ",";
			}
		}
		($fd2 ? fputs ( $fd2, ');' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    $erro_msg = $cl' . $nometabfilho . '->erro_msg;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    if($cl' . $nometabfilho . '->erro_status==0){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '      $sqlerro=true;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_fim_transacao($sqlerro);' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '}else if(isset($excluir)){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  if($sqlerro==false){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_inicio_transacao();' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    $cl' . $nometabfilho . '->excluir(' ) : false);
		if ($numrowspk > 0) {
			$virgula = "";
			for($p = 0; $p < $numrowspk; $p ++) {
				db_fieldsmemory ( $resultpk, $p );
				($fd2 ? fputs ( $fd2, $virgula . '$' . trim ( $nomecam ) ) : false);
				$virgula = ",";
			}
		}
		($fd2 ? fputs ( $fd2, ');' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    $erro_msg = $cl' . $nometabfilho . '->erro_msg;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    if($cl' . $nometabfilho . '->erro_status==0){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '      $sqlerro=true;' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_fim_transacao($sqlerro);' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '}else if(isset($opcao)){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '   $result = $cl' . $nometabfilho . '->sql_record($cl' . $nometabfilho . '->sql_query(' ) : false);
		if ($numrowspk > 0) {
			$virgula = "";
			for($p = 0; $p < $numrowspk; $p ++) {
				db_fieldsmemory ( $resultpk, $p );
				($fd2 ? fputs ( $fd2, $virgula . '$' . trim ( $nomecam ) ) : false);
				$virgula = ",";
			}
		}
		($fd2 ? fputs ( $fd2, '));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '   if($result!=false && $cl' . $nometabfilho . '->numrows>0){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '     db_fieldsmemory($result,0);' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '   }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '}' . "\n" ) : false);

		($fd2 ? fputs ( $fd2, '?>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<html>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<head>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<title>DBSeller Inform&aacute;tica Ltda - P&aacute;gina Inicial</title>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<meta http-equiv="Expires" CONTENT="0">' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<script language="JavaScript" type="text/javascript" src="scripts/scripts.js"></script>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<link href="estilos.css" rel="stylesheet" type="text/css">' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '</head>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<body bgcolor=#CCCCCC leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" onLoad="a=1" >' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<table width="790" border="0" cellspacing="0" cellpadding="0">' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  <tr> ' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    <td height="430" align="left" valign="top" bgcolor="#CCCCCC"> ' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    <center>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '	<?' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '	include(modification("forms/db_frm' . $nometabfilho . '.php"));' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '	?>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    </center>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '	</td>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '  </tr>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '</table>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '</body>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '</html>' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '<?' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, 'if(isset($alterar) || isset($excluir) || isset($incluir)){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    db_msgbox($erro_msg);' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    if($cl' . $nometabfilho . '->erro_campo!=""){' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '        echo "<script> document.form1.".$cl' . $nometabfilho . '->erro_campo.".style.backgroundColor=\'#99A9AE\';</script>";' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '        echo "<script> document.form1.".$cl' . $nometabfilho . '->erro_campo.".focus();</script>";' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '    }' . "\n" ) : false);
		($fd2 ? fputs ( $fd2, '}' . "\n" ) : false);

		($fd2 ? fputs ( $fd2, '?>' . "\n" ) : false);
	}
	($fd2 ? fclose ( $fd2 ) : false);
}
//final
/**********************************************************************************************************************/

////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//rotina que ira gera  o formulario da tabela filha
for($l = 0; $l < count ( $arr_nometabfilho ); $l ++) {
	$codarqfilho = $arr_codarqfilho [$l];
	$codarq = $codarqfilho;
	$nometabfilho = $arr_nometabfilho [$l];
	// Tabelas
	$root = substr ( $HTTP_SERVER_VARS ['SCRIPT_FILENAME'], 0, strrpos ( $HTTP_SERVER_VARS ['SCRIPT_FILENAME'], "/" ) );
	$arquivo = $root . "/forms/" . "db_frm" . trim ( $arr_nometabfilho [$l] ) . ".php";
	if (! is_writable ( $root . "/forms" )) {
		?>
<table width="100%">
	<tr>
		<td align="center">
		<h6>Sem permissão para gravar em "forms/" ou não existe.</h6>
		</td>
	</tr>
</table>
</body>
</html>
<?php
		exit ();
	}

	if (file_exists ( $arquivo ) && ! is_writable ( $arquivo )) {
		?>
<table width="100%">
	<tr>
		<td align="center">
		<h6>Sem permissão para gravar "forms/db_frm<?=$nometab?>"</h6>
		</td>
	</tr>
</table>
</body>
</html>
<?php
		exit ();
	}

	umask ( 74 );
	$fd = fopen ( strtolower ( $arquivo ), "w" );
	($fd ? fputs ( $fd, "<?\n" ) : false);
	for($i = 0; $i < $numrows; $i ++) {
		$varpk = "";
		$pk = db_query ( "select a.nomearq,c.nomecam,p.sequen
			   from db_sysprikey p
				inner join db_sysarquivo a on a.codarq = p.codarq
				inner join db_syscampo c   on c.codcam = p.codcam
			   where a.codarq = " . $codarq );
		if (pg_numrows ( $pk ) > 0) {
			$Npk = pg_numrows ( $pk );
			$virgula = "";
			$virconc = "";
			for($p = 0; $p < $Npk; $p ++) {
				$varpk .= "##" . trim ( pg_result ( $pk, $p, "nomecam" ) );
			}
		}
		$campo = db_query ( "select c.*
			      from db_syscampo c
				   inner join db_sysarqcamp a   on a.codcam = c.codcam
			      where codarq = " . $codarq . " order by a.seqarq" );
		$Ncampos = pg_numrows ( $campo );
		if ($Ncampos > 0) {
			($fd ? fputs ( $fd, "//MODULO: " . trim ( pg_result ( $result, $i, "nomemod" ) ) . "\n" ) : false);
			($fd ? fputs ( $fd, "include(modification(\"dbforms/db_classesgenericas.php\"));\n" ) : false);
			($fd ? fputs ( $fd, '$cliframe_alterar_excluir = new cl_iframe_alterar_excluir;' . "\n" ) : false);
			($fd ? fputs ( $fd, '$cl' . $nometabfilho . '->rotulo->label();' . "\n" ) : false);

			// testar se existe chaves estrangeiras deste arquivo
			$forkey = db_query ( "select distinct f.codcam,b.nomecam as nomecerto,f.referen, q.nomearq, c.camiden,x.nomecam as nomepri, a.nomecam, a.tamanho,f.tipoobjrel
			      from db_sysforkey f
							   inner join db_sysprikey c on c.codarq = f.referen
							   inner join db_syscampo a on a.codcam = c.camiden
							   inner join db_syscampo x on x.codcam = c.codcam
							   inner join db_syscampo b on b.codcam = f.codcam
							   inner join db_sysarquivo q on q.codarq = f.referen
			      where f.codarq = " . $codarq );
			$Nforkey = pg_numrows ( $forkey );
			$campofk = "";
			$campofktipo = "";
			if ($Nforkey > 0) {
				($fd ? fputs ( $fd, '$clrotulo = new rotulocampo;' . "\n" ) : false);
				for($fk = 0; $fk < $Nforkey; $fk ++) {
					$campofk .= "#" . trim ( pg_result ( $forkey, $fk, 'codcam' ) );
					if (trim ( pg_result ( $forkey, $fk, 'tipoobjrel' ) == "1" )) {
						$campofktipo .= "#" . trim ( pg_result ( $forkey, $fk, 'codcam' ) );
					}
					($fd ? fputs ( $fd, '$clrotulo->label("' . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . '");' . "\n" ) : false);
				}
			}

			($fd ? fputs ( $fd, 'if(isset($db_opcaoal)){' . "\n" ) : false);
			($fd ? fputs ( $fd, '   $db_opcao=33;' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_botao=false;' . "\n" ) : false);
			($fd ? fputs ( $fd, '}else if(isset($opcao) && $opcao=="alterar"){' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_botao=true;' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_opcao = 2;' . "\n" ) : false);
			($fd ? fputs ( $fd, '}else if(isset($opcao) && $opcao=="excluir"){' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_opcao = 3;' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_botao=true;' . "\n" ) : false);
			($fd ? fputs ( $fd, '}else{  ' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_opcao = 1;' . "\n" ) : false);
			($fd ? fputs ( $fd, '    $db_botao=true;' . "\n" ) : false);
			($fd ? fputs ( $fd, '    if(isset($novo) || isset($alterar) ||   isset($excluir) || (isset($incluir) && $sqlerro==false ) ){' . "\n" ) : false);
			for($j = 0; $j < $Ncampos; $j ++) {
				if (trim ( pg_result ( $pk, 0, 'nomecam' ) ) != trim ( pg_result ( $campo, $j, "nomecam" ) )) {
					($fd ? fputs ( $fd, '     $' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ' = "";' . "\n" ) : false);
				}
			}
			($fd ? fputs ( $fd, '   }' . "\n" ) : false);
			($fd ? fputs ( $fd, '} ' . "\n" ) : false);

			($fd ? fputs ( $fd, '?>' . "\n" ) : false);
			($fd ? fputs ( $fd, '<form name="form1" method="post" action="">' . "\n" ) : false);
			($fd ? fputs ( $fd, '<center>' . "\n" ) : false);
			($fd ? fputs ( $fd, '<table border="0">' . "\n" ) : false);
			$gera_oid = false;
			for($j = 0; $j < $Ncampos; $j ++) {
				($fd ? fputs ( $fd, '  <tr>' . "\n" ) : false);
				//coluna label
				($fd ? fputs ( $fd, '    <td nowrap title="<?=@$T' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '?>">' . "\n" ) : false);
				if ($varpk == "" && $gera_oid == false) {
					$gera_oid = true;
					($fd ? fputs ( $fd, '    <input name="oid" type="hidden" value="<?=@$oid?>">' . "\n" ) : false);
				}
				$funcaojava = '""';
				if (strpos ( $campofk, trim ( pg_result ( $campo, $j, "codcam" ) ) ) > 0) {

					if (strpos ( $campofktipo, trim ( pg_result ( $campo, $j, "codcam" ) ) ) == 0) {
						($fd ? fputs ( $fd, '       <?' . "\n" ) : false);
						$funcaojava = '"js_pesquisa' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '(true);"';
						($fd ? fputs ( $fd, '       db_ancora(@$L' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ',' . $funcaojava . ',$db_opcao);' . "\n" ) : false);
						($fd ? fputs ( $fd, '       ?>' . "\n" ) : false);
						$funcaojava = '" onchange=\'js_pesquisa' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '(false);\'"';
					} else {
						($fd ? fputs ( $fd, '       <?=@$L' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '?>' . "\n" ) : false);
					}
				} else {
					($fd ? fputs ( $fd, '       <?=@$L' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '?>' . "\n" ) : false);
				}
				($fd ? fputs ( $fd, '    </td>' . "\n" ) : false);
				($fd ? fputs ( $fd, '    <td> ' . "\n" ) : false);
				//$x = pg_result($campo,$j,"tipo");
				$xc = pg_result ( $campo, $j, "conteudo" );

				// coloca select
				if (strpos ( $campofktipo, trim ( pg_result ( $campo, $j, "codcam" ) ) ) > 0) {
					for($fk = 0; $fk < $Nforkey; $fk ++) {
						if (pg_result ( $campo, $j, "codcam" ) == pg_result ( $forkey, $fk, 'codcam' ) && pg_result ( $forkey, $fk, 'tipoobjrel' ) == 1) {
							($fd ? fputs ( $fd, '       <?' . "\n" ) : false);
							($fd ? fputs ( $fd, '       include(modification("classes/db_' . trim ( pg_result ( $forkey, $fk, "nomearq" )) . '_classe.php");' . '\n' ) : false);
							($fd ? fputs ( $fd, '       $cl' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ' = new cl_' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ';' . "\n" ) : false);
							($fd ? fputs ( $fd, '       $result = $cl' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . '->sql_record($cl' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . '->sql_query(' ) : false);
							$virgulapk = "";
							for($pkk = 0; $pkk < pg_numrows ( $pk ); $pkk ++) {
								($fd ? fputs ( $fd, $virgulapk . '""' ) : false);
								$virgulapk = ",";
							}
							if ($virgulapk == "") {
								($fd ? fputs ( $fd, '""' ) : false);
							}
							($fd ? fputs ( $fd, ',"",""));' . "\n" ) : false);
							($fd ? fputs ( $fd, '       db_selectrecord("' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '",$result,true,$db_opcao);' . "\n" ) : false);
							($fd ? fputs ( $fd, '       ?>' . "\n" ) : false);

						}
					}

				} else {

					$verificadep = "select defcampo,defdescr
			      from db_syscampodef
			      where codcam = " . pg_result ( $campo, $j, "codcam" );
					$verres = db_query ( $verificadep );
					if ($verres == false || pg_numrows ( $verres ) == 0) {

						if (substr ( $xc, 0, 4 ) != "date") {
							if ((substr ( $xc, 0, 3 ) == "cha") || (substr ( $xc, 0, 3 ) == "var") || (substr ( $xc, 0, 3 ) == "flo")) {
								if (strpos ( "--" . $varpk, trim ( pg_result ( $campo, $j, "nomecam" ) ) ) != 0) {
									//chave primaria
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',3," . $funcaojava . ")" . "\n" ) : false);
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								} else {
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								}
							} else if (substr ( $xc, 0, 3 ) == "boo") {
								($fd ? fputs ( $fd, "<?" . "\n" ) : false);
								($fd ? fputs ( $fd, '$x = array("f"=>"NAO","t"=>"SIM");' . "\n" ) : false);
								($fd ? fputs ( $fd, "db_select('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'," . '$x' . ",true,$" . "db_opcao," . $funcaojava . ");" . "\n" ) : false);
								($fd ? fputs ( $fd, "?>" . "\n" ) : false);
							} else if (substr ( $xc, 0, 3 ) == "tex") {
								($fd ? fputs ( $fd, "<?" . "\n" ) : false);
								($fd ? fputs ( $fd, "db_textarea('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',0,0,$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
								($fd ? fputs ( $fd, "?>" . "\n" ) : false);
							} else {
								$result09 = $cldb_sysarqcamp->sql_record ( $cldb_sysarqcamp->sql_query_file ( null, pg_result ( $campo, $j, "codcam" ), null, "codsequencia" ) );
								$opcao = "$" . "db_opcao";
								if ($cldb_sysarqcamp->numrows > 0) {
									db_fieldsmemory ( $result09, 0 );
									if ($codsequencia != 0) {
										$opcao = '3';
									}
								}
								if (strpos ( "--" . $varpk, trim ( pg_result ( $campo, $j, "nomecam" ) ) ) != 0) {
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									if (strpos ( pg_result ( $campo, $j, "nomecam" ), "anousu" ) > 0) {
										($fd ? fputs ( $fd, "$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . " = db_getsession('DB_anousu');" . "\n" ) : false);
									}
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text'," . $opcao . "," . $funcaojava . ")" . "\n" ) : false);
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								} else {
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									if (strpos ( pg_result ( $campo, $j, "nomecam" ), "anousu" ) > 0) {
										($fd ? fputs ( $fd, "$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . " = db_getsession('DB_anousu');" . "\n" ) : false);
										($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',3," . $funcaojava . ")" . "\n" ) : false);
									} else {
										($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text'," . $opcao . "," . $funcaojava . ")" . "\n" ) : false);
									}
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								}
							}
						} else {
							($fd ? fputs ( $fd, "<?" . "\n" ) : false);
							($fd ? fputs ( $fd, "db_inputdata('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "',@$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "_dia,@$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "_mes,@$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "_ano,true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
							($fd ? fputs ( $fd, "?>" . "\n" ) : false);
						}
						if ($funcaojava != '""') {
							// strpos($campofk,pg_result($campo,$j,"codcam")) > 0 ){
							($fd ? fputs ( $fd, '       <?' . "\n" ) : false);
							for($fk = 0; $fk < $Nforkey; $fk ++) {
								if (pg_result ( $forkey, $fk, 'codcam' ) == pg_result ( $campo, $j, "codcam" )) {
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $forkey, $fk, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $forkey, $fk, "tamanho" ) ) . ',$I' . trim ( pg_result ( $forkey, $fk, "nomecam" ) ) . ",true,'text',3,'')" . "\n" ) : false);
								}
							}
							($fd ? fputs ( $fd, '       ?>' . "\n" ) : false);
						}

					} else {

						($fd ? fputs ( $fd, "<?" . "\n" ) : false);
						($fd ? fputs ( $fd, '$x = array(' ) : false);
						$virgula = "";
						for($ver = 0; $ver < pg_numrows ( $verres ); $ver ++) {

							($fd ? fputs ( $fd, $virgula . "'" . pg_result ( $verres, $ver, 'defcampo' ) . "'=>'" . pg_result ( $verres, $ver, 'defdescr' ) . "'" ) : false);
							$virgula = ",";
						}
						($fd ? fputs ( $fd, ");" . "\n" ) : false);
						($fd ? fputs ( $fd, "db_select('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'," . '$x' . ",true,$" . "db_opcao," . $funcaojava . ");" . "\n" ) : false);
						($fd ? fputs ( $fd, "?>" . "\n" ) : false);

					}

				}

				($fd ? fputs ( $fd, '    </td>' . "\n" ) : false);
				($fd ? fputs ( $fd, '  </tr>' . "\n" ) : false);
			}

			($fd ? fputs ( $fd, '  </tr>' . "\n" ) : false);
			($fd ? fputs ( $fd, '    <td colspan="2" align="center">' . "\n" ) : false);
			($fd ? fputs ( $fd, ' <input name="<?=($db_opcao==1?"incluir":($db_opcao==2||$db_opcao==22?"alterar":"excluir"))?>" type="submit" id="db_opcao" value="<?=($db_opcao==1?"Incluir":($db_opcao==2||$db_opcao==22?"Alterar":"Excluir"))?>" <?=($db_botao==false?"disabled":"")?>  >' . "\n" ) : false);
			($fd ? fputs ( $fd, ' <input name="novo" type="button" id="cancelar" value="Novo" onclick="js_cancelar();" <?=($db_opcao==1||isset($db_opcaoal)?"style=\'visibility:hidden;\'":"")?> >' . "\n" ) : false);
			($fd ? fputs ( $fd, '    </td>' . "\n" ) : false);
			($fd ? fputs ( $fd, '  </tr>' . "\n" ) : false);
			($fd ? fputs ( $fd, '  </table>' . "\n" ) : false);

			($fd ? fputs ( $fd, ' <table>' . "\n" ) : false);
			($fd ? fputs ( $fd, '  <tr>' . "\n" ) : false);
			($fd ? fputs ( $fd, '    <td valign="top"  align="center">  ' . "\n" ) : false);
			($fd ? fputs ( $fd, '    <?' . "\n" ) : false);
			($fd ? fputs ( $fd, '	 $chavepri= array(' ) : false);
			$vir = '';
			for($p = 0; $p < $Npk; $p ++) {
				($fd ? fputs ( $fd, $vir . '"' . trim ( pg_result ( $pk, $p, 'nomecam' ) ) . '"=>@$' . trim ( pg_result ( $pk, $p, 'nomecam' ) ) ) : false);
				$vir = ',';
			}
			($fd ? fputs ( $fd, ');' . "\n" ) : false);

			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->chavepri=$chavepri;' . "\n" ) : false);
			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->sql     = $cl' . $nometabfilho . '->sql_query_file($' . trim ( pg_result ( $pk, 0, 'nomecam' ) ) . ');' . "\n" ) : false);

			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->campos  ="' ) : false);
			$vir = '';
			for($r = 0; $r < pg_numrows ( $campo ); $r ++) {
				($fd ? fputs ( $fd, $vir . trim ( pg_result ( $campo, $r, "nomecam" ) ) ) : false);
				$vir = ',';
			}
			($fd ? fputs ( $fd, '";' . "\n" ) : false);
			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->legenda="ITENS LANÇADOS";' . "\n" ) : false);
			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->iframe_height ="160";' . "\n" ) : false);
			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->iframe_width ="700";' . "\n" ) : false);
			($fd ? fputs ( $fd, '	 $cliframe_alterar_excluir->iframe_alterar_excluir($db_opcao);' . "\n" ) : false);
			($fd ? fputs ( $fd, '    ?>' . "\n" ) : false);
			($fd ? fputs ( $fd, '    </td>' . "\n" ) : false);
			($fd ? fputs ( $fd, '   </tr>' . "\n" ) : false);
			($fd ? fputs ( $fd, ' </table>' . "\n" ) : false);

			($fd ? fputs ( $fd, '  </center>' . "\n" ) : false);
			($fd ? fputs ( $fd, '</form>' . "\n" ) : false);
			//
			// escreve os java scripts para controle dos iframe
			($fd ? fputs ( $fd, '<script>' . "\n" ) : false);

			($fd ? fputs ( $fd, 'function js_cancelar(){' . "\n" ) : false);
			($fd ? fputs ( $fd, '  var opcao = document.createElement("input");' . "\n" ) : false);
			($fd ? fputs ( $fd, '  opcao.setAttribute("type","hidden");' . "\n" ) : false);
			($fd ? fputs ( $fd, '  opcao.setAttribute("name","novo");' . "\n" ) : false);
			($fd ? fputs ( $fd, '  opcao.setAttribute("value","true");' . "\n" ) : false);
			($fd ? fputs ( $fd, '  document.form1.appendChild(opcao);' . "\n" ) : false);
			($fd ? fputs ( $fd, '  document.form1.submit();' . "\n" ) : false);
			($fd ? fputs ( $fd, '}' . "\n" ) : false);

			for($fk = 0; $fk < $Nforkey; $fk ++) {
				($fd ? fputs ( $fd, 'function js_pesquisa' . trim ( pg_result ( $forkey, $fk, "nomecerto" ) ) . '(mostra){' . "\n" ) : false);
				($fd ? fputs ( $fd, '  if(mostra==true){' . "\n" ) : false);
				($fd ? fputs ( $fd, "    js_OpenJanelaIframe('CurrentWindow.corpo.iframe_" . $nometabfilho . "','db_iframe_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "','func_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ".php?funcao_js=parent.js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "1|" . trim ( pg_result ( $forkey, $fk, 'nomepri' ) ) . "|" . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . "','Pesquisa',true,'0','1','775','390');" . "\n" ) : false);
				($fd ? fputs ( $fd, "  }else{" . "\n" ) : false);
				($fd ? fputs ( $fd, "     if(document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value != ''){ " . "\n" ) : false);
				($fd ? fputs ( $fd, "        js_OpenJanelaIframe('CurrentWindow.corpo.iframe_" . $nometabfilho . "','db_iframe_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "','func_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ".php?pesquisa_chave='+document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value+'&funcao_js=parent.js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "','Pesquisa',false);" . "\n" ) : false);
				($fd ? fputs ( $fd, "     }else{" . "\n" ) : false);
				($fd ? fputs ( $fd, "       document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . ".value = ''; " . "\n" ) : false);
				($fd ? fputs ( $fd, "     }" . "\n" ) : false);
				($fd ? fputs ( $fd, "  }" . "\n" ) : false);
				($fd ? fputs ( $fd, "}" . "\n" ) : false);
				($fd ? fputs ( $fd, "function js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "(chave,erro){" . "\n" ) : false);
				($fd ? fputs ( $fd, "  document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . ".value = chave; " . "\n" ) : false);

				($fd ? fputs ( $fd, "  if(erro==true){ " . "\n" ) : false);
				($fd ? fputs ( $fd, "    document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".focus(); " . "\n" ) : false);
				($fd ? fputs ( $fd, "    document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value = ''; " . "\n" ) : false);
				($fd ? fputs ( $fd, "  }" . "\n" ) : false);

				($fd ? fputs ( $fd, "}" . "\n" ) : false);

				($fd ? fputs ( $fd, "function js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "1(chave1,chave2){" . "\n" ) : false);
				($fd ? fputs ( $fd, "  document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value = chave1;" . "\n" ) : false);
				($fd ? fputs ( $fd, "  document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . ".value = chave2;" . "\n" ) : false);
				($fd ? fputs ( $fd, "  db_iframe_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ".hide();" . "\n" ) : false);
				($fd ? fputs ( $fd, "}" . "\n" ) : false);
			}
			($fd ? fputs ( $fd, "</script>" . "\n" ) : false);
			// fim dos java scripts
		}
	}

	($fd ? fclose ( $fd ) : false);
}
//final
/**********************************************************************************************************************/
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////


//rotina que ira gera a o formulario da tabela pai
$codarq = $codarqpai;
//  $nometab = $nometabfilho;


$sql = "select nomearq as nometab
          from db_sysarquivo
               where codarq = $codarq";
$resulta = db_query ( $sql );
db_fieldsmemory ( $resulta, 0 );

// Tabelas
$qr = "where nomearq = '$nometab'";
$sql = "select a.codarq,a.nomearq,m.codmod,m.nomemod, a.rotulo
                     from db_sysmodulo m
                     inner join db_sysarqmod am
                     on am.codmod = m.codmod
                     inner join db_sysarquivo a
                     on a.codarq = am.codarq
                     $qr
                     order by codmod";
$result = db_query ( $sql );
$numrows = pg_numrows ( $result );
$RecordsetTabMod = $result;
if ($numrows == 0) {
	echo "Não foi encontrada nenhum módulo com o nome de $nometab";
} else {
	$root = substr ( $HTTP_SERVER_VARS ['SCRIPT_FILENAME'], 0, strrpos ( $HTTP_SERVER_VARS ['SCRIPT_FILENAME'], "/" ) );
	$arquivo = $root . "/forms/" . "db_frm" . trim ( $nometab ) . ".php";
	//$arquivo = "/tmp/forms/"."db_frm".trim($nometab).".php";
	if (! is_writable ( $root . "/forms" )) {
		?>
<table width="100%">
	<tr>
		<td align="center">
		<h6>Sem permissão para gravar em "forms/" ou não existe.</h6>
		</td>
	</tr>
</table>
</body>
</html>
<?php
		exit ();
	}

	if (file_exists ( $arquivo ) && ! is_writable ( $arquivo )) {
		?>
<table width="100%">
	<tr>
		<td align="center">
		<h6>Sem permissão para gravar "forms/db_frm<?=$nometab?>"</h6>
		</td>
	</tr>
</table>
</body>
</html>
<?php
		exit ();
	}

	umask ( 74 );
	$fd = fopen ( strtolower ( $arquivo ), "w" );
	($fd ? fputs ( $fd, "<?\n" ) : false);
	for($i = 0; $i < $numrows; $i ++) {
		$varpk = "";
		$pk = db_query ( "select a.nomearq,c.nomecam,p.sequen
                       from db_sysprikey p
                            inner join db_sysarquivo a on a.codarq = p.codarq
                            inner join db_syscampo c   on c.codcam = p.codcam
                       where a.codarq = " . pg_result ( $result, $i, "codarq" ) );
		if (pg_numrows ( $pk ) > 0) {
			$Npk = pg_numrows ( $pk );
			$virgula = "";
			$virconc = "";
			for($p = 0; $p < $Npk; $p ++) {
				$varpk .= "##" . trim ( pg_result ( $pk, $p, "nomecam" ) );
			}
		}
		$campo = db_query ( "select c.*
                          from db_syscampo c
                               inner join db_sysarqcamp a   on a.codcam = c.codcam
                          where codarq = " . pg_result ( $result, $i, "codarq" ) . " order by a.seqarq" );
		$Ncampos = pg_numrows ( $campo );
		if ($Ncampos > 0) {
			($fd ? fputs ( $fd, "//MODULO: " . trim ( pg_result ( $result, $i, "nomemod" ) ) . "\n" ) : false);
			($fd ? fputs ( $fd, '$cl' . trim ( pg_result ( $result, $i, "nomearq" ) ) . '->rotulo->label();' . "\n" ) : false);

			// testar se existe chaves estrangeiras deste arquivo
			$forkey = db_query ( "select distinct f.codcam,b.nomecam as nomecerto,f.referen, q.nomearq, c.camiden,x.nomecam as nomepri, a.nomecam, a.tamanho,f.tipoobjrel
                          from db_sysforkey f
						       inner join db_sysprikey c on c.codarq = f.referen
						       inner join db_syscampo a on a.codcam = c.camiden
						       inner join db_syscampo x on x.codcam = c.codcam
						       inner join db_syscampo b on b.codcam = f.codcam
						       inner join db_sysarquivo q on q.codarq = f.referen
                          where f.codarq = " . pg_result ( $result, $i, "codarq" ) );
			$Nforkey = pg_numrows ( $forkey );
			$campofk = "";
			$campofktipo = "";
			if ($Nforkey > 0) {
				($fd ? fputs ( $fd, '$clrotulo = new rotulocampo;' . "\n" ) : false);
				for($fk = 0; $fk < $Nforkey; $fk ++) {
					$campofk .= "#" . trim ( pg_result ( $forkey, $fk, 'codcam' ) );
					if (trim ( pg_result ( $forkey, $fk, 'tipoobjrel' ) == "1" )) {
						$campofktipo .= "#" . trim ( pg_result ( $forkey, $fk, 'codcam' ) );
					}
					($fd ? fputs ( $fd, '$clrotulo->label("' . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . '");' . "\n" ) : false);
				}
			}
			($fd ? fputs ( $fd, '      if($db_opcao==1){' . "\n" ) : false);
			($fd ? fputs ( $fd, ' 	   $db_action="' . strtolower ( $siglamod . '1_' . $nometab ) . '004.php";' . "\n" ) : false);
			($fd ? fputs ( $fd, '      }else if($db_opcao==2||$db_opcao==22){' . "\n" ) : false);
			($fd ? fputs ( $fd, ' 	   $db_action="' . strtolower ( $siglamod . '1_' . $nometab ) . '005.php";' . "\n" ) : false);
			($fd ? fputs ( $fd, '      }else if($db_opcao==3||$db_opcao==33){' . "\n" ) : false);
			($fd ? fputs ( $fd, ' 	   $db_action="' . strtolower ( $siglamod . '1_' . $nometab ) . '006.php";' . "\n" ) : false);
			($fd ? fputs ( $fd, '      }  ' . "\n" ) : false);
			($fd ? fputs ( $fd, '?>' . "\n" ) : false);
			($fd ? fputs ( $fd, '<form name="form1" method="post" action="<?=$db_action?>">' . "\n" ) : false);
			($fd ? fputs ( $fd, '<center>' . "\n" ) : false);
			($fd ? fputs ( $fd, '<table border="0">' . "\n" ) : false);
			$gera_oid = false;
			for($j = 0; $j < $Ncampos; $j ++) {
				($fd ? fputs ( $fd, '  <tr>' . "\n" ) : false);
				//coluna label
				($fd ? fputs ( $fd, '    <td nowrap title="<?=@$T' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '?>">' . "\n" ) : false);
				if ($varpk == "" && $gera_oid == false) {
					$gera_oid = true;
					($fd ? fputs ( $fd, '    <input name="oid" type="hidden" value="<?=@$oid?>">' . "\n" ) : false);
				}
				$funcaojava = '""';
				if (strpos ( $campofk, trim ( pg_result ( $campo, $j, "codcam" ) ) ) > 0) {

					if (strpos ( $campofktipo, trim ( pg_result ( $campo, $j, "codcam" ) ) ) == 0) {
						($fd ? fputs ( $fd, '       <?' . "\n" ) : false);
						$funcaojava = '"js_pesquisa' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '(true);"';
						($fd ? fputs ( $fd, '       db_ancora(@$L' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ',' . $funcaojava . ',$db_opcao);' . "\n" ) : false);
						($fd ? fputs ( $fd, '       ?>' . "\n" ) : false);
						$funcaojava = '" onchange=\'js_pesquisa' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '(false);\'"';
					} else {
						($fd ? fputs ( $fd, '       <?=@$L' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '?>' . "\n" ) : false);
					}
				} else {
					($fd ? fputs ( $fd, '       <?=@$L' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '?>' . "\n" ) : false);
				}
				($fd ? fputs ( $fd, '    </td>' . "\n" ) : false);
				($fd ? fputs ( $fd, '    <td> ' . "\n" ) : false);
				//$x = pg_result($campo,$j,"tipo");
				$xc = pg_result ( $campo, $j, "conteudo" );

				// coloca select
				if (strpos ( $campofktipo, trim ( pg_result ( $campo, $j, "codcam" ) ) ) > 0) {
					for($fk = 0; $fk < $Nforkey; $fk ++) {
						if (pg_result ( $campo, $j, "codcam" ) == pg_result ( $forkey, $fk, 'codcam' ) && pg_result ( $forkey, $fk, 'tipoobjrel' ) == 1) {
							($fd ? fputs ( $fd, '       <?' . "\n" ) : false);
							($fd ? fputs ( $fd, '       include(modification("classes/db_' . trim ( pg_result ( $forkey, $fk, 'nomearq' )) . '_classe.php");' . "\n" ) : false);
							($fd ? fputs ( $fd, '       $cl' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ' = new cl_' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ';' . "\n" ) : false);
							($fd ? fputs ( $fd, '       $result = $cl' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . '->sql_record($cl' . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . '->sql_query(' ) : false);
							$virgulapk = "";
							for($pkk = 0; $pkk < pg_numrows ( $pk ); $pkk ++) {
								($fd ? fputs ( $fd, $virgulapk . '""' ) : false);
								$virgulapk = ",";
							}
							if ($virgulapk == "") {
								($fd ? fputs ( $fd, '""' ) : false);
							}
							($fd ? fputs ( $fd, ',"",""));' . "\n" ) : false);
							($fd ? fputs ( $fd, '       db_selectrecord("' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . '",$result,true,$db_opcao);' . "\n" ) : false);
							($fd ? fputs ( $fd, '       ?>' . "\n" ) : false);

						}
					}

				} else {

					$verificadep = "select defcampo,defdescr
	                  from db_syscampodef
			  where codcam = " . pg_result ( $campo, $j, "codcam" );
					$verres = db_query ( $verificadep );
					if ($verres == false || pg_numrows ( $verres ) == 0) {

						if (substr ( $xc, 0, 4 ) != "date") {
							if ((substr ( $xc, 0, 3 ) == "cha") || (substr ( $xc, 0, 3 ) == "var") || (substr ( $xc, 0, 3 ) == "flo")) {
								if (strpos ( "--" . $varpk, trim ( pg_result ( $campo, $j, "nomecam" ) ) ) != 0) {
									//chave primaria
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',3," . $funcaojava . ")" . "\n" ) : false);
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								} else {
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								}
							} else if (substr ( $xc, 0, 3 ) == "boo") {
								($fd ? fputs ( $fd, "<?" . "\n" ) : false);
								($fd ? fputs ( $fd, '$x = array("f"=>"NAO","t"=>"SIM");' . "\n" ) : false);
								($fd ? fputs ( $fd, "db_select('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'," . '$x' . ",true,$" . "db_opcao," . $funcaojava . ");" . "\n" ) : false);
								($fd ? fputs ( $fd, "?>" . "\n" ) : false);
							} else if (substr ( $xc, 0, 3 ) == "tex") {
								($fd ? fputs ( $fd, "<?" . "\n" ) : false);
								($fd ? fputs ( $fd, "db_textarea('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',0,0,$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
								($fd ? fputs ( $fd, "?>" . "\n" ) : false);
							} else {
								if (strpos ( "--" . $varpk, trim ( pg_result ( $campo, $j, "nomecam" ) ) ) != 0) {
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									if (strpos ( pg_result ( $campo, $j, "nomecam" ), "anousu" ) > 0) {
										($fd ? fputs ( $fd, "$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . " = db_getsession('DB_anousu');" . "\n" ) : false);
									}
									$result09 = $cldb_sysarqcamp->sql_record ( $cldb_sysarqcamp->sql_query_file ( null, pg_result ( $campo, $j, "codcam" ), null, "codsequencia" ) );
									$opcao = "$" . "db_opcao";
									if ($cldb_sysarqcamp->numrows > 0) {
										db_fieldsmemory ( $result09, 0 );
										if ($codsequencia != 0) {
											$opcao = '3';
										}
									}
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text'," . $opcao . "," . $funcaojava . ")" . "\n" ) : false);
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								} else {
									($fd ? fputs ( $fd, "<?" . "\n" ) : false);
									if (strpos ( pg_result ( $campo, $j, "nomecam" ), "anousu" ) > 0) {
										($fd ? fputs ( $fd, "$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . " = db_getsession('DB_anousu');" . "\n" ) : false);
										($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',3," . $funcaojava . ")" . "\n" ) : false);
									} else {
										($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $campo, $j, "tamanho" ) ) . ',$I' . trim ( pg_result ( $campo, $j, "nomecam" ) ) . ",true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
									}
									($fd ? fputs ( $fd, "?>" . "\n" ) : false);
								}
							}
						} else {
							($fd ? fputs ( $fd, "<?" . "\n" ) : false);
							($fd ? fputs ( $fd, "db_inputdata('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "',@$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "_dia,@$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "_mes,@$" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "_ano,true,'text',$" . "db_opcao," . $funcaojava . ")" . "\n" ) : false);
							($fd ? fputs ( $fd, "?>" . "\n" ) : false);
						}
						if ($funcaojava != '""') {
							// strpos($campofk,pg_result($campo,$j,"codcam")) > 0 ){
							($fd ? fputs ( $fd, '       <?' . "\n" ) : false);
							for($fk = 0; $fk < $Nforkey; $fk ++) {
								if (pg_result ( $forkey, $fk, 'codcam' ) == pg_result ( $campo, $j, "codcam" )) {
									($fd ? fputs ( $fd, "db_input('" . trim ( pg_result ( $forkey, $fk, "nomecam" ) ) . "'" . ',' . trim ( pg_result ( $forkey, $fk, "tamanho" ) ) . ',$I' . trim ( pg_result ( $forkey, $fk, "nomecam" ) ) . ",true,'text',3,'')" . "\n" ) : false);
								}
							}
							($fd ? fputs ( $fd, '       ?>' . "\n" ) : false);
						}

					} else {

						($fd ? fputs ( $fd, "<?" . "\n" ) : false);
						($fd ? fputs ( $fd, '$x = array(' ) : false);
						$virgula = "";
						for($ver = 0; $ver < pg_numrows ( $verres ); $ver ++) {

							($fd ? fputs ( $fd, $virgula . "'" . pg_result ( $verres, $ver, 'defcampo' ) . "'=>'" . pg_result ( $verres, $ver, 'defdescr' ) . "'" ) : false);
							$virgula = ",";
						}
						($fd ? fputs ( $fd, ");" . "\n" ) : false);
						($fd ? fputs ( $fd, "db_select('" . trim ( pg_result ( $campo, $j, "nomecam" ) ) . "'," . '$x' . ",true,$" . "db_opcao," . $funcaojava . ");" . "\n" ) : false);
						($fd ? fputs ( $fd, "?>" . "\n" ) : false);

					}

				}

				($fd ? fputs ( $fd, '    </td>' . "\n" ) : false);
				($fd ? fputs ( $fd, '  </tr>' . "\n" ) : false);
			}
			($fd ? fputs ( $fd, '  </table>' . "\n" ) : false);
			($fd ? fputs ( $fd, '  </center>' . "\n" ) : false);
			($fd ? fputs ( $fd, '<input name="<?=($db_opcao==1?"incluir":($db_opcao==2||$db_opcao==22?"alterar":"excluir"))?>" type="submit" id="db_opcao" value="<?=($db_opcao==1?"Incluir":($db_opcao==2||$db_opcao==22?"Alterar":"Excluir"))?>" <?=($db_botao==false?"disabled":"")?> >' . "\n" ) : false);
			($fd ? fputs ( $fd, '<input name="pesquisar" type="button" id="pesquisar" value="Pesquisar" onclick="js_pesquisa();" >' . "\n" ) : false);
			($fd ? fputs ( $fd, '</form>' . "\n" ) : false);
			//
			// escreve os java scripts para controle dos iframe
			($fd ? fputs ( $fd, '<script>' . "\n" ) : false);
			for($fk = 0; $fk < $Nforkey; $fk ++) {
				($fd ? fputs ( $fd, 'function js_pesquisa' . trim ( pg_result ( $forkey, $fk, "nomecerto" ) ) . '(mostra){' . "\n" ) : false);
				($fd ? fputs ( $fd, '  if(mostra==true){' . "\n" ) : false);
				//fputs($fd,"    db_iframe.jan.location.href = 'func_".trim(pg_result($forkey,$fk,'nomearq')).".php?funcao_js=parent.js_mostra".trim(pg_result($forkey,$fk,'nomearq'))."1|0|1';"."\n");


				($fd ? fputs ( $fd, "    js_OpenJanelaIframe('CurrentWindow.corpo.iframe_" . $nometab . "','db_iframe_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "','func_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ".php?funcao_js=parent.js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "1|" . trim ( pg_result ( $forkey, $fk, 'nomepri' ) ) . "|" . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . "','Pesquisa',true,'0','1','775','390');" . "\n" ) : false);

				//fputs($fd,"    db_iframe.mostraMsg();"."\n");
				//fputs($fd,"    db_iframe.show();"."\n");
				//fputs($fd,"    db_iframe.focus();"."\n");
				($fd ? fputs ( $fd, "  }else{" . "\n" ) : false);
				($fd ? fputs ( $fd, "     if(document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value != ''){ " . "\n" ) : false);
				($fd ? fputs ( $fd, "        js_OpenJanelaIframe('CurrentWindow.corpo.iframe_" . $nometab . "','db_iframe_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "','func_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ".php?pesquisa_chave='+document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value+'&funcao_js=parent.js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "','Pesquisa',false,'0','1','775','390');" . "\n" ) : false);
				($fd ? fputs ( $fd, "     }else{" . "\n" ) : false);
				($fd ? fputs ( $fd, "       document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . ".value = ''; " . "\n" ) : false);
				($fd ? fputs ( $fd, "     }" . "\n" ) : false);
				//fputs($fd,"    db_iframe.jan.location.href = 'func_".trim(pg_result($forkey,$fk,'nomearq')).".php?pesquisa_chave='+document.form1.".trim(pg_result($forkey,$fk,'nomecerto')).".value+'&funcao_js=parent.js_mostra".trim(pg_result($forkey,$fk,'nomearq'))."';"."\n");
				($fd ? fputs ( $fd, "  }" . "\n" ) : false);
				($fd ? fputs ( $fd, "}" . "\n" ) : false);
				($fd ? fputs ( $fd, "function js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "(chave,erro){" . "\n" ) : false);
				($fd ? fputs ( $fd, "  document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . ".value = chave; " . "\n" ) : false);

				($fd ? fputs ( $fd, "  if(erro==true){ " . "\n" ) : false);
				($fd ? fputs ( $fd, "    document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".focus(); " . "\n" ) : false);
				($fd ? fputs ( $fd, "    document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value = ''; " . "\n" ) : false);
				($fd ? fputs ( $fd, "  }" . "\n" ) : false);

				($fd ? fputs ( $fd, "}" . "\n" ) : false);

				($fd ? fputs ( $fd, "function js_mostra" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . "1(chave1,chave2){" . "\n" ) : false);
				($fd ? fputs ( $fd, "  document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecerto' ) ) . ".value = chave1;" . "\n" ) : false);
				($fd ? fputs ( $fd, "  document.form1." . trim ( pg_result ( $forkey, $fk, 'nomecam' ) ) . ".value = chave2;" . "\n" ) : false);
				($fd ? fputs ( $fd, "  db_iframe_" . trim ( pg_result ( $forkey, $fk, 'nomearq' ) ) . ".hide();" . "\n" ) : false);
				($fd ? fputs ( $fd, "}" . "\n" ) : false);
			}
			($fd ? fputs ( $fd, "function js_pesquisa(){" . "\n" ) : false);

			//fputs($fd,"  db_iframe.jan.location.href = 'func_".trim(pg_result($result,$i,'nomearq')).".php?funcao_js=parent.js_preenchepesquisa|0");


			if (pg_numrows ( $pk ) > 0) {

				($fd ? fputs ( $fd, "  js_OpenJanelaIframe('CurrentWindow.corpo.iframe_" . $nometab . "','db_iframe_" . trim ( pg_result ( $result, $i, 'nomearq' ) ) . "','func_" . trim ( pg_result ( $result, $i, 'nomearq' ) ) . ".php?funcao_js=parent.js_preenchepesquisa|" . trim ( pg_result ( $pk, 0, 'nomecam' ) ) ) : false);

				$Npk = pg_numrows ( $pk );
				$virgula = "";
				$virconc = "";
				for($p = 1; $p < $Npk; $p ++) {
					($fd ? fputs ( $fd, "|" . trim ( pg_result ( $pk, $p, 'nomecam' ) ) ) : false);
				}
			} else {
				($fd ? fputs ( $fd, "  js_OpenJanelaIframe('CurrentWindow.corpo.iframe_" . $nometab . "','db_iframe_" . trim ( pg_result ( $result, $i, 'nomearq' ) ) . "','func_" . trim ( pg_result ( $result, $i, 'nomearq' ) ) . ".php?funcao_js=parent.js_preenchepesquisa|0" ) : false);

			}

			//fputs($fd,"';"."\n");
			($fd ? fputs ( $fd, "','Pesquisa',true,'0','1','775','390');" . "\n" ) : false);

			//fputs($fd,"  db_iframe.mostraMsg();"."\n");
			//fputs($fd,"  db_iframe.show();"."\n");
			//fputs($fd,"  db_iframe.focus();"."\n");
			($fd ? fputs ( $fd, "}" . "\n" ) : false);
			($fd ? fputs ( $fd, "function js_preenchepesquisa(chave" ) : false);

			if (pg_numrows ( $pk ) > 1) {
				$Npk = pg_numrows ( $pk );
				$virgula = "";
				$virconc = "";
				for($p = 1; $p < $Npk; $p ++) {
					($fd ? fputs ( $fd, ",chave" . $p ) : false);
				}
			}

			($fd ? fputs ( $fd, "){" . "\n" ) : false);
			($fd ? fputs ( $fd, "  db_iframe_" . trim ( pg_result ( $result, $i, 'nomearq' ) ) . ".hide();" . "\n" ) : false);
			($fd ? fputs ( $fd, '  <?' . "\n" ) : false);
			($fd ? fputs ( $fd, '  if($db_opcao!=1){' . "\n" ) : false);
			($fd ? fputs ( $fd, "    echo \" location.href = '\".basename($" . "GLOBALS[\"HTTP_SERVER_VARS\"][\"PHP_SELF\"]).\"?chavepesquisa='+chave" ) : false);
			if (pg_numrows ( $pk ) > 1) {
				$Npk = pg_numrows ( $pk );
				$virgula = "";
				$virconc = "";
				for($p = 1; $p < $Npk; $p ++) {
					($fd ? fputs ( $fd, "+'&chavepesquisa" . $p . "='+chave" . $p ) : false);
				}
			}

			($fd ? fputs ( $fd, "\";" . "\n" ) : false);
			($fd ? fputs ( $fd, "  }" . "\n" ) : false);
			($fd ? fputs ( $fd, '  ?>' . "\n" ) : false);

			//	fputs($fd,';'."\n");
			($fd ? fputs ( $fd, "}" . "\n" ) : false);
			($fd ? fputs ( $fd, "</script>" . "\n" ) : false);
			// fim dos java scripts
		}
	}
}
($fd ? fclose ( $fd ) : false);
?>
<table width="100%">
	<tr>
		<td align="center">
		<h3>Concluído...</h3>
		</td>
	</tr>
</table>
</body>
</html>
