# Acrescenta telas ao faseb_map_abas.txt e as MESMAS entradas ao faseb_map.conf, sem regerar o map do banco local
# (o menu do banco local difere do banco que gerou o map: regerar tiraria 176 telas ja roteadas, e o rotear.py
# recusa). O que o gerador faria com a lista de abas nova e exatamente isto: cada aba que existe em disco e nao e
# tela de menu vira "<tela> php85;". Valida e aplica pelo proprio rotear.aplicar() (nginx -t descartavel,
# recriar o proxy, conferir o cabecalho). uso (raiz do repo): python3 scratchpad/rotear_abas_sem_regerar.py <lista> [--aplicar]
import os, re, sys
sys.path.insert(0, os.path.join(os.getcwd(), "scratchpad"))
import rotear as R

lista, aplicar_ = sys.argv[1], "--aplicar" in sys.argv
pedidas = [l.strip().lower() for l in open(lista) if l.strip()]
disco = {f.lower(): f for f in os.listdir(R.ECIDADE)}
assert all(t in disco for t in pedidas), [t for t in pedidas if t not in disco]

abas_txt = R.ler(R.ABAS)
abas_atuais = {l.split("#")[0].strip().lower() for l in abas_txt.splitlines() if l.split("#")[0].strip()}
map_txt = R.ler(R.MAP)
no_map = R.entradas_map()
novas = [t for t in pedidas if t not in no_map]
ja = [t for t in pedidas if t in no_map]
print(f"pedidas {len(pedidas)}, ja no map {len(ja)}, novas {len(novas)}")
if not novas:
    sys.exit(0)

novo_abas = abas_txt.rstrip("\n") + "\n" + "\n".join(t for t in novas if t not in abas_atuais) + "\n"
cab, corpo = map_txt.split("\n\n", 1)
linhas = [l for l in corpo.splitlines() if l.strip()]
nomes = [re.match(r"\s+(\S+)\s+php85;", l).group(1) for l in linhas]
# bloco de abas = sufixo do map com nomes da lista de abas (o gerador emite menu ordenado + abas ordenadas)
i = len(nomes)
while i > 0 and nomes[i - 1] in abas_atuais:
    i -= 1
bloco = sorted(set(nomes[i:]) | set(novas))
novas_linhas = linhas[:i] + [f"    {t:46s} php85;" for t in bloco]
m = re.search(r"= (\d+) telas de menu \+ (\d+) abas de faseb_map_abas.txt = (\d+) entradas\.", cab)
n_abas = len({l.split("#")[0].strip().lower() for l in novo_abas.splitlines() if l.split("#")[0].strip()})
cab = cab[:m.start()] + f"= {m.group(1)} telas de menu + {n_abas} abas de faseb_map_abas.txt = {len(novas_linhas)} entradas." + cab[m.end():]
novo_map = cab + "\n\n" + "\n".join(novas_linhas) + "\n"

antes, depois = no_map, {re.match(r"\s+(\S+)\s+php85;", l).group(1) for l in novas_linhas}
assert antes <= depois and depois - antes == set(novas), "o map so pode ganhar as telas pedidas"
print(f"map: {len(antes)} -> {len(depois)} entradas (+{len(depois - antes)}, -0); cabecalho: {m.group(0)} -> {cab[m.start():].splitlines()[0]}")
if not aplicar_:
    print("nada alterado; para aplicar: --aplicar")
    sys.exit(0)
conferir = [("login.php", "7.4")] + [(disco[n], "8.5") for n in novas[:4]] + [(f"w/2/{disco[novas[0]]}", "8.5")]
R.aplicar({R.MAP: novo_map, R.ABAS: novo_abas}, conferir)
