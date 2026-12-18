# 19.41: Robinsoni OS statistics (owner 18.12 «Го все», item 5): «See nädal ja eelmine» (calendar week vs last week up to
# the same weekday and hour), E–P bars, one line per pizzeria, «Pitsad pitseeriate kaupa», ▲▼ next to pizzas, the same
# on the pizzeria page. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,sys
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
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

# --- pure function: fair week (no server) ---
php=r'''
require $argv[1].'/auth/owner-v1861.php';require $argv[1].'/auth/owner-v1869.php';require $argv[1].'/auth/owner-v1881.php';require $argv[1].'/auth/os-week-v19410.php';
$tz=new DateTimeZone('Europe/Tallinn');$now=new DateTimeImmutable('2026-12-16 12:30',$tz); // Wednesday 12:30
$d=static fn($n,$m,$h)=>['n'=>$n,'m'=>$m,'mn'=>$n,'p'=>$n,'h'=>$h,'z'=>[]];
$days=['2026-12-07'=>$d(10,10000,['12'=>10]),'2026-12-08'=>$d(10,10000,['12'=>10]),
 '2026-12-09'=>$d(10,10000,['11'=>5,'19'=>5]), // last Wednesday: only the 5 orders before 13:00 count
 '2026-12-10'=>$d(99,99000,['12'=>99]),        // last Thursday: not yet
 '2026-12-14'=>$d(12,12000,['12'=>12]),'2026-12-16'=>$d(3,3000,['11'=>3])];
echo json_encode(pp19410_week($days,$now));
'''
w=json.loads(subprocess.run(['php','-r',php,os.path.join(A,'..','..','app','peetripizza')],capture_output=True,text=True,check=True).stdout)
check('(1) this week = Monday … today',w['cur']['n']==15 and w['cur']['m']==15000 and w['wd']==3,w)
check('(1) last week only up to the same weekday and hour (Mon+Tue full, Wed 5 of 10, Thu not)',round(w['prev']['n'])==25 and round(w['prev']['m'])==25000,w['prev'])
check('(2) bars: days to come have no green bar, last week has all 7',w['bars']['4']['c'] is None and w['bars']['4']['p']==99000 and w['bars']['3']['c']==3000 and w['bars']['2']['c']==0,w['bars'])

# --- pages ---
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>50,'name'=>'Keila']];")
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
def seed(pid,base,zcur,zprev):
    days={}
    for i in range(0,21):
        dd=today-datetime.timedelta(days=i);n=base+i%3
        days[dd.isoformat()]={'n':n,'m':n*1850,'mn':n,'p':n+2,'h':{'0':n},'z':dict(zcur if i<7 else zprev)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
seed(65,20,{'Margherita':6,'Pepperoni':4,'Hawaii':3,'Coca-Cola 0,5l':9},{'Margherita':4,'Pepperoni':5})
seed(47,30,{'Kebab':7,'Margherita':5,'A':1,'B':1,'C':1,'D':1,'E':1},{'Kebab':7,'Margherita':6})
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html=req(o,'os/?v=aruanne&p=7')
check('Aruanne opens',c==200 and 'Fatal' not in html and 'Warning' not in html and 'Notice' not in html and 'Deprecated' not in html,html[:500])
check('new stylesheet on Aruanne','os-week-v19410.css?v=19.41.0' in html)
wk=html.split('id="nadal41"')[1].split('</section>')[0] if 'id="nadal41"' in html else ''
check('(1) «See nädal ja eelmine» with 3 tiles, no «Keskmine tšekk» (removed in 19.17)','See nädal ja eelmine' in wk and wk.count('<li><span class="l41">')==3 and 'Keskmine tšekk' not in html and 'Pitsasid' in wk,wk[:600])
check('(1) block stands before «Päevade tabel»',html.index('id="nadal41"')<html.index('Päevade tabel'))
check('(2) bars E–P',wk.count('</li>',wk.index('class="wd41"'),wk.index('class="leg41"'))==7 and 'class="wk41s"' in wk and 'Eelmine nädal' in wk,wk[-900:])
check('(3) one line per pizzeria with data, biggest first, opens the pizzeria',wk.count('<li><a href="?v=koht&amp;id=')==2 and wk.index('id=47')<wk.index('id=65') and 'Keila' not in wk,wk[-900:])
pz=html.split('id="pitsad41"')[1].split('</section>')[0] if 'id="pitsad41"' in html else ''
check('(4) «Pitsad pitseeriate kaupa»: a card per pizzeria that sold pizzas',pz.count('class="ppz41c"')==2 and 'Kolde Selver' in pz and 'Kose' in pz,pz[:600])
check('(4) drinks are not pizzas','Coca-Cola' not in pz,pz)
check('(4) top 5, the rest behind «Veel»','<summary>Veel 2</summary>' in pz,pz)
check('(5) ▲▼ in pieces and «uus»','class="pz41 up"' in pz and 'class="pz41 down"' in pz and 'class="pz41 new">uus' in pz,pz)
pop=html.split('class="panel wide pop21"')[1].split('</section>')[0]
check('(5) ▲▼ in the network top too','pz41' in pop,pop[:500])
c,hk=req(o,'os/?v=aruanne&p=koik')
pk=hk.split('id="pitsad41"')[1].split('</section>')[0] if 'id="pitsad41"' in hk else ''
check('(5) «Kogu aeg»: nothing to compare, no ▲▼',c==200 and pk!='' and 'pz41 ' not in pk and 'Warning' not in hk,pk[:300])
c,hp=req(o,'os/?v=koht&id=65')
kw=hp.split('id="nadal41"')[1].split('</section>')[0] if 'id="nadal41"' in hp else ''
check('(6) pizzeria page: week block without per-pizzeria lines',c==200 and 'Warning' not in hp and kw!='' and 'wk41p' not in kw and 'os-week-v19410.css' in hp,hp[:400])
check('(6) pizzeria page: ▲▼ next to its pizzas','class="pz41 ' in hp.split('Populaarsemad pitsad · 7 päeva')[1].split('</section>')[0])
check('no customer data on the pages',all('customerPhone' not in x and 'customerAddress' not in x for x in (html,hp)))
check('CSP: no inline style',all(' style="' not in x.split('<body')[1] for x in (html,hp)))
c,t=req(o,'os/?v=punktid')
check('Täna still opens and has no week block',c==200 and 'Warning' not in t and 'id="nadal41"' not in t)
for f in [PD+'/analytics-days-65.json',PD+'/analytics-days-47.json',LOC,OWNER]:
    if os.path.exists(f):os.remove(f)
print('%d/%d passed'%(sum(res),len(res)))
sys.exit(0 if all(res) else 1)
