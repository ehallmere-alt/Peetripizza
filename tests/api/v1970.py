# 19.7: Robinsoni OS → Pitseeriad acts on one pizzeria through its kitchen tablet (mock peetripizza.ee only).
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';MOCK=A+'/pizzeria-v1970.json'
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
    except Exception:return {}
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
for f in glob.glob(PD+'/os-remote-65.json')+glob.glob(PD+'/os-schedule-state-65.json'):
    os.remove(f)
json.dump({'id':65,'is_temporarily_closed':False,'wait_time_minutes':20,'puts':[]},open(MOCK,'w')) # turns the mock /api/pizzeria on
open(A+'/mode.txt','w').write('ok')
# kitchen tablet of pizzeria 65
k={}
c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,html,_=req(k,'dashboard.php');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html).group(1)
check('kitchen page loads the OS remote + schedule ticks (not inside a comment)',re.search(r'-->\s*(<!--[^>]*-->)?<script src="assets/live-push-v1894\.js[^>]*></script><script src="assets/schedule-v1898\.js[^>]*></script><script src="assets/os-remote-v1970\.js',html),'tags')
tick=lambda:json.loads(req(k,'api/schedule-v1898.php',{},form=False,headers={'X-CSRF-Token':tok})[1])
remote=lambda:json.loads(req(k,'api/os-remote-v1970.php',{},form=False,headers={'X-CSRF-Token':tok})[1])
# owner
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=kohad&open=65')
check('Pitseeriad shows the pizzeria with its actions and settings',c==200 and 'id="k65"' in html and 'Ooteaeg' in html and 'id="s7065"' in html,c)
check('Seaded no longer repeats each pizzeria',' id="p65"' not in req(o,'os/?v=pitseeriad')[1],'p65')
t=csrf(html)
def act(what,**kw):
    d={'csrf':t,'action':'r70','id':'65','what':what};d.update(kw);c,_,hd=req(o,'os/',d);return c,hd.get('Location','')
# switch from Pitseeriad comes back to Pitseeriad
c,_,hd=req(o,'os/',{'csrf':t,'action':'switch','id':'65','what':'pause','on':'1','back':'kohad'})
check('a settings switch pressed in Pitseeriad returns there',c==303 and hd.get('Location','').startswith('./?v=kohad&open=65') and hd.get('Location','').endswith('#k65'),hd.get('Location'))
# KINNI 30 min
c,loc=act('close30')
check('KINNI 30 min saved',c==303 and 'ok=r70close' in loc and rj(PD+'/os-remote-65.json').get('close',{}).get('until',0)>time.time()+1700,loc)
r=tick()
pz=rj(MOCK)
check('tablet tick closes the pizzeria on the site',r.get('action')=='close' and pz.get('is_temporarily_closed') is True,(r,pz))
check('OS sees it done',rj(PD+'/os-remote-65.json').get('done',{}).get('close',0)>0,rj(PD+'/os-remote-65.json'))
r=tick();check('next tick does nothing more',r.get('action') is None and len(rj(MOCK).get('puts',[]))==1,(r,rj(MOCK)))
# KINNI ends by itself: the tablet reopens what OS closed
j=rj(PD+'/os-remote-65.json');j['close']['until']=int(time.time())-5;json.dump(j,open(PD+'/os-remote-65.json','w'))
r=tick();check('after the time ends the tablet opens it again',r.get('action')=='open' and rj(MOCK).get('is_temporarily_closed') is False,(r,rj(MOCK)))
c,loc=act('closeday');r=tick();check('KINNI täna closes',r.get('action')=='close' and rj(MOCK).get('is_temporarily_closed') is True,(r,rj(MOCK)))
# Ava
c,loc=act('open');r=tick();pz=rj(MOCK)
check('Ava opens the site and is one-shot',r.get('action')=='open' and pz.get('is_temporarily_closed') is False and 'open' not in rj(PD+'/os-remote-65.json'),(r,pz))
# Ava also opens a KINNI made by somebody else
pz['is_temporarily_closed']=True;json.dump(pz,open(MOCK,'w'))
c,loc=act('open');r=tick()
check('Ava opens a KINNI the kitchen made',r.get('action')=='open' and rj(MOCK).get('is_temporarily_closed') is False,(r,rj(MOCK)))
# Ooteaeg
c,loc=act('wait',m='40')
check('Ooteaeg 40 saved',c==303 and rj(PD+'/os-remote-65.json').get('wait',{}).get('m')==40,loc)
r=remote();w=rj(PD+'/wait-65.json')
check('tablet applies Ooteaeg locally, AUTO off',r.get('wait')==40 and w.get('minutes')==40 and w.get('auto') is False,(r,w))
check('Ooteaeg is one-shot',remote().get('wait') is None,'again')
c,loc=act('wait',m='25');check('only allowed Ooteaeg values',c==303 and 'ok=' not in loc,loc)
# Proovitšekk to one tablet, Värskenda to all
act('test');a=remote();b=remote()
check('Proovitšekk goes to one tablet only',a.get('test') is True and b.get('test') is False,(a,b))
act('reload');a=remote();b=remote()
check('Värskenda: every tablet gets the same code',a.get('reload') and a.get('reload')==b.get('reload'),(a,b))
# phone + message
act('phone',phone='+372 5555 1234')
c,html,_=req(o,'os/?v=kohad&open=65')
check('kitchen phone shown as a call button',c==200 and 'href="tel:+37255551234"' in html,'tel')
c,loc=act('task',text='Helista mulle')
check('a line to this kitchen becomes its task',c==303 and 'ok=r70task' in loc and any(x.get('to')==[65] and x.get('t')=='Helista mulle' for x in rj(PD+'/owner-tasks-v1881.json').get('t',{}).values()),loc)
os.remove(MOCK)
print('ok' if all(res) else 'FAILED',sum(res),'/',len(res))
sys.exit(0 if all(res) else 1)
