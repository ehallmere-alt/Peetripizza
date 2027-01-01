# 21.0.28: a public holiday on a dough order day: the OS says «küsi», never «täna saab tellida».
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
j={};c,h,hd=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(j,'os/?v=tainas');check('Tainas opens',c==200 and '</html>' in h)
c,h,_=req(j,'os/?v=kalender&kuu=2027-01');check('Kalender: 1.1 asks, other order days do not',c==200 and h.count('>tainas?</em>')==1 and '>tainas</em>' in h and 'Pühal küsi' in h)
json.dump({x:{'i':{'jahutatud_tainas':q},'n':1,'t':'09:10'} for x,q in(('2026-12-11',20),('2026-12-18',26),('2026-12-25',90))},open(PD+'/dough-site-days-47.json','w'))
json.dump({'2026-12-28':{'i':{'jahutatud_tainas':4},'n':1,'t':'09:10'}},open(PD+'/dough-site-days-65.json','w'))
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["os-v1895","os-v1900","owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","os-periood-v202600","dough-real-v201200","os-lyhike-v207800","os-tellitud-v209500","os-tahendus-v209400","os-tana-v204200","os-piltidega-v207000"] as $f)require_once $argv[1]."/auth/$f.php";$n=new DateTimeImmutable($argv[2],new DateTimeZone("Europe/Tallinn"));$c=["ids"=>[47,65],"now"=>$n,"csrf"=>"x","nameOf"=>fn($i)=>"P$i","brandChip"=>fn($i)=>""];'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
N=lambda d:php('echo pp212800_dough($argv[2]);',d)
check('which days are asked about',N('2027-01-01')=='uusaasta' and N('2026-12-25')=='esimene jõulupüha' and N('2026-12-26')=='' and N('2026-12-31')=='' and N('2026-12-28')=='',(N('2027-01-01'),N('2026-12-31')))
T=lambda t:php('echo pp209500_html($c);',t)
a=T('2027-01-01 10:00');b=T('2026-12-28 10:00')
check('Tainas on New Year: ask',"Täna on uusaasta: küsi, kas tainast saab tellida" in a and 'Täna saab tellida' not in a,a[:900])
check('Tainas on a usual Monday: as before','Täna saab tellida kuni 15:05' in b and 'küsi, kas' not in b,b[:900])
check('the usual amount leaves out holiday orders','23 vanni' in T('2027-01-07 10:00'),T('2027-01-07 10:00')[:2500])
B=lambda t:php('echo pp204200_block("tainas",$c);',t)
check('Täna block the day before','Järgmine tellimispäev on R 1.1. See on uusaasta: küsi' in B('2026-12-31 10:00'),B('2026-12-31 10:00'))
check('Täna block on the day, no deadline','Täna on uusaasta: küsi' in B('2027-01-01 10:00') and '15:05' not in B('2027-01-01 16:00'),B('2027-01-01 16:00'))
check('Täna block on usual days','kuni 15:05' in B('2027-01-05 10:00') and 'aega kuni 15:05' in B('2027-01-04 10:00') and 'möödas' in B('2027-01-04 16:00'),B('2027-01-04 16:00'))
X=lambda t:php('echo pp201800_dough_text($n);',t)
check('the kitchen is told to ask on a holiday',X('2027-01-01 10:00')=='Täna, R 1.1, on uusaasta. Küsige, kas tainast saab täna tellida.' and X('2027-01-04 10:00')=='Tellige tainas täna, E 4.1, kuni 15:05.',X('2027-01-01 10:00'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')+[OWNER,LOC]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
