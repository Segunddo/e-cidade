"""Regras estaticas do e-Cidade, registradas no registro generico (`regressao/dataflow/regras.py`).

Acrescentar uma regra para a proxima migracao = escrever uma funcao `arquivos -> [Achado]` e chamar `REGISTRO.registra(Regra(...))`.
"""
from regressao.dataflow.regras import Achado, Regra, Registro
from regressao.rastro import estatica

REGISTRO = Registro()


def _resultado_false(arquivos: list[str]) -> list[Achado]:
    """Uso de resultado de consulta/arquivo que pode ser `false` sem checagem: no PHP 8 vira TypeError (o 7.4 so avisava)."""
    bruto = estatica.candidatos(arquivos)
    return [Achado(arq, c["linha"], "resultado-false-sem-checagem", f"{c['funcao']}({c['variavel']})", "media", c.get("origem", ""))
            for arq, cs in bruto.items() for c in cs]


def _comparacao_frouxa(arquivos: list[str]) -> list[Achado]:
    """`==`/`!=`/switch entre literal (texto, '' ou 0) e outra expressao: o PHP 8 mudou o resultado quando um lado e inteiro e o
    outro texto nao numerico (`0 == 't'`). Sem aviso e sem excecao: nao deixa divergencia no rastro. Gravidade alta se um inteiro
    possivelmente zero chega a comparacao no mesmo escopo."""
    bruto = estatica.comparacoes(arquivos)
    return [Achado(arq, c["linha"], "comparacao-frouxa", c["expressao"], "alta" if c.get("evidencia") == "inteiro" else "media",
                   c.get("evidencia", ""))
            for arq, cs in bruto.items() for c in cs]


REGISTRO.registra(Regra("resultado-false-sem-checagem",
                        "pg_*/fopen/... sobre resultado que pode ser false, sem checagem (TypeError no PHP 8)", "media", _resultado_false))
REGISTRO.registra(Regra("comparacao-frouxa",
                        "comparacao com literal cujo resultado mudou no PHP 8 (0 == 't', 0 == '', strlen($x) != '')", "alta", _comparacao_frouxa))


def descricao_das_regras() -> str:
    return "\n".join(f"{r.nome:32} [{r.gravidade}] {r.descricao}" for r in REGISTRO.lista())


def escreve_achados(achados: list[Achado], destino) -> None:
    """TSV uniforme para qualquer regra (a mesma forma, para quem acrescentar uma regra nova nao mexer no resto)."""
    lim = lambda s: str(s).replace("\t", " ").replace("\n", " ")
    linhas = ["regra\tgravidade\tarquivo\tlinha\ttexto\tevidencia"]
    linhas += [f"{a.regra}\t{a.gravidade}\t{a.arquivo}\t{a.linha}\t{lim(a.texto)}\t{lim(a.evidencia)}" for a in achados]
    destino.write_text("\n".join(linhas) + "\n", encoding="utf-8")
