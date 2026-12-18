# 19.47: kitchen Statistika shows how long the pizzeria was KINNI on the site (journal of closings, read only).
# Mock site only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,tempfile,json,time,datetime
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:
        body=urllib.parse.urlencode(data).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
CL=PD+'/closures-v19240-65.json'
if os.path.exists(CL):os.remove(CL)
k={};c,html=req(k,'');c,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
def stats(p):
    c,t=req(k,'api/kitchen-analytics.php?period='+p);j=json.loads(t);return c,j
# (1) no journal yet: seen false, nothing invented
c,j=stats('today');cl=j['report'].get('closed')
check('no journal: closed.seen false, 0 times',c==200 and cl and cl['seen'] is False and cl['n']==0 and cl['min']==0,j['report'].get('closed'))
# (2) journal: today two closed spans (who: ise, omanik), one still open now; yesterday one
now=int(time.time()*1000);tz=datetime.timezone(datetime.timedelta(hours=2))
mid=int(datetime.datetime.now(tz).replace(hour=0,minute=0,second=0,microsecond=0).timestamp()*1000)

a1=mid+60000;b1=a1+30*60000;a2=b1+5*60000;b2=a2+15*60000
y1=mid-5*3600000;yb=y1+45*60000
spans=[[y1,yb,'ajakava'],[a1,b1,'ise'],[a2,b2,'omanik']]
spans=[s for s in spans if s[1]<now]
json.dump({'open':{'a':now-10*60000,'by':'ise','last':now,'own':0} if now-10*60000>mid else None,'list':spans,'at':now},open(CL,'w'))
c,j=stats('today');cl=j['report']['closed']
exp=sum((min(b,now)-max(a,mid))//60000 for a,b,w in spans if b>mid)+(10 if now-10*60000>mid else 0)
check('today: total minutes and times',cl['seen'] and abs(cl['min']-exp)<=1 and cl['n']==sum(1 for s in spans if s[1]>mid)+(1 if now-10*60000>mid else 0),(cl,exp))
check('today: list with who, the open one marked now',all(x['by'] in ('ise','omanik','ajakava') for x in cl['list']) and (cl['list'] and cl['list'][-1]['now'] is True or now-10*60000<=mid),cl['list'])
check('today: by minutes add up',abs(sum(cl['by'].values())-cl['min'])<=2,cl)
c,j=stats('yesterday');cl=j['report']['closed']
check('yesterday: 45 min by Lahtiolekuaeg, not now',cl['n']==1 and cl['min']==45 and cl['by']['ajakava']==45 and cl['list'][0]['now'] is False,cl)
c,j=stats('month');cl=j['report']['closed']
check('month: totals, no per-closing list',cl['list']==[] and cl['n']>=1,cl)
raw=json.dumps(j)
check('no customer data in the answer',not re.search(r'customerPhone|customerAddress|@',raw),'')
# (3) broken journal does not break the report
open(CL,'w').write('{bad')
c,j=stats('today')
check('broken journal: report still ok',c==200 and j['ok'] and j['report']['closed']['seen'] is False,j)
os.remove(CL)
c,html=req(k,'dashboard.php')
check('kitchen loads the new Statistika script','assets/statistics-pro-v1800.js?v=19.47.0' in html and 'assets/stats-v1950.css?v=19.47.0' in html,'')
print(f'\n{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
