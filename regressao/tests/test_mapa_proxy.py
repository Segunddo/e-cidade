from regressao.nucleo import mapa_proxy as M

FASEB = """# GERADO
# comentario com foo.php php85;
    b.php                 php85;
    a.php                 php85;
    a.php                 php85;
    c.php                 php74;
sub/d.php php85;
"""


def test_so_as_telas_do_85_sem_repetir_e_ordenadas():
    assert M.telas_no_85(FASEB) == ["a.php", "b.php", "sub/d.php"]


def test_mapa_tem_cabecalho_e_uma_linha_por_tela_no_formato_do_nginx():
    m = M.mapa_e74(FASEB)
    linhas = [l for l in m.splitlines() if not l.startswith("#")]
    assert len(linhas) == 3 and all(l.rstrip().endswith("php85;") for l in linhas)
    assert "3 telas" in m and "Nao editar a mao" in m
