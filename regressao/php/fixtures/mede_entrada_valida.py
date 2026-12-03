"""Compara 7.4 x 8.5 nas telas do Censo/importacao COM arquivo de entrada valido (fixture ficticia).

Pre-requisito: python -m regressao.php.fixtures.gera_censo_ficticio <ecidade/tmp/regressao_censo_ficticio.txt do checkout montado nos
dois runtimes>. NAO rodar com a rodada completa em andamento (usa os mesmos alvos e o banco). Uso, a partir da raiz do repo:
    PYTHONPATH=$PWD python -m regressao.php.fixtures.mede_entrada_valida
Cada linha: tela, parametros, 7.4 (http/bytes/tempo), 8.5 (idem) e se o corpo normalizado e igual. Nada aqui e aprovacao."""
import hashlib
import re
import subprocess
import sys
import time

from regressao.php import telas as T

ARQ = "tmp/regressao_censo_ficticio.txt"
CASOS = [
    ("edu4_verifexportcenso002.php", {"arquivogerado": ARQ}),
    ("edu4_verifexportcenso003.php", {"registro": "00", "arquivogerado": ARQ}),
    ("edu4_verifexportcenso003.php", {"registro": "10", "arquivogerado": ARQ}),
    ("edu4_verifexportcenso003.php", {"registro": "20", "arquivogerado": ARQ}),
    ("edu4_verifexportcenso003.php", {"registro": "21", "codigoturma": "9001", "arquivogerado": ARQ}),
    ("edu4_verifexportcenso003.php", {"registro": "30", "codigodocente": "5001", "arquivogerado": ARQ}),
    ("edu4_verifexportcenso003.php", {"registro": "81", "codigoturma": "9001", "arquivogerado": ARQ}),
    ("edu4_importarcodigoinep002.php", {"arquivo_erro": ARQ}),
    ("edu4_importarcodigoinep_2009_002.php", {"arquivo_erro": ARQ}),
    ("edu4_importarmatriculainep002.php", {"arquivo_erro": ARQ}),
    ("edu4_exportarsituacaoaluno002.php", {"arquivo_erro": ARQ}),
    ("edu4_atualizacadastrocenso_2009_002.php", {"arquivo_erro": ARQ}),
    ("edu4_atualizacadastrocenso002.php", {"sArquivoErro": ARQ}),
    ("edu4_importacaoatualizacaoaluno002.php", {"sArquivoErro": ARQ}),
]
ALVOS = [("7.4", 8074), ("8.5", 8185)]
NORMA = [(rb"/(CreationDate|ModDate) ?\(D:[0-9]{14}[^)]*\)", b"/DateX"), (rb"sid=[0-9a-f]{8,}", b"sid=X"),
         (rb"[0-9a-f]{32}", b"MD5X")]


def mede(sid: str, porta: int, tela: str, params: dict) -> tuple[str, int, float, str]:
    T.restaura_sessao(sid)
    qs = "&".join(f"{k}={v}" for k, v in params.items())
    t0 = time.time()
    r = subprocess.run(["curl", "-s", "-m", "75", "-b", f"ECIDADEWINDOWMAIN={sid}", "-w", "\n@@%{http_code}",
                        f"http://localhost:{porta}/{tela}?{qs}"], capture_output=True)
    corpo, _, cod = r.stdout.rpartition(b"\n@@")
    for rx, sub in NORMA:
        corpo = re.sub(rx, sub, corpo)
    return cod.decode() or "000", len(corpo), time.time() - t0, hashlib.sha256(corpo).hexdigest()[:12]


def main() -> int:
    sid = T.nova_sessao_paralela()
    if not sid:
        print("sem sessao")
        return 2
    for tela, params in CASOS:
        res = [mede(sid, p, tela, params) for _n, p in ALVOS]
        igual = "IGUAL" if res[0][1:2] == res[1][1:2] and res[0][3] == res[1][3] and res[0][0] != "000" else "DIFERENTE"
        pr = ",".join(f"{k}={v}" for k, v in params.items() if k != "arquivogerado" and k != "arquivo_erro" and k != "sArquivoErro")
        print(f"{tela} [{pr}] 7.4={res[0][0]}/{res[0][1]}B/{res[0][2]:.0f}s 8.5={res[1][0]}/{res[1][1]}B/{res[1][2]:.0f}s {igual}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
