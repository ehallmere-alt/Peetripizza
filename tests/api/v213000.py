# Local files only. Run after tests/api/setup.sh.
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
# 21.0.30: in January «Aasta» and «Aasta pilt» open the year that just ended.
php=r'''
$_SERVER['REMOTE_ADDR']='x';date_default_timezone_set('Europe/Tallinn');require_once $argv[1].'/auth/os-aasta-v201100.php';
$t=static fn($d)=>new DateTimeImmutable($d.' 12:00');
echo json_encode([pp213000_year('',[2027,2026],$t('2027-01-06')),pp213000_year('2027',[2027,2026],$t('2027-01-06')),pp213000_year('',[2027,2026],$t('2027-02-01')),
 pp213000_year('',[2027],$t('2027-01-06')),pp213000_year('',[2026],$t('2027-01-06')),pp213000_year('2019',[2027,2026],$t('2027-03-01')),pp213000_year(['x'],[2026],$t('2026-12-28')),pp213000_year('',[2027,2025],$t('2027-01-06'))]);
'''
r=subprocess.run(['php','-r',php,os.path.join(A,'..','..','app','peetripizza')],capture_output=True,text=True)
try:J=json.loads(r.stdout)
except Exception:J=[None]*8;print(r.stdout[:500],r.stderr[:500])
check('January, nothing chosen: last year',J[0]==2026,J)
check('January, the new year chosen: the new year',J[1]==2027,J)
check('from February: this year',J[2]==2027,J)
check('no orders last year or none yet this year: the year there is',J[3]==2027 and J[4]==2026,J)
check('a wrong year or an array in the address: no error',J[5]==2027 and J[6]==2026,J)
check('a gap of a year is not «last year»',J[7]==2027,J)
# --- the hour that is still going counts only by its minutes ---
php=r'''
$_SERVER['REMOTE_ADDR']='x';date_default_timezone_set('Europe/Tallinn');foreach(['bootstrap','owner-v1847','owner-v1861','owner-v1869','owner-v1881','security-v19710','os-v1895','os-v1896','os-kampaania-v19950','os-week-v19420','os-kaebused-v19530','os-otsus-v201000','os-chart-v19800','os-pyhad-v212700'] as $f)require_once $argv[1].'/auth/'.$f.'.php';
$t=static fn($d)=>new DateTimeImmutable($d,new DateTimeZone('Europe/Tallinn'));
$h=array_fill(0,24,0);for($i=11;$i<21;$i++)$h[$i]=10;$B=['n'=>100,'m'=>100000,'mn'=>100,'p'=>100,'ps'=>0,'pn'=>0,'h'=>$h];$a=$h;for($i=18;$i<24;$i++)$a[$i]=0;$a[18]=1;
$s=static fn($at,$few=false)=>pp1869_lastweek_sofar($B,$at,$few);
$D=static fn($hh)=>['n'=>array_sum($hh),'m'=>array_sum($hh)*1000,'mn'=>array_sum($hh),'p'=>array_sum($hh),'h'=>$hh,'z'=>[]];
$panel=pp19800_panel(47,['2026-12-22'=>$D($a),'2026-12-15'=>$D($h)],['id'=>47,'kc'=>'n'],$t('2026-12-22 18:06'));
echo json_encode([$s($t('2026-12-22 18:06')),$s(18),$s($t('2026-12-22 11:06')),$s($t('2026-12-22 11:06'),true),pp1896_forecast($a,$h,18,0.1),pp1896_forecast($a,$h,18),
 pp1896_forecast([11=>2]+array_fill(0,24,0),$h,11,0.1),$panel,pp1896_cum_svg($a,$h,18,'Eelmine T',0.1),pp1896_cum_svg($a,$h,18,'Eelmine T')]);
'''
r=subprocess.run(['php','-r',php,os.path.join(A,'..','..','app','peetripizza')],capture_output=True,text=True)
try:K=json.loads(r.stdout)
except Exception:K=[{}]*10;print(r.stdout[:500],r.stderr[:800])
near=lambda a,b:a is not None and not isinstance(a,dict) and abs(a-b)<0.01
check('18:06: 7 hours and a tenth of the eighth',near(K[0].get('n'),71) and near(K[0].get('m'),71000),K[0])
check('a plain hour still means the whole hour',K[1].get('n')==80,K[1])
check('first minutes of the day: nothing to compare, in a longer period they count',K[2].get('n')==0 and near(K[3].get('n'),1),K[2:4])
check('forecast: an ordinary day stays an ordinary day',K[4]==100 and K[5]<95,K[4:6])
check('forecast in the first minutes is last week, not three times it',K[6]==101,K[6])
check('chart: the forecast is the same there, the dot stands at the minute','~100' in str(K[7]) and str(K[8])!=str(K[9]) and 'class="fc96" d="M' in str(K[8]),str(K[7])[-700:])
y=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2))).year;m=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2))).month
D=lambda n:{'n':n,'m':n*1000,'mn':n,'p':n,'h':{'12':n},'z':{'Margherita':n}}
json.dump({'days':{'%d-01-01'%y:D(3),'%d-12-30'%(y-1):D(7)}},open(PD+'/analytics-days-47.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
want=y-1 if m==1 else y
c,h,_=req(o,'os/?v=aasta');check('Aasta opens the right year today and offers the other one',c==200 and 'Fatal' not in h and 'Warning' not in h and 'Aasta kokkuvõte · <b>%d</b>'%want in h and '?v=aasta&amp;y=%d'%(2*y-1-want) in h,c)
c,h,_=req(o,'os/?v=aastapilt');check('Aasta pilt: the same year',c==200 and 'Fatal' not in h and 'Warning' not in h and '<option selected>%d</option>'%want in h,c)
print('RESULT %d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
