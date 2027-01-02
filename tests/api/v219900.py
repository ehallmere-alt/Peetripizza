# 21.0.99: Menüü on a phone: ten on top and the rest under one tap, one line per pizza in Hinnad. Local files only. Run after tests/api/setup.sh.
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
def days(P):
    for i in ids:W('analytics-days-%d.json'%i,{'v':1,'days':{day(-1):{'n':9,'m':9000,'mn':9,'p':sum(P.values()),'h':{'12':9},'z':P}}})
N=['Margherita','Kebab','Pepperoni','Americana','Bolognese','Mafioso','Cananas','Romana','Topolino','Francescana','Siciliana','Mexicana','Hawaii','Texas','Vegetariana','Al Tonno','Diavola']
days({x:40-k for k,x in enumerate(N)})
c,h,_=req(o,'os/?v=tooted&p=7');S=h[h.index('id="muudi60"'):];S=S[:S.index('</section>')]
check('Tooted: ten on top, the rest under one tap',c==200 and not bad(h) and S.split('<details class="m13 vm98"')[0].count('<li>')==10 and 'Veel 7 pitsat</summary>' in S and S.count('<li>')==17 and S.count('<ol')==S.count('</ol>')==2 and S.count('<details')==S.count('</details>'),txt(S)[:300])
c,h,_=req(o,'os/?v=toode&n=Margherita');S=h[h.index('Pitseeriate kaupa</h2>'):];S=S[:S.index('</section>')]
check('Toode: ten pizzerias, four under one tap',c==200 and not bad(h) and 'Veel 4 pitseeriat</summary>' in S and S.count('<li>')==14 and S.count('<details')==S.count('</details>')==1,txt(S)[:300])
days({x:40-k for k,x in enumerate(N[:12])})
c,h,_=req(o,'os/?v=tooted&p=7');S=h[h.index('id="muudi60"'):];S=S[:S.index('</section>')]
check('Tooted: a list of twelve is not divided',c==200 and 'vm98' not in S and S.count('<li>')==12,S.count('<li>'))
q=open(WEB+'/auth/os-menuu-v19880.php').read();css=open(WEB+'/assets/os-telefon-v206500.css').read()
check('Hinnad: the names of the three numbers stand once, only with costs and only on a phone','<li class="hd98" aria-hidden="true"><span>Hind</span><span>Omahind</span><span>Jääb</span></li>' in q and '.hk45 li.hd98{display:none}' in css and ':not(.tx2) .it88.hk45 li.hd98{display:flex' in css)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
