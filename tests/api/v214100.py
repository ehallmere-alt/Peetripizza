# 21.0.41: a damaged file gets its copy back, busy days are accepted, two marks in one second, the customer's page in three languages.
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
now=int(time.time());ms=now*1000;OF=PD+'/analytics-65.json';DF=PD+'/analytics-days-65.json'
for f in glob.glob(PD+'/*.vigane-*')+[OF,DF]:os.path.exists(f) and os.remove(f)
for d in glob.glob(PD+'/backups/65/*'):subprocess.run(['rm','-rf',d])
O=lambda i,big=0:{'id':'live-%024x'%i,'number':'A%d'%i,'created':ms-1000*i,'m':1500,'s':'k','p':1,'z':{('Pitsa väga pika nimega number %d %d'%(i,n))[:60]:1 for n in range(big or 1)}}
s=lambda o:req(J,'api/kitchen-analytics.php',{'action':'sync','orders':o},CS)
big=[O(i,8) for i in range(1,101)];n=len(json.dumps(big));r=s(big);check('100 orders of a busy day are accepted (%d KB)'%(n//1024),n>24576 and r[0]==200 and r[1]['stored']==100,r)
j=json.load(open(DF));old={'2025-0%d-10'%m:{'n':m,'m':1000*m} for m in range(1,10)};j['days'].update(old);json.dump(j,open(DF,'w'))
r=req(J,'api/backup.php');check('the daily copy is made',r[1]['made'],r);BK=glob.glob(PD+'/backups/65/20*')[0]
open(DF,'w').write('{"days":{"2025-01-10":{"n":');s([O(200)]);j=json.load(open(DF))['days']
check('damaged days: the old months are back from the copy',all(d in j for d in old),list(j)[:12]);check('the damaged file is kept aside',len(glob.glob(DF+'.vigane-*'))==1)
open(OF,'w').write('');r=s([O(201)]);check('damaged orders: the list is back from the copy',r[1]['stored']==101,r)
os.rename(BK,PD+'/bk-away');open(DF,'w').write('x');r=s([O(202)]);check('no copy: works on, starts anew',r[0]==200 and json.load(open(DF))['days'],r);os.rename(PD+'/bk-away',BK)
j=json.load(open(OF));j['pad']='x'*3200000;json.dump(j,open(OF,'w'));n0=len(j['orders']);r=s([O(203)]);check('over 3 MB is not read as empty',r[1]['stored']==n0+1,(n0,r))
# backup
json.dump({'x':1},open(PD+'/handed-65.json','w'));json.dump({'minutes':20},open(PD+'/wait-65.json','w'));subprocess.run(['rm','-rf',BK]);req(J,'api/backup.php');D=os.path.basename(BK)
check('the handed list is copied too',os.path.exists(BK+'/handed.json'),os.listdir(BK))
json.dump({'x':2},open(PD+'/handed-65.json','w'));json.dump({'minutes':50},open(PD+'/wait-65.json','w'));r=req(J,'api/backup.php',{'action':'restore','date':D},CS)
check('restore: handed is back, Ooteaeg stays as it is now',r[0]==200 and json.load(open(PD+'/handed-65.json'))=={'x':1} and json.load(open(PD+'/wait-65.json'))=={'minutes':50},r)
os.remove(PD+'/handed-65.json');os.remove(PD+'/wait-65.json')
# two kitchens in one second
R='require_once "auth/bootstrap.php";require_once "auth/owner-v1847.php";require_once "auth/owner-more-v1881.php";'
os.path.exists(PD+'/owner-tasks-v1881.json') and os.remove(PD+'/owner-tasks-v1881.json')
print(php(R+'pp1881m_task_add("Puhasta ahi","",range(1,13));'),end='');T=json.load(open(PD+'/owner-tasks-v1881.json'))['t'];tid=list(T)[0]
P=[subprocess.Popen(['php','-r','chdir($argv[1]);'+R+'usleep(200000);pp1881m_task_done((int)$argv[2],$argv[3],"");',W,str(i),tid]) for i in range(1,13)];[p.wait() for p in P]
d=json.load(open(PD+'/owner-tasks-v1881.json'))['t'][tid]['done'];check('12 kitchens press «Tehtud» at once: 12 marks',len(d)==12,d);os.remove(PD+'/owner-tasks-v1881.json')
# SMS and the link
N=R+'require_once "auth/notify-v1875.php";'
t=php(N+'$n=strtotime("2026-12-30 12:00 Europe/Tallinn");foreach(["2026-12-30T18:30:00+02:00","2027-01-02T13:00:00+02:00"] as $d)echo pp1875_text("Peetri Pizza","confirm",["order_number"=>"260-1","serving"=>"takeaway","timing"=>"preorder","time_expected"=>$d],20,$n),"\\n";').split('\n')
check('SMS: today = the hour, another day = the hour and the day','kell 18:30. ' in t[0] and 'kell 13:00 (2.01). ' in t[1],t)
lid='live-'+'a'*24;at=now+5*86400;os.path.exists(PD+'/tracking-links-65.json') and os.remove(PD+'/tracking-links-65.json')
php(N+'echo pp1929_make_link(65,$argv[2],"260-1",(int)$argv[3],"");',lid,str(at));L=list(json.load(open(PD+'/tracking-links-65.json'))['links'].values())[0]
check('the link of a pre-order lives until after the food is ready',L['expires']>at+3600 and L['expires']<=now+14*86400,L)
# the phone of the kitchen
H='require_once "auth/hoia-v214100.php";'
a=php(R+H+'echo pp214100_phone(65,"5551234");');b=php(R+H+'require_once "auth/os-remote-v1970.php";pp1970_phone_save(65,"5559876");echo pp214100_phone(65,"5551234");pp1970_phone_save(65,"");')
check('phone: the one set for the kitchen comes first, else the known one',(a,b)==('555 1234','555 9876'),(a,b))
# t.php
TOK='65.ABCDEFGHJKLM';u='t.php?t='+TOK
g=lambda q='',al='':req({},u+q,head={'Accept-Language':al} if al else {})[1]
a=g();check('t.php: Estonian by itself',"<html lang=\"et\">" in a and 'Kinnitatud' in a and 'l=ru' in a,a[:300])
a=g('','ru-RU,ru;q=0.9,en;q=0.8');check('t.php: Russian phone',"<html lang=\"ru\">" in a and 'Готовится' in a and 'Kuidas' not in a,a[:300])
a=g('&l=en','ru');check('t.php: the choice is stronger than the phone',"<html lang=\"en\">" in a and 'In the kitchen' in a and 'l=en" aria-current' in a,a[:300])
a=g('&l=%22%3E%3Cscript%3E');check('t.php: a strange language is ignored',"<html lang=\"et\">" in a and '"><script>' not in a,a[:200])
a=g('','de-DE');check('t.php: another language of the phone = Estonian','<html lang="et">' in a)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
