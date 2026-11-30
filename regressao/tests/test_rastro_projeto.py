"""A camada `Projeto`: o que muda de um projeto PHP para outro (sessao, cookie, log, politica) e o rastreio de ponta a ponta num segundo projeto.

O teste de integracao sobe DOIS contêineres descartaveis (7.4 e 8.5) so com `tests/fixtures/projeto_exemplo/` montado em /var/www/html: nada do
e-Cidade participa. Pula se o docker, as imagens ou o nikic/php-parser nao estiverem disponiveis.
"""
import os
import shutil
import subprocess
import time
from pathlib import Path

import pytest

from regressao.dataflow import Politica
from regressao.rastro import executor, projeto

EXEMPLO = Path(__file__).parent / "fixtures" / "projeto_exemplo"
IMG_REF, IMG_NOVO = "ecidade-php74:latest", "ecidade74-php85:latest"
C_REF, C_NOVO = "rastro_teste_ref", "rastro_teste_novo"


@pytest.fixture(autouse=True)
def volta_ao_ecidade():
    yield
    projeto.usar(None)


def test_sem_usar_o_projeto_e_o_ecidade():
    p = projeto.atual()
    assert p.nome == "e-cidade" and p.cookie_sessao == "ECIDADEWINDOWMAIN" and p.log_app and p.nova_sessao is not None
    assert "-b 'ECIDADEWINDOWMAIN=abc'" in executor.comando_curl("http://x/y.php", "abc", "id1", None, True)


def test_projeto_sem_sessao_nao_manda_cookie_nem_restaura_nada(monkeypatch):
    projeto.usar(projeto.Projeto(nome="sem-sessao"))
    assert executor.nova_sessao() == ""
    cmd = executor.comando_curl("http://x/y.php", "", "id1", None, True)
    assert " -b " not in cmd and "X-Rastro-Id: id1" in cmd
    chamadas = []
    monkeypatch.setattr(executor, "_docker", lambda *a, **k: chamadas.append(a) or b"")
    executor._restaura("")                       # sem sessao: nao executa nada
    assert executor._linhas_do_log("qualquer") == 0 and chamadas == []


def test_o_projeto_escolhe_a_politica_da_classificacao():
    from regressao.rastro.classifica import _politica
    politica = Politica(rotulo_ref="velho", rotulo_alvo="novo")
    projeto.usar(projeto.Projeto(nome="x", politica=politica))
    assert _politica() is politica
    projeto.usar(None)
    assert _politica().rotulo_alvo == "8.5"


def test_carrega_um_projeto_pelo_nome_do_modulo(tmp_path, monkeypatch):
    (tmp_path / "meu_projeto_rastro.py").write_text(
        "from regressao.rastro.projeto import Projeto\nMEU = Projeto(nome='meu')\nNAO_E = 3\n", encoding="utf-8")
    monkeypatch.syspath_prepend(str(tmp_path))
    assert projeto.carrega("meu_projeto_rastro:MEU").nome == "meu"
    with pytest.raises(TypeError):
        projeto.carrega("meu_projeto_rastro:NAO_E")
    with pytest.raises(ValueError):
        projeto.carrega("sem_dois_pontos")


def _docker_pronto() -> bool:
    if not shutil.which("docker"):
        return False
    try:
        r = subprocess.run(["docker", "image", "inspect", IMG_REF, IMG_NOVO], capture_output=True, timeout=30)
        return r.returncode == 0
    except Exception:
        return False


def _fonte_parser() -> str | None:
    from regressao.rastro.instrumenta import fonte_php_parser
    try:
        f = fonte_php_parser()
    except Exception:
        return None
    return str(f) if f else None


@pytest.mark.skipif(not _docker_pronto(), reason="docker ou as imagens php74/php85 indisponiveis")
def test_rastreio_de_ponta_a_ponta_num_segundo_projeto(tmp_path, monkeypatch):
    codigo = tmp_path / "app"
    shutil.copytree(EXEMPLO, codigo)
    (codigo / "tmp").mkdir()
    for d in (codigo, codigo / "tmp"):
        os.chmod(d, 0o777)
    fonte = _fonte_parser() or os.path.expanduser("~/e-cidade-74/ecidade/vendor/nikic/php-parser")
    if not (Path(fonte) / "lib" / "PhpParser").is_dir():
        pytest.skip("nikic/php-parser indisponivel (defina RASTRO_PHP_PARSER)")
    monkeypatch.setenv("RASTRO_PHP_PARSER", fonte)
    monkeypatch.setenv("REGRESSAO_CONTAINER_REF", C_REF)
    monkeypatch.setenv("REGRESSAO_CONTAINER_PHP_NOVO", C_NOVO)
    for n in (C_REF, C_NOVO):
        subprocess.run(["docker", "rm", "-f", n], capture_output=True)
    try:
        for n, img in ((C_REF, IMG_REF), (C_NOVO, IMG_NOVO)):
            r = subprocess.run(["docker", "run", "-d", "--name", n, "-v", f"{codigo}:/var/www/html", img], capture_output=True, text=True)
            assert r.returncode == 0, r.stderr
        time.sleep(4)
        from regressao.rastro import servidor
        from regressao.rastro.__main__ import rastreia_telas
        from regressao.rastro.instrumenta import instrumenta_arvore
        projeto.usar(projeto.Projeto(nome="exemplo", politica=Politica(rotulo_ref="7.4", rotulo_alvo="8.5", tipos_suspeitos=frozenset({"q"}))))
        resumo = instrumenta_arvore(codigo, codigo / "tmp" / "ecidade-rastro", estado=tmp_path / "manifesto.json")
        assert not resumo.falhas_lint
        for n in (C_REF, C_NOVO):
            servidor.liga_vhost(n)
        r = rastreia_telas(["igual.php", "reconverge.php", "quebra.php"], tmp_path / "saida")
    finally:
        # o instrumentador roda como root dentro do contêiner: o que ele criou no volume nao e removivel pelo usuario do host
        subprocess.run(["docker", "exec", "-u", "root", C_NOVO, "sh", "-c", "rm -rf /var/www/html/tmp/* /tmp/rastro"], capture_output=True)
        for n in (C_REF, C_NOVO):
            subprocess.run(["docker", "rm", "-f", n], capture_output=True)

    assert {t: v.veredito for t, v in r.items()} == {"igual.php": "IDENTICO", "reconverge.php": "DIVERGE-RECONVERGENTE",
                                                      "quebra.php": "DIVERGE-CAUSAL"}
    causa = r["quebra.php"].causal
    assert (causa.arquivo, causa.linha) == ("quebra.php", 5)                       # o `if ($tipo == 'abc')`
    assert [e.nome for e in r["quebra.php"].cadeia] == ["tipo"]                    # de onde veio o 0
    assert [d.nome for d in r["quebra.php"].suspeitas] == ["$tipo == 'abc'"]       # e a comparacao que mudou de resultado
