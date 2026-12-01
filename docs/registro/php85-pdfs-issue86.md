# PHP8-102 - Cinco PDFs da Issue #47

Base de integração conferida em 01/12/2026: 92187f10041d20884299a23c2efc735393febde8. PR #88, acompanhamento #86 e #47.

## Correções mínimas

Seis linhas corrigidas em cinco fontes legados, preservando ISO-8859-1.

- Duas guardas em libs/db_libcontabilidade.php atendem con2_contasrecdesp002.php e orc2_desppessoal002.php.
- Uma guarda em cad2_loteam002.php e uma em agu2_relconsumo002.php evitam contar false.
- Em classes/db_divida_classe.php, sql_queryDebitosAnteriores converte explicitamente o ano para número antes da subtração. A conversão reproduz o valor numérico que o PHP 7.4 utilizava, inclusive quando a entrada era vazia ou tinha prefixo numérico.
- Em div2_resumogeraldivida002.php, a contagem é protegida quando sql_record devolve false. Isso também ocorre quando a consulta está vazia.

As guardas usam null, conforme o padrão de paridade do grupo. As consultas e os parâmetros seguem o comportamento da referência. Uma falha SQL continua no log. Esta correção atende à migração e requer revisão das áreas antes da integração.

## Resultados no Docker e74

Referência PHP 7.4 em b26268c4. Alvo PHP 8.5 com a base acima e as correções do PR. O laboratório usa a baseline já restaurada em banco descartável, fsync ligado, e o vendor compartilhado da referência para exercitar estes relatórios legados.

| Cenário | Resultado |
| --- | --- |
| Antes das correções, cinco casos sem filtros | HTTP 200 no 7.4 e 500 no 8.5 |
| Cinco casos após os ajustes, sem filtros | Cinco PDFs IDENTICO |
| Cinco casos com filtros explícitos | Cinco PDFs IDENTICO |
| Catálogo completo de 36 PDFs | 36 IDENTICO, zero DIVERGE e zero ERRO_AMBIENTE |
| Tela de controle cem1_cemiterio003.php | IDENTICO |
| MCP lint em ambas as versões | Cinco fontes aprovados em duas etapas |
| Fonte alterado via stdin no contêiner 7.4 | Aprovado |

A bateria final dos 36 PDFs retornou código 0. O comparador da equipe verifica os conteúdos normalizados dos PDFs. Não é uma afirmação de igualdade binária em todos os arquivos.

## Prova dirigida do resumo da dívida

A prova ferramentas/php85-compatibilidade/prova-divida.php carrega a classe real por Reflection, sem executar o construtor. Ela verifica o filtro SQL dos três exercícios anteriores para nove entradas: ano, data, vazio, texto sem número, zero, prefixo numérico, decimal, notação científica e espaços.

O SQL completo produzido pela classe original em PHP 7.4 coincidiu com o produzido pela classe corrigida em PHP 7.4 e 8.5 em todos os nove casos.

Também executei as consultas geradas no PostgreSQL com tabelas temporárias e lançamentos fictícios de 100,25, 50,75 e 20,00 nos três exercícios anteriores e 999,00 fora desse período. A consulta retornou 171,00 e excluiu 999,00. As tabelas foram removidas pela transação com ROLLBACK.

A prova dirigida pode ser repetida da raiz do repositório:

```sh
php -d display_errors=0 ferramentas/php85-compatibilidade/prova-divida.php
```

O primeiro argumento opcional permite apontar outra cópia da classe para comparar a referência com a corrigida. O teste falha com exceção se os exercícios gerados diferirem do esperado.

## Limites e integração

A bateria cobre o catálogo e as entradas descritas. A baseline não contém um cálculo completo de dívida com todos os lançamentos da aplicação. A prova SQL com dados fictícios confere o filtro e a soma, mas uma amostra de fechamento real ainda exige validação da área.

A Issue #47 pode ser encerrada quando a equipe revisar e integrar o PR #88. Este registro apresenta o resultado da branch validada e não presume integração.
