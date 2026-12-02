"""O id do rastro vai no cabecalho X-Rastro-Id e o rt.php so aceita [A-Za-z0-9_.-]{1,80}: tela com query string nao pode desligar o rastro."""
import re

from regressao.rastro import executor

ACEITO = re.compile(r"^[A-Za-z0-9_.-]{1,80}$")      # o mesmo teste de rt.php: liga()


def test_id_de_tela_simples_continua_igual():
    assert executor.id_do_rastro("r74a", "ate1_tarefa004.php") == "r74a_ate1_tarefa004.php"


def test_id_de_tela_com_query_string_e_aceito_pelo_rt_php():
    i = executor.id_do_rastro("r85", "ate1_tarefa004.php?aut=0&canc=&x=a b/c")
    assert ACEITO.match(i), i
    assert i != executor.id_do_rastro("r85", "ate1_tarefa004.php?aut=")      # query diferente, id diferente


def test_id_longo_e_cortado_sem_colidir_entre_telas_parecidas():
    a = executor.id_do_rastro("r74a", "tela.php?" + "a=0&" * 40)
    b = executor.id_do_rastro("r74a", "tela.php?" + "a=0&" * 40 + "z=1")
    assert ACEITO.match(a) and ACEITO.match(b) and a != b
