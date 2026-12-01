# Issue #84 (RH): as 3 telas que restavam depois da #96

Base: `base-php85` em 01/12/2026. A #96 resolveu 4 das 7 telas da #84; restavam
`pes4_geracaoarquivorefeisul.RPC.php`, `lic1_trocpcorcamtroca001.php` e `pes2_osocontramatricial002.php`.

## 1. `ext/php/PHPExcel.phar` (a 12ª lacuna da `base-php84`, refeita sobre esta base)

Só `pes4_geracaoarquivorefeisul.RPC.php` carrega o `.phar`. No 8.5 o `require` dele já dava `ParseError` em
`PHPExcel/Shared/String.php:529` (`$s{...}`).

- Extraído com o 7.4 (`Phar::extractTo`): 228 entradas, 189 `.php`, nenhuma comprimida, alias `PHPExcel.phar`,
  assinatura SHA-1. `php -l`: **19 falham no 8.5** e **1 falha também no 7.4**
  (`PHPExcel/Calculation/Functions.php:581`, `break` fora de laço depois de um `return`).
- **O `break` fica.** A `base-php84` o removeu porque o 5.6 só falhava ao executá-lo; o 7.4 recusa o arquivo ao
  compilar. Mantido, o 8.5 falha no mesmo arquivo, linha e mensagem que a referência.
- Rector 2.8.5 (reinstalado em `ecidade/tmp/rector/`), configuração temporária só com
  `CurlyToSquareBracketArrayStringRector`: os 19 arquivos, 0 na segunda rodada. Conferido linha a linha: 163 linhas,
  a única mudança é `{`→`[` e `}`→`]`.
- À mão, as 2 que o 8 exige: `Reader/OOCalc.php:548` (`implode($dataArray, "\n")`, ordem antiga, `TypeError` no 8) e
  `Shared/PCLZip/pclzip.lib.php:215` (construtor PHP 4 `PclZip()` → `__construct`; ninguém o chama pelo nome antigo).
- Fora, de propósito: `OptionalParametersAfterRequiredRector` (8 arquivos; no 8.5 só `Deprecated`) e o
  `implode` de um argumento em `CalcEngine/Logger.php` (válido no 8; a regra é de estilo).
- Reempacotado com o 7.4 (`scratchpad/phar_reempacota.php`): mesmas 228 entradas na mesma ordem, mesmo stub, alias e
  SHA-1. Extraído de novo, é idêntico à pasta portada; difere do original só nos 21 arquivos alterados. Tamanho
  3.808.876 → 3.808.881 bytes (`PclZip` → `__construct`). md5 `fc2df8dd…` → `3358a73b…`.
- `php -l` dos 189 depois: **1 falha nos dois** (o `Functions.php`, mesma mensagem).

**Defeito do 7.4, registrado e não corrigido:** o escritor Excel5 sempre carrega `PHPExcel_Calculation_Functions`
ao salvar (`Writer/Excel5.php:125`). Logo, **no 7.4 a tela não consegue gerar o arquivo da Refeisul em caso nenhum**.
Com o `.phar` portado, o 8.5 morre no mesmo ponto (`scratchpad/teste_refeisul.php`, o mesmo caminho do
`EmissaoArquivoRefeisul::gerar()`, sem banco: original no 7.4 = portado no 7.4 = portado no 8.5, todos com
`'break' not in the 'loop' or 'switch' context ... Functions.php on line 581`).

Tela: passo 7 (GET) idêntica; POST real `json={"exec":"gerarArquivo"}` idêntico nos dois (para antes, na mensagem de
configuração ausente do código da empresa, como na `base-php84`).

## 2. As duas telas que variam sozinhas

- `lic1_trocpcorcamtroca001.php`: a resposta traz `Sfdump("sf-dump-<número aleatório>")`, que muda a cada chamada
  também no 7.4. Trocado o número por um marcador, 7.4 e 8.5 são **idênticos** (0 linhas diferentes).
- `pes2_osocontramatricial002.php`: despeja `$_SERVER` e o ambiente. Tudo o que difere é do contêiner, não do código:
  porta e host (8080 × 8085), Apache 2.4.52 Ubuntu × 2.4.71 Debian, `PATH`, `SERVER_ADDR`, `SERVER_ADMIN`,
  `REMOTE_PORT`, `REQUEST_TIME_FLOAT` e as variáveis `DB_*`, que o contêiner do 7.4 define e o do 8.5 não.
  Observação de ambiente (fora desta issue): código que leia `DB_*` do ambiente (ex.: `env("DB_HOST")` em
  `model/documentoTemplate.model.php`, quando `$conn` está vazio) não as acha no 8.5.

## Roteamento

As 3 entraram no `faseb_map` (`rotear.py abas`) e respondem com `X-Ecidade-Runtime: PHP-8.5`.
