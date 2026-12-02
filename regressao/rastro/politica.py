"""O que e do e-Cidade no rastreio diferencial (o nucleo generico esta em `regressao/dataflow`)."""
import re

from regressao.dataflow import Politica
from regressao.nucleo.normaliza import normaliza
from regressao.rastro.executor import corpo_normalizado

# Valores que variam sozinhos entre duas requisicoes feitas com segundos de diferenca (nao e culpa da migracao):
_HORA = re.compile(rb"\b\d{2}:\d{2}:\d{2}\b")                  # date("H:i:s") em libs/db_libsession.php:51
_TEMPORARIO = re.compile(rb"tmp/docTemplate\d+")               # nome de arquivo com timestamp (model/documentoTemplate.model.php)
_EPOCH = re.compile(rb"(?<!\d)1[5-9]\d{8}(?!\d)")              # time() em libs/db_usuariosonline.php:41 (2017 em diante, 10 digitos)


def normaliza_valor(b: bytes) -> bytes:
    """Normalizacao do RESUMO de um valor do rastro: a da bateria mais hora do relogio, time() e temporario com timestamp."""
    b = _EPOCH.sub(b"EPOCH", _HORA.sub(b"HH:MM:SS", b))
    return normaliza(_TEMPORARIO.sub(b"tmp/docTemplate#", b))

# Avisos que nao mudam o comportamento (depreciacao, notice): informativos, nunca candidatos a causa.
AVISOS_INFORMATIVOS = frozenset({"deprecated", "user_deprecated", "notice", "user_notice", "strict"})

# Infraestrutura do e-Cidade/vendor: divergencias de INICIALIZACAO (ordem do autoloader, chaves novas de funcoes do PHP, objeto de
# sessao) que quase nunca explicam uma diferenca de comportamento. Sem sintoma, nao podem ser apontadas como causa.
INFRA = ("src/V3/", "src/Core/", "config/", "app.php", "FrontController.php", "definitions.php", "bootstrap.php",
         "libs/db_usuariosonline.php")          # registro de "usuarios online": grava conforme o relogio, varia entre requisicoes

ECIDADE = Politica(
    normaliza_valor=normaliza_valor,      # a da bateria (data/hora e ids por requisicao saem) mais hora do relogio e temporarios
    normaliza_corpo=corpo_normalizado,    # idem, e a porta do vhost que a pagina de erro imprime
    prefixos_infra=INFRA,
    trechos_infra=("vendor/",),
    avisos_informativos=AVISOS_INFORMATIVOS,
    tipos_suspeitos=frozenset({"q"}),     # `q` = resultado de `==`/`!=` com literal (0 == 't' mudou no PHP 8)
    rotulo_ref="7.4",
    rotulo_alvo="8.5",
)
