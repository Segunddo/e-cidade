from regressao.laravel import caso as C
from regressao.laravel import mascara as M


def test_porta_local_nas_urls_nao_distingue_referencia_de_alvo():
    a = {"first_page_url": "http://localhost:8074/v4/api/jobs?page=1", "total": 3}
    b = {"first_page_url": "http://localhost:8187/v4/api/jobs?page=1", "total": 3}
    assert M.normaliza_origem(a) == M.normaliza_origem(b)


def test_so_a_porta_local_e_normalizada_outro_host_ou_caminho_continua_diferente():
    assert M.normaliza_origem("http://localhost:8074/a") != M.normaliza_origem("http://localhost:8074/b")
    assert M.normaliza_origem("http://outro.exemplo:8074/a") == "http://outro.exemplo:8074/a"
    assert M.normaliza_origem({"n": 8074, "x": None}) == {"n": 8074, "x": None}


def test_charset_do_content_type_ignora_a_caixa_mas_nao_o_tipo():
    assert M.normaliza_cabecalhos({"content-type": "text/html; charset=UTF-8"}) == {"content-type": "text/html; charset=utf-8"}
    assert M.normaliza_cabecalhos({"content-type": "text/html; charset=UTF-8"}) == M.normaliza_cabecalhos(
        {"content-type": "text/html; charset=utf-8"})
    assert M.normaliza_cabecalhos({"content-type": "text/html"}) != M.normaliza_cabecalhos({"content-type": "application/json"})


def _reg(**kw):
    base = {"status": 200, "cabecalhos": {}, "json": {}, "texto": "", "tipos": {}, "sql_negocio": [], "tabelas": {}}
    base.update(kw)
    return base


def test_comparacao_de_sucesso_com_porta_e_charset_diferentes_fica_igual():
    base = _reg(json={"next_page_url": "http://localhost:8074/x?page=2"}, cabecalhos={"content-type": "text/html; charset=UTF-8"})
    novo = _reg(json={"next_page_url": "http://localhost:8187/x?page=2"}, cabecalhos={"content-type": "text/html; charset=utf-8"})
    assert C._normaliza_para_comparar(base) == C._normaliza_para_comparar(novo)


def test_valor_diferente_em_resposta_de_sucesso_continua_divergindo():
    base = _reg(json={"tx_banc": "0"})
    novo = _reg(json={"tx_banc": 0})
    assert C._normaliza_para_comparar(base) != C._normaliza_para_comparar(novo)
