"""O que e do e-Cidade no rastreio diferencial (o nucleo generico esta em `regressao/dataflow`)."""
from regressao.dataflow import Politica
from regressao.nucleo.normaliza import normaliza
from regressao.rastro.executor import corpo_normalizado

# Avisos que nao mudam o comportamento (depreciacao, notice): informativos, nunca candidatos a causa.
AVISOS_INFORMATIVOS = frozenset({"deprecated", "user_deprecated", "notice", "user_notice", "strict"})

# Infraestrutura do e-Cidade/vendor: divergencias de INICIALIZACAO (ordem do autoloader, chaves novas de funcoes do PHP, objeto de
# sessao) que quase nunca explicam uma diferenca de comportamento. Sem sintoma, nao podem ser apontadas como causa.
INFRA = ("src/V3/", "src/Core/", "config/", "app.php", "FrontController.php", "definitions.php", "bootstrap.php")

ECIDADE = Politica(
    normaliza_valor=normaliza,            # mesma normalizacao da bateria: data/hora e ids por requisicao saem
    normaliza_corpo=corpo_normalizado,    # idem, e a porta do vhost que a pagina de erro imprime
    prefixos_infra=INFRA,
    trechos_infra=("vendor/",),
    avisos_informativos=AVISOS_INFORMATIVOS,
    tipos_suspeitos=frozenset({"q"}),     # `q` = resultado de `==`/`!=` com literal (0 == 't' mudou no PHP 8)
    rotulo_ref="7.4",
    rotulo_alvo="8.5",
)
