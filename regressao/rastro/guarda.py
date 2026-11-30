"""Guarda por ponto: diz, olhando so o codigo, quais comparacoes frouxas do levantamento ainda estao abertas.

Cada ponto do levantamento (`baseline/rastro-comparacoes-conferencia-*.tsv`, veredito CONFIRMADO ou PLAUSIVEL) e uma expressao num arquivo. O
estado vem do codigo atual, sem rodar nada:

- `aberto`     a expressao continua la, sem protecao na mesma linha;
- `protegido`  a expressao continua la, mas a linha a precede de um teste estrito (`=== 0 ||`, `!== 0 &&`, `!== ''` ...);
- `corrigido`  a expressao nao aparece mais no arquivo;
- `sem-arquivo` o arquivo nao existe na arvore lida (nao e aprovacao: e dado que falta).

LIMITE: e leitura de texto, nao execucao. `protegido` e `corrigido` dizem que o texto mudou do jeito esperado, nao que o resultado igual ao do
7.4 foi provado: para isso rode `python -m regressao.rastro expressao` sobre a correcao. Uma expressao reescrita de outro jeito que ainda seja
frouxa volta como `corrigido`.
"""
import csv
import re
import subprocess
from dataclasses import dataclass
from pathlib import Path
from typing import Callable

VEREDITOS_DAS_ISSUES = ("CONFIRMADO", "PLAUSIVEL")
# teste estrito que protege a comparacao frouxa quando aparece antes dela na mesma linha
_PROTECAO = re.compile(r"(===|!==)\s*(0|''|\"\"|null|false)\s*(\|\||&&)|(\bis_int|\bis_string|\bis_numeric)\s*\(")   # `isset` nao protege: o 0 passa (issue #66)


@dataclass(frozen=True)
class Ponto:
    arquivo: str
    linha: int
    expressao: str
    veredito: str


@dataclass(frozen=True)
class Estado:
    ponto: Ponto
    estado: str                    # aberto | protegido | corrigido | sem-arquivo
    linhas: tuple[int, ...] = ()   # onde a expressao ainda aparece


def le_pontos(tsv: Path, vereditos=VEREDITOS_DAS_ISSUES) -> list[Ponto]:
    with open(tsv, encoding="utf-8", newline="") as f:
        return [Ponto(r["arquivo"], int(r["linha"]), r["expressao"], r["veredito"])
                for r in csv.DictReader(f, delimiter="\t") if r["veredito"] in vereditos]


def _regex(expressao: str) -> re.Pattern:
    """A expressao tolerando espacos diferentes entre os simbolos (`$a=='t'` e `$a == 't'` sao o mesmo ponto) e aspas simples ou duplas."""
    partes = []
    for tok in re.findall(r"\$\w+|\w+|'[^']*'|\"[^\"]*\"|!=|==|[^\s\w]", expressao):
        if tok[0] in "'\"" and len(tok) >= 2:
            interno = re.escape(tok[1:-1])
            partes.append(rf"(?:'{interno}'|\"{interno}\")")
        else:
            partes.append(re.escape(tok))
    return re.compile(r"\s*".join(partes))


def avalia_ponto(ponto: Ponto, fonte: str | None) -> Estado:
    if fonte is None:
        return Estado(ponto, "sem-arquivo")
    rx = _regex(ponto.expressao)
    achados = []
    for n, linha in enumerate(fonte.splitlines(), 1):
        m = rx.search(linha)
        if m:
            achados.append((n, bool(_PROTECAO.search(linha[:m.start()]))))
    if not achados:
        return Estado(ponto, "corrigido")
    onde = tuple(n for n, _ in achados)
    return Estado(ponto, "protegido" if all(p for _, p in achados) else "aberto", onde)


def leitor_de_diretorio(raiz: Path) -> Callable[[str], str | None]:
    def ler(arquivo: str) -> str | None:
        p = raiz / arquivo
        return p.read_text(encoding="utf-8", errors="replace") if p.is_file() else None
    return ler


def leitor_de_git(repo: Path, ref: str, prefixo: str = "ecidade/") -> Callable[[str], str | None]:
    """Le o arquivo direto de um commit/branch (ex.: `origin/base-php85`), sem checkout e sem docker."""
    def ler(arquivo: str) -> str | None:
        r = subprocess.run(["git", "-c", "safe.directory=*", "-C", str(repo), "show", f"{ref}:{prefixo}{arquivo}"], capture_output=True)
        return r.stdout.decode("utf-8", "replace") if r.returncode == 0 else None
    return ler


def confere(pontos: list[Ponto], ler: Callable[[str], str | None]) -> list[Estado]:
    cache: dict[str, str | None] = {}
    saida = []
    for p in pontos:
        if p.arquivo not in cache:
            cache[p.arquivo] = ler(p.arquivo)
        saida.append(avalia_ponto(p, cache[p.arquivo]))
    return saida


def resumo(estados: list[Estado]) -> str:
    n = lambda e: sum(1 for x in estados if x.estado == e)
    return f"{len(estados)} pontos | abertos: {n('aberto')} | protegidos: {n('protegido')} | corrigidos: {n('corrigido')} | sem arquivo: {n('sem-arquivo')}"


def tabela(estados: list[Estado]) -> str:
    linhas = ["| Estado | Arquivo | Linha(s) hoje | Expressao |", "|---|---|---|---|"]
    ordem = {"aberto": 0, "sem-arquivo": 1, "protegido": 2, "corrigido": 3}
    for e in sorted(estados, key=lambda x: (ordem[x.estado], x.ponto.arquivo, x.ponto.linha)):
        onde = ",".join(map(str, e.linhas)) or "-"
        linhas.append(f"| {e.estado} | `{e.ponto.arquivo}` | {onde} (levantamento: {e.ponto.linha}) | `{e.ponto.expressao}` |")
    return "\n".join(linhas)
