# 20.99: Retseptid — recipes from a file: preview, own numbers stay, «Muud retseptid», the kitchen gets them. Made-up recipes only
# (the repository is public, the real sheets never come here). Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None,file=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if file is not None:
        b='XxBoundaryxX';h['Content-Type']='multipart/form-data; boundary='+b
        body=''.join('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v) for k,v in data.items()).encode()+('--%s\r\nContent-Disposition: form-data; name="fail"; filename="r.json"\r\nContent-Type: application/json\r\n\r\n'%b).encode()+file.encode()+('\r\n--%s--\r\n'%b).encode()
    elif data is not None:body=urllib.parse.urlencode(data,doseq=True).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:x=op.open(r);code=x.status;t=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;t=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t,hd
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
RF=PD+'/recipes-v19250.json';DF=PD+'/os-retseptifail-v209900.json';MF=PD+'/os-muud-retseptid-v209900.json'
G=lambda *a:list(a)+['']*(6-len(a))
R=lambda n,b,rows,**k:dict(dict(name=n,brand=b,rows=[{'i':i,'g':G(*g)} for i,g in rows],bake='',steps=[],photo='',at=1),**k)
json.dump({'list':{
 '11111111':R('Proov Üks','peetri',[('Kaste',[]),('Juust',[]),('Küüslauk',[]),('Rukola',[])]),
 'aaaaaaa2':R('Proov Kaks','peetri',[('Juust',['11','22']),('Kaste',['7',''])],steps=['Oma samm'],al=['gluteen','piim'],alok=1),
 'aaaaaaa3':R('Proov Üks','pappa',[('Juust',[])])}},open(RF,'w'))
rec=lambda:json.load(open(RF))['list']
FILE={'peetri_retseptid':1,'list':[
 {'name':'Proov Üks pizza','brand':'peetri','rows':[{'i':'Taigen','g':G('1','2')},{'i':'Juust','g':G('3','4')},{'i':'Küüslauguõli','g':G('5','6'),'v':['Küüslauk']},{'i':'Kaste','g':G('7','8')}],'steps':['Esimene <b>','Teine']},
 {'name':'Proov Kaks','brand':'peetri','rows':[{'i':'juust','g':G('11','33')},{'i':'Kaste','g':G('7','9')},{'i':'Tuunikala','g':G('5','5')}],'steps':['Faili samm']},
 {'name':'Proov Kolm','brand':'peetri','rows':[{'i':'Juust','g':G(1,2)}],'steps':[]},{'name':'','rows':[]},'x'],
 'muu':[{'name':'Proovikaste','rows':[['Õli','0,1 l'],['Sool','']],'steps':['Sega.']}]}
o={};c,h,_=req(o,'os/')
req({},'os/',{'action':'rc-fail','csrf':'x'},json.dumps(FILE));check('no login: nothing stored',not os.path.exists(DF))
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda:req(o,'os/?v=retseptid')[1]
h=page();t=csrf(h);b4=open(RF).read()
check('the list opens with «Lisa retseptid failist»',not bad(h) and 'Lisa retseptid failist' in h and 'Muud retseptid' not in h)
up=lambda s,tok=None:req(o,'os/',{'csrf':tok or t,'action':'rc-fail'},s)
up(json.dumps(FILE),'bad');check('no CSRF: nothing stored',not os.path.exists(DF))
for s in ('','{','{"list":[]}','[]','{"peetri_retseptid":1}','<?php echo 1;'):up(s)
check('other files are refused',not os.path.exists(DF) and open(RF).read()==b4)
c,_,hd=up('\ufeff'+json.dumps(FILE));h=page();P=cut(h,'id="fail99"');x=txt(P)
check('preview: nothing changed yet',c==303 and open(RF).read()==b4 and not bad(h) and 'Midagi pole veel muudetud' in x)
check('preview: what is new, filled and different','Proov Kolm uus retsept' in x and 'Proov Üks pizza grammid lisanduvad' in x and 'Failis pole, jääb alles ilma grammideta: Rukola' in x and 'juust, SÕ praegu 22, failis 33' in x.lower().replace('sõ','SÕ') and 'Kuidas teha praegu Oma samm, failis Faili samm' in x,x)
check('text of the file is escaped','Esimene &lt;b&gt;' in P)
at=re.search(r'name="at" value="(\d+)"',P).group(1)
ok=lambda **k:req(o,'os/',dict({'csrf':t,'action':'rc-fail-ok','at':at,'w':'jah'},**k))
ok(at='1');check('a file read later in another tab is not mixed in',open(RF).read()==b4)
ok();L=rec();one=L['11111111'];two=L['aaaaaaa2']
check('empty recipe: rows in the order of the sheet, old name replaced, own topping stays',[r['i'] for r in one['rows']]==['Taigen','Juust','Küüslauguõli','Kaste','Rukola'] and one['rows'][2]['g']==G('5','6') and one['steps']==['Esimene <b>','Teine'] and one['name']=='Proov Üks',one)
check('written recipe: own numbers and steps stay, empty cell and missing row filled',two['rows'][0]['g']==G('11','22') and two['rows'][1]['g']==G('7','9') and two['rows'][2]=={'i':'Tuunikala','g':G('5','5')} and two['steps']==['Oma samm'],two)
check('new allergen takes the confirmation away, never gives one','alok' not in two and all('alok' not in r for r in L.values()))
check('new recipe made, the other brand untouched',len(L)==4 and [r['rows'][0]['g'] for r in L.values() if r['name']=='Proov Kolm']==[G('1','2')] and L['aaaaaaa3']['rows']==[{'i':'Juust','g':G()}])
h=page();check('draft is gone, «Muud retseptid» are apart from the pizzas','name="at"' not in h and 'Proovikaste' in cut(h,'id="muud99"') and all(r['name']!='Proovikaste' for r in L.values()) and not bad(h))
b5=open(RF).read();up(json.dumps(FILE));x=txt(cut(page(),'id="fail99"'));at=json.load(open(DF))['at'];ok()
check('the same file again changes nothing',open(RF).read()==b5 and len(json.load(open(MF))['l'])==1 and 'juba olemas' in x)
up(json.dumps(FILE));at=json.load(open(DF))['at'];ok(**{'uus[]':'1'});two=rec()['aaaaaaa2']
check('ticked: the file wins there',two['rows'][0]['g']==G('11','33') and two['steps']==['Faili samm'],two)
up(json.dumps(FILE));b6=open(RF).read();ok(w='ei');check('«Loobu» drops the file',open(RF).read()==b6 and 'name="at"' not in page())
k={};c,h,_=req(k,'');req(k,'',{'csrf':csrf(h),'pizzeria_id':'47','password':'right-pass'});j=json.loads(req(k,'api/retseptid-v203100.php')[1]);m={r['n']:r for r in j['list']}
check('kitchen: pizza with grams, sauce with its amounts',m['Proov Üks']['f']==1 and m['Proov Üks']['r'][1]==['Juust',G('3','4')] and m['Proovikaste']['f']==1 and [r[0] for r in m['Proovikaste']['r']]==['Õli · 0,1 l','Sool'] and m['Proovikaste']['a'] is None,j)
check('menu text has no dough','aigen' not in txt(cut(req(o,'os/?v=menuu')[1],'mn450-sheet')))
dl=lambda **a:req(o,'os/',dict({'csrf':t,'action':'rc-fail-muu','n':'Proovikaste'},**a))
dl();n1=len(json.load(open(MF))['l']);dl(sure='1');check('deleted only with the tick',n1==1 and json.load(open(MF))['l']==[])
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
