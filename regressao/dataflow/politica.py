"""O que muda de um projeto para outro: tudo o mais no nucleo do rastreio diferencial e generico.

`Politica` e a unica porta de entrada do conhecimento do projeto (o que e volatil, o que e infraestrutura, quais avisos nao
mudam comportamento). Sem argumentos ela nao assume nada: nenhuma normalizacao, nenhuma infraestrutura, todo aviso conta.
"""
from dataclasses import dataclass
from typing import Callable


def _identidade(b: bytes) -> bytes:
    return b


@dataclass(frozen=True)
class Politica:
    # Resumo de valor (variavel/retorno) e corpo da resposta: tiram o que muda sozinho a cada execucao (data, id, porta).
    normaliza_valor: Callable[[bytes], bytes] = _identidade
    normaliza_corpo: Callable[[bytes], bytes] = _identidade
    # Divergencia de INICIALIZACAO (autoloader, container, sessao) que quase nunca explica uma diferenca de comportamento:
    # sem sintoma (excecao) nao pode ser apontada como causa. `prefixos_infra` casa o inicio do caminho; `trechos_infra`, qualquer parte.
    prefixos_infra: tuple[str, ...] = ()
    trechos_infra: tuple[str, ...] = ()
    # Nomes de aviso que nao mudam o comportamento (depreciacao, notice): informativos, nunca candidatos a causa.
    avisos_informativos: frozenset[str] = frozenset()
    # Tipos de evento que sao so SUSPEITA (ex.: resultado de uma comparacao): listados sempre, mas so viram causa se nao ha
    # nenhuma divergencia firme (uma comparacao que mudou pode ser consequencia, e nao se sabe sem o fluxo de dados).
    tipos_suspeitos: frozenset[str] = frozenset()
    # Como os dois lados aparecem nos textos (ex.: "7.4" e "8.5").
    rotulo_ref: str = "referencia"
    rotulo_alvo: str = "alvo"

    def e_infra(self, d) -> bool:
        return d.arquivo.startswith(self.prefixos_infra) or any(t in d.arquivo for t in self.trechos_infra)

    def comportamental(self, d) -> bool:
        return not (d.tipo == "w" and d.nome in self.avisos_informativos)
