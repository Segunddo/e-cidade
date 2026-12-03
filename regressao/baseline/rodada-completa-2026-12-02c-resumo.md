# Rodada completa de 02/12/2026 19:04-21:13 (base-php85 `e4ff39b7d`, com o #114)

Base `e4ff39b7d` (merge do #114; antes dele #108, #106, #107, #97). Alvo Laravel: base pura (sem PRs sobrepostos), :8187 em `~/wtlarbase2`. Primeira rodada com o isolamento
das telas que penduram (`TELAS_PENDURAM`, 12 telas rodando por ultimo e sozinhas). Duracao 2h09. Saida 2 (ERRO_AMBIENTE). Nada aqui e aprovacao.

| | 02/12 00:53 | 12:46 | 19:04 |
|---|---|---|---|
| PHP IDENTICO | 51519 | 51512 | **51526** |
| PHP DIVERGE | 12 | 7 | **6** |
| PHP INCONCLUSIVO | 892 | 893 | 893 |
| PHP ERRO_AMBIENTE | 12 | 23 | **10** |
| Laravel IDENTICO / DIVERGE / INCONCLUSIVO | 700 / 190 / 102 | 700 / 190 / 102 | 700 / 190 / 102 |
| Fluxos | 32 IDENTICO | 32 IDENTICO | 32 IDENTICO |

## O isolamento funcionou

- Os 11 ERRO_AMBIENTE falsos de 12:46 (`rec2_estagioBoletim002`, `rec2_estagioavaliacao002`, `rec2_funcionariosescalahorario001/002`, `edu4_verificaexportacaocenso001`,
  `edu4_vincularalunoturma.RPC`, `edu4_vinculodisciplinaetapa.RPC`, `edu_dadosaluno.RPC`, `edu_educacaobase.RPC`, `edu_quadrogeraldehorarios.RPC`) deram IDENTICO;
  `rec2_espelhopontotela002` ficou INCONCLUSIVO (pagina de erro igual nos dois lados). Nenhuma tela normal deu ERRO_AMBIENTE.
- Duas das 12 telas isoladas nao penduram mais e sairam de `TELAS_PENDURAM`: `edu4_verifexportcenso003` (corrigida pelo #114) e `mer3_mer_nutriitem002` (IDENTICO isolada).
- `iss4_siss002` segue INCONCLUSIVO (a bateria pula telas que contatam servico externo).

## #114

`classes/db_iptuconstr_classe` deixou de divergir (TypeError no 8.5 -> IDENTICO). `edu4_verifexportcenso003` IDENTICO.

## 10 ERRO_AMBIENTE restantes (timeouts reais, do lado do 7.4)

`con4_gerenciadortarefas002`, `edu4_verifexportcenso002` e `rec2_espelhoponto002` nao respondem em nenhum lado. As outras 7 (`edu4_atualizacadastrocenso002` e `_2009_002`,
`edu4_exportarsituacaoaluno002`, `edu4_importacaoatualizacaoaluno002`, `edu4_importarcodigoinep002` e `_2009_002`, `edu4_importarmatriculainep002`) tem o 7.4 sem resposta
(`ref=000`) e o 8.5 devolvendo 500 (`85=500`). Antes, sob carga, o 8.5 tambem dava timeout; com o ambiente livre ele chega ao fim do laco e termina em 500 por memoria esgotada
(medi `Allowed memory size exhausted` em `fpdf151/fpdf.php:2099` no #97). Nao ha resposta comparavel: sao telas que o 7.4 deixa pendurar sem entrada valida.

## 6 DIVERGE restantes

`soc2_declaracaoinss002` (ambiente: `file`/`soffice`), `con4_dbProcesso.RPC` (200 no 7.4, 500 no 8.5), `orc2_receitasDespesasPrevidenciariasServidores002`, `pes2_osocontramatricial002`,
`lic1_trocpcorcamtroca001` e `con3_usuonline002` (mesmo tamanho nos dois lados, 3.334 B, hash diferente; IDENTICO em reteste isolado de 12:46: tela de usuarios online, instavel).

## Medicao com entrada valida (fixture ficticia do Censo, 02/12 pos-rodada)

`regressao/php/fixtures/gera_censo_ficticio.py` gera um arquivo de exportacao do Censo com dados inventados e `mede_entrada_valida.py` chama 14 vezes as telas
`edu4_verifexportcenso002/003` (registros 00, 10, 20, 21, 30, 81) e as de importar/atualizar/exportar do Censo com esse arquivo, no 7.4 e no 8.5.
Resultado: **as 14 chamadas respondem 200 na hora (0 s) nos dois lados, com o mesmo tamanho**. Em 11 o corpo normalizado e identico; em 3 (`edu4_importarcodigoinep002`,
`edu4_importarmatriculainep002`, `edu4_atualizacadastrocenso_2009_002`) a primeira passada deu hash diferente por algo que muda no tempo; repetidas byte a byte, 0 bytes diferentes.
Isso confirma, para entrada valida, o que o #97 afirma (mesmo resultado que o 7.4). Sem arquivo (caminho invalido) as mesmas telas seguem penduradas no 7.4, como acima.
Nao coberto: `con4_gerenciadortarefas002` e `rec2_espelhoponto002` (outro tipo de entrada).
