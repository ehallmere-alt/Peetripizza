# 21.1.2: product page and campaign results on a phone. Local files only. Run after tests/api/setup.sh.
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
r=subprocess.run(['php','-r','error_reporting(E_ALL&~E_DEPRECATED);function pp1861_eur($c){return number_format($c/100,2,","," ")." €";}$s=file_get_contents($argv[1]."/auth/os-selge-v208000.php");preg_match("/function pp208000_eur.*/",$s,$m);eval($m[0]);$q=file_get_contents($argv[1]."/auth/os-kampaania-v19950.php");preg_match("/[$]nb11=static fn.*?;/",$q,$n);eval($n[0]);echo $nb11(45602800);',WEB],capture_output=True,text=True)
check('Campaign: a sum has no ordinary space, so it is never broken in two lines',r.stdout=='456\u00a0028\u00a0€',repr(r.stdout)+r.stderr)
q=open(WEB+'/auth/os-aktsioon-v203000.php').read();css=open(WEB+'/assets/os-telefon-v206500.css').read()
check('Campaign: «Müüdud» stays a table with its column names on a phone','<div class="tablewrap jk30"><table class="report tk30"><thead>' in q and '.jk30 .report thead{display:table-header-group!important}' in css)
c,x,_=req(o,'os/?v=retseptid');m=re.search(r'\?v=retsept&amp;r=([0-9a-f]+)"',x)
c,x,_=req(o,'os/?v=retsept&muuda=1&r='+m.group(1));check('Recipe opens for writing',c==200 and not bad(x),c)
q=open(WEB+'/auth/os-recipes-v19250.php').read()
check('Recipe: the unit is its own element and goes away with large text on a phone','<i class="gu11"> g</i>' in q and ':is(.tx1,.tx2) .rc251-card .ing .gu11{display:none}' in css)
check('Product: numbers stand under the photo on a phone','.td30 .in30>:not(h2){grid-column:1/-1}' in css)
check('One green for the main button everywhere','main button.primary:not(.danger){background:#17643f!important' in css)
k=open(WEB+'/auth/os-kaebused-v19530.php').read()
check('Kaebus: no codes = one line with a link, not two dead buttons','Hüvitise koode pole.' in k and '#koodid">Lisa koodid</a>' in k)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
