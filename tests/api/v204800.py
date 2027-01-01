# 20.48: Ostetakse koos (152), Kas viimane tund tasub (154), tahvli aku (166), uus tahvel QR-iga (167), Seaded fold (172), Prindi A4 (173), Menüü kontroll (175). Local files only.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)

def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-v1895","qr-v1865"] as $f)if(is_file("%s/auth/$f.php"))require_once "%s/auth/$f.php";%s'%(WEB,WEB,code)],capture_output=True,text=True,cwd=WEB+'/auth');return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
now=int(time.time());TZ=datetime.timezone(datetime.timedelta(hours=2))
for f in glob.glob(PD+'/analytics-*')+glob.glob(PD+'/heartbeat-*')+[PD+'/tahvel-qr-v204800.json',PD+'/os-pass-v19750.json',PD+'/internal-status-47.json']:
    if os.path.exists(f):os.remove(f)
# 152: orders
O={};k=0
def add(z,n,ago=2):
    global k
    for _ in range(n):k+=1;O['live-%024x'%k]={'n':str(k),'c':(now-ago*86400)*1000,'m':1500,'p':1,'z':z}
add({'Pepperoni':1,'Pepsi':1,'Garlic dip kaste':1},4);add({'Pepperoni':2,'Pepsi':1},3);add({'Mafioso':1,'Saku õlu 0,5l':2},9);add({'Mafioso':1,'BBQ kaste':1},2);add({'Mafioso':1},2);add({'Pepsi':1},5);add({'Mafioso':1,'Vesi':1},8,33)
json.dump({'orders':O},open(PD+'/analytics-47.json','w'))
# 154: 28 full days, open 11-22; the last hour is empty on Mondays; Sunday is open until 01:00
days={};T0=datetime.datetime.now(TZ).date()
for i in range(0,30):
    d=T0-datetime.timedelta(days=i);w=d.isoweekday();h=[0]*24;h[11]=2;h[18]=9;h[21]=0 if w==1 else 3;h[0]=5 if w==1 else 0
    days[d.isoformat()]={'n':sum(h),'m':sum(h)*1000,'mn':sum(h),'p':sum(h),'h':h,'hm':[x*1000 for x in h],'z':{'Pepperoni':5},'s':{'k':1,'d':0,'h':0}}
json.dump({'days':days},open(PD+'/analytics-days-47.json','w'))
json.dump({'hours':[{'days':[1,2,3,4,5,6],'mode':'range','fromHour':11,'toHour':22},{'days':[7],'mode':'range','fromHour':11,'toHour':1}],'at':now},open(PD+'/site-hours-v19320-47.json','w'))
if os.path.exists(PD+'/owner-site-v1847.json'):os.remove(PD+'/owner-site-v1847.json')
json.dump({'at':now,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
pg=lambda q:req(o,'os/?v='+q)[1]
h=pg('aruanne');K=h.split('id="koos48"')[1].split('</section>')[0]
check('152: page without errors, both reports are rows',not bad(h) and 'id="tund48"' in h,re.findall(r'(?:Warning|Notice|Fatal)[^\n]{0,200}',h)[:2])
check('152: the strongest set is pizza + drink + sauce with its orders','<b>Pepperoni <i>+</i> Pepsi <i>+</i> Garlic dip kaste</b><span>4 tellimust' in K,K[:500])
check('152: a pair counts orders, not pieces, and the share of that pizza','<b>Pepperoni</b> + Pepsi</span><em>7<small>100%' in K,K)
check('152: no alcohol, no coincidences (2 orders), nothing older than 30 days',not re.search('õlu|BBQ|Vesi',K),K)
check('152: 35% with a drink, of orders with a pizza only','jook <b>35%</b>' in K,K)
U=h.split('id="tund48"')[1].split('</section>')[0];row=re.findall(r'<tr><th scope="row">(\w+)</th>(.*?)</tr>',U,re.S);cells=lambda i:[re.sub('<[^>]+>',' ',x).split() for x in re.findall('<td>(.*?)</td>',row[i][1])]
check('154: first and last hour of every weekday',[r[0] for r in row]==['Esimene','Viimane'] and cells(0)==[['20','11','–12']]*7 and cells(1)[1]==['30','21','–22'],[cells(0),cells(1)])
check('154: a pizzeria open after midnight: the last hour is 0–1 of the next day',cells(1)[6]==['50','0','–1'],cells(1))
check('154: the emptiest hour is named and orange','Kolde Selver, E viimane tund 21–22' in U and U.count('lo48')==1,U[:400])
# 166
k0={};c,h,_=req(k0,'');c,h,_=req(k0,'',{'csrf':csrf(h),'pizzeria_id':47,'password':'right-pass'})
c,h,_=req(k0,'');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',h);tok=tok.group(1) if tok else ''
def beat(**x):
    r=urllib.request.Request(BASE+'api/heartbeat.php',data=json.dumps(dict({'device':'aaaabbbbccccdddd','version':'1','mode':'live'},**x)).encode(),headers={'Cookie':k0['c'],'X-CSRF-Token':tok,'Content-Type':'application/json'})
    try:op.open(r)
    except urllib.error.HTTPError as e:return e.code
    return json.load(open(PD+'/heartbeat-47.json'))['aaaabbbbccccdddd']
r=beat(bat=14,chg=False);check('166: the tablet says its battery',isinstance(r,dict) and r.get('bat')==14 and r.get('chg') is False,r)
r=urllib.request.Request(BASE+'api/heartbeat.php',data=json.dumps({'device':'1234567812345678','version':'1','mode':'live','name':'Number'}).encode(),headers={'Cookie':k0['c'],'X-CSRF-Token':tok,'Content-Type':'application/json'})
try:x=json.loads(op.open(r).read())
except urllib.error.HTTPError as e:x={'code':e.code}
check('v21.0.65: a tablet whose id is digits only is listed too','123456' in [d.get('device') for d in x.get('devices',[])] or x.get('ok') is True,x)
H=json.load(open(PD+'/heartbeat-47.json'));H.pop('1234567812345678',None);json.dump(H,open(PD+'/heartbeat-47.json','w'))
b=lambda:pg('punktid').split('id="h58-bell"')[1].split('</details>')[0]
x=b();check('166: the bell says which tablet','Tahvel tühjeneb' in x and 'Kolde Selver: aku 14%, pane laadima' in x and '?v=kohad&amp;open=47' in x,x)
r=beat(bat=14,chg=True);check('166: charging = quiet',r['chg'] is True and 'Tahvel' not in b())
beat(bat=60,chg=False);check('166: full enough = quiet','Tahvel' not in b())
r=beat(bat='9<b>');r2=beat(bat=900);check('166: nonsense is not kept, an iPad without a level is fine','bat' not in r and 'bat' not in r2 and 'Tahvel' not in b(),[r,r2])
beat(bat=7,chg=False);H=json.load(open(PD+'/heartbeat-47.json'));H['aaaabbbbccccdddd']['seen']=now-3600;json.dump(H,open(PD+'/heartbeat-47.json','w'))
check('166: gone silent with an empty battery','jäi vait, aku oli 7%' in b(),b())
H['aaaabbbbccccdddd']['seen']=now-50000;json.dump(H,open(PD+'/heartbeat-47.json','w'));check('166: after 12 hours not any more','Tahvel' not in b())
# 167
h=pg('kohad&open=47');T=csrf(h);sec=lambda h:h.split('id="uus48-47"')[1].split('</details>')[0]
check('167: without a saved password it says what to do','Kõigepealt salvesta pitseeria parool' in sec(h) and 'qr48' in h and not bad(h))
make=lambda:req(o,'os/',{'csrf':T,'action':'qr48','id':47})[2].get('Location','')
make();check('167: and makes no code',not os.path.exists(PD+'/tahvel-qr-v204800.json') and '<svg' not in re.sub(r'<svg class="s91".*?</svg>','',sec(pg('kohad&open=47'))))
req(o,'os/',{'csrf':T,'action':'r75','id':47,'password':'right-pass'})
def sess():
    for f in sorted(glob.glob(PD+'/sessions/sess_*'),key=os.path.getmtime,reverse=True):
        raw=open(f,errors='ignore').read()
        if raw.startswith('pv1:'):raw=subprocess.run(['php',A+'/vault-worker.php',WEB+'/auth/bootstrap.php','open'],input=raw,capture_output=True,text=True).stdout
        m=re.search(r's:1:"t";s:64:"([a-f0-9]{64})"',raw)
        if m:return m.group(1)
    return ''
l=make();h=pg('kohad&open=47');t=sess();raw=open(PD+'/tahvel-qr-v204800.json').read()
check('167: a QR on the page, only a hash on the disk, no code in the address','<svg class="qr"' in sec(h) and len(t)==64 and t not in raw and t not in l and 'right-pass' not in h+raw,l)
n={};c,p,_=req(n,'tahvel.php?k='+t);check('167: the link shows the pizzeria and a button, nobody is logged in yet',c==200 and 'Kolde Selver' in p and 'Logi sisse</button>' in p and 'right-pass' not in p and 'name="password"' in req(n,'')[1],p[:300])
c,p2,_=req(n,'tahvel.php',{'k':t,'csrf':'x'});check('167: without the CSRF nothing happens and the code still works',c==200 and 'Vajuta uuesti' in p2)
c,_,hd=req(n,'tahvel.php',{'k':t,'csrf':csrf(p)});check('167: the tablet is in the kitchen of that pizzeria',c==303 and hd['Location']=='/peetripizza/' and 'id="ordersPage"' in req(n,'')[1],[c,hd.get('Location')])
check('167: and is remembered',any('PEETRI_REMEMBER' in x for x in hd.get_all('Set-Cookie') or []))
m={};c,p,_=req(m,'tahvel.php?k='+t);check('167: the code works once','enam ei kehti' in p and '<form' not in p)
check('167: OS says it is used','Kood on kasutatud' in sec(pg('kohad&open=47')))
make();t1=sess();make();t2=sess();check('167: a new code cancels the old one',t1!=t2 and 'ei kehti' in req({},'tahvel.php?k='+t1)[1] and 'Kolde' in req({},'tahvel.php?k='+t2)[1])
J=json.load(open(PD+'/tahvel-qr-v204800.json'));J['47']['exp']=now-1;json.dump(J,open(PD+'/tahvel-qr-v204800.json','w'));check('167: after ten minutes it is dead','ei kehti' in req({},'tahvel.php?k='+t2)[1])
check('167: rubbish instead of a code',all('ei kehti' in req({},'tahvel.php?k='+x)[1] for x in['','%3Cscript%3E','a'*64]) and req({},'tahvel.php?k[]=1')[0]==200)
make();t=sess();n={};c,p,_=req(n,'tahvel.php?k='+t);open(A+'/mode.txt','w').write('down');c,p2,_=req(n,'tahvel.php',{'k':t,'csrf':csrf(p)});open(A+'/mode.txt','w').write('ok')
check('167: the site is silent: it says so and the same code works again','ei vastanud' in p2 and 'name="k"' in p2,p2[-500:])
c,_,hd=req(n,'tahvel.php',{'k':t,'csrf':csrf(p2)});check('167: second try with the same code',c==303,c)
z={};check('167: only the owner makes codes',(lambda h:'uus48' not in h)(req(z,'os/?v=kohad&open=47')[1]) and req(z,'os/',{'action':'qr48','id':47,'csrf':'x'})[0] in(200,303,403) and json.load(open(PD+'/tahvel-qr-v204800.json'))['47']['h']==__import__('hashlib').sha256(t.encode()).hexdigest())
# 172
h=pg('pitseeriad');nav=h.split('class="st19-nav"')[1].split('</nav>')[0];G=[(a,re.findall('data-(?:st19|k68)="(\\w+)"',b)) for a,b in re.findall('<h3 class="gr68">([^<]+)</h3>(.*?)(?=<h3|$)',nav,re.S)]
check('v21.0.68: Seaded in four named parts, no fold, nothing lost',G==[('Köök',['koogile','kontaktid','raske','abi']),('Kliendile',['sms','google']),('Sissepääs',['juhatajad','seadmed']),('Robinsoni OS',['lulitid','andmed','kiri','tekst','koik'])] and 'ha48' not in nav and 'owner-logout' in nav,G)
check('v21.0.68: every section opens by its address',all('data-open="'+k+'"' in pg('pitseeriad&sec='+k) for k in['koogile','sms','seadmed','lulitid','kiri','andmed']))
v=pg('veel');check('v21.0.68: Kõik lehed has the same parts and every section',all('?v=pitseeriad#'+k+'"' in v for k in['koogile','kontaktid','sms','google','juhatajad','seadmed','lulitid','andmed','kiri']) and [x for x in re.findall('<h3 class="pt67">([^<]+)',v)][-4:]==['Köök','Kliendile','Sissepääs','Robinsoni OS'],re.findall('<h3 class="pt67">([^<]+)',v))
# 173
no=[v for v in['punktid','aruanne','tooted','koht&id=47','tervis','kalender','kohad','kampaaniad&osa=omahind','kaart'] if 'data-pr48' not in pg(v)]
yes0=[v for v in['hinnad','tainas','kampaaniad&osa=tulemused','karbid'] if 'data-pr48' in pg(v)];check('v21.0.66: no button where there is nothing to print (no menu, only zeros, no dough orders: 21.0.79)',not yes0,yes0)
if no:print(pg(no[0])[-900:])
check('173: the button is on the pages with numbers',not no,no)
check('173: not where there is nothing to print or an own button is',not any('data-pr48' in pg(v) for v in['pitseeriad','kuu','kampaaniad','aasta','trykised']))
check('21.0.11: working lists have a title for paper and no button',all('qt48' in (h:=pg(v)) and 'data-pr48' not in h for v in['allergeenid','grammid','kkk','kontroll','teekond']))
# 175
P=lambda n,t=('Juust','Sink'),c=650,**x:dict({'n':n,'c':c,'t':list(t),'l':[],'hh':False,'free':0,'img':True},**x)
M={'pizzas':[P('Pepperoni'),P('Topelt',('Sink','juust')),P('Tühi',()),P('Pool ja pool',(),hh=True,img=False),P('Oma',(),free=5),P('Fotota',('A','B'),img=False),P('väike täht',('A','C')),P('Рepsi pitsa',('A','D')),P('Hinnata',('A','E'),None),P('pepperoni ',('A','F')),P('Kaks',('Sibul','Sibul')),P('Vana koopia',('A','G'),img=None)],
 'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0,'img':True},{'n':'Pepsi','c':250,'t':'','off':0,'img':True}]}],'combos':[],'delivery':[],'fee':None}
open('/tmp/m48.json','w').write(json.dumps(M))
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);json.dump({'at':now,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));json.dump({'at':now,'d':M},open(SM+'/peetri-m-kolde-selver.json','w'))
h=pg('hinnad');Q=[re.sub('<[^>]+>','|',x) for x in re.findall('<li>(.*?)</li>',h.split('id="kontroll48"')[1].split('</details>')[0])]
has=lambda *w:any(all(y in x for y in w) for x in Q)
check('175: everything odd is listed',has('Foto','Fotota') and has('Tühi','koostis on tühi') and has('Hinnata','hind puudub') and has('Topelt','nagu Pepperoni') and has('pepperoni','kaks korda') and has('väike täht','väikese') and has('kirillitsa') and has('Kaks','üks koostisosa') and has('Kordus','|Pepsi|'),Q)
check('175: Pool ja pool, own pizza and an old copy without photos are not mistakes',not has('Pool ja pool') and not has('|Oma|') and not has('Vana koopia') and not bad(h),Q)
M['pizzas']=[P('Pepperoni')];M['groups']=[];json.dump({'at':now,'d':M},open(SM+'/peetri-m-kolde-selver.json','w'));check('175: all fine = one line','1 toodet, kõik korras' in pg('hinnad'))
check('CSP: no style attributes on the new parts',' style="' not in K+U+nav)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
