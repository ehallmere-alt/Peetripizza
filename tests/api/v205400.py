# 20.54: Frantsiis — Pitseeria üleandmine (221). Local files only; the kitchen of another pizzeria must stay logged in.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode('utf-8','replace');hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode('utf-8','replace');hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>900011,'name'=>'Mere pst']];")
now=datetime.datetime.now(datetime.timezone.utc);n=int(time.time())
def L(i,name,reg):return {'id':i,'name':name,'region':reg}
json.dump({'at':n,'items':[L(47,'Kolde Selver','Tallinn'),L(65,'Kose','Kose'),L(9,'Aardla','Tartu'),L(12,'Veeriku','Tartu'),L(64,'Vudila Go','Tartu'),L(2,'Saaremaa (Auriga)','Saaremaa'),L(18,'Viimsi','Viimsi'),L(99,'<b>Uus</b>','Kuu')]},open(PD+'/pizzeria-list.json','w'))
json.dump({'at':n,'items':[L(900011,'Mere pst','Tallinn')]},open(PD+'/pizzeria-list-pappa.json','w'))
json.dump({'at':n,'rows':{'47':{'wait':30,'closed':True,'hours':[],'phone':'','toppings':[],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
day=lambda k:(datetime.datetime.now()-datetime.timedelta(days=k)).strftime('%Y-%m-%d')
json.dump({'days':{day(2):{'n':10,'m':123400,'p':12},day(45):{'n':10,'m':999900}}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{day(3):{'n':2,'m':5000,'p':2}}},open(PD+'/analytics-days-65.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
get=lambda q,j=o:req(j,'os/?v='+q)[1]
def post(j,action,**k):
    d={'csrf':j['t'],'action':action};d.update(k);return req(j,'os/',d)[2].get('Location','')
os.makedirs(PD+'/remember',exist_ok=True)
h=get('frantsiis');o['t']=csrf(h)
F=PD+'/os-yleandmine-v205400.json'
J=lambda f=F:json.load(open(f))
check('hub: the tile','?v=yleandmine"' in h and 'Kui omanik vahetub' in h)
h=get('yleandmine');check('empty: a form, no errors',not bad(h) and 'Alusta' in h and 'style="' not in h.split('<main')[1].split('</main')[0],h[-600:])
check('needs a pizzeria, a name and a date',all(post(o,'yl54',what='new',pid=p,n=x,d=d).endswith('ok54=bad') for p,x,d in[('0','A','2027-01-10'),('47',' ','2027-01-10'),('47','A','2027-02-31'),('777','A','2027-01-10')]) and not os.path.exists(F))
# what the old owner leaves: a contract, a Juhataja of two pizzerias, one of this only, a saved password, tablets, a print computer, an invoice buyer
json.dump({'lepingud':{'aaaaaaaa':{'pid':47,'start':'2024-01-01','end':'','pay':'5%','at':1}}},open(PD+'/frantsiis-v19280.json','w'))
json.dump({'list':{'a'*12:{'name':'Vana Kaks','hash':'x','ids':[47,65],'at':0},'b'*12:{'name':'Vana Ainus','hash':'x','ids':[47],'at':0},'c'*12:{'name':'Muu','hash':'x','ids':[65],'at':0}}},open(PD+'/os-managers-v1894.json','w'))
json.dump({'47':{'p':'pv1:x','saved':n-9999,'ok':n-50},'65':{'p':'pv1:y','saved':n-9999,'ok':n-50}},open(PD+'/os-pass-v19750.json','w'))
json.dump({'47':{'hash':'h1','created':n-9999},'65':{'hash':'h2','created':n-9999}},open(PD+'/print-agents.json','w'))
for k,p in(('r1',47),('r2',47),('r3',65)):json.dump({'pid':p,'used':n},open(PD+'/remember/'+k+'.json','w'))
json.dump({'b':{'47':{'name':'Vana OÜ','reg':'111'}}},open(PD+'/os-arved-v19960.json','w'))
r=post(o,'yl54',what='new',pid='47',n='Uus <b>OÜ',d=day(1));Y=re.search(r'y=([a-f0-9]{8})',r).group(1);D=J()['y'][Y]
check('saved with what the old owner had',D['mg']==['a'*12,'b'*12] and D['lp']==['aaaaaaaa'] and D['br']=='111' and 'Uus OÜ' not in r,D)
check('one at a time',post(o,'yl54',what='new',pid='47',n='B',d=day(1)).endswith('ok54=dup'))
P='yleandmine&y='+Y;h=get(P)
def on(k,h=None):
    m=re.search(r'<li id="s95-'+k+r'" class="(on)?"',h or get(P));assert m,k
    return bool(m.group(1))
check('page: opens, nothing ticked that is still open',not bad(h) and not any(on(k,h) for k in['kokku','uusleping','vanaleping','tahvlid','osparool','juhataja','arvuti','ostja','loeb','esimene','parool']),h[-900:])
check('page: says what is open','2 seadet mäletavad parooli' in h and 'Vana Kaks, Vana Ainus' in h and '<b>OÜ' not in h)
check('tablets: not before the website password',"Enne vaheta kodulehe parool" in h and post(o,'yl54',what='kout',y=Y,sure='1').endswith('ok54=parool') and len(glob.glob(PD+'/remember/*.json'))==3)
post(o,'yl54',what='tick',y=Y,s='parool');h=get(P);check('hand tick, then the button',on('parool',h) and 'Jah, logi välja' in h and not on('tahvlid',h))
check('no sure, nothing closes',all('ok54' not in post(o,'yl54',what=w,y=Y,key='a'*12) for w in['kout','pass','agent','mgr','del']) and len(glob.glob(PD+'/remember/*.json'))==3 and '47' in J(PD+'/print-agents.json'))
check('tablets of this pizzeria only',post(o,'yl54',what='kout',y=Y,sure='1').endswith('ok54=kout') and [os.path.basename(x) for x in glob.glob(PD+'/remember/*.json')]==['r3.json'] and on('tahvlid') and list(J(PD+'/os-epoch-v19710.json')['k'])==['47'])
check('saved password of this pizzeria only',post(o,'yl54',what='pass',y=Y,sure='1').endswith('ok54=pass') and list(J(PD+'/os-pass-v19750.json'))==['65'] and on('osparool') and not on('loeb'))
check('print computer of this pizzeria only',post(o,'yl54',what='agent',y=Y,sure='1').endswith('ok54=agent') and J(PD+'/print-agents.json')=={'65':{'hash':'h2','created':n-9999}} and 's95-arvuti' not in get(P))
post(o,'yl54',what='mgr',y=Y,key='c'*12,sure='1');post(o,'yl54',what='mgr',y=Y,key='a'*12,sure='1');M=J(PD+'/os-managers-v1894.json')['list']
check('Juhataja: keeps the other pizzeria, strangers stay',M['a'*12]['ids']==[65] and M['c'*12]['ids']==[65] and M['b'*12]['ids']==[47])
post(o,'yl54',what='tick',y=Y,s='juhataja');h=get(P);check('Juhataja may stay by choice',on('juhataja',h) and 'Võta märge tagasi' in h);post(o,'yl54',what='tick',y=Y,s='juhataja')
post(o,'yl54',what='mgr',y=Y,key='b'*12,sure='1');check('Juhataja: the only pizzeria gone, the login is deleted','b'*12 not in J(PD+'/os-managers-v1894.json')['list'] and on('juhataja'))
j=J(PD+'/frantsiis-v19280.json');j['lepingud']['aaaaaaaa']['end']=day(1);j['lepingud']['bbbbbbbb']={'pid':47,'start':day(1),'end':'','pay':'','at':2};json.dump(j,open(PD+'/frantsiis-v19280.json','w'))
json.dump({'b':{'47':{'name':'Uus OÜ','reg':'222'}}},open(PD+'/os-arved-v19960.json','w'));json.dump({'47':{'p':'pv1:z','saved':int(time.time())+1,'try':int(time.time())}},open(PD+'/os-pass-v19750.json','w'))
h=get(P);check('found by itself: contracts, invoices, the new password',all(on(k,h) for k in['uusleping','vanaleping','ostja','loeb','osparool']),([k for k in['uusleping','vanaleping','ostja','loeb','osparool'] if not on(k,h)],open(PD+'/os-pass-v19750.json').read()))
check('orders of the old owner do not count',not on('esimene',h))
json.dump({'days':{day(0):{'n':1,'m':900,'p':1}}},open(PD+'/analytics-days-47.json','w'));check('orders after the day do',on('esimene'))
check('unknown step is ignored',post(o,'yl54',what='tick',y=Y,s='tahvlid') and 'tahvlid' not in J()['y'][Y]['m'])
h=get(P+'&osa=akt');check('protocol: both sides, no passwords',not bad(h) and 'Pitseeria üleandmise akt' in h and 'Uus bOÜ' in h.replace('Uus b OÜ','Uus bOÜ') and 'os-yleandmine-akt-v205400.css' in h and 'Paroole ja valvekoodi siia ei kirjutata' in h)
check('calendar shows the day','k-yleandmine" href' in get('kalender&kuu='+day(1)[:7]))
log=json.dumps(J(PD+'/os-log-v19100.json'));check('Muudatused: what was closed',all(x in log for x in['kout','pass_del','agent_del','mgr-off']))
post(o,'yl54',what='edit',y=Y,n='Teine OÜ',d=day(2));post(o,'yl54',what='done',y=Y);h=get(P)
check('finished: read only, nothing can be closed','Teine OÜ' in h and 'name="s"' not in h and 'Ava nimekiri uuesti' in h and 'ok54' not in post(o,'yl54',what='kout',y=Y,sure='1') and 'Üle antud' in get('yleandmine'))
s=J()['y'][Y];check('no phone, no password in the file',set(s)=={'pid','n','d','at','done','m','mg','lp','br'},s)
# a Juhataja and a stranger
subprocess.run(['php','-r','$j=json_decode(file_get_contents($argv[1]),true);$j["list"][str_repeat("d",12)]=["name"=>"J","hash"=>password_hash("juhataja-99",PASSWORD_DEFAULT),"ids"=>[47],"at"=>0];file_put_contents($argv[1],json_encode($j));',PD+'/os-managers-v1894.json'],check=True)
mj={};c,h,_=req(mj,'os/');req(mj,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-99'});h=get('frantsiis',mj);mj['t']=csrf(h)
check('Juhataja: no tile, no page, no writing','yleandmine' not in h.split('<main')[-1] and 'yl54' not in get('yleandmine',mj) and post(mj,'yl54',what='del',y=Y,sure='1')=='./' and Y in J()['y'])
check('nobody without a login','Uus omanik' not in req({},'os/?v=yleandmine')[1])
check('deleted',post(o,'yl54',what='del',y=Y,sure='1').endswith('ok54=del') and not J()['y'])
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
