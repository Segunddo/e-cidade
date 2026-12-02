"""Nucleo generico do rastreio diferencial: alinha dois rastros (referencia x alvo) e acha onde o dado se separou.

Independente de linguagem, framework e ambiente. O que e do projeto entra por `Politica`; quem produz os eventos
(sondas, Xdebug, OpenTelemetry...) e quem cuida da requisicao ficam fora daqui.
"""
from regressao.dataflow.alinha import Divergencia, alinha, alinha_completo, iguais
from regressao.dataflow.classifica import Resultado, cadeia_causal, cadeia_de_nomes, classifica, diferenca_da_resposta
from regressao.dataflow.evento import Evento, le_rastro
from regressao.dataflow.politica import Politica

__all__ = ["Divergencia", "Evento", "Politica", "Resultado", "alinha", "alinha_completo", "cadeia_causal", "cadeia_de_nomes",
           "classifica", "diferenca_da_resposta", "iguais", "le_rastro"]
