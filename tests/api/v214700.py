# 21.0.48: two people at once lose nothing, damaged owner's files are kept aside, a silent site is asked once in 45 s, release-check sees an unfinished merge.
# Run after tests/api/setup.sh.
import glob,hashlib,json,os,re,subprocess,sys,time,urllib.error,urllib.parse,urllib.request
BASE='http://127.0.0.1:8097/peetripizza/';A=os.path.dirname(os.path.abspath(__file__));W=A+'/web/d1/d2/peetripizza';PD=W+'/private_data';res=[]
def check(name,ok,info=''):res.append(bool(ok));print(('PASS ' if ok else 'FAIL ')+name+('' if ok else '  -> '+str(info)[:500]))
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
def req(jar,path,data=None,head=None,form=False):
    h=dict(head or {})
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:body=urllib.parse.urlencode(data).encode() if form else json.dumps(data).encode();h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    try:r=op.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status
    except urllib.error.HTTPError as e:r=e;code=e.code
    t=r.read().decode()
    for c in r.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',c)
        if m:jar['c']=m.group(1)
    try:return code,json.loads(t)
    except ValueError:return code,t
def php(code,*a):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";chdir($argv[1]);'+code,W,*a],capture_output=True,text=True);return p.stdout+p.stderr
open(A+'/mode.txt','w').write('ok');J={};csrf=re.search(r'name="csrf" value="([^"]+)"',req(J,'')[1]).group(1)
req(J,'',{'csrf':csrf,'pizzeria_id':'65','password':'right-pass'},form=True);CS={'X-CSRF-Token':re.search(r'name="pp-wait-csrf" content="([^"]+)"',req(J,'')[1]).group(1)}

R='require_once "auth/bootstrap.php";require_once "auth/owner-v1847.php";require_once "auth/owner-v1861.php";require_once "auth/owner-v1881.php";require_once "auth/owner-more-v1881.php";'
def many(code,n):
    P=[subprocess.Popen(['php','-r','$_SERVER["HTTP_HOST"]="x.test";chdir($argv[1]);$i=(int)$argv[2];'+code,W,str(i)],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,text=True) for i in range(1,n+1)];return [p.communicate()[0] for p in P]
def aside(n):return len(glob.glob(PD+'/'+n+'.vigane-*'))
# --- one after another
a=many(R+'require_once "auth/os-v1894.php";usleep(200000);echo pp1894_manager_add("Juhataja $i","parool-$i-pikk-küll",[$i]);',6)
ls=php(R+'require_once "auth/os-v1894.php";echo json_encode(pp1894_managers());');M=json.loads(ls);check('six new Juhatajad at once: all six stay',a==['mgr']*6 and len(M)==6,(a,len(M)))
k=list(M)[0];r=php(R+'require_once "auth/os-v1894.php";$l=pp1894_managers();pp1894_manager_del($argv[2]);pp214700_mgr_seen($argv[2]);echo count(pp1894_managers());',k);check('a deleted Juhataja does not come back with «seen now»',r=='5',r)
RC=open(W+'/omanik.php').read();inc=''.join('require_once "auth/%s";'%m for m in re.findall(r"auth/(os-[a-z0-9-]+\.php)",RC) if os.path.exists(W+'/auth/'+m))
a=many(R+inc+'usleep(200000);echo pp19251_add("Pitsa $i")!==""?"ok":"no";',6);j=json.load(open(PD+'/'+php(R+inc+'echo basename(pp19251_file());')));check('six new recipes at once: all six stay',a==['ok']*6 and len(j['list'])==6,(a,len(j['list'])))
S=R+'require_once "auth/security-v19710.php";require_once "auth/os-pass-v19750.php";'
a=many(S+'usleep(200000);echo pp19750_set($i,"salasona$i")?"ok":"no";',5);n=php(S+'echo count(pp19750_all());');check('five passwords at once: all five stay',a==['ok']*5 and n=='5',(a,n))
a=many(R+'usleep(200000);echo pp1881m_daynote_set("2026-12-0$i","Märge $i")?"ok":"no";',6);n=php(R+'echo count(pp1881m_daynotes());');check('six day notes at once: all six stay',a==['ok']*6 and n=='6',(a,n))
a=many(R+'require_once "auth/stop-v19320.php";usleep(200000);echo pp19320_save(100+$i,PP19320_CHOICES[1],PP19320_CHOICES[0])?"ok":"no";',5);n=php(R+'require_once "auth/stop-v19320.php";echo count(pp19320_all()["p"]);');check('«Lõpeta tellimine» of five pizzerias at once',a==['ok']*5 and n=='5',(a,n))
D=R+'require_once "auth/os-v1941.php";';a=many(D+'usleep(200000);pp1941_days_save(65,"2026-11-0$i",[["time"=>"10:00","items"=>[["product"=>"jahutatud","qty"=>$i]]]]);',6);j=json.load(open(PD+'/dough-site-days-65.json'));check('dough days written by the tablet and the OS at once',len(j)==6 and not ''.join(a),(a,j))
n=php(R+'echo pp214700_locked($argv[2],fn()=>pp214700_locked($argv[2],fn()=>"in"));',PD+'/x.json');check('a change inside a change does not wait for itself',n=='in',n)
# --- damaged files are kept aside, not lost
open(PD+'/dough-site-days-65.json','w').write('{"2026-11-01":{"i"');php(D+'pp1941_days_save(65,"2026-12-30",[["time"=>"10:00","items"=>[["product"=>"jahutatud","qty"=>2]]]]);');check('damaged dough days: kept aside, the new day is written',aside('dough-site-days-65.json')==1 and list(json.load(open(PD+'/dough-site-days-65.json')))==['2026-12-30'])
f=PD+'/os-pass-v19750.json';open(f,'w').write('{"1":{');n=php(S+'echo pp19750_set(65,"uus-parool")?"ok":"no";');check('damaged passwords: kept aside, a new one can be saved',n.startswith('ok') and aside('os-pass-v19750.json')==1,n)
f=PD+'/print-agents.json';open(f,'w').write('{"47":{"hash":');a=req(J,'api/print-agent-v1862.php',{'action':'status'},CS);n0=aside('print-agents.json');b=req(J,'api/print-agent-v1862.php',{'action':'create'},CS);check('damaged print computers: looking changes nothing, «Paigalda» keeps the old file aside',a[0]==200 and n0==0 and b[0]==200 and aside('print-agents.json')==1,(a,b[0],n0))
B=R+'require_once "auth/official-v1843.php";require_once "auth/os-bonus-v19410.php";';f=PD+'/bonus-days-65.json';open(f,'w').write('{"20');php(B+'pp19410_days_put(65,"2026-12-30",["earn"=>1,"slices"=>2]);');check('damaged bonus days: kept aside',aside('bonus-days-65.json')==1 and '2026-12-30' in json.load(open(f)))
# --- kitchen
new=[o for o in req(J,'api/live.php')[1]['orders'] if o['status']=='new'][0]['id'];req(J,'api/kitchen-status.php',{'id':new,'status':'active','official_status':'new','expected_revision':0},CS)
f=PD+'/internal-status-65.json';j=json.load(open(f));j['vana']='x'*1300000;json.dump(j,open(f,'w'));r=req(J,'api/kitchen-history.php');check('history of a busy kitchen (over 1.2 MB) opens',r[0]==200 and r[1]['events'][0]['order']==new,r[0]);del j['vana'];json.dump(j,open(f,'w'))
subprocess.run(['rm','-rf',PD+'/backups/65']);oid='a'*16;at=time.strftime('%Y-%m-%dT%H:%M:%S+00:00',time.gmtime(time.time()-60))
json.dump([{'id':oid,'created_at':at,'status':'Tellitud','revision':0,'items':[{'key':'frozen','packages':1}]}],open(PD+'/dough-65.json','w'));req(J,'api/backup.php');open(PD+'/dough-65.json','w').write('[{"id"')
php(R+'require_once "auth/official-v1843.php";pp1843_set_switch(65,"dough",true);');r=req(J,'api/dough-send-v1843.php',{'action':'send','id':oid},CS);check('sending the dough: a damaged file comes back from the copy, no «not found»',r[1].get('error')!='not_found' and json.load(open(PD+'/dough-65.json'))[0]['id']==oid,r)
php(R+'require_once "auth/official-v1843.php";pp1843_set_switch(65,"dough",false);')
b=[req(J,'api/bonus-v1843.php',{'action':'login','password':'right-pass'},CS)[0] for _ in range(8)];check('a right bonus password does not use up the tries',b==[200]*8,b)
# --- a silent site
for q in glob.glob(PD+'/site-status-65.json*')+glob.glob(PD+'/dough-site-65.json*'):os.remove(q)
open(A+'/mode.txt','w').write('down');a=req(J,'api/site-status.php')[1];b=req(J,'api/dough-site.php')[1];open(A+'/mode.txt','w').write('ok');a2=req(J,'api/site-status.php')[1];b2=req(J,'api/dough-site.php')[1]
check('silent site: the next request does not ask it again',not a['ok'] and not b['ok'] and not a2['ok'] and not b2['ok'],(a,b,a2,b2))
for q in glob.glob(PD+'/*.vaikus'):os.utime(q,(1,1))
open(A+'/pid.txt','w').write('65');a=req(J,'api/site-status.php')[1];b=req(J,'api/dough-site.php')[1];os.remove(A+'/pid.txt');check('45 seconds later it is asked again',a['ok'] and b.get('http')==404 and not glob.glob(PD+'/*65.json.vaikus'),(a,b))
# --- release
p=lambda:subprocess.run(['php',W+'/tools/release-check.php'],capture_output=True,text=True).stdout
f=W+'/assets/teade-v214000.js';s=open(f).read();mf=W+'/tools/release-manifest.php';m=open(mf).read();bad=s+'\n<<<<<<< HEAD\n';open(f,'w').write(bad)
open(mf,'w').write(m.replace(hashlib.sha256(s.encode()).hexdigest(),hashlib.sha256(bad.encode()).hexdigest()));o=p();check('release-check stops on an unfinished merge','Unfinished merge' in o and 'teade-v214000' in o,o[-400:]);open(f,'w').write(s);open(mf,'w').write(m)
for q in glob.glob(PD+'/*.vigane-*'):os.remove(q)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
