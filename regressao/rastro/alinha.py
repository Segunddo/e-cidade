"""Alinhamento de rastros 7.4 x 8.5: o algoritmo esta em `regressao/dataflow/alinha.py`; aqui so se liga a politica do e-Cidade."""
from regressao.dataflow.alinha import LIMITE_RESUMO, Divergencia  # noqa: F401  (reexportados)
from regressao.dataflow.alinha import alinha as _alinha, alinha_completo as _alinha_completo, iguais as _iguais
from regressao.dataflow.evento import Evento
from regressao.rastro.politica import ECIDADE


def iguais(a: Evento, b: Evento) -> bool:
    return _iguais(a, b, ECIDADE)


def alinha_completo(ref: list[Evento], alvo: list[Evento]):
    return _alinha_completo(ref, alvo, ECIDADE)


def alinha(ref: list[Evento], alvo: list[Evento]) -> list[Divergencia]:
    return _alinha(ref, alvo, ECIDADE)
