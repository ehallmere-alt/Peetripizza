# 21.0.55: what a Juhataja of one pizzeria and an empty system see; a lost or refused bonus answer. Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None,js=None,tok=None):
    body=json.dumps(js).encode() if js is not None else urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    H={'Cookie':jar['c']} if jar.get('c') else {}
    if js is not None:H['Content-Type']='application/json'
    if tok:H['X-CSRF-Token']=tok
    r=urllib.request.Request(BASE+path,data=body,headers=H)
    try:x=op.open(r);code=x.status;t=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;t=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ')
def php(code,*a):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";$_SERVER["HTTPS"]="on";$_SERVER["REQUEST_METHOD"]="GET";date_default_timezone_set("Europe/Tallinn");chdir($argv[1]);require_once "auth/bootstrap.php";require_once "auth/kirjuta-v214200.php";'+code,WEB,*a],capture_output=True,text=True);return (p.stdout+p.stderr).strip()
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
# --- empty system, owner
o=login('omanik-test-123');pg=lambda j,q:req(j,'os/?v='+q)[:2]
hero=lambda h:txt((re.search(r'<b class="big">.*?</dl>',h,re.S) or [''])[0])
c,h=pg(o,'punktid');check('nobody read today: no zeros on the green card',c==200 and not bad(h) and hero(h).startswith(' –') and '0 €' not in hero(h) and 'Tellimusi –' in hero(h),hero(h))
check('it says the orders have not been read',re.search('Tänaseid tellimusi pole veel loetud',h) and 'Täna veel tellimusi pole.' not in h)
c,h=pg(o,'aruanne');check('Aruanne without a single order does not send to a longer period','Tellimusi pole veel näha' in h and 'Vali pikem periood' not in h and not bad(h))
c,h=pg(o,'kuu');check('Kuu aruanne without orders explains no arrows','Sel kuul pole ühtegi tellimust' in h and '▲▼' not in h and not bad(h))
c,h=pg(o,'kaart');check('Kaart: no «0 pitseeria»','Müüki pole veel näha' in h and 'OS näeb 0' not in h and not bad(h))
c,h=pg(o,'frantsiis');check('Frantsiis: «Pole veel lisatud», not «0 lepingut»','Pole veel lisatud' in h and not re.search(r'\b0 (lepingut|õppetundi|retsepti)',txt(h)) and not bad(h),re.findall(r'.{20}\b0 (?:lepingut|õppetundi|retsepti)',txt(h)))
c,h=pg(o,'koht&id=999');check('a pizzeria that does not exist has nothing to print','Seda pitseeriat pole' in h and 'Prindi A4' not in h and not bad(h))
c,h=pg(o,'tooted');check('Tooted opens on an empty system',c==200 and not bad(h))
c,h=pg(o,'ekraan');check('Suur ekraan: a dash too',not bad(h) and re.search(r'Käive täna –',txt(h)),txt(h)[-600:])
# --- Juhataja of one pizzeria
print('mgr',php('foreach(["auth/owner-v1847.php","auth/os-v1894.php"] as $f)require_once $f;echo pp1894_manager_add("Mari Kose","kose-juht-1234",[65]);'))
m=login('kose-juht-1234')
c,h=pg(m,'punktid');check('one pizzeria: singular',c==200 and not bad(h) and 'Pitseeria pole veel alustanud' in h and 'Ükski pitseeria' not in h)
c,h=pg(m,'kohad');check('Pitseeriad: the only one is open to see',not bad(h) and re.search(r'<details[^>]*idle37[^>]* open',h),re.findall(r'<details[^>]*idle37[^>]*>',h))
c,h=pg(m,'tervis');check('Tervis: singular and open',not bad(h) and 'Pitseeria pole veel alustanud' in h and re.search(r'id="tv44idle" open',h))
c,h=pg(m,'tooted');check('no hint to a page a Juhataja cannot open',not bad(h) and 'Tainas ja ost → Tarnijad' not in h and 'Ükski pitseeria' not in h)
c,h=pg(m,'frantsiis');check('examples are nothing to confirm',not bad(h) and 'Kinnita retseptid' not in h)
c,h=pg(m,'trykised');check('three tabs with icons above fit 360 px','data-five95' in h and not bad(h))
# --- yesterday, forecast
r=php('foreach(["auth/owner-v1847.php","auth/owner-v1861.php","auth/os-v1896.php","auth/os-chart-v19800.php","auth/owner-v1881.php","auth/os-naha-v211900.php","auth/os-tyhi-v215500.php"] as $f)require_once $f;$n=new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn"));$y=$n->modify("-1 day")->format("Y-m-d");$p=["days"=>[$y=>["n"=>3,"m"=>4400]]];echo pp215500_eile([901],[901=>$p],$n)," | ",pp215500_eile([901,902],[901=>["days"=>[]],902=>["days"=>[$y=>["n"=>3,"m"=>4400]],"seen_at"=>1]],$n)," | ",pp215500_eile([901],[901=>["days"=>[$n->modify("-3 days")->format("Y-m-d")=>["n"=>2,"m"=>900]]]],$n);$a=array_fill(0,24,0);$b=$a;$a[11]=3;$b[11]=4;$b[19]=9;echo " | ",substr_count(pp1896_cum_svg($a,$b,14,"E"),"prognoos")," ",substr_count(pp1896_cum_svg($a,$b,14,"E",1.0,false),"prognoos")," ",substr_count(pp1896_cum_svg($a,$b,-1,"E",1.0,false),"class=\\"dot\\"");').replace('\u00a0',' ')
q=[x.strip() for x in r.split('|')]
check('yesterday: «≥» when the evening was not read',q[0].startswith('≥ 44'),r);check('yesterday: a pizzeria without orders adds nothing',q[1].startswith('≥ 44'),r);check('yesterday: not read and sold lately = a dash',q[2]=='–',r)
check('no forecast on a holiday: neither line nor words, no dot when nobody read',q[3].split()[0]!='0' and q[3].split()[1:]==['0','0'],r)
# --- bonus
mode=lambda x:open(A+'/mode.txt','w').write(x);mode('ok')
k={};_,h,_=req(k,'');req(k,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'});_,h,_=req(k,'');T=re.search(r'name="pp-wait-csrf" content="([^"]+)"',h).group(1)
def B(**d):
    c,t,_=req(k,'api/bonus-v1843.php',js=d,tok=T)
    try:return c,json.loads(t)
    except Exception:return c,{'raw':t}
B(action='login',password='right-pass');B(action='switch',on=True)
L=PD+'/bonus-operations-65.json';E=dict(action='earn',id='MOCKCUSTOMER1',invoice='MOCK-CLOSED-AMBIG')
mode('bonus-refused');c,j=B(**E);check('a clear «no» gives its reason',j.get('error')!='operation_result_unknown' and not j.get('ok') and 'liiga vana' in json.dumps(j,ensure_ascii=False),(c,j))
check('… and the receipt stays free',len(json.load(open(L))['operations'])==0)
mode('bonus-ambiguous');c,j=B(**E);check('a lost answer is «unknown»',j.get('error')=='operation_result_unknown',(c,j))
mode('ok');os.path.exists(A+'/bonus-ops.json') and os.remove(A+'/bonus-ops.json');c,j=B(**E);check('at once it cannot be repeated',c==409 and j.get('error')=='operation_result_unknown',(c,j))
x=json.load(open(L))
for v in x['operations'].values():v['at']=time.strftime('%Y-%m-%dT%H:%M:%S+00:00',time.gmtime(time.time()-400))
json.dump(x,open(L,'w'));c,j=B(**E);check('after 5 minutes, still unused at the till: allowed',c==200 and j.get('ok'),(c,j))
x=json.load(open(L))
for v in x['operations'].values():v['at']=time.strftime('%Y-%m-%dT%H:%M:%S+00:00',time.gmtime(time.time()-4000))
json.dump(x,open(L,'w'));c,j=B(**E);check('a finished one is never repeated',c==409 and j.get('error')=='operation_already_recorded',(c,j))
rd=lambda f:open(WEB+'/assets/'+f).read()
s=rd('site-v1884.js');check('«KINNI» stays when the site is silent once','st.siteAt' in s and '600000' in s)
s=rd('reel-v1883.js');check('a hidden page or an empty clip is not «Valmis»','visibilitychange' in s and 'Video jäi tühjaks' in s and 'Seda pilti ei saa avada' in s)
for f in [LOC,OWNER,L,A+'/bonus-ops.json']:
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
