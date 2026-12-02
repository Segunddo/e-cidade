# Decisoes da migracao

Decisoes registradas abaixo identificam responsavel, data, escolha, justificativa e riscos. Itens sem decisao continuam pendentes de evidencia.
As secoes Pix BB e Phinx foram atualizadas em 30/11/2026. As demais preservam o levantamento original.

## Laravel 13

| Data | Decisao | Responsavel | Motivo |
|---|---|---|---|
| 2026-12-01 | Laravel 13 como alvo | Leonardo | Passport 13 nao convive com Laravel 5.6 no banco compartilhado; a migracao deve ser planejada como cutover ou com isolamento do schema OAuth, nao como coexistencia no mesmo schema. |

Esta decisao substitui a recomendacao anterior de Laravel 12.4 em `docs/registro/laravel.md`. Ela escolhe o alvo, mas nao aprova a migracao do banco nem resolve as etapas de cutover/isolamento; esses riscos permanecem como prerequisitos de implementacao.

### Evidencias e alternativas avaliadas

**Problema:** o projeto atual fixa Laravel 5.4. PHP 8.5 e oficialmente suportado tanto por Laravel 12 como por Laravel 13, mas os periodos de suporte diferem.

**Alternativas a investigar:**

- Laravel 12 como alvo final ou etapa intermediaria. PHP suportado 8.2–8.5; correcoes de bugs ate 13/08/2026 e de seguranca ate 24/02/2027.
- Laravel 13 como alvo final. PHP minimo 8.3, inclui PHP 8.5; correcoes de bugs ate Q3/2027 e de seguranca ate 17/03/2028.
- Planejar uma migracao por versoes intermediarias, sem presumir que o salto de Laravel 5.4 seja simples.

**Evidencias pendentes para a implementacao:** inventario de breaking changes, estimativa de retrabalho e matriz final de dependencias. Os guias oficiais de Laravel 12/13 nao eliminam a necessidade de analisar o codigo legado.

## SDK Pix Banco do Brasil e Guzzle

**Resolucao de dependencias concluida:** no PHP 8.5, SDK oficial `3.1.0` (`^3.1`) com Guzzle `^7.8.2`, travado em `7.16.3`, sem alias. A versao 3.1.0 aceita Guzzle `^7.5` e nao altera `lib/` em relacao a 2.0.0. O PHP 7.4 permanece intacto.

**Validacao local:** 8/8 pedidos iguais entre 7.4 e 8.5, incluindo os cenarios de erro. Registro e runner em [SDK Pix BB](sdk-pix-bb-php85.md).

**Pendente:** homologacao real no sandbox (usuario sem credenciais disponiveis), rota `/v4` e persistencia no PostgreSQL. Teste local com duble nao encerra essa pendencia.

## Phinx PostgreSQL

**Conflito de dependencias nao se aplica:** `robmorgan/phinx` e `dbseller/phinx_postgres` estao ausentes dos dois manifestos e locks desde a base do PR #8. Nao reinstalar esses pacotes para resolver a migracao atual.

**Ressalva do inventario:** ainda existe `DBDataBaseMigration::getPhinxWrapper()` com duas referencias `Phinx\`, mas a busca no repositorio nao encontra chamadores do metodo. `ecidade/phinx.php` e as migrations historicas em `ecidade/db/migrations/` tambem permanecem. Afirmar que nao existe nenhuma referencia no codigo seria incorreto; esses arquivos foram preservados.

**Reabrir somente se houver uso:** se algum fluxo voltar a chamar o wrapper ou exigir Phinx, validar o adaptador contra PHP 8.5/Symfony atual e ensaiar as migrations em PostgreSQL descartavel. A ausencia de pacote nao aprova esse caminho legado para execucao.

## Bibliotecas antigas para arquivos

**Problema:** mPDF 7.1.9, PhpSpreadsheet 1.8.2 e PHPWord 0.17.0 possuem requisitos PHP que excluem PHP 8.5. Dompdf 0.8.3, `proner/phppimaco`, `aferrandini/phpqrcode` e conversores externos nao foram aprovados funcionalmente pela auditoria.

**Alternativas a investigar:** atualizar para versoes com requisitos adequados, substituir biblioteca, manter formatos por outro fluxo, ou retirar somente quando o inventario funcional confirmar que nao ha uso.

**Evidencias necessarias:** versoes e requisitos oficiais, formatos efetivamente gerados/consumidos, amostras anonimizadas, fontes, imagens, formulas e codigos de barras usados, requisitos de licenca e testes de regressao visual/estrutural.

## Doctrine DBAL e lockfile

**Problema:** `doctrine/dbal` esta em `require` como `2.*`, mas nao tem entrada em `composer.lock`. O resultado de `composer validate` e desconhecido, pois o comando nao foi executado.

**Alternativas a investigar:** confirmar se o pacote e realmente requerido; corrigir a sincronizacao do lock quando autorizado; ou escolher uma versao compativel com o Laravel e o uso de migrations/schema, se a dependencia continuar necessaria.

**Evidencias necessarias:** validacao Composer autorizada, motivo da ausencia no lock, buscas por uso direto/indireto, migrations que alteram colunas e requisitos do Laravel alvo.

## Pacotes especificos do fornecedor

**Problema:** `dbseller/legacy` e `dbseller/session` nao apresentam evidencias suficientes no lock para aprovar PHP 8.5/Laravel 12 ou 13; a branch `dev-master` de Session e mutavel.

**Alternativas a investigar:** obter versoes/releases mantidas, solicitar declaracao de suporte ao fornecedor, atualizar/forkar com responsabilidade interna ou substituir.

**Evidencias necessarias:** codigo do commit efetivamente travado, metadados Composer completos, suite de testes no PHP/Laravel alvo, seguranca e compatibilidade de sessao/autenticacao.

## Dependencias de desenvolvimento

**Problema:** PHPUnit 5.7 e Faker 1.9 excluem PHP 8.5 pelas restricoes travadas. Mockery 1.3 e PHPCS 3.9 nao foram demonstrados em execucao no alvo.

**Alternativas a investigar:** atualizar PHPUnit/Faker/Mockery/PHPCS, ajustar testes legados e determinar o que e necessario no pipeline. A instalacao de producao com `--no-dev` tem impacto distinto, mas nao resolve a necessidade de executar a suite de desenvolvimento.

**Evidencias necessarias:** requisitos oficiais das versoes candidatas, resolucao do grafo para Laravel escolhido, execucao da suite completa e verificacao de plugins/configuracoes de CI.

## Levantamento de descobertas da equipe

**Problema:** o arquivo esperado `docs/migracao-laravel/levantamento/descobertas-do-projeto.md` nao foi encontrado no workspace durante a auditoria anterior.

**Alternativas a investigar:** solicitar o arquivo ao integrante ou receber o conteudo e a localizacao corretos; depois comparar cada descoberta com os arquivos e evidencias do repositorio.

**Evidencias necessarias:** documento original acessivel, autoria/data/escopo e verificacao de cada afirmacao. Nenhum conteudo foi inventado ou incorporado como fato.
