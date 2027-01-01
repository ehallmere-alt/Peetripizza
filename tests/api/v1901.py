# 19.1: Robinsoni OS reads the orders from (mock) peetripizza.ee itself, without the kitchen tablet. Read-only.
# Run after tests/api/setup.sh (mock upstream only, never the real site).
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,stat,datetime
from zoneinfo import ZoneInfo
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';FD=PD+'/os-feed'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None,form=True,headers=None):
    h=dict(headers or {})
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:
        body=urllib.parse.urlencode(data).encode() if form else json.dumps(data).encode()
        h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def mode(m):open(A+'/mode.txt','w').write(m)
def feed():return subprocess.run(['php',WEB+'/tools/os-feed.php'],capture_output=True,text=True,timeout=60)
def days():
    # 19.65: the mock orders are 5 and 15 min old, so just after midnight (Tallinn) they fall on two days: add the days up
    j=json.load(open(PD+'/analytics-days-65.json'))['days']
    if not j:return {}
    o={'n':0,'m':0,'p':0,'z':{}}
    for d in j.values():
        for k in ('n','m','p'):o[k]+=d.get(k,0)
        for k,v in (d.get('z') or {}).items():o['z'][k]=o['z'].get(k,0)+v
    return o
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
mode('ok')
# 1. kitchen login + one LIVE read -> the login it uses is kept for Robinsoni OS
k={}
c,html=req(k,'');c,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,txt=req(k,'api/live.php')
check('kitchen LIVE still works',c==200 and json.loads(txt)['ok'],(c,txt[:200]))
f=FD+'/65.json'
# v19.71: kept encrypted with the vault key (outside the web folder); the app reads it back
def vopen(v):return subprocess.run(['php',os.path.dirname(os.path.abspath(__file__))+'/vault-worker.php',WEB+'/auth/bootstrap.php','open'],input=v,capture_output=True,text=True).stdout
kept=json.load(open(f)).get('t','') if os.path.isfile(f) else ''
check('LIVE keeps the site login for OS (encrypted on disk)',kept.startswith('pv1:') and 'upstream-token' not in kept and vopen(kept)=='upstream-token-123456789',kept[:40])
check('kept login file is 0600 and folder closed to the web',os.path.isfile(f) and stat.S_IMODE(os.stat(f).st_mode)==0o600 and os.path.isfile(FD+'/.htaccess'),'mode')
# 2. tablet closed: no analytics yet -> the server reads the site and writes the same numbers
for x in glob.glob(PD+'/analytics-65*')+glob.glob(PD+'/heartbeat-65.json'):os.remove(x)
r=feed()
check('server read without the tablet',r.returncode==0 and 'Loetud: 1' in r.stdout,(r.stdout,r.stderr))
d=days()
check('today: 2 orders (cancelled not counted), 37,90 €',d.get('n')==2 and d.get('m')==3790,d)
check('pizzas and products counted like the tablet',d.get('p')==1 and d.get('z',{}).get('Pepperoni')==1 and d.get('z',{}).get('Margherita')==2,d)
raw=open(PD+'/analytics-65.json').read()+json.dumps(json.load(open(f)))
check('no phone, address or e-mail on disk',not re.search(r'5555|Tamme|@example|5551111|Maasikas',raw),raw[:300])
r=feed()
check('at most once a minute',r.returncode==0 and 'Loetud: 0' in r.stdout,r.stdout)
# 3. the tablet opens again and sends the same orders -> nothing counted twice
c,txt=req(k,'api/live.php');orders=json.loads(txt)['orders']
c,html=req(k,'dashboard.php');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html).group(1)
sync=[{'id':o['id'],'number':o['number'].replace('.','')[:20],'created':o['created'],'deadline':o['deadline'],'m':round(o['amount']*100),'s':'k','p':0,'z':{}} for o in orders]
c,txt=req(k,'api/kitchen-analytics.php',{'action':'sync','orders':sync},form=False,headers={'X-CSRF-Token':tok})
check('tablet sync still accepted',c==200 and json.loads(txt)['ok'],(c,txt[:200]))
d=days()
check('same orders from tablet + server = counted once',d.get('n')==2 and d.get('m')==3790,d)
c,txt=req(k,'api/kitchen-analytics.php?period=today');j=json.loads(txt)
check('kitchen Statistika answer unchanged in shape',c==200 and j['ok'] and j['report']['orders']==json.load(open(PD+'/analytics-days-65.json'))['days'].get(datetime.datetime.now(ZoneInfo('Europe/Tallinn')).date().isoformat(),{}).get('n',0) and len(j['hours'])==24,txt[:200])
# 4. tablet LIVE fresh -> the server does not read in addition
now=int(time.time())
json.dump({'dev1':{'seen':now,'mode':'live','live_at':now,'version':'19.1.0'}},open(PD+'/heartbeat-65.json','w'))
j=json.load(open(f));j['try']=0;json.dump(j,open(f,'w'))
r=feed();check('tablet live -> no extra read',r.returncode==0 and 'Loetud: 0' in r.stdout,r.stdout)
# 5. site login expired -> marked, no retry, no password tried
json.dump({'dev1':{'seen':now-3600,'mode':'live','live_at':now-3600,'version':'19.1.0'}},open(PD+'/heartbeat-65.json','w'))
mode('expired');j=json.load(open(f));j['try']=0;json.dump(j,open(f,'w'))
r=feed();j=json.load(open(f))
check('expired site login -> marked, OS says so',j.get('dead') and 'aegunud' in r.stdout,(r.stdout,j))
j['try']=0;json.dump(j,open(f,'w'));r=feed()
check('expired login is not used again',('Loetud: 0' in r.stdout),r.stdout)
mode('ok');c,txt=req(k,'api/live.php')
check('next tablet LIVE brings the login back',c==200 and not json.load(open(f)).get('dead'),json.load(open(f)))
# 6. Robinsoni OS page: reads by itself, card says the numbers come from the site
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html=req(o,'os/');c,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
j=json.load(open(f));j['try']=0;j.pop('ok',None);json.dump(j,open(f,'w'))
c,html=req(o,'os/?v=punktid')
check('OS opens and reads the site itself',c==200 and 'Fatal' not in html and 'Warning' not in html and json.load(open(f)).get('ok'),(c,html[:200]))
check('card: tablet closed, numbers from the site → row is ok, the line under the name says open or not (20.29)',c==200 and 'class="point r02 ok' in html and 'class="op29 o29-' in html,re.findall(r'class="point r02[^"]*',html)[:3])
check('OS page has no customer data',not re.search(r'Maasikas|5555|Tamme|@example',re.sub(r'(name="csrf" value=")[0-9a-f]{64}"',r'\1"',html)),'leak')
# 7. hidden pizzeria -> login deleted
ov=PD+'/owner-locations-v1847.json';old=open(ov).read() if os.path.exists(ov) else None
json.dump({'hidden':[65]},open(ov,'w'));j=json.load(open(f));j['try']=0;json.dump(j,open(f,'w'))
feed()
check('hidden pizzeria -> its site login is deleted',not os.path.exists(f),'still there')
if old is None:os.remove(ov)
else:open(ov,'w').write(old)
if os.path.exists(OWNER):os.remove(OWNER)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
