"""Registro de regras estaticas do nucleo generico: cada regra e um plugin que olha os arquivos e devolve achados uniformes."""
import pytest

from regressao.dataflow.regras import Achado, Regra, Registro


def regra_ate(nome="r1", linhas=(3,), gravidade="alta"):
    return Regra(nome=nome, descricao=f"regra {nome}", gravidade=gravidade,
                 executa=lambda arquivos: [Achado(a, l, nome, f"achado em {a}", gravidade) for a in arquivos for l in linhas])


def test_registra_e_lista_regras_em_ordem():
    reg = Registro()
    reg.registra(regra_ate("b"))
    reg.registra(regra_ate("a"))
    assert [r.nome for r in reg.lista()] == ["b", "a"]


def test_nome_repetido_e_recusado():
    reg = Registro()
    reg.registra(regra_ate("x"))
    with pytest.raises(ValueError, match="x"):
        reg.registra(regra_ate("x"))


def test_roda_uma_regra_ou_todas_e_junta_os_achados_uniformes():
    reg = Registro()
    reg.registra(regra_ate("a", (1,)))
    reg.registra(regra_ate("b", (2, 5)))
    so_a = reg.roda(["f.x"], ["a"])
    assert [(x.arquivo, x.linha, x.regra) for x in so_a] == [("f.x", 1, "a")]
    todas = reg.roda(["f.x"])
    assert [(x.linha, x.regra) for x in todas] == [(1, "a"), (2, "b"), (5, "b")]


def test_regra_desconhecida_diz_quais_existem():
    reg = Registro()
    reg.registra(regra_ate("a"))
    with pytest.raises(KeyError, match="a"):
        reg.roda(["f.x"], ["nao-existe"])


def test_resumo_conta_por_regra_e_por_gravidade():
    reg = Registro()
    reg.registra(regra_ate("a", (1, 2), "alta"))
    reg.registra(regra_ate("b", (9,), "baixa"))
    r = Registro.resumo(reg.roda(["f.x", "g.x"]))
    assert r["total"] == 6 and r["por_regra"] == {"a": 4, "b": 2} and r["por_gravidade"] == {"alta": 4, "baixa": 2}


def test_achados_vem_ordenados_por_arquivo_e_linha_dentro_de_cada_regra():
    reg = Registro()
    reg.registra(Regra("a", "d", "media", lambda arqs: [Achado("z.x", 9, "a", "t", "media"), Achado("b.x", 2, "a", "t", "media")]))
    assert [(x.arquivo, x.linha) for x in reg.roda([])] == [("b.x", 2), ("z.x", 9)]
