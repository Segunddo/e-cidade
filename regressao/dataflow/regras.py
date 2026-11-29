"""Regras estaticas como plugins: o que a execucao nao mostra, a leitura do codigo mostra.

O rastro so ve o que muda o fluxo. Uma comparacao que passa a dar outro resultado sem mudar o ramo, ou uma chamada que so
quebra numa versao futura, nao deixam divergencia nenhuma. Cada `Regra` olha os arquivos (sem executar nada) e devolve `Achado`s
no mesmo formato, para que quem migra de versao acrescente as proprias regras sem tocar no resto.

Uma regra e so uma funcao `arquivos -> [Achado]`: pode ser Python puro, ou chamar um analisador externo (no e-Cidade, o
`php-parser`). O registro cuida de nome unico, ordem estavel e resumo.
"""
from collections import Counter
from dataclasses import dataclass
from typing import Callable

GRAVIDADES = ("alta", "media", "baixa")


@dataclass(frozen=True)
class Achado:
    arquivo: str
    linha: int
    regra: str
    texto: str            # o que foi achado, em uma linha (ex.: a expressao)
    gravidade: str        # alta | media | baixa: quanto a regra acredita que o resultado muda de verdade
    evidencia: str = ""   # por que acredita (ex.: "inteiro chega a comparacao")


@dataclass(frozen=True)
class Regra:
    nome: str
    descricao: str
    gravidade: str                                    # gravidade padrao dos achados da regra
    executa: Callable[[list[str]], list[Achado]]


class Registro:
    def __init__(self) -> None:
        self._regras: dict[str, Regra] = {}

    def registra(self, regra: Regra) -> Regra:
        if regra.nome in self._regras:
            raise ValueError(f"regra ja registrada: {regra.nome!r}")
        self._regras[regra.nome] = regra
        return regra

    def lista(self) -> list[Regra]:
        return list(self._regras.values())

    def roda(self, arquivos: list[str], nomes: list[str] | None = None) -> list[Achado]:
        """Achados das regras pedidas (todas se `nomes` for None), na ordem de registro e, dentro de cada regra, por arquivo e linha."""
        desconhecidas = [n for n in (nomes or []) if n not in self._regras]
        if desconhecidas:
            raise KeyError(f"regra desconhecida: {desconhecidas}; existentes: {sorted(self._regras)}")
        saida: list[Achado] = []
        for r in (self._regras[n] for n in nomes) if nomes else self._regras.values():
            saida += sorted(r.executa(arquivos), key=lambda a: (a.arquivo, a.linha))
        return saida

    @staticmethod
    def resumo(achados: list[Achado]) -> dict:
        return {"total": len(achados),
                "por_regra": dict(Counter(a.regra for a in achados)),
                "por_gravidade": dict(Counter(a.gravidade for a in achados))}
