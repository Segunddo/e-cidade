"""Rastreio de POST: a mesma analise das telas GET, sobre os POSTs do catalogo (com snapshot/restore das tabelas entre as execucoes)."""
from regressao.php.posts import PostCaso
from regressao.rastro import executor, post


def test_comando_curl_de_get_continua_igual_ao_de_antes():
    c = executor.comando_curl("http://localhost:8091/t.php", "SID", "r1", None, True)
    assert "-X POST" not in c and "X-Rastro-Id: r1" in c and "ECIDADEWINDOWMAIN=SID" in c and "@@%{http_code}" in c


def test_comando_curl_de_post_manda_o_payload_e_o_cabecalho_so_na_ultima_parte():
    c = executor.comando_curl("http://localhost:8091/t.php", "SID", "r1", "a=1&b=2|||c=3", True)
    partes = c.split(" ; ")
    assert len(partes) == 2
    assert "--data 'a=1&b=2'" in partes[0] and "X-Rastro-Id" not in partes[0] and "-X POST" in partes[0]      # etapa anterior: sem rastro
    assert "--data c=3" in partes[1] and "X-Rastro-Id: r1" in partes[1] and "-X POST" in partes[1]


def test_comando_curl_de_post_protege_aspas_do_payload():
    c = executor.comando_curl("http://x/t.php", "S", "r", "a=it's", True)
    assert "it'\"'\"'s" in c or "it'\\''s" in c


class FakeExec:
    def __init__(self):
        self.ordem = []

    def roda(self, sid, tela, id_rastro, container, instrumentado=True, post=None):
        self.ordem.append(("req", container, id_rastro, post))
        return executor.Execucao(200, b"<html>ok</html>", [])


def _prepara(monkeypatch, sql_por_container):
    """Troca o mundo real por falsos. `sql_por_container`: {container: [SQL emitido]}."""
    import contextlib
    ordem = []
    fx = FakeExec()
    atual = {"c": None}

    def fx_roda(*a, **k):
        ordem.append(("req", a[3], a[2]))
        atual["c"] = a[3]
        return fx.roda(*a, **k)
    monkeypatch.setattr(executor, "roda_requisicao", fx_roda)
    monkeypatch.setattr(post, "com_log_statement", contextlib.nullcontext)
    monkeypatch.setattr(post.time, "sleep", lambda s: None)

    class Escrita:
        def snapshot(self, tabelas): ordem.append(("snapshot", tuple(tabelas))); return {"t": "1", "__seq__": {}}
        def restaurar(self, tabelas, snap): ordem.append(("restaura",))
        def sh(self, c, entrada=None): ordem.append(("limpa",))
        def cmd_banco(self): return "psql"
        def copia(self, t): return "snap_" + t
        def linhas_log(self): return 0
        def norm(self, s): return s
        def capturar(self, desde): return list(sql_por_container.get(atual["c"], []))

    monkeypatch.setattr(post, "_escrita", lambda: Escrita())
    return ordem


def test_post_que_responde_igual_mas_grava_diferente_e_defeito(monkeypatch):
    # o caso do `0 == ""`: a resposta e a mesma, mas o 8.5 grava o campo como 0 em vez do valor enviado
    _prepara(monkeypatch, {"ref": [b"insert into advog values (7, 'OAB1')", b"select 1"],
                           "novo": [b"insert into advog values (7, 0)"]})
    caso = PostCaso("jur1_advog001.php", ["advog"], "db_opcao=Incluir&x=1", "juridico", True)
    res, _ = post.rastreia_post("SID", caso, ("ref", "novo"), lambda arq, s: [])
    assert res.veredito == "INCONCLUSIVO" or res.veredito.startswith("DIVERGE")
    assert res.diff_resposta and any("insert into advog" in l for l in res.diff_resposta)


def test_post_com_o_mesmo_sql_de_negocio_e_identico_e_a_infraestrutura_nao_conta(monkeypatch):
    _prepara(monkeypatch, {"ref": [b"insert into advog values (7, 'OAB1')", b"insert into db_usuariosonline values (1, 99)"],
                           "novo": [b"insert into advog values (7, 'OAB1')", b"insert into db_usuariosonline values (1, 100)"]})
    caso = PostCaso("jur1_advog001.php", ["advog"], "db_opcao=Incluir&x=1", "juridico", True)
    res, _ = post.rastreia_post("SID", caso, ("ref", "novo"), lambda arq, s: [])
    assert res.veredito == "IDENTICO"


def test_ordem_da_execucao_snapshot_ref_restaura_ref2_restaura_alvo_restaura(monkeypatch):
    ordem = _prepara(monkeypatch, {})
    caso = PostCaso("jur1_advog001.php", ["advog"], "db_opcao=Incluir&x=1", "juridico", True)
    res, rastros = post.rastreia_post("SID", caso, ("ref", "novo"), lambda arq, s: [])
    tipos = [o[0] for o in ordem]
    assert tipos[0] == "snapshot"
    reqs = [o for o in ordem if o[0] == "req"]
    assert [r[1] for r in reqs] == ["ref", "ref", "novo"]                 # ref, ref de novo (ruido), alvo
    assert tipos.count("restaura") == 3 and tipos[-1] in ("limpa", "restaura")
    # entre duas requisicoes sempre ha uma restauracao do banco
    pos = [i for i, t in enumerate(tipos) if t == "req"]
    assert all("restaura" in tipos[a:b] for a, b in zip(pos, pos[1:]))
    assert res.veredito == "IDENTICO" and set(rastros) == {"ref74", "ref74_2", "alvo85"}
