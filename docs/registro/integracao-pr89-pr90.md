# Validacao conjunta dos PRs 89 e 90

## Escopo e autoria

Esta proposta ajusta somente a branch laravel/cors-passport13-pedromax, do PR #90, e permanece Draft. A branch laravel/apis-passport13, do PR #89, nao recebeu alteracoes. Nenhum PR foi integrado na base.

A base de referencia da combinacao e 45d4dfecdff204063f0a490899daf8ed33580202. O #87 ja esta integrado nela, inclusive App\Auth\SegredoClienteTextoPuro. Essa classe deixou de aparecer como adicao do #90. Os commits anteriores permanecem no historico, sem force push.

O #89 avaliado esta fixado em b2c5393894263d7da71cb87ee1635fb3207af405. A combinacao usa seus ajustes de Kernel/clientCredential, rehash_on_login, resumo de validacao e links de paginacao sem atribuir essas alteracoes ao #90.

O provider complementar do #90 agora configura somente a entidade JWT com datas inteiras e o middleware de compatibilidade dos erros do endpoint de token. A configuracao do grant e do hasher permanece no AuthServiceProvider da base. A configuracao de ids inteiros e do alias clientCredential segue a proposta do #89. CORS tem exatamente os mesmos bytes do #89, permitindo conciliar as duas mudancas sem escolher implementacoes diferentes.

O middleware de erro agora conserva a resposta original, incluindo cabecalhos CORS, WWW-Authenticate e cookies. Apenas ajusta corpo/status e remove Content-Length antigo. Isso atende ao ponto levantado na revisao do #89.

## Conflito do PR 89 com o PR 87

A combinacao ocorreu SOMENTE em worktree local destacada, sem push dessa worktree. O conflito em AuthServiceProvider.php foi resolvido preservando integralmente o fonte da base/#87 e acrescentando apenas Passport::$clientUuids = false no ramo Passport 13. Nenhum hasher anonimo foi incorporado, nenhuma configuracao de hash das senhas de usuario foi alterada pelo #90 e a logica JWT ja integrada no #87 foi preservada.

A resolucao exata fica em integracao-pr89-pr90-auth.patch. Esse patch e uma proposta de resolucao para a base fixada, nao uma alteracao enviada a branch do colega. O responsavel pelo #89 precisa revisar e aplicar a conciliacao na sua branch antes da integracao real.

## Como reproduzir a combinacao

Em clone Linux sem alteracoes pendentes, obter os commits fixados, criar worktree de laboratorio e usar git merge --no-commit --no-ff do commit do #89. No conflito, restaurar SOMENTE AuthServiceProvider.php a partir da base 45d4dfe e aplicar o patch de resolucao deste registro. Adicionar explicitamente esse arquivo e criar commit local. Nao fazer push, merge na base, checkout/reset na branch do colega ou regravar baseline.

Em um clone na branch atualizada do #90, os comandos da combinacao sao:

```bash
patch_auth="$PWD/docs/registro/integracao-pr89-pr90-auth.patch"
git worktree add --detach ../lab-pr89-pr90 1748018d1ac773ade4b27febbc6518b41483cb00
git -C ../lab-pr89-pr90 merge --no-commit --no-ff b2c5393894263d7da71cb87ee1635fb3207af405
# Esperado: conflito SOMENTE no AuthServiceProvider.php. Conferir antes de continuar.
git -C ../lab-pr89-pr90 diff --name-only --diff-filter=U
git -C ../lab-pr89-pr90 restore --source=45d4dfecdff204063f0a490899daf8ed33580202 --worktree -- ecidade/app/Providers/AuthServiceProvider.php
git -C ../lab-pr89-pr90 apply "$patch_auth"
git -C ../lab-pr89-pr90 add ecidade/app/Providers/AuthServiceProvider.php
git -C ../lab-pr89-pr90 commit -m "PHP8-39: combinacao local para teste"
git -C ../lab-pr89-pr90 rev-parse 'HEAD^{tree}'
```

Nao continuar automaticamente se surgir outro conflito. Comparar a arvore gerada com o hash registrado nesta rodada. A prova HTTP adicional requer a suite regressao disponivel na raiz e seu ambiente Python:

```bash
python ferramentas/laravel-compatibilidade/prova-tokens-cruzados.py --ref http://localhost:8074 --alvo http://localhost:8187 --confirmo-banco-descartavel --saida /tmp/prova-tokens-cruzados.json
```

Executar a prova cruzada somente depois da bateria completa, para nao alterar tokens/sessoes durante a comparacao. Nao publicar tokens, segredos, cookies ou dados brutos do dump.

Manter vendor Laravel 8/Passport 10 separado do vendor Laravel 13.43.0/Passport 13.12.0. O laboratorio reutiliza o vendor 13 previamente instalado a partir de composer-85.lock com as limitacoes de dependencias ja registradas. Esta rodada nao prova a instalacao padrao do Composer nem aplica migrations OAuth. Usar apenas banco descartavel restaurado do dump oficial.

## Evidencias dirigidas

- CORS: 30 cenarios aprovados nas duas versoes, com a implementacao do #89. Original falha em 15 cenarios Symfony.
- Erros OAuth: 12 cenarios por runtime (respostas Illuminate e Symfony), 24 execucoes aprovadas, incluindo preservacao de identidade, cabecalhos e cookies. Prova ferramentas/laravel-compatibilidade/prova-erros-oauth.php.
- Boot em quatro contextos (HTTP/console, Laravel 8/13): alias valido e um unico middleware complementar no Laravel 13. Rotas/comandos: 1427/112 na referencia e 1422/158 no alvo.

## Rodada completa

Rodada MCP 20261201-192002-laravel-4171, commit combinado local 9559a3dc961d2d0e72f08a649212ceab2e0c4ec5, arvore 2f4b2df18b35e02c6955f467384552ead23c7bd1. O codigo do #90 esta fixado em 1748018d1ac773ade4b27febbc6518b41483cb00. Nao houve ajuste posterior de aplicacao.

| Veredito | Casos |
|---|---:|
| IDENTICO | 679 |
| DIVERGE | 212 |
| INCONCLUSIVO | 101 |
| ERRO_AMBIENTE | 0 |
| Total | 992 |

Codigo de saida 1. Resultado parcial, sem aceite global do Laravel. A lista completa fica em integracao-pr89-pr90-casos.tsv.

Autenticacao formal: IDENTICO: 8, INCONCLUSIVO: 3, DIVERGE: 1. Os controles atuais equivalentes nao substituem o gabarito historico.

O gabarito preservou todos os hashes antes/depois. Nenhuma regravacao, nenhuma excecao nova. Antes dos casos, o comparador foi pausado para alinhar finais de linha de arquivos auxiliares e um arquivo ignorado pelo git archive ao commit exato; nenhum fonte PHP mudou nessa pausa. A prova de sintaxe MCP aprovou dez fontes da combinacao nos dois PHPs (20 verificacoes).

A validacao HTTP posterior confirmou as quatro combinacoes de emissor/validador (tokens de usuario/password grant do 7.4 e do Laravel 13), tanto em rota protegida quanto em clientCredential, todas HTTP 200. Logout HTTP 200 nos dois emissores, seguido de rejeicao dos tokens revogados nos dois validadores (HTTP 500 legado). Quatro rejeicoes OAuth atuais tiveram status, corpo e cabecalhos CORS equivalentes. Tokens, segredos e cookies nao foram exportados.

A rodada anterior do #90 isolado tinha 420 IDENTICO, 473 DIVERGE e 99 INCONCLUSIVO. A nova combinacao tambem inclui mudancas da base e as correcoes de contrato do #89, portanto a variacao dos numeros nao deve ser atribuida apenas ao #90. Os registros antigos permanecem como historico.

Revisar as divergencias e os inconclusivos restantes antes de aceitar a migracao. A instalacao padrao do Composer, rotas fora da cobertura, migrations OAuth e dados de negocio fora do dump nao foram validados por esta bateria. O #89 ainda precisa receber a resolucao de conflito pelo seu responsavel. O #90 permanece Draft.
