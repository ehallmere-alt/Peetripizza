# 20.64: «Helista ja küsi» on Täna, the phone on one pizzeria and in Tervis, a problem card = the problem.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>66,'name'=>'Aardla']];")
now=int(time.time());today=subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout
allday=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}]
row=lambda c:{'wait':20,'closed':c,'hours':allday,'phone':'+372 5555 0047','toppings':[],'products':[]}
SITE=PD+'/owner-site-v1847.json'
json.dump({'at':now,'rows':{'47':row(False),'65':row(False),'66':{**row(False),'phone':''}}},open(SITE,'w'))
for i in (47,65,66):
    json.dump({'t':{'seen':now-(20 if i==47 else 9000),'mode':'live','live_at':now-(20 if i==47 else 9000),'version':'20.64.0'}},open(PD+'/heartbeat-%d.json'%i,'w'))
    json.dump({'days':{today:{'n':5,'m':9000,'mn':5,'p':5,'h':{'12':5}}} if i==47 else {}},open(PD+'/analytics-days-%d.json'%i,'w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
PH=PD+'/os-phones-v1970.json'
row_=lambda h,i:next((x for x in re.findall(r'<article class="point r02.*?</article>',h,re.S) if 'id=%d"'%i in x),'')
TEL='class="tel40 ic40"'
c,h=page('?v=punktid')
check('Täna: the phone stands in every row with a number, open or not',c==200 and not bad(h) and h.count(TEL)==2 and all(TEL in row_(h,i) and 'href="tel:+37255550047"' in row_(h,i) for i in(47,65)) and TEL not in row_(h,66) and 'aria-label="Helista: Kose"' in row_(h,65),h.count(TEL))
c,k=page('?v=kohad&open=66');F='name="phone"';A=lambda i:k.split('id="s70%d"'%i);check('v21.0.70: no phone = the field is on top of the pizzeria, once; with a phone it stays in its Seaded',c==200 and not bad(k) and k.count(F)==3 and A(66)[0].rfind(F)>A(66)[0].rfind('aria-label="Kiirelt') and F not in A(66)[1].split('id="s70')[0] and F in A(47)[1].split('id="s70')[0] and 'ph70"><input' not in k and k.count('class="msg70 tf70"')==3,k.count(F))
t=csrf(k);c,_,l=req(o,'os/',{'csrf':t,'action':'r70','id':'66','what':'phone','phone':'+372 600 1111'});check('v21.0.70: the number from that field is saved','+372 600 1111' in open(PH).read(),l);os.remove(PH)

check('no second list of the same pizzerias','Helista ja küsi' not in h)
json.dump({'66':'+372 600 1234'},open(PH,'w'))
c,h=page('?v=punktid');check('kitchen phone from Seaded wins','href="tel:+3726001234"' in row_(h,66) and h.count(TEL)==3,row_(h,66))
c,h=page('?v=koht&id=66');check('one pizzeria not certain: Helista',c==200 and not bad(h) and h.count('class="tel40"')==1)
c,h=page('?v=koht&id=47');check('one pizzeria open: the same button',c==200 and h.count('class="tel40"')==1)
c,h=page('?v=tervis');card=(re.search(r'<article class="tv44p warn" id="t65">.*?</article>',h,re.S) or [''])[0]
check('Tervis: a problem card has no green lines',c==200 and not bad(h) and '<li class="warn">' in card and '<li class="ok">' not in card and 'class="tel40"' in card,txt(card))
rows={'47':{**row(False),'closed':False}}
json.dump({'at':now-4000,'rows':rows,'tried':now},open(SITE,'w'))
c,h=page('?v=punktid');check('silent site: the phones stay',c==200 and not bad(h) and h.count(TEL)==2 and TEL in row_(h,47) and TEL in row_(h,66) and 'Offline 3 ' in txt(h) and 'Online' not in txt(h))
# 21.0.18: the list is deleted after every change on the site; the number seen last stays
T=PD+'/owner-tel-v211800.json'
subprocess.run(['php','-r','require $argv[1]."/auth/owner-v1847.php";pp211800_tel_keep(["47"=>["phone"=>"+372 5555 0047"],"65"=>["phone"=>"+372 5555 0065"]]);pp211800_tel_keep(["47"=>["phone"=>"+372 5555 0048"],"65"=>["phone"=>""]]);',WEB],check=True)
check('last known phones: a new number wins, an empty one does not erase',json.load(open(T))=={'47':'+372 5555 0048','65':'+372 5555 0065'},open(T).read())
json.dump({'at':0,'rows':{},'tried':int(time.time())},open(SITE,'w'))
c,h=page('?v=punktid');check('no list at all: every phone is still there',c==200 and not bad(h) and h.count(TEL)==3 and 'tel:+37255550065' in row_(h,65),h.count(TEL))
c,h=page('?v=allergeenid&b=pappa');check('page without recipes says so',c==200 and not bad(h) and ('class="none40"' in h or 'al32' in h))
# Trükised: a picture of every sheet
c,h=page('?v=trykised&osa=silt&id=47');k=(re.search(r'<nav class="pk64".*?</nav>',h,re.S) or [''])[0]
im=re.findall(r'<img src="\.\./(assets/trykis-pisi-v204000/[a-z0-9-]+\.webp)" width="(\d+)" height="(\d+)"',k)
check('Trükised: every tile has a picture that exists',c==200 and not bad(h) and k.count('<a ')==len(im)>=13 and all(os.path.isfile(WEB+'/'+f) for f,_,_ in im),(k.count('<a '),len(im)))
check('the chosen one is marked and has its name below','osa=silt&amp;id=47#valik64" aria-current="page"' in k and k.count('aria-current')==1 and 'id="valik64">Uksesilt</h3>' in h,k[:600])
check('no inline style in the tiles','style=' not in k)
PHP=subprocess.run(['php','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","owner-video-v1883","os-kampaania-v19950","os-trykis-v203400"] as $f)require_once "'+WEB+'/auth/$f.php";echo pp204000_pic("pappa","menuu"),"|",pp204000_pic("pappa","boonus"),"|",pp204000_pic("peetri","uuslehtx"),"|",pp204000_pic("peetri","../x");'],capture_output=True,text=True).stdout.split('|')
check('Pappa has its own pictures; bonuses are Peetri; a new kind gets a plain sheet','pappa-menuu.webp' in PHP[0] and 'peetri-boonus.webp' in PHP[1] and PHP[2].startswith('<svg') and PHP[3].startswith('<svg'),PHP)
c,h=page('?v=trykised&osa=tellimus');check('order page: the same pictures',c==200 and not bad(h) and h.count('class="im64"><img')>=9,h.count('im64'))
for f in [SITE,LOC,OWNER,PH,T]+[PD+'/heartbeat-%d.json'%i for i in(47,65,66)]+[PD+'/analytics-days-%d.json'%i for i in(47,65,66)]:
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
