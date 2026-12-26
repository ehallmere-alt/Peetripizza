# 19.84: Robinsoni OS → Aruanne (owner 23.12 «Tagasilükatud сделаем», «Давай käive tunnis»):
# «Tühistatud» → «Tagasilükatud» list per pizzeria (style of Käive tunnis), «Tõhusus» → «Käive tunnis»,
# the average «Keskmine … tunnis» no longer counts pizzerias with no orders read (they were 0 €/h).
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
sec=lambda h,i:h[h.index('id="%s"'%i):h.index('</section>',h.index('id="%s"'%i))] if 'id="%s"'%i in h else ''
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>70,'name'=>'Tühi Punkt']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
for pid,m in ((47,30000),(65,20000)):
    json.dump({'days':{D(i):{'n':20,'m':m,'mn':10,'p':20,'h':{'12':10,'18':10},'z':{'Margherita':5}} for i in range(1,6)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
for pid in (47,65,70):json.dump({'t%08d'%pid:{'seen':now-20,'kind':'Android','version':'19.84.0','mode':'live','live_at':now-30,'name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
rows={str(i):{'wait':20,'closed':False,'hours':[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':10,'toHour':20}],'phone':'','toppings':[],'products':[]} for i in (47,65,70)}
json.dump({'at':now+100000,'rows':rows},open(PD+'/owner-site-v1847.json','w'))
at=lambda i:int(time.mktime(datetime.date.fromisoformat(D(i)).timetuple()))*1000+43200000
json.dump({'o':{'live-'+'a'*24:{'d':D(1),'at':at(1),'n':'1','m':1890,'x':1,'w':'k','r':'pitsa otsas'},'live-'+'b'*24:{'d':D(2),'at':at(2),'n':'2','m':1000,'x':1,'w':'s'}}},open(PD+'/orders-v1881-47.json','w'))
json.dump({'o':{'live-'+'c'*24:{'d':D(1),'at':at(1),'n':'3','m':500,'x':1,'w':'s'}}},open(PD+'/orders-v1881-70.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=aruanne&p=7')
check('Aruanne opens with the 19.84 layer',c==200 and not bad(h) and 'os-reject-v19840.css?v=19.84.0' in h,h[:300])
check('old «Tühistatud» fold gone, no «Tõhusus» heading','id="tuhistatud"' not in h and '>Tõhusus<' not in h)
t=sec(h,'tagasilukatud')
check('Tagasilükatud: total line',re.search(r'class="avg24">Kokku <b>3</b> · <b>34 €</b>',t),t[:600])
check('Tagasilükatud: Kolde first, köök + saidil + %',t.find('Kolde Selver')<t.find('Tühi Punkt') and 'köök 1 · kodulehel 1 · ' in t and re.search(r'kodulehel 1 · \d+,\d%',t),t[:1500])
check('Tagasilükatud: no % for a pizzeria with no sales read','kodulehel 1</small>' in t,t)
check('Tagasilükatud: latest with the kitchen reason','„pitsa otsas”' in t and 'Köök keeldus' in t)
k=sec(h,'tohusus')
check('«Käive tunnis» heading','</svg>Käive tunnis</h2>' in k or '>Käive tunnis</h2>' in k,k[:300])
m=re.search(r'class="avg24">Keskmine <b>(\d+) €</b>',k)
# 19.99: 2500 € over 2 pizzerias × (5 days × 10 h + the hours already open today, 10–20). Without today's hours the check
# failed every day after ~13:00 Tallinn (23 €) and stopped the deploy of 19.98. The empty third pizzeria would give ≤ 17 €.
hh=float(subprocess.run(['php','-r','$n=new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn"));echo $n->format("G")+$n->format("i")/60;'],capture_output=True,text=True).stdout)
want=2500/(2*(50+min(10,max(0,hh-10))))
check('average only over pizzerias with orders (%.1f € between 30 and 20)'%want,m and abs(int(m.group(1))-want)<=1,m and m.group(0))
check('pizzeria with no orders: «—», grey, «tellimusi pole»','tellimusi pole' in k and 'low24' in k and '<b>0 €<small>/h' not in k,k[-900:])
for f in glob.glob(PD+'/orders-v1881-*.json'):os.remove(f)
c,h,_=req(o,'os/?v=aruanne&p=7')
check('no refusals → one short line','Selles perioodis ei lükatud ühtegi tellimust tagasi.' in sec(h,'tagasilukatud'))
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
