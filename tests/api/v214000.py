# 21.0.40: fresh form token for a page older than its login, session cookie given again once a day, month of handed-over orders.
# Run after tests/api/setup.sh.
import glob,json,os,re,sys,tempfile,time,urllib.error,urllib.parse,urllib.request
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
    t=r.read().decode();jar['set']=[c for c in r.headers.get_all('Set-Cookie') or [] if c.startswith('PEETRI_STAFF=')]
    for c in jar['set']:jar['c']=c.split(';')[0]
    try:return code,json.loads(t)
    except ValueError:return code,t
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
c,j=req({},'api/csrf-v214000.php');check('without a login no token',c==401 and 'csrf' not in j,j)
J={};csrf=re.search(r'name="csrf" value="([^"]+)"',req(J,'')[1]).group(1)
check('login',req(J,'',{'csrf':csrf,'pizzeria_id':'65','password':'right-pass'},form=True)[0]==303)
page=req(J,'')[1];first=J['set'];tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',page).group(1)
check('the page knows its pizzeria for the token','fetch-limit-v213800.js?v=' in page and 'data-loc="65"' in page)
exp=[re.search(r'[Mm]ax-[Aa]ge=(\d+)',x) for x in first];check('a working kitchen gets its session cookie for 14 days again',first and all('HttpOnly' in x and 'SameSite=Strict' in x and 'secure' in x.lower() for x in first) and exp[-1] and int(exp[-1].group(1))>1209000,first)
req(J,'api/status.php');check('once a day, not with every answer',not J['set'],J['set'])
c,j=req(J,'api/csrf-v214000.php');check('the token of the page and of the endpoint are the same',c==200 and j=={'ok':True,'id':65,'csrf':tok},j)
check('POST and a foreign site are refused',req(J,'api/csrf-v214000.php',{})[0]==403 and req(J,'api/csrf-v214000.php',head={'Sec-Fetch-Site':'cross-site'})[0]==403)
CS={'X-CSRF-Token':tok};F=PD+'/handed-65.json'
os.path.exists(F) and os.remove(F)
iso=lambda d:time.strftime('%Y-%m-%dT10:00:00+00:00',time.gmtime(time.time()-d*86400))
one=lambda n,d,amount=10:req(J,'api/handed-v1868.php',{'key':'live:live-%024x'%n,'handed_at':iso(d),'order':{'number':str(n),'customerName':'Mari','items':[['Margherita',1]],'amount':amount}},CS)[1]
r=[one(1,2),one(2,2),one(1,2)];check('handed over: only a new order is new',[x.get('known') for x in r]==[False,False,True],r)
m=os.stat(F).st_mtime_ns;one(1,2);check('the same order again does not write the file',os.stat(F).st_mtime_ns==m)
one(1,2,12);check('a changed order is saved',json.load(open(F))['live:live-%024x'%1]['amount']==12)
open(F,'w').write('{"live:');r=one(3,1);bad=glob.glob(F+'.vigane-*')
check('a damaged file is put aside, not written over',r['ok'] and len(bad)==1 and open(bad[0]).read()=='{"live:' and list(json.load(open(F)))==['live:live-%024x'%3],(r,bad))
r=req(J,'api/handed-v1868.php',{'key':'live:live-%024x'%3,'remove':True},CS)[1];check('Üle antud taken back is removed',r['ok'] and json.load(open(F)) in({},[]),r)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
