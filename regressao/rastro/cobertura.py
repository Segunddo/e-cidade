"""Cobertura de linha por requisicao, nos dois runtimes (Xdebug em modo `coverage`), e a diferenca 7.4 x 8.5.

Duas perguntas que as baterias nao respondem:
1. QUANTO do codigo as requisicoes exercitam (linhas executaveis dos arquivos carregados e quantos arquivos nunca foram carregados);
2. a MESMA requisicao executa as MESMAS linhas nos dois runtimes? Linha que roda so num lado e um desvio de caminho (ex.: `0 == 't'`),
   mesmo quando o HTML sai igual.

Como: um `auto_prepend_file` liga `xdebug_start_code_coverage(XDEBUG_CC_UNUSED)` so quando a requisicao traz o cookie `COBERTURA=1` e
grava o resultado num JSON em `/tmp/cobertura` no `shutdown`. O codigo do e-Cidade nao e tocado. Cada linha vale 1 (executada) ou -1
(executavel e nao executada); linha que nao e executavel nao aparece.

LIMITES: so os arquivos que o PHP carregou naquela requisicao entram no denominador (um arquivo nunca incluido so e contado como "nao
carregado", sem as linhas). O Xdebug 7.4 e o 8.5 podem classificar uma linha como executavel de forma diferente (ex.: `else {`, `}`); por isso
a diferenca so olha linhas executaveis NOS DOIS lados. Cobertura de linha nao e cobertura de ramo nem de valor.
"""
import json
import shlex
from pathlib import Path

DIR = "/tmp/cobertura"
PREFIXO = "/var/www/html/"
PREPEND = f"""<?php
if (isset($_COOKIE['COBERTURA']) && function_exists('xdebug_start_code_coverage')) {{
    xdebug_start_code_coverage(XDEBUG_CC_UNUSED);
    register_shutdown_function(function () {{
        $c = xdebug_get_code_coverage();
        xdebug_stop_code_coverage(true);
        $o = [];
        foreach ($c as $arq => $linhas) {{
            if (strpos($arq, '{PREFIXO}') === 0 && strpos($arq, '/vendor/') === false && strpos($arq, '/tmp/') !== 0) {{
                $o[substr($arq, strlen('{PREFIXO}'))] = $linhas;
            }}
        }}
        @file_put_contents('{DIR}/c.' . uniqid('', true) . '.json', json_encode($o));
    }});
}}
"""
CONF_COBERTURA = f"xdebug.mode=coverage\nauto_prepend_file={DIR}/prepend.php\n"

Cobertura = dict[str, dict[int, int]]   # arquivo -> {linha: 1 executada | -1 nao executada}


def le_json(texto: str) -> Cobertura:
    """Um JSON gravado pelo prepend -> {arquivo: {linha: 1|-1}} (chaves de linha viram int)."""
    return {arq: {int(l): int(v) for l, v in linhas.items()} for arq, linhas in json.loads(texto).items()}


def junta(*coberturas: Cobertura) -> Cobertura:
    """Une varias requisicoes: uma linha executada em qualquer uma conta como executada."""
    r: Cobertura = {}
    for c in coberturas:
        for arq, linhas in c.items():
            alvo = r.setdefault(arq, {})
            for l, v in linhas.items():
                alvo[l] = max(alvo.get(l, -1), v)
    return r


def totais(c: Cobertura) -> dict:
    exec_ = sum(1 for ls in c.values() for v in ls.values() if v == 1)
    total = sum(len(ls) for ls in c.values())
    return {"arquivos": len(c), "executaveis": total, "executadas": exec_, "pct": round(100 * exec_ / total, 1) if total else 0.0}


def diferenca(ref: Cobertura, novo: Cobertura) -> dict:
    """Linhas executaveis NOS DOIS lados que rodaram so no 7.4 (`so_ref`) ou so no 8.5 (`so_novo`), e arquivos carregados so de um lado."""
    so_ref: dict[str, list[int]] = {}
    so_novo: dict[str, list[int]] = {}
    for arq in sorted(set(ref) & set(novo)):
        for l in sorted(set(ref[arq]) & set(novo[arq])):
            a, b = ref[arq][l], novo[arq][l]
            if a == 1 and b == -1:
                so_ref.setdefault(arq, []).append(l)
            elif a == -1 and b == 1:
                so_novo.setdefault(arq, []).append(l)
    return {"so_ref": so_ref, "so_novo": so_novo,
            "arquivos_so_ref": sorted(set(ref) - set(novo)), "arquivos_so_novo": sorted(set(novo) - set(ref))}


def nao_carregados(c: Cobertura, arvore: list[str]) -> list[str]:
    """Arquivos da arvore (relativos) que nenhuma requisicao carregou."""
    return sorted(set(arvore) - set(c))


def relatorio(ref: Cobertura, novo: Cobertura, arvore: list[str], telas: list[str]) -> str:
    tr, tn = totais(ref), totais(novo)
    d = diferenca(ref, novo)
    n_ref = sum(len(v) for v in d["so_ref"].values())
    n_novo = sum(len(v) for v in d["so_novo"].values())
    unido = junta(ref, novo)
    nc = nao_carregados(unido, arvore)
    L = ["# Cobertura de linha e caminho 7.4 x 8.5", "",
         f"Requisicoes: {len(telas)}. Arvore: {len(arvore)} arquivos de codigo.", "",
         "| | arquivos carregados | linhas executaveis | executadas | % |", "|---|---|---|---|---|",
         f"| 7.4 | {tr['arquivos']} | {tr['executaveis']} | {tr['executadas']} | {tr['pct']} |",
         f"| 8.5 | {tn['arquivos']} | {tn['executaveis']} | {tn['executadas']} | {tn['pct']} |", "",
         f"**Arquivos que nenhuma requisicao carregou:** {len(nc)} de {len(arvore)} ({round(100 * len(nc) / len(arvore), 1) if arvore else 0}%). "
         "Para esses nao ha nem linha: o codigo esta fora de qualquer medicao.", "",
         f"## Caminho diferente entre os runtimes ({n_ref} linhas so no 7.4, {n_novo} so no 8.5)", ""]
    if not (n_ref or n_novo or d["arquivos_so_ref"] or d["arquivos_so_novo"]):
        L.append("Nenhuma: as mesmas linhas executaveis rodaram nos dois.")
    for titulo, dados in (("So no 7.4 (o 8.5 nao executou)", d["so_ref"]), ("So no 8.5 (o 7.4 nao executou)", d["so_novo"])):
        if dados:
            L += [f"### {titulo}", ""] + [f"- `{a}`: {', '.join(map(str, ls[:30]))}{' ...' if len(ls) > 30 else ''}" for a, ls in dados.items()] + [""]
    for titulo, lista in (("Arquivos carregados so no 7.4", d["arquivos_so_ref"]), ("Arquivos carregados so no 8.5", d["arquivos_so_novo"])):
        if lista:
            L += [f"### {titulo}", ""] + [f"- `{a}`" for a in lista] + [""]
    L += ["## Limites", "",
          "- So linha: nao e ramo nem valor. So os arquivos carregados entram no denominador.",
          "- A diferenca olha so linhas executaveis nos dois lados (o Xdebug de cada versao pode classificar uma linha de forma diferente).",
          "- Mede as requisicoes listadas; telas que dependem de dados que o banco nao tem ficam com poucas linhas."]
    return "\n".join(L) + "\n"


def grava_json(c: Cobertura, destino: Path) -> None:
    destino.write_text(json.dumps({a: {str(l): v for l, v in ls.items()} for a, ls in c.items()}), encoding="utf-8")


# --- execucao nos contêineres (precisa de Docker; nao entra nos testes) ---

def prepara(container: str) -> None:
    from regressao.nucleo.banco import _docker
    import tempfile
    with tempfile.TemporaryFile() as f:
        f.write(PREPEND.encode())
        f.seek(0)
        _docker(["exec", "-i", "-u", "root", container, "sh", "-c",
                 f"mkdir -p {DIR} && chmod 777 {DIR} && rm -f {DIR}/c.*.json && cat > {DIR}/prepend.php && chmod 644 {DIR}/prepend.php"], 60, stdin=f)


def coleta_requisicao(sid: str, tela: str, container: str) -> Cobertura:
    from regressao.nucleo.banco import _docker
    from regressao.rastro import executor
    executor._restaura(sid)
    _docker(["exec", container, "sh", "-c", f"rm -f {DIR}/c.*.json; curl -s -m 90 -o /dev/null -b 'ECIDADEWINDOWMAIN={sid}; COBERTURA=1' "
             f"{shlex.quote('http://localhost/' + tela)}"], 120)
    saida = _docker(["exec", container, "sh", "-c", f"cat {DIR}/c.*.json 2>/dev/null; rm -f {DIR}/c.*.json; true"], 60).decode("utf-8", "replace")
    partes = [le_json(p) for p in saida.replace("}{", "}\n{").splitlines() if p.strip().startswith("{")]
    return junta(*partes) if partes else {}
