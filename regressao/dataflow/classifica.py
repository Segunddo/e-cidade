"""Classifica uma execucao a partir dos rastros da referencia (duas execucoes) e do alvo e das respostas finais.

REGRA: divergiu no meio mas o resultado final e igual -> correto (RECONVERGENTE, so informativo); divergiu e o resultado
final difere -> defeito (CAUSAL): apontar a PRIMEIRA divergencia que nao reconverge e a cadeia de atribuicoes que levou ao valor errado.

RUIDO: o que ja difere entre as DUAS execucoes da referencia (`ref` x `ref2`) varia sozinho (data, ordem, ids) e nao e culpa da migracao.
TRUNCADO: rastro cortado (teto de eventos) nunca e RECONVERGENTE nem IDENTICO: o veredito e INCONCLUSIVO.
CADEIA: segue para tras, por NOME de variavel dentro do mesmo arquivo, as atribuicoes que alimentaram a divergencia causal
(`le` diz quais variaveis uma sonda le; `le_linha`, quais uma linha le). Nao e analise de fluxo de dados completa.

O que e do projeto (normalizacao, infraestrutura, avisos inofensivos) entra por `Politica`; sem ela nada e assumido.
"""
from dataclasses import dataclass, field
from typing import Callable

from regressao.dataflow.alinha import NEUTRA, Divergencia, alinha, alinha_completo
from regressao.dataflow.evento import Evento
from regressao.dataflow.politica import Politica

PROFUNDIDADE_CADEIA = 20


def diferenca_da_resposta(resp_ref: tuple[int, bytes], resp_alvo: tuple[int, bytes], max_linhas: int = 6,
                          politica: Politica = NEUTRA) -> list[str]:
    """Primeiras linhas (normalizadas) em que a resposta da referencia e a do alvo diferem. `-` = so na referencia, `+` = so no alvo."""
    import difflib
    a = politica.normaliza_corpo(resp_ref[1]).decode("latin-1").splitlines()
    b = politica.normaliza_corpo(resp_alvo[1]).decode("latin-1").splitlines()
    saida = [f"HTTP {resp_ref[0]} ({politica.rotulo_ref}) x {resp_alvo[0]} ({politica.rotulo_alvo})"] if resp_ref[0] != resp_alvo[0] else []
    for l in difflib.unified_diff(a, b, lineterm="", n=0):
        if l.startswith(("---", "+++", "@@")):
            continue
        saida.append(l[:160])
        if len(saida) >= max_linhas:
            break
    return saida


@dataclass
class Resultado:
    veredito: str                                   # IDENTICO | DIVERGE-RECONVERGENTE | DIVERGE-CAUSAL | INCONCLUSIVO
    causal: Divergencia | None = None
    sintoma: Divergencia | None = None              # primeira excecao/fatal so de um lado: onde a execucao ESTOUROU
    cadeia: list = field(default_factory=list)      # Evento (do alvo), em ordem cronologica
    reconvergentes: list = field(default_factory=list)
    outras: list = field(default_factory=list)      # divergencias que nao reconvergem mas nao ligam ao sintoma (informativo)
    diff_resposta: list = field(default_factory=list)   # primeiras linhas em que a RESPOSTA difere (sem excecao a explicar)
    suspeitas: list = field(default_factory=list)   # divergencias de tipo so-suspeito (ex.: comparacao que mudou): sempre listadas, causa so se nao ha mais nada
    ruido: list = field(default_factory=list)
    truncado: bool = False
    nota: str = ""


def _reconverge(d: Divergencia, pares: list) -> bool:
    """A variavel/chamada voltou a ter o mesmo valor em algum ponto POSTERIOR do rastro?"""
    if d.motivo != "valor" or d.tipo not in ("a", "c", "r", "b"):
        return False                                # aviso, excecao, evento so de um lado: comportamento, nao valor
    for r, a, ordem in pares:
        if ordem <= d.ordem or r.arquivo != d.arquivo or r.tipo != d.tipo:
            continue
        if d.tipo == "a":
            mesmo = r.nome == d.nome
        elif d.sonda:                                   # backend de sondas: a mesma sonda
            mesmo = r.sonda == d.sonda
        else:                                           # backend sem sonda: a mesma chamada na mesma linha
            mesmo = (r.nome, r.linha) == (d.nome, d.linha)
        if mesmo:
            return True
    return False


def cadeia_causal(causal: Divergencia, alvo: list[Evento], le: Callable[[str, int], list[str]]) -> list[Evento]:
    """Atribuicoes (do alvo) que alimentaram a sonda causal, de tras para frente por nome de variavel."""
    ponte = [e for e in alvo if e.arquivo == causal.arquivo and e.sonda == causal.sonda and e.sonda]
    inicio = ponte[causal.ocorrencia] if causal.ocorrencia < len(ponte) else (ponte[-1] if ponte else None)
    if inicio is None:
        return []
    faltam = set(le(causal.arquivo, causal.sonda))
    cadeia: list[Evento] = []
    for e in reversed([x for x in alvo if x.seq < inicio.seq and x.arquivo == causal.arquivo]):
        if len(cadeia) >= PROFUNDIDADE_CADEIA or not faltam:
            break
        if e.tipo == "a" and e.nome in faltam:
            cadeia.append(e)
            faltam.discard(e.nome)
            faltam |= set(le(e.arquivo, e.sonda))
    return list(reversed(cadeia))


def classifica(ref: list[Evento], alvo: list[Evento], ref2: list[Evento], resp_ref: tuple[int, bytes],
               resp_alvo: tuple[int, bytes], le: Callable[[str, int], list[str]] = lambda a, s: [],
               le_linha: Callable[[str, int], list[str]] | None = None, artefato: Callable | None = None,
               politica: Politica = NEUTRA) -> Resultado:
    """`artefato(d)`: divergencias que sao defeito do proprio trace (ex.: instrumento que nao registra certa chamada) viram ruido, nunca causa."""
    truncado = any(e.tipo == "T" for e in (*ref, *alvo))
    if truncado:   # nunca conclui nada: nem gasta tempo/memoria alinhando rastros que bateram no teto
        return Resultado("INCONCLUSIVO", truncado=True,
                         nota="rastro truncado (teto de eventos): nao da para concluir; a tela repete muito (laco longo)")
    divs, pares = alinha_completo(ref, alvo, politica)
    chaves_ruido = {d.chave for d in alinha(ref, ref2, politica)}
    ruido = [d for d in divs if d.chave in chaves_ruido or (artefato and artefato(d))]
    reais = [d for d in divs if d not in ruido]
    finais_iguais = (resp_ref[0], politica.normaliza_corpo(resp_ref[1])) == (resp_alvo[0], politica.normaliza_corpo(resp_alvo[1]))
    reconv = [d for d in reais if _reconverge(d, pares)]
    sem_volta = [d for d in reais if d not in reconv]

    if not reais:
        if finais_iguais:
            return Resultado("IDENTICO", ruido=ruido)
        return Resultado("INCONCLUSIVO", ruido=ruido, diff_resposta=diferenca_da_resposta(resp_ref, resp_alvo, politica=politica),
                         nota="a resposta difere mas o rastro e igual: a diferenca esta em codigo sem sonda")
    if finais_iguais:
        # Resposta igual por ser a pagina de erro generica: se uma das execucoes terminou em excecao que a outra nao teve (ou teve outra),
        # a igualdade nao prova que o resultado e o mesmo. Continua RECONVERGENTE (nao muda o veredito), mas com sintoma e nota.
        sintoma_igual = next((d for d in reais if d.tipo == "e"), None)
        return Resultado("DIVERGE-RECONVERGENTE", reconvergentes=reais, ruido=ruido, sintoma=sintoma_igual,
                         suspeitas=[d for d in reais if d.tipo in politica.tipos_suspeitos and not politica.e_infra(d)],
                         nota=("a resposta final e igual, mas uma execucao terminou em excecao diferente da outra (pagina de erro generica): "
                               "a igualdade nao prova o mesmo resultado") if sintoma_igual else "")
    candidatas = [d for d in sem_volta if politica.comportamental(d)] or [d for d in reais if politica.comportamental(d)] or reais
    sintoma = next((d for d in reais if d.tipo == "e"), None)
    nota = "" if sem_volta else "toda divergencia voltou a igualar; a primeira foi escolhida"
    if sintoma is not None:
        nomes = _nomes_lidos_na_linha(sintoma, ref, alvo, le, le_linha)
        # Segue os dados ATE o sintoma: a causa e a divergencia (que nao reconverge) numa variavel que alimenta a linha que estourou.
        # So conta diferenca de VALOR na mesma ocorrencia: uma atribuicao que so existe de um lado e diferenca de fluxo/contagem
        # (e as vezes de versao do instrumento), nao um valor errado que alimentou o sintoma.
        alimentam = [d for d in candidatas if d.tipo == "a" and d.motivo == "valor" and d.arquivo == sintoma.arquivo and d.nome in nomes]
        causal = alimentam[0] if alimentam else sintoma
        cadeia = cadeia_de_nomes(nomes, alvo or ref, sintoma.arquivo, le, le_linha)
        # A chamada que lancou a excecao so aparece na referencia (no alvo ela nao chegou a retornar): e parte do sintoma, nao "outra".
        outras = [d for d in candidatas if d is not causal and d is not sintoma
                  and (d.arquivo, d.linha) != (sintoma.arquivo, sintoma.linha)]
        # Mais relevantes primeiro: no mesmo arquivo do sintoma e mais perto dele (o ruido de inicializacao vem por ultimo).
        outras.sort(key=lambda d: (d.arquivo != sintoma.arquivo, -d.ordem))
        if not alimentam:
            nota = ("a causa e o proprio sintoma: a versao nova endureceu esse erro; os dados que chegaram a ele estao na cadeia"
                    if sintoma.motivo == "aviso_x_excecao" else nota)
        return Resultado("DIVERGE-CAUSAL", causal=causal, sintoma=sintoma, cadeia=cadeia, reconvergentes=reconv,
                         ruido=ruido, outras=outras, nota=nota)
    # Sem excecao/fatal: a resposta difere "em silencio". So divergencias FORA da infraestrutura podem ser apontadas como causa.
    # As de tipo so-suspeito (ex.: resultado de uma comparacao) so viram causa se nao houver nenhuma divergencia firme.
    suspeitas = [d for d in reais if d.tipo in politica.tipos_suspeitos and not politica.e_infra(d)]
    do_codigo = [d for d in candidatas if not politica.e_infra(d)]
    # Ordem de preferencia para a causa: divergencia de dado/fluxo > comparacao que mudou > aviso so de um lado (um aviso novo costuma ser
    # consequencia, ou ruido da versao; uma comparacao que mudou e uma mudanca de semantica certa).
    firmes = [d for d in do_codigo if d.tipo not in politica.tipos_suspeitos and d.tipo != "w"]
    so_suspeitas = [d for d in do_codigo if d.tipo in politica.tipos_suspeitos]
    escolhas = firmes or so_suspeitas or do_codigo
    if not escolhas:
        return Resultado("INCONCLUSIVO", reconvergentes=reconv, ruido=ruido, outras=candidatas, suspeitas=suspeitas,
                         diff_resposta=diferenca_da_resposta(resp_ref, resp_alvo, politica=politica),
                         nota="a resposta difere sem excecao e as divergencias do rastro sao so de infraestrutura, "
                              "que nao explicam a diferenca: compare as linhas da resposta")
    causal = escolhas[0]
    if not firmes and causal in so_suspeitas:
        nota = (nota + " | " if nota else "") + "nenhuma divergencia de dado ou de fluxo: a causa e o resultado de uma comparacao que mudou"
    return Resultado("DIVERGE-CAUSAL", causal=causal, cadeia=cadeia_causal(causal, alvo, le), reconvergentes=reconv,
                     ruido=ruido, outras=[d for d in candidatas if d is not causal], suspeitas=suspeitas,
                     diff_resposta=diferenca_da_resposta(resp_ref, resp_alvo, politica=politica), nota=nota)


def _lidas(e: Evento, le: Callable[[str, int], list[str]], le_linha: Callable[[str, int], list[str]] | None) -> list[str]:
    """Variaveis lidas por um evento: pela sonda (backend de sondas) ou pela LINHA, via analise estatica (backend sem sonda)."""
    if e.sonda:
        return le(e.arquivo, e.sonda)
    return le_linha(e.arquivo, e.linha) if le_linha else []


def _nomes_lidos_na_linha(sintoma: Divergencia, ref: list[Evento], alvo: list[Evento], le: Callable[[str, int], list[str]],
                          le_linha: Callable[[str, int], list[str]] | None = None) -> set[str]:
    """Variaveis lidas na linha do sintoma: pelas sondas que existem ali (em qualquer dos dois rastros) e/ou pela analise estatica."""
    nomes: set[str] = set()
    for e in (*ref, *alvo):
        if e.sonda and e.arquivo == sintoma.arquivo and e.linha == sintoma.linha:
            nomes |= set(le(e.arquivo, e.sonda))
    if le_linha:
        nomes |= set(le_linha(sintoma.arquivo, sintoma.linha))
    return nomes


def cadeia_de_nomes(nomes: set[str], trace: list[Evento], arquivo: str, le: Callable[[str, int], list[str]],
                    le_linha: Callable[[str, int], list[str]] | None = None) -> list[Evento]:
    """Ultima atribuicao de cada variavel em `nomes` (e, transitivamente, das que ela leu), em ordem cronologica."""
    faltam = set(nomes)
    cadeia: list[Evento] = []
    for e in reversed([x for x in trace if x.arquivo == arquivo and x.tipo == "a"]):
        if len(cadeia) >= PROFUNDIDADE_CADEIA or not faltam:
            break
        if e.nome in faltam:
            cadeia.append(e)
            faltam.discard(e.nome)
            faltam |= set(_lidas(e, le, le_linha))
    return list(reversed(cadeia))
