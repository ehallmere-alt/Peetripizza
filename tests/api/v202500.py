# 20.25: Robinsoni OS pack 15: fair comparison on Täna, pizzeria page and Kuu aruanne, dough amount in the reminder, days left in Kampaaniad.
# Local files only. Run after tests/api/setup.sh.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':59*k,'h':{'12':20*k,'18':30*k},'s':{'k':30*k,'d':(20 if pid==47 else 10),'h':0},'z':({'Margherita':30,'Kebab':29} if pid==47 else {'Margherita':110,'Kebab':8})} for i in range(0,45)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'r':{'live-%024d'%j:{'d':D(j%6),'at':(int(time.time())-3600)*1000,'n':str(100+j),'t':(2 if pid==65 else 5),'s':(3 if pid==65 else 5),'p':4,'w':'Mari','c':'Pitsa oli kylm <b>'} for j in range(6)}},open(PD+'/ratings-%d.json'%pid,'w'))
    json.dump({D(1):{'i':{'jahutatud_tainas':(5 if pid==47 else 9),'kylmutatud':(9 if pid==47 else 1)},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","dough-real-v201200","os-tellitud-v209500"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
# (1)(2) source level: every comparison with the period before goes through pp201800_fair (its own cases are in v201800.py)
src=open(WEB+'/omanik.php').read()
check('(1)(2) Täna, pizzeria page and Kuu aruanne compare up to the same time',"pp201800_fair((array)$pts[$id]['days'],$g90,$gFrom,$nowT)" in src and "pp201800_fair((array)$p['days'],'7',$k7f,$nowT)" in src and "$partial?pp201800_fair((array)$p['days'],'kuu',$pTo,$nowT):$p['days']" in src)
# every day is the same, today has only what came so far: with a fair comparison nothing has changed
frac=lambda:json.loads(php('$n=new DateTimeImmutable("now",$tz);echo json_encode([(int)$n->format("G"),(int)$n->format("i")]);'))
def seed():
    H,M=frac();h={str(k):10 for k in range(24)};th={str(k):10 for k in range(H)};th[str(H)]=10*M//60;n=sum(th.values())
    for pid in(47,65):
        d={D(i):{'n':240,'m':480000,'mn':240,'p':240,'h':h,'s':{'k':240,'d':0,'h':0},'z':{'Margherita':240}} for i in range(1,70)}
        d[D(0)]={'n':n,'m':n*2000,'mn':n,'p':n,'h':th,'s':{'k':n,'d':0,'h':0},'z':{'Margherita':n}}
        json.dump({'days':d},open(PD+'/analytics-days-%d.json'%pid,'w'))
seed()
flat=lambda h:not re.search(r'[▲▼]\s*(?:[2-9]|\d\d+)\s*%',re.sub('<[^>]+>','',h))
c,h=page('?v=koht&id=47');k=cut(h,'class="kn22"','class="');c2=cut(h,'<section class="kh22','</section>')
check('(1) pizzeria page: 7 päeva has not «fallen» in the morning',c==200 and not bad(h) and bal(h) and '7 päeva' in c2 and flat(re.sub(r'(?s)<div><span>(?:Täna|Tellimusi)</span>.*?</div>','',c2)),c2[:900])
for g in('7','30'):
    c,h=page('?v=punktid&g='+g);x=cut(h,'<section class="hero' if '<section class="hero' in h else 'KÄIVE','</section>');check('(1) Täna, '+g+' päeva: the same',c==200 and not bad(h) and bal(h) and flat(x),re.sub('<[^>]+>',' ',x)[:300])
check('(1) phone chart of 7 days: short day names','.%s</text>'%today.strftime('%m').lstrip('0') not in (re.findall(r'<svg class="cols c830 n830".*?</svg>',page('?v=punktid&g=7')[1],re.S) or ['.x</text>'])[0])
c,h=page('?v=kuu&m='+today.strftime('%Y-%m'));x=cut(h,'class="a4kpis"')
over=today.day>(today.replace(day=1)-datetime.timedelta(days=1)).day # on the 31st the month before has no such day: it is counted whole
check('(2) Kuu aruanne: the running month says how it compares',c==200 and not bad(h) and bal(h) and (over or 'viimane päev sama kellaajani' in h and (today.day<3 or flat(x))),re.sub('<[^>]+>',' ',x))
# (3) the moment is a parameter; fixture = 28 days of 59 pizzas before a Monday
json.dump({'days':{(datetime.date(2026,12,28)-datetime.timedelta(days=i)).isoformat():{'n':50,'m':1000,'p':9} for i in range(1,40)}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{}},open(PD+'/analytics-days-65.json','w'))
json.dump({x:{'i':{'jahutatud_tainas':q},'n':1,'t':'09:10'} for x,q in(('2026-12-14',20),('2026-12-21',26),('2026-12-23',5))},open(PD+'/dough-site-days-47.json','w'));json.dump({'2026-12-01':{'i':{'jahutatud_tainas':4},'n':1,'t':'09:10'}},open(PD+'/dough-site-days-65.json','w'))
adv=lambda i,t:php('echo pp202500_advice((int)$argv[2],new DateTimeImmutable($argv[3],$tz));',str(i),t)
check('(3) the amount is the mean of real Monday orders (v20.95)',adv(47,'2026-12-28 10:00')==' Tavaliselt esmaspäeval 23 vanni. Lahuta see, mis külmkapis on.',adv(47,'2026-12-28 10:00'))
check('(3) no history or no order day = no amount',adv(65,'2026-12-28 10:00')=='' and adv(47,'2026-12-29 10:00')=='',(adv(65,'2026-12-28 10:00'),adv(47,'2026-12-29 10:00')))
TF=PD+'/owner-tasks-v1881.json'
if os.path.exists(TF):os.remove(TF)
tasks=lambda:list(json.load(open(TF))['t'].values()) if os.path.exists(TF) else []
post=lambda t:php('echo pp201800_dough_post([47,65],new DateTimeImmutable($argv[2],$tz));',t)
r=post('2026-12-28 10:00');t={x['to'][0]:x['t'] for x in tasks()}
check('(3) each kitchen gets its own amount, whole text fits',r=='r70task' and t=={47:'Tellige tainas täna, E 28.12, kuni 15:05. Tavaliselt esmaspäeval 23 vanni. Lahuta see, mis külmkapis on.',65:'Tellige tainas täna, E 28.12, kuni 15:05.'},(r,t))
f=json.load(open(PD+'/dough-site-days-47.json'));f['2026-12-21']['i']['jahutatud_tainas']=40
json.dump(f,open(PD+'/dough-site-days-47.json','w'));post('2026-12-28 11:00');check('(3) another amount later is not a second task',len(tasks())==2,tasks())
if os.path.exists(TF):os.remove(TF)
# (6)
left=lambda s,a,b,t:php('echo pp202500_left(["from"=>$argv[2],"to"=>$argv[3]],$argv[4],$argv[5]);',a,b,s,t)
check('(6) days left',[left('kaib','2026-12-20','2026-12-31','2026-12-25'),left('kaib','2026-12-20','2026-12-25','2026-12-25'),left('tulemas','2026-12-26','2026-12-31','2026-12-25'),left('labi','2026-12-01','2026-12-05','2026-12-25')]==[' · lõpeb 6 päeva pärast',' · lõpeb täna',' · algab homme',''])
c,h=page('?v=tainas');check('Tainas opens with the layer',c==200 and not bad(h) and bal(h) and re.findall(r'assets/(os-[a-z0-9-]+)\.css',h).count('os-aus-v202500')==1)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
