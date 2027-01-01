# 21.0.77: one pizzeria: the month and the year are its own, no tables of one row or of dashes. Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
ok=lambda h:not bad(h) and bal(h)
day=lambda n:time.strftime('%Y-%m-%d',time.localtime(time.time()-n*86400))
def orders(i):
    f=PD+'/analytics-days-%d.json'%i;json.dump({'days':{day(k):{'n':4,'m':8000,'mn':4,'p':5,'s':{'k':4,'d':0,'h':0},'z':{'Margherita':5},'x':{},'h':[0]*12+[4]+[0]*11} for k in range(1,70)}},open(f,'w'));os.chmod(f,0o666)
S={i:(open(PD+'/analytics-days-%d.json'%i).read() if os.path.exists(PD+'/analytics-days-%d.json'%i) else None) for i in(47,65)}
for i in S:orders(i)
Y='aasta&aasta='+day(1)[:4];o=login('omanik-test-123');P=lambda q:req(o,'os/?v='+q)[1]
art=lambda h:h.split('<article class="a4')[1].split('</article>')[0]
k=art(P('kuu'));y=art(P('aasta'));check('two pizzerias: as before','<h2>Robinsoni Restoranid</h2>' in k and '<h3>Pitseeriad</h3>' in k and '<h2>Robinsoni Restoranid</h2>' in y and '<h3>Pitseeriad</h3>' in y)
h=P('kuu&id=47');k=art(h);check('one chosen: its name, no table of dashes',ok(h) and '<h2>Kolde Selver</h2>' in k and '<h3>Pitseeriad</h3>' not in k and k.count('<td>—</td>')<4 and 'Kõik pitseeriad' in h)
check('no «Käive tunnis» without hours','Käive tunnis' not in k)
SF=PD+'/owner-site-v1847.json';old=open(SF).read() if os.path.exists(SF) else None
json.dump({'at':int(time.time())+3600,'rows':{'47':{'wait':20,'closed':False,'hours':[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':10,'toHour':22}],'phone':'','toppings':[],'products':[]}}},open(SF,'w'));os.chmod(SF,0o666)
k=art(P('kuu&id=47'));check('with hours it is there','<h3>Käive tunnis</h3>' in k and 'Tellimusi tunnis' in k)
if old is None:os.remove(SF)
else:open(SF,'w').write(old)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
h=P('kuu');k=art(h);check('one pizzeria: its own month by itself',ok(h) and '<h2>Kolde Selver</h2>' in k and '<h3>Pitseeriad</h3>' not in k and 'v=excel' in h and 'pick320' not in h,k[:300])
h=P('aasta');y=art(h);check('one pizzeria: its own year, no table of one row',ok(h) and '<h2>Kolde Selver</h2>' in y and '<h3>Pitseeriad</h3>' not in y and '<h3>Enim telliti</h3>' in y and '<!--77' not in y,y[:300])
h=P('tainas');check('Tainas says it once',ok(h) and h.count('pole veel näha')==1 and 'Ühtegi tellimust pole näha:' not in h)
for i,v in S.items():
    f=PD+'/analytics-days-%d.json'%i
    if v is None:os.remove(f)
    else:open(f,'w').write(v)
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
