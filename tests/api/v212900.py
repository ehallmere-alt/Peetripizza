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
# 21.0.29: the page of one pizzeria does not write the same numbers twice; on Monday the whole last week.
php=r'''
$_SERVER['REMOTE_ADDR']='x';date_default_timezone_set('Europe/Tallinn');foreach(['bootstrap','owner-v1847','owner-v1861','owner-v1869','owner-v1881','security-v19710','os-v1896','os-kampaania-v19950','os-v1895','os-week-v19420','os-kaebused-v19530','os-otsus-v201000','os-chart-v19800','os-pyhad-v212700'] as $f)require_once $argv[1].'/auth/'.$f.'.php';
$tz=new DateTimeZone('Europe/Tallinn');$D=[];
foreach([['2026-12-14',10,10000],['2026-12-20',10,10000],['2026-12-21',5,6000],['2026-12-27',10,18000],['2026-12-28',3,3000]] as [$k,$n,$m])$D[$k]=['n'=>$n,'m'=>$m,'mn'=>$n,'p'=>$n,'h'=>['11'=>$n],'z'=>[]];
$pt=[47=>['days'=>$D],65=>['days'=>$D]];$nm=static fn($i)=>'P'.$i;$ch=static fn($i)=>'';
$at=static fn(string $t)=>new DateTimeImmutable($t,$tz);
echo json_encode(['mon'=>pp19420_week_html([47],$pt,$nm,$ch,$at('2026-12-28 13:00')),'tue'=>pp19420_week_html([47],$pt,$nm,$ch,$at('2026-12-29 13:00')),
 'two'=>pp19420_week_html([47,65],$pt,$nm,$ch,$at('2026-12-28 13:00')),
 'first'=>pp19420_week_html([47],[47=>['days'=>array_slice($D,2)]],$nm,$ch,$at('2026-12-28 13:00')),
 'none'=>pp19420_week_html([47],[47=>['days'=>array_slice($D,4)]],$nm,$ch,$at('2026-12-28 13:00')),
 't'=>pp19800_panel(47,$D,['id'=>47],$at('2026-12-28 13:00')),'e'=>pp19800_panel(47,$D,['id'=>47,'kd'=>'e'],$at('2026-12-28 13:00')),
 'c'=>pp19800_panel(47,$D,['id'=>47,'kc'=>'e'],$at('2026-12-28 13:00'))]);
'''
r=subprocess.run(['php','-r',php,os.path.join(A,'..','..','app','peetripizza')],capture_output=True,text=True)
try:J=json.loads(r.stdout)
except Exception:J={};print(r.stdout[:800],r.stderr[:800])
g=lambda k:J.get(k,'').replace('\u00a0',' ').replace('\u202f',' ')
m=g('mon')
check('Monday: the whole last week, not today again','<h2>' in m and 'Eelmine nädal</h2>' in m and '21.12–27.12 · võrdlus 14.12–20.12' in m and '<b>240 €</b>' in m and '<b>15</b>' in m and '<b>3</b>' not in m,m[:900])
check('Monday: compared with the week before it','enne 200 €' in m and 'enne 20<' in m and '20%' in m and '25%' in m,m[:900])
check('Monday: both weeks in the bars and named','</i>Eelmine nädal<' in m and '</i>Nädal enne seda<' in m and 'E: 60 €' in m and 'P: 180 €' in m,m[-1500:])
check('Monday: holidays of that week are named','Pühad: 24.12' in m,m[:1500])
check('Tuesday: this week and the last one, as before','See nädal ja eelmine</h2>' in g('tue') and '</i>See nädal<' in g('tue'),g('tue')[:400])
check('several pizzerias: as before','See nädal ja eelmine</h2>' in g('two'),g('two')[:400])
check('nothing before that week: no comparison is made up','Eelmine nädal</h2>' in g('first') and 'võrdlus' not in g('first') and 'enne ' not in g('first').split('</ul>')[0] and '%' not in g('first').split('</ul>')[0],g('first')[:900])
check('no last week at all: as before','See nädal ja eelmine</h2>' in g('none'),g('none')[:300])
s=lambda k:g(k).split('class="sum800"')[1] if 'class="sum800"' in g(k) else ''
check('today against the same weekday: the sum is only on the green tile','Kokku' not in s('t') and 'Tipptund' in s('t'),s('t'))
check('yesterday or another comparison: the sum stays','Kokku' in s('e') and 'Kokku' in s('c'),s('e')+s('c'))
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date();days={}
if datetime.datetime.now(tz).strftime('%H:%M')=='00:00':time.sleep(61) # nothing to compare with in the first minute of the day
for i in range(0,29):
    n=600 if i else 1;days[(today-datetime.timedelta(days=i)).isoformat()]={'n':n,'m':n*1000,'mn':n,'p':n,'h':{'0':n},'z':{'Margherita':n}}
json.dump({'days':days},open(PD+'/analytics-days-47.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=koht&id=47');k=h.split('class="kn22"')[1].split('</section>')[0] if 'class="kn22"' in h else ''
check('page opens with its layer',c==200 and 'Warning' not in h and 'Fatal' not in h and 'os-koht-v212900.css' in h,c)
check('green tile: ▼ next to the orders of today too','d69' in k.split('Tellimusi</span>')[1].split('</div>')[0] if 'Tellimusi</span>' in k else False,k[:600])
print('RESULT %d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
