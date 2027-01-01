# 21.0.4: pizza boxes in OS by orders, supplier Kulukaubandus. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',A+'/web/d1/peetri_owner_auth.php'],check=True)
open(A+'/web/d1/peetri_locations.php','w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j

main=lambda h:h[h.index('<main'):h.index('</main>')]
txt=lambda h:re.sub(r'\s+',' ',html.unescape(re.sub('<[^>]+>',' ',h)))
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','article','form','label'))
from datetime import date,timedelta
import time
F=PD+'/os-karbid-v209950.json';FR=PD+'/frantsiis-v19280.json'
def run(code,*a):
    r=subprocess.run(['php','-d','display_errors=1','-r','declare(strict_types=1);chdir($argv[1]);require_once "auth/bootstrap.php";require_once "auth/owner-v1861.php";require_once "auth/os-feed-v1901.php";require_once "auth/analytics-store-v1901.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
def box(o):return json.loads(run('$o=json_decode($argv[2],true);require_once "auth/os-karbid-v209950.php";echo json_encode(pp209950_order(pp1901_facts($o)));',json.dumps(o)))
L='Margherita (large) — Põhi: thin';S='Margherita (small) — Põhi: thick'
check('a box for every pizza by its size',box({'items':[[L,2],[S,3],['Hawaii (family) — Põhi: thick',1],['Pepsi 0,5 l',4]],'serving':'delivery'})=={'v':3,'s':2,'p':1,'o':0})
check('eaten in the pizzeria: no box',box({'items':[[L,2]],'dineIn':True}) is None)
check('kebab roll and pasta: no pizza box',box({'items':[['Kebabirull kanaga (large)',2],['Pasta Carbonara (small)',1]]}) is None)
r=box({'items':[['Hawaii (large) — Põhi: gluten free',1],[L,1],['Kebabirull (small)',1]]});check('size not known is counted apart',r=={'v':0,'s':1,'p':0,'o':1},r)
check('only drinks: no box',box({'items':[['Pepsi 0,5 l',4]]}) is None)

# through the real store, the way the tablet and the OS reader write
for f in glob.glob(PD+'/analytics*'):os.remove(f)
for f in(F,FR):os.path.exists(f) and os.remove(f)
now=int(time.time()*1000)-60000
def push(pid,orders):
    return run('$n=[];foreach(json_decode($argv[3],true) as $i=>$o)$n[]=["id"=>"live-".substr(hash("sha256",$argv[2].$i),0,24),"number"=>"T".$i,"created"=>(int)$argv[4]]+pp1901_facts($o);pp1901_analytics_apply((int)$argv[2],$n);echo "ok";',str(pid),json.dumps(orders),str(now))
A1=[{'items':[[L,2],[S,1]],'amount':30},{'items':[[S,4]],'amount':20,'serving':'delivery'},{'items':[[L,5]],'amount':50,'dineIn':True},{'items':[['Hawaii (large) — Põhi: gluten free',1]],'amount':9}]
check('orders are stored',push(47,A1)=='ok' and push(47,A1)=='ok' and push(65,[{'items':[[L,1]],'amount':10}])=='ok')
d=json.load(open(PD+'/analytics-days-47.json'))['days'];b=list(d.values())[0].get('b');check('the day has its boxes, a second sync adds nothing',b=={'v':5,'s':2,'p':0,'o':1},d)
d['2026-01-02']={'n':1,'p':9,'b':{'o':9}};d['2026-01-03']={'n':1,'p':9} # before sizes were read
t=json.loads(run('require_once "auth/os-karbid-v209950.php";$d=json_decode($argv[2],true);echo json_encode([pp209950_sum($d,"2026-01-01","2099-01-01"),pp209950_since([47],[47=>["days"=>$d]])]);',json.dumps(d)))
check('days before sizes were read are not made up',t[0]==b and t[1]>'2026-01-03',t)
o=login('omanik-test-123');c,h=req(o,'os/?v=karbid');m=main(h);t=txt(m);check('v21.0.66: with boxes there is the print button','data-pr48' in h)
check('the page: totals and pizzerias, nothing to type in',c==200 and not bad(h) and bal(m) and 'Kokku 8' in t and 'Väike karp 5' in t and 'Suur karp 3' in t and 'Pere karp' not in t and re.search(r'Kolde Selver 5 2 7',t) and re.search(r'Kose 0 1 1',t) and 'method="post"' not in m,t)
check('honest: not all sales, one pizza without a size, nothing about stock','OS ei näe kogu müüki' in t and 'Lisaks 1 pitsa,' in t and 'alles' not in t and 'cm' not in t,t)
c,h=req(o,'os/?v=karbid&p=eelmine');check('a period without boxes says so','pole ühtegi pitsat' in main(h) and not bad(h))
check('v21.0.66: nothing to print there','data-pr48' not in h)
for q in('p=20261201-20261224','p[]=1','a=2026-12-01&b=x','p=koik'):c,h=req(o,'os/?v=karbid&'+q);check('address '+q,c==200 and not bad(h))
subprocess.run(['php','-r','chdir($argv[1]);require "auth/bootstrap.php";foreach(["owner-v1861","os-v1894"] as $f)require_once "auth/$f.php";pp1894_managers_save(["ab12cd34ab12"=>["name"=>"Test","hash"=>password_hash("juhataja-65-pw",PASSWORD_DEFAULT),"ids"=>[65],"at"=>time()]]);','--',WEB],check=True)
g=login('juhataja-65-pw');c,h=req(g,'os/?v=karbid');t=txt(main(h));check('Juhataja sees own pizzeria only',c==200 and not bad(h) and 'Kokku 1' in t and 'Kolde' not in t,t)
# the supplier
c,h=req(o,'os/?v=fr&s=partnerid');check('no suppliers yet: the first step stays',not os.path.exists(FR) and 'Lisa need kolm' in h)
req(o,'os/',{'csrf':csrf(h),'action':'fr-seed'});c,h=req(o,'os/?v=fr&s=partnerid');m=main(h)
check('Kulukaubandus is added once, with its logo',m.count('Kulukaubandus')==1 and 'partner-kulukaubandus-v209950.png' in m and 'partner-noo-v201000.png' in m and not bad(h),txt(m))
i=[k for k,v in json.load(open(FR))['partnerid'].items() if v['title']=='Kulukaubandus'][0];c,h=req(o,'os/?v=fr&s=partnerid&id='+i);check('its card: contacts and the boxes','tallinn@kulukaubandus.ee' in h and 'href="?v=karbid"' in h and not bad(h))
req(o,'os/',{'csrf':csrf(h),'action':'fr-del','s':'partnerid','id':i,'sure':'1'});c,h=req(o,'os/?v=fr&s=partnerid');check('a deleted one does not come back','Kulukaubandus' not in main(h))
c,h=req(o,'os/?v=tainas');check('Tainas leads to Karbid','href="?v=karbid"' in main(h) and not bad(h))
check('no inline style',' style="' not in main(req(o,'os/?v=karbid')[1]))
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
