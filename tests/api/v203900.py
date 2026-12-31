# 20.39: prints (hours 93, colouring 96, table cards 99), m.php and the folder for a partner (112). Local files only.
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
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","stop-v19320","os-recipes-v19250","os-kaebused-v19530","os-otsus-v201000","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
MENU={'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust'],'l':[],'hh':False,'free':0},{'n':'<b>Bad</b>','c':590,'t':['Juust'],'l':[],'hh':False,'free':0},{'n':'Pool ja pool','c':650,'t':[],'l':[],'hh':True,'free':0}]+[{'n':x,'c':700,'t':['Juust'],'l':[],'hh':False,'free':0} for x in['Margherita','Mafioso','Cananas','Americana','Siciliana','Bolognese','Al Tonno']],
 'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0},{'n':'Saku Originaal õlu','c':350,'t':'','off':0}]}],'combos':[{'n':'Pere','t':['2 pitsat'],'c':2000,'was':2500}],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
def raw(path,data=None,h={}):
    r=urllib.request.Request(BASE+path,data=data,headers=h)
    try:x=op.open(r);return x.status,x.read(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
json.dump({'at':n,'rows':{'47':{'address':'Sõle 31, Tallinn, Estonia','phone':'+37251914888'}}},open(PD+'/owner-video-v1883.json','w'))
json.dump({'at':n,'hours':[{'days':[1,2,3,4,5],'mode':'range','fromHour':10,'toHour':22},{'days':[6],'mode':'range','fromHour':11,'toHour':21},{'days':[7],'mode':'closed'}]},open(PD+'/site-hours-v19320-47.json','w'))
H=PD+'/os-ajad-v203900.json';L=PD+'/os-laud-v203900.json';K=PD+'/os-brandkaust-v203900.json'
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/?v=trykised'+q)[1]
h=page('&osa=ajad&id=47');T=csrf(h)
check('hours: three languages, days joined, closed Sunday',not bad(h) and all(x in h for x in['Lahtiolekuajad','Часы работы','<b>E–R</b>','Пн–Пт · Mon–Fri','10:00–22:00','11:00–21:00','Kinni<small>Закрыто · Closed']),h[-900:])
days=re.findall(r'name="m\[(\d{4}-\d\d-\d\d)\]"',h);check('hours: holidays to fill in, none on the paper yet',len(days)>=3 and 'class="p39"' not in h,days)
def save(**k):
    d={'csrf':T,'action':'tr-ajad','id':47};d.update(k);return req(o,'os/',d)[2].get('Location','')
r=save(**{'m[%s]'%days[0]:'kinni','m[%s]'%days[1]:'lahti','a[%s]'%days[1]:'12:00','b[%s]'%days[1]:'18:00','m[2020-01-01]':'kinni'})
j=json.load(open(H));check('hours: saved, only known days',r.endswith('ok39=1') and j=={'47':{days[0]:'kinni',days[1]:'12:00–18:00'}},(r,j))
h=page('&osa=ajad&id=47');check('hours: on the paper','class="p39"' in h and '12:00–18:00' in h and 'Праздники' in h and ' style="' not in h.split('<main')[1])
check('hours: a missing time is told, not guessed',save(**{'m[%s]'%days[0]:'lahti'}).endswith('ok39=aeg') and json.load(open(H))['47']=={days[0]:'kinni'})
save(**{'m[%s]'%days[0]:'kinni','koik':1});check('hours: for all pizzerias',set(json.load(open(H)))=={'47','65'})
b4=open(H).read();req(o,'os/',{'csrf':'x','action':'tr-ajad','id':47});save(id=999);req({},'os/',{'action':'tr-ajad','id':47});check('hours: no token, unknown pizzeria, no login: nothing changes',open(H).read()==b4)
h=page('&osa=ajad&id=65');check('hours: no hours from the site: says so',not bad(h) and 'ei saanud kodulehelt lugeda' in h and 'data-pp1869-print' not in h)
h=page('&osa=varvi');N={'Salaami':6,'Seen':5,'Oliiv':8,'Paprika':4,'Ananass':5,'Tomat':3,'Basiilik':7}
check('colouring: every thing is drawn as many times as the answers say',not bad(h) and h.count('class="d39"')==sum(N.values()) and ', '.join('%s %d'%x for x in N.items()) in h,h.count('class="d39"'))
check('colouring: always the same drawing',re.search(r'<svg class="vz39".*?</svg>',h).group(0)==re.search(r'<svg class="vz39".*?</svg>',page('&osa=varvi')).group(0))
h=page('&osa=varvi&suurus=vaike&brand=pappa');check('colouring: an empty pizza, Pappa logo','Joonista oma pitsa' in h and 'class="d39"' not in h and 'pappa-logo.jpg' in h)
h=page('&osa=laud&id=47');C=re.search(r'm\.php\?c=(m[a-f0-9]{10})',h).group(1);check('cards: four, one code',not bad(h) and h.count('class="lk39"')==4 and len(json.load(open(L))['c'])==1)
page('&osa=laud&id=47');check('cards: the code stays',list(json.load(open(L))['c'])==[C])
U={'User-Agent':'Mozilla/5.0 (iPhone)','Accept-Language':'ru-RU,ru;q=0.9'}
c,b,hd=raw('m.php?c='+C,h=U);b=b.decode();check('m.php: Russian by the phone, no cookie, not indexed',c==200 and not bad(b) and '<html lang="ru"' in b and 'Пепперони, сыр' in b and not hd.get('Set-Cookie') and 'noindex' in hd['X-Robots-Tag'],b[:300])
check('m.php: small photos, not the big cut-out ones of the screens','menuu-v20500/' in b and 'reklaam-v203700/' not in b)
check('m.php: prices, drinks, no beer, escaped, hours, phone',all(x in b for x in['6,50 €','Pepsi','Напитки','Пн–Пт','5191 4888','&lt;b&gt;Bad']) and 'Originaal' not in b and '<b>Bad' not in b)
check('m.php: allergens only after the owner confirmed','Аллергены:' not in b and 'Об аллергенах спроси' in b)
json.dump({'list':{'aaaaaaa1':{'name':'Pepperoni','brand':'peetri','rows':[{'i':'Juust','g':{}}],'al':['gluteen','piim'],'alok':1},'aaaaaaa2':{'name':'Margherita','brand':'peetri','rows':[{'i':'Juust','g':{}}],'al':['piim']}}},open(php('echo pp19251_file();').strip(),'w'))
e=raw('m.php?l=en&c='+C,h=U)[1].decode();check('m.php: English, confirmed allergens of one pizza','Pepperoni, cheese' in e and e.count('Allergens: gluten, milk')==1 and e.count('Allergens:')==1,e.count('Allergens:'))
d=lambda:sum(json.load(open(L)).get('d',{}).get('47',{}).values())
check('m.php: one opening counted, language switch and robots not',d()==1);raw('m.php?c='+C,h={'User-Agent':'Googlebot'});raw('m.php?eel=1&c='+C,h=U);check('m.php: robot and preview not counted',d()==1)
check('m.php: unknown code 404, no data',raw('m.php?c=m0123456789',h=U)[0]==404 and raw('m.php?c[]=1',h=U)[0]==404 and 'Pepperoni' not in raw('m.php',h=U)[1].decode())
r=php('$m=[];foreach(pp20500_data()["pizzas"] as $p)foreach($p[2] as $x)if(!isset(PP203900_WORD[mb_strtolower(trim($x),"UTF-8")]))$m[]=$x;$h=[];foreach([2026,2027,2030] as $y)foreach(pp201000_holidays($y) as [$n,$_])if(!isset(PP203900_HOLIDAY[$n]))$h[]=$n;echo json_encode([$m,$h]);').strip();check('every topping and holiday has its translation',r=='[[],[]]',r)
# 112
check('folder: off until the owner makes the link',raw('brand.php?k=')[0]==404 and raw('brand.php')[0]==404 and 'Tee link' in req(o,'os/?v=brand')[1])
req(o,'os/',{'csrf':T,'action':'bk-link','on':1});t=json.load(open(K))['t'];c,b,hd=raw('brand.php?k='+t);b=b.decode()
check('folder: logos, colours, photos, no cookie',c==200 and not bad(b) and '#FFD200' in b and b.count('loading="lazy"')>30 and not hd.get('Set-Cookie') and ' style="' not in b)
miss=[x for x in set(re.findall(r'(?:src|href)="(assets/[^"?]+)',b)) if not os.path.exists(WEB+'/'+x)];check('folder: every file is there',not miss,miss)
import zipfile,io
z=zipfile.ZipFile(io.BytesIO(raw('brand.php?zip=1&b=pappa&k='+t)[1]));check('folder: the zip is whole, only this brand',z.testzip() is None and all(x.startswith('pappa-pizza/') for x in z.namelist()) and 'pappa-pizza/loe-mind.txt' in z.namelist() and '#C8102E' in z.read('pappa-pizza/loe-mind.txt').decode())
req(o,'os/',{'csrf':T,'action':'bk-link','on':1});check('folder: a new link kills the old one',raw('brand.php?k='+t)[0]==404 and raw('brand.php?zip=1&k='+t)[0]==404)
req(o,'os/',{'csrf':T,'action':'bk-link','on':''});check('folder: off again',json.load(open(K))['t']=='' and raw('brand.php?k=')[0]==404)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
