# 20.96: Koduleht and Pitseeriad are one page, more tabs on the computer (owner 27.12). Run after tests/api/setup.sh. Nothing real is contacted.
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
o=login('omanik-test-123');c,h,_=req(o,'os/?v=kohad');T=csrf(h)

# 1. the menu
check('the page is whole',c==200 and not bad(h) and bal(h),h[:300])
N=nav(h);check('top menu: five for everybody + four only for the computer',re.findall(r'<span>([^<]+)</span>',N)==['Täna','Aruanne','Menüü','Reklaam','Pitseeriad','Koduleht','Tainas ja ost','Frantsiis','Kaebused','Kalender'] and N.count(' x96')==5 and N.count(' w96')==2,N)
check('every tab has an icon',N.count('<svg')==10,N)
check('Pitseeriad: one lit tab, sub-tabs with Koduleht (v21.0.33)',lit(h)==[('kohad','')] and re.findall(r'<span>([^<]+)</span></a>',h.split('<nav class="sub67"')[1].split('</nav>')[0])==['Pitseeriad','Koduleht','Tainas ja ost','Frantsiis'],lit(h))
for v,w in(('tainas',[('kohad',' up96'),('tainas',' x96')]),('arved',[('kohad',' up96'),('frantsiis',' x96')]),('brand',[('kohad',' up96'),('frantsiis',' x96')]),('kaebused',[('punktid',' up96 upw96'),('kaebused',' x96 w96')]),('kalender',[('punktid',' up96 upw96 upw213'),('kalender',' x96 w96 w213')]),('punktid',[('punktid','')]),('tervis',[('kohad','')])):
    c,x,_=req(o,'os/?v='+v);check('%s lights the right tab on both screens'%v,c==200 and not bad(x) and lit(x)==w,lit(x))
c,x,_=req(o,'os/?v=koduleht');check('v21.0.33: Koduleht is a page of its own again',c==200 and not bad(x) and bal(x) and '<h1>Koduleht</h1>' in x and lit(x)==[('kohad',' up96'),('koduleht',' x96')],lit(x))
check('«Kõik lehed» has Koduleht','v=koduleht"' in req(o,'os/?v=veel')[1])

# 2. the row
site();c,h,_=req(o,'os/?v=kohad');check('row: how many products are otsas, nothing when all is on sale','1 otsas' in summ(h,47) and 'otsas' not in summ(h,65),(summ(h,47),summ(h,65)))
check('inside: names and who sends','Otsas: Jalapeño' in h and 'Kõik müügil' in h and h.count('class="ks96"')==2)
req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':'ossend','on':'1','back':'kohad'});site();c,h,_=req(o,'os/?v=kohad')
check('«OS: parool puudub» is seen without opening the row','OS: parool puudub' in summ(h,65) and 'OS: parool' not in summ(h,47),summ(h,65))

# 3. many at once
c,h,_=req(o,'os/?v=koduleht');M=h[h.find('id="mitu96"'):];M=M[:M.find('</section>')]
check('closed folds on the page Koduleht','<details class="mt96 mk86" id="kinni86">' in M and '<details class="mt96 ot86" id="otsas86">' in M and 'class="k93grid' not in h and 'name="sure" value="1" required' in M,M[:300])
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'otsas','item':'','grp':'all'});L=hd.get('Location') or '';check('an action comes back to this page','./?v=koduleht&ok86=noitem#mitu96' in L,L)
c,h,_=req(o,'os/'+L[2:].split('#')[0]);check('its fold is open, the message is on top','id="otsas86" open>' in h and 'id="kinni86">' in h and 'Vali toode.' in h and h.find('msg86')<h.find('mitu96'))
c,h,_=req(o,'os/?v=koduleht&ok86=close&n=2&s=1');check('KINNI: the other fold, how many were left out','id="kinni86" open>' in h and 'Kinni: 2 pitseeriat. 1 jäi vahele' in h)
check('v20.99.8: partly sent is not a failure',' class="msg86 ok"' in h)
c,h,_=req(o,'os/?v=koduleht&ok86[]=x');check('a strange address does no harm',c==200 and not bad(h) and 'msg86' not in h)

# owner 27.12 «Окошко 3 kaebust … уберем»
c,_,_=req(o,'os/',{'csrf':T,'action':'kb-demo-add'});c,h,_=req(o,'os/?v=punktid');check('Täna: no box about complaints, examples are not counted in the bell',c==200 and not bad(h) and 'kb47tana' not in h and 'vastust' not in h.split('<main')[1] and 'ootab vastust' not in h.split('<main')[0],re.findall('.{60}vastust',h))

# 4. a Juhataja: rows only
req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['47']})
m=login('juhataja-mari-1');site();c,h,_=req(m,'os/?v=koduleht')
check('Juhataja: own row with otsas, no buttons for many',c==200 and not bad(h) and bal(h) and '1 otsas' in summ(h,47) and 'id="k65"' not in h and 'mitu96' not in h and 'value="r86"' not in h)
# 5. owner 27.12 «или онлайн или оффлайн»: two words, the reason, and what brings a pizzeria back
ALL=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}]
json.dump({'at':now,'tried':now,'rows':{i:{**R([],20),'hours':ALL} for i in('47','65')}},open(PD+'/owner-site-v1847.json','w'))
os.makedirs(PD+'/os-feed',exist_ok=True)
def feed(i,r):json.dump(r,open(PD+'/os-feed/%d.json'%i,'w'))
def why():
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["os-feed-v1901","os-lahti-v202900","os-pass-v19750"] as $f)require_once $argv[1]."/auth/$f.php";$s=pp209600_unseen(65);echo $s["t"],empty($s["fix"])?"":" !";',WEB],capture_output=True,text=True);return r.stdout+r.stderr
PW=PD+'/os-pass-v19750.json'
if os.path.exists(PW):os.remove(PW)
feed(65,{});w=[why()];feed(65,{'t':'x'*20,'dead':now,'try':now});w+=[why()];feed(65,{'t':'x'*20,'try':now});w+=[why()]
json.dump({'65':{'p':'x','saved':now}},open(PW,'w'));w+=[why()];feed(65,{'t':'x'*20,'dead':now,'try':now});w+=[why()];json.dump({'65':{'p':'x','bad':now}},open(PW,'w'));w+=[why()];os.remove(PW)
check('the reason: no password, expired, no answer, saved but silent, wrong',w==['Tahvel väljas, parool puudub !','Tahvel väljas, sisselogimine aegunud !','Tahvel väljas, koduleht ei vasta','Tahvel väljas, koduleht ei vasta','Tahvel väljas, OS logib sisse','Tahvel väljas, parool on vale !'],w)
feed(65,{'t':'x'*20,'dead':now,'try':now});c,h,_=req(o,'os/?v=kohad');check('Pitseeriad: Offline with the reason','>Offline</b><small>Tahvel väljas, sisselogimine aegunud' in summ(h,65),summ(h,65))
c,h,_=req(o,'os/?v=koht&id=65');check('page of the pizzeria: the same words','<b>Offline</b> <span>Tahvel väljas, sisselogimine aegunud' in h)
c,h,_=req(o,'os/?v=kaart');check('map: two words',c==200 and not bad(h) and 'info puudub' not in h and 'p43-m' not in h)
os.remove(PD+'/os-feed/65.json')
src=open(WEB+'/auth/os-uksleht-v209600.php',encoding='utf-8').read();check('no style attribute in the new code',' style=' not in src)
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
