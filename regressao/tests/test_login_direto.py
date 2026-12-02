"""Login direto (sem proxy) no PHP 7.4 e no 8.5: o fluxo do navegador, passo a passo, e a comparacao entre os dois (issue #56).

Reproduz `docs/registro/login-direto-php85-fluxo.sh` (PR #57): login.php, carregaCaptcha.php, POST /v4/login, buscar-favoritos com o Bearer,
Bearer invalido, PUT /v4/logout e o Bearer depois do logout. Usa o usuario dbseller/dbseller do baseline. O login grava o token em
`oauth_access_tokens` e o logout o revoga: e o mesmo que a sessao do harness ja faz.

Integracao: pula se os dois runtimes nao respondem. O teste de igualdade esta como `xfail(strict=True)` ENQUANTO o 8.5 do laboratorio montar o
`vendor/` do 7.4 (lcobucci/jwt 3.4 nao reconhece o `OpenSSLAsymmetricKey` do PHP 8: 500 no POST /v4/login). Quando o 8.5 passar, o teste
vira XPASS e FALHA de proposito: remova o marcador e feche a issue #56.
"""
import http.cookiejar
import json
import urllib.error
import urllib.parse
import urllib.request
import uuid

import pytest

from regressao.nucleo.ambiente import alvos_do_ambiente

ALVOS = alvos_do_ambiente()


class _SemRedirecao(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


def _responde(url: str) -> bool:
    try:
        urllib.request.urlopen(url + "/login.php", timeout=10)
        return True
    except Exception:
        return False


def _fluxo(base: str) -> dict:
    """{passo: (codigo HTTP, resumo)} do fluxo do navegador contra `base`."""
    jar = http.cookiejar.CookieJar()
    ab = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), _SemRedirecao)

    def req(metodo, caminho, corpo=None, cab=None):
        r = urllib.request.Request(base + caminho, data=corpo, method=metodo, headers=cab or {})
        try:
            with ab.open(r, timeout=60) as resp:
                return resp.status, resp.read(), dict(resp.headers)
        except urllib.error.HTTPError as e:
            return e.code, e.read(), dict(e.headers)

    def json_de(b):
        try:
            d = json.loads(b.decode("latin-1"))
        except Exception:
            return {}
        return d.get("data") if isinstance(d.get("data"), dict) else d

    saida = {}
    c, corpo, h = req("GET", "/login.php")
    saida["login.php"] = (c, "")
    c, corpo, h = req("GET", "/carregaCaptcha.php?sid=x")
    saida["captcha"] = (c, "png" if corpo[:4] == b"\x89PNG" else "nao-png")

    limite = uuid.uuid4().hex
    campos = b"".join(f'--{limite}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode() for k, v in
                      (("username", "dbseller"), ("password", "dbseller"))) + f"--{limite}--\r\n".encode()
    c, corpo, h = req("POST", "/v4/login", campos, {"Accept": "application/json", "Content-Type": f"multipart/form-data; boundary={limite}"})
    d = json_de(corpo)
    token = d.get("access_token", "") if isinstance(d, dict) else ""
    saida["POST /v4/login"] = (c, f"token_type={d.get('token_type')}" if token else f"sem token: {str(d.get('message', ''))[:80]}")
    auth = {"Accept": "application/json", "Authorization": f"Bearer {token}"}
    fav = "/v4/api/configuracao/menu/buscar-favoritos"
    saida["buscar-favoritos"] = (req("GET", fav, None, auth)[0], "")
    saida["Bearer invalido"] = (req("GET", fav, None, {"Accept": "application/json", "Authorization": "Bearer abc.def.ghi"})[0], "")
    saida["PUT /v4/logout"] = (req("PUT", "/v4/logout", None, auth)[0], "")
    saida["Bearer apos logout"] = (req("GET", fav, None, auth)[0], "")
    return saida


@pytest.fixture(scope="module")
def pronto():
    if not (_responde(ALVOS.ref) and _responde(ALVOS.php_novo)):
        pytest.skip("os runtimes 7.4 e 8.5 nao respondem (suba o laboratorio e74)")


@pytest.fixture(scope="module")
def fluxo_74(pronto):
    return _fluxo(ALVOS.ref)


def test_o_login_direto_no_74_emite_o_token_e_o_logout_o_revoga(fluxo_74):
    f = fluxo_74
    assert f["login.php"][0] == 200 and f["captcha"] == (200, "png")
    assert f["POST /v4/login"][0] == 200 and f["POST /v4/login"][1] == "token_type=Bearer"
    assert f["buscar-favoritos"][0] == 200
    assert f["PUT /v4/logout"][0] == 200
    assert f["Bearer apos logout"][0] != 200                       # o token revogado nao serve mais
    assert f["Bearer invalido"][0] != 200


@pytest.mark.xfail(strict=True, reason="#56: o 8.5 do laboratorio monta o vendor/ do 7.4 (lcobucci/jwt 3.4): POST /v4/login da 500")
def test_o_login_direto_no_85_e_igual_ao_74(fluxo_74):
    assert _fluxo(ALVOS.php_novo) == fluxo_74
