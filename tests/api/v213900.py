# 21.0.39: print queue (one press = one ticket, tickets nobody printed are known), the customer's page for a cancelled order, login limit.
# Run after tests/api/setup.sh.
import glob,hashlib,json,os,re,sys,tempfile,time,urllib.error,urllib.parse,urllib.request
BASE='http://127.0.0.1:8097/peetripizza/';A=os.path.dirname(os.path.abspath(__file__));PD=A+'/web/d1/d2/peetripizza/private_data';res=[]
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
def login(pw='right-pass'):
    j={};csrf=re.search(r'name="csrf" value="([^"]+)"',req(j,'')[1]).group(1)
    return j,*req(j,'',{'csrf':csrf,'pizzeria_id':'65','password':pw},form=True)
clear=lambda:[os.remove(f) for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')]
open(A+'/mode.txt','w').write('ok');clear()
codes=[login()[1] for _ in range(10)];check('ten tablets of one pizzeria log in one after another',codes==[303]*10,codes)
codes=[login('wrong')[1] for _ in range(9)];check('wrong passwords are still stopped after 8',codes[8]==429 and 429 not in codes[:8],codes)
clear();J,c,_=login();CS={'X-CSRF-Token':re.search(r'name="pp-wait-csrf" content="([^"]+)"',req(J,'')[1]).group(1)}
Q=PD+'/print-queue-65.json';os.path.exists(Q) and os.remove(Q)
q=lambda **b:req(J,'api/print-queue-v1822.php',b,CS)
get=lambda:req(J,'api/print-queue-v1822.php')[1]
O=lambda n:'live-%024x'%n
D=lambda n:{'id':O(n),'number':'261230-%d'%n,'items':[['Margherita',1]],'customerName':'Mari','customerPhone':'5551234'}
K='0123456789abcdef';H='<!doctype html><html><head></head><body>x</body></html>'
a=q(action='enqueue',kind='manual',details=D(1),key=K,html=H)[1];b=q(action='enqueue',kind='manual',details=D(1),key=K,html=H)[1]
check('the same key = the same ticket',a['ok'] and b['job']==a['job'] and b.get('again') is True and get()['waiting']==1,(a,b))
S=json.load(open(Q));S['jobs'][0]['at']-=6;json.dump(S,open(Q,'w'))
b=q(action='enqueue',kind='manual',details=D(1),key=K,html=H)[1];check('also 6 seconds later (the answer was lost for that long)',b['job']==a['job'] and get()['waiting']==1,b)
b=q(action='enqueue',kind='copy',details=D(1),key='fedcba9876543210',html=H)[1];check('a new press with a new key is a new ticket',b['job']!=a['job'] and get()['waiting']==2,b)
check('a key of another order does not hide a ticket',q(action='enqueue',kind='manual',details=D(2),key=K)[1]['job']!=a['job'])
check('no Windows agent: the tablet is told so',a['agent'] is False,a)
S=json.load(open(Q));S['agent']={'seen':int(time.time()),'printer':'POS-58','ver':'x','error':''};json.dump(S,open(Q,'w'))
r=[q(action='enqueue',kind='manual',details=D(3),key='%016x'%3,html=H)[1]['agent'],q(action='enqueue',kind='manual',details=D(4),key='%016x'%4)[1]['agent']]
check('the agent answers: only a ticket with a picture is its own',r==[True,False],r)
now=int(time.time());job=lambda n,kind,age,state:{'id':'%016x'%(100+len(jobs)+n*10),'order':O(n),'number':str(n),'kind':kind,'at':now-age,'state':state,'tries':0,'details':D(n)}
jobs=[]
for x in [(1,'auto',1900,'queued'),(2,'auto',1900,'sent'),(3,'auto',1900,'queued'),(3,'manual',60,'printed'),(4,'auto',9000,'queued'),(5,'manual',11000,'queued'),(6,'auto',2000,'printed'),(6,'copy',1900,'queued'),(7,'manual',100,'failed'),(8,'auto',1900,'queued'),(8,'manual',5,'queued')]:jobs.append(job(*x))
json.dump({'jobs':jobs,'station':None,'agent':None},open(Q,'w'));g=get()
check('tickets nobody printed are listed; printed, waiting, a second copy and older than 3 h are not',sorted(x['number'] for x in g['lost'])==['1','2','4','7'],g)
check('a ticket that can no longer be printed is not counted as waiting',g['waiting']==1,g)
check('only order and number go to the card',all(set(x)=={'order','number'} for x in g['lost']),g['lost'])
q(action='next',station='PC');raw=open(Q).read();check('customer data of an old ticket is gone from the disk',raw.count('Mari')==1 and raw.count('5551234')==1,raw[:600])
# the customer's page
L=req(J,'api/live.php')[1];check('the kitchen still does not get a cancelled order',not any(o['number']=='A103' for o in L['orders']),L)
I=json.load(open(PD+'/live-index-65.json'))['orders'];X=[k for k,v in I.items() if v['status']=='cancelled'];check('the cancelled order is known to the customer page',len(X)==1,I)
TOK='65.ABCDEFGHJKLM';TOK2='65.ABCDEFGHJKLN';h=lambda t:hashlib.sha256(t.encode()).hexdigest();rec=lambda o:{'sms':1,'order_id':o,'n':'A1','created':now,'expires':now+9000,'at':now+600}
other=[k for k in I if k not in X][0]
json.dump({'links':{h(TOK):rec(X[0]),h(TOK2):rec(other)}},open(PD+'/tracking-links-65.json','w'))
r=req({},'api/track-status.php?t='+TOK)[1];check('t.php: a cancelled order says cancelled',r['ok'] and r['status']=='cancelled',r)
r=req({},'api/track-status.php?t='+TOK2)[1];check('t.php: another order as before',r['status'] in('new','active','done'),r)
json.dump({'live:'+X[0]:{'handed_at':now}},open(PD+'/pickup-65.json','w'));r=req({},'api/track-status.php?t='+TOK)[1];check('handed over stays handed over',r['status']=='handed',r)
r=req(J,'api/customer-links.php',{'order_id':X[0]},CS);check('no share link for a cancelled order',r[0]==409,r)
clear();print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
