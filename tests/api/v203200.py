# 20.32: Robinsoni OS — allergens on one page (37), grams of all pizzas (38), shopping list (39), grams of toppings for the kitchen (40),
# ratings of a product (41), check of the switches (42). Local files only. Run after tests/api/setup.sh.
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
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
bal=lambda h:all(len(re.findall('<'+t+r'\b',h))==h.count('</'+t+'>') for t in('section','details','ul','ol','div','table','tr','form','fieldset','article'))
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ')
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
RF=PD+'/recipes-v19250.json';KF=PD+'/os-kampaaniad-v19950.json'
G=lambda *a:list(a)+['']*(6-len(a))
R=lambda n,b,rows,**k:dict(name=n,brand=b,rows=[{'i':i,'g':G(*g)} for i,g in rows],bake='',steps=[],photo='',at=1,**k)
def seed():json.dump({'list':{
 '11111111':R('Margherita','peetri',[('Juust',['80','150']),('Kaste',['60','0,1 kg'])]),
 'aaaaaaa2':R('Kebab','peetri',[('Kebab',[]),('Juust',[]),('Kaste',[])]),
 'aaaaaaa3':R('Proteiini Pizza','peetri',[('Juust',[]),('Peekon',[])]),
 'aaaaaaa4':R('UUS! <b>','peetri',[('Makra',[])]),
 'aaaaaaa5':R('Kebab','pappa',[('Kebab',[]),('Juust',[])]),
 'aaaaaaa6':R('Vegan Pizza','peetri',[('Vegan juust',[])],al=['gluteen'],alok=1)}},open(RF,'w'))
seed();rec=lambda:json.load(open(RF))['list']
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':20*k,'h':{'12':20*k},'s':{'k':50*k,'d':0,'h':0},'z':{'Margherita':12*k,'Kebab':3},'x':{'+ Pepperoni':9,'+ Jalapeno':2,'− Sibul':4},
        'y':{'SÕ|Margherita':10*k,'VÕ|Margherita':2*k,'SÕ|Kebab':3}} for i in range(0,20)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
for v in('grammid','allergeenid','ost','kontroll'):
    c0,h0,_=req({},'os/?v='+v);check('no login: %s shows nothing'%v,'pz32' not in h0 and 'alf32' not in h0 and 'ost32' not in h0 and 'ko32p' not in h0)
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q,j=o:req(j,'os/'+q)[:2]
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["os-v1895","os-v1900","owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","os-hero-v19830","os-periood-v202600","os-partner-v201000","os-tapp-v202800","os-recipes-v19250","os-menu-v19450","os-kodufoto-v20500","os-menuuleht-v203000"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
for v in('grammid','grammid&b=pappa','grammid&b=lisandid','grammid&b[]=x&ok[]=1','allergeenid','allergeenid&b=pappa','ost','ost&id=47&varu=20','ost&id[]=1&varu[]=2','kontroll','retseptid','tooted','toode&n=Margherita','pitseeriad&sec=lulitid'):
    c,h=page('?v='+v);H='';check('%s: opens, whole'%v,c==200 and not bad(h) and bal(h) and 'style="' not in cut(h,'<main','</main>')  and 'abi30' not in h,(c,H[:80]))
# (37)
pdf=json.loads(php('echo json_encode(array_map("pp203200_abc",PP203200_PDF));'))
check('(37) table of the site: 27 pizzas, gluten and milk in all, fish in 4, soy in 10',len(pdf)==27 and all('gluteen' in x and 'piim' in x for x in pdf.values()) and sorted(k for k,x in pdf.items() if 'kala' in x)==['al tonno','fitlap pizza tuunikalaga','frutti di mare','peopizza'] and sum('soja' in x for x in pdf.values())==10,[k for k,x in pdf.items() if 'soja' in x])
c,h=page('?v=allergeenid');li={re.search('<b>(.*?)</b>',x).group(1):txt(x) for x in cut(h,'class="alf32"','</form>').split('<li')[1:]}
check('(37) pre-filled, nothing confirmed for the owner',h.count('name="ok[')==5 and len(re.findall(r'name="ok\[\w+\]" value="1" checked',h))==1 and '4 / 5 kinnitamata' in txt(h))
check('(37) where the table and the ingredients differ it asks','sinep' in li['Proteiini Pizza'] and 'viitavad' in li['Proteiini Pizza'] and 'Kodulehe tabelis pole' in h and 'viitavad' not in li['Kebab'],li)
check('(37) not shown anywhere yet','Gluteen' not in txt(page('?v=retsept&r=11111111')[1]))
t=csrf(h);ids=re.search(r'name="ids" value="([^"]+)"',h).group(1)
c,h,hd=req(o,'os/',{'csrf':t,'action':'al-save','b':'peetri','ids':ids,'al[11111111][]':['gluteen','piim'],'ok[11111111]':'1','al[aaaaaaa2][]':['gluteen','piim','soja'],'al[aaaaaaa3][]':['gluteen','x'],'al[aaaaaaa4][]':[],'al[aaaaaaa6][]':['gluteen'],'ok[aaaaaaa6]':'1'})
L=rec();check('(37) saved: confirmed, untouched suggestion not written, changed one kept unconfirmed',c==303 and 'ok=1' in hd['Location'] and L['11111111']['al']==['gluteen','piim'] and L['11111111']['alok']==1 and 'al' not in L['aaaaaaa2'] and L['aaaaaaa3']['al']==['gluteen'] and 'alok' not in L['aaaaaaa3'] and L['aaaaaaa6']['alok']==1 and 'al' not in L['aaaaaaa5'],L)
check('(37) grams and names untouched',L['11111111']['rows']==[{'i':'Juust','g':G('80','150')},{'i':'Kaste','g':G('60','0,1 kg')}])
check('(37) shown after «Õige»','Gluteen' in txt(page('?v=retsept&r=11111111')[1]))
check('(37) recipe form starts from the same ticks',re.search(r'value="soja" checked',page('?v=retsept&r=aaaaaaa2&muuda=1')[1]))
# (38)
c,h=page('?v=grammid');check('(38) all pizzas of the brand, how many are left',h.count('class="pz32"')==5 and '4 / 5 pitsat täitmata' in txt(h) and h.count('data-full>')==1,txt(h)[:300])
check('(38) cells are not form fields',not re.search(r'<input[^>]*data-s=[^>]*name=',h))
save=lambda b,c_,**k:req(o,'os/',dict({'csrf':t,'action':'g-save','b':b,'c':c_ if isinstance(c_,str) else json.dumps(c_)},**k))[2]['Location']
u=save('peetri',[['aaaaaaa2','Juust',1,'160'],['aaaaaaa2','Tainas',1,'250'],['11111111','juust',0,'85'],['aaaaaaa6','Makra',0,'30'],['zzzzzzzz','Juust',0,'1'],['aaaaaaa2','Juust',9,'1'],['aaaaaaa2','Juust','1','1'],'x',['aaaaaaa3','Sool',0,'']],**{'dia[0]':'30','dia[1]':'40'})
L=rec();check('(38) only the changed cells, bad ones skipped',u.endswith('ok=4') and L['aaaaaaa2']['rows']==[{'i':'Kebab','g':G()},{'i':'Juust','g':G('','160')},{'i':'Kaste','g':G()},{'i':'Tainas','g':G('','250')}] and L['11111111']['rows'][0]['g']==G('85','150') and len(L['aaaaaaa3']['rows'])==2,(u,L))
check('(38) confirmation stays, but not when a new ingredient brings an allergen',L['11111111'].get('alok')==1 and 'alok' not in L['aaaaaaa6'],L['aaaaaaa6'])
check('(38) diameters saved',json.load(open(PD+'/os-suurused-v203000.json'))['d']=={'0':30,'1':40})
b4=open(RF).read();check('(38) broken data: refused, nothing changed',save('peetri','{').endswith('ok=-1') and open(RF).read()==b4)
c,_,_=req(o,'os/',{'csrf':'bad','action':'g-save','b':'peetri','c':'[["11111111","Juust",0,"1"]]'});check('(38) no CSRF: nothing changed',open(RF).read()==b4)
# (40)
c,h=page('?v=grammid&b=lisandid');top=cut(h,'Enim tellitud','</fieldset>');check('(40) most ordered toppings first, removed ones not there',re.findall(r'class="nm32" value="([^"]+)"',top)==['Pepperoni','Jalapeno'] and 'Sibul' not in top,re.findall(r'class="nm32" value="([^"]+)"',top))
u=save('lisandid',[['','Pepperoni',0,'20'],['','Pepperoni',1,'30'],['','',0,'5']]);X=json.load(open(PD+'/os-lisandid-v203200.json'))
check('(40) topping grams saved apart from recipes',u.endswith('b=lisandid&ok=2') and X=={'l':{'Pepperoni':G('20','30')}},X)
k={};c,h,_=req(k,'');req(k,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'});c,b,_=req(k,'api/retseptid-v203100.php');j=json.loads(b)
check('(40) kitchen gets them',c==200 and j['extra']=={'pepperoni':G('20','30')} and j['sizes'][1]=='SÕ',b[:200])
# (39): 7 days × (10+20) SÕ + (2+4) VÕ Margherita, Kebab SÕ 2×3: cheese 150·30+85·6+160·6 = 5970 g a day
c,h=page('?v=ost&varu=0');x=txt(cut(h,'<section class="panel wide ost32"'));check('(39) kilos of a week, rounded up',"Juust 41,8 kg" in x and 'Kõik pitseeriad, üks nädal' in x,x[:400])
c,h=page('?v=ost&id=47&varu=10');x=txt(cut(h,'<section class="panel wide ost32"'));check('(39) one pizzeria with 10% spare: (1500+170+480)·7·1,1','Juust 16,6 kg' in x and 'Kolde Selver, üks nädal' in x,x[:400])
check('(39) says what is not counted','Nimekiri pole täielik: arvestatud 105 pitsat 140-st' in x,x)
check('(39) v21.0.67: Ostunimekiri stands with the rest we buy, not under Tooted','href="?v=ost"' in page('?v=tainas')[1] and 'href="?v=ost"' not in page('?v=tooted')[1])
seed2=rec();[r.update(rows=[{'i':w['i'],'g':G()} for w in r['rows']]) for r in seed2.values()];b4=open(RF).read();json.dump({'list':seed2},open(RF,'w'));c,h=page('?v=ost');check('(39) without grams: says so and leads there','Need on veel lisamata' in txt(h) and 'href="?v=grammid"' in h);open(RF,'w').write(b4)
# (41)
out=php('$o=["id"=>"live-".str_repeat("a",24),"created"=>time()*1000,"number"=>"1","customerName"=>"Mari Maasikas","customerPhone"=>"+3725551234","rating"=>["taste"=>4,"service"=>5],"ratingText"=>"Hea <b>","items"=>[["Margherita (large) — Põhi: thin; Lisandid: Oliivid",1],["Coca Cola 0,5 l",2],["Margherita (small)",1]]];pp1861_ratings_capture(47,[$o]);echo json_encode(array_values(pp1861_ratings(47)));')
r=json.loads(out)[0];check('(41) the rating keeps product names, still nothing about the customer but the first name',r['i']==['Margherita','Coca Cola 0,5 l'] and r['w']=='Mari' and '5551234' not in out and 'Maasikas' not in out,out)
c,h=page('?v=toode&n=Margherita');x=txt(cut(h,'id="hinded32"'));check('(41) on the product page: average, text, other products of the order','Maitse 4,0' in x and 'Hea &lt;b&gt;' in x and 'tellimuses oli ka Coca Cola' in x and 'Alla 10 hinde' in x,x)
check('(41) another product has none','pole veel hinnatud' in txt(page('?v=toode&n=Kebab')[1]))
# (42)
sw=lambda **k:json.dump(k,open(PD+'/official-switch-v1843-47.json','w'));sw(status=True,otsas=True)
c,h=page('?v=kontroll');x=txt(cut(h,'<section class="panel wide ko32p"'));check('(42) known facts only: 2 of 10',"2 / 10 kontrollitud" in x and x.count('7.12.2026, Kolde Selver')==2 and 'Kontrollimata 8' in x and 'Kontrollitud 2' in x,x[:300])
check('(42) every switch of the OS is there',php('require_once $argv[1]."/auth/os-log-v19100.php";echo json_encode(array_diff(array_keys(PP19100_SW),array_keys(PP203200_TEST)));')=='[]')
K=lambda **k:req(o,'os/',dict({'csrf':t,'action':'k-save'},**k))[2]['Location']
check('(42) a switch that is off can not be ticked',K(what='wolt',id='47').endswith('ok=0') and K(what='zzz',id='47').endswith('ok=0') and K(what='otsas',id='99').endswith('ok=0'))
check('(42) tick and take back',K(what='otsas',id='47').endswith('ok=1') and '3 / 10' in txt(page('?v=kontroll')[1]) and K(what='wait',undo='1').endswith('ok=1') and '2 / 10' in txt(page('?v=kontroll')[1]))
check('(42) the page switches nothing',json.load(open(PD+'/official-switch-v1843-47.json'))=={'status':True,'otsas':True})
check('new types of data are listed in Seaded → Andmed','lisandite grammid' in php('require_once $argv[1]."/auth/security-v19710.php";echo json_encode(pp19710_data_rows(),JSON_UNESCAPED_UNICODE);'))
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
