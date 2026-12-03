import sys,json,requests,argparse,base64
from pathlib import Path
sys.path.insert(0,str(Path.cwd()))
from regressao.laravel.token import obtem_token,_segredo_cliente
parser=argparse.ArgumentParser(description='Prova cruzada de tokens em laboratorio descartavel. Executar na raiz com a suite regressao disponivel.')
parser.add_argument('--ref',default='http://localhost:8074')
parser.add_argument('--alvo',default='http://localhost:8187')
parser.add_argument('--saida',required=True,type=Path)
parser.add_argument('--confirmo-banco-descartavel',action='store_true')
args=parser.parse_args()
if not args.confirmo_banco_descartavel:parser.error('Confirme o laboratorio descartavel. A prova emite tokens de teste e revoga os tokens de usuario por logout.')
urls={'74':args.ref.rstrip('/'),'13':args.alvo.rstrip('/')};origin='https://origem.exemplo';out={}
client_route = '/v4/api/saude/ambulatorial/cid?descricao=A00'
oauth_headers = ('Access-Control-Allow-Origin', 'Vary', 'Access-Control-Allow-Credentials',
                 'Cache-Control', 'Pragma', 'WWW-Authenticate')
def summary(r):
 try:j=r.json()
 except ValueError:j={}
 return {'status':r.status_code,'erro':j.get('error') if isinstance(j,dict) else None,'mensagem':j.get('message') if isinstance(j,dict) else None,'json':r.headers.get('Content-Type','').startswith('application/json'),'cors':r.headers.get('Access-Control-Allow-Origin'),'linhas':len(j.get('data',[])) if isinstance(j,dict) and isinstance(j.get('data'),list) else None}
# Run only after the complete suite has finished, never while the database is restoring.
tokens={k:obtem_token(v) for k,v in urls.items()}
out['claims_tipos']={}
for runtime,token in tokens.items():
 payload=token.split('.')[1];claims=json.loads(base64.urlsafe_b64decode(payload+'='*(-len(payload)%4)))
 out['claims_tipos'][runtime]={k:type(claims.get(k)).__name__ for k in ['exp','iat','nbf']}
 assert all(type(claims.get(k)) is int for k in ['exp','iat','nbf']),'Datas JWT devem ser inteiras nas duas versoes.'

for emitter,token in tokens.items():
 out[emitter]={}
 for validator,url in urls.items():
  headers={'Authorization':'Bearer '+token,'Origin':origin}
  good=summary(requests.get(url+'/v4/api/financeiro/contabilidade/sistemas',headers=headers,timeout=30))
  client=summary(requests.get(url+client_route,headers=headers,timeout=30))
  assert good['status']==200 and client['status']==200,(emitter,validator,good,client)
  out[emitter][validator]={'protegida':good,'clientCredential':client}
 # Actual HTTP logout, then reject the revoked token on BOTH validators.
 logout=summary(requests.put(urls[emitter]+'/v4/logout',headers={'Authorization':'Bearer '+token},timeout=30))
 out[emitter]['logout']=logout
 assert logout['status']==200,(emitter,logout)
 for validator,url in urls.items():
  revoked=summary(requests.get(url+'/v4/api/financeiro/contabilidade/sistemas',headers={'Authorization':'Bearer '+token},timeout=30))
  out[emitter][validator]['revogado']=revoked
  assert revoked['status']==500 and revoked['erro'] is True and revoked['json'],(emitter,validator,revoked)
  revoked_client=summary(requests.get(url+client_route,headers={'Authorization':'Bearer '+token},timeout=30))
  out[emitter][validator]['clientCredential_revogado']=revoked_client
  assert revoked_client['status']==500 and revoked_client['erro'] is True and revoked_client['json'],(emitter,validator,revoked_client)
for emitter in tokens:
 assert out[emitter]['74']['revogado']==out[emitter]['13']['revogado'],'Resposta de revogacao diverge entre runtimes.'
 assert out[emitter]['74']['clientCredential_revogado']==out[emitter]['13']['clientCredential_revogado'],'Resposta clientCredential revogado diverge entre runtimes.'
# Confirm authorization with a token issued without a user, through the client credentials grant.
client = {'client_id': '9999999', 'client_secret': _segredo_cliente()}
out['client_credentials'] = {}
for runtime, url in urls.items():
    issued = requests.post(url + '/v4/oauth/token', data={**client, 'grant_type': 'client_credentials'},
                           headers={'Accept': 'application/json', 'Origin': origin}, timeout=30)
    assert issued.status_code == 200, (runtime, issued.status_code)
    payload = issued.json()
    assert payload.get('token_type') == 'Bearer' and payload.get('access_token'), runtime
    authorized = requests.get(url + client_route, headers={'Authorization': 'Bearer ' + payload['access_token'],
                                                           'Accept': 'application/json'}, timeout=30)
    assert authorized.status_code == 200, (runtime, authorized.status_code)
    out['client_credentials'][runtime] = {'emissao': issued.status_code, 'consulta': authorized.status_code}

# Save only the expected error body and selected headers. A surprise token must never reach the report.
base = {**client, 'username': 'dbseller', 'password': 'dbseller'}
expected = {
    'cliente': ({'grant_type': 'password', 'client_secret': 'valor-sintetico-incorreto'}, 'Client authentication failed'),
    'usuario': ({'grant_type': 'password', 'username': 'usuario-sintetico-inexistente'}, 'The user credentials were incorrect.'),
    'sem_grant': ({}, 'The authorization grant type is not supported by the authorization server.'),
    'grant_invalido': ({'grant_type': 'grant-nao-suportado'}, 'The authorization grant type is not supported by the authorization server.'),
}
errors = {}
for runtime, url in urls.items():
    rows = {}
    for name, (changes, message) in expected.items():
        r = requests.post(url + '/v4/oauth/token', data={**base, **changes},
                          headers={'Accept': 'application/json', 'Origin': origin}, timeout=30)
        body = {'error': True, 'message': message}
        assert r.status_code == 500 and r.json() == body, (runtime, name, r.status_code)
        rows[name] = {'status': r.status_code, 'body': body,
                      'headers': {header: r.headers.get(header) for header in oauth_headers}}
    errors[runtime] = rows
assert errors['74'] == errors['13'], 'Status, corpo ou cabeçalhos OAuth divergentes.'
out['erros_oauth'] = errors
args.saida.parent.mkdir(parents=True,exist_ok=True)
args.saida.write_text(json.dumps(out,ensure_ascii=False,indent=2),encoding='utf-8')
print('4 combinacoes emissor/validador: protegida e clientCredential HTTP 200, logout 200, revogacao rejeitada em ambos; client_credentials HTTP 200 nos dois runtimes; quatro erros OAuth equivalentes com cabeçalhos.')
