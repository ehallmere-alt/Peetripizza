# 20.57: any dates in Aruanne and Tooted (247), the last time under Pühad (248). Local files only.
# Run after tests/api/setup.sh.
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

def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-v1895","qr-v1865"] as $f)if(is_file("%s/auth/$f.php"))require_once "%s/auth/$f.php";%s'%(WEB,WEB,code)],capture_output=True,text=True,cwd=WEB+'/auth');return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
now=int(time.time());TZ=__import__('zoneinfo').ZoneInfo('Europe/Tallinn')
FILES=[PD+'/analytics-days-%d.json'%i for i in (47,65)]
def clean():
    for f in FILES+[PD+'/owner-site-v1847.json']:
        if os.path.exists(f):os.remove(f)
clean()
T0=datetime.datetime.now(TZ).date();D=datetime.timedelta
k=lambda d:d.isoformat().replace('-','')
def day(n):
    h=[0]*24;h[12]=n//4;h[18]=n-n//4
    return {'n':n,'m':n*2000,'mn':n,'p':n*2,'h':h,'z':{'Pepperoni':n*2},'s':{'k':n,'d':0,'h':0}}
A={(T0-D(i)).isoformat():day(10 if i<=10 else 5) for i in range(0,60)}
json.dump({'days':A},open(FILES[0],'w'))
json.dump({'at':now+3600,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
pg=lambda q:req(o,'os/?v='+q)[1]
txt=lambda h:re.sub(r'\s+',' ',re.sub(r'<[^>]+>',' ',h)).replace('\u00a0',' ')
def sec(h,i):
    m=re.search(r'<section[^>]*id="%s".*?</section>'%i,h,re.S);return txt(m.group(0)) if m else ''
a,b=T0-D(10),T0-D(1)
# --- 247 ---
h=pg('aruanne&a=%s&b=%s&vs=enne'%(a,b));v=sec(h,'vordlus57')
check('page without PHP errors',not bad(h),bad(h))
check('ten chosen days against the ten before',re.search(r'Käive 2 000 € 1 000 € ▲ 100% Tellimusi 100 50 ▲ 100% Pitsasid 200 100',v),v)
check('the chosen days are remembered in links and forms','t87=1' in h and 'p=%s-%s&amp;t87=1'%(k(a),k(b)) in h)
check('no named period is marked','aria-current' not in re.search(r'<nav class="seg90 seg87".*?</nav>',h,re.S).group(0))
h=pg('aruanne&a=%s&b=%s&vs=enne'%(b,a));check('days in the wrong order are put right',sec(h,'vordlus57')==v)
h=pg('aruanne&a=%s&b=%s&vs=oma&c=%s&d=%s'%(a,b,T0-D(30),T0-D(26)));v=sec(h,'vordlus57')
check('different number of days: an average day',re.search(r'Keskmiselt päevas.*Käive 200 € 100 € ▲ 100%.*10 ja 5 päeva',v),v)
check('totals of different numbers of days get no arrows','class="vs69"' not in h)
h=pg('aruanne&a=%s&b=%s&vs=aasta'%(a,b));v=sec(h,'vordlus57')
check('a year before without data is said in words','andmeid ei koguta veel' in v and 'Andmed on alates' in v and '▲' not in v,v)
h=pg('aruanne&p=%s-%s'%(k(T0-D(1)),k(T0+D(5))));v=sec(h,'vordlus57')
check('the future is cut to today and said','Tänane päev kestab veel' in v,v)
r=php('$n=new DateTimeImmutable("today 12:30",new DateTimeZone("Europe/Tallinn"));require_once "%s/auth/os-vordlus-v201800.php";$t=$n->format("Y-m-d");$h=array_fill(0,24,0);$h[10]=5;$h[20]=5;$y=$n->modify("-1 day")->format("Y-m-d");$p=str_replace("-","",$t);$x=pp201800_fair([$y=>["n"=>10,"m"=>1000,"h"=>$h]],"$p-$p",$t,$n);echo $x[$y]["n"],"|",pp205700_year("2028-02-29"),"|",pp205700_ok("<b>"),"|",json_encode(pp205700_parse("20260230-20260301"));'%WEB)
check('today is compared up to the same hour; 29.2; bad keys',r=='5|2027-02-28|7|null',r)
for q in ('aruanne&p=%s'%urllib.parse.quote('20261399-20261401"><b>'),'aruanne&a[]=1&b[]=2','aruanne&p[]=1','aruanne&a=x&b=y'):
    h=pg(q);check('bad dates fall back to 7 days: '+q[:24],not bad(h) and 'id="vordlus57"' not in h and re.search(r'p=7" aria-current',h),bad(h))
h=pg('tooted&a=%s&b=%s&vs=enne'%(a,b));check('Tooted counts the chosen days',not bad(h) and '200' in sec(h,'muudi60') and 'class="dt57" data-on' in h,sec(h,'muudi60'))
c,_,hd=req(o,'os/',{'csrf':csrf(pg('aruanne')),'action':'daynote','p':k(a)+'-'+k(b),'day':T0.isoformat(),'text':'proov'})
check('a day note keeps the chosen days','p=%s-%s'%(k(a),k(b)) in (hd.get('Location') or ''),hd.get('Location'))
# --- 248: fixed «now» 26.12.2026 ---
def hol(extra=''):
    return txt(php('foreach(["owner-v1881","os-kaebused-v19530","os-otsus-v201000","os-tapp-v202800","os-prognoos-v19960","os-vordlus-v201800","os-v19180"] as $f)require_once "%s/auth/$f.php";$n=new DateTimeImmutable("2026-12-27 12:00",new DateTimeZone("Europe/Tallinn"));echo pp205700_holidays("<ul><li><em>x</em></li><li><em>y</em></li></ul><p class=\\"nt10\\">z</p></section>",[47,65],$n,[47=>"Kolde",65=>"<Kose>"]);'%WEB))
Y={'2025-12-%02d'%d:day(10) for d in (3,10,17,24)};Y['2025-12-31']=day(30)
json.dump({'days':Y},open(FILES[0],'w'));json.dump({'days':{**{'2025-12-%02d'%d:day(4) for d in (3,10,17)},'2026-12-24':day(7)}},open(FILES[1],'w'))
r=hol()
check('last New Year\'s Eve',re.search(r'x Viimati 31\.12\.2025: 30 tellimust Võrreldes tavalise päevaga \(kolmapäev\) \+200% Käive 600 € Kõige kiirem tund 18–19 · 23 tell\. Tellimusi tuli 12–19 Pitsasid 60',r) and 'Tainast kulus' not in r,r)
check('who had no orders that day is named','Tellimusi polnud: &lt;Kose&gt;' in r,r)
check('a holiday without data: the last one we know',re.search(r'andmeid veel pole\. Viimane püha andmetega, jõululaupäev 24\.12: 7 tellimust',r),r)
json.dump({'days':{}},open(FILES[0],'w'));json.dump({'days':{}},open(FILES[1],'w'));r=hol()
check('no data at all: only words','andmeid veel pole' in r and 'tellimust' not in r,r)
h=pg('kohad');check('Pitseeriad opens',not bad(h),bad(h))
clean()
for f in (OWNER,LOC):
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
