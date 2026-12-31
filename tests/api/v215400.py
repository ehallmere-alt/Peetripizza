# 21.0.54: what a wrong field, an old page or a failed save must not lose; the next open day; the order page without an SMS. Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
from datetime import date,timedelta
o=login('omanik-test-123');c,h,_=req(o,'os/?v=punktid');T=csrf(h)
P=lambda **d:L(req(o,'os/',{'csrf':T,**d})[2])
def php(code,*a):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";$_SERVER["HTTPS"]="on";date_default_timezone_set("Europe/Tallinn");chdir($argv[1]);require_once "auth/bootstrap.php";'+code,WEB,*a],capture_output=True,text=True);return p.stdout+p.stderr
J=lambda f:json.load(open(PD+'/'+f)) if os.path.exists(PD+'/'+f) else {}
W=lambda f,x:json.dump(x,open(PD+'/'+f,'w'))
t=date.today();d=lambda n:(t+timedelta(days=n)).isoformat();page=lambda l:req(o,'os/'+l.split('#')[0].replace('./',''))[1]
ALL='foreach(["pizzeria-list-v1815","owner-v1847","owner-v1861","owner-more-v1881","owner-video-v1883","stop-v19320","qr-v1865","notify-v1875","os-menu-v19450","os-recipes-v19250","os-kodufoto-v20500","os-partner-v201000","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000","os-retsept-v203000"] as $f)require_once "auth/$f.php";'
# --- diameters
dia=lambda *v:php(ALL+'$d=[];foreach(array_slice($argv,2) as $i=>$x)$d[$i]=$x;pp203000_dia_save(["dia"=>$d]);echo json_encode((object)pp203000_dia());',*v)
sz=int(php(ALL+'echo count(PP19251_SIZES);'))
r=dia(*['30']*sz);check('diameters are saved',r.count('30')==sz,r)
r=json.loads(dia('3','',*['30,5']*(sz-2)));check('a wrong diameter keeps the old one, an empty field takes it away',r.get('0')==30 and '1' not in r and r['2']==30.5,r)
# --- orders for a print shop
O='os-tellimus-v205300.json';W(O,{'aaaaaaaa':{'at':int(time.time()),'got':0,'r':[{'o':'menuu','s':'A4','c':{'47':4}}]}})
P(action='tl53b',id='aaaaaaaa',what='kohal');g=J(O)['aaaaaaaa']['got'];h=req(o,'os/?v=trykised&osa=tellimus')[1]
check('an order that came: taking it back and deleting are under «Muuda»',g>0 and re.search(r'<summary>Muuda</summary>.*?Pole saabunud.*?Kustuta tellimus',h,re.S) and bal(h) and not bad(h))
P(action='tl53b',id='aaaaaaaa',what='tagasi');check('«Pole saabunud» takes it back',J(O)['aaaaaaaa']['got']==0)
# --- campaign: a price looked at on an old page
P(action='k95',t='Test',d='Suur pitsa',p='9,90',**{'from':d(1),'to':d(8),'grp':'valitud','ids[]':'47'});k=list(J('os-kampaaniad-v19950.json')['k'])[0]
h=page(P(action='vl53',k=k,what='hind',s='0'*16));check('an old price tick: said, not «Salvestatud»','Hind muutus vahepeal' in h and 'role="status">Salvestatud.' not in h and not bad(h))
s=re.search(r'name="s" value="(\w{16})"',h)[1];h=page(P(action='vl53',k=k,what='hind',s=s));check('the right one holds','role="status">Salvestatud.' in h and 'Hind muutus vahepeal' not in h and 'Sinu vaadatud' in h)
# --- a wrong field keeps the old value
TK='os-teekond-v204400.json';P(action='tk43',what='new',n='Mari',e='a@b.ee');p=list(J(TK)['p'])[0];P(action='tk43',what='date',p=p,d=d(5));l=P(action='tk43',what='date',p=p,d='2027-02-31')
h=page(P(action='tk43',what='edit',p=p,n='Mari M',e='a@@b'));r=J(TK)['p'][p];check('teekond: wrong date and e-mail change nothing, it is said',r['e']=='a@b.ee' and r['n']=='Mari M' and r['d']==d(5) and 'ok43=viga' in l and 'seda ei muudetud' in h,(r,l))
P(action='tk43',what='date',p=p,d='');check('an empty date takes it away',J(TK)['p'][p]['d']=='')
VT='os-votjad-v205900.json';P(action='fk59',what='new',n='OÜ Näidis',e='c@d.ee',**{'pids[]':'47'});f=list(J(VT)['v'])[0];l=P(action='fk59',what='edit',f=f,n='OÜ Näidis',e='c@@d',**{'pids[]':'47'});check('partner: the old e-mail stays',J(VT)['v'][f]['e']=='c@d.ee' and 'ok59=mail' in l,(J(VT),l))
AV='os-avamised-v19950.json';av=lambda w,**x:php(ALL+'require_once "auth/os-avamine-v19950.php";parse_str($argv[2],$p);echo pp19951_post($p);',urllib.parse.urlencode({'what':w,**x}))
av('new',n='Narva',open=d(20));a=list(J(AV)['a'])[0];l=av('edit',a=a,n='Narva',open='32.13');check('opening day: the old one stays, it is said',J(AV)['a'][a]['open']==d(20) and l.endswith('ok95=kuup'),(J(AV),l))
# --- photos go after the record
php('mkdir("private_data/tmp54");');B='os-raamat-v204400.json'
bk=lambda pre,post:php(ALL+'foreach(["os-franchise-v19280","os-raamat-v204400"] as $f)require_once "auth/$f.php";$f=ppfr_book_photo("valimus");@mkdir(dirname($f),0700,true);file_put_contents($f,"x");'+pre+'echo ppfr_book_post(["valimus_del"=>"1"],[]),is_file($f)?" jaab":" laks";'+post)
r=bk('$g=pp1881m_file(PPFR_BOOK);@unlink($g);mkdir($g);','rmdir($g);');check('book not saved: the photo stays','ok43=0' in r and r.endswith('jaab'),r)
r=bk('','');check('book saved: the photo is gone','ok43=1' in r and r.endswith('laks'),r)
# --- complaints without an order number
kb=php(ALL+'foreach(["os-kaebused-v19530","os-read-v201300"] as $f)require_once "auth/$f.php";foreach([1798700000,1798800000] as $a)echo pp201300_kb_text(["pid"=>47,"ord"=>"","cat"=>"","at"=>$a]),"|";echo pp201300_kb_text(["pid"=>47,"ord"=>"261-7","cat"=>"","at"=>1798800000]);').split('|')
check('two complaints without a number are two questions',kb[0]!=kb[1] and re.match(r'Kaebus \d+\.\d+: ',kb[0]) and kb[2].startswith('Kaebus, tellimus 261-7: '),kb)
# --- the page behind the SMS
mk=lambda n:php('require_once "auth/owner-v1847.php";require_once "auth/owner-more-v1881.php";require_once "auth/notify-v1875.php";echo pp1929_make_link(47,"live-".str_repeat("a",24),"260-1",time()+900,"",$argv[2]==="1");',n)
W('live-index-47.json',{'orders':{'live-'+'a'*24:{'status':'active','seen':int(time.time())}}})
st=lambda n:json.loads(req({},'api/track-status.php?t='+mk(n).split('t=')[1])[1]);a,b=st('1'),st('0');check('the page promises an SMS only when one will come',a.get('tell') is True and b.get('tell') is False,(a,b))
# --- shopping list after a holiday, pages and words
Y=lambda f:open(WEB+'/'+f).read()
check('«Seaded → Printer» names the button that is there',all('köögi printer' not in x for x in re.findall(r"'p3'=>'[^']*'",Y('seadistus.php'))) and Y('seadistus.php').count('On köögi arvuti')==3 and '<span>On köögi arvuti</span>' in Y('assets/settings-v1846.js'))
check('numbers of the manager: the way through Seaded',Y('raske.php').count('☰ → Seaded → Halduskeskus')==3)
h=req({},'tahvel.php?k=x')[1];check('a dead QR code is explained in three languages','lang="ru"' in h and 'lang="en"' in h and not bad(h))
h=req({},'k.php?c=zz')[1];check('an unknown sticker shows both sites','https://peetripizza.ee' in h and 'https://pappapizza.ee' in h)
PV='require_once "auth/owner-v1847.php";foreach(["owner-v1861","owner-more-v1881","stop-v19320","os-kampaania-v19950","os-praegu-v205800","os-menuuleht-v203000"] as $f)require_once "auth/$f.php";'
w=[php(PV+'echo strip_tags(pp205800_strip(["open"=>false,"at"=>"11:00","day"=>(int)$argv[2],"wd"=>7,"wait"=>null,"hol"=>false],$argv[3]));',str(n),l) for n,l in ((0,'et'),(1,'et'),(3,'et'),(3,'ru'),(3,'en'))]
check('the next open day in words',w==['Kinni, avame kell 11:00','Kinni, avame homme kell 11:00','Kinni, avame P kell 11:00','Закрыто, откроемся в вс в 11:00','Closed, we open on Sun at 11:00'],w)
bads=[v for v in ('grammid&b=lisandid','kontroll','ost','retseptid','teekond','votjad','uus','raamat','frantsiis','kalender','raske','trykised','pitseeriad') for h in [req(o,'os/?v='+v)[1]] if bad(h) or not bal(h) or '</html>' not in h]
check('the pages are whole',not bads,bads)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
