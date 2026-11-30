"""Guarda por ponto: o estado de cada comparacao frouxa do levantamento, lendo so o codigo."""
import subprocess
from pathlib import Path

import pytest

from regressao.rastro import guarda
from regressao.rastro.__main__ import main

TSV = ("arquivo\tlinha\texpressao\tveredito\tefeito\tcorrecao_sugerida\n"
       "a.php\t3\t$x == \"\"\tPLAUSIVEL\te\tc\n"
       "b.php\t5\t$aut == 't'\tCONFIRMADO\te\tc\n"
       "c.php\t9\t$y != ''\tIMPROVAVEL\te\tc\n")


def _pontos(tmp_path):
    t = tmp_path / "l.tsv"
    t.write_text(TSV, encoding="utf-8")
    return guarda.le_pontos(t)


def test_so_os_pontos_confirmado_ou_plausivel_entram(tmp_path):
    assert [p.arquivo for p in _pontos(tmp_path)] == ["a.php", "b.php"]


@pytest.mark.parametrize("linha,estado", [
    ('if ($x == "") {', "aberto"),
    ("if ($x==\"\") {", "aberto"),                                     # espacamento diferente e o mesmo ponto
    ("if ($x == '') {", "aberto"),                                     # aspas simples
    ('if ($x === 0 || $x == "") {', "protegido"),                      # a correcao do #64
    ('if (is_string($x) && $x == "") {', "protegido"),
    ('if (($x == "" && $x !== 0 && $x !== 0.0)) {', "protegido"),      # a forma do PR #69: a protecao vem DEPOIS
    ('if ($x == "" && $y !== 0) {', "aberto"),                         # o teste estrito e de OUTRA variavel
    ('if (isset($x) && $x == "") {', "aberto"),                        # isset nao cobre o 0 (issue #66)
    ('if ($x === "") {', "corrigido"),
    ('if (strlen($x) == 0) {', "corrigido"),
])
def test_estado_de_um_ponto(linha, estado):
    p = guarda.Ponto("a.php", 3, '$x == ""', "PLAUSIVEL")
    assert guarda.avalia_ponto(p, f"<?php\n\n{linha}\n").estado == estado


def test_uma_ocorrencia_desprotegida_basta_para_ficar_aberto():
    p = guarda.Ponto("a.php", 3, '$x == ""', "PLAUSIVEL")
    fonte = 'if ($x === 0 || $x == "") {}\nif ($x == "") {}\n'
    e = guarda.avalia_ponto(p, fonte)
    assert e.estado == "aberto" and e.linhas == (1, 2)


def test_arquivo_ausente_nao_e_aprovacao():
    assert guarda.avalia_ponto(guarda.Ponto("z.php", 1, "$x == ''", "PLAUSIVEL"), None).estado == "sem-arquivo"


def test_confere_le_cada_arquivo_uma_vez(tmp_path):
    lidos = []
    def ler(a):
        lidos.append(a)
        return None
    guarda.confere([guarda.Ponto("a.php", 1, "$x == ''", "PLAUSIVEL"), guarda.Ponto("a.php", 2, "$y == ''", "PLAUSIVEL")], ler)
    assert lidos == ["a.php"]


def test_cli_sai_1_com_ponto_aberto_e_0_quando_tudo_foi_tratado(tmp_path, capsys):
    t = tmp_path / "l.tsv"
    t.write_text(TSV, encoding="utf-8")
    raiz = tmp_path / "src"
    raiz.mkdir()
    (raiz / "a.php").write_text('<?php if ($x == "") {}\n', encoding="utf-8")
    (raiz / "b.php").write_text("<?php if ($aut === 't') {}\n", encoding="utf-8")
    assert main(["guarda", str(t), "--raiz", str(raiz)]) == 1
    assert "| aberto | `a.php`" in capsys.readouterr().out
    (raiz / "a.php").write_text('<?php if ($x === 0 || $x == "") {}\n', encoding="utf-8")
    assert main(["guarda", str(t), "--raiz", str(raiz)]) == 0


def test_ci_so_barra_ponto_aberto_fora_da_lista_de_aceitos(tmp_path, capsys):
    t = tmp_path / "l.tsv"
    t.write_text(TSV, encoding="utf-8")
    aceitos = tmp_path / "aceitos.tsv"
    aceitos.write_text("arquivo\texpressao\n" + 'a.php\t$x == ""\n', encoding="utf-8")
    raiz = tmp_path / "src"
    raiz.mkdir()
    (raiz / "a.php").write_text('<?php if ($x == "") {}\n', encoding="utf-8")
    (raiz / "b.php").write_text("<?php if ($aut === 't') {}\n", encoding="utf-8")
    args = ["guarda", str(t), "--raiz", str(raiz), "--aceitos", str(aceitos)]
    assert main(args) == 0                                       # a.php segue aberto, mas e aceito
    (raiz / "b.php").write_text("<?php if ($aut == 't') {}\n", encoding="utf-8")      # reintroduz um ponto que nao era aceito
    assert main(args) == 1
    assert "::error::" in capsys.readouterr().out
    (raiz / "a.php").write_text('<?php if ($x === "") {}\n', encoding="utf-8")        # corrige o aceito: so avisa que a lista pode encolher
    (raiz / "b.php").write_text("<?php if ($aut === 't') {}\n", encoding="utf-8")
    assert main(args) == 0
    assert "pode sair de aceitos.tsv" in capsys.readouterr().out


def test_leitor_de_git_le_o_arquivo_de_um_commit(tmp_path):
    def git(*a):
        subprocess.run(["git", "-C", str(tmp_path), *a], check=True, capture_output=True)
    git("init", "-q"); git("config", "user.email", "t@t"); git("config", "user.name", "t")
    (tmp_path / "ecidade").mkdir()
    (tmp_path / "ecidade" / "a.php").write_text('<?php if ($x == "") {}\n', encoding="utf-8")
    git("add", "."); git("commit", "-qm", "x")
    ler = guarda.leitor_de_git(tmp_path, "HEAD")
    assert "$x ==" in ler("a.php") and ler("nao-existe.php") is None
