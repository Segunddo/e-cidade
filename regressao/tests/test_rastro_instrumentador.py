"""regressao/rastro/php/instrumentador.php: emenda de sondas sem mudar o comportamento (roda nos contêineres reais)."""
import io
import json
import re
import tarfile
import tempfile
from pathlib import Path

import pytest

from regressao.nucleo.ambiente import containers_do_ambiente
from regressao.nucleo.banco import _docker

AQUI = Path(__file__).resolve().parent
FIXTURES = AQUI / "fixtures" / "rastro"
PHP_DIR = AQUI.parent / "rastro" / "php"
FUNCOES = AQUI.parent / "rastro" / "funcoes.txt"
BASE = "/tmp/rastro_t"
PAR = re.compile(rb" /\*R\*/.*? /\*R\*/", re.DOTALL)   # o espaco inicial faz parte do marcador
ISO = b"<?php\n$s = 'a\xe7\xe3o';\n$n = strlen($s);\necho $n, \"\\n\";\n"


MODOS = {"modo.php": 0o754}


def _tar(arquivos: dict[str, bytes]) -> io.BytesIO:
    buf = io.BytesIO()
    with tarfile.open(fileobj=buf, mode="w") as t:
        for nome, dados in arquivos.items():
            info = tarfile.TarInfo(nome)
            info.size = len(dados)
            info.mode = MODOS.get(nome, 0o644)
            t.addfile(info, io.BytesIO(dados))
    buf.seek(0)
    return buf


def _envia(container: str, destino: str, arquivos: dict[str, bytes]) -> None:
    with tempfile.TemporaryFile() as f:
        f.write(_tar(arquivos).read())
        f.seek(0)
        _docker(["exec", "-i", "-u", "root", container, "sh", "-c",
                 f"rm -rf {destino} && mkdir -p {destino} && tar x -C {destino} && "
                 f"find {destino} -type d -exec chmod a+rwx {{}} +"],      # so diretorios: o modo dos arquivos importa
                60, stdin=f)


def _baixa(container: str, origem: str) -> dict[str, bytes]:
    dados = _docker(["exec", container, "tar", "c", "-C", origem, "."], 60)
    saida = {}
    with tarfile.open(fileobj=io.BytesIO(dados)) as t:
        for m in t.getmembers():
            if m.isfile():
                saida[m.name.removeprefix("./")] = t.extractfile(m).read()
    return saida


PREP = f"php -d display_errors=1 -d error_reporting=-1 -d auto_prepend_file={BASE}/stub/rt_stub.php"


def _php(container: str, *args: str) -> str:
    cmd = " ".join(args)
    return _docker(["exec", container, "sh", "-c", f"cd {BASE} && {cmd} 2>&1; true"], 60).decode("latin-1")


@pytest.fixture(scope="module")
def amb():
    c = containers_do_ambiente()
    try:
        for nome in (c.ref, c.php_novo):
            _docker(["exec", nome, "true"], 15)
    except Exception:
        pytest.skip("contêineres docker indisponiveis")
    entradas = {p.name: p.read_bytes() for p in FIXTURES.glob("*.php") if p.name != "rt_stub.php"}
    entradas["iso.php"] = ISO
    entradas["modo.php"] = b"<?php\n$m = 1;\necho $m, \"\\n\";\n"
    stub = (FIXTURES / "rt_stub.php").read_bytes()
    _envia(c.php_novo, f"{BASE}/in", entradas)
    scripts = {"php/" + p.name: p.read_bytes() for p in PHP_DIR.glob("*.php")}
    scripts["funcoes.txt"] = FUNCOES.read_bytes()
    _envia(c.php_novo, f"{BASE}/ferr", scripts)
    _envia(c.ref, f"{BASE}/ferr", scripts)      # o rt.php REAL tambem roda no 7.4 (teste do resultado da comparacao)
    lista = "\n".join(sorted(entradas)) + "\n"
    with tempfile.TemporaryFile() as f:
        f.write(lista.encode())
        f.seek(0)
        resp = _docker(["exec", "-i", c.php_novo, "sh", "-c",
                        f"rm -rf {BASE}/out {BASE}/maps && mkdir -p {BASE}/out && php {BASE}/ferr/php/instrumentador.php "
                        f"--raiz={BASE}/in --saida={BASE}/out --mapas={BASE}/maps --funcoes={BASE}/ferr/funcoes.txt"],
                       120, stdin=f).decode()
    status = {}
    for linha in resp.splitlines():
        if linha.startswith("{"):
            j = json.loads(linha)
            status[j["arquivo"]] = j
    saidas = _baixa(c.php_novo, f"{BASE}/out")
    mapas = _baixa(c.php_novo, f"{BASE}/maps")
    modo = _docker(["exec", c.php_novo, "sh", "-c", f"stat -c %a {BASE}/out/modo.php"], 20).decode().strip()
    for nome in (c.ref, c.php_novo):
        _envia(nome, f"{BASE}/in", entradas)
        _envia(nome, f"{BASE}/stub", {"rt_stub.php": stub})
        _envia(nome, f"{BASE}/out", saidas)
    return dict(c=c, entradas=entradas, saidas=saidas, mapas=mapas, modo=modo, status=status, resp=resp)


def test_remover_sondas_devolve_o_arquivo_original_byte_a_byte(amb):
    for nome, original in amb["entradas"].items():
        assert amb["status"][nome]["status"] in ("ok", "sem_parse"), (nome, amb["resp"][:500])
        assert PAR.sub(b"", amb["saidas"][nome]) == original, nome


def test_nenhum_arquivo_a_mais_na_arvore_instrumentada(amb):
    """Telas listam diretorios e conferem modos (pre1_leis001.php): a arvore nao pode ter mapas nem rt.php dentro."""
    assert set(amb["saidas"]) == set(amb["entradas"])
    assert amb["mapas"] and not any(k.endswith(".map.json") for k in amb["saidas"])


def test_modo_do_arquivo_e_preservado(amb):
    assert amb["modo"] == "754"


def test_numero_de_linhas_nao_muda(amb):
    for nome, original in amb["entradas"].items():
        assert amb["saidas"][nome].count(b"\n") == original.count(b"\n"), nome


def test_basico_tem_sondas_de_todos_os_tipos(amb):
    assert amb["status"]["basico.php"]["status"] == "ok"
    mapa = json.loads(amb["mapas"]["basico.php.json"])
    tipos = {v["tipo"] for v in mapa.values()}
    assert {"atrib", "chamada", "ramo", "retorno", "excecao"} <= tipos
    assert PAR.sub(b"", amb["saidas"]["basico.php"]) == amb["entradas"]["basico.php"]


@pytest.mark.parametrize("lado", ["ref", "php_novo"])
def test_arquivo_instrumentado_passa_em_lint_74_e_85(amb, lado):
    c = getattr(amb["c"], lado)
    for nome in amb["entradas"]:
        if amb["status"][nome]["status"] != "ok":
            continue
        assert "No syntax errors" in _php(c, "php -l", f"out/{nome}"), (lado, nome)


def test_arquivo_que_nao_parseia_fica_sem_sonda_e_e_registrado(amb):
    assert amb["status"]["invalido.php"]["status"] == "sem_parse"
    assert amb["status"]["invalido.php"]["sondas"] == 0
    assert amb["saidas"]["invalido.php"] == amb["entradas"]["invalido.php"]


@pytest.mark.parametrize("lado", ["ref", "php_novo"])
@pytest.mark.parametrize("nome", ["basico.php", "dinamico.php", "efeito.php", "iso.php", "divisao.php", "atribuicoes.php"])
def test_comportamento_igual_ao_original(amb, lado, nome):
    c = getattr(amb["c"], lado)
    orig = _php(c, PREP, f"in/{nome}")
    inst = _php(c, PREP, f"out/{nome}")
    # saida REAL (sem erro, nao vazia): senao a igualdade seria vazia nos dois lados e nao provaria nada
    assert orig.strip() != "" and "Fatal" not in orig and "Parse error" not in orig, orig[:300]
    assert orig == inst


def test_chamada_nao_e_avaliada_duas_vezes(amb):
    assert amb["status"]["efeito.php"]["sondas"] > 0
    assert _php(amb["c"].ref, PREP, "out/efeito.php").strip() == "323"


def test_codigo_dinamico_nao_quebra(amb):
    assert amb["status"]["dinamico.php"]["status"] == "ok"


def test_if_sem_chaves_e_com_chaves(amb):
    saida = _php(amb["c"].php_novo, PREP, "out/basico.php")
    assert "sem chaves" in saida and "if-chaves" in saida


def test_atribuicao_de_propriedade_array_ramo_sem_chaves_e_condicao_ganham_sonda(amb):
    assert amb["status"]["atribuicoes.php"]["status"] == "ok"
    mapa = json.loads(amb["mapas"]["atribuicoes.php.json"])
    nomes = {v["nome"] for v in mapa.values() if v["tipo"] == "atrib"}
    esperados = {"$o->p", "$o->arr['k']", "$o->arr[]", "O::$est", "$a['x']", "$a[]", "br", "r", "m", "$acc[]", "$z[$k]", "n",
                 "$loc['q']", "$s[]"}
    assert esperados <= nomes, esperados - nomes


def test_comparacao_frouxa_com_literal_ganha_sonda_de_resultado(amb):
    mapa = json.loads(amb["mapas"]["atribuicoes.php.json"])
    comparas = [v for v in mapa.values() if v["tipo"] == "compara"]
    # $c1 $c2 $c3 $c4 $c6 e o case do switch; `[1,2][0] == 1` (sem literal de texto nem zero) fica de fora
    assert len(comparas) == 6, comparas


def _eventos(amb, lado, nome):
    c = getattr(amb["c"], lado)
    saida = _php(c, f"RASTRO_ID={nome} php -d display_errors=0 -d auto_prepend_file={BASE}/ferr/php/rt.php out/atribuicoes.php >/dev/null;",
                 f"cat /tmp/rastro/{nome}.jsonl")
    return [json.loads(l) for l in saida.splitlines() if l.startswith("{")]


def test_rt_real_grava_o_valor_atribuido_e_o_resultado_da_comparacao_nos_dois_lados(amb):
    ref, novo = _eventos(amb, "ref", "t_atr74"), _eventos(amb, "php_novo", "t_atr85")
    for ev in (ref, novo):
        a = [e for e in ev if e["k"] == "a" and e["n"] == "$o->p"]
        assert a and a[0]["v"]["r"] == "s1:a", a
    q74 = {e["l"]: e["v"]["r"] for e in ref if e["k"] == "q"}
    q85 = {e["l"]: e["v"]["r"] for e in novo if e["k"] == "q"}
    mudou = sorted(l for l in q74 if q74[l] != q85.get(l))
    # mudam entre as versoes, sem mudar nenhum ramo do codigo: `'t' == 0`, `0 == 't'`, `'' == 0` (true -> false) e `strlen('') != ''`
    # (false -> true); `$o->p != ''` e o `case` do switch dao o mesmo resultado nos dois
    assert len(q74) == 6 and mudou == [23, 24, 25, 28], (q74, q85)


def test_cada_case_do_switch_ganha_sonda_de_entrada(amb):
    mapa = json.loads(amb["mapas"]["atribuicoes.php.json"])
    casos = {v["nome"] for v in mapa.values() if v["tipo"] == "ramo" and v["nome"].startswith(("case ", "default"))}
    assert {"case 'a'", "case 'b'", "case 'c'", "default"} <= casos, casos


def test_rt_real_mostra_qual_case_rodou_e_ele_muda_entre_as_versoes(amb):
    # disp(0): `0 == 'a'` e true no 7.4 (entra em `case 'a'`) e false no 8.x (cai no `default`); nenhuma outra sonda ve isto
    def entrou(ev):
        return [e["n"] for e in ev if e["k"] == "b" and e["n"].startswith(("case ", "default")) and "$o->p" not in e["n"]]
    ref, novo = entrou(_eventos(amb, "ref", "t_sw74")), entrou(_eventos(amb, "php_novo", "t_sw85"))
    assert ref[0] == "case 'a'" and novo[0] == "default", (ref, novo)
    assert ref[1:] == novo[1:] and "case 'b'" in ref and "case 'c'" in ref        # os outros despachos sao iguais


def test_sonda_de_comparacao_tem_teto_por_sonda_para_nao_inundar_o_rastro(amb):
    c = amb["c"].php_novo
    _envia(c, f"{BASE}/laco", {"laco.php": b"<?php for ($i = 0; $i < 500; $i++) { $x = ($i == ''); }\n"})
    _docker(["exec", c, "sh", "-c",
             f"rm -rf {BASE}/laco_out {BASE}/laco_maps && mkdir -p {BASE}/laco_out && echo laco.php | php {BASE}/ferr/php/instrumentador.php "
             f"--raiz={BASE}/laco --saida={BASE}/laco_out --mapas={BASE}/laco_maps --funcoes={BASE}/ferr/funcoes.txt"], 60)
    saida = _php(c, f"RASTRO_ID=t_laco php -d display_errors=0 -d auto_prepend_file={BASE}/ferr/php/rt.php laco_out/laco.php >/dev/null;",
                 "cat /tmp/rastro/t_laco.jsonl")
    qs = [l for l in saida.splitlines() if l.startswith("{") and '"k":"q"' in l]
    assert 0 < len(qs) <= 50, len(qs)
