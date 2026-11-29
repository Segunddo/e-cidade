"""Nucleo generico do rastreio diferencial (regressao/dataflow): nada aqui conhece o e-Cidade, o PHP ou o Docker.

Prova que alinhar dois rastros e achar a primeira divergencia que nao reconverge funciona so com a `Politica` injetada.
"""
from regressao.dataflow import Divergencia, Evento, Politica, alinha, classifica


def v(r, t="int"):
    return {"t": t, "r": str(r), "h": "h" + str(r)}


def ev(seq, sonda, linha, tipo, nome, valor=None, arq="a.x"):
    return Evento(seq=seq, sonda=sonda, arquivo=arq, linha=linha, tipo=tipo, nome=nome, valor=valor)


OK = (200, b"ok")
RUIM = (500, b"erro")


def test_rastros_iguais_sao_identicos_sem_politica_nenhuma():
    t = [ev(1, 1, 3, "a", "x", v(1)), ev(2, 2, 4, "a", "y", v(2))]
    assert classifica(t, list(t), list(t), OK, OK).veredito == "IDENTICO"


def test_primeira_divergencia_que_nao_reconverge_e_a_causa():
    ref = [ev(1, 1, 3, "a", "x", v(1)), ev(2, 2, 4, "a", "y", v(2)), ev(3, 3, 5, "a", "z", v(3))]
    alvo = [ev(1, 1, 3, "a", "x", v(1)), ev(2, 2, 4, "a", "y", v(99)), ev(3, 3, 5, "a", "z", v(98))]
    r = classifica(ref, alvo, list(ref), OK, RUIM)
    assert r.veredito == "DIVERGE-CAUSAL" and (r.causal.linha, r.causal.nome) == (4, "y")


def test_politica_normaliza_o_que_so_difere_por_volatil():
    # a politica do projeto diz que "ts=<n>" e volatil: sem ela e divergencia, com ela e igual
    ref = [ev(1, 1, 3, "a", "x", {"t": "string", "r": "ts=111"})]
    alvo = [ev(1, 1, 3, "a", "x", {"t": "string", "r": "ts=222"})]
    sem = Politica()
    com = Politica(normaliza_valor=lambda b: b.split(b"=")[0])
    assert [d.nome for d in alinha(ref, alvo, sem)] == ["x"]
    assert alinha(ref, alvo, com) == []


def test_politica_marca_infraestrutura_e_ela_nao_vira_causa():
    # divergencia so em arquivo de infraestrutura, resposta diferente, sem excecao: INCONCLUSIVO, nunca causa
    ref = [ev(1, 1, 3, "a", "boot", v(1), arq="infra/boot.x")]
    alvo = [ev(1, 1, 3, "a", "boot", v(2), arq="infra/boot.x")]
    sem = classifica(ref, alvo, list(ref), OK, RUIM, politica=Politica())
    com = classifica(ref, alvo, list(ref), OK, RUIM, politica=Politica(prefixos_infra=("infra/",)))
    assert sem.veredito == "DIVERGE-CAUSAL" and com.veredito == "INCONCLUSIVO"


def test_politica_normaliza_o_corpo_da_resposta():
    ref = [ev(1, 1, 3, "a", "x", v(1))]
    alvo = [ev(1, 1, 3, "a", "x", v(2))]
    corpo_a, corpo_b = (200, b"porta=80"), (200, b"porta=81")
    assert classifica(ref, alvo, list(ref), corpo_a, corpo_b).veredito == "DIVERGE-CAUSAL"
    pol = Politica(normaliza_corpo=lambda b: b.split(b"=")[0])
    assert classifica(ref, alvo, list(ref), corpo_a, corpo_b, politica=pol).veredito == "DIVERGE-RECONVERGENTE"


def test_tipo_suspeito_nao_rouba_a_causa_de_uma_divergencia_firme_mas_aparece_nas_suspeitas():
    # `q` = resultado de uma comparacao que mudou: pode ser consequencia ou causa, nao se sabe sem o fluxo de dados
    ref = [ev(1, 1, 3, "q", "x == 't'", {"t": "bool", "r": "true"}), ev(2, 2, 9, "a", "y", v(2))]
    alvo = [ev(1, 1, 3, "q", "x == 't'", {"t": "bool", "r": "false"}), ev(2, 2, 9, "a", "y", v(99))]
    pol = Politica(tipos_suspeitos=frozenset({"q"}))
    r = classifica(ref, alvo, list(ref), OK, RUIM, politica=pol)
    assert r.veredito == "DIVERGE-CAUSAL" and (r.causal.linha, r.causal.nome) == (9, "y")
    assert [(d.linha, d.tipo) for d in r.suspeitas] == [(3, "q")]
    # sem a politica o `q` e um tipo qualquer: a primeira divergencia vence
    assert classifica(ref, alvo, list(ref), OK, RUIM).causal.linha == 3


def test_comparacao_que_mudou_com_resposta_igual_e_reconvergente_mas_fica_listada():
    # o ramo e a resposta nao mudaram, mas o resultado da comparacao sim: e informacao (a correcao e barata e a divergencia e latente)
    ref = [ev(1, 1, 3, "q", "x == 't'", {"t": "bool", "r": "true"})]
    alvo = [ev(1, 1, 3, "q", "x == 't'", {"t": "bool", "r": "false"})]
    r = classifica(ref, alvo, list(ref), OK, OK, politica=Politica(tipos_suspeitos=frozenset({"q"})))
    assert r.veredito == "DIVERGE-RECONVERGENTE" and [d.linha for d in r.suspeitas] == [3]


def test_comparacao_que_mudou_vence_um_aviso_so_de_um_lado():
    # o caso do ate1_tarefa004: um aviso novo no 8.x e a comparacao `$aut == 't'` que mudou; a comparacao e a causa
    ref = [ev(1, 1, 3, "q", "aut == 't'", {"t": "bool", "r": "true"})]
    alvo = [ev(1, 1, 3, "q", "aut == 't'", {"t": "bool", "r": "false"}), ev(2, 0, 9, "w", "warning", {"t": "aviso", "r": "Undefined variable"})]
    r = classifica(ref, alvo, list(ref), OK, RUIM, politica=Politica(tipos_suspeitos=frozenset({"q"})))
    assert r.causal.tipo == "q" and r.causal.linha == 3


def test_tipo_suspeito_sozinho_e_a_causa_quando_nao_ha_mais_nada():
    # o caso do `0 == 't'`: a resposta difere, o ramo e igual, nenhuma outra divergencia no rastro
    ref = [ev(1, 1, 3, "q", "x == 't'", {"t": "bool", "r": "true"})]
    alvo = [ev(1, 1, 3, "q", "x == 't'", {"t": "bool", "r": "false"})]
    r = classifica(ref, alvo, list(ref), OK, RUIM, politica=Politica(tipos_suspeitos=frozenset({"q"})))
    assert r.veredito == "DIVERGE-CAUSAL" and r.causal.linha == 3 and r.suspeitas and r.causal in r.suspeitas


def test_aviso_informativo_vem_da_politica():
    d = Divergencia(0, 0, "a.x", 1, "w", "deprecated", None, None, "so_alvo")
    assert Politica().comportamental(d) is True
    assert Politica(avisos_informativos=frozenset({"deprecated"})).comportamental(d) is False


def test_o_nucleo_nao_importa_nada_do_projeto():
    # o que faz o nucleo reutilizavel: nenhum import de regressao.rastro/nucleo/php/laravel/... so de regressao.dataflow
    import ast
    from pathlib import Path
    pasta = Path(__file__).resolve().parent.parent / "dataflow"
    for arq in pasta.glob("*.py"):
        for no in ast.walk(ast.parse(arq.read_text(encoding="utf-8"))):
            modulos = [no.module] if isinstance(no, ast.ImportFrom) and no.module else                       [a.name for a in no.names] if isinstance(no, ast.Import) else []
            for m in modulos:
                assert not m.startswith("regressao.") or m.startswith("regressao.dataflow"), f"{arq.name} importa {m}"


def test_resposta_igual_com_excecao_diferente_avisa_que_a_igualdade_nao_prova_nada():
    # as duas terminam na mesma pagina de erro generica, mas so o alvo lancou excecao: continua RECONVERGENTE, com sintoma e nota
    ref = [ev(1, 1, 3, "a", "x", v(1))]
    alvo = [ev(1, 1, 3, "a", "x", v(1)), ev(2, 2, 4, "e", "excecao_app", {"t": "excecao", "r": "TypeError: x", "h": "hx"})]
    r = classifica(ref, alvo, list(ref), OK, OK)
    assert r.veredito == "DIVERGE-RECONVERGENTE" and r.sintoma is not None and "igualdade nao prova" in r.nota
