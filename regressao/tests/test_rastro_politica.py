"""regressao/rastro/politica.py: o que o e-Cidade considera volatil num VALOR de rastro (nao na resposta)."""
from regressao.rastro.politica import ECIDADE

n = ECIDADE.normaliza_valor


def test_hora_do_relogio_entre_dois_lados_nao_e_divergencia():
    # db_libsession.php:51 `$time_now = date("H:i:s")`: um segundo de diferenca entre a requisicao do 7.4 e a do 8.5
    assert n(b"s8:22:08:54") == n(b"s8:22:08:55")
    assert n(b"s8:22:08:54") != n(b"s8:22-08-54")                  # outro formato continua diferente


def test_nome_de_arquivo_temporario_com_timestamp_nao_e_divergencia():
    assert n(b"s34:tmp/docTemplate2026112822084") == n(b"s34:tmp/docTemplate2026112822085")
    assert n(b"s34:tmp/docTemplate2026112822084") != n(b"s34:tmp/outroTemplate2026112822084")


def test_time_do_php_entre_dois_lados_nao_e_divergencia():
    assert n(b"int: 1795926859") == n(b"int: 1795926860")
    assert n(b"int: 1795926859") != n(b"int: 179592685")            # outro numero (9 digitos) continua diferente
    assert n(b"int: 1000") == b"int: 1000"


def test_registro_de_usuarios_online_e_infraestrutura_e_nao_vira_causa():
    from regressao.dataflow import Divergencia
    d = Divergencia(5, 0, "libs/db_usuariosonline.php", 52, "c", "db_query", None, {"t": "pgresult"}, "so_alvo")
    assert ECIDADE.e_infra(d)
    assert not ECIDADE.e_infra(Divergencia(5, 0, "forms/db_frmtarefa.php", 976, "b", "cond", None, None, "valor"))


def test_valor_comum_passa_inalterado():
    assert n(b"int: 42") == b"int: 42" and n(b"a:b") == b"a:b"
