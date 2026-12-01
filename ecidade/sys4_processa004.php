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

require_once modification('libs/db_stdlib.php');
require_once modification('libs/db_conecta.php');
require_once modification('libs/db_sessoes.php');
require_once modification('libs/db_usuariosonline.php');

?>
<!doctype html>
<html lang="pt-BR">
<head>
    <title>DBSeller Inform&aacute;tica Ltda - P&aacute;gina Inicial</title>
    <meta charset="iso-8859-1">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" href="estilos.css">
    <script rel="script" type="text/javascript" src="scripts/scripts.js"></script>
    <style type="text/css">
        td {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
        }

        input {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            height: 17px;
            border: 1px solid #999999;
        }
    </style>
</head>
<body bgcolor=#CCCCCC leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" onLoad="a=1">
<?php

parse_str($HTTP_SERVER_VARS["QUERY_STRING"], $queryString);

foreach ($queryString as $key => $value) {
    ${$key} = $value;
}

// Tabelas

$sql = "select nomearq as nometab
          from db_sysarquivo
	  where codarq = $codarq";
$resulta = db_query($sql);

db_fieldsmemory($resulta, 0);

$nometab = strtolower($nometab);
$qr = "where nomearq = '$nometab'";
$sql = "select a.codarq,a.nomearq,m.codmod,m.nomemod, a.rotulo
                     from db_sysmodulo m
                     inner join db_sysarqmod am
                     on am.codmod = m.codmod
                     inner join db_sysarquivo a
                     on a.codarq = am.codarq
                     $qr
                     order by codmod";
$result = db_query($sql);
$numrows = pg_numrows($result);
$RecordsetTabMod = $result;
if ($numrows == 0) {
    echo "Não foi encontrada nenhuma tabela com o argumento $nometab";
    exit;
} else {

$root = substr($HTTP_SERVER_VARS['SCRIPT_FILENAME'], 0, strrpos($HTTP_SERVER_VARS['SCRIPT_FILENAME'], "/"));
$arquivo = $root . "/" . "func_" . trim($nometab) . ".php";
if (file_exists($arquivo) && !is_writable($arquivo)){
?>
<table width="100%">
    <tr>
        <td align="center"><h6>Sem permissão para gravar "func_<?= $nometab ?>"</h6></td>
    </tr>
</table>
</body>
</html>
<?php
exit;
}

//$arquivo = "/tmp/"."func_".trim($nometab).".php";
umask(74);
$fd = fopen($arquivo, "w");
($fd ? fputs($fd, "<?php\n") : false);
($fd ? fputs($fd, "\n") : false);
for ($i = 0; $i < $numrows; $i++) {
    ($fd ? fputs($fd, "require_once modification('libs/db_stdlib.php');\n") : false);
    ($fd ? fputs($fd, "require_once modification('libs/db_conecta.php');\n") : false);
    ($fd ? fputs($fd, "require_once modification('libs/db_sessoes.php');\n") : false);
    ($fd ? fputs($fd, "require_once modification('libs/db_usuariosonline.php');\n") : false);
    ($fd ? fputs($fd, "require_once modification('dbforms/db_funcoes.php');\n") : false);
    ($fd ? fputs($fd, "require_once modification('classes/db_" . trim(pg_fetch_result($result, $i,
            'nomearq')) . "_classe.php');\n") : false);
    ($fd ? fputs($fd, "\n") : false);
    ($fd ? fputs($fd, "db_postmemory(\$_POST);\n") : false);
    ($fd ? fputs($fd, "parse_str(\$_SERVER['QUERY_STRING'], \$queryString);\n") : false);
    ($fd ? fputs($fd, "\n") : false);
    ($fd ? fputs($fd, "foreach (\$queryString as \$key => \$value) {\n") : false);
    ($fd ? fputs($fd, "    \${\$key} = \$value;\n") : false);
    ($fd ? fputs($fd, "}\n") : false);
    ($fd ? fputs($fd, "\n") : false);
    ($fd ? fputs($fd,
        "\$cl" . trim(pg_fetch_result($result, $i, 'nomearq')) . " = new cl_" . trim(pg_fetch_result($result, $i,
            'nomearq')) . "();\n") : false);
    $varpk = "";
    $pk = db_query("select a.nomearq,c.nomecam,c.tamanho,c.conteudo,p.sequen,p.camiden,d.nomecam as campoca, d.tamanho as catamanho
                       from db_sysprikey p
                            inner join db_sysarquivo a on a.codarq = p.codarq
                            inner join db_syscampo c   on c.codcam = p.codcam
                            inner join db_syscampo d   on d.codcam = p.camiden
                       where a.codarq = " . pg_result($result, $i, "codarq") . "
		       order by p.sequen");
    $Npk = pg_numrows($pk);
    if (pg_numrows($pk) > 0) {
        for ($p = 0; $p < $Npk; $p++) {
            ($fd ? fputs($fd,
                "\$cl" . trim(pg_fetch_result($result, $i, 'nomearq')) . "->rotulo->label('" . trim(pg_fetch_result($pk,
                    $p, 'nomecam')) . "');\n") : false);
        }
        if (pg_result($pk, 0, 'camiden') != 0) {
            ($fd ? fputs($fd,
                "\$cl" . trim(pg_fetch_result($result, $i, 'nomearq')) . "->rotulo->label('" . trim(pg_fetch_result($pk,
                    0, 'campoca')) . "');\n") : false);
        }
    }
    ($fd ? fputs($fd, "\n") : false);
    ($fd ? fputs($fd, "?>\n") : false);
    ($fd ? fputs($fd, "<!doctype html>\n") : false);
    ($fd ? fputs($fd, "<html lang=\"pt-BR\">\n") : false);
    ($fd ? fputs($fd, "<head>\n") : false);
    ($fd ? fputs($fd, "    <meta charset=\"iso-8859-1\">\n") : false);
    ($fd ? fputs($fd, "    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1, shrink-to-fit=no\">\n") : false);
    ($fd ? fputs($fd, "    <link rel=\"stylesheet\" href=\"estilos.css\">\n") : false);
    ($fd ? fputs($fd, "    <script src=\"scripts/scripts.js\"></script>\n") : false);
    ($fd ? fputs($fd, "</head>\n") : false);
    ($fd ? fputs($fd, "<body>\n") : false);
    ($fd ? fputs($fd, "<form name=\"form2\" method=\"post\" class=\"container\">\n") : false);
    ($fd ? fputs($fd, "    <fieldset>\n") : false);
    ($fd ? fputs($fd, "        <legend>Dados para Pesquisa</legend>\n") : false);
    ($fd ? fputs($fd,
        "        <table width=\"35%\" border=\"0\" align=\"center\" cellspacing=\"3\" class=\"form-container\">\n") : false);

    if (pg_numrows($pk) > 0) {

        $Npk = pg_numrows($pk);

        for ($p = 0; $p < $Npk; $p++) {

            if (strpos(pg_result($pk, $p, 'nomecam'), 'anousu') == 0) {

                ($fd ? fputs($fd, "            <tr>\n") : false);
                ($fd ? fputs($fd, '                <td><label for="chave_' . trim(pg_fetch_result($pk, $p,
                        'nomecam')) . '"><?=$L' . trim(pg_result($pk, $p, 'nomecam')) . '?></label></td>' . "\n") : false);
                ($fd ? fputs($fd, '                <td><?php db_input("' . trim(pg_result($pk, $p,
                        'nomecam')) . '",' . trim(pg_result($pk, $p, 'tamanho')) . ', $I' . trim(pg_result($pk, $p,
                        'nomecam')) . ', true, "text", 4, "", "chave_' . trim(pg_result($pk, $p,
                        'nomecam')) . '"); ?></td>' . "\n") : false);
                ($fd ? fputs($fd, "            </tr>\n") : false);
            }
        }

        if (pg_result($pk, 0, 'camiden') != 0) {

            ($fd ? fputs($fd, "            <tr>\n") : false);
            ($fd ? fputs($fd, '                <td><label for="chave_' . trim(pg_fetch_result($pk, 0,
                    'campoca')) . '"><?=$L' . trim(pg_result($pk, 0, 'campoca')) . '?></label></td>' . "\n") : false);
            ($fd ? fputs($fd,
                '                <td><?php db_input("' . trim(pg_result($pk, 0, 'campoca')) . '",' . trim(pg_result($pk,
                    0, 'tamanho')) . ', $I' . trim(pg_result($pk, 0,
                    'campoca')) . ', true, "text", 4, "", "chave_' . trim(pg_result($pk, 0,
                    'campoca')) . '"); ?></td>' . "\n") : false);
            ($fd ? fputs($fd, "            </tr>\n") : false);
        }
    }
    ($fd ? fputs($fd, "        </table>\n") : false);
    ($fd ? fputs($fd, "    </fieldset>\n") : false);
    ($fd ? fputs($fd, "    <input name=\"pesquisar\" type=\"submit\" id=\"pesquisar2\" value=\"Pesquisar\">\n") : false);
    ($fd ? fputs($fd, "    <input name=\"limpar\" type=\"reset\" id=\"limpar\" value=\"Limpar\" >\n") : false);
    ($fd ? fputs($fd,
        "    <input name=\"Fechar\" type=\"button\" id=\"fechar\" value=\"Fechar\" onclick=\"parent.db_iframe_" . trim(pg_result($result,
            $i, 'nomearq')) . ".hide();\">\n") : false);
    ($fd ? fputs($fd, "</form>\n") : false);
    ($fd ? fputs($fd, "<?php\n") : false);
    ($fd ? fputs($fd, "if (isset(\$pesquisa_chave) === false) {\n") : false);
    ($fd ? fputs($fd, "    if (isset(\$campos) === false) {\n") : false);
    ($fd ? fputs($fd, '        if (file_exists("funcoes/db_func_' . trim(pg_result($result, $i,
            'nomearq')) . '.php") === true) {' . "\n") : false);
    ($fd ? fputs($fd, '            include(modification("funcoes/db_func_' . trim(pg_result($result, $i,
            'nomearq')) . '.php"));' . "\n") : false);
    ($fd ? fputs($fd, '        } else {' . "\n") : false);

    if ($Npk > 0) {
        ($fd ? fputs($fd, '            $campos = "' . trim(pg_result($result, $i, 'nomearq')) . '.*";' . "\n") : false);
    } else {
        ($fd ? fputs($fd,
            '            $campos = "' . trim(pg_result($result, $i, 'nomearq')) . '.oid,' . trim(pg_result($result,
                $i, 'nomearq')) . '.*";' . "\n") : false);
    }
    ($fd ? fputs($fd, "        }\n") : false);
    ($fd ? fputs($fd, "    }\n") : false);

    if (pg_numrows($pk) > 0) {
        $Npk = pg_numrows($pk);
        $regpk = 0;
        if (strpos(pg_result($pk, 0, 'nomecam'), 'anousu') > 0) {
            $regpk = 1;
        }
        ($fd ? fputs($fd, '        if(isset($chave_' . trim(pg_result($pk, $regpk,
                'nomecam')) . ') && (trim($chave_' . trim(pg_result($pk, $regpk, 'nomecam')) . ')!="") ){' . "\n") : false);
        ($fd ? fputs($fd, '	         $sql = $cl' . trim(pg_result($result, $i, 'nomearq')) . '->sql_query(') : false);
        for ($p = 0; $p < $Npk; $p++) {
            if ($regpk == 1 && $p == 0) {
                ($fd ? fputs($fd, "db_getsession('DB_anousu'),") : false);
            } else {
                ($fd ? fputs($fd, '$chave_' . trim(pg_result($pk, $p, 'nomecam')) . ",") : false);
            }
        }
        ($fd ? fputs($fd, '$campos,"' . trim(pg_result($pk, $regpk, 'nomecam')) . '");' . "\n") : false);
        if (pg_result($pk, 0, 'camiden') != 0) {
            ($fd ? fputs($fd, '        }else if(isset($chave_' . trim(pg_result($pk, 0,
                    'campoca')) . ') && (trim($chave_' . trim(pg_result($pk, 0, 'campoca')) . ')!="") ){' . "\n") : false);
            ($fd ? fputs($fd, '	         $sql = $cl' . trim(pg_result($result, $i, 'nomearq')) . '->sql_query(') : false);
            $virgula = "";
            for ($p = 0; $p < $Npk; $p++) {
                if ($regpk == 1 && $p == 0) {
                    ($fd ? fputs($fd, "db_getsession('DB_anousu')") : false);
                } else {
                    ($fd ? fputs($fd, $virgula . '""') : false);
                }
                $virgula = ",";
            }
            ($fd ? fputs($fd, ',$campos,"' . trim(pg_result($pk, 0, 'campoca')) . '"," ' . trim(pg_result($pk, 0,
                    'campoca')) . ' like \'$chave_' . trim(pg_result($pk, 0, 'campoca')) . '%\' ");' . "\n") : false);
        }
    } else {
        ($fd ? fputs($fd, '	         $sql = $cl' . trim(pg_result($result, $i, 'nomearq')) . '->sql_query();' . "\n") : false);
    }

    if ($Npk > 0) {
        ($fd ? fputs($fd, '        }else{' . "\n") : false);
        ($fd ? fputs($fd, '           $sql = $cl' . trim(pg_result($result, $i, 'nomearq')) . '->sql_query(') : false);
        $virgula = "";
        for ($p = 0; $p < $Npk; $p++) {
            if ($regpk == 1 && $p == 0) {
                ($fd ? fputs($fd, "db_getsession('DB_anousu')") : false);
            } else {
                ($fd ? fputs($fd, $virgula . '""') : false);
            }
            $virgula = ",";
        }
        if ($virgula == "") {
            ($fd ? fputs($fd, $virgula . '""') : false);
        }
        ($fd ? fputs($fd, ',$campos,"') : false);
        $virgula = "";
        for ($p = 0; $p < $Npk; $p++) {
            ($fd ? fputs($fd, $virgula . trim(pg_result($pk, $p, 'nomecam'))) : false);
            $virgula = "#";
        }
        ($fd ? fputs($fd, '","");' . "\n") : false);
        ($fd ? fputs($fd, '        }' . "\n") : false);
    }

    ($fd ? fputs($fd, '        $repassa = array();' . "\n") : false);

    if (pg_numrows($pk) > 0) {


        $Npk = pg_numrows($pk);

        ($fd ? fputs($fd, '        if(isset($chave_' . trim(pg_result($pk, 0, 'campoca')) . ')){' . "\n") : false);

        ($fd ? fputs($fd, '          $repassa = array(') : false);
        $separa = '';

        ($fd ? fputs($fd, '"chave_' . trim(pg_result($pk, 0, 1)) . '"=>$' . 'chave_' . trim(pg_result($pk, 0, 1))) : false);
        ($fd ? fputs($fd,
            ',"chave_' . trim(pg_result($pk, 0, 'campoca')) . '"=>$' . 'chave_' . trim(pg_result($pk, 0, 'campoca'))) : false);

        ($fd ? fputs($fd, ');' . "\n") : false);
        ($fd ? fputs($fd, '        }' . "\n") : false);

    }

    ($fd ? fputs($fd, "        echo '<div class=\"container\">';\n") : false);
    ($fd ? fputs($fd, "        echo '  <fieldset>';\n") : false);
    ($fd ? fputs($fd, "        echo '    <legend>Resultado da Pesquisa</legend>';\n") : false);

    ($fd ? fputs($fd, '          db_lovrot($sql,15,"()","",$funcao_js,"","NoMe",$repassa);' . "\n") : false);

    ($fd ? fputs($fd, "        echo '  </fieldset>';\n") : false);
    ($fd ? fputs($fd, "        echo '</div>';\n") : false);

    ($fd ? fputs($fd, '      } else {' . "\n") : false);
    ($fd ? fputs($fd, '        if ($pesquisa_chave != null && $pesquisa_chave != "") {' . "\n") : false);

    ($fd ? fputs($fd, '          $result = $cl' . trim(pg_result($result, $i,
            'nomearq')) . '->sql_record($cl' . trim(pg_result($result, $i,
            'nomearq')) . '->sql_query(' . (@$regpk == 1 ? 'db_getsession("DB_anousu"),' : '') . '$pesquisa_chave));' . "\n") : false);
    ($fd ? fputs($fd, '          if($cl' . trim(pg_result($result, $i, 'nomearq')) . '->numrows!=0){' . "\n") : false);
    ($fd ? fputs($fd, '            db_fieldsmemory($result,0);' . "\n") : false);
    ($fd ? fputs($fd, '            echo "<script>".$funcao_js."(') : false);

    if ($Npk > 0) {
        for ($p = 0; $p < 1; $p++) {
            ($fd ? fputs($fd, "'$" . trim(pg_result($pk, 0, 'campoca')) . "'") : false);
        }
    } else {
        ($fd ? fputs($fd, "'$" . "oid'") : false);
    }
    ($fd ? fputs($fd, ',false);</script>";' . "\n") : false);
    ($fd ? fputs($fd, "        } else {\n") : false);
    ($fd ? fputs($fd,
        '            echo "<script>".$funcao_js."(\'Chave(".$pesquisa_chave.") não Encontrado\',true);</script>";' . "\n") : false);
    ($fd ? fputs($fd, "        }\n") : false);
    ($fd ? fputs($fd, "    } else {\n") : false);
    ($fd ? fputs($fd, "        echo \"<script>{\$funcao_js}('', false);</script>\";\n") : false);
    ($fd ? fputs($fd, "    }\n") : false);
    ($fd ? fputs($fd, "}\n") : false);
    ($fd ? fputs($fd, "?>\n") : false);
    ($fd ? fputs($fd, "</body>\n") : false);
    ($fd ? fputs($fd, "</html>\n") : false);
    ($fd ? fputs($fd, "<?php if (isset(\$pesquisa_chave) === false) { ?>\n") : false);
    ($fd ? fputs($fd, "    <script rel=\"script\" type=\"text/javascript\">\n") : false);
    if ($Npk > 0) {
        for ($p = 0; $p < 1; $p++) {
            if ($regpk == 1 && $p > 0) {
                ($fd ? fputs($fd, '        document.form2.chave_' . trim(pg_result($pk, $p, 'nomecam')) . '.focus();' . "\n") : false);
                ($fd ? fputs($fd, '        document.form2.chave_' . trim(pg_result($pk, $p, 'nomecam')) . '.select();' . "\n") : false);
            }
        }
    }
    ($fd ? fputs($fd, "    </script>\n") : false);
    ($fd ? fputs($fd, "<?php } ?>\n") : false);
    // fim dos java scripts
}
}
if (pg_numrows($pk) > 0) {

    ($fd ? fputs($fd, "<script rel=\"script\" type=\"text/javascript\">\n") : false);
    ($fd ? fputs($fd, '    js_tabulacaoforms("form2","chave_' . trim(pg_result($pk, 0,
            'campoca')) . '",true,1,"chave_' . trim(pg_result($pk, 0, 'campoca')) . '",true);' . "\n") : false);
    ($fd ? fputs($fd, "</script>\n") : false);

}

($fd ? fclose($fd) : false);
// cria funcao de campos a serem mostrados
$root = substr($HTTP_SERVER_VARS['SCRIPT_FILENAME'], 0, strrpos($HTTP_SERVER_VARS['SCRIPT_FILENAME'], "/"));
$arquivo = $root . "/funcoes/db_func_" . trim($nometab) . ".php";
//$arquivo = "/tmp/funcoes/db_func_".trim($nometab).".php";
if (!is_writable($root . "/funcoes")) {
    ?>
    <table width="100%">
        <tr>
            <td align="center"><h6>Sem permissão para gravar em "funcoes" ou não existe.</h6></td>
        </tr>
    </table>
    </body>
    </html>
    <?php
    exit;
}
if (file_exists($arquivo) && !is_writable($arquivo)) {
    ?>
    <table width="100%">
        <tr>
            <td align="center"><h6>Sem permissão para gravar "funcoes/db_func_<?= $nometab ?>"</h6></td>
        </tr>
    </table>
    </body>
    </html>
    <?php
    exit;
}
umask(74);
$fd = fopen($arquivo, "w");
($fd ? fputs($fd, "<?\n") : false);
($fd ? fputs($fd, '$campos = "' . $nometab . '.') : false);
$sql = "select trim(nomecam)
          from db_syscampo c
               inner join db_sysarqcamp p on p.codcam = c.codcam
	  where p.codarq = " . pg_result($result, 0, "codarq") . "
	  order by p.seqarq ";
$resultc = db_query($sql);
if (pg_numrows($resultc) > 0) {
    $arqq = "";
    $temanousu = "";
    for ($i = 0; $i < pg_numrows($resultc); $i++) {
        $nomec = pg_result($resultc, $i, 0);
        if (strpos($nomec, 'anousu') == 0) {
            ($fd ? fputs($fd, $arqq . $nomec) : false);
            $arqq = "," . $nometab . ".";
        } else {
            $temanousu = $nomec;
        }
    }
    if ($temanousu != "") {
        ($fd ? fputs($fd, $arqq . $temanousu . " as db_" . $temanousu) : false);
    }
}
($fd ? fputs($fd, '";' . "\n") : false);
($fd ? fputs($fd, "?>\n") : false);


($fd ? fclose($fd) : false);
?>

<table width="100%">
    <tr>
        <td align="center"><h3>Concluído...</h3></td>
    </tr>
</table>

</body>
</html>
