"""Classificacao de uma tela (7.4 x 8.5): o algoritmo esta em `regressao/dataflow/classifica.py`; aqui so se liga a politica do e-Cidade.

REGRA (do dono do projeto): divergiu no meio mas o resultado final e igual -> correto (RECONVERGENTE, so informativo);
divergiu e o resultado final difere -> defeito (CAUSAL): apontar a PRIMEIRA divergencia que nao reconverge e a cadeia de atribuicoes.
"""
from typing import Callable

from regressao.dataflow.classifica import classifica as _classifica, diferenca_da_resposta as _diferenca
from regressao.dataflow.alinha import Divergencia
from regressao.dataflow.classifica import PROFUNDIDADE_CADEIA, Resultado, cadeia_causal, cadeia_de_nomes  # noqa: F401  (reexportados)
from regressao.dataflow.evento import Evento
from regressao.rastro.politica import AVISOS_INFORMATIVOS, ECIDADE, INFRA  # noqa: F401  (reexportados)


def _politica():
    from regressao.rastro import projeto
    return projeto.atual().politica          # a do projeto em teste (por padrao, a do e-Cidade)


def comportamental(d: Divergencia) -> bool:
    return _politica().comportamental(d)


def e_infra(d: Divergencia) -> bool:
    return _politica().e_infra(d)


def diferenca_da_resposta(resp_ref: tuple[int, bytes], resp_alvo: tuple[int, bytes], max_linhas: int = 6) -> list[str]:
    return _diferenca(resp_ref, resp_alvo, max_linhas, _politica())


def classifica(ref: list[Evento], alvo: list[Evento], ref2: list[Evento], resp_ref: tuple[int, bytes],
               resp_alvo: tuple[int, bytes], le: Callable[[str, int], list[str]] = lambda a, s: [],
               le_linha: Callable[[str, int], list[str]] | None = None, artefato: Callable | None = None) -> Resultado:
    return _classifica(ref, alvo, ref2, resp_ref, resp_alvo, le, le_linha, artefato, _politica())
