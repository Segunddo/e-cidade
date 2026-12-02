"""O que muda de um projeto PHP para outro no rastreio diferencial: um `Projeto`.

O NUCLEO (`regressao/dataflow`) nao sabe nada de projeto. Esta camada junta o que o executor/servidor precisam saber do projeto em
teste: a politica (o que e volatil e o que e infraestrutura), como se obtem uma sessao (ou que nao ha sessao) e onde a aplicacao grava o
log de excecoes que ela mesma trata. Os dois contêineres (referencia e alvo) vem do ambiente (`REGRESSAO_CONTAINER_REF` e
`REGRESSAO_CONTAINER_PHP_NOVO`), e o codigo e o que estiver montado em `/var/www/html` em cada um.

Usar em outro projeto:

    from regressao.rastro import projeto
    projeto.usar(projeto.Projeto(nome="meuapp", politica=Politica(...)))     # sem sessao, sem log proprio
"""
from dataclasses import dataclass
from typing import Callable

from regressao.dataflow import Politica


@dataclass(frozen=True)
class Projeto:
    nome: str
    politica: Politica = Politica()
    cookie_sessao: str | None = None                  # nome do cookie de sessao enviado em cada requisicao (None: sem cookie)
    nova_sessao: Callable[[], str] | None = None      # devolve o SID de uma sessao pronta; None: o projeto nao usa sessao
    log_app: str | None = None                        # arquivo de log onde a aplicacao grava as excecoes que ela mesma trata


_ATUAL: Projeto | None = None


def _ecidade() -> Projeto:
    from regressao.rastro import executor
    from regressao.rastro.politica import ECIDADE
    return Projeto(nome="e-cidade", politica=ECIDADE, cookie_sessao="ECIDADEWINDOWMAIN",
                   nova_sessao=executor.sessao_ecidade, log_app="/var/www/html/extension/log/error.log")


def atual() -> Projeto:
    """O projeto em teste. Sem `usar(...)`, e o e-Cidade (o comportamento de sempre)."""
    global _ATUAL
    if _ATUAL is None:
        _ATUAL = _ecidade()
    return _ATUAL


def carrega(spec: str) -> Projeto:
    """`modulo.importavel:NOME` -> o `Projeto` chamado NOME dentro do modulo (a opcao `--projeto` da linha de comando)."""
    import importlib
    modulo, _, nome = spec.partition(":")
    if not modulo or not nome:
        raise ValueError(f"--projeto espera `modulo:NOME`, recebeu {spec!r}")
    valor = getattr(importlib.import_module(modulo), nome)
    if not isinstance(valor, Projeto):
        raise TypeError(f"{spec} nao e um Projeto (e {type(valor).__name__})")
    return valor


def usar(projeto: Projeto | None) -> None:
    """Troca o projeto em teste. `None` volta ao e-Cidade."""
    global _ATUAL
    _ATUAL = projeto
