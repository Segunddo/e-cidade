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

require(modification("libs/db_stdlib.php"));
require(modification("libs/db_conecta.php"));
include(modification("libs/db_sessoes.php"));
include(modification("libs/db_usuariosonline.php"));

function db_fputs($variavel,$conteudo){

  $GLOBALS['fd'] .= $conteudo;

}

?>
<html>
<head>
<title>DBSeller Inform&aacute;tica Ltda - P&aacute;gina Inicial</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1">
<meta http-equiv="Expires" CONTENT="0">
<script language="JavaScript" type="text/javascript" src="scripts/scripts.js"></script>
<link href="estilos.css" rel="stylesheet" type="text/css">
</head>
<body bgcolor=#CCCCCC  marginwidth="0" marginheight="0" bgcolor="#cccccc" valign="top" >

<?php

  //cria o arquivo
  $arquivo = "/tmp/processa002.sql";
  global $fd;
  $fd = "";
  db_fputs($fd,"--DROP TABLE:\n");
          $campos  = db_query("select a.codarq,a.nomearq,m.codmod,m.nomemod
                              from   db_sysmodulo m
                                     inner join db_sysarqmod am
                                     on am.codmod = m.codmod
                                     inner join db_sysarquivo a
                                     on a.codarq = am.codarq
                              where a.codarq = $codarq
                              order by codmod");

           if(($campos ? pg_numrows($campos) : null) > 0){
               db_fieldsmemory($campos,0);
               @db_query("DROP TABLE ".trim($nomearq));
	  }
  //cria drop sequences;
  db_fputs($fd,"--Criando drop sequences\n");
         $seq = db_query("select s.nomesequencia,s.incrseq,s.minvalueseq,maxvalueseq,startseq,s.cacheseq
	                  from db_syssequencia s
					  inner join db_sysarqcamp a
					  on a.codsequencia = s.codsequencia
					  where a.codsequencia <> 0
					  and a.codarq = $codarq");
	   if (($seq ? pg_numrows($seq) : null) > 0){
              $rsseq = ($seq ? pg_fetch_array($seq) : null);
  	      @db_query("DROP SEQUENCE ".$rsseq["nomesequencia"]);
           }
  //cria  sequences;
  db_fputs($fd, "\n\n-- Criando  sequences\n");
         $cseq = db_query("select s.nomesequencia,s.incrseq,s.minvalueseq,maxvalueseq,startseq,s.cacheseq
	                  from db_syssequencia s
					  inner join db_sysarqcamp a
					  on a.codsequencia = s.codsequencia
					  where a.codsequencia <> 0
					  and a.codarq = $codarq");
	   if (($cseq ? pg_numrows($cseq) : null) > 0){
              $rscseq = ($cseq ? pg_fetch_array($cseq) : null);
  	      db_fputs($fd,"CREATE SEQUENCE ".$rsseq["nomesequencia"]."\n");
  	      db_fputs($fd,"INCREMENT ".trim($rscseq["incrseq"])."\n");
  	      db_fputs($fd, "MINVALUE ".trim($rscseq["minvalueseq"])."\n");
  	      db_fputs($fd, "MAXVALUE ".trim($rscseq["maxvalueseq"])."\n");
  	      db_fputs($fd, "START ".trim($rscseq["startseq"])."\n");
  	      db_fputs($fd, "CACHE ".trim($rscseq["cacheseq"]).";\n");
	      db_fputs($fd,"\n\n");
           }
   //cria as tabelas e sua estrutura
     db_fputs($fd,"-- TABELAS E ESTRUTURA\n");
          $tabela  = db_query("select a.codarq,a.nomearq,m.codmod,m.nomemod
                              from   db_sysmodulo m
                                     inner join db_sysarqmod am
                                     on am.codmod = m.codmod
                                     inner join db_sysarquivo a
                                     on a.codarq = am.codarq
                              where a.codarq = $codarq
                              order by codmod");

           if(($tabela ? pg_numrows($tabela) : null) > 0){
                db_fieldsmemory($tabela,0);
           }
          $campo = db_query("select c.nomecam,c.conteudo,c.valorinicial,s.nomesequencia,s.codsequencia
                          from db_syscampo c
                          inner join db_sysarqcamp a
                             on a.codcam = c.codcam
			  inner join db_syssequencia s
		  	     on s.codsequencia = a.codsequencia
			     where codarq = ".$codarq.
			  "order by a.seqarq");
	  $Ncampos = ($campo ? pg_numrows($campo) : null);
	  if ($Ncampos > 0) {
             db_fputs($fd, "\n-- Módulo: ".trim($nomemod)."\n");
             db_fputs($fd, "CREATE TABLE ".trim($nomearq)."(\n");
        for($j = 0;$j < $Ncampos;$j++) {
          if($j == $Ncampos - 1) {
            // Chave Primaria
            if(true) {
              $pk = db_query("select a.nomearq,c.nomecam,p.sequen,c.conteudo
                             from db_sysprikey p
                                  inner join db_sysarquivo a on a.codarq = p.codarq
                                  inner join db_syscampo c on c.codcam = p.codcam
                             where a.codarq = ".$codarq." order by p.sequen");
              if(($pk ? pg_numrows($pk) : null) > 0) {
                $x = trim(($campo ? pg_result($campo,$j,"conteudo") : null));
				if(substr($x,0,3)=="flo" || substr($x,0,3)=="int" || substr($x,0,4)=="date" ){
                  db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default ".($campo ? pg_result($campo,$j,"valorinicial") : null):
                       (($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).",\n");
				}else{
                  db_fputs($fd,trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default '".($campo ? pg_result($campo,$j,"valorinicial") : null)."'":(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).",\n");
                }
                $Npk = ($pk ? pg_numrows($pk) : null);
                $primary_key = "(";
                $nomePK = trim($nomearq)."_";
                for($p = 0;$p < $Npk;$p++) {
                  $cc =explode("_",trim(($pk ? pg_result($pk,$p,"nomecam") : null)));
                  if(strlen(strstr(strtoupper(@$cc[1]),"ANOUSU")) > 0)
                    $nomePK = $nomePK."ae_";
                  else if(strlen(strstr(strtoupper(@$cc[1]),"MESUSU")) > 0)
                    $nomePK = $nomePK."me_";
                  else {
				    $ICC = sizeof($cc) == 1?0:1;
					if(strlen($cc[$ICC]) >=4 )
                      $nomePK = $nomePK.$cc[$ICC][0].$cc[$ICC][1].$cc[$ICC][2].$cc[$ICC][3]."_";
					else
					  $nomePK = $nomePK.$cc[$ICC]."_";
				  }
                  if($p == $Npk - 1)
                    $primary_key = $primary_key.trim(($pk ? pg_result($pk,$p,"nomecam") : null)).")";
                  else
                    $primary_key = $primary_key.trim(($pk ? pg_result($pk,$p,"nomecam") : null)).",";
                }
                $nomePK = $nomePK."pk";
               db_fputs($fd, "CONSTRAINT $nomePK PRIMARY KEY $primary_key);\n\n");
              } else {
                $x = trim(($campo ? pg_result($campo,$j,"conteudo") : null));
				if(substr($x,0,3)=="flo" || substr($x,0,3)=="int" || substr($x,0,4)=="date" ){
                  db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default ".($campo ? pg_result($campo,$j,"valorinicial") : null):(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).");\n");//tres
				}else{
                  db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default '".($campo ? pg_result($campo,$j,"valorinicial") : null)."'":(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).");\n");
                }
              }
            } else {
              $x = trim(($campo ? pg_result($campo,$j,"conteudo") : null));
			  if(substr($x,0,3)=="flo" || substr($x,0,3)=="int" || substr($x,0,4)=="date" ){
               db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default ".($campo ? pg_result($campo,$j,"valorinicial") : null):(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).");\n");
			  }else{
               db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default '".($campo ? pg_result($campo,$j,"valorinicial") : null)."'":(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).");\n");
              }
			}
          }else{
             $x = trim(($campo ? pg_result($campo,$j,"conteudo") : null));
			 if(substr($x,0,3)=="flo" || substr($x,0,3)=="int" || substr($x,0,4)=="date" ){
                db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default ".($campo ? pg_result($campo,$j,"valorinicial") : null):(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).",\n");
			 }else{
                db_fputs($fd, trim(($campo ? pg_result($campo,$j,"nomecam") : null))."\t\t".trim(($campo ? pg_result($campo,$j,"conteudo") : null))." ".(trim(($campo ? pg_result($campo,$j,"valorinicial") : null))!=""?"default '".($campo ? pg_result($campo,$j,"valorinicial") : null)."'":(($campo ? pg_result($campo,$j,"codsequencia") : null)!="0"?" default nextval('".($campo ? pg_result($campo,$j,"nomesequencia") : null)."')":"")).",\n");
             }
          }
	}
      }
// Foreign Key
   db_fputs ($fd,"\n\n\n-- CHAVE ESTRANGEIRA\n\n\n");
          $grupo = db_query("select count(referen),referen
                            from db_sysforkey
                            where codarq = $codarq
                            group by referen");
          $nome = db_query("select nomearq from db_sysarquivo where codarq = $codarq");
    $Ngrupo = ($grupo ? pg_numrows($grupo) : null);
    for($j = 0;$j < $Ngrupo;$j++) {
      $fk = db_query("select pai.nomearq as t_pai,c.nomecam
                     from db_sysforkey f
                     inner join db_sysarquivo pai
                     on pai.codarq = f.referen
                     inner join db_syscampo c
                     on c.codcam = f.codcam
                     where f.codarq = $codarq
                     and f.referen = ".($grupo ? pg_result($grupo,$j,"referen") : null)."
                     order by f.sequen,f.referen");
      $NomeFK = trim(($nome ? pg_result($nome,0,"nomearq") : null))."_";
      $_f_ = ($fk ? pg_numrows($fk) : null);
      $CampFK = "(";
      for($f = 0;$f < $_f_;$f++) {
        if($f == $_f_ - 1)
          $CampFK = $CampFK.trim(($fk ? pg_result($fk,$f,"nomecam") : null)).")";
	   else
          $CampFK = $CampFK.trim(($fk ? pg_result($fk,$f,"nomecam") : null)).",";
        $cc =explode("_",trim(($fk ? pg_result($fk,$f,"nomecam") : null)));
        if(strlen(strstr(strtoupper(@$cc[1]),"ANOUSU")) > 0)
          $NomeFK = $NomeFK."ae_";
        else if(strlen(strstr(strtoupper(@$cc[1]),"MESEXE")) > 0)
          $NomeFK = $NomeFK."me_";
        else {
          //$ICC = sizeof($cc) == 1?0:1;
          //alterado para webseller
          $ICC = sizeof($cc) == 1?0:(sizeof($cc) > 2 ?2:1);

          if(strlen($cc[$ICC]) >=4 ) {
		        $NomeFK = $NomeFK.$cc[$ICC][0].$cc[$ICC][1].$cc[$ICC][2].$cc[$ICC][3]."_";
          } else {
            $NomeFK = $NomeFK.@$cc[$ICC];
          }
		}
        $TabPai = trim(($fk ? pg_result($fk,$f,"t_pai") : null));
      }
      $NomeFK = $NomeFK."fk";
      db_fputs($fd, "ALTER TABLE ".trim(($nome ? pg_result($nome,0,"nomearq") : null))."\n");
      db_fputs($fd, "ADD CONSTRAINT $NomeFK FOREIGN KEY $CampFK\n");
      db_fputs($fd, "REFERENCES $TabPai;\n\n");
    }
// Indices
   db_fputs ($fd,"\n\n\n-- INDICES\n\n\n");
         $ind = db_query("select i.codind,i.nomeind,i.campounico
                         from db_sysindices i
                              inner join db_sysarquivo a
                               on a.codarq = i.codarq
                         where a.codarq = $codarq");
          $nome = db_query("select nomearq from db_sysarquivo where codarq = $codarq");
    if ($Ni = ($ind ? pg_numrows($ind) : null) > 0) {
        for ($j = 0;$j < $Ni;$j++) {
        $Ncam = db_query("select c.nomecam
                         from db_syscampo c
                         inner join db_syscadind ci
                         on ci.codcam = c.codcam
                         inner join db_sysindices i
                         on i.codind = ci.codind
                         where i.codind = ".($ind ? pg_result($ind,$j,"codind") : null));
        $campos = "(";
        for($n = 0;$n < ($Ncam ? pg_numrows($Ncam) : null);$n++) {
          if($n == ($Ncam ? pg_numrows($Ncam) : null) - 1)
            $campos = $campos.trim(($Ncam ? pg_result($Ncam,$n,"nomecam") : null));
          else
            $campos = $campos.trim(($Ncam ? pg_result($Ncam,$n,"nomecam") : null)).",";
        }
        $campos = $campos.");";
        db_fputs($fd,"CREATE ".( ($ind ? pg_result($ind,$j,"campounico") : null)=="1"?"UNIQUE":"")." INDEX ".trim(($ind ? pg_result($ind,$j,"nomeind") : null))." ON ".trim(($nome ? pg_result($nome,0,"nomearq") : null)).$campos."\n\n");
     }
}


    $result = db_query($fd);
    if($result==false){
?>
<center><h3>Erro processamento<br><?=$fd?></h3></center>

<?php

    }else{

?>
<table width="100%"><tr><td align="center"><h3>Concluído...</h3></td></tr></table>

<?php
    }
?>

</body>
</html>
