# 19.93: «OS saadab ise» never loses a command when the kept site login has expired (401): new login with the saved password and
# the command goes out; no password → it waits in the queue, ✗ is shown, and it goes out after a login. Also the deploy gate
# (.github/scripts/peetri-deploy-gate.sh): the automatic install waits for the release check. Mock upstream only. Run after setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
SITE=A+'/site-v19860.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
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
def mode(m):open(A+'/mode.txt','w').write(m)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
site=lambda:json.load(open(SITE))
def setsite(fn):
    s=site();fn(s);json.dump(s,open(SITE,'w'))
def remote(i):
    f=PD+'/os-remote-%d.json'%i
    return json.load(open(f)) if os.path.exists(f) else {}
def row(h,i):
    m=re.search(r'<details class="k93 k70 [^"]*" id="k%d".*?<section class="b70 (?:set70|os75)|<details class="k93 k70 [^"]*" id="k%d".*?</details>'%(i,i),h,re.S) # v20.96: the row of Pitseeriad
    return m.group(0) if m else ''
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
mode('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>61,'name'=>'Pappa Mustamäe']];")
pz=lambda:{'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[],'missingSimpleProductIds':[]}
json.dump({'pz':{'65':pz(),'47':pz(),'61':pz()},'puts':[]},open(SITE,'w'))
now=int(time.time())
os.makedirs(PD+'/os-feed',exist_ok=True)
for f in glob.glob(PD+'/heartbeat-*.json')+glob.glob(PD+'/os-feed/*.json')+glob.glob(PD+'/os-remote-*.json')+glob.glob(PD+'/official-switch-v1843-*')+glob.glob(PD+'/site-otsas-*')+[PD+'/os-pass-v19750.json',PD+'/owner-site-v1847.json',PD+'/os-site-v19860.json']:
    if os.path.exists(f):os.remove(f)
json.dump({'t':'tok-65-aaaaaaaa','saved':now},open(PD+'/os-feed/65.json','w')) # the login a tablet left (no tablet on now)
json.dump({'toppings':{'3':'Jalapeño'},'products':{'11':'Coca-Cola 0,5l','12':'Pepsi 0,5l'}},open(PD+'/site-catalog-v1842.json','w'))
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))


# --- deploy gate with a fake gh
G=A+'/../../.github/scripts/peetri-deploy-gate.sh'
C='a'*40;D='b'*40
def gate(run,cmp='ahead'):
    d=tempfile.mkdtemp();f=d+'/gh'
    open(f,'w').write('#!/bin/sh\ncase "$2" in */compare/*) echo "%s";; */actions/*) echo "%s";; *) echo %s;; esac\n'%(cmp,run,C));os.chmod(f,0o755)
    r=subprocess.run(['bash',G,'o/r',D],capture_output=True,text=True,env={**os.environ,'PATH':d+':'+os.environ['PATH']})
    return r.returncode,r.stdout.strip()
check('gate: tests passed → install',gate(C+' completed success')==(0,'go=1'),gate(C+' completed success'))
check('gate: tests still running → wait',gate(C+' in_progress none')==(0,'go=0'))
check('gate: no run at all → wait',gate('')==(0,'go=0'))
check('gate: newest green run is of an older version → wait',gate(D+' completed success','behind')==(0,'go=0'))
check('gate: green run of a later main with this code → install',gate(D+' completed success','ahead')==(0,'go=1'))
check('gate: tests failed / cancelled → error, nothing installed',gate(C+' completed failure')==(1,'') and gate(C+' completed cancelled')==(1,''))

o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=kohad');T=csrf(h)
for w in ('pause','wait','otsas','ossend'):req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':w,'on':'1','back':'kohad'})
PF=PD+'/os-pass-v19750.json'
def password(on):
    if on:req(o,'os/',{'csrf':T,'action':'r75','id':'65','password':'right-pass'})
    elif os.path.exists(PF):os.remove(PF)
def expire(): # the login the tablet left is dead on the site, we do not know it yet
    setsite(lambda s:s.update({'dead':['tok-65-aaaaaaaa'],'pz':{**s['pz'],'65':pz()}}))
    for f in glob.glob(PD+'/os-remote-65.json')+glob.glob(PD+'/wait-65.json')+glob.glob(PD+'/site-otsas-65.json')+glob.glob(PD+'/os-schedule-state-65.json'):os.remove(f)
    json.dump({'t':'tok-65-aaaaaaaa','saved':int(time.time())},open(PD+'/os-feed/65.json','w'))
def allow(): # 15 min between two logins and 1 min between two background runs have passed
    if os.path.exists(PF):
        p=json.load(open(PF));p['65'].pop('try',None);json.dump(p,open(PF,'w'))
    if os.path.exists(PD+'/os-site-v19860.json'):os.remove(PD+'/os-site-v19860.json')
def bg():allow();return req(o,'os/?v=punktid')
P=lambda:site()['pz']['65']
wait=lambda m:req(o,'os/',{'csrf':T,'action':'r70','id':'65','what':'wait','m':str(m),'back':'kohad'})
otsas=lambda it,w='otsas':req(o,'os/',{'csrf':T,'action':'r86','what':w,'item':it,'grp':'valitud','ids[]':['65']})
kinni=lambda:req(o,'os/',{'csrf':T,'action':'r70','id':'65','what':'close30','back':'kohad'})
page=lambda:row(req(o,'os/?v=koduleht')[1],65)

# --- expired login, password saved: everything goes out at once
password(True);allow();expire();wait(40)
check('Ooteaeg 40 goes out at once with a new login',P()['wait_time_minutes']==40 and remote(65).get('res',{}).get('wait')=='sent',remote(65))
allow();expire();otsas('t:3')
check('Otsas goes out at once with a new login',P()['missingToppingIds']==[3] and remote(65)['otsas_res']['topping:3']['r']=='sent',remote(65))
allow();expire();kinni()
check('KINNI goes out at once with a new login',P()['is_temporarily_closed'] is True,remote(65))

# --- expired login, no password: kept, shown, sent later
password(False);expire();wait(30);otsas('t:3');otsas('p:12')
r=remote(65)
check('no login: Ooteaeg and both Otsas stay in the queue',r.get('wait',{}).get('m')==30 and [x['p'] for x in r.get('otsas',[])]==[3,12] and P()==pz(),r)
h=page();check('… ✗ «Kodulehe sisselogimine puudub, proovin uuesti»','puudub, proovin uuesti' in h,h)
bg();check('… next run without a login: still in the queue',remote(65).get('wait') and len(remote(65)['otsas'])==2,remote(65))
otsas('t:3','tagasi')
r=remote(65)['otsas'];check('… a newer choice for the same item replaces the old one',len(r)==2 and [x['m'] for x in r if x['p']==3]==[False],r)
otsas('t:3')
password(True);bg()
check('… password typed: all of it is on the site',P()['wait_time_minutes']==30 and P()['missingToppingIds']==[3] and P()['missingSimpleProductIds']==[12],(P(),remote(65)))
check('… the queue is empty','wait' not in remote(65) and not remote(65).get('otsas'),remote(65))
n=len(site()['puts']);bg();check('… and nothing is sent twice',len(site()['puts'])==n)
h=page();check('… ✓ now','puudub' not in h and 'ok86' in h,h)

# --- login dies in the middle (between two Otsas) is the same path: the first refused item is kept, not dropped
password(False);expire();otsas('t:3');r=remote(65)
r['otsas'][0]['at']-=2000;r['otsas'].append({'t':'product','p':12,'m':True,'at':int(time.time())});json.dump(r,open(PD+'/os-remote-65.json','w'))
password(True);bg()
check('older than 30 min: not sent any more; the fresh one is',P()['missingToppingIds']==[] and P()['missingSimpleProductIds']==[12] and remote(65)['otsas_res']['topping:3']['r']=='expired',(P(),remote(65)))

# --- «Pitseeria kodulehel» off: the 401 comes from the Ooteaeg / Otsas request itself
req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':'pause','on':'0','back':'kohad'})
password(False);expire();wait(30);otsas('t:3');otsas('p:12')
check('pause off, no login: all three stay in the queue',remote(65).get('wait',{}).get('m')==30 and len(remote(65).get('otsas',[]))==2 and 'wait' not in remote(65).get('done',{}),remote(65))
password(True);bg()
check('pause off: sent after the login',P()['wait_time_minutes']==30 and P()['missingToppingIds']==[3] and P()['missingSimpleProductIds']==[12],(P(),remote(65)))
allow();expire();wait(40);allow();expire();otsas('t:3')
check('pause off, password saved: Otsas at once',P()['missingToppingIds']==[3],remote(65))
allow();expire();wait(40)
check('pause off, password saved: Ooteaeg at once',P()['wait_time_minutes']==40,remote(65))
expire();json.dump({'otsas':[{'t':'topping','p':3,'m':True,'at':int(time.time())},{'t':'product','p':12,'m':True,'at':int(time.time())}]},open(PD+'/os-remote-65.json','w'))
password(False);bg();r=remote(65).get('otsas',[])
check('refused in the middle: the refused item and the rest are kept, in order',[x['p'] for x in r]==[3,12],remote(65))

# --- the kitchen chose another Ooteaeg while ours was waiting
password(False);expire();wait(50)
check('no login: 50 waits, the site still has 20',remote(65).get('wait',{}).get('m')==50 and P()['wait_time_minutes']==20)
json.dump({'minutes':20,'updated_at':time.strftime('%Y-%m-%dT%H:%M:%S+00:00',time.gmtime(time.time()+2))},open(PD+'/wait-65.json','w'))
password(True);bg()
check('kitchen changed it meanwhile: our late 50 does not overwrite it',json.load(open(PD+'/wait-65.json'))['minutes']==20 and P()['wait_time_minutes']==20 and 'wait' not in remote(65),remote(65))
priv=''.join(open(f,errors='ignore').read() for f in glob.glob(PD+'/os-remote-*.json')+glob.glob(PD+'/official-dryrun-*.jsonl'))
check('no site login or password in our command / journal files','tok-' not in priv and 'right-pass' not in priv)
os.remove(SITE)
print('%d/%d passed'%(sum(res),len(res)))
sys.exit(0 if all(res) else 1)
