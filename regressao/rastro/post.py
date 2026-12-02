"""Rastreio de POST: a mesma analise (alinhar, achar a causa) sobre os POSTs do catalogo da bateria (`php/catalogo_posts.tsv`).

Um POST grava no banco, entao cada execucao precisa partir do mesmo estado: snapshot das tabelas do caso uma vez, e restauracao
depois de CADA requisicao (ref, ref de novo para separar o ruido, alvo). O snapshot/restore e o de `scratchpad/escrita_post.py`
(o mesmo da bateria de escrita), reaproveitado sem copia.

RESULTADO FINAL de um POST = a resposta HTTP **mais o SQL de escrita de negocio** que ele emitiu (a bateria de escrita ja decide assim):
um POST que responde igual mas grava coisa diferente (ex.: `0 == ""` deixou de ser true e o campo saiu 0) e defeito. Por isso o SQL
entra no "corpo" que o classificador compara, depois de um marcador.
"""
import importlib.util
import re
import time
from pathlib import Path
from typing import Callable

from regressao.nucleo.banco import com_log_statement
from regressao.php.posts import PostCaso
from regressao.rastro import executor
from regressao.rastro.classifica import Resultado, classifica
from regressao.rastro.evento import le_rastro

RAIZ = Path(__file__).resolve().parents[2]
_cache: dict = {}
MARCADOR = b"\n@@ESCRITAS-DE-NEGOCIO@@\n"
# Mesmos filtros de scratchpad/escrita_post.py: so escrita (insert/update/delete) e fora da infraestrutura (auditoria, sessao, relogio).
_ESCRITA = re.compile(rb"^\s*(insert|update|delete)\b", re.I)
_INFRA = re.compile(rb"\b(db_acount\w*|db_usuariosonline|db_logsacessa|db_menu\w*|db_sessao\w*)\b", re.I)


def _escrita():
    """Modulo `scratchpad/escrita_post.py` (snapshot, restaurar, sh...), carregado uma vez."""
    if "m" not in _cache:
        spec = importlib.util.spec_from_file_location("escrita_post", RAIZ / "scratchpad" / "escrita_post.py")
        m = importlib.util.module_from_spec(spec)
        spec.loader.exec_module(m)
        _cache["m"] = m
    return _cache["m"]


def escritas_de_negocio(e, desde: int) -> list[bytes]:
    """SQL de escrita de negocio emitido depois da linha `desde` do log do banco (normalizado como na bateria de escrita)."""
    return [s for s in (e.norm(x) for x in e.capturar(desde)) if _ESCRITA.match(s) and not _INFRA.search(s)]


def com_escritas(corpo: bytes, escritas: list[bytes]) -> bytes:
    return corpo + MARCADOR + b"\n".join(escritas)


def rastreia_post(sid: str, caso: PostCaso, containers: tuple[str, str], le: Callable[[str, int], list[str]],
                  le_linha: Callable | None = None) -> tuple[Resultado, dict]:
    """Roda o POST do caso no `ref` (duas vezes) e no `novo`, restaurando as tabelas depois de cada uma. Devolve (Resultado, rastros)."""
    ref, novo = containers
    e = _escrita()
    snap = e.snapshot(list(caso.tabelas))
    exec_ = []
    try:
        with com_log_statement():
            for cont, rotulo in ((ref, "r74a"), (ref, "r74b"), (novo, "r85")):
                antes = e.linhas_log()
                try:
                    x = executor.roda_requisicao(sid, caso.tela, f"{rotulo}_{caso.tela}", cont, post=caso.campos)
                    time.sleep(1)                       # o log do Postgres chega com um pequeno atraso
                    exec_.append((x, escritas_de_negocio(e, antes)))
                finally:
                    e.restaurar(list(caso.tabelas), snap)
    finally:
        for t in caso.tabelas:
            e.sh(f'{e.cmd_banco()} -c "DROP TABLE IF EXISTS {e.copia(t)}"')
    (a, ea), (b, eb), (n, en) = exec_
    r = classifica(le_rastro(a.rastro), le_rastro(n.rastro), le_rastro(b.rastro),
                   (a.status, com_escritas(a.corpo, ea)), (n.status, com_escritas(n.corpo, en)), le=le, le_linha=le_linha)
    return r, {"ref74": a.rastro, "ref74_2": b.rastro, "alvo85": n.rastro}
