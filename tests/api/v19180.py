# 19.18: Robinsoni OS → Tainas. Dough in tubs («vanni», not «pakki»); «Viimased tellimused» shows what each pizzeria
# ordered on the last two order days (Peetri site + our own list); pizzerias we cannot see go to one line.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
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
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>50,'name'=>'Keila']];")
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
od=[];d=today
while len(od)<2:
    if d.isoweekday() in (1,3,5):od.append(d)
    d-=datetime.timedelta(days=1)
last,prev=od[0],od[1]
# Kose: ordered on the Peetri site on the last order day (6 tubs + 1 frozen box), nothing on the one before
json.dump({last.isoformat():{'i':{'jahutatud':6,'kulmutatud':1},'n':1,'t':'13:46'}},open(PD+'/dough-site-days-65.json','w'))
# Kolde: our own kitchen list, created on the previous order day, 3 tubs; nothing on the last one
json.dump([{'id':'a'*16,'created_at':prev.isoformat()+'T12:00:00+02:00','delivery_date':(prev+datetime.timedelta(days=1)).isoformat(),'status':'Tellitud','items':[{'key':'chilled','name':'Jahutatud pitsapall','packages':3,'units_per_pack':15}],'total_packages':3}],open(PD+'/dough-47.json','w'))
c,html=req(o,'os/?v=tainas')
check('Tainas opens',c==200 and 'Fatal' not in html and 'Warning' not in html and 'Notice' not in html,html[:400])
t=html.split('id="tainas81"')[1].split('</details>')[0] if 'id="tainas81"' in html else ''
check('block renamed «Viimased tellimused», no «Järgmised tarned»','Viimased tellimused' in t and 'Järgmised tarned' not in html,t[:300])
check('columns = last two order days',all(x.strftime('%-d.%-m') in t for x in od),t[:600])
rows={m.group(1):m.group(2) for m in re.finditer(r'>(Kose|Kolde Selver|Keila)</a></th>(.*?)</tr>',t,re.S)}
check('Kose: «6 vanni» + frozen on the last day','6 vanni' in rows.get('Kose','') and '1 külmutatud' in rows.get('Kose',''),rows)
check('Kolde: «3 vanni» from our own list','3 vanni' in rows.get('Kolde Selver',''),rows)
check('no «pakki» anywhere on Tainas','pakki' not in html and '/ pakk<' not in html,re.findall(r'.{60}pakk.{20}',html)[:3])
check('Keila (no data, no login) is not a row, one line instead','Keila' not in rows and '1 pitseeria: tellimusi ei näe' in t,t[-400:])
# v19.37: on an order day before 15:05 it is «Täna kuni 15:05 · tellinud 1/2» (grey), otherwise red «1 tellimata»
now=datetime.datetime.now(tz);early=last==today and now.strftime('%H:%M')<'15:05'
check('only visible pizzerias counted as tellimata (Kolde on the last day)',('tellinud 1/2' in t) if early else ('1 tellimata</b>' in t),t[:400])
k=html.split('id="kes60"')[1].split('</section>')[0] if 'id="kes60"' in html else ''
k=k.replace('\u00a0',' ') # v20.28: a part is not broken over two lines
check('Kes kui palju tellis: 6 vanni, 1 külmutatud beside (20.11)','<b class="q">6 vanni</b>' in k and '1 külmutatud' in k,k[:600])
for f in [PD+'/dough-site-days-65.json',PD+'/dough-47.json',LOC,OWNER]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
