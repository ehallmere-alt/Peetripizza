# 21.1.0: recipes as photo tiles, written invoices under one tap, sizes said only where they are missing. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,html
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:x=op.open(r);code=x.status
    except urllib.error.HTTPError as e:x=e;code=e.code
    t=x.read().decode()
    for v in x.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t,x.headers
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',html.unescape(h))).replace('\u202f',' ')
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
import datetime
TZ=datetime.timezone(datetime.timedelta(hours=2));now=datetime.datetime.now(TZ);T=now.strftime('%Y-%m-%d');n=int(time.time())
H=lambda i:'%08x'%(0xc0000000+i);W=lambda f,j:json.dump(j,open(PD+'/'+f,'w'))
day=lambda d:(now+datetime.timedelta(days=d)).strftime('%Y-%m-%d')
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>5,'name'=>'Tartu Koht']];")
if os.path.exists(PD+'/recipes-site-v20500.json'):os.remove(PD+'/recipes-site-v20500.json') # the website pizzas are added again
ids=[47]+list(range(5,18));open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'Koht %d']"%(i,i) for i in ids)+'];')
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
days1={'v':1,'days':{}}
y,m=now.year,now.month
for k in range(1,70):
    d=(now-datetime.timedelta(days=k)).strftime('%Y-%m-%d');days1['days'][d]={'n':9,'m':90000,'mn':9,'p':9,'h':{'12':9},'z':{'Margherita':9}}
for i in ids:W('analytics-days-%d.json'%i,days1)
src=open(WEB+'/auth/os-arved-v19960.php').read()
def fold(made):
    # the loop of the page itself over made-up rows
    P=src[src.index('    $w100=count('):src.index("        $o.='<details class=\"iv96'")]
    code='function pp19965_live($a,$id,$m){return $a[$id]??null;}function f($D,$F,$g,$ok,$m){$o="";'+P+'$o.="[".$id."]";}if($in100)$o.="</details>";return $o;}$J=json_decode($argv[1],true);echo f(["a"=>$J[0]],$J[1],$J[2],$J[3],"2026-12");'
    return lambda g,ok:subprocess.run(['php','-r',code,json.dumps([made,{str(i):{} for i in range(1,8)},g,ok])],capture_output=True,text=True).stdout
mk=lambda n:{str(i):str(i) for i in range(8-n,8)}
f=fold(mk(4));a=f({},'')
check('Arved: four written ones go under one tap, the unwritten stay open',a.startswith('[1][2][3]<details class="fo78 kt100"><summary>Arve koostatud <small>4</small></summary>[4]') and a.count('<details')==a.count('</details>')==1,a)
check('Arved: the tap is open right after an invoice was written and for the chosen one',' open>' in f({},'made') and ' open>' in f({'teha':5},''),f({},'made'))
check('Arved: three written ones are not hidden','details' not in fold(mk(3))({},''),'')
c,h,_=req(o,'os/?v=arved');check('Arved opens',c==200 and not bad(h) and h.count('<details')==h.count('</details>'),c)
PP=subprocess.run(['php','-r','$s=file_get_contents($argv[1]."/auth/os-grammid-v203200.php");preg_match("/[$]c100=.*?;[$]eq100=.*?;/",$s,$m);function pp19251_used_sizes($r){return $r["s"];}function pp207800_sizes($r){return implode(",",$r["s"]);}foreach([[[1,2],[1,2],[1,2],[1,2],[1],[]],[[1,2],[1,2],[1]]] as $L){$list=array_map(fn($x)=>["s"=>$x],$L);eval($m[0]);echo json_encode($eq100);}',WEB],capture_output=True,text=True).stdout
check('Grammid: only the set of sizes that most pizzas share is left out',PP=='"1,2"""',PP)
c,h,_=req(o,'os/?v=grammid');check('Grammid: the missing is said',c==200 and not bad(h) and 'grammid puudu' in h,c)
css=open(WEB+'/assets/os-telefon-v206500.css').read()
check('Retseptid: three photo tiles on a phone, two with large text','.rc251-grid{grid-template-columns:repeat(3,minmax(0,1fr))' in css and ':is(.tx1,.tx2) .rc251-grid{grid-template-columns:repeat(2' in css and '.rc251-grid small:not(.empty){display:none}' in css)
check('Frantsiis: two tiles in a row on a phone, rows with the largest text','.os93.org67:not(.tx2) .fgs105 .fr280-tiles{display:grid;grid-auto-rows:auto!important;grid-template-columns:repeat(2' in css)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
