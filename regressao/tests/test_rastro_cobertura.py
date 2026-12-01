"""Cobertura de linha: juncao, totais e diferenca 7.4 x 8.5 (funcoes puras, sem Docker)."""
import json

from regressao.rastro import cobertura as C


def test_le_json_converte_a_chave_da_linha():
    assert C.le_json(json.dumps({"a.php": {"3": 1, "4": -1}})) == {"a.php": {3: 1, 4: -1}}


def test_junta_conta_executada_se_alguma_requisicao_executou():
    r = C.junta({"a.php": {1: -1, 2: 1}}, {"a.php": {1: 1, 2: -1}, "b.php": {5: -1}})
    assert r == {"a.php": {1: 1, 2: 1}, "b.php": {5: -1}}


def test_totais():
    assert C.totais({"a.php": {1: 1, 2: -1, 3: 1}, "b.php": {1: -1}}) == {"arquivos": 2, "executaveis": 4, "executadas": 2, "pct": 50.0}
    assert C.totais({})["pct"] == 0.0


def test_diferenca_so_olha_linha_executavel_nos_dois_lados():
    ref = {"a.php": {1: 1, 2: -1, 3: 1, 9: 1}, "so74.php": {1: 1}}
    novo = {"a.php": {1: -1, 2: 1, 3: 1}, "so85.php": {1: 1}}
    d = C.diferenca(ref, novo)
    assert d["so_ref"] == {"a.php": [1]}          # 9 so existe no 7.4: nao e linha comparavel
    assert d["so_novo"] == {"a.php": [2]}
    assert d["arquivos_so_ref"] == ["so74.php"] and d["arquivos_so_novo"] == ["so85.php"]


def test_nao_carregados():
    assert C.nao_carregados({"a.php": {1: 1}}, ["a.php", "b.php", "c.php"]) == ["b.php", "c.php"]


def test_relatorio_sem_diferenca_diz_que_nao_ha():
    c = {"a.php": {1: 1, 2: -1}}
    md = C.relatorio(c, c, ["a.php", "b.php"], ["t.php"])
    assert "Nenhuma: as mesmas linhas" in md and "1 de 2 (50.0%)" in md and "## Limites" in md


def test_relatorio_lista_a_linha_que_diverge():
    md = C.relatorio({"a.php": {7: 1}}, {"a.php": {7: -1}}, ["a.php"], ["t.php"])
    assert "1 linhas so no 7.4" in md and "`a.php`: 7" in md


def test_o_prepend_so_liga_com_o_cookie_e_nao_grava_vendor():
    assert "$_COOKIE['COBERTURA']" in C.PREPEND and "/vendor/" in C.PREPEND
    assert "auto_prepend_file=/tmp/cobertura/prepend.php" in C.CONF_COBERTURA
