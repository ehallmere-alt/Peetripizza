# 21.0.27: public holidays in the admin: no forecast, a line about the holiday, usual days without them.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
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
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
def php(code):
    r=subprocess.run(['php','-r',"$_SERVER['REMOTE_ADDR']='x';date_default_timezone_set('Europe/Tallinn');foreach(['bootstrap','owner-v1847','owner-v1861','owner-v1869','security-v19710','os-v1896','os-kampaania-v19950','os-kaebused-v19530','os-otsus-v201000','os-chart-v19800','os-pyhad-v212700'] as $f)require_once '"+WEB+"/auth/'.$f.'.php';"+code],capture_output=True,text=True,cwd=WEB)
    try:return json.loads(r.stdout.strip().splitlines()[-1])
    except Exception:print(r.stdout[-300:],r.stderr[-500:]);return None
P=php("""echo json_encode([
 pp212700_day('2027-01-01','2026-12-25','Täna','Eelmine R'),pp212700_day('2027-01-08','2027-01-01','Täna','Eelmine R'),pp212700_day('2027-01-15','2027-01-08','Täna','Eelmine R'),pp212700_day('2026-12-31','2026-12-24','Eile',''),
 pp212700_period('2026-12-26','2027-01-02','2026-12-19','2026-12-26'),pp212700_period('2027-01-02','2027-01-09','2026-12-26','2027-01-02'),pp212700_period('2027-01-10','2027-01-17','2027-01-03','2027-01-10'),pp212700_period('2026-01-01','2027-01-01','2025-01-01','2026-01-01'),
 pp212700_period('2027-01-09','2027-01-09','2027-01-01','2027-01-02'),array_keys(pp212700_usual(['2026-12-25'=>1,'2026-12-28'=>1])),pp212700_name('2027-03-26')],JSON_UNESCAPED_UNICODE);""") or ['?']*11
check('New Year and Christmas a week before',P[0]=='Täna on uusaasta, eelmine R oli esimene jõulupüha.')
check('a usual day after a holiday week',P[1]=='Eelmine R oli uusaasta.')
check('usual days say nothing',P[2]=='' and P[6]=='')
check('yesterday alone',P[3]=='Eile oli vana-aasta õhtu.')
check('both periods',P[4]=='Pühad: 26.12, 31.12, 1.1. Võrreldavas ajas pühad: 24.12, 25.12.' and P[5]=='Võrreldavas ajas pühad: 26.12, 31.12, 1.1.')
check('a whole year and an empty period say nothing',P[7]=='' and P[8]=='')
check('holidays are taken out, Good Friday is known',P[9]==['2026-12-28'] and P[10]=='suur reede')
Q=php("""$h=array_fill(0,24,0);$h[18]=20;$h[12]=5;$D=[];for($d=new DateTimeImmutable('2026-12-01 12:00');$d->format('Y-m-d')<'2027-01-20';$d=$d->modify('+1 day')){$f=$d->format('Y-m-d');$k=in_array($f,['2026-12-25','2027-01-01'],true)?3:1;$D[$f]=['n'=>25*$k,'m'=>50000*$k,'p'=>30*$k,'h'=>array_map(static fn($x)=>$x*$k,$h)];}
$at=static fn($s)=>new DateTimeImmutable($s,new DateTimeZone('Europe/Tallinn'));$p=static fn($q,$s)=>pp19800_panel(47,$D,$q+['id'=>47],$at($s));
echo json_encode([$p([],'2027-01-01 13:00'),$p([],'2027-01-08 13:00'),$p(['kc'=>'4'],'2027-01-08 13:00'),$p([],'2027-01-15 13:00'),pp201000_staff_data($D,$at('2027-01-08 13:00'),8)[5]],JSON_UNESCAPED_UNICODE);""") or ['']*5
check('no forecast on a holiday or after one, and the page says why',all('Prognoosi täna pole.' in q and 'Prognoos õhtuks' not in re.sub('<[^>]+>','',q) and 'class="fc96"' not in q for q in Q[:2]))
check('the average of four weeks skips holidays and forecasts again','2 R keskm.' in Q[2] and 'Prognoos' in Q[2] and 'Prognoosi täna pole' not in Q[2])
check('a usual day keeps its forecast','class="fc96"' in Q[3] and 'ph127' not in Q[3])
check('people in the kitchen: holidays do not count',Q[4] and max(x or 0 for x in Q[4])==3)
j={};c,h,hd=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
for v in ('punktid','punktid&g=7','punktid&g=30','aruanne','aruanne&p=30','aruanne&p=kuu','aruanne&p=koik','kampaaniad','tooted','ekraan'):
    a=req(j,'os/?v='+v)[1];check(v+': whole page','</html>' in a and 'Fatal' not in a)
K=open(WEB+'/auth/os-kiri-v19960.php',encoding='utf-8').read()
check('the Monday letter loads the holidays by itself',"'os-otsus-v201000','os-pyhad-v212700'] as $f)require_once" in K)
R=subprocess.run(['php','-r',"foreach(['bootstrap','owner-v1847','owner-v1861','owner-v1869','security-v19710','os-kampaania-v19950','os-kaebused-v19530','os-otsus-v201000','os-pyhad-v212700','os-kiri-v19960'] as $f)require_once '"+WEB+"/auth/'.$f.'.php';echo json_encode(pp19964_letter(new DateTimeImmutable('2027-01-04 09:00',new DateTimeZone('Europe/Tallinn'))));"],capture_output=True,text=True,cwd=WEB).stdout
check('the letter names the holidays','31.12, 1.1' in R)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')+[OWNER,LOC]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
