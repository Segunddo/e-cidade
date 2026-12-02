"""Executor: faz UMA requisicao num contêiner (arvore normal na porta 80 ou instrumentada na 8091) e devolve
status, corpo e o rastro daquela requisicao.

SESSAO: usa login proprio e um backup PROPRIO (`/tmp/_sess_rastro.bak`); nunca toca em `/tmp/_sess.bak`, que e da
bateria e pertence a outra sessao. A requisicao consome/reescreve a sessao, entao ela e restaurada antes de cada uma.

RASTRO: o rt.php grava `/tmp/rastro/<id>.jsonl`. Excecoes que o proprio e-Cidade trata (pagina "Erro interno") nao passam
pelo rt.php; elas ficam em `extension/log/error.log` (arquivo unico, compartilhado pelos dois contêineres), entao as linhas
NOVAS desse log, de cada requisicao, viram eventos `e` no fim do rastro.
"""
import hashlib
import json
import re
import shlex
from dataclasses import dataclass, field

from regressao.nucleo.ambiente import containers_do_ambiente
from regressao.nucleo.banco import _docker
from regressao.nucleo.normaliza import normaliza
from regressao.php import telas as T
from regressao.rastro.servidor import PORTA

LOG_APP = "/var/www/html/extension/log/error.log"
TIMEOUT = 120
_EXC = re.compile(r"^\[[\d\- :]+\] \w+: (?:E_\w+ - )?Uncaught exception '(\w+)' with message '(.*)' in (\S+) on line (\d+)", re.S)


@dataclass
class Execucao:
    status: int
    corpo: bytes
    rastro: list = field(default_factory=list)   # linhas JSON (rt.php + eventos do log da aplicacao)


def backup_da_sessao(sid: str) -> str:
    """Um backup POR SID (nunca o `/tmp/_sess.bak` da bateria): duas execucoes simultaneas nao se atropelam."""
    return f"/tmp/_sess_rastro_{sid}.bak"


def nova_sessao() -> str:
    """SID de uma sessao pronta, do jeito do projeto em teste (`projeto.atual()`); "" quando o projeto nao usa sessao."""
    from regressao.rastro import projeto
    p = projeto.atual()
    return p.nova_sessao() if p.nova_sessao else ""


def sessao_ecidade() -> str:
    """Login proprio + backup proprio no e-Cidade. Devolve o SID."""
    sid = T.login_http()
    ref = containers_do_ambiente().ref
    _docker(["exec", "-u", "root", ref, "sh", "-c", f"cp /var/lib/php/sessions/sess_{sid} {backup_da_sessao(sid)}"], 30)
    return sid


def _restaura(sid: str) -> None:
    if not sid:
        return                                  # projeto sem sessao
    sess = f"/var/lib/php/sessions/sess_{sid}"
    _docker(["exec", "-u", "root", containers_do_ambiente().ref, "sh", "-c",
             f"cp {backup_da_sessao(sid)} {sess}; chown www-data:www-data {sess}"], 30)


def _log_da_aplicacao() -> str | None:
    from regressao.rastro import projeto
    return projeto.atual().log_app


def _linhas_do_log(container: str) -> int:
    log = _log_da_aplicacao()
    if not log:
        return 0
    try:
        return int(_docker(["exec", container, "sh", "-c", f"wc -l < {log} 2>/dev/null || echo 0"], 20).decode().strip() or 0)
    except ValueError:
        return 0


def eventos_do_log_da_aplicacao(texto: str, base_seq: int = 10**9) -> list[str]:
    """Blocos `[data] ERROR: ... Uncaught exception 'X' with message 'M' in arq on line N` -> eventos `e`."""
    saida = []
    for i, bloco in enumerate(re.split(r"(?m)^(?=\[\d{4}-\d\d-\d\d [\d:]+\] )", texto)):
        m = _EXC.match(bloco.strip().split("\n#")[0])
        if not m:
            continue
        tipo, msg, arq, lin = m.groups()
        r = f"{tipo}: {msg}"[:300]
        saida.append(json.dumps({"s": base_seq + i, "p": 0, "f": arq, "l": int(lin), "k": "e", "n": "excecao_app",
                                 "v": {"t": "excecao", "r": r, "h": hashlib.md5(r.encode("utf-8", "replace")).hexdigest()}},
                                ensure_ascii=False))
    return saida


def id_do_rastro(prefixo: str, tela: str) -> str:
    """Id do rastro para o cabecalho `X-Rastro-Id`. O rt.php so liga com `[A-Za-z0-9_.-]{1,80}`: uma tela com query string
    (`tela.php?aut=0`) tem `?`, `=` e `&`, que desligariam o rastro em silencio. O resto vira `_` e um hash curto evita colisao ao cortar."""
    bruto = f"{prefixo}_{tela}"
    limpo = re.sub(r"[^A-Za-z0-9_.-]", "_", bruto)
    if limpo == bruto and len(bruto) <= 80:
        return bruto
    return limpo[:68] + "_" + hashlib.md5(bruto.encode("utf-8", "replace")).hexdigest()[:11]


def comando_curl(url: str, sid: str, id_rastro: str, post: str | None, instrumentado: bool) -> str:
    """Comando `curl` da requisicao. `post` (campos `a=1&b=2`; varios POSTs seguidos na MESMA sessao separados por `|||`, como em
    `scratchpad/escrita_post.py`): so a ULTIMA parte leva o cabecalho do rastro (o rt.php recomeca o arquivo a cada requisicao)."""
    from regressao.rastro import projeto
    cookie = projeto.atual().cookie_sessao
    base = f"curl -s -m 60 -b '{cookie}={sid}'" if cookie and sid else "curl -s -m 60"
    cab = f"-H {shlex.quote('X-Rastro-Id: ' + id_rastro)} " if instrumentado else ""
    fim = f"-w '\n@@%{{http_code}}' {shlex.quote(url)} | head -c 5000000"
    if post is None:
        return f"{base} {cab}{fim}"
    partes = post.split("|||")
    previas = "".join(f"{base} -X POST --data {shlex.quote(p)} -o /dev/null {shlex.quote(url)} ; " for p in partes[:-1])
    return f"{previas}{base} {cab}-X POST --data {shlex.quote(partes[-1])} {fim}"


def roda_requisicao(sid: str, tela: str, id_rastro: str, container: str, instrumentado: bool = True,
                    post: str | None = None) -> Execucao:
    _restaura(sid)
    antes = _linhas_do_log(container)
    url = f"http://localhost:{PORTA}/{tela}" if instrumentado else f"http://localhost/{tela}"
    saida = _docker(["exec", container, "sh", "-c", comando_curl(url, sid, id_rastro, post, instrumentado)], TIMEOUT)
    i = saida.rfind(b"\n@@")
    status, corpo = (int(saida[i + 3:]) if i >= 0 and saida[i + 3:].strip().isdigit() else 0), (saida[:i] if i >= 0 else saida)
    rastro: list[str] = []
    if instrumentado:
        bruto = _docker(["exec", container, "sh", "-c", f"cat /tmp/rastro/{id_rastro}.jsonl 2>/dev/null; rm -f /tmp/rastro/{id_rastro}.jsonl; true"], 120).decode("utf-8", "replace")
        rastro = [l for l in bruto.splitlines() if l.strip()]
    log = _log_da_aplicacao()
    novo = (_docker(["exec", container, "sh", "-c", f"tail -n +{antes + 1} {log} 2>/dev/null | head -c 200000; true"], 30).decode("utf-8", "replace")
            if log else "")
    return Execucao(status, corpo, rastro + eventos_do_log_da_aplicacao(novo))


def corpo_normalizado(corpo: bytes) -> bytes:
    """Mesma normalizacao da bateria; a pagina de erro carrega a porta do vhost, que nao e diferenca de comportamento."""
    return normaliza(corpo.replace(f"localhost:{PORTA}".encode(), b"localhost"))
