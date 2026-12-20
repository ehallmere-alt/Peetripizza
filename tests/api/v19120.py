# 19.12: Robinsoni OS → Täna «Kuller ootab» (courier wait from Valmis to Üle antud). Local files only, mock site.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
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
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
def panel():
    c,html=req(o,'os/?v=aruanne') # v19.67: «Kuller ootab» moved from Täna to Aruanne → Veel aruandeid
    return c,(html.split('id="kuller"')[1].split('</details>')[0] if 'id="kuller"' in html else None),html
for f in glob.glob(PD+'/handed-*.json')+glob.glob(PD+'/pickup-*.json'):os.remove(f)
c,p,html=panel()
check('no courier data → no fold, page still fine',c==200 and p is None,c)
now=datetime.datetime.now(datetime.timezone.utc)
def rec(ready_min_ago,wait,serving='delivery'):
    r=now-datetime.timedelta(minutes=ready_min_ago);h=r+datetime.timedelta(minutes=wait)
    return {'number':'261216-1','name':'Test','items':[],'amount':10,'serving':serving,'payment':'card','created_at':None,'ready_at':r.isoformat(),'handed_at':h.isoformat(),'rating':None}
k=lambda i:'live:live-%024x'%i
h65={k(1):rec(200,4),k(2):rec(190,6),k(3):rec(180,20),          # counted: 4, 6, 20 → median 6, one over 15
     k(4):rec(170,30,'takeaway'),                                 # not courier
     k(5):rec(500,300),                                           # forgotten button (>120)
     k(6):rec(160,25),                                            # automatic handover, left out by actor
     'demo:demo-1':rec(150,50),                                   # demo, left out
     k(7):rec(60*24*9,40)}                                        # 9 days ago, outside 7 days
p65={k(6):{'revision':1,'handed_at':h65[k(6)]['handed_at'],'ready_at':None,'actor':'Automaatselt','changed_at':None}}
h47={k(11):rec(100,12),k(12):rec(90,14)}
open(PD+'/heartbeat-47.json','w').write('{}') # makes pizzeria 47 known to the OS
json.dump(h65,open(PD+'/handed-65.json','w'));json.dump(p65,open(PD+'/pickup-65.json','w'));json.dump(h47,open(PD+'/handed-47.json','w'))
c,p,html=panel()
check('fold is there, closed, in Aruanne',c==200 and p is not None and '<details class="panel wide cmpwrap69 daystable fold81" id="kuller">' in html,c)
rows=re.findall(r'<tr><th>.*?</th><td data-l="Kulleri tellimusi">(\d+)&nbsp;tell\.</td><td data-l="Tavaliselt ootab"( class="w69")?>(\d+)&nbsp;min</td><td data-l="Üle 15 min">(\d+)&nbsp;üle&nbsp;15&nbsp;min</td></tr>',p or '')
check('two pizzerias, both have rows',len(rows)==2,rows)
r65=[r for r in rows if r[0]=='3'];r47=[r for r in rows if r[0]=='2']
check('65: only 3 real courier handovers, median 6 min, one over 15',r65==[('3','','6','1')],rows)
check('47: median 13 min and red mark (longest wait)',r47==[('2',' class="w69"','13','0')],rows)
check('longest wait listed first',rows and rows[0][0]=='2',rows)
check('no customer data on the page',p and 'Test' not in p and '261216' not in p,'pii')
for f in glob.glob(PD+'/handed-*.json')+glob.glob(PD+'/pickup-*.json')+[PD+'/heartbeat-47.json']:os.remove(f)
print('ok' if all(res) else 'FAILED',sum(res),'/',len(res))
sys.exit(0 if all(res) else 1)
