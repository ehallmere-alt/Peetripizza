# 20.59: Frantsiis — Partnerid (253): one franchisee on one screen. Local files only.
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
import time as _t;os.environ['TZ']='Europe/Tallinn';_t.tzset() # the OS counts days in Tallinn: between 22:00 and 24:00 UTC it is already tomorrow there
day=lambda k:(datetime.datetime.now()-datetime.timedelta(days=k)).strftime('%Y-%m-%d')
json.dump({'days':{day(2):{'n':10,'m':123400,'p':12},day(45):{'n':10,'m':999900}}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{day(3):{'n':2,'m':5000,'p':2}}},open(PD+'/analytics-days-65.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
get=lambda q,j=o:req(j,'os/?v='+q)[1]
def post(j,action,**k):
    d={'csrf':j['t'],'action':action};d.update(k);return req(j,'os/',d)[2].get('Location','')
import calendar
now0=datetime.datetime.now();prev=(now0.replace(day=1)-datetime.timedelta(days=1));PM=prev.strftime('%Y-%m')
ahead=lambda k:day(-k)
F=PD+'/os-votjad-v205900.json';J=lambda f=F:json.load(open(f));main=lambda h:h.split('<main')[1].split('</main')[0]
W=lambda name,d:json.dump(d,open(PD+'/'+name,'w'))
h=get('frantsiis');o['t']=csrf(h);check('hub: the tile','?v=votjad"' in h and 'Partnerid' in h)
h=get('votjad');check('empty: sample, form, no errors',not bad(h) and 'nd206-votjad' in h and 'Lisa partner' in h and 'style="' not in main(h),h[-600:])
check('needs a name and a pizzeria of ours',all(post(o,'fk59',what='new',n=n,**{'pids[]':p}).endswith('ok59=nimi') for n,p in[(' ',['47']),('A',[]),('A',['777'])]) and not os.path.exists(F))
# what our files know
W('frantsiis-v19280.json',{'koolitus':{'aaaa0001':{'title':'Hügieen','at':1},'aaaa0002':{'title':'Taigen','at':2},'aaaa0003':{'title':'Näide','at':3,'demo':1}},
 'lepingud':{'cccc0001':{'pid':47,'start':'2020-01-01','end':day(200),'pay':'3%','at':1},'cccc0002':{'pid':47,'start':day(200),'end':ahead(20),'pay':'5% käibest','at':2},'cccc0003':{'pid':65,'start':'2024-01-01','end':'','pay':'','at':3},'cccc0004':{'pid':900011,'start':'2024-01-01','end':'','pay':'','at':4}}})
W('frantsiis-koolitus-v19280.json',{'aaaa0001':[{'p':47,'n':'Mari','at':1},{'p':65,'n':'Jaan','at':1}],'aaaa0002':[{'p':47,'n':'mari','at':1}],'aaaa0003':[{'p':47,'n':'Demo Inimene','at':1}]})
W('os-eksam-v204400.json',{'ok':n,'pass':8,'r':{'eeee0001':{'n':'Mari','p':47,'s':5,'ok':0,'w':['x'],'at':n-9},'eeee0002':{'n':'MARI','p':47,'s':9,'ok':1,'w':[],'at':n-5},'eeee0003':{'n':'Peeter','p':47,'s':4,'ok':0,'w':['x'],'at':n-3},'eeee0004':{'n':'Võõras','p':12,'s':10,'ok':1,'w':[],'at':n}}})
W('analytics-days-47.json',{'days':{PM+'-10':{'n':10,'m':1000000,'p':12}}})
inv=lambda pid,m,reg,s,st='ok':{'pid':pid,'m':m,'st':st,'date':day(0),'due':ahead(14),'s':{'name':'R'},'b':{'name':'B','reg':reg},'row':'','sub':'','net':s,'vat':0,'tax':0,'sum':s,'at':n}
Y=day(0)[:4]
W('os-arved-v19960.json',{'b':{'47':{'name':'Pitsa <b>OÜ','reg':'123 456'},'65':{'name':'Pitsa OÜ','reg':'123456'}},'a':{Y+'-001':inv(47,'2026-01','123456',10000),Y+'-002':inv(47,'2026-02','123 456',7000,'void'),Y+'-003':inv(47,'2026-03','999',55500),Y+'-004':inv(12,'2026-04','123456',2500)}})
W('os-avamised-v19950.json',{'a':{'dddd0001':{'n':'Kose','pid':65,'at':1}}})
W('os-teekond-v204400.json',{'p':{'ffff0001':{'n':'Tiina Test','t':'Kose','av':'dddd0001','ph':'+372 5550000','e':'tiina@example.com','s':{},'at':1}}})
h=get('votjad');m=main(h);K=re.findall(r'name="k" value="([a-f0-9]{8})"',m)
check('found by itself: one company, two pizzerias, no sample',not bad(h) and len(K)==1 and 'Kolde Selver, Kose' in m and 'nd206' not in m and '<b>OÜ' not in m,m[:1500])
check('a contract without a franchisee is named','lisamata: Mere pst.' in m)
r=post(o,'fk59',what='take',k=K[0]);I=re.search(r'f=([a-f0-9]{8})&ok59=saved$',r).group(1);D=J()['v'][I]
check('one tap adds it, with the contact of Partneri teekond',D['pids']==[47,65] and D['reg']=='123 456' and D['c']=='Tiina Test' and D['e']=='tiina@example.com',D)
P='votjad&f='+I;h=get(P);m=main(h);A=m.split('<h2>Arved</h2>')[1].split('</section>')[0]
check('page: opens clean',not bad(h) and 'style="' not in m and 'os-votjad-v205900.css' in h and 'tel:+3725550000' in m,h[-600:])
check('contract: the new one, not the ended one','cccc0002">kuni ' in m and '5% käibest' in m and 'lõpeb 20 päeva pärast' in m and 'cccc0001' not in m and 'tähtajatu' in m)
check('exam: best try per worker','1 tehtud, 1 läbimata' in m and 'keegi pole teinud' in m and 'Kose: keegi pole eksamit teinud' in m and 'eeee0002' in m and 'eeee0001' not in m and 'Võõras' not in m)
check('lessons: examples do not count','2 / 2 läbitud' in m and '1 / 2 läbitud' in m and 'Kose: 1 õppetund läbimata' in m and 'Demo Inimene' not in m)
check('invoices: of this company only, cancelled not in the sum',Y+'-001' in A and Y+'-004' in A and Y+'-003' not in A and 'tühistatud' in A and re.search(r'<b>125[,.]?0{0,2}.€</b>',A),A[:900])
check('says nothing about being paid',not re.search('tasumata|makstud|maksmata',m,re.I))
check('last month without an invoice, only where there is a fee','arve tegemata' in m and '&amp;teha=47"' in m and '&amp;teha=65"' not in m)
j=J(PD+'/os-arved-v19960.json');j['a'][Y+'-005']=inv(47,PM,'123456',50000);W('os-arved-v19960.json',j);check('and gone when it is made','arve tegemata' not in get(P))
check('list: what waits, in words (21.0.94)',re.search(r'wa59">Tegemata: [a-zõ]',get('votjad')) and 'Kolde Selver, Kose' in get('votjad'))
check('a pizzeria has one franchisee',post(o,'fk59',what='new',n='Teine',**{'pids[]':['65','900011']}).endswith('ok59=dup') and len(J()['v'])==1)
r=post(o,'fk59',what='new',n='Üksik',reg='',e='vale',**{'pids[]':['900011']});I2=re.search(r'f=([a-f0-9]{8})&ok59=mail$',r).group(1);h=get('votjad&f='+I2)
check('without a register code the pizzeria decides, wrong e-mail stays empty',not bad(h) and J()['v'][I2]['e']=='' and 'Arveid pole veel tehtud' in h and 'value="47"' not in h.split('id="muuda59"')[1])
j=J();j['v'][I]['pids'].append(555);j['v'][I]['at']=n-100;W('os-votjad-v205900.json',j)
W('os-yleandmine-v205400.json',{'y':{'bbbb0001':{'pid':65,'n':'Järgmine OÜ','d':day(1),'at':n-90,'done':n-50}}})
check('after a handover it asks to change','Kose: uus omanik on Järgmine OÜ' in get(P))
post(o,'fk59',what='edit',f=I,n='Pitsa OÜ',reg='123456',**{'pids[]':['47']})
check('edited: Kose left, a pizzeria hidden in OS stays',J()['v'][I]['pids']==[47,555] and 'Järgmine OÜ' not in get(P) and not bad(get(P)))
check('delete asks first','ok59' not in post(o,'fk59',what='del',f=I2) and I2 in J()['v'])
check('wrong csrf changes nothing',req(o,'os/',{'csrf':'x','action':'fk59','what':'del','f':I2,'sure':'1'}) and I2 in J()['v'])
check('Andmed names the data','Partnerid (ettevõte' in get('pitseeriad'))
subprocess.run(['php','-r','file_put_contents($argv[1],json_encode(["list"=>[str_repeat("d",12)=>["name"=>"J","hash"=>password_hash("juhataja-99",PASSWORD_DEFAULT),"ids"=>[47],"at"=>0]]]));',PD+'/os-managers-v1894.json'],check=True)
mj={};c,h,_=req(mj,'os/');req(mj,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-99'});h=get('frantsiis',mj);mj['t']=csrf(h)
check('Juhataja: no tile, no page, no writing','votjad' not in main(h) and 'fk59' not in get(P,mj) and post(mj,'fk59',what='del',f=I,sure='1')=='./' and I in J()['v'])
check('nobody without a login','Pitsa OÜ' not in req({},'os/?v='+P)[1])
check('deleted, contracts and invoices stay',post(o,'fk59',what='del',f=I2,sure='1').endswith('ok59=del') and list(J()['v'])==[I] and len(J(PD+'/frantsiis-v19280.json')['lepingud'])==4)
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
