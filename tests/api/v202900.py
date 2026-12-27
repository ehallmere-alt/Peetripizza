# 20.29: is the pizzeria really open: Täna, Pitseeriad, header, one pizzeria, Koduleht.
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

bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ')
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["os-v1895","owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-otsus-v201000","owner-v1847","official-v1843","schedule-v1898","os-remote-v1970","stop-v19320","os-kohad-v19390","os-feed-v1901","os-lahti-v202900"] as $f)if(is_file($argv[1]."/auth/$f.php"))require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
for f in glob.glob(PD+'/os-feed/9[0-9].json')+glob.glob(PD+'/site-hours-v19320-9*.json'):os.remove(f)
# fixed days: Fri 25.12.2026 is a holiday, Fri 9.10.2026 is not
S=r"""$h=[["days"=>[1,2,3,4,5,6,7],"mode"=>"range","fromHour"=>11,"toHour"=>22]];$row=["closed"=>false,"hours"=>$h];$p=["today_orders"=>0,"devices_online"=>0];
$f=function($d,$row,$p,$age=60,$feed=true)use($tz){$n=new DateTimeImmutable($d,$tz);if($feed)pp1901_write(91,["ok"=>$n->getTimestamp()-30]);else @unlink(pp1901_file(91));$s=pp202900_state(91,$row,$n->getTimestamp()-$age,$p,$n);echo $s["k"],":",$s["t"],"\n";};
$f("2026-10-09 12:00",$row,["today_orders"=>2]+$p);$f("2026-10-09 12:00",$row,["devices_online"=>1]+$p);$f("2026-10-09 12:00",$row,$p);$f("2026-12-25 12:00",$row,$p);
$f("2026-10-09 09:00",$row,["devices_online"=>1]+$p);$f("2026-10-09 12:00",["closed"=>true]+$row,["today_orders"=>9,"devices_online"=>1]);$f("2026-10-09 23:00",["closed"=>true]+$row,$p);
$f("2026-10-09 12:00",null,["today_orders"=>9]+$p);$f("2026-10-09 12:00",$row,["today_orders"=>9]+$p,3600);$f("2026-10-09 12:00",$row,$p,60,false);$f("2026-10-09 12:00",["closed"=>false,"hours"=>[]],["today_orders"=>1]+$p);@unlink(pp1901_file(91));"""
r=php(S).strip().split('\n')
W=['o:Lahti kuni 22:00','o:Lahti kuni 22:00','o:Lahti kuni 22:00','m:Püha, tellimusi veel pole','c:Kinni · avab 11:00','k:Kodulehel kinni','c:Kinni · homme 11:00','q:Kodulehe nimekirjas pole','q:Koduleht ei vasta','m:Tahvel väljas, parool puudub','o:Lahti']
N=['order today','tablet on','no order yet, OS reads the pizzeria','holiday without orders','before opening','KINNI beats orders and tablet','after closing: by the clock','the site says nothing','the list is an hour old','kitchen not read','hours unknown, orders today']
check('all cases listed',len(r)==len(W),r)
for n,w,g in zip(N,W,r):check(n+' → '+w,g==w,g)
# pages: 47 open, 65 KINNI, 66 silent
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>66,'name'=>'Aardla']];")
now=int(time.time());today=subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout
allday=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}]
row=lambda c:{'wait':20,'closed':c,'hours':allday,'phone':'','toppings':[],'products':[]}
SITE=PD+'/owner-site-v1847.json'
json.dump({'at':now,'rows':{'47':row(False),'65':row(True),'66':row(False)}},open(SITE,'w'))
for i in (47,65,66):
    json.dump({'t':{'seen':now-(20 if i==47 else 9000),'mode':'live','live_at':now-(20 if i==47 else 9000),'version':'20.29.0'}},open(PD+'/heartbeat-%d.json'%i,'w'))
    json.dump({'days':{today:{'n':5,'m':9000,'mn':5,'p':5,'h':{'12':5}}} if i==47 else {}},open(PD+'/analytics-days-%d.json'%i,'w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
def article(h,i):
    m=re.search(r'<article class="point[^>]*><a class="go22" href="\?v=koht&amp;id=%d".*?</article>'%i,h,re.S);return m.group(0) if m else ''
c,h=page('?v=punktid')
check('Täna: open / KINNI / silent, each in its own words',c==200 and not bad(h) and 'o29-o' in article(h,47) and 'Lahti' in article(h,47) and 'o29-k' in article(h,65) and txt(article(h,65)).count('Kodulehel kinni')==1 and 'o29-m' in article(h,66),[txt(article(h,i)) for i in(47,65,66)])
check('Täna: no green dot that means something else','class="ok13"' not in h)
G=[txt(x).strip() for x in re.findall(r'<h3 class="gh31.*?</h3>',h)]
check('Täna: two groups, Online first, the password link by Offline',G==['Online 1','Offline 2 1 vajab parooli'] and h.find('>Online <')<h.find('id=47"')<h.find('>Offline <')<h.find('id=65"') and h.count('<div class="points">')==2 and h.count('<div')==h.count('</div>'),G)
check('header counts the same','data-st="1/3 online"' in h and 'bad58' in h,re.findall(r'data-st="[^"]*"',h))
c,k=page('?v=kohad');R=lambda i:(re.search(r'id="k%d"[^>]*>\s*<summary>(.*?)</summary>'%i,k,re.S) or [0,''])[1]
check('Pitseeriad agrees with Täna',c==200 and not bad(k) and 'lahti70' in R(47) and 'kinni70' in R(65) and 'q29' in R(66) and 'lahti70' not in R(66) and '<b>1 / 3</b><span>online' in k,(R(66)[-200:],re.findall(r'<ul class="kt28">.*?</ul>',k)))
c,k=page('?v=koht&id=66');check('one pizzeria: the same words',c==200 and not bad(k) and 'state op29 o29-m' in k and '>Töötab' not in k)
c,k=page('?v=koduleht');check('Koduleht opens',c==200 and not bad(k) and 'class="kinni70">Offline</b><small>Kodulehel kinni' in k)
# a silent site: nothing is green, asked at most once a minute
json.dump({'at':now-4000,'rows':{'47':row(False)},'tried':now},open(SITE,'w'))
c,h=page('?v=punktid');check('old copy of the site: unknown, not green','o29-o"' not in article(h,47) and 'Koduleht ei vasta' in txt(article(h,47)) and 'Offline 3' in txt(h) and json.load(open(SITE))['tried']==now,txt(article(h,47)))
check('new layer last',re.findall(r'assets/(os-[a-z0-9-]+)\.css',h)[-6:]==['os-retseptifail-v209900','os-uksleht-v209600','os-karbid-v209950','os-pitsa-v206400','os-menuu-v206000','os-telefon-v206500'] and 'os-lahti-v202900.css' in h)
for f in [SITE,LOC,OWNER]+[PD+'/heartbeat-%d.json'%i for i in(47,65,66)]+[PD+'/analytics-days-%d.json'%i for i in(47,65,66)]:
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
