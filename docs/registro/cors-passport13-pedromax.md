> HISTORICO da validacao isolada. A validacao conjunta atual dos PRs #89/#90 esta em [integracao-pr89-pr90.md](integracao-pr89-pr90.md). As configuracoes do provider descritas abaixo foram reduzidas na revisao para evitar duplicacao.

# PHP8-38 / PHP8-39 - CORS e Passport 13

Proposta complementar para a Issue #33. A atribuicao da frente consta na Issue #34; esta entrega deve ficar em Draft para revisao do responsavel. Base conferida: 92187f10041d20884299a23c2efc735393febde8. Fontes validados no commit 4fdfa645cc874c2edba9dc30ccae5586bbd8e446.

## O que mudou

- CORS usa o HeaderBag comum a respostas Illuminate e Symfony. Conserva objeto, corpo, status e a politica de origem. A prova reproduz o erro em 15 casos do codigo original e aprova os 30 apos o ajuste.
- Um provider separado habilita password grant e ids inteiros no Passport 13. Fica inativo no Passport 10 do PHP 7.4. O alias clientCredential aponta para CheckToken, equivalente usado no plano do grupo.
- A entidade de token usa Passport::$accessTokenEntity e o formatador publico de datas inteiras do JWT. Preserva RS256 e as claims, sem class_alias para substituir classes do vendor.
- Um middleware exclusivo do Passport 13 preserva o contrato legado de erros de /v4/oauth/token. Respostas de sucesso e outras rotas permanecem intactas. A verificacao das credenciais dos usuarios nao muda.
- SegredoClienteTextoPuro.php foi reaproveitado do anexo do grupo e e byte a byte o mesmo blob 92f316d10b00a5805f0f013620fb7913f850390f do PR #87 de Leonardo. Nao e autoria nova desta entrega.

AuthServiceProvider.php e a branch do PR #87 permanecem intactos. Nao ha alteracoes de manifests, vendor, migrations ou schema OAuth. Nenhuma mudanca foi integrada na base compartilhada. Os novos fontes sao ASCII e os existentes conservaram a codificacao fora dos trechos previstos. Todas as alteracoes sao manuais.

## Validacao dirigida

Referencia: PHP 7.4.33 / Laravel 8.73.2 / Passport 10.4.2. Alvo: PHP 8.5.13 / Laravel 13.43.0 / Passport 13.12.0 / JWT 5.7.0, com vendor separado e banco descartavel.

- MCP lint: seis fontes aprovados nos dois PHPs, 12 verificacoes.
- Quatro classes novas carregaram nos dois runtimes.
- CORS: 30 cenarios e cinco cabecalhos esperados. Os 15 casos Illuminate preservam a referencia; os 15 casos Symfony deixam de falhar.
- Erros OAuth: seis cenarios iguais nos dois runtimes. A prova verifica tambem que sucesso, erros existentes e outras rotas nao mudam.
- Controles HTTP atuais: oito resultados iguais nos dois lados, com emissao do token e acesso protegido HTTP 200. exp, iat e nbf inteiros. Nenhum token ou segredo foi gravado nas evidencias.
- Boot nos dois frameworks. O Laravel 8 conserva 1.427 definicoes de rotas e 112 comandos. Cache de bootstrap separado nas provas com vendors diferentes.
- Boot isolado tambem concluiu com o AuthServiceProvider do PR #87 montado sobre o alvo. Isso verifica esse arquivo, nao um merge completo do PR #87.
- Form requests: 1.348/1.350 iguais, com as duas diferencas conhecidas de PeriodoSlipRequest e RelatorioRequest. Matriz: 348/348 iguais. As 14 classes que nao carregam isoladamente e as regras de banco de 54 classes limitam essa prova.

## Bateria completa pelo MCP

Rodada 20261201-132203-laravel-9efd, codigo de saida 1. Fonte alvo independente do PR #88 dos PDFs.

| Veredito | Casos |
|---|---:|
| IDENTICO | 420 |
| DIVERGE | 473 |
| INCONCLUSIVO | 99 |
| ERRO_AMBIENTE | 0 |
| Total | 992 |

O resultado NAO aprova a migracao completa. As diferencas continuam registradas para investigacao. A lista completa fica em [cors-passport13-casos.tsv](cors-passport13-casos.tsv), sem respostas brutas ou valores do banco.

Nos 12 casos formais de autenticacao, foram 8 IDENTICO, 3 INCONCLUSIVO e 1 DIVERGE. Os tres INCONCLUSIVO sao rejeicoes conhecidas com HTTP 500 no contrato legado; a bateria nao as aprova automaticamente. Os oito controles dirigidos atuais foram equivalentes entre referencia e alvo. A diferenca auth-senha-errada tambem aparece ao confrontar a referencia atual com o resultado historico; a causa exata ainda precisa de confirmacao. A baseline historica ainda diverge em alguns pontos de autenticacao; nao se alterou a logica de senha para forcar equivalencia. O texto de console e contratos das APIs tambem precisam de revisao. Nao atribuir automaticamente todas as diferencas a estes seis fontes.

O dump foi restaurado somente em ecidade74_database, o banco descartavel da regressao. APP_ENV=local foi configurado nos conteineres para aproximar o ambiente da baseline; isso nao substitui a verificacao do ambiente efetivo de cada SAPI. Todos os hashes dos arquivos do gabarito ficaram iguais antes e depois. conhecidas.tsv permaneceu intacto e nenhum comando gravar foi executado.

## Reproducao

As provas publicaveis ficam em ferramentas/laravel-compatibilidade. Usar o vendor do runtime correspondente em /app/vendor e o codigo em /app, em conteiner sem rede.

```bash
docker run --rm --network none --entrypoint php \
  -v "$PWD/ecidade:/app:ro" \
  -v "$PWD/runtime-85/vendor:/app/vendor:ro" \
  -v "$PWD/ferramentas/laravel-compatibilidade:/provas:ro" \
  -e VENDOR=/app/vendor \
  -e CORS_SOURCE=/app/app/Http/Middleware/CorsMiddleware.php \
  ecidade74-php85:latest /provas/prova-cors.php
```

Para prova-erros-oauth.php, usar ERRORS_SOURCE=/app/app/Http/Middleware/Passport13LegacyErrors.php. prova-load.php precisa apenas de VENDOR. As tres provas terminam com codigo diferente de zero quando detectam falha.

A bateria oficial deve apontar para o laboratorio Laravel 13 com REGRESSAO_LARAVEL_NOVO_URL e REGRESSAO_CONTAINER_LARAVEL_NOVO. Pelo MCP: rodar_regressao(bateria="laravel", confirmo_rodada_longa=true), depois ler_resultado_regressao(id). Nao executar duas restauracoes no mesmo banco ao mesmo tempo.

## Fontes da correcao

- [ecidade/app/Http/Middleware/CorsMiddleware.php](https://github.com/Segunddo/e-cidade/blob/4fdfa645cc874c2edba9dc30ccae5586bbd8e446/ecidade/app/Http/Middleware/CorsMiddleware.php#L15)
- [ecidade/app/Providers/Passport13CompatibilityServiceProvider.php](https://github.com/Segunddo/e-cidade/blob/4fdfa645cc874c2edba9dc30ccae5586bbd8e446/ecidade/app/Providers/Passport13CompatibilityServiceProvider.php#L24)
- [ecidade/app/Auth/AccessTokenComDatasInteiras.php](https://github.com/Segunddo/e-cidade/blob/4fdfa645cc874c2edba9dc30ccae5586bbd8e446/ecidade/app/Auth/AccessTokenComDatasInteiras.php#L33)
- [ecidade/app/Http/Middleware/Passport13LegacyErrors.php](https://github.com/Segunddo/e-cidade/blob/4fdfa645cc874c2edba9dc30ccae5586bbd8e446/ecidade/app/Http/Middleware/Passport13LegacyErrors.php#L17)

## Ajuste posterior de inicializacao

Depois da rodada completa no commit 4fdfa645, o commit 51fe85c ajustou somente a ordem de inicializacao do kernel e do alias clientCredential. A bateria de 992 casos nao foi repetida depois desse ajuste. A verificacao dirigida final aprovou quatro contextos de boot (HTTP/console, Laravel 8/13), lint do provider nas duas versoes, tres casos reais de console com respostas iguais antes/depois, oito controles HTTP equivalentes e acesso clientCredential HTTP 200 com 15.234 registros. A quarta prova reproduzivel e ferramentas/laravel-compatibilidade/prova-boot-passport.php.

O gabarito historico e as divergencias da rodada completa continuam preservados. Esse ajuste dirigido nao transforma os 473 DIVERGE em aprovados.
