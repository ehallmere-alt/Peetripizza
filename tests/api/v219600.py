# 21.0.96: nothing repeated on an empty system: recipes without grams, a month without orders, pizzerias without orders. Local files only. Run after tests/api/setup.sh.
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
ids=[47,5,6,7,8]
open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'%s']"%(i,'Kolde Selver' if i==47 else 'Koht %d'%i) for i in ids)+'];')
if os.path.exists(PD+'/recipes-site-v20500.json'):os.remove(PD+'/recipes-site-v20500.json') # the website pizzas are added again
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=retseptid');R=h[h.index('class="rc251"'):]
check('Retseptid: «Grammid lisamata» once, with the number',c==200 and not bad(h) and R.count('Grammid lisamata')==1 and 'gm96">Grammid lisamata <span>' in R and R.count('<ul class="rc251-grid">')==1,R[:300])
f=PD+'/recipes-v19250.json';j=json.load(open(f));k=[x for x,r in j['list'].items() if r.get('brand')!='pappa'][-1];j['list'][k]['rows']=[{'i':'Tainas','g':['250','','','','','']}];nm=j['list'][k]['name'];json.dump(j,open(f,'w'))
c,h,_=req(o,'os/?v=retseptid');R=h[h.index('class="rc251"'):];A=R[R.index('rc251-grid'):R.index('gm96')]
check('Retseptid: a written recipe stands before the group',html.escape(nm) in A and A.count('<li>')==1 and R.count('<ul class="rc251-grid">')==2,txt(A))
m=now.strftime('%Y-%m');c,h,_=req(o,'os/?v=kuu&m='+m)
check('Kuu aruanne: a month without orders has no tables of zeros',c==200 and not bad(h) and 'class="a4 ze96"' in h,re.findall(r'<article class="a4[^>]*>',h))
W('analytics-days-47.json',{'v':1,'days':{m+'-01':{'n':5,'m':9000,'mn':5,'p':5,'h':{'12':5},'z':{'Margherita':5}}}})
c,h,_=req(o,'os/?v=kuu&m='+m);T=h[h.index('pt215'):];T=T[:T.index('a4cols')]
check('Kuu aruanne: four pizzerias without orders in one line',c==200 and not bad(h) and 'ze96' not in h and 'Tellimusi pole näha (4): Koht' in T and T.count('<tr')==3 and 'Kolde Selver' in T,txt(T)[:400])
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
