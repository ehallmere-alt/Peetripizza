# 20.99.5: pizza boxes in OS, supplier Kulukaubandus. Run after tests/api/setup.sh.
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
TZ='new DateTimeZone("Europe/Tallinn")';F=PD+'/os-karbid-v209950.json';FR=PD+'/frantsiis-v19280.json'
def run(code,*a):
    r=subprocess.run(['php','-d','display_errors=1','-r','declare(strict_types=1);chdir($argv[1]);foreach(["bootstrap","owner-v1861","owner-more-v1881","os-kampaania-v19950","os-karbid-v209950"] as $f)require_once "auth/$f.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
def st(rows,today='2026-12-27'):
    r=run('echo json_encode(pp209950_state(json_decode($argv[2],true),"a",$argv[3]));',json.dumps([{'d':d,'k':k,'q':{'a':n}} for d,k,n in rows]),today)
    try:return json.loads(r)
    except ValueError:return {'err':r}
s=st([('2026-12-07','count',300),('2026-12-10','in',500),('2026-12-17','count',400)])
check('used = before + delivered - now; the rest by that pace',s.get('day')==40 and s.get('now')==0 and s.get('left')==0,s)
s=st([('2026-12-07','count',300),('2026-12-10','in',500),('2026-12-17','count',400),('2026-12-20','in',500)])
check('a delivery after the count is added',s.get('now')==500 and s.get('left')==12,s)
s=st([('2026-12-20','count',300),('2026-12-21','in',100)]);check('one count: nothing is guessed',s.get('day') is None and s.get('now') is None and s.get('left') is None and s.get('in')==100,s)
s=st([('2026-12-10','count',100),('2026-12-20','count',300)]);check('more than there can be: said, no pace',s.get('bad') is True and s.get('day') is None,s)
s=st([('2026-12-20','in',100)]);check('only a delivery is not a stock',s.get('c') is None and s.get('now') is None,s)
s=st([('2026-12-24','count',100),('2026-12-27','count',100)]);check('nothing used: no days, no division by zero',s.get('day')==0 and s.get('now')==100 and s.get('left') is None,s)

for f in(F,FR):os.path.exists(f) and os.remove(f)
o=login('omanik-test-123');T=date.fromisoformat(run('echo (new DateTimeImmutable("now",'+TZ+'))->format("Y-m-d");'));D=lambda n:(T-timedelta(days=n)).isoformat()
tok=lambda j:csrf(req(j,'os/?v=karbid')[1])
def post(j,d):
    c,_=req(j,'os/',{'csrf':tok(j),'action':'kr99',**d});h=req(j,'os/?v=karbid')[1];return c,h
c,h=req(o,'os/?v=karbid');m=main(h)
check('first: the owner picks the sizes, nothing is chosen for them',c==200 and not bad(h) and bal(m) and '33 × 33 cm' in m and 'checked' not in m and 'Lugesin' not in m,txt(m))
c,h=post(o,{'what':'types','s[]':['1'],'n[uus0]':'Logoga <b>karp','k[uus0]':'75'})
J=json.load(open(F));K=list(J['t']);check('sizes saved: a pack of the shop and an own one',[(x['n'],x['k']) for x in J['t'].values()]==[('33 × 33 cm',50),('Logoga b karp',75)],J)
A,B=K
c,h=post(o,{'what':'types','n[uus0]':'Karp','k[uus0]':'0'});check('a size without a pack is refused',len(json.load(open(F))['t'])==2)
add=lambda j,**k:post(j,{'what':'add','id':'47','k':'in','d':D(0),**k})
c,h=add(o,**{'d':D(20),'k':'count','p[%s]'%A:'6'});c,h=add(o,**{'d':D(15),'p[%s]'%A:'10','l[%s]'%A:'20'});c,h=add(o,**{'d':D(10),'k':'count','p[%s]'%A:'8','l[%s]'%A:'20'})
q=[r['q'] for r in json.load(open(F))['m']['47']];check('packs and single boxes become boxes',q==[{A:300},{A:520},{A:420}],q)
c,h=req(o,'os/?v=karbid&id=47');m=main(h);t=txt(m)
check('the page: about 20 left, 40 a day, tells to look',not bad(h) and bal(m) and 'umbes 20 tk' in t and 'kulub 40 päevas' in t and 'jätkub tänaseks' in t and 'class="low"' in m and 'value="47" selected' in m,t)
n0=len(json.load(open(F))['m']['47'])
for d in({'d':D(-1),'p[%s]'%A:'1'},{'d':D(200),'p[%s]'%A:'1'},{'d':'2026-02-31','p[%s]'%A:'1'},{'p[%s]'%A:'-5'},{'p[%s]'%A:'abc'},{'p[%s]'%A:'0'},{},{'p[zz]':'5'},{'id':'999','p[%s]'%A:'1'},{'d[]':'x'},{'p[%s][]'%A:'1'}):c,h=add(o,**d)
J=json.load(open(F));check('bad day, amount or pizzeria writes nothing',len(J['m']['47'])==n0 and list(J['m'])==['47'] and not bad(h),J['m'])
add(o,**{'p[%s]'%B:'2'});add(o,**{'p[%s]'%B:'2'});check('the button pressed twice is one delivery',len(json.load(open(F))['m']['47'])==n0+1)
i=json.load(open(F))['m']['47'][-1]['i'];post(o,{'what':'del','id':'47','i':i});a=len(json.load(open(F))['m']['47']);post(o,{'what':'del','id':'47','i':i,'sure':'1'})
check('a wrong entry goes only with the tick',a==n0+1 and len(json.load(open(F))['m']['47'])==n0)
c,_=req(o,'os/',{'csrf':'x','action':'kr99','what':'add','id':'47','k':'in','d':D(0),'p[%s]'%A:'1'});check('no csrf, no entry',len(json.load(open(F))['m']['47'])==n0)
# a Juhataja: own pizzeria only, no sizes
subprocess.run(['php','-r','chdir($argv[1]);require "auth/bootstrap.php";foreach(["owner-v1861","os-v1894"] as $f)require_once "auth/$f.php";pp1894_managers_save(["ab12cd34ab12"=>["name"=>"Test","hash"=>password_hash("juhataja-65-pw",PASSWORD_DEFAULT),"ids"=>[65],"at"=>time()]]);','--',WEB],check=True)
g=login('juhataja-65-pw');c,h=req(g,'os/?v=karbid');m=main(h);check('Juhataja sees own pizzeria, no sizes form',c==200 and not bad(h) and 'Kose' in m and 'Kolde' not in m and 'suurused99' not in m,txt(m)[:300])
add(g,**{'p[%s]'%A:'1'});add(g,**{'id':'65','p[%s]'%A:'3'});post(g,{'what':'types','n[uus0]':'X','k[uus0]':'5'});J=json.load(open(F))
check('Juhataja writes for own pizzeria only',len(J['m']['47'])==n0 and J['m']['65'][0]['q']=={A:150} and len(J['t'])==2,J)
# the supplier
c,h=req(o,'os/?v=fr&s=partnerid');check('no suppliers yet: the first step stays',not os.path.exists(FR) and 'Lisa need kolm' in h)
req(o,'os/',{'csrf':csrf(h),'action':'fr-seed'});c,h=req(o,'os/?v=fr&s=partnerid');m=main(h)
check('Kulukaubandus is added once, with its logo',m.count('Kulukaubandus')==1 and 'partner-kulukaubandus-v209950.png' in m and 'partner-noo-v201000.png' in m and not bad(h),txt(m))
i=[k for k,v in json.load(open(FR))['partnerid'].items() if v['title']=='Kulukaubandus'][0];c,h=req(o,'os/?v=fr&s=partnerid&id='+i);check('its card: contacts and the boxes','tallinn@kulukaubandus.ee' in h and 'href="?v=karbid"' in h and not bad(h))
req(o,'os/',{'csrf':csrf(h),'action':'fr-del','s':'partnerid','id':i,'sure':'1'});c,h=req(o,'os/?v=fr&s=partnerid');check('a deleted one does not come back','Kulukaubandus' not in main(h))
c,h=req(o,'os/?v=tainas');check('Tainas leads to Karbid','href="?v=karbid"' in main(h) and not bad(h))
check('no inline style',' style="' not in main(req(o,'os/?v=karbid')[1]))
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
