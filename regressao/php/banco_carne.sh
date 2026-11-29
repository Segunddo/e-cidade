# uso: banco_carne.sh on|off|status
#   on  : "ecidade" vira ecidade_bateria e "ecidade_carne" vira "ecidade" (o e-Cidade tem o nome do banco fixo em libs/db_conn.php)
#   off : desfaz. SEMPRE rode `off` ao terminar: com `on` ativo a bateria normal le o banco errado.
# Depois do `on`, aplique a semente:  docker exec -i ecidade74_database psql -U postgres -d ecidade -v ON_ERROR_STOP=1 -q < regressao/php/semente_carne.sql
# Para os dois contêineres PHP durante a troca (derruba as conexoes abertas) e os religa.
P() { docker exec ecidade74_database psql -U postgres -d postgres -At -c "$1" 2>&1; }
KILL() { P "select pg_terminate_backend(pid) from pg_stat_activity where datname in ('ecidade','ecidade_carne','ecidade_bateria') and pid<>pg_backend_pid()" >/dev/null; }
case "$1" in
on)
  P "select datname from pg_database where datname='ecidade_bateria'" | grep -q . && { echo "ja trocado"; exit 0; }
  docker stop ecidade74_php74 ecidade74_php85 >/dev/null; KILL
  P "alter database ecidade rename to ecidade_bateria" && P "alter database ecidade_carne rename to ecidade"
  docker start ecidade74_php74 ecidade74_php85 >/dev/null ;;
off)
  P "select datname from pg_database where datname='ecidade_bateria'" | grep -q . || { echo "ja restaurado"; exit 0; }
  docker stop ecidade74_php74 ecidade74_php85 >/dev/null; KILL
  P "alter database ecidade rename to ecidade_carne" && P "alter database ecidade_bateria rename to ecidade"
  docker start ecidade74_php74 ecidade74_php85 >/dev/null ;;
esac
P "select string_agg(datname, ',' order by datname) from pg_database where datname like 'ecidade%'"
