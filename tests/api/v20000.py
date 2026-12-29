# 20.0: Robinsoni OS pack 1 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»): even chart steps, short
# pizzeria page, Pitseeriad with words only when something is wrong, dough advice first, page names, no blank «Mida müüme».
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
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
for pid in (47,65):
    json.dump({'days':{D(i):{'n':198,'m':198000,'mn':198,'p':198,'h':{'0':98,'12':100},'z':{'Margherita':30}} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'a%09d'%pid:{'seen':now-20,'kind':'Android','version':'20.0.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
json.dump({'agent':{'seen':now-9000,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-65.json','w'))
M=lambda j:{'d':D(j),'at':(now-j*86400)*1000,'n':str(100+j),'t':5,'s':5,'p':2 if j==1 else 5}
json.dump({'r':{'live-%024d'%j:M(j) for j in range(1,6)}},open(PD+'/ratings-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
c,h=page('');check('Täna opens, new layer is the last OS stylesheet',c==200 and not bad(h) and re.findall(r'assets/(os-[a-z0-9-]+)\.css',h)[-3:]==['os-pitsa-v206400','os-menuu-v206000','os-telefon-v206500'],re.findall(r'assets/(os-[a-z0-9-]+)\.css',h)[-2:])
g=h[h.find('class="race cum96"'):];g=g[:g.find('</svg>')]
ax=[int(x) for x in re.findall(r'class="tick" x="26" y="[\d.]+" text-anchor="end">(\d+)<',g)]
check('chart: even round steps from 0',len(ax)>=3 and ax[0]==0 and len({b-a for a,b in zip(ax,ax[1:])})==1 and (ax[1] % 5==0 or ax[1] in (1,2)),ax)
c,h=page('?v=koht&id=47')
check('pizzeria: no second list of the same 7 days',c==200 and not bad(h) and 'Viimased 7 päeva' not in h and 'class="wk98"' in h)
rv=h[h.find('class="rv20"'):];first=rv[:rv.find('</ul>')]
check('reviews: three shown, two behind «Veel 2»',first.count('<li')==3 and '<summary>Veel 2</summary>' in rv,first)
check('reviews: only the low mark is named','Tellimine 2,0' in first and 'Maitse' not in first and 'Teenindus' not in first,first)
check('no style="" (page CSP)','style="' not in rv[:3000])
c,h=page('?v=kohad')
row=lambda i:h[h.find('id="k%d"'%i):].split('</summary>')[0]
check('Pitseeriad: all fine = no words',c==200 and not bad(h) and 'class="k93 k70 ok"' in h and 'hl67' not in row(47) and 'st93' not in row(47),row(47))
check('Pitseeriad: printer trouble is written once',row(65).count('Printer')==1 and 'Printer ei vasta' in row(65),row(65))
check('Tahvel · Printer · Peetri sait are still inside the row','class="tv74"' in h)
s=h[h.find('class="k93sum"'):];check('«+ Uus pitseeria» stands with the summary','?v=uus' in s[:s.find('</section>')])
c,h=page('?v=tainas');check('Tainas: one list (v20.95)',c==200 and not bad(h) and h.count('id="tainas81"')==1 and 'id="prognoos96"' not in h)
for q,t in [('?v=kohad','Pitseeriad'),('?v=koduleht','Koduleht'),('?v=muuk&id=47','Mida müüme')]:
    c,h=page(q);check('page name: '+t,c==200 and not bad(h) and '<h1>'+t+'</h1>' in h,re.findall('<h1>.*?</h1>',h))
check('«Mida müüme» without products says why','Toodete nimekirja pole veel' in h)
c,h=page('?v=kaebused');check('Kaebused with nothing yet: the calm line first',c==200 and not bad(h) and h.count('class="none74"')==1 and h.find('class="none74"')<h.find('class="note47"'))
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
