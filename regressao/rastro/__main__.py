"""CLI do rastreador:  python -m regressao.rastro <comando>

  instrumenta [--forcar]                 instrumenta a arvore inteira (so reprocessa o que mudou) e liga o vhost 8091
  equivalencia [--amostra N]             portao: a arvore instrumentada responde igual a normal? (N telas, semente fixa)
  rastreia TELA... [--saida DIR]         rastreia as telas nos dois PHP e escreve o relatorio
  rastreia --de-rodada DIR [--area A]    rastreia as telas DIVERGE de uma rodada da bateria (DIR/[A/]resultado.json)
"""
import argparse
import json
import sys
from pathlib import Path

from regressao.nucleo.ambiente import containers_do_ambiente
from regressao.nucleo.banco import _docker
from regressao.php import telas as T
from regressao.rastro import equivalencia, executor, servidor
from regressao.rastro.classifica import Resultado, classifica
from regressao.rastro.evento import le_rastro
from regressao.rastro.limite import limite_de_tempo
from regressao.rastro.raiz import raiz_montada

LIMITE_POR_TELA = 300      # s: acima disso a tela vira INCONCLUSIVO e a corrida segue
from regressao.rastro.relatorio import escreve_relatorio

SAIDA_PADRAO = Path("rastro-saida")


def _leitor_de_mapas(container: str):
    """`le(arquivo, sonda) -> nomes das variaveis lidas pela sonda`, lendo o .json do mapa dentro do contêiner (com cache)."""
    cache: dict[str, dict] = {}

    def le(arquivo: str, sonda: int) -> list[str]:
        if arquivo not in cache:
            try:
                bruto = _docker(["exec", container, "sh", "-c", f"cat {servidor.MAPAS}/{arquivo}.json 2>/dev/null; true"], 30)
                cache[arquivo] = json.loads(bruto or b"{}")
            except ValueError:
                cache[arquivo] = {}
        return list(cache[arquivo].get(str(sonda), {}).get("le", []))
    return le


def rastreia_telas(telas: list[str], saida: Path) -> dict:
    c = containers_do_ambiente()
    for n in (c.ref, c.php_novo):
        servidor.liga_vhost(n)
    sid = executor.nova_sessao()
    le = _leitor_de_mapas(c.php_novo)
    resultados, rastros = {}, {}
    for tela in telas:
        try:
            with limite_de_tempo(LIMITE_POR_TELA):
                a = executor.roda_requisicao(sid, tela, executor.id_do_rastro("r74a", tela), c.ref)
                b = executor.roda_requisicao(sid, tela, executor.id_do_rastro("r74b", tela), c.ref)
                n = executor.roda_requisicao(sid, tela, executor.id_do_rastro("r85", tela), c.php_novo)
                resultados[tela] = classifica(le_rastro(a.rastro), le_rastro(n.rastro), le_rastro(b.rastro),
                                              (a.status, a.corpo), (n.status, n.corpo), le=le)
            rastros[tela] = {"ref74": a.rastro, "ref74_2": b.rastro, "alvo85": n.rastro}
        except Exception as e:     # uma tela com problema nao derruba as outras: fica INCONCLUSIVO com o motivo
            resultados[tela] = Resultado("INCONCLUSIVO", nota=f"erro ao rastrear: {type(e).__name__}: {str(e)[:160]}")
            rastros[tela] = {}
        print(f"{resultados[tela].veredito:24} {tela}", flush=True)
        if len(resultados) % 25 == 0:      # relatorio parcial: uma corrida de horas nao pode perder tudo se cair
            escreve_relatorio(resultados, saida, rastros)
    arq = escreve_relatorio(resultados, saida, rastros)
    print("relatorio:", arq)
    return resultados


def rastreia_telas_xdebug(telas: list[str], saida: Path) -> dict:
    """Backend B: rastro pelo Xdebug (nada instrumentado). Mesmo classificador e relatorio."""
    from regressao.rastro import xdebug
    c = containers_do_ambiente()
    for n in (c.ref, c.php_novo):
        xdebug.prepara(n)                  # instala se faltar; deixa em mode=off
        xdebug.modo(n, "trace")            # so durante o rastreio: o trace custa alguns ms por requisicao
    try:
        return _rastreia_xdebug(telas, saida, c, xdebug)
    finally:
        for n in (c.ref, c.php_novo):
            xdebug.modo(n, "off")


def _rastreia_xdebug(telas, saida, c, xdebug) -> dict:
    from regressao.rastro import estatica
    sid = executor.nova_sessao()
    funcoes = xdebug.funcoes_da_lista()
    artefato = xdebug.artefato_sem_frame(raiz_montada(c.php_novo))
    le_linha = estatica.leitor_de_linhas(c.php_novo)       # fase C: variaveis lidas por linha, para a cadeia por dependencia
    resultados, rastros = {}, {}
    for tela in telas:
        try:
            with limite_de_tempo(LIMITE_POR_TELA):
                a, ea = xdebug.roda_requisicao_xdebug(sid, tela, c.ref, funcoes)
                b, eb = xdebug.roda_requisicao_xdebug(sid, tela, c.ref, funcoes)
                n, en = xdebug.roda_requisicao_xdebug(sid, tela, c.php_novo, funcoes)
                r = classifica(ea, en, eb, (a.status, a.corpo), (n.status, n.corpo), le_linha=le_linha, artefato=artefato)
                if r.sintoma is not None and not r.cadeia:     # a analise estatica nao achou o que a linha le: contexto por proximidade
                    s = r.sintoma
                    r.cadeia = [e for e in en if e.tipo == "a" and e.arquivo == s.arquivo and s.linha - 12 <= e.linha <= s.linha][-6:]
                    r.nota = (r.nota + " | " if r.nota else "") + "cadeia = ultimas atribuicoes do arquivo nas 12 linhas antes do sintoma (sem dependencia de dados)"
            resultados[tela] = r
            rastros[tela] = {}
        except Exception as e:
            resultados[tela] = Resultado("INCONCLUSIVO", nota=f"erro ao rastrear: {type(e).__name__}: {str(e)[:160]}")
            rastros[tela] = {}
        print(f"{resultados[tela].veredito:24} {tela}", flush=True)
        if len(resultados) % 25 == 0:
            escreve_relatorio(resultados, saida, rastros)
    print("relatorio:", escreve_relatorio(resultados, saida, rastros))
    return resultados


def rastreia_posts(filtro: list[str], saida: Path, incluir_nao_verificados: bool = False) -> dict:
    """Rastreia os POSTs do catalogo da bateria (so os `verificado`, ou todos): mesmo classificador e relatorio, com as tabelas do caso
    restauradas entre as execucoes."""
    from regressao.php.posts import CATALOGO, carrega_catalogo
    from regressao.rastro import post
    casos = [c for c in carrega_catalogo(CATALOGO)
             if (c.verificado or incluir_nao_verificados) and (not filtro or c.tela in filtro)]
    c = containers_do_ambiente()
    for n in (c.ref, c.php_novo):
        servidor.liga_vhost(n)
    sid = executor.nova_sessao()
    le = _leitor_de_mapas(c.php_novo)
    resultados, rastros = {}, {}
    for caso in casos:
        try:
            with limite_de_tempo(LIMITE_POR_TELA):
                resultados[caso.tela], rastros[caso.tela] = post.rastreia_post(sid, caso, (c.ref, c.php_novo), le)
        except Exception as e:     # um caso com problema nao derruba os outros (as tabelas ja foram restauradas pelo proprio rastreia_post)
            resultados[caso.tela] = Resultado("INCONCLUSIVO", nota=f"erro ao rastrear o POST: {type(e).__name__}: {str(e)[:160]}")
            rastros[caso.tela] = {}
        print(f"{resultados[caso.tela].veredito:24} {caso.tela}", flush=True)
        if len(resultados) % 25 == 0:
            escreve_relatorio(resultados, saida, rastros)
    print("relatorio:", escreve_relatorio(resultados, saida, rastros))
    return resultados


def telas_divergentes(diretorio: Path, area: str | None) -> list[str]:
    """Telas DIVERGE de uma rodada. Sem `area`: o `resultado.json` da propria pasta ou, se nao houver, a uniao de todas as areas dela."""
    if area:
        arqs = [diretorio / area / "resultado.json"]
    elif (diretorio / "resultado.json").exists():
        arqs = [diretorio / "resultado.json"]
    else:
        arqs = sorted(diretorio.glob("*/resultado.json"))
    telas: set[str] = set()
    for arq in arqs:
        for c in json.loads(arq.read_text(encoding="utf-8"))["casos"]:
            if c["veredito"] == "DIVERGE" and c["id"].startswith("tela:"):
                telas.add(c["id"].split(":", 1)[1])
    return sorted(telas)


def _instrumenta(forcar: bool = False) -> int:
    """Instrumenta a arvore montada (incremental: so reprocessa o que mudou) e religa o vhost nos dois contêineres."""
    from regressao.rastro.instrumenta import instrumenta_arvore
    raiz = raiz_montada()
    from regressao.rastro import projeto
    from regressao.rastro.instrumenta import ESTADO
    nome = projeto.atual().nome
    estado = ESTADO if nome == "e-cidade" else ESTADO.with_name(f"manifesto-{nome}.json")     # um manifesto (cache) por projeto
    res = instrumenta_arvore(raiz, raiz / "tmp" / "ecidade-rastro", forcar=forcar, estado=estado)
    print(res)
    c = containers_do_ambiente()
    for n in (c.ref, c.php_novo):
        servidor.liga_vhost(n)
    return 0 if not res.falhas_lint else 1


def analisa(telas: list[str], saida: Path, instrumentar: bool = True) -> int:
    """Analise completa num comando: instrumenta (incremental), rastreia nos DOIS backends e cruza as causas."""
    from regressao.rastro import cruza
    if instrumentar and _instrumenta():
        print("a instrumentacao teve falhas de lint proprias: o backend de sondas nao e confiavel; siga so com o Xdebug", file=sys.stderr)
    rastreia_telas(telas, saida / "sondas")
    rastreia_telas_xdebug(telas, saida / "xdebug")
    ler = lambda p: cruza.le_relatorio((p / "relatorio.md").read_text(encoding="utf-8", errors="replace"))
    linhas = cruza.cruza(ler(saida / "sondas"), ler(saida / "xdebug"))
    md, _ = cruza.escreve(linhas, saida / "cruzamento")
    print(cruza.resumo(linhas), "->", md)
    return 0


def rodada_cobertura(telas: list[str], saida: Path) -> int:
    """Roda cada tela nos dois runtimes com o Xdebug em modo coverage e escreve cobertura.md. Reinicia o Apache dos dois contêineres
    (ligar e desligar o modo): nao rode junto com uma rodada da bateria."""
    from regressao.rastro import cobertura, lint, xdebug
    c = containers_do_ambiente()
    saida.mkdir(parents=True, exist_ok=True)
    sid = executor.nova_sessao()
    ref, novo = {}, {}
    for n in (c.ref, c.php_novo):
        xdebug.prepara(n)
        cobertura.prepara(n)
        xdebug.modo(n, "cobertura")
    try:
        for t in telas:
            ref = cobertura.junta(ref, cobertura.coleta_requisicao(sid, t, c.ref))
            novo = cobertura.junta(novo, cobertura.coleta_requisicao(sid, t, c.php_novo))
    finally:
        for n in (c.ref, c.php_novo):
            xdebug.modo(n, "off")
    arvore = lint.arquivos_php(raiz_montada(c.php_novo))
    (saida / "cobertura.md").write_text(cobertura.relatorio(ref, novo, arvore, telas), encoding="utf-8")
    cobertura.grava_json(ref, saida / "ref.json"); cobertura.grava_json(novo, saida / "novo.json")
    print("->", saida / "cobertura.md")
    return 0


def main(argv: list[str] | None = None) -> int:
    p = argparse.ArgumentParser(prog="python -m regressao.rastro", description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument("--projeto", metavar="modulo:NOME",
                   help="outro projeto PHP em vez do e-Cidade: um `Projeto` (regressao/rastro/projeto.py) exportado por um modulo importavel")
    sub = p.add_subparsers(dest="cmd", required=True)
    i = sub.add_parser("instrumenta"); i.add_argument("--forcar", action="store_true")
    e = sub.add_parser("equivalencia"); e.add_argument("--amostra", type=int, default=200)
    n = sub.add_parser("analisa", help="analise completa: instrumenta (incremental), rastreia nos dois backends e cruza as causas")
    n.add_argument("telas", nargs="*"); n.add_argument("--saida", type=Path, default=SAIDA_PADRAO)
    n.add_argument("--de-rodada", type=Path, help="pasta de uma rodada da bateria; sem --area usa as telas DIVERGE de todas as areas")
    n.add_argument("--area"); n.add_argument("--sem-instrumentar", action="store_true", help="pula o passo de instrumentacao (arvore ja atual)")
    c = sub.add_parser("cruza", help="compara os relatorios dos backends: sondas (A) x Xdebug (B)")
    c.add_argument("a", type=Path, help="pasta (ou relatorio.md) do backend de sondas")
    c.add_argument("b", type=Path, help="pasta (ou relatorio.md) do backend Xdebug")
    c.add_argument("--saida", type=Path, default=Path("cruzamento"))
    s = sub.add_parser("estatica", help="fase C: lista, so lendo o codigo, os usos de resultado de consulta sem checagem")
    s.add_argument("--saida", type=Path, default=None)
    s.add_argument("--modo", choices=("candidatos", "comparacoes"), default="candidatos",
                   help="candidatos = resultado de consulta sem checagem; comparacoes = == / != / switch com literal (0 == 't' mudou no PHP 8)")
    s.add_argument("--regra", action="append", metavar="NOME",
                   help="roda uma regra do registro (repetivel; saida uniforme em TSV). Sem --regra nem --lista, vale --modo")
    s.add_argument("--lista", action="store_true", help="lista as regras do registro e sai (nao precisa de Docker)")
    ex = sub.add_parser("expressao", help="roda a expressao de cada ponto de comparacao do levantamento nos dois runtimes, com valores candidatos")
    ex.add_argument("levantamento", type=Path, help="TSV do levantamento (ex.: baseline/rastro-comparacoes-conferencia-*.tsv)")
    ex.add_argument("--saida", type=Path, default=Path("comparacoes-expressao.md"))
    g = sub.add_parser("guarda", help="diz, so lendo o codigo, quais pontos do levantamento de comparacoes frouxas ainda estao abertos (sai 1 se algum)")
    g.add_argument("levantamento", type=Path, help="TSV do levantamento (baseline/rastro-comparacoes-conferencia-*.tsv)")
    g.add_argument("--ref", help="le o codigo de um commit/branch (ex.: origin/base-php85) em vez da arvore montada nos contêineres")
    g.add_argument("--repo", type=Path, default=Path.cwd(), help="repositorio git para o --ref")
    g.add_argument("--raiz", type=Path, help="pasta com o codigo (padrao: a montada nos contêineres)")
    g.add_argument("--arquivo", action="append", metavar="TRECHO", help="so os pontos cujo arquivo contem TRECHO (repetivel)")
    g.add_argument("--aceitos", type=Path, metavar="TSV",
                   help="(CI) pontos que JA estavam abertos e podem continuar (arquivo<TAB>expressao): so um ponto aberto fora dessa lista faz sair 1")
    co = sub.add_parser("cobertura", help="cobertura de linha das requisicoes nos dois runtimes (Xdebug coverage) e as linhas que rodam so num lado")
    co.add_argument("telas", nargs="*"); co.add_argument("--arquivo-telas", type=Path, help="uma tela por linha")
    co.add_argument("--saida", type=Path, default=Path("cobertura"))
    li = sub.add_parser("lint", help="php -l na arvore (ou so nos arquivos que o PR muda); sai 1 se um arquivo que nao compila nao estiver em --aceitos")
    li.add_argument("--raiz", type=Path, required=True, help="pasta do codigo (ex.: ecidade)")
    li.add_argument("--php", default="php", help="comando do PHP (ex.: 'docker exec ecidade74_php85 php')")
    li.add_argument("--remoto", help="pasta equivalente a --raiz dentro do contêiner (ex.: /var/www/html)")
    li.add_argument("--mudados", metavar="BASE", help="so os arquivos alterados desde BASE (ex.: origin/base-php85); usa --repo")
    li.add_argument("--repo", type=Path, default=Path.cwd())
    li.add_argument("--prefixo", default="ecidade/", help="pasta do codigo dentro do repositorio, para --mudados")
    li.add_argument("--aceitos", type=Path, metavar="TSV", help="arquivos que ja nao compilam e podem continuar (coluna arquivo)")
    li.add_argument("--paralelo", type=int, default=8)
    rp = sub.add_parser("rastreia-post", help="rastreia os POSTs do catalogo da bateria (restaura as tabelas do caso entre as execucoes)")
    rp.add_argument("telas", nargs="*", help="so estas telas do catalogo (padrao: todas as 'verificado')")
    rp.add_argument("--saida", type=Path, default=Path("rastro-post"))
    rp.add_argument("--todos", action="store_true", help="inclui os 'nao-verificado'")
    r = sub.add_parser("rastreia")
    r.add_argument("telas", nargs="*"); r.add_argument("--saida", type=Path, default=SAIDA_PADRAO)
    r.add_argument("--de-rodada", type=Path); r.add_argument("--area")
    r.add_argument("--backend", choices=("sondas", "xdebug"), default="sondas",
                   help="sondas = arvore instrumentada (padrao); xdebug = trace do Xdebug, sem instrumentar nada")
    a = p.parse_args(argv)
    if a.projeto:
        from regressao.rastro import projeto
        projeto.usar(projeto.carrega(a.projeto))

    if a.cmd == "instrumenta":
        return _instrumenta(a.forcar)
    if a.cmd == "analisa":
        telas = list(a.telas) + (telas_divergentes(a.de_rodada, a.area) if a.de_rodada else [])
        if not telas:
            p.error("informe telas ou --de-rodada")
        return analisa(telas, a.saida, instrumentar=not a.sem_instrumentar)
    if a.cmd == "expressao":
        from regressao.rastro import expressao
        a.saida.write_text(expressao.relatorio_do_levantamento(a.levantamento, containers_do_ambiente()), encoding="utf-8")
        print("->", a.saida)
        return 0
    if a.cmd == "guarda":
        from regressao.rastro import guarda
        pontos = [p for p in guarda.le_pontos(a.levantamento) if not a.arquivo or any(t in p.arquivo for t in a.arquivo)]
        ler = guarda.leitor_de_git(a.repo, a.ref) if a.ref else guarda.leitor_de_diretorio(a.raiz or raiz_montada())
        estados = guarda.confere(pontos, ler)
        print(guarda.tabela(estados), "\n\n" + guarda.resumo(estados))
        if a.aceitos:
            aceitos = guarda.le_aceitos(a.aceitos)
            novos = guarda.abertos_fora_dos_aceitos(estados, aceitos)
            sairam = guarda.aceitos_que_ja_nao_estao_abertos(estados, aceitos)
            for e in novos:
                print(f"::error::ponto aberto que nao estava na lista de aceitos: {e.ponto.arquivo} `{e.ponto.expressao}` ({e.estado})")
            for k in sairam:
                print(f"aviso: {k[0]} `{k[1]}` ja nao esta aberto: pode sair de {a.aceitos.name}")
            return 1 if novos else 0
        return 1 if any(e.estado in ("aberto", "sem-arquivo") for e in estados) else 0
    if a.cmd == "cobertura":
        telas = list(a.telas) + (a.arquivo_telas.read_text().split() if a.arquivo_telas else [])
        if not telas:
            p.error("informe telas ou --arquivo-telas")
        return rodada_cobertura(telas, a.saida)
    if a.cmd == "lint":
        from regressao.rastro import lint
        so = lint.arquivos_mudados(a.repo, a.mudados, a.prefixo) if a.mudados else None
        falhas = lint.lint(a.raiz, a.php, so, a.remoto, a.paralelo)
        olhados = so if so is not None else lint.arquivos_php(a.raiz)
        print(lint.tabela(falhas), f"\n\n{len(olhados)} arquivos olhados | nao compilam: {len(falhas)}")
        if a.aceitos:
            aceitos = lint.le_aceitos(a.aceitos)
            novos = lint.fora_dos_aceitos(falhas, aceitos)
            for f in novos:
                print(f"::error::arquivo que nao compila e nao esta na lista de aceitos: {f.arquivo}: {f.mensagem}")
            for k in lint.aceitos_que_ja_compilam(falhas, aceitos, olhados):
                print(f"aviso: {k} ja compila: pode sair de {a.aceitos.name}")
            return 1 if novos else 0
        return 1 if falhas else 0
    if a.cmd == "rastreia-post":
        rastreia_posts(list(a.telas), a.saida, a.todos)
        return 0
    if a.cmd == "equivalencia":
        res = equivalencia.confere_equivalencia(executor.nova_sessao(), equivalencia.amostra_telas(a.amostra))
        print(f"{res.total} telas | diferentes: {res.diferentes} | instaveis: {len(res.instaveis)}")
        return 0 if not res.diferentes else 1
    if a.cmd == "cruza":
        from regressao.rastro import cruza
        ler = lambda p: cruza.le_relatorio((p / "relatorio.md" if p.is_dir() else p).read_text(encoding="utf-8"))
        linhas = cruza.cruza(ler(a.a), ler(a.b))
        md, _ = cruza.escreve(linhas, a.saida)
        print(cruza.resumo(linhas), "->", md)
        return 0
    if a.cmd == "estatica" and a.lista:
        from regressao.rastro import regras
        print(regras.descricao_das_regras())
        return 0
    if a.cmd == "estatica" and a.regra:
        from regressao.php.arvore import lista_arvore
        from regressao.rastro import regras
        try:
            achados = regras.REGISTRO.roda(lista_arvore(frozenset(), raiz_montada()), a.regra)
        except KeyError as e:
            p.error(str(e.args[0]))
        saida = a.saida or Path("achados-estaticos.tsv")
        regras.escreve_achados(achados, saida)
        print(regras.REGISTRO.resumo(achados), "->", saida)
        return 0
    if a.cmd == "estatica":
        from regressao.php.arvore import lista_arvore
        from regressao.rastro import estatica
        arquivos = lista_arvore(frozenset(), raiz_montada())
        if a.modo == "comparacoes":
            achados = estatica.comparacoes(arquivos)
            saida = a.saida or Path("comparacoes-estaticas.tsv")
            linhas = ["arquivo\tlinha\ttipo\tevidencia\top\texpressao\tliteral"]
            linhas += [f"{arq}\t{c['linha']}\t{c['tipo']}\t{c['evidencia']}\t{c['op']}\t{c['expressao']}\t{c['literal']}"
                       for arq, cs in sorted(achados.items()) for c in sorted(cs, key=lambda c: c["linha"])]
        else:
            achados = estatica.candidatos(arquivos)
            saida = a.saida or Path("candidatos-estaticos.tsv")
            linhas = ["arquivo\tlinha\tfuncao\tvariavel\torigem"]
            linhas += [f"{arq}\t{c['linha']}\t{c['funcao']}\t{c['variavel']}\t{c['origem']}"
                       for arq, cs in sorted(achados.items()) for c in sorted(cs, key=lambda c: c["linha"])]
        saida.write_text("\n".join(linhas) + "\n", encoding="utf-8")
        print(f"{len(linhas) - 1} {a.modo} em {len(achados)} arquivos -> {saida}")
        return 0
    telas = list(a.telas) + (telas_divergentes(a.de_rodada, a.area) if a.de_rodada else [])
    if not telas:
        p.error("informe telas ou --de-rodada")
    (rastreia_telas_xdebug if a.backend == "xdebug" else rastreia_telas)(telas, a.saida)
    return 0


if __name__ == "__main__":
    sys.exit(main())
