import urllib.request,urllib.parse,urllib.error,json,re,os,datetime,subprocess,hashlib,tempfile
from concurrent.futures import ThreadPoolExecutor
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza'
PD=WEB+'/private_data'
# The preceding legacy battery intentionally exercises failed logins; reset only its local test throttle before multi-session tests.
login_guard=os.path.join(tempfile.gettempdir(),'pp-login-'+hashlib.sha256(b'peetri-login:127.0.0.1').hexdigest()+'.json')
for throttle in __import__('glob').glob(os.path.join(tempfile.gettempdir(),'pp-login-*.json')):
    try:os.unlink(throttle)
    except FileNotFoundError:pass
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None
opener=urllib.request.build_opener(NoRedirect)
results=[]
cookie1={'v':''};cookie2={'v':''}
def req(path,method='GET',data=None,headers=None,ctype=None,raw=False,jar=None):
    jar=jar if jar is not None else cookie1
    h=dict(headers or {})
    if jar['v']:h['Cookie']=jar['v']
    body=None
    if data is not None:
        if isinstance(data,bytes):body=data
        else:body=urllib.parse.urlencode(data).encode() if ctype=='form' else json.dumps(data).encode()
        h['Content-Type']=ctype or ('application/x-www-form-urlencoded' if ctype=='form' else 'application/json')
    request=urllib.request.Request(BASE+path,data=body,method=method,headers=h)
    try:
        response=opener.open(request);code=response.status;txt=response.read().decode();headers_out=response.headers
    except urllib.error.HTTPError as error:
        code=error.code;txt=error.read().decode();headers_out=error.headers
    for value in headers_out.get_all('Set-Cookie') or []:
        match=re.match(r'(PEETRI_STAFF=[^;]*)',value)
        if match:jar['v']=match.group(1)
    try:payload=json.loads(txt)
    except Exception:payload=None
    return code,txt if raw else payload
def check(name,condition,detail=''):
    results.append((name,bool(condition)))
    print(('PASS ' if condition else 'FAIL ')+name+('' if condition else ' -> '+str(detail)[:240]))
def login(jar):
    code,html=req('',raw=True,jar=jar)
    m=re.search(r'name="csrf" value="([^"]+)"',html or '')
    if not m:raise SystemExit('FAIL login CSRF missing')
    code,_=req('','POST',{'csrf':m.group(1),'pizzeria_id':'65','password':'right-pass'},ctype='form',raw=True,jar=jar)
    if code!=303:raise SystemExit('FAIL pizzeria login '+str(code)+' '+re.sub(r'<[^>]+>',' ',str(html))[:500])
    code,html=req('',raw=True,jar=jar)
    m=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html or '')
    if not m:raise SystemExit('FAIL dashboard CSRF missing')
    return {'X-CSRF-Token':m.group(1)}
def mode(value):
    with open(A+'/mode.txt','w') as stream:stream.write(value)
CS1=login(cookie1);CS2=login(cookie2)

bonus_js=open(WEB+'/assets/boonused-v1843.js',encoding='utf-8').read()
dashboard=open(WEB+'/dashboard.php',encoding='utf-8').read()
tech_js=open(WEB+'/assets/tech-operations-v1845.js',encoding='utf-8').read()
check('18.45 QR manual/keyboard fallback is present','pp1843b-manual' in bonus_js and 'käsiskanner' in bonus_js.lower(),bonus_js[:200])
check('18.45 operations panel is loaded from dashboard','tech-operations-v1845.js' in dashboard and 'pp1845-operations' in tech_js)

code,diag=req('api/tech-operations-v1845.php',jar=cookie1)
diag_text=json.dumps(diag,ensure_ascii=False)
check('18.45 operations endpoint is read-only and authenticated',code==200 and diag.get('ok') is True and diag.get('policy',{}).get('automatic_retry') is False,(code,diag))
check('18.45 pending/unknown dough and bonus operations are visible',(diag.get('dough',{}).get('unknown',0)>=1 and diag.get('bonus',{}).get('unknown',0)>=1),diag)
check('18.45 operations endpoint exposes no customer or raw invoice data',not any(x in diag_text for x in ['MOCKCUSTOMER1','MOCK-CLOSED-1','MOCK-CLOSED-AMBIG']),diag_text[:300])
code,_=req('api/tech-operations-v1845.php','POST',{},jar=cookie1)
check('18.45 operations endpoint refuses writes',code==405,code)

code,_=req('api/bonus-v1843.php','POST',{'action':'customer','id':'MOCKCUSTOMER1'},jar=cookie1)
check('18.45 bonus writes require CSRF',code==403,code)
code,_=req('api/bonus-v1843.php','POST',b'{"action":"state"}',headers={'X-CSRF-Token':CS1['X-CSRF-Token']},ctype='text/plain',jar=cookie1)
check('18.45 bonus API rejects non-JSON content type',code==415,code)
code,_=req('api/bonus-v1843.php','POST',b' '*8193,headers={'X-CSRF-Token':CS1['X-CSRF-Token']},ctype='application/json',jar=cookie1)
check('18.45 bonus API rejects oversized body',code==413,code)
code,payload=req('api/bonus-v1843.php?a=customer&id=MOCKCUSTOMER1',jar=cookie1)
check('18.45 customer QR ID is never accepted in a GET URL',code==405,(code,payload))

date=(datetime.date.today()+datetime.timedelta(days=2)).isoformat()
code,payload=req('api/dough.php','POST',{'action':'create','items':{'frozen':1},'delivery_date':date},headers=CS1,jar=cookie1)
oid=payload['order']['id'] if code==201 else ''
def edit_with(jar,csrf,qty):
    return req('api/dough.php','POST',{'action':'edit','id':oid,'expected_revision':0,'items':{'frozen':qty},'delivery_date':date},headers=csrf,jar=jar)
with ThreadPoolExecutor(max_workers=2) as pool:
    futures=[pool.submit(edit_with,cookie1,CS1,2),pool.submit(edit_with,cookie2,CS2,3)]
    edits=[f.result() for f in futures]
edit_codes=sorted(x[0] for x in edits)
check('18.45 concurrent tablet edits produce one save and one revision conflict',bool(oid) and edit_codes==[200,409],[(x[0],x[1]) for x in edits])

req('api/dough-send-v1843.php','POST',{'action':'switch','on':True},headers=CS1,jar=cookie1)
code,payload=req('api/dough.php','POST',{'action':'create','items':{'frozen':1},'delivery_date':date},headers=CS1,jar=cookie1)
send_id=payload['order']['id'] if code==201 else ''
before=len(json.load(open(A+'/internal-orders.json')))
def send_with(jar,csrf):
    return req('api/dough-send-v1843.php','POST',{'action':'send','id':send_id},headers=csrf,jar=jar)
with ThreadPoolExecutor(max_workers=2) as pool:
    futures=[pool.submit(send_with,cookie1,CS1),pool.submit(send_with,cookie2,CS2)]
    sends=[f.result() for f in futures]
send_codes=sorted(x[0] for x in sends)
after=len(json.load(open(A+'/internal-orders.json')))
check('18.45 simultaneous supplier sends allow only one upstream POST',bool(send_id) and send_codes==[200,409] and after==before+1,[(x[0],x[1]) for x in sends]+[before,after])
req('api/dough-send-v1843.php','POST',{'action':'switch','on':False},headers=CS1,jar=cookie1)

for jar,csrf in [(cookie1,CS1),(cookie2,CS2)]:
    req('api/bonus-v1843.php','POST',{'action':'login','password':'right-pass'},headers=csrf,jar=jar)
req('api/bonus-v1843.php','POST',{'action':'switch','on':True},headers=CS1,jar=cookie1)
before_bonus=len(json.load(open(A+'/bonus-ops.json')))
def spend_with(jar,csrf):
    return req('api/bonus-v1843.php','POST',{'action':'spend','id':'MOCKCUSTOMER1','invoice':'MOCK-OPEN-2','pizzas':1},headers=csrf,jar=jar)
with ThreadPoolExecutor(max_workers=2) as pool:
    futures=[pool.submit(spend_with,cookie1,CS1),pool.submit(spend_with,cookie2,CS2)]
    spends=[f.result() for f in futures]
spend_codes=sorted(x[0] for x in spends)
after_bonus=len(json.load(open(A+'/bonus-ops.json')))
check('18.45 simultaneous bonus spends allow only one official POST',spend_codes==[200,409] and after_bonus==before_bonus+1,[(x[0],x[1]) for x in spends]+[before_bonus,after_bonus])
req('api/bonus-v1843.php','POST',{'action':'switch','on':False},headers=CS1,jar=cookie1)

switch_file=PD+'/official-switch-v1843-65.json'
for kind in ['dough','bonus']:
    subprocess.run(['php',A+'/switch-worker.php',WEB+'/auth/official-v1843.php',kind,'0'],check=True)
p1=subprocess.Popen(['php',A+'/switch-worker.php',WEB+'/auth/official-v1843.php','dough','1'])
p2=subprocess.Popen(['php',A+'/switch-worker.php',WEB+'/auth/official-v1843.php','bonus','1'])
check('18.45 parallel switch worker 1 exits successfully',p1.wait()==0)
check('18.45 parallel switch worker 2 exits successfully',p2.wait()==0)
switches=json.load(open(switch_file))
check('18.45 concurrent switch updates preserve both settings',switches.get('dough') is True and switches.get('bonus') is True,switches)
for kind in ['dough','bonus']:
    subprocess.run(['php',A+'/switch-worker.php',WEB+'/auth/official-v1843.php',kind,'0'],check=True)
switches=json.load(open(switch_file))
check('18.45 test cleanup leaves official writes OFF',switches.get('dough') is False and switches.get('bonus') is False,switches)
mode('ok')
print('%d/%d passed'%(sum(1 for _,ok in results if ok),len(results)))
if not all(ok for _,ok in results):sys.exit(1)
