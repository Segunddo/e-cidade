# Rodada completa de 03/12/2026 00:50-03:00 (base-php85 `6fcd76f04`, #117)

Base `6fcd76f04` (merge do #117: PHP8-116 texto de erro do PHP 7.4 nas respostas JSON, PHP8-117 `mb_check_encoding`, PHP8-118 baseline do historico da divida). Alvo Laravel: base pura, :8187 em `~/wtlarbase2`.
Duracao 2h09, saida 2 (ERRO_AMBIENTE). Nada aqui e aprovacao.

| | 22:26 (#116) | 00:50 (#117) |
|---|---|---|
| PHP IDENTICO | 51525 | **51528** |
| PHP DIVERGE | 5 | **4** |
| PHP INCONCLUSIVO / ERRO_AMBIENTE | 894 / 11 | 893 / 10 |
| Laravel IDENTICO | 716 | 716 |
| Laravel DIVERGE | 149 | **35** |
| Laravel INCONCLUSIVO | 127 | **241** |
| Fluxos | 32 IDENTICO | 32 IDENTICO |

## Laravel: o #117 zerou o texto de erro, mas o resultado e "nao exercitado", nao "igual"

- **Nenhum caso IDENTICO piorou** (716 antes e depois).
- **114 DIVERGE viraram INCONCLUSIVO, nenhum virou IDENTICO.** Em todos o motivo e "HTTP 500 nos dois lados: o caso nao foi exercitado": o 8.5 passou a devolver o mesmo texto de erro do 7.4, e as duas
  versoes respondem 500. Ficou igual na falha; a bateria nao prova que a rota funcione. Isso responde as 94 de texto de erro do PHP 8 e as 5 de `Class not found`: deixaram de divergir, mas nao ficaram IDENTICO.
- INCONCLUSIVO subiu de 127 para 241 (240 por "HTTP 500 nos dois lados" e 1 por resposta sem conteudo).
- **35 DIVERGE restantes:** 31 Guzzle/cURL, 3 console (`console-list`, `console-env`, `console-migrate-status`: o texto do artisan do Laravel 13 difere do Laravel 8, ex. "Current application environment: local"
  contra "INFO The application environment is [local]") e 1 outra.
- **POST `lancamento-historico/dividas`:** continua DIVERGE nesta rodada. A baseline que o PHP8-118 regravou estava na base, mas o harness desta rodada ainda usava a baseline antiga (a referencia devolve o texto
  "Argument 1 passed to ...cleanBindings()"; o 8.5 devolve "Informe a lista de dividas."). Corrigido depois: a baseline da base e o teste de login direto foram trazidos para a `regressao-php74` (`regressao/baseline/laravel/` e `test_login_direto.py`).
  Nao medido: o veredito desse caso com a baseline nova.
- Rota de cidades: IDENTICO.

## PHP

- Nenhum IDENTICO piorou. PHP8-117 (`mb_check_encoding`) nao mudou nenhum veredito no PHP.
- `con3_usuonline002` voltou a IDENTICO (tela instavel), `fis2_emiteaidof002` IDENTICO e `mer3_mer_nutriitem002` IDENTICO (oscilam entre rodadas).
- **4 DIVERGE:** `soc2_declaracaoinss002`, `orc2_receitasDespesasPrevidenciariasServidores002` e `pes2_osocontramatricial002` (as tres conhecidas e explicadas) e `con4_dbProcesso.RPC` (200 no 7.4 e 500 no 8.5; intermitente; sem explicacao).
- **10 ERRO_AMBIENTE:** as 10 telas que penduram (`con4_gerenciadortarefas002`, `edu4_verifexportcenso002`, `rec2_espelhoponto002` e as 7 do Censo).
