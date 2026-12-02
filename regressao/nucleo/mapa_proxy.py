"""Gera o `map-e74.conf` (telas que o proxy da regressao manda ao PHP 8.5) a partir do `docker/proxy/faseb_map.conf` da base-php85.

Sem isto o proxy manda TUDO ao 7.4 e os fluxos de navegador medem 7.4 contra 7.4 (aviso `FLUXOS 7.4 x 7.4`). Com o mapa da migracao, cada tela ja
migrada responde no 8.5 e o fluxo compara o DOM dela com o gravado na referencia.

Uso: python -m regressao.nucleo.mapa_proxy <faseb_map.conf> > regressao/lab/proxy/map-e74.conf   (depois recarregar o proxy: nginx -s reload)
"""
import re
import sys
from pathlib import Path

_ENTRADA = re.compile(r"^\s*([A-Za-z0-9_./-]+\.php)\s+php85;\s*$")


def telas_no_85(texto: str) -> list[str]:
    return sorted({m.group(1) for l in texto.splitlines() if (m := _ENTRADA.match(l))})


def mapa_e74(texto: str, origem: str = "docker/proxy/faseb_map.conf") -> str:
    telas = telas_no_85(texto)
    cab = ("# Telas servidas pelo PHP 8.5 no proxy e74 (uma por linha: `<arquivo.php> php85;`).\n"
           f"# GERADO de {origem} da base-php85 ({len(telas)} telas) por `python -m regressao.nucleo.mapa_proxy`. Nao editar a mao.\n"
           "# Para voltar a medir so a referencia, esvazie o arquivo (deixe so comentarios) e recarregue o proxy.\n")
    return cab + "".join(f"{t:<56} php85;\n" for t in telas)


if __name__ == "__main__":
    sys.stdout.write(mapa_e74(Path(sys.argv[1]).read_text(encoding="utf-8")))
