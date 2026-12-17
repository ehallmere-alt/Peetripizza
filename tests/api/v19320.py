# 19.32: a topping switched off on the site whose name is not in the catalog cache yet is not hidden for an hour:
# api/site-status.php reads the catalog again at once (max once per 5 min, a failed try counts too).
# Local files only, mock site. Run after tests/api/setup.sh.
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
open(A+'/mode.txt','w').write('ok')
json.dump({'id':65,'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[3],'missingSimpleProductIds':[],'puts':[]},open(MOCK,'w'))
CAT=PD+'/site-catalog-v1842.json';TRY=CAT+'.try'
def cat(age):
    json.dump({'toppings':{'1':'Edam'},'products':{},'_at':int(time.time())-age},open(CAT,'w'))
    for f in set(glob.glob(PD+'/site-status*')):os.remove(f)
k={}
c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
def names():
    c,txt,_=req(k,'api/site-status.php')
    try:j=json.loads(txt)
    except Exception:return c,None
    return c,[x['name'] for x in j.get('missing_toppings',[])]
# 1) catalog 10 min old, the missing id 3 has no name → read again at once → «Jalapeño» shown
if os.path.exists(TRY):os.remove(TRY)
cat(600);c,n=names()
check('old catalog without the name: read again, name shown',c==200 and n and n[0].startswith('Jalape'),(c,n))
check('catalog file renewed',rj(CAT).get('_at',0)>=int(time.time())-5 and '3' in rj(CAT).get('toppings',{}),rj(CAT))
check('try mark written',os.path.exists(TRY),'')
# 2) catalog only 1 min old → not read again (at most once per 5 min), item without a name still hidden
os.remove(TRY);cat(60);c,n=names()
check('fresh catalog: not read again, nameless item hidden',c==200 and n==[] and '3' not in rj(CAT).get('toppings',{}),(c,n,rj(CAT)))
# 3) catalog old but a try was made 1 min ago → not read again
cat(600);open(TRY,'w').close();os.utime(TRY,(time.time()-60,time.time()-60));c,n=names()
check('recent try: not read again',c==200 and n==[] and '3' not in rj(CAT).get('toppings',{}),(c,n))
# 4) the view never breaks and keeps no customer data
c,txt,_=req(k,'api/site-status.php');check('answer is plain JSON, no phone/address fields',c==200 and 'customerPhone' not in txt and 'customerAddress' not in txt,txt[:200])
os.remove(MOCK)
print(f"\n{sum(res)}/{len(res)} passed");sys.exit(0 if all(res) else 1)
