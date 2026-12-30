# 21.0.51: Otsas and Ooteaeg on the website when an answer is lost, two tablets at once, damaged lists, dough with an old login.
# Run after tests/api/setup.sh.
import glob,json,os,re,subprocess,sys,threading,time,urllib.error,urllib.parse,urllib.request
BASE='http://127.0.0.1:8097/peetripizza/';A=os.path.dirname(os.path.abspath(__file__));W=A+'/web/d1/d2/peetripizza';PD=W+'/private_data';M=A+'/pizzeria-v1970.json';res=[]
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
def mode(m):open(A+'/mode.txt','w').write(m)
def rd(f):
    try:return json.load(open(f))
    except Exception:return {}
def sw(k,on):php('require_once "auth/bootstrap.php";require_once "auth/official-v1843.php";pp1843_set_switch(65,$argv[2],$argv[3]==="1");',k,'1' if on else '0')
def site(**k):json.dump({'id':65,'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[],'missingSimpleProductIds':[9],'puts':[],**k},open(M,'w'))
mode('ok');J={};csrf=re.search(r'name="csrf" value="([^"]+)"',req(J,'')[1]).group(1)
req(J,'',{'csrf':csrf,'pizzeria_id':'65','password':'right-pass'},form=True);H={'X-CSRF-Token':re.search(r'name="pp-wait-csrf" content="([^"]+)"',req(J,'')[1]).group(1)}
ot=lambda i,m,t='topping':req(J,'api/site-control-v1884.php',{'action':'otsas','type':t,'id':i,'missing':m},H)
try:
    site();sw('otsas',True);sw('wait',True)
    # --- Otsas
    mode('answer-lost');r=ot(3,True);check('answer lost, but the site took it: said so after reading the site',r[0]==200 and r[1]['missing'] is True and rd(M)['missingToppingIds']==[3],r)
    mode('ok');r=ot(3,False);check('… and it can be put back on the site',r[0]==200 and rd(M)['missingToppingIds']==[],r)
    mode('missing-ignored');r=ot(4,True);check('site did not keep it: an error, and it is not counted as ours',r[0]==502 and r[1]['error']=='site_not_applied' and 4 not in rd(PD+'/site-otsas-65.json').get('toppings',[]),(r,rd(PD+'/site-otsas-65.json')))
    mode('ok');site(missingToppingIds=[]);out=[]
    T=[threading.Thread(target=lambda i=i:out.append(ot(i,True)[0])) for i in (21,22,23,24)];[t.start() for t in T];[t.join() for t in T]
    check('four toppings at once: all four are off on the site',out==[200]*4 and sorted(rd(M)['missingToppingIds'])==[21,22,23,24],(out,rd(M)))
    r=ot(9,False,'product');check('what the pizzeria itself switched off stays off',r[0]==409 and r[1]['error']=='not_ours',r)
    php('require_once "auth/bootstrap.php";require_once "auth/sell-v19360.php";pp19360_set(65,[31],[]);');mode('site-503');r=req(J,'api/site-control-v1884.php',{'action':'notsold'},H);mode('ok');check('«Ei müü» with a silent site: an error',r[0]==502,r)
    mode('answer-lost');r=req(J,'api/site-control-v1884.php',{'action':'notsold'},H);mode('ok');check('«Ei müü» with a lost answer is written down as ours',rd(PD+'/sell-pushed-v19360-65.json').get('toppings')==[31] and 31 in rd(M)['missingToppingIds'],(r,rd(PD+'/sell-pushed-v19360-65.json')))
    php('require_once "auth/bootstrap.php";require_once "auth/sell-v19360.php";pp19360_set(65,[],[]);');r=req(J,'api/site-control-v1884.php',{'action':'notsold'},H);check('… so «Müüme» brings it back',r[0]==200 and 31 not in rd(M)['missingToppingIds'],(r,rd(M)))
    # --- shared marks
    f=PD+'/otsas-v19360-65.json';open(f,'w').write('{"marks":{"Joo');r=req(J,'api/otsas-v19360.php',{'changes':[{'k':'Joogid|Pepsi','a':False}]},H)
    check('damaged list of marks: kept aside, the tablet is asked for all its marks',r[1]['ok'] and r[1]['known'] is False and r[1]['marks']==['Joogid|Pepsi'] and glob.glob(f+'.vigane-*'),r)
    r=req(J,'api/otsas-v19360.php');check('… and after that the list is known again',r[1]['known'] is True,r)
    # --- Ooteaeg
    S=PD+'/wait-site-65.json';W1=lambda m:req(J,'api/wait-time.php',{'minutes':m},H)[1]
    check('Ooteaeg goes to the site',W1(30)['site']=='sent' and rd(M)['wait_time_minutes']==30,rd(S))
    mode('site-503');r=W1(40);g=req(J,'api/wait-time.php')[1];check('site silent: saved here, the kitchen sees that the site has the old one',r['ok'] and r['minutes']==40 and g['minutes']==40 and g.get('site_late') is True and rd(M)['wait_time_minutes']==30,(r,g))
    mode('ok');req(J,'api/wait-time.php');check('not asked again within 40 s',rd(M)['wait_time_minutes']==30,rd(M))
    j=rd(S);j['at']-=60;json.dump(j,open(S,'w'));req(J,'api/wait-time.php');time.sleep(.3);g=req(J,'api/wait-time.php')[1];check('sent again by itself',rd(M)['wait_time_minutes']==40 and 'site_late' not in g and rd(S)['n']==2,(rd(M),g,rd(S)))
    r=php('require_once "auth/bootstrap.php";require_once "api/official-wait-v1852.php";echo pp1852_push_wait(65,50,"token-1234567890");');check('an older choice is not sent after a newer one',r=='replaced' and rd(M)['wait_time_minutes']==40,r)
    j=rd(S);j.update(r='unknown',at=0,first=int(time.time())-1000);json.dump(j,open(S,'w'));check('after 15 minutes it stops trying','site_late' not in req(J,'api/wait-time.php')[1])
    j.update(first=int(time.time()));json.dump(j,open(S,'w'));sw('wait',False);n=len(rd(M)['puts']);g=req(J,'api/wait-time.php')[1];check('switch off: nothing goes out','site_late' not in g and len(rd(M)['puts'])==n,g)
    # --- dough
    sw('dough',True);oid='b'*16;at=time.strftime('%Y-%m-%dT%H:%M:%S+00:00',time.gmtime(time.time()-60))
    json.dump([{'id':oid,'created_at':at,'status':'Tellitud','revision':0,'items':[{'key':'frozen','packages':1}]}],open(PD+'/dough-65.json','w'))
    mode('orders-401');r=req(J,'api/dough-send-v1843.php',{'action':'send','id':oid},H)
    if r[1].get('error')=='not_order_day':print('SKIP dough: not an order day')
    else:
        d=rd(PD+'/dough-65.json')[0];check('dough refused at the login: not «unknown», it may be sent again',r[0]==409 and r[1]['error']=='site_login_needed' and 'site_status' not in d,(r,d))
        mode('ok');r=req(J,'api/dough-send-v1843.php',{'action':'send','id':oid},H);check('… and it goes',r[0]==200,r)
    # --- bonus, products, printing
    php('require_once "auth/bootstrap.php";require_once "auth/official-v1843.php";pp1843_set_switch(65,"bonus",true);');req(J,'api/bonus-v1843.php',{'action':'login','password':'right-pass'},H)
    f=PD+'/bonus-operations-65.json';open(f,'w').write('{"operations":{"a');iv=req(J,'api/bonus-v1843.php?a=invoices')[1];ok=[x for x in iv.get('closed',[]) if not x['earned']]
    r=req(J,'api/bonus-v1843.php',{'action':'earn','id':'test-customer','invoice':ok[0]['number']},H) if ok else (0,iv);check('damaged bonus ledger does not stop bonuses for good',r[0]!=503 and glob.glob(f+'.vigane-*'),r)
    p=req(J,'api/products-v1839.php')[1];check('product list says whether the site told what is off',p.get('known') is True,str(p)[:200])
    t=req(J,'api/print-agent-v1862.php',{'action':'create'},H)[1]['token'];AG=lambda:req({},'api/print-agent-v1862.php',{'action':'next','printer':'POS-58','ver':'1'},{'X-Peetri-Agent':t});AG();q=PD+'/print-queue-65.json';m=os.stat(q).st_ino;AG();a=os.stat(q).st_ino;j=rd(q);j['agent']['seen']-=10;json.dump(j,open(q,'w'));AG()
    check('nothing to print: the queue is not written every 2 s, but the PC stays seen',a==m and time.time()-rd(q)['agent']['seen']<5,(a,m))
finally:
    mode('ok')
    for k in ('otsas','wait','dough','bonus'):sw(k,False)
    if os.path.exists(M):os.remove(M)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
