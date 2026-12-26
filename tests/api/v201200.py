# 20.14.0: the dough page history = real Peetri Pizza orders per day; the sending switch is only in Robinsoni OS.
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
now=datetime.datetime.now(ZoneInfo('Europe/Tallinn'));D=lambda n:(now-datetime.timedelta(days=n)).date().isoformat()
json.dump({D(200):{'i':{'jahutatud':9},'n':1,'t':'10:00'},D(9):{'i':{'jahutatud':12,'kylmutatud':1,'uus_asi':2},'n':2,'t':'14:39'},D(4):{'i':{},'n':0,'t':''},D(2):{'i':{'jahutatud_tainas':10,'gluteenivaba30':1},'n':1,'t':'13:46'}},open(PD+'/dough-site-days-65.json','w'))
json.dump({D(1):{'i':{'jahutatud':555},'n':1,'t':'09:00'}},open(PD+'/dough-site-days-47.json','w'))
own=lambda i,n,q,**x:{'id':i*16,'created_at':(now-datetime.timedelta(days=n)).isoformat(),'delivery_date':D(n-1),'status':'Kinnitatud','revision':1,'items':[{'key':'chilled','name':'Jahutatud pitsapall','packages':q,'units_per_pack':15}],'history':[],**x}
sent=lambda n:{'site_status':'sent','site_sent_at':(now-datetime.timedelta(days=n)).isoformat()}
json.dump([own('a',36,5),own('b',6,7,**sent(6)),own('c',6,3,**sent(6)),own('d',2,10,**sent(2))],open(PD+'/dough-65.json','w'))
code,t=req('api/dough.php');j=json.loads(t);r=j['real']
check('newest first, empty and older than 120 days left out',[x['day'] for x in r]==[D(2),D(6),D(9)],r)
q={x['day']:{i['name']:i['packages'] for i in x['items']} for x in r}
check('site names as in our catalog',q[D(2)]=={'Jahutatud pitsapall':10,'Gluteenivabast jahust põhi':1},q)
check('unknown product keeps its site name',q[D(9)]=={'Jahutatud pitsapall':12,'Külmutatud pitsapall':1,'Uus asi':2},q)
check('a day missing from the site data is filled from accepted sends',q[D(6)]=={'Jahutatud pitsapall':10} and r[1]['orders']==2,r[1])
check('day the site knows is not counted twice',r[0]['orders']==1 and r[0]['time']=='13:46',r[0])
check('another pizzeria is not mixed in',D(1) not in [x['day'] for x in r] and 555 not in [i['packages'] for x in r+j['orders'] for i in x['items']],r) # not a text search: microseconds can hold 555 too
check('own rows are still there for editing',len(j['orders'])==4,len(j['orders']))
code,html=req('dough.php');check('no sending switch on the page','pp1843-send-btn' not in html+open(A+'/web/d1/d2/peetripizza/assets/dough-send-v1843.js').read())
cs=re.search(r'PP_DOUGH_CSRF="([^"]+)"',html).group(1)
code,t=req('api/dough-send-v1843.php',{'action':'switch','on':True},headers={'X-CSRF-Token':cs});check('switch refused from the kitchen',code==403 and 'only_in_os' in t,(code,t))
os.remove(PD+'/dough-site-days-65.json');os.remove(PD+'/dough-65.json')
code,t=req('api/dough.php');check('nothing yet = empty list',json.loads(t)['real']==[],t[:200])
for f in ('dough-site-days-47.json',):os.remove(PD+'/'+f)
print('v201200:',bad,'failed');sys.exit(1 if bad else 0)
