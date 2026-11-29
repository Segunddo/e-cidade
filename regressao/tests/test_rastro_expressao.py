"""Confirmacao por execucao da EXPRESSAO de uma comparacao frouxa: roda a mesma expressao com valores candidatos nos dois runtimes e
lista com que valores o resultado muda. Nao prova que a tela chega ali; prova QUANDO a expressao se comporta diferente."""
import json

import pytest

from regressao.nucleo.ambiente import containers_do_ambiente
from regressao.nucleo.banco import _docker
from regressao.rastro import expressao


def test_variaveis_da_expressao_sem_this_e_sem_repeticao():
    assert expressao.variaveis("strlen( $z01_cgccpf ) == '' && $a != $a") == ["z01_cgccpf", "a"]
    assert expressao.variaveis("$this->x == 0") == []


def test_script_php_leva_expressoes_e_valores_candidatos():
    s = expressao.script_php([{"id": "k1", "expr": "$aut=='t'", "vars": ["aut"]}])
    assert "$aut=='t'" in s and "k1" in s and "json_encode" in s
    assert "'abc'" in s and "null" in s                    # valores candidatos


def test_compara_junta_o_que_muda_entre_as_versoes():
    a = [{"id": "k1", "var": "aut", "valor": "0", "r": True}, {"id": "k1", "var": "aut", "valor": "''", "r": False}]
    b = [{"id": "k1", "var": "aut", "valor": "0", "r": False}, {"id": "k1", "var": "aut", "valor": "''", "r": False}]
    assert expressao.compara(a, b) == {"k1": [("aut", "0", True, False)]}


def test_compara_excecao_so_de_um_lado_tambem_conta():
    a = [{"id": "k1", "var": "x", "valor": "'abc'", "r": 1}]
    b = [{"id": "k1", "var": "x", "valor": "'abc'", "r": "EXC:TypeError"}]
    assert expressao.compara(a, b) == {"k1": [("x", "'abc'", 1, "EXC:TypeError")]}


@pytest.fixture(scope="module")
def amb():
    c = containers_do_ambiente()
    try:
        for n in (c.ref, c.php_novo):
            _docker(["exec", n, "true"], 15)
    except Exception:
        pytest.skip("contêineres docker indisponiveis")
    return c


def test_ao_vivo_zero_contra_texto_muda_entre_o_74_e_o_85(amb):
    itens = [{"id": "aut", "expr": "$aut=='t'", "vars": ["aut"]},
             {"id": "len", "expr": "strlen( $z ) == ''", "vars": ["z"]},
             {"id": "igual", "expr": "$x == 'abc'", "vars": ["x"]}]
    res = expressao.confirma(itens, amb)
    assert ("aut", "0", True, False) in res["aut"]                       # 0 == 't': true no 7.4, false no 8.x
    assert res["len"] and all(v == "z" for v, *_ in res["len"])          # strlen('') == '' (0 == ''): muda
    assert ("x", "0", True, False) in res["igual"]                       # 0 == 'abc' tambem; 'abc' == 'abc' nao muda
    assert not any(v == "'abc'" for _, v, *_ in res["igual"])
