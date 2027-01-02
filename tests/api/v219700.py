# 21.0.97: complaints in parts by the deadline, openings on the map, print above the shopping list, names of the recipes in the book. Local files only. Run after tests/api/setup.sh.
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
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
req(o,'os/?v=punktid');_,h,_=req(o,'os/?v=retseptid')
def tk(i,due,st='uus'):return {'thread':'t%d'%i,'draft':'','at':n-86400*3+i,'upd':n,'email':'a%d@example.com'%i,'name':'Klient %d'%i,'subj':'Teema %d'%i,'pid':47,'ord':'','ord_ok':False,'cat':'muu','cat_ai':'','sum':'','lang':'et','st':st,'due':due,'comp':[],'msgs':[{'d':'in','at':n-86400*3,'text':'Tere','ph':[],'msgid':''}]}
KB=json.load(open(PD+'/kaebused-v19530.json')) if os.path.exists(PD+'/kaebused-v19530.json') else {'v':1}
KB['t']={'k23%08x'%i:tk(i,n-3600 if i<3 else n+86400*9,'toos' if i==1 else 'uus') for i in range(7)};W('kaebused-v19530.json',KB)
c,h,_=req(o,'os/?v=kaebused');M=h[h.index('class="kb47sum'):]
check('Kaebused: parts by the deadline with their numbers',c==200 and not bad(h) and re.findall(r'<h2 class="gr97[^>]*>([^<]+?) <small>(\d+)',M)==[('Tähtaeg möödas','3'),('Aega veel on','4')] and M.count('<ul class="kb47l">')==2 and M.count('</ul>')>=2,re.findall(r'<h2.*?</h2>',M))
check('Kaebused: «Uus» and «Möödas» are not in the rows, «Töös» is',M.count('class="p47">Uus')==0 and M.count('class="p47">Töös')==1 and '>Möödas<' not in M)
c,h,_=req(o,'os/?v=kaebused&f=koik');check('Kaebused: all of them stay one list with the state',c==200 and 'gr97' not in h and h.count('class="p47">Uus')==6)
KB['t']={k:v for k,v in list(KB['t'].items())[:4]};W('kaebused-v19530.json',KB)
c,h,_=req(o,'os/?v=kaebused');check('Kaebused: a short list is not divided',c==200 and 'class="gr97' not in h and '>Möödas<' in h)
W('os-avamised-v19950.json',{'a':{H(1):{'kind':'new','n':'Kuressaare','b':'peetri','a':'','open':day(40),'pid':0,'m':{},'done':0,'at':n},H(2):{'kind':'new','n':'Valga','b':'peetri','a':'','open':'','pid':0,'m':{},'done':n,'at':n},H(3):{'kind':'new','n':'Tallinn Kesklinn','b':'pappa','a':'','open':'','pid':0,'m':{},'done':0,'at':n}}})
c,h,_=req(o,'os/?v=kaart');S=h[h.index('Avame varsti</h2>'):] if 'Avame varsti</h2>' in h else ''
check('Kaart: openings with their day, a finished one is not there',c==200 and not bad(h) and 'v=uus&amp;a='+H(1)+'">Kuressaare' in S and 'Tallinn Kesklinn</a></b><span>päev valimata' in S and '>Valga</a>' not in S,txt(S)[:200])
E=S[S.index('Kus meid veel pole'):];check('Kaart: the town that opens soon is not «Kus meid veel pole»','<b>Kuressaare</b>' not in E and '<b>Valga</b>' in E and h.count('<circle class="s97"')==1,txt(E)[:300])
f=next(iter(glob.glob(PD+'/recipes-v19250*.json')),PD+'/none');j=json.load(open(f));k=[x for x,r in j['list'].items() if r.get('brand')!='pappa'][0];j['list'][k]['rows']=[{'i':'Tainas','g':['250','','','','','']}];json.dump(j,open(f,'w'))
c,h,_=req(o,'os/?v=raamat');B=h[h.index('bk43'):]
check('Raamat: every name leads to its recipe, grams once in the head',c==200 and not bad(h) and B.count('href="#r97-')==B.count(' id="r97-')>5 and 'Koostis, g</th>' in B and '<td>250</td>' in B,(B.count('href="#r97-'),B.count(' id="r97-')))
T0=now.strftime('%Y-%m-%d');W('analytics-days-47.json',{'v':1,'days':{day(-i):{'n':5,'m':9000,'mn':5,'p':5,'h':{'12':5},'s':{'k':4,'d':1,'h':0},'z':{'Margherita':5}} for i in range(10)}})
U=datetime.datetime.now(datetime.timezone.utc);r=lambda a,w:{'number':'1','name':'T','items':[],'amount':10,'serving':'delivery','payment':'card','created_at':None,'ready_at':(U-datetime.timedelta(minutes=a)).isoformat(),'handed_at':(U-datetime.timedelta(minutes=a-w)).isoformat(),'rating':None}
W('handed-47.json',{'live:live-%024x'%i:r(200+i*20,6) for i in range(3)})
c,h,_=req(o,'os/?v=aruanne&p=30');V=h[h.index('id="veel570"'):];V=V[:V.index('class="vr64"')];G=re.findall(r'<h3 class="pg97">(.*?)</h3>',V);I=re.findall(r'<summary><span class="h13">(<svg.*?</svg>)',V,re.S)
check('Aruanne: the reports are tiles in groups, what has no numbers stands last',c==200 and not bad(h) and G[:1]==['Raha'] and 'Köök ja koduleht' in G and G[-1]=='Andmeid veel pole' and 'Muu' not in G and V.count('class="rp13"')==len(I),G)
check('Aruanne: no two tiles with the same sign',len(I)==len(set(I))>6,len(I))
check('Aruanne: «Kuller ootab» is a tile like the others, with its number and rows for the phone','Kuller ootab</span><b>6 min</b>' in V and 'daystable' not in V and 'Tavaliselt ootab">6&nbsp;min' in V,re.findall(r'Kuller ootab.{0,80}',V,re.S))
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
