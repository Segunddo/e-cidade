"""Lint de sintaxe com lista de aceitos. Usa um 'php' falso (um script Python), sem PHP nem Docker."""
import subprocess
import sys
from pathlib import Path

import pytest

from regressao.rastro import __main__ as cli
from regressao.rastro import lint

FALSO = '''import sys
src = open(sys.argv[-1], encoding="latin-1").read()
if "SYNTAXERR" in src:
    print("Parse error: syntax error, unexpected token \\"{\\" in " + sys.argv[-1] + " on line 3")
    print("Errors parsing " + sys.argv[-1])
    sys.exit(255)
print("No syntax errors detected in " + sys.argv[-1])
'''


@pytest.fixture
def arvore(tmp_path):
    raiz = tmp_path / "ecidade"
    for rel, txt in {"ok.php": "<?php echo 1;", "ruim.php": "<?php SYNTAXERR", "sub/bom.inc": "x", "sub/ruim.class": "SYNTAXERR",
                     "vendor/x/ruim.php": "SYNTAXERR", "tmp/ecidade-rastro/ruim.php": "SYNTAXERR", "leia.txt": "SYNTAXERR"}.items():
        (raiz / rel).parent.mkdir(parents=True, exist_ok=True)
        (raiz / rel).write_text(txt)
    falso = tmp_path / "phpfalso.py"
    falso.write_text(FALSO)
    return raiz, f"{sys.executable} {falso}"


def test_lista_so_codigo_e_ignora_vendor_e_tmp(arvore):
    raiz, _ = arvore
    assert lint.arquivos_php(raiz) == ["ok.php", "ruim.php", "sub/bom.inc", "sub/ruim.class"]


def test_acha_os_que_nao_compilam_com_a_mensagem(arvore):
    raiz, php = arvore
    falhas = lint.lint(raiz, php)
    assert [f.arquivo for f in falhas] == ["ruim.php", "sub/ruim.class"]
    assert "Parse error" in falhas[0].mensagem and "<arquivo>" in falhas[0].mensagem


def test_so_os_arquivos_pedidos(arvore):
    raiz, php = arvore
    assert lint.lint(raiz, php, ["ok.php", "sub/bom.inc"]) == []


def test_aceitos_so_barram_o_que_e_novo(arvore, tmp_path):
    raiz, php = arvore
    tsv = tmp_path / "a.tsv"
    tsv.write_text("arquivo\nruim.php\n")
    falhas = lint.lint(raiz, php)
    assert [f.arquivo for f in lint.fora_dos_aceitos(falhas, lint.le_aceitos(tsv))] == ["sub/ruim.class"]


def test_aceito_que_ja_compila_avisa_mas_so_se_foi_olhado(arvore):
    raiz, php = arvore
    falhas = lint.lint(raiz, php)
    aceitos = {"ruim.php", "ok.php", "nao-olhado.php"}
    assert lint.aceitos_que_ja_compilam(falhas, aceitos, lint.arquivos_php(raiz)) == ["ok.php"]


def test_cli_saida(arvore, tmp_path, capsys):
    raiz, php = arvore
    tsv = tmp_path / "a.tsv"
    tsv.write_text("arquivo\nruim.php\nsub/ruim.class\n")
    assert cli.main(["lint", "--raiz", str(raiz), "--php", php]) == 1
    assert cli.main(["lint", "--raiz", str(raiz), "--php", php, "--aceitos", str(tsv)]) == 0
    tsv.write_text("arquivo\nruim.php\n")
    assert cli.main(["lint", "--raiz", str(raiz), "--php", php, "--aceitos", str(tsv)]) == 1
    assert "::error::" in capsys.readouterr().out


def test_mudados_so_olha_o_que_o_pr_toca(arvore, tmp_path):
    repo = tmp_path / "repo"
    (repo / "ecidade").mkdir(parents=True)
    run = lambda *a: subprocess.run(["git", "-c", "user.email=a@b", "-c", "user.name=t", *a], cwd=repo, check=True, capture_output=True)
    run("init", "-q", "-b", "main")
    (repo / "ecidade/velho.php").write_text("SYNTAXERR")
    run("add", "."); run("commit", "-qm", "base")
    run("checkout", "-qb", "pr")
    (repo / "ecidade/novo.php").write_text("<?php 1;")
    (repo / "ecidade/outro.txt").write_text("x")
    run("add", "."); run("commit", "-qm", "pr")
    assert lint.arquivos_mudados(repo, "main") == ["novo.php"]
    _, php = arvore
    assert cli.main(["lint", "--raiz", str(repo / "ecidade"), "--php", php, "--mudados", "main", "--repo", str(repo)]) == 0
