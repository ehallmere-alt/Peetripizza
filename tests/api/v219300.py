# 21.0.93: a big franchise: openings and partners in the calendar, screens with trouble first, invoices by month. Local files only. Run after tests/api/setup.sh.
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
W('os-avamised-v19950.json',{'a':{H(1):{'kind':'new','n':'Rakvere','b':'peetri','a':'','open':T,'pid':0,'m':{},'done':0,'at':n},H(2):{'kind':'new','n':'Valmispood','b':'peetri','a':'','open':T,'pid':0,'m':{},'done':n,'at':n}}})
P=lambda name,s,off=0:{'n':name,'t':'Valga','b':'peetri','ph':'+372 5000 0001','e':'a@example.com','x':'','s':s,'d':T,'av':'','off':off,'at':n}
W('os-teekond-v204400.json',{'p':{H(1):P('Liis Kask',{'avaldus':T}),H(2):P('Kadunud Partner',{'avaldus':T},n)}})
s={'name':'Robinsoni Restoranid','reg':'12345678','kmkr':'','addr':'Tallinn','iban':'EE382200221020145685','email':'','vat':'0','days':'14'}
A1=lambda m,st='ok',c=10000:{'pid':47,'m':m,'st':st,'date':'2026-12-05','due':'2026-12-19','s':s,'b':{'name':'Ostja','reg':'1','kmkr':'','addr':''},'row':'Tasu','net':c,'vat':0,'sum':c,'at':n}
W('os-arved-v19960.json',{'s':s,'b':{},'a':{'2026-001':A1('2026-10'),'2026-002':A1('2026-11','void',5000),'2026-003':A1('2026-11')}})
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=kalender')
check('Kalender: the opening and the next step with a partner, each with its page',c==200 and not bad(h) and '?v=uus&amp;a='+H(1) in h and '?v=teekond&amp;p='+H(1) in h and 'Liis Kask: kohtumine' in txt(h),txt(h)[-900:])
check('Kalender: an opened pizzeria and a stopped partner are not there','Valmispood' not in h and 'Kadunud' not in h and '5000 0001' not in h)
def screens(k,seen):
    K=next(iter(EK['k']));W('os-ekraanid-v203800.json',{**EK,'s':{H(100+i):{'c':'e%016x'%(i+1),'id':47,'n':'Saal %d'%i,'k':K} for i in range(k)}});W('os-ekraanid-seis-v203800.json',{H(100+i):[x,1920,1080] for i,x in enumerate(seen)})
EK={'k':{H(80):{'n':'Hommik','c':'v%016x'%1,'l':[],'ak':0}},'s':{}}
screens(8,[n]*6+[n-9000]);c,h,_=req(o,'os/?v=ekraanid');f=re.search(r'<details class="fo78 ek93">.*?</summary>',h,re.S)
check('Ekraanid: eight screens, hours unknown: no false alarm, the one never opened stands on top',c==200 and not bad(h) and f and 'Töötab 6 · Väljas 1' in txt(f.group(0)) and h.find('Pole veel avatud')<f.start() and 'Ei vasta' not in h,f and txt(f.group(0)))
check('Ekraanid: every screen is still on the page',all('Saal %d'%i in h for i in range(8)))
screens(3,[n]*3);c,h,_=req(o,'os/?v=ekraanid');check('Ekraanid: three screens stay open',c==200 and not bad(h) and 'ek93' not in h and txt(h).count('Töötab')>=3)
c,h,_=req(o,'os/?v=arved');K=h.split('Kõik arved')[1];F=re.findall(r'<details class="fo78"( open)?><summary>(.*?)</summary>',K,re.S)
check('Arved: by month, newest open, a cancelled one is not in the sum',c==200 and not bad(h) and [x[0] for x in F[:2]]==[' open',''] and 'november 2026 2 arvet · 100,00 €' in txt(F[0][1]) and 'oktoober 2026 1 arve ·' in txt(F[1][1]),[(a,txt(b)) for a,b in F])
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
