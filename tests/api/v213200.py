# 21.0.31: a page that refreshes itself keeps typed text, loads itself after an update; same words everywhere (the scenario itself is a browser one).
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
# 21.0.32: the admin as it looks on the day of the showing.
APP=os.path.join(A,'..','..','app','peetripizza')
php=r"""
$_SERVER['REMOTE_ADDR']='x';date_default_timezone_set('Europe/Tallinn');foreach(['bootstrap','os-v19180','owner-v1847','owner-v1861','owner-v1869','owner-v1881','os-v1895','os-v1896','os-chart-v19800','os-v1900','os-kaebused-v19530','os-naha-v211900','os-pyhad-v212700','os-tyhi-v215500','os-otsus-v201000'] as $f)if(is_file($argv[1].'/auth/'.$f.'.php'))require_once $argv[1].'/auth/'.$f.'.php';
if(!function_exists('pp207000_pic')){function pp207000_pic($n){return '';}}
$h=array_fill(0,24,0);for($i=11;$i<21;$i++)$h[$i]=10;$a=$h;for($i=14;$i<24;$i++)$a[$i]=0;
$D=static fn($x)=>['n'=>array_sum($x),'m'=>array_sum($x)*1000,'mn'=>array_sum($x),'p'=>array_sum($x),'h'=>$x,'z'=>[]];
$now=new DateTimeImmutable('2027-01-06 13:15',new DateTimeZone('Europe/Tallinn'));
$s=pp201000_screen(['now'=>$now,'ids'=>[47],'pts'=>[47=>['days'=>['2027-01-06'=>$D($a),'2026-12-30'=>$D($h)]]],'nameOf'=>static fn($i)=>'Kolde','brandChip'=>static fn($i)=>'']);
echo json_encode(['n'=>array_map('pp19370_name',['taistera-20','taistera-28','taisterajahu','go-pitsapohjad-6','gluteenivaba30','kylmutatud','jahutatud','puistejahu','focaccia']),
 'right'=>str_contains($s,pp1896_cum_svg($a,$h,13,'Eelmine K',0.25)),'end'=>str_contains($s,pp1896_cum_svg($a,$h,13,'Eelmine K'))]);
"""
r=subprocess.run(['php','-r',php,APP],capture_output=True,text=True)
try:R=json.loads(r.stdout)
except Exception:R={'n':[],'right':None,'end':None};print(r.stdout[:600],r.stderr[:600])
check('dough: words instead of the codes of the site',R['n']==['täistera 20 cm','täistera 28 cm','täisterajahu','GO pitsapõhjad','gluteenivaba 30 cm','külmutatud','jahutatud','puistejahu','focaccia'],R['n'])
check('Suur ekraan: the dot stands at the minute, not at the end of the hour',R['right'] is True and R['end'] is False,(R['right'],R['end']))
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
import datetime as dt
from zoneinfo import ZoneInfo
F=PD+'/analytics-days-47.json';old=open(F).read() if os.path.exists(F) else None
os.makedirs(PD,exist_ok=True);T=dt.datetime.now(ZoneInfo('Europe/Tallinn')).date()
json.dump({'days':{(T-dt.timedelta(days=i)).isoformat():{'n':20,'m':40000,'mn':20,'p':30,'h':[0]*12+[2]*10+[0]*2,'z':{'Margherita':30}} for i in range(0,420)}},open(F,'w'))
try:
    # December always has holidays (24., 25., 26.), whatever today is
    y=T.year if (T.month==12 and T.day>=26) else T.year-1
    c,h,_=req(o,'os/?v=kuu&m=%d-12'%y);n=re.search(r'<p class="a4note">.*?</p>',h,re.S)
    check('Kuu aruanne says which holidays are in the two months',c==200 and n and 'ph127' in n.group(0) and '25.12' in n.group(0),n and n.group(0))
    c,h,_=req(o,'os/?v=aasta')
    check('Aasta: orders a day are named an average',c==200 and re.search(r'keskm\. [\d\s\u00a0]+ päevas',h),c)
finally:
    if old is None:os.remove(F)
    else:open(F,'w').write(old)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
