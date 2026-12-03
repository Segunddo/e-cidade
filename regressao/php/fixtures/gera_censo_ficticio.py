"""Gera um arquivo de exportacao do Censo Escolar (registros separados por '|') com dados INVENTADOS.

Serve de entrada valida para as telas edu4_verifexportcenso002/003, que hoje so sao exercitadas sem arquivo
(caminho invalido) e por isso travam no 7.4. Nenhum dado e de pessoa real. Uso:
    python -m regressao.php.fixtures.gera_censo_ficticio [destino]   (padrao: ecidade/tmp/regressao_censo_ficticio.txt)
As telas recebem o caminho por GET (`arquivogerado=tmp/regressao_censo_ficticio.txt`)."""
import sys
from pathlib import Path

# numero de campos de cada registro: maior indice lido em edu4_verifexportcenso003.php, mais 1
CAMPOS = {"00": 34, "10": 110, "20": 40, "30": 15, "40": 12, "50": 26, "51": 21, "60": 18, "70": 29, "80": 12}


def registro(tipo: str, **posicoes: str) -> str:
    campos = [""] * CAMPOS[tipo]
    campos[0] = tipo
    for i, v in posicoes.items():
        campos[int(i[1:])] = v
    return "|".join(campos) + "|"


def linhas() -> list[str]:
    turma, aluno, docente = "9001", "7001", "5001"
    return [
        registro("00", c1="99999999", c2="ESCOLA MUNICIPAL FICTICIA", c3="99"),
        registro("10", c1="99999999"),
        registro("20", c1="99999999", c3=turma, c4="TURMA FICTICIA A", c9="0"),
        registro("30", c1="99999999", c3=docente, c4="DOCENTE FICTICIO"),
        registro("40", c1="99999999", c3=docente),
        registro("50", c1="99999999", c3=docente),
        registro("51", c1="99999999", c3=turma, c4=docente),
        registro("60", c1="99999999", c3=aluno, c4="ALUNO FICTICIO"),
        registro("70", c1="99999999", c3=aluno),
        registro("80", c1="99999999", c3=turma, c4=aluno),
    ]


def main(destino: str | None = None) -> Path:
    alvo = Path(destino or Path(__file__).resolve().parents[3] / "ecidade" / "tmp" / "regressao_censo_ficticio.txt")
    alvo.parent.mkdir(parents=True, exist_ok=True)
    alvo.write_bytes(("\r\n".join(linhas()) + "\r\n").encode("latin-1"))
    return alvo


if __name__ == "__main__":
    print(main(sys.argv[1] if len(sys.argv) > 1 else None))
