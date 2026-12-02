"""As regras do e-Cidade (resultado `false` sem checagem, comparacao frouxa) como plugins do registro generico."""
from regressao.rastro import regras


def test_registro_do_ecidade_tem_as_duas_regras_com_nome_e_descricao():
    nomes = [r.nome for r in regras.REGISTRO.lista()]
    assert nomes == ["resultado-false-sem-checagem", "comparacao-frouxa"]
    assert all(r.descricao for r in regras.REGISTRO.lista())


def test_comparacao_frouxa_vira_achado_com_gravidade_pela_evidencia(monkeypatch):
    bruto = {"a.php": [{"linha": 7, "tipo": "texto", "op": "==", "evidencia": "inteiro", "expressao": "$x == 't'", "literal": "t"},
                       {"linha": 9, "tipo": "vazio", "op": "!=", "evidencia": "", "expressao": "$y != ''", "literal": ""}]}
    monkeypatch.setattr(regras.estatica, "comparacoes", lambda arquivos, container=None: bruto)
    ach = regras.REGISTRO.roda(["a.php"], ["comparacao-frouxa"])
    assert [(a.linha, a.gravidade, a.texto) for a in ach] == [(7, "alta", "$x == 't'"), (9, "media", "$y != ''")]
    assert ach[0].evidencia == "inteiro" and ach[0].regra == "comparacao-frouxa"


def test_resultado_false_sem_checagem_vira_achado_de_gravidade_media(monkeypatch):
    bruto = {"b.php": [{"linha": 4, "funcao": "pg_num_rows", "variavel": "$rs", "origem": "pg_query"}]}
    monkeypatch.setattr(regras.estatica, "candidatos", lambda arquivos, container=None: bruto)
    ach = regras.REGISTRO.roda(["b.php"], ["resultado-false-sem-checagem"])
    assert [(a.arquivo, a.linha, a.gravidade) for a in ach] == [("b.php", 4, "media")]
    assert "pg_num_rows" in ach[0].texto and "$rs" in ach[0].texto and ach[0].evidencia == "pg_query"


def test_lista_de_regras_e_o_tsv_uniforme(tmp_path):
    from regressao.dataflow.regras import Achado
    texto = regras.descricao_das_regras()
    assert "resultado-false-sem-checagem" in texto and "comparacao-frouxa" in texto
    destino = tmp_path / "a.tsv"
    regras.escreve_achados([Achado("a.php", 3, "comparacao-frouxa", " == 1\tx", "alta", "inteiro")], destino)
    linhas = destino.read_text(encoding="utf-8").splitlines()
    assert linhas[0] == "regra\tgravidade\tarquivo\tlinha\ttexto\tevidencia"
    assert linhas[1] == "comparacao-frouxa\talta\ta.php\t3\t == 1 x\tinteiro"      # tab dentro do texto nao quebra a coluna


def test_cli_lista_as_regras_sem_docker(capsys):
    from regressao.rastro import __main__ as cli
    assert cli.main(["estatica", "--lista"]) == 0
    assert "comparacao-frouxa" in capsys.readouterr().out


def test_cli_regra_roda_pelo_registro_e_escreve_o_tsv(tmp_path, monkeypatch, capsys):
    from regressao.php import arvore
    from regressao.rastro import __main__ as cli
    monkeypatch.setattr(arvore, "lista_arvore", lambda *a, **k: ["a.php"])
    monkeypatch.setattr(cli, "raiz_montada", lambda *a, **k: tmp_path)
    monkeypatch.setattr(regras.estatica, "comparacoes", lambda arquivos, container=None: {
        "a.php": [{"linha": 2, "tipo": "zero", "op": "==", "evidencia": "inteiro", "expressao": "x", "literal": "0"}]})
    destino = tmp_path / "o.tsv"
    assert cli.main(["estatica", "--regra", "comparacao-frouxa", "--saida", str(destino)]) == 0
    assert "comparacao-frouxa\talta\ta.php\t2" in destino.read_text(encoding="utf-8")
    assert "total" in capsys.readouterr().out


def test_cli_regra_desconhecida_e_recusada(monkeypatch, tmp_path):
    import pytest
    from regressao.php import arvore
    from regressao.rastro import __main__ as cli
    monkeypatch.setattr(arvore, "lista_arvore", lambda *a, **k: [])
    monkeypatch.setattr(cli, "raiz_montada", lambda *a, **k: tmp_path)
    with pytest.raises(SystemExit):
        cli.main(["estatica", "--regra", "nao-existe"])
