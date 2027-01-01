# 20.18: Robinsoni OS pack 13: fair comparison in Aruanne, dough reminder, numbers on report rows, short photo box, Andmed on the phone.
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
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["owner-v1861","owner-more-v1881","os-v1941","os-v19180","os-read-v201300","os-kaebused-v19530","os-otsus-v201000","os-vordlus-v201800","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","dough-real-v201200","os-tellitud-v209500"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
# (1) pure: the time of day is a parameter, so the test does not depend on the clock
day=json.dumps({'2026-12-18':{'n':40,'m':80000,'mn':40,'p':60,'h':{'11':10,'12':10,'18':20},'z':{'Margherita':40,'Kebab':1}},'2026-12-17':{'n':10,'m':20000,'h':{'12':10}}})
fair=lambda pk,t:json.loads(php('echo json_encode(pp201800_fair(json_decode($argv[2],true),$argv[3],"2026-12-19",new DateTimeImmutable("2026-12-25 ".$argv[4],$tz)));',day,pk,t))
a=fair('7','12:30')
check('(1) the last day of the period before is cut to this time',a['2026-12-18']['n']==15 and a['2026-12-18']['m']==30000 and a['2026-12-18']['z']['Margherita']==15 and a['2026-12-17']['m']==20000,a)
check('(1) morning = nothing yet, evening = the whole day',fair('30','08:00')['2026-12-18']['m']==0 and fair('kuu','23:59')['2026-12-18']['m']==80000)
check('(1) closed periods stay whole',fair('eelmine','08:00')==json.loads(day) and fair('koik','08:00')==json.loads(day))
c,h=page('?v=aruanne');check('Aruanne opens',c==200 and not bad(h) and bal(h))
T=dict(re.findall(r'<details class="rp13"><summary><span class="h13">(?:<svg.*?</svg>)?([^<]*)</span><b>([^<]*)</b>',h,re.S))
check('(3) numbers on the rows',T.get('Pitsad pitseeriate kaupa')=='Margherita' and T.get('Boonused')=='pole veel' and T.get('Kuidas makstakse')=='pole veel' and '€' in T.get('Käive kuude kaupa',''),T)
# (2)
opn=lambda t:php('echo pp201800_dough_open(new DateTimeImmutable($argv[2],$tz))?1:0;',t)
check('(2) only E/K/R before 15:05',[opn(x) for x in('2026-12-28 09:00','2026-12-28 15:04','2026-12-28 15:05','2026-12-29 09:00','2026-12-26 09:00')]==['1','1','0','0','0'])
open(PD+'/dough-site-days-47.json','w').write('{}') # the seed above is «yesterday», on 29.12 that was this very day
open(PD+'/dough-site-days-65.json','w').write(json.dumps({'2026-12-28':{'i':{'jahutatud_tainas':4},'n':1,'t':'09:10'}}))
TF=PD+'/owner-tasks-v1881.json'
if os.path.exists(TF):os.remove(TF)
post=lambda t:php('echo pp201800_dough_post([47,65],new DateTimeImmutable($argv[2],$tz));',t)
tasks=lambda:list(json.load(open(TF))['t'].values()) if os.path.exists(TF) else []
r=post('2026-12-28 10:00');t=tasks()
check('(2) only the pizzeria that has not ordered gets one task',r=='r70task' and len(t)==1 and t[0]['to']==[47] and t[0]['t'].startswith('Tellige tainas täna, E 28.12, kuni 15:05.'),(r,t))
post('2026-12-28 10:05');check('(2) a second tap adds nothing',len(tasks())==1)
check('(2) too late = nothing',post('2026-12-28 15:10')=='' and len(tasks())==1)
hh=lambda:php('echo pp201800_dough_html([47,65],new DateTimeImmutable("2026-12-28 10:00",$tz),"x");')
check('(2) then it says the kitchen has it','Meenutus on köögis' in hh() and '<form' not in hh(),hh())
os.remove(TF);check('(2) before: a button',hh().count('Meenuta köögile</button>')==1,hh())
c,_,hd=req(o,'os/',{'csrf':csrf(h),'action':'dough-remind'});check('(2) the page action answers',c==303 and '?v=tainas' in hd['Location'],(c,hd['Location']))
if os.path.exists(TF):os.remove(TF)
c,h=page('?v=tainas');check('Tainas opens',c==200 and not bad(h) and bal(h))
# (4)(5)
box='<section><ul>'+'<li>x</li>'*11+'</ul></section>'
f=php('echo pp201800_fold($argv[2])."|".pp201800_fold($argv[3]);',box,'<ul>'+'<li>x</li>'*5+'</ul>')
check('(4) four rows, the rest under a tap, a short list as it was',f=='<section><ul>'+'<li>x</li>'*4+'</ul><details class="m13"><summary>Veel 7</summary><ul>'+'<li>x</li>'*7+'</ul></details></section>|<ul>'+'<li>x</li>'*5+'</ul>',f)
c,h=page('?v=retseptid');check('Retseptid opens',c==200 and not bad(h) and bal(h))
c,h=page('?v=pitseeriad');n=h.count('<tr><th scope="row">');A=cut(h,'class="ad18"','</div>')
check('(5) Andmed: one list for the phone and the computer (v21.0.68)',c==200 and bal(h) and A.count('<details>')>=15 and A.count('Hoitakse: ')==A.count('<details>') and 'class="d71"' not in h,(n,A.count('<details>')))
check('no style attribute in the new code','style="' not in open(WEB+'/auth/os-vordlus-v201800.php').read())
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
