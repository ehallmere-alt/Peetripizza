# 20.99.9: one place for every thing, no blank pages (owner 27.12). Run after tests/api/setup.sh. Nothing real is contacted.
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
nav=lambda h:h.split('<nav class="tabs tabs67"')[1].split('</nav>')[0]
lit=lambda h:re.findall(r'class="t67 t67-(\w+)([^"]*)" aria-current="page"',nav(h))
summ=lambda h,i:(re.search(r'id="k%d"[^>]*>\s*<summary>(.*?)</summary>'%i,h,re.S) or [0,''])[1]
now=int(time.time())
json.dump({'toppings':{'3':'Jalapeño'},'products':{'12':'Pepsi 0,5l'}},open(PD+'/site-catalog-v1842.json','w'))
R=lambda t,w:{'closed':False,'wait':w,'toppings':t,'products':[],'hours':[],'phone':''}
def site(t=[3]):json.dump({'at':now,'tried':now,'rows':{'47':R(t,20),'65':R([],20)}},open(PD+'/owner-site-v1847.json','w'))
site([])
o=login('omanik-test-123');c,h,_=req(o,'os/?v=uus');T=csrf(h)

# 1. one printed menu
for q,w in(('',"osa=menuu"),('&paber=a3',"osa=suur"),('&b=pappa',"osa=menuu")):
    c,_,hd=req(o,'os/?v=menuu'+q);L=hd.get('Location') or '';check('old menu address%s goes to Trükised'%q,c==302 and 'v=trykised&'+w in L,L)
for v in('retseptid','veel','frantsiis','esitlus'):
    c,x,_=req(o,'os/?v='+v);check(v+': no link to the old menu page',c==200 and not bad(x) and bal(x) and 'v=menuu' not in x)

# 2. pizzerias are added in one place
json.dump({'at':now,'items':[{'id':47,'name':'Kolde','region':'Tallinn'},{'id':9201,'name':'Peetri Test A','region':'Tartu'}]},open(PD+'/pizzeria-list.json','w'))
c,h,_=req(o,'os/?v=uus');check('Uus pitseeria: «Lisa mitu korraga» with the ones not in OS yet',c==200 and not bad(h) and bal(h) and 'Lisa mitu korraga' in h and 'name="ids[]" value="9201"' in h and 'name="ids[]" value="47"' not in h)
c,x,_=req(o,'os/?v=pitseeriad');check('Seaded has no second one','id="lisa"' not in x and 'name="ids[]"' not in x)
c,_,hd=req(o,'os/',{'csrf':csrf(h),'action':'add-many','ids[]':'9201','brand[9201]':'peetri'});check('adding comes back to the same page','?v=uus' in (hd.get('Location') or ''),hd.get('Location'))

# 3. one button for a new campaign, the ready post only in Tee ise
c,h,_=req(o,'os/?v=kampaaniad');check('Kampaaniad: one way to start, no ready post',c==200 and not bad(h) and bal(h) and 'Tee esimene kampaania' not in h and 'id="post28"' not in h and 'uus=1' in h)

# 4. a manager never gets a blank page
req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids[]':['47']});m=login('juhataja-mari-1')
css=open(WEB+'/assets/os-kord-v209990.css').read()
for v in('eksam','ekraanid','kampaaniad&osa=kuupitsa'):
    c,x,_=req(m,'os/?v='+v);k=v.split('&')[0]
    check(v+': a sentence, and the layer that shows it',c==200 and not bad(x) and 'class="empty"' in x and '.v-'+k in css and re.search(r'<body class="[^"]* v-'+k,x) and 'os-kord-v209990.css' in x,x[x.find('<main'):][:300])
c,x,_=req(m,'os/?v=uus');check('Juhataja: cannot add pizzerias','name="ids[]"' not in x)

# 5. 21.0.2: a manager never sees a button that the server refuses (the POST gate in omanik.php sends him to Täna without a word)
src=open(WEB+'/omanik.php').read();gate=src.index("if($post&&!$boss&&$csrfOk&&$mgr!==null)");allowed=src[:gate]
json.dump([{'at':now-3600,'rating':2,'name':'Test','items':[],'n':'12345','id':47}],open(PD+'/ratings-47.json','w'))
def forms(j,v):
    c,x,_=req(j,'os/?v='+v);return c,x,[(re.search(r'name="action" value="([^"]+)"',f) or [0,'?'])[1] for f in x.split('<form')[1:] if re.match(r'[^>]*method="post"',f)]
dead=[]
for v in('punktid','aruanne','aruanne&p=7','tooted','retseptid','hinnad','kampaaniad','kampaaniad&osa=reklaam','trykised','ekraanid','kohad','koht&id=47','tainas','tervis','kaebused','kalender','frantsiis','brand','raamat','eksam','fr&s=koolitus','fr&s=lepingud','kuu','aasta','veel'):
    c,x,F=forms(m,v)
    if bad(x):dead.append((v,'php'))
    for a in F:
        if "'"+a+"'" not in allowed and not a.startswith('kb-') and a!='owner-logout':dead.append((v,a))
check('Juhataja: every form on every page is one the server takes',not dead,dead)
check('Omanik still has the note of a day','name="action" value="daynote"' in req(o,'os/?v=aruanne')[1])
check('the reminders and «Saada kööki» get no csrf from a manager',src.count("$boss?pp_csrf():''")>=4)
os.remove(PD+'/ratings-47.json')

# 6. 21.0.5: the cash register screen
x=req(o,'os/?v=frantsiis')[1];g=x[x.find('class="fgs105"'):]
check('Frantsiis: three groups, each in its own card',g.count('<section><h3 class="fg60">')==3 and bal(x) and 'os-kassa-v210500.css' in x)
k=re.sub(r'/\*.*?\*/','',open(WEB+'/assets/os-kassa-v210500.css').read(),flags=re.S)
check('the layer never touches a phone, except to undo the wrapper',all('min-width:' in m for m in re.findall(r'@media[^{]*',k)[:-1]) and re.findall(r'@media[^{]*',k)[-1]=='@media screen and (max-width:720px)' and 'animation' not in k,re.findall(r'@media[^{]*',k))
# 7. 21.0.8: a tablet and the larger text
t=re.sub(r'/\*.*?\*/','',open(WEB+'/assets/os-tahvel-v210700.css').read(),flags=re.S)
check('the layer stands after os-kassa and before os-retseptifail',x.find('os-kassa-v210500.css')<x.find('os-tahvel-v210700.css')<x.find('os-retseptifail-v209900.css') and x.find('os-tahvel-v210700.css')>0)
check('phone rules of the layer need the larger text',all('.tx1' in l or '.tx2' in l for l in t[t.find('(max-width:760px)'):t.find('(min-width:1020px)')].split('\n')[1:] if l.startswith(' ')) and t.count('{')==t.count('}') and 'animation' not in t)
# 8. 21.0.9: the month report on the first days, long words, one message
r=subprocess.run(['php','-r','require $argv[1]."/auth/owner-v1861.php";require_once $argv[1]."/auth/owner-v1869.php";$L=["2027-01","2026-12","2026-11"];$n=fn($d)=>new DateTimeImmutable($d,new DateTimeZone("Europe/Tallinn"));echo implode(",",[pp1869_month("",$L,$n("2027-01-01 09:00")),pp1869_month("",$L,$n("2027-01-03 23:59")),pp1869_month("",$L,$n("2027-01-04 00:01")),pp1869_month("2027-01",$L,$n("2027-01-01")),pp1869_month("2020-01",$L,$n("2027-01-09")),pp1869_month("",["2027-01"],$n("2027-01-01")),pp1869_month("",["2027-01","2026-10"],$n("2027-01-01"))]);',WEB],capture_output=True,text=True).stdout
check('Kuu aruanne: on the 1st-3rd the month that ended, later and when chosen as asked',r=='2026-12,2026-12,2027-01,2027-01,2027-01,2027-01,2027-01',r)
w=open(WEB+'/assets/os-pikk-v210900.css').read()
check('long words break only when the line has no room; the layer stands before os-retseptifail','main{overflow-wrap:break-word}' in w and w.count('{')==w.count('}') and x.find('os-tahvel-v210700.css')<x.find('os-pikk-v210900.css')<x.find('os-retseptifail-v209900.css'))
check('a message that is already on the screen is not repeated below','if(k&&!once)' in open(WEB+'/assets/os-telefon-v206500.js').read())
# 9. 21.0.13: a new system without a tablet, the morning on the big screen, readable words on green
keep={}
for f in glob.glob(PD+'/heartbeat-*.json')+glob.glob(PD+'/analytics-days-*.json')+glob.glob(PD+'/os-feed*')+glob.glob(PD+'/owner-site-v1847.json'):
    if os.path.isfile(f):keep[f]=open(f,'rb').read();os.remove(f)
json.dump({'at':now,'tried':now,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
x=req(o,'os/')[1];check('nothing started: the header says Offline, the page says what to do',re.search(r'id="os94-live"[^>]*data-st="Offline"',x) and 'bad58' in x and 'pole veel alustanud. <a href="?v=uus">' in x,x[x.find('os94-live'):][:200])
x=req(o,'os/?v=tooted')[1];check('nothing started: no green tick about the website','saab kõike tellida' not in x and 'otsas tooteid pole näha' in x)
import datetime
from zoneinfo import ZoneInfo
y=(datetime.datetime.now(ZoneInfo('Europe/Tallinn')).date()-datetime.timedelta(days=1)).isoformat()
json.dump({'days':{y:{'n':7,'m':9900,'mn':7,'p':9,'h':{'12':7},'z':{'Margherita':9},'s':{'k':7,'h':0,'d':0}}}},open(PD+'/analytics-days-47.json','w'))
x=req(o,'os/?v=ekraan')[1];check('big screen before the first order: yesterday, and it says so','Pitseeriad eile' in x and 'Eile enim tellitud' in x and 'Margherita' in x and not bad(x))
os.remove(PD+'/analytics-days-47.json')
for f,b in keep.items():open(f,'wb').write(b)
check('Online / Offline on the green card of a pizzeria keeps its light colour','.point .state:not(.op29)' in w and ':is(.state' not in w)
# 10. 21.0.15: a Juhataja: no pages he can not fill, nothing twice with one pizzeria, Täna after everything is confirmed
all_=lambda j:re.findall(r'<li><a href="\?v=([^"]+)"',req(j,'os/?v=veel')[1].replace('&amp;','&'))
E={'fr&s=koolitus','fr&s=lepingud','fr&s=partnerid','fr&s=pakkumised','eksam','ekraanid','kampaaniad&osa=kuupitsa'}
view=lambda h:re.search(r'<body class="[^"]* v-(\w+)',h)[1]
x=req(m,'os/')[1];check('Juhataja: Frantsiis first while something waits, empty sections in one line',view(x)=='frantsiis' and 't-koolitus' not in x and 't-brand' in x and 'Veel tühi: Koolitus' in x and not bad(x) and bal(x))
check('pages the owner has not filled are not in his menu, the owner still has them',not E&set(all_(m)) and E<=set(all_(o)) and 'v=ekraanid' not in req(m,'os/?v=trykised')[1].split('class="sub67"')[1].split('</nav>')[0],E&set(all_(m)))
T3=csrf(req(o,'os/?v=pitseeriad')[1])
for act,v in(('bb-ok','brand'),('rc-ok','retseptid')):
    x=req(m,'os/?v='+v)[1]
    if 'value="'+act+'"' in x:req(m,'os/',{'csrf':csrf(x),'action':act})
x=req(m,'os/')[1];check('everything confirmed: Täna first',view(x)=='punktid',view(x))
check('one pizzeria: the class that hides the second sum, only for today',' yk215 t215' in x and ' t215' not in req(m,'os/?v=punktid&g=7')[1] and ' yk215' in req(m,'os/?v=kohad')[1])
req(o,'os/',{'csrf':T3,'action':'mgr-add','name':'Jüri','password':'juhataja-juri-2','mgr_ids[]':['47','65']});m2=login('juhataja-juri-2')
check('two pizzerias or the owner: nothing is hidden','yk215' not in req(m2,'os/?v=punktid')[1].split('<header')[0].split('<body')[1] and 'yk215' not in req(o,'os/?v=punktid')[1].split('<body')[1].split('>')[0])
x=req(m,'os/?v=fr&s=koolitus')[1];check('the address keeps working and promises nothing','Omanik pole siia veel midagi lisanud.' in x and 'varsti' not in x)
# 11. 21.0.16: the dot in the header, no screen = no «Pilt ekraanile», Tervis without the Bolt line
php='require "auth/bootstrap.php";require "auth/os-head-v19590.php";foreach([[0,1],[1,1],[0,0],[1,3],[0,3]] as [$k,$a])echo pp19590_state_text(["ok"=>$k,"all"=>$a]),"|";'
x=__import__('subprocess').run(['php','-r',php],cwd=os.path.dirname(PD.rstrip('/')),capture_output=True,text=True).stdout
check('one pizzeria says Online or Offline, more are counted',x.endswith('Offline|Online|Offline|1/3 online|0/3 online|'),x)
h1,h2=req(m,'os/?v=kampaaniad')[1],req(o,'os/?v=kampaaniad')[1]
check('Pilt ekraanile: not for a Juhataja without a screen','Pilt ekraanile' not in h1 and 'Plakat või menüü' in h1 and 'Pilt ekraanile' in h2)
h1,h2=req(m,'os/?v=tervis')[1],req(o,'os/?v=tervis')[1]
check('Tervis: the lines about the server are for the owner','tv44more' not in h1 and 'tv44more' in h2 and bal(h1) and not bad(h1))
check('Kõik lehed: no line about counting for a Juhataja','OS loeb, milliseid' not in req(m,'os/?v=veel')[1])
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
