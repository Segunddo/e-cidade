-- Semente minima para exercitar as telas de arrecadacao (cai3_gerfinanc*, recibo, carne) no banco ISOLADO `ecidade_carne`.
-- Nunca rode isto no banco da bateria. Cada bloco e idempotente (so insere se faltar) e foi acrescentado quando a tela pediu o dado.
set session_replication_role = replica;      -- sem as triggers de auditoria (elas leem db_config sem schema)

-- 0. O dump da bateria esta atras das migracoes: fc_calcula ja le esta coluna e a tabela nao a tem
--    (database/migrations/2023_10_27_110427_M25294_adicionar_campos_numpref.php).
alter table caixa.numpref add column if not exists k03_encargoscarneunica boolean not null default true;

-- 1. caixa.numpref: a configuracao do tributario por ano/instituicao (recibo.model.php:340 exige uma linha do ano da sessao)
do $$
declare y int;
begin
  for y in 2024..2027 loop
    if not exists (select 1 from caixa.numpref where k03_anousu = y and k03_instit = 1) then
      create temp table if not exists t_numpref as select * from caixa.numpref where false;
      truncate t_numpref;
      insert into t_numpref select * from caixa.numpref where k03_anousu = 2011 and k03_instit = 1;
      update t_numpref set k03_anousu = y;
      insert into caixa.numpref select * from t_numpref;
    end if;
  end loop;
end $$;

-- 2. um debito de ISSQN variavel (tipo 3) para o CGM 1: numpre 9000001, 2 parcelas (cai3_gerfinanc003 le CHECK0=<numpre>P<parcela>R<receita>)
insert into caixa.arrecad (k00_numpre, k00_numpar, k00_numcgm, k00_dtoper, k00_receit, k00_hist, k00_valor, k00_dtvenc, k00_numtot, k00_numdig, k00_tipo)
select 9000001, p, 1, date '2026-01-10', 1, 1, 100.00, date '2026-12-31' + (p * 30), 2, 0, 3
  from generate_series(1, 2) p
 where not exists (select 1 from caixa.arrecad where k00_numpre = 9000001 and k00_numpar = p);
insert into caixa.arrenumcgm select 1, 9000001 where not exists (select 1 from caixa.arrenumcgm where k00_numpre = 9000001);
insert into caixa.arreinstit select 9000001, 1 where not exists (select 1 from caixa.arreinstit where k00_numpre = 9000001);

-- 3. um recibo ja emitido (numnov 9100001) do debito acima, para o fluxo de reemissao (cai3_gerfinanc003 com reemite_recibo e k03_numnov)
insert into caixa.recibopaga (k00_numcgm, k00_dtoper, k00_receit, k00_hist, k00_valor, k00_dtvenc, k00_numpre, k00_numpar, k00_numtot, k00_numdig, k00_conta, k00_dtpaga, k00_numnov)
select 1, current_date, 1, 1, 100.00, current_date + 10, 9000001, 1, 2, 0, 0, null, 9100001
 where not exists (select 1 from caixa.recibopaga where k00_numnov = 9100001);
