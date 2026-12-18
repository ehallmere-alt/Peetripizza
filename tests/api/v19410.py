# 19.41: Boonused by day (private_data/bonus-days-<id>.json) and Robinsoni OS → Aruanne → Boonused.
# Mock site only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(jar,path,data=None,form=True,headers=None):
    h=dict(headers or {})
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:
        body=urllib.parse.urlencode(data,doseq=True).encode() if form else json.dumps(data).encode()
        h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def rj(p):
    try:return json.load(open(p))
    except Exception:return None
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
DAYS=PD+'/bonus-days-65.json'
for f in (DAYS,PD+'/bonus-day-65.json'):
    if os.path.exists(f):os.remove(f)

# owner: before any bonus the panel says so, and the pizzeria is «väljas» (switch OFF by default)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=aruanne&p=7')
check('Aruanne loads the Boonused css','assets/os-bonus-v19410.css?v=19.41.0' in html,'')
check('empty period: one line, no list',c==200 and 'id="boonused410"' in html and 'Selles perioodis boonuseid ei antud.' in html and 'bon410l' not in html,html[html.find('boonused410')-50:][:600])
check('switch off → «Boonused väljas»','Boonused väljas:' in html,'')
check('nothing stored yet → «Lugemine algab esimesest boonusest.»','Lugemine algab esimesest boonusest.' in html,'')

# kitchen: earn 10 slices + spend 2 pizzas through the mock site
k={};c,h,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'})
c,kh,_=req(k,'dashboard.php');T={'X-CSRF-Token':re.search(r'name="pp-wait-csrf" content="([^"]+)"',kh).group(1)}
req(k,'api/bonus-v1843.php',{'action':'login','password':'right-pass'},form=False,headers=T)
c,t,_=req(k,'api/bonus-v1843.php',{'action':'switch','on':True},form=False,headers=T);check('bonus switch on (test copy)',c==200,(c,t))
c,t,_=req(k,'api/bonus-v1843.php',{'action':'earn','id':'MOCKCUSTOMER1','invoice':'MOCK-CLOSED-1'},form=False,headers=T);check('earn ok',c==200,(c,t))
c,t,_=req(k,'api/bonus-v1843.php',{'action':'spend','id':'MOCKCUSTOMER1','invoice':'MOCK-OPEN-1','pizzas':2},form=False,headers=T);check('spend ok',c==200,(c,t))
today=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2))).date()  # Tallinn in winter
d=rj(DAYS) or {}
check('bonus-days file has today: 1 earn / 10 slices / 1 spend / 2 pizzas',list(d.values())[-1:]==[{'e':1,'sl':10,'s':1,'pz':2}] if d else False,d)
raw=open(DAYS).read() if os.path.exists(DAYS) else ''
check('bonus-days file: numbers only, no customer or receipt','MOCKCUSTOMER1' not in raw and 'MOCK-' not in raw and 'name' not in raw,raw[:200])
c,t,_=req(k,'api/bonus-v1843.php?a=today');j=json.loads(t)
check('kitchen «today» still works',j.get('earn')==1 and j.get('pizzas')==2,j)
req(k,'api/bonus-v1843.php',{'action':'switch','on':False},form=False,headers=T)

# an older day (40 days ago) is outside 7 / 30 days but inside «Kõik»
old=(today-datetime.timedelta(days=40)).isoformat()
d[old]={'e':3,'sl':30,'s':1,'pz':1};json.dump(dict(sorted(d.items())),open(DAYS,'w'))
c,html,_=req(o,'os/?v=aruanne&p=7')
sec=html[html.find('id="boonused410"'):];sec=sec[:sec.find('</section>')]
check('7 days: +10 lõiku, 2 tasuta pitsat','<b>+10</b> lõiku' in sec and '<b class="pz410">2</b> tasuta pitsat' in sec,sec[:700])
check('switch off now and numbers exist: no «väljas» line for a pizzeria with numbers','Boonused väljas' not in sec or 'Kose' not in sec.split('Boonused väljas')[1][:200],sec[-400:])
check('«Lugemine algas» shows the first stored day','Lugemine algas '+datetime.date.fromisoformat(old).strftime('%-d.%-m.%Y') in sec,sec[-300:])
c,html,_=req(o,'os/?v=aruanne&p=koik')
sec=html[html.find('id="boonused410"'):];sec=sec[:sec.find('</section>')]
check('Kõik: +40 lõiku, 3 tasuta pitsat','<b>+40</b> lõiku' in sec and '<b class="pz410">3</b> tasuta pitsat' in sec,sec[:700])
check('panel is not inside an HTML comment',html.rfind('-->',0,html.find('boonused410'))>=html.rfind('<!--',0,html.find('boonused410')),'')

# old per-day file only (bonuses given today before the update): the report still shows today
os.remove(DAYS)
json.dump({'date':today.isoformat(),'earn':2,'slices':20,'spend':0,'pizzas':0},open(PD+'/bonus-day-65.json','w'))
c,html,_=req(o,'os/?v=aruanne&p=7')
sec=html[html.find('id="boonused410"'):];sec=sec[:sec.find('</section>')]
check('today from the old per-day file: +20 lõiku','<b>+20</b> lõiku' in sec,sec[:500])
print('\n%d/%d passed'%(sum(res),len(res)))
raise SystemExit(0 if all(res) else 1)
