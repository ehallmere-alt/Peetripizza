# 20.16.0: after «Tagasi» our record is «new»; when the site keeps the order accepted, Valmis must be saved (was 422 for good).
import urllib.request,urllib.parse,urllib.error,json,re,os,datetime,sys
from zoneinfo import ZoneInfo
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));PD=A+'/web/d1/d2/peetripizza/private_data'
cookie='';bad=0
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k): return None
opener=urllib.request.build_opener(NoRedirect)
def req(path,data=None,form=False,headers=None):
    global cookie
    h=dict(headers or {})
    if cookie:h['Cookie']=cookie
    body=None
    if data is not None:
        body=(urllib.parse.urlencode(data) if form else json.dumps(data)).encode();h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    try:r=opener.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status
    except urllib.error.HTTPError as e:r=e;code=e.code
    txt=r.read().decode()
    for v in r.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',v)
        if m:cookie=m.group(1)
    return code,txt
def check(name,ok,detail=''):
    global bad
    print(('PASS ' if ok else 'FAIL ')+name+('' if ok else ' -> '+str(detail)[:400]))
    if not ok:bad+=1
code,html=req('');csrf=re.search(r'name="csrf" value="([^"]+)"',html).group(1)
code,_=req('',{'csrf':csrf,'pizzeria_id':'65','password':'right-pass'},form=True);check('login',code==303,code)
H={'X-CSRF-Token':(re.search(r'name="pp-wait-csrf" content="([^"]+)"',req('')[1]) or re.search(r'name="pp-wait-csrf" content="([^"]+)"',req('dashboard.php')[1])).group(1)}
ID='live-'+'a'*24;ID2='live-'+'b'*24
def st(i,s,off,rev):
    c,t=req('api/kitchen-status.php',{'id':i,'status':s,'official_status':off,'expected_revision':rev},headers=H);j=json.loads(t);return c,(j.get('records') or {}).get(i,{}),j
c,r,j=st(ID,'active','new',0);check('accept',c==200 and r.get('revision')==1,j)
c,r,j=st(ID,'new','new',1);check('undo',c==200 and r.get('status')=='new',j)
c,r,j=st(ID,'done','new',2);check('new -> done is still refused',c==422,(c,j))
c,r,j=st(ID,'done','active',2);check('site accepted, Valmis is saved',c==200 and r.get('status')=='done' and r.get('revision')==3,(c,j))
c,r,j=st(ID,'active','active',3);check('undo of Valmis still works',c==200 and r.get('status')=='active',(c,j))
c,r,j=st(ID,'done','new',4);check('our accept counts when the site lags',c==200 and r.get('status')=='done',(c,j))
c,r,j=st(ID,'active','new',1);check('old revision is still 409',c==409,(c,j))
c,r,j=st(ID2,'done','new',0);check('never accepted -> done refused',c==422,(c,j))
print('v201600:',bad,'failed');sys.exit(1 if bad else 0)
