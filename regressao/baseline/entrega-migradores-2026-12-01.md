# O que a equipe de migração precisa fazer (regressão 7.4 x 8.5, 01/12/2026)

Código medido: `base-php85` em `3af10e00e`. Referência: PHP 7.4 / Laravel 8. Alvo: PHP 8.5.
Nada abaixo é aprovação: "igual" quer dizer igual ao 7.4 nos casos exercitados.

## 1. Corrigir (causa provada por execução, linha apontada)

| Tela | Linha causal | O que acontece | Correção sugerida |
|---|---|---|---|
| `ate1_tarefa010.php` | 78 | `db_query` devolve `false` (SQL `... at40_sequencial = ` com `$tarefa` vazio) e `pg_num_rows(false)` lança `TypeError` no 8.5; no 7.4 era só warning | testar o retorno de `db_query` antes de `pg_num_rows`; validar `$tarefa` |
| `cai3_gerfinanc003.php` (via `model/regraEmissao.model.php`) | 88 | mesma classe: `pg_num_rows(false)` | idem |
| `con2_anexo11_002.php` (via `libs/db_libcontabilidade.php`) | 5355 | mesma classe | idem |

A mesma classe provavelmente explica boa parte das 65 telas `con2_*`, `ate1_*`, `ate2_*`, `ate3_*` que dão 500 no 8.5 e 200 no 7.4 na rodada completa. Só 3 foram rastreadas; as outras ficam por confirmar.

## 2. Corrigir (comparação frouxa que mudou no PHP 8; 10 pontos abertos em `guarda-aceitos.tsv`)

| Ponto | Expressão | Efeito no 8.x |
|---|---|---|
| `cad4_geracarneiptutxt_eldorado.php:1263` | `$k00_numpar != ''` / `$k00_valor != ''` | com valor 0 o 7.4 pulava o bloco; o 8.x constrói o `convenio` |
| `cai2_emitenotif002.php:3344` | `$z01_numero == ""` | endereço sem número: imprime `, 0 <compl>` em vez de omitir |
| `cai3_gerfinanc003.php:1909, 1913` | `$tipoidentificacao == "Matricula :"` / `"Inscricao :"` | com `0` o ramo deixa de ser tomado |
| `cai3_gerfinanc013.php:339, 574` | `strlen($exercicios) != ""` | sempre `true` no 8.x |
| `cai4_geraextrato.php:303` | `$contaatual != ''` | com `0` o bloco passa a executar |
| `cai4_processadebconta001.php:746` | `$debcta != ""` | com `0` o bloco passa a executar |

Trocar por comparação explícita (`=== ''`, `strlen(...) > 0`, `$x === 0`) conforme a intenção do código. Rastreio de cada ponto em `rastro-62-alcance-dos-9-pontos-2026-11-30.md`.

## 3. Arquivos que não compilam só no 8.5

`ext/php/Michelf/Markdown.php:800`, `ext/php/Michelf/MarkdownExtra.php:163`, `integracao_externa/gissonline/iss4_gissonline002.php:1767`, e os três `CamposDinamicos*` em `app/Domain/Patrimonial/Protocolo/` (`CamposDinamicosRespostaController.php`, `CamposDinamicosRepository.php`, `CamposDinamicosResposta.php`). Os outros 17 dos 23 que não compilam já falham também no 7.4 (lista em `lint-aceitos.tsv`).

## 4. Investigar (causa não provada)

- `soc2_declaracaoinss002.php`: resposta de 115 B no 7.4 e 154 B no 8.5. O rastreio aponta `libs/db_stdlib.php:832` (`db_verfPostGet`, `$tam_vetor = 0` só no 8.5), mas não mostra o motivo.
- 10 telas com timeout na rodada completa (`rec2_espelhoponto002`, `con4_gerenciadortarefas002`, 8 `edu4_*`): o 7.4 também estourou o tempo; não dá para dizer que o 8.5 é pior.
- Laravel: o Laravel 13 ainda não está no laboratório; a bateria Laravel mediu o Laravel 8 contra a própria baseline (273 de 992 casos INCONCLUSIVO).

## 5. O que a regressão cobre hoje (e o que não cobre)

- Linha: 10 telas, 7,4% das linhas executáveis no 7.4 e 6,9% no 8.5; 99,4% dos arquivos da árvore não foram carregados por nenhuma requisição medida.
- Fluxos de navegador agora medem o 8.5 (mapa do proxy com 7.347 telas). Resultado: 31 de 32 passos iguais; a divergência `cadastros:cpf` é só a data de gravação nos campos ocultos, tratada pela máscara de `468d83554`.
- Cinco PDFs seguem sem guarda (#47).
