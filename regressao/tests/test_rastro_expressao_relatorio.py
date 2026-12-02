"""Relatorio da confirmacao por execucao das expressoes do levantamento de comparacoes frouxas."""
from regressao.rastro import expressao

TSV = (
    "arquivo\tlinha\texpressao\tveredito\tefeito\tcorrecao_sugerida\n"
    "a.php\t10\t$x == ''\tPLAUSIVEL\t`$x = 0` na l.5: o 7.4 mostrava '-'\t`$x === ''`\n"
    "b.php\t20\t$y != ''\tIMPROVAVEL\tcarne\t\n"
    "c.php\t30\tstrlen($z) != ''\tCONFIRMADO\tsempre true\t`strlen($z) > 0`\n"
)


def test_so_entram_os_pontos_confirmado_ou_plausivel(tmp_path, monkeypatch):
    t = tmp_path / "l.tsv"
    t.write_text(TSV, encoding="utf-8")
    chamadas = []
    monkeypatch.setattr(expressao, "confirma", lambda itens, c: chamadas.extend(itens) or {
        itens[0]["id"]: [("x", "0", True, False)], itens[1]["id"]: [("z", "''", False, True)]})
    md = expressao.relatorio_do_levantamento(t, containers=None)
    assert [i["expr"] for i in chamadas] == ["$x == ''", "strlen($z) != ''"]
    assert "`a.php:10`" in md and "`c.php:30`" in md and "b.php" not in md
    assert "0: true -> false" in md and "'': false -> true" in md
    assert "o 7.4 mostrava" in md                       # o efeito lido do codigo acompanha


def test_ponto_sem_valor_que_mude_diz_isso(tmp_path, monkeypatch):
    t = tmp_path / "l.tsv"
    t.write_text(TSV, encoding="utf-8")
    monkeypatch.setattr(expressao, "confirma", lambda itens, c: {})
    md = expressao.relatorio_do_levantamento(t, containers=None)
    assert md.count("nenhum valor candidato muda o resultado") == 2
