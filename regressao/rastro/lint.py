"""Lint de sintaxe (`php -l`) da arvore inteira ou so dos arquivos que o PR muda, com lista de arquivos aceitos.

Por que existe: nenhuma bateria enxerga um arquivo que nao compila no 8.5 e que nenhuma tela medida inclui. O `php -l` do 8.5 achou 6 arquivos que o 7.4
aceita (`$x{0}`, nome de namespace com espaco). Aqui o lint vira teste: um arquivo que falha e nao esta em `baseline/lint-aceitos.tsv` faz sair 1.

LIMITES: so sintaxe (nao pega o que quebra em tempo de execucao). `php -l` roda UM arquivo por vez no 7.4 (varios argumentos so a partir do 8.x),
por isso aqui e sempre um processo por arquivo, em paralelo.
"""
import csv
import shlex
import subprocess
from concurrent.futures import ThreadPoolExecutor
from dataclasses import dataclass
from pathlib import Path

EXTENSOES = (".php", ".inc", ".class")
PASTAS_IGNORADAS = {"vendor", "node_modules", ".git"}
PASTAS_IGNORADAS_NA_RAIZ = {"tmp"}   # copias instrumentadas do rastreador, nao e codigo do e-Cidade


@dataclass(frozen=True)
class Falha:
    arquivo: str     # relativo a raiz, com /
    mensagem: str


def arquivos_php(raiz: Path) -> list[str]:
    raiz = Path(raiz)
    achados = []
    for p in raiz.rglob("*"):
        rel = p.relative_to(raiz)
        partes = rel.parts
        if not p.is_file() or p.suffix not in EXTENSOES:
            continue
        if PASTAS_IGNORADAS & set(partes[:-1]) or (len(partes) > 1 and partes[0] in PASTAS_IGNORADAS_NA_RAIZ):
            continue
        achados.append(rel.as_posix())
    return sorted(achados)


def arquivos_mudados(repo: Path, base: str, prefixo: str = "ecidade/", cabeca: str = "HEAD") -> list[str]:
    """Arquivos de codigo adicionados ou alterados entre `base` e `cabeca` (relativos a `prefixo`)."""
    saida = subprocess.run(["git", "-c", "safe.directory=*", "-C", str(repo), "diff", "--name-only", "--diff-filter=AM", f"{base}...{cabeca}"],
                           capture_output=True, text=True, check=True).stdout
    return sorted(l[len(prefixo):] for l in saida.splitlines() if l.startswith(prefixo) and l.endswith(EXTENSOES))


def lint_arquivo(php: list[str], caminho: str) -> str | None:
    """None se compila; senao a primeira linha da mensagem do PHP."""
    r = subprocess.run(php + ["-d", "display_errors=1", "-d", "error_reporting=-1", "-l", caminho], capture_output=True, text=True, errors="replace")
    if r.returncode == 0:
        return None
    for linha in (r.stdout + r.stderr).splitlines():
        if "error" in linha.lower() and not linha.startswith("Errors parsing"):
            return linha.replace(caminho, "<arquivo>").strip()
    return "Errors parsing"


def lint(raiz: Path, php: str, arquivos: list[str] | None = None, remoto: str | None = None, paralelo: int = 8) -> list[Falha]:
    """`php`: comando (ex.: `php` ou `docker exec ecidade74_php85 php`); `remoto`: pasta equivalente a `raiz` dentro do contêiner."""
    comando = shlex.split(php)
    raiz = Path(raiz)
    rels = arquivos if arquivos is not None else arquivos_php(raiz)

    def um(rel: str) -> Falha | None:
        caminho = f"{remoto.rstrip('/')}/{rel}" if remoto else str(raiz / rel)
        m = lint_arquivo(comando, caminho)
        return Falha(rel, m) if m else None

    with ThreadPoolExecutor(max_workers=paralelo) as ex:
        return sorted((f for f in ex.map(um, rels) if f), key=lambda f: f.arquivo)


def le_aceitos(tsv: Path) -> set[str]:
    with open(tsv, encoding="utf-8", newline="") as f:
        return {l["arquivo"] for l in csv.DictReader(f, delimiter="\t")}


def fora_dos_aceitos(falhas: list[Falha], aceitos: set[str]) -> list[Falha]:
    return [f for f in falhas if f.arquivo not in aceitos]


def aceitos_que_ja_compilam(falhas: list[Falha], aceitos: set[str], verificados: list[str]) -> list[str]:
    """Aceitos que o lint olhou e que ja nao falham (podem sair da lista). Arquivo nao verificado nao conta."""
    falham = {f.arquivo for f in falhas}
    return sorted(a for a in aceitos if a in set(verificados) and a not in falham)


def tabela(falhas: list[Falha]) -> str:
    linhas = ["| Arquivo | Erro |", "|---|---|"] + [f"| `{f.arquivo}` | {f.mensagem} |" for f in falhas]
    return "\n".join(linhas)
