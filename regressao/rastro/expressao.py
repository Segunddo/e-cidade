"""Confirmacao por execucao da EXPRESSAO de uma comparacao frouxa, sem precisar que a tela chegue na linha.

Algumas comparacoes ficam em telas que exigem estado (debitos, matriculas) que o banco de teste nao tem. Aqui a mesma expressao roda nos dois
runtimes com valores candidatos (`0`, `'0'`, `''`, `null`, `'t'`, `'abc'`...) e o resultado mostra COM QUE VALOR ela se comporta diferente.
Isto prova a semantica da expressao, **nao** que a tela chega la: quem diz se o valor ocorre nos dados reais e quem conhece o dado.
"""
import json
import re

from regressao.nucleo.banco import _docker

CANDIDATOS = ["0", "'0'", "''", "null", "'t'", "'abc'", "' '", "1", "'1'", "false", "true", "'0.0'", "'1abc'"]


def variaveis(expr: str) -> list[str]:
    """Variaveis simples da expressao (sem `$this`), na ordem em que aparecem e sem repeticao."""
    achadas = re.findall(r"\$([A-Za-z_]\w*)", expr)
    return [v for v in dict.fromkeys(achadas) if v != "this"]


def script_php(itens: list[dict]) -> str:
    """Script PHP que avalia cada expressao com cada valor candidato, uma variavel de cada vez (as outras valem `1`).

    SEGURANCA: o `eval` do script gerado executa SO as expressoes de comparacao extraidas do proprio codigo-fonte do e-Cidade pelo detector
    estatico (arquivo versionado no repositorio), dentro do contêiner de teste e sem rede nem entrada externa. Nunca recebe texto digitado."""
    json_itens = json.dumps(itens, ensure_ascii=False)
    candidatos = ", ".join(CANDIDATOS)
    return (
        "<?php\nerror_reporting(0);\n"
        f"$itens = json_decode(<<<'JSON'\n{json_itens}\nJSON\n, true);\n"
        f"$cand = array({candidatos});\n"
        "$rot = array('0','\\'0\\'','\\'\\'','null','\\'t\\'','\\'abc\\'','\\' \\'','1','\\'1\\'','false','true','\\'0.0\\'','\\'1abc\\'');\n"
        "$saida = array();\n"
        "foreach ($itens as $it) {\n"
        "  foreach ($it['vars'] as $var) {\n"
        "    foreach ($cand as $i => $valor) {\n"
        "      $vars = array();\n"
        "      foreach ($it['vars'] as $o) { $vars[$o] = 1; }\n"
        "      $vars[$var] = $valor;\n"
        "      try { $r = (function () use ($vars, $it) { extract($vars); return eval('return (' . $it['expr'] . ');'); })(); }\n"
        "      catch (\\Throwable $e) { $r = 'EXC:' . get_class($e); }\n"
        "      $saida[] = array('id' => $it['id'], 'var' => $var, 'valor' => $rot[$i], 'r' => is_bool($r) || is_string($r) ? $r : (is_scalar($r) ? $r : gettype($r)));\n"
        "    }\n"
        "  }\n"
        "}\n"
        "echo json_encode($saida);\n"
    )


def _arquivo_temporario(texto: str):
    """Arquivo temporario com o script, para `docker exec -i`."""
    import tempfile
    f = tempfile.TemporaryFile()
    f.write(texto.encode("utf-8"))
    f.seek(0)
    return f


def _roda(container: str, itens: list[dict]) -> list[dict]:
    saida = _docker(["exec", "-i", container, "php"], 120, stdin=_arquivo_temporario(script_php(itens))).decode("utf-8", "replace")
    inicio = saida.find("[")
    return json.loads(saida[inicio:]) if inicio >= 0 else []


def compara(ref: list[dict], novo: list[dict]) -> dict[str, list[tuple]]:
    """{id: [(variavel, valor, resultado no 7.4, resultado no 8.5)]} so onde o resultado difere."""
    chave = lambda x: (x["id"], x["var"], x["valor"])
    n = {chave(x): x["r"] for x in novo}
    saida: dict[str, list[tuple]] = {}
    for x in ref:
        k = chave(x)
        if k in n and n[k] != x["r"]:
            saida.setdefault(x["id"], []).append((x["var"], x["valor"], x["r"], n[k]))
    return saida


def confirma(itens: list[dict], containers) -> dict[str, list[tuple]]:
    """Roda `itens` ({id, expr, vars}) no 7.4 e no 8.5 e devolve o que muda."""
    return compara(_roda(containers.ref, itens), _roda(containers.php_novo, itens))


def relatorio_do_levantamento(tsv, containers) -> str:
    """Markdown: para cada ponto CONFIRMADO/PLAUSIVEL do levantamento estatico (`rastro-comparacoes-conferencia-*.tsv`), com que valor a
    expressao muda de resultado entre o 7.4 e o 8.5, ao lado do efeito lido no codigo."""
    import csv
    from pathlib import Path
    rows = [r for r in csv.DictReader(open(Path(tsv), encoding="utf-8"), delimiter="\t") if r["veredito"] in ("CONFIRMADO", "PLAUSIVEL")]
    itens, meta = [], {}
    for i, r in enumerate(rows):
        e = r["expressao"].strip().lstrip("@")
        vs = variaveis(e)
        if vs:
            itens.append({"id": f"p{i}", "expr": e, "vars": vs})
            meta[f"p{i}"] = r
    res = confirma(itens, containers)
    L = ["# Comparacoes frouxas: a expressao executada nos dois runtimes", "",
         "Cada expressao do levantamento estatico foi avaliada no PHP 7.4 e no 8.5 com valores candidatos (uma variavel de cada vez; as outras valem `1`). "
         "A coluna *muda com* mostra com que valor o resultado difere (`valor: resultado no 7.4 -> resultado no 8.5`). Isto prova a semantica da expressao; "
         "**nao** prova que a tela chega ali nem que o valor ocorre nos dados reais: o *efeito* e a leitura do codigo.", "",
         "| Ponto | Expressao | Muda com | Efeito (leitura do codigo) |", "|---|---|---|---|"]
    for k, r in meta.items():
        muda = res.get(k, [])
        txt = "; ".join(f"`${v}` = {valor}: {_fmt(a)} -> {_fmt(b)}" for v, valor, a, b in muda) or "nenhum valor candidato muda o resultado"
        L.append(f"| `{r['arquivo']}:{r['linha']}` | `{r['expressao'].replace('|', '/')}` | {txt} | {r['efeito'].replace('|', '/')[:200]} |")
    return "\n".join(L) + "\n"


def _fmt(v) -> str:
    return {True: "true", False: "false"}.get(v, str(v))
