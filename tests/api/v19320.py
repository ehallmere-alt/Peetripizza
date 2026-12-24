# 19.32: «Lõpeta tellimine N min enne sulgemist» — the schedule closes the pizzeria on the site N min before closing (mock site only).
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,datetime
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
def php(code):
    p=subprocess.run(['php','-r','require $argv[1];'+code,WEB+'/auth/schedule-v1898.php'],capture_output=True,text=True)
    return (p.stdout+p.stderr).strip()
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
STOP=PD+'/os-stop-v19320.json';HRS=PD+'/site-hours-v19320-65.json';SCH=PD+'/os-schedule-v1898.json'
for f in [STOP,HRS,SCH]:
    if os.path.exists(f):os.remove(f)

# rules (Mon=1 … 2026-12-14 is a Monday)
H=[{'days':[1,2,3,4,5],'mode':'range','fromHour':10,'toHour':22},{'days':[6],'mode':'range','fromHour':11,'toHour':2},{'days':[7],'mode':'closed'}]
json.dump({'hours':H,'at':int(time.time())},open(HRS,'w'))
t=lambda s:f"new DateTimeImmutable('{s}',new DateTimeZone('Europe/Tallinn'))"
out=php('echo json_encode(['+','.join(f"pp19320_want(65,{t(s)})" for s in ['2026-12-14 21:29','2026-12-14 21:30','2026-12-14 21:59','2026-12-14 22:00','2026-12-20 01:30','2026-12-20 02:00','2026-12-19 21:40'])+']);')
check('default 30 min: Mon 21:30–22:00 closed, Sat→Sun 01:30 (late close 02:00) closed, else as site',out=='[null,"closed","closed",null,"closed",null,null]',out)
json.dump({'65':{'1':{'f':'11:00','t':'21:00'}}},open(SCH,'w'))
out=php(f"echo json_encode([pp19320_want(65,{t('2026-12-14 20:29')}),pp19320_want(65,{t('2026-12-14 20:30')}),pp19320_want(65,{t('2026-12-14 21:00')})]);")
check('own Lahtiolekuaeg earlier than the site: 30 min before 21:00',out=='["open","closed","closed"]',out)
os.remove(SCH)
json.dump({'all':30,'p':{'65':0}},open(STOP,'w'))
out=php(f"echo json_encode(pp19320_want(65,{t('2026-12-14 21:45')}));")
check('a pizzeria set to 0: never early',out=='null',out)
json.dump({'all':15,'p':{}},open(STOP,'w'))
out=php(f"echo json_encode([pp19320_want(65,{t('2026-12-14 21:40')}),pp19320_want(65,{t('2026-12-14 21:45')})]);")
check('everyone 15 min',out=='[null,"closed"]',out)
os.remove(STOP);os.remove(HRS)
out=php(f"echo json_encode(pp19320_want(65,{t('2026-12-14 21:45')}));")
check('site hours not known yet: nothing happens',out=='null',out)

# tablet tick closes now (site hours end in 20 min), only with the «pause» switch
MOCK=A+'/pizzeria-v1970.json';SW=PD+'/official-switch-v1843-65.json';ST=PD+'/os-schedule-state-65.json'
for f in [SW,ST]:
    if os.path.exists(f):os.remove(f)
now=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2)))
close=(now+datetime.timedelta(minutes=20));ch=close.hour+(1 if close.minute>0 else 0)
# make «close» a whole hour 10–40 min ahead
endH=(now+datetime.timedelta(minutes=40)).hour if (now+datetime.timedelta(minutes=40)).minute<30 else (now+datetime.timedelta(minutes=40)).hour
k={};c,html,_=req(k,'');req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,html,_=req(k,'dashboard.php');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html).group(1)
check('kitchen release marker present (19.32+)',re.search(r'name="peetri-release" content="(19\.(3[2-9]|[4-9]\d)|[2-9]\d\.\d+)\.\d+"',html),'') # 19.34: not pinned
nxt=(now.replace(minute=0,second=0,microsecond=0)+datetime.timedelta(hours=1))
mins=(nxt-now).total_seconds()/60
if 1<mins<29:
    dow=nxt.isoweekday() if nxt.hour>0 else now.isoweekday()
    toH=nxt.hour if nxt.hour>0 else 24
    json.dump({'hours':[{'days':[now.isoweekday()],'mode':'range','fromHour':0,'toHour':toH}],'at':int(time.time())},open(HRS,'w'))
    json.dump({'id':65,'is_temporarily_closed':False,'wait_time_minutes':20,'puts':[]},open(MOCK,'w'))
    tick=lambda:json.loads(req(k,'api/schedule-v1898.php',{},form=False,headers={'X-CSRF-Token':tok})[1])
    r=tick();check('switch off: nothing sent',json.load(open(MOCK))['puts']==[],(r,json.load(open(MOCK))))
    json.dump({'pause':True},open(SW,'w'))
    r=tick();m=json.load(open(MOCK))
    check('switch on, %d min before closing: tablet puts KINNI'%int(mins),r.get('action')=='close' and m['puts']==[{'is_temporarily_closed':True}],(r,m))
    r=tick();check('next tick: nothing more',r.get('action') is None and len(json.load(open(MOCK))['puts'])==1,r)
    for f in [MOCK,SW,ST,HRS]:
        if os.path.exists(f):os.remove(f)
else:
    print('SKIP tick test: next full hour is %.0f min away (needs 1–29)'%mins)

# OS form: everyone 30 by default, own value per pizzeria
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=kohad&open=65');tk=csrf(html)
check('Pitseeriad: row «Lõpeta tellimine», «Nagu kõigil (30 min)» selected, css linked',c==200 and 'Fatal' not in html and 'class="r98 stop32"' in html and '<option value="" selected>Nagu kõigil (30 min)</option>' in html and 'os-stop-v19320.css' in html,html[:300])
req(o,'os/',{'csrf':tk,'action':'sched-save','id':'65','back':'kohad','stop':'15','stopall':'45'})
j=json.load(open(STOP)) if os.path.exists(STOP) else {}
check('saved: everyone 45, this pizzeria 15',j.get('all')==45 and j.get('p',{}).get('65')==15,j)
req(o,'os/',{'csrf':tk,'action':'sched-save','id':'65','back':'kohad','stop':'','stopall':'30'})
j=json.load(open(STOP))
check('«Nagu kõigil» removes the own value',j.get('all')==30 and '65' not in (j.get('p') or {}),j)
req(o,'os/',{'csrf':tk,'action':'sched-save','id':'65','back':'kohad','stop':'20','stopall':'30'})
check('a value not in the list is refused',json.load(open(STOP)).get('p') in ({},[]),json.load(open(STOP)))
lg=json.load(open(PD+'/os-log-v19100.json')).get('rows',[]) if os.path.exists(PD+'/os-log-v19100.json') else []
check('Muudatused has the change',any(r['w']=='stop' for r in lg),lg[-3:])
for f in [STOP,OWNER]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
