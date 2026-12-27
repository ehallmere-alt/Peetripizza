# 20.30: Robinsoni OS «Menüü» — new main tab, bell, «?», one page per product, campaign steps/draft/pieces, allergens, sizes, wall sheet, ingredients.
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
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
bal=lambda h:all(len(re.findall('<'+t+r'\b',h))==h.count('</'+t+'>') for t in('section','details','ul','ol','div','table','tr','form','fieldset','article'))
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ')
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
RF=PD+'/recipes-v19250.json';KF=PD+'/os-kampaaniad-v19950.json'
G=lambda *a:list(a)+['']*(6-len(a))
json.dump({'list':{
 'aaaaaaaa':{'name':'Margherita','brand':'peetri','rows':[{'i':'Juust','g':G('80','150')},{'i':'Tomatikaste','g':G('60','0,1 kg')},{'i':'Basiilik','g':G('3 lehte','5 lehte')}],'bake':'300 C','steps':['Venita'],'photo':'','at':1},
 'bbbbbbbb':{'name':'Tuuni <b>','brand':'peetri','rows':[{'i':'Tuunikala','g':G()},{'i':'Vegan juust','g':G()}],'bake':'','steps':[],'photo':'','at':1}}},open(RF,'w'))
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':40*k,'h':{'12':20*k,'18':30*k},'s':{'k':50*k,'d':0,'h':0},
        'z':{'Margherita':(30 if i<=7 else 10)*k,'Kebab':10*k,'Coca Cola or Pepsi':(20 if pid==47 else 4),'Küüslaugu dip kaste':5*k},'y':{'SÕ|Margherita':10*k,'VÕ|Margherita':2*k,'SÕ|Kebab':3}} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q,j=o:req(j,'os/'+q)[:2]
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["os-v1895","os-v1900","owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","os-hero-v19830","os-periood-v202600","os-partner-v201000","os-tapp-v202800","os-recipes-v19250","os-menu-v19450","os-kodufoto-v20500","os-menuuleht-v203000"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
# (1) menu, bell, old addresses
c,h=page('?v=tooted');nav=cut(h,'<nav class="tabs tabs67"','</nav>');sub=cut(h,'<nav class="sub67"','</nav>')
check('(1) v20.60 five tabs: Täna, Aruanne, Menüü, Reklaam, Pitseeriad',re.findall(r'<span>([^<]+)</span></a>',re.sub(r'<a [^>]*x96.*?</a>','',nav))==['Täna','Aruanne','Menüü','Reklaam','Pitseeriad'] and 't67-tooted" aria-current="page"' in nav,nav)
check('(1) Menüü: Tooted, Retseptid, Hinnad, Omahind with icons',re.findall(r'<span>([^<]+)</span></a>',sub)==['Tooted','Retseptid','Hinnad','Omahind'] and sub.count('<svg')==4 and sub.count('aria-current')==1,sub)
bell=cut(h,'id="h58-bell"','</details>');check('(1) bell always there, opens Kaebused',"kõik vastatud" in bell and 'href="?v=kaebused"' in bell and 'meelespea' in bell and 'class="h58-ico h58-bell"' in bell,bell)
for v,t in (('retseptid','Retseptid'),('retsept&r=aaaaaaaa','Retseptid'),('kampaaniad','Kampaaniad'),('hinnad','Hinnad'),('koduleht&osa=menuu','Hinnad'),('toode&n=Margherita','Tooted')):
    c,h=page('?v='+v);S=cut(h,'<nav class="sub67"','</nav>');check('(1) %s: opens, lit «%s»'%(v,t),c==200 and not bad(h) and bal(h) and re.search(r'aria-current="page"><svg.*?</svg><span>%s<'%t,S),S)
# (5) «?» on every page, three languages, three lines
for v in ('punktid','aruanne','tooted','kohad','tainas','tervis','pitseeriad','frantsiis','brand','menuu','kaebused','kampaaniad','hinnad','retseptid','kuu','aasta','arved','uus','video','esitlus','koht&id=47','fr&s=koolitus'):
    c,h=page('?v='+v);H=cut(h,'id="abi30"','</details>');check('(5) «?» on '+v,c==200 and not bad(h) and H.count('<ol')==3 and H.count('<li>')==9 and 'lang="ru"' in H,H[:200])
# (2)(19) one product
c,h=page('?v=toode&n=Margherita');M=cut(h,'<main','</main>')
check('(2) pieces of 30 days, both pizzerias, link to the recipe','30 päeva</dt><dd>%s tk'%'{:,}'.format((30*8+10*22)*3).replace(',',' ') in M.replace('\u00a0',' ') and 'Kolde Selver' in M and 'Kose' in M and '?v=retsept&amp;r=aaaaaaaa' in M,txt(M)[:400])
check('(19) thirty bars with a tip',M.count('class="t30"')==30 and M.count('data-tip="')>=30)
c,h=page('?v=toode&n='+urllib.parse.quote('<script>x'));check('(2) unknown name: a way back, escaped',c==200 and 'Seda toodet ei leitud' in h and '<script>x' not in h and '?v=tooted' in h)
c,h=page('?v=toode&n[]=1');check('(2) an array in the address does not break',c==200 and not bad(h))
c,h=page('?v=tooted&p=30');check('(2) names on Tooted open the page','href="?v=toode&amp;n=Margherita"' in h and 'n=Coca%20Cola' in page('?v=tooted&p=30&mt=joogid')[1])
# (22) ingredients: 7 finished days, (10+20) SÕ and (2+4) VÕ a day: Juust 30*150+6*80=4980 g, Tomatikaste 30*100+6*60=3360 g
c,h=page('?v=tooted');U=txt(cut(h,'id="kulu30"'))
check('(22) kilos = pizzas by size × grams','Juust 840 ≥ 35 kg' in U and 'Tomatikaste 630 ≥ 24 kg' in U and 'Basiilik 630 –' in U and 'Grammid puuduvad: Kebab' in U and 'arvestatud 252 pitsat 840-st' in U,U)
old22=open(RF).read();r22=json.loads(old22)
r22['list']['aaaaaaaa']['rows']+=[{'i':'Taigen','g':G('90','180')},{'i':'Salaami','g':G('4,5 tk','14 tk')}];r22['list']['cccccccc']={'name':'Kebab','brand':'koik','rows':[{'i':'Mozzarella','g':G('100','200')}],'bake':'','steps':[],'photo':'','at':1,'demo':1}
json.dump(r22,open(RF,'w'));c,h=page('?v=tooted');U=txt(cut(h,'id="kulu30"'))
check('(22) v20.99.6: pieces stay pieces, dough is not counted here, an example recipe gives no kilos',c==200 and not bad(h) and bal(h) and 'Salaami 630 ≥ 3 129 tk' in U and 'Taigen' not in U and 'Mozzarella' not in U and 'Grammid puuduvad: Kebab' in U,U)
r22['list']['aaaaaaaa']['rows']=[{'i':'Juust','g':G('','150')}];json.dump(r22,open(RF,'w'));U=txt(cut(page('?v=tooted')[1],'id="kulu30"'))
check('(22) v20.99.6: grams of one size only are said so','Ühe suuruse grammid puuduvad: Margherita' in U,U);open(RF,'w').write(old22)
# (21)
c,h=page('?v=aruanne&p=30');J=txt(cut(h,'id="joogid30"'));check('(21) drinks and sauces per 100 orders','Kolde Selver 40 10' in J and 'Kose 4 10' in J and 'Keskmine 16 10' in J and 'class="lo30">4<' in h,J)
# (22) size codes, server side; store keeps only clean ones
r=php('require $argv[1]."/auth/os-feed-v1901.php";echo json_encode([pp203000_size("Margherita (large) — Põhi: thin; Lisandid: sibul"),pp203000_size("X (small) — Põhi: thick"),pp203000_size("X (family) — Äär: Cheese; Põhi: thin"),pp203000_size("X (large) — Põhi: gluten free"),pp203000_size("Pepsi")],JSON_UNESCAPED_UNICODE);')
check('(22) size codes',r=='["SÕ","VP","Pere Õ","",""]',r)
r=php('require $argv[1]."/auth/analytics-store-v1901.php";$t=(int)(microtime(true)*1000);$x=pp1901_analytics_apply(99,[["id"=>"live-".str_repeat("a",24),"created"=>$t-60000,"p"=>1,"z"=>["M"=>1],"y"=>["SÕ|M"=>1,"XX|M"=>1,"SÕ|<b>"=>"2"]]]);echo json_encode(end($x["days"])["y"],JSON_UNESCAPED_UNICODE);')
check('(22) store: only known sizes and whole numbers',r=='{"SÕ|M":1}',r)
# (15) allergens
r=php('echo json_encode([pp203000_al_suggest([["i"=>"Tuunikala"],["i"=>"Vegan juust"]]),pp203000_al_suggest([["i"=>"Gluteenivaba põhi"],["i"=>"Kalamata oliivid"],["i"=>"Mozzarella"]]),pp203000_al_suggest([])]);')
check('(15) suggestions: tuna = fish, vegan cheese is not milk, Kalamata is not fish',r=='[["gluteen","kala"],["piim"],[]]',r)
c,h=page('?v=retsept&r=bbbbbbbb&muuda=1');A=cut(h,'id="allergeenid"','</fieldset>');T=csrf(h)
check('(15) form: suggested are ticked, not confirmed',len(re.findall(r'value="\w+" checked',A))==2 and 'name="alok" value="1">' in A,A[:600])
F={'csrf':T,'action':'rc-save','r':'bbbbbbbb','name':'Tuuni <b>','brand':'peetri','al_form':'1','ing[0]':'Tuunikala','g[0][1]':'90','ing[1]':'Vegan juust','dia[0]':'20','dia[1]':'28,5','dia[2]':'999'}
req(o,'os/',{**F,'al[]':['gluteen','kala']});R=lambda:json.load(open(RF))['list']['bbbbbbbb']
c,h=page('?v=retsept&r=bbbbbbbb');check('(15) not confirmed: shown nowhere','class="al30"' not in h and 'alok' not in R() and not bad(h),R())
check('(14) diameters saved, nonsense dropped',json.load(open(PD+'/os-suurused-v203000.json'))['d']=={'0':20,'1':28.5})
req(o,'os/',{**F,'al[]':['gluteen','kala','bogus'],'alok':'1'});c,h=page('?v=retsept&r=bbbbbbbb')
check('(15) confirmed: icons with words',R().get('al')==['gluteen','kala'] and R().get('alok')==1 and 'Kala</span>' in cut(h,'class="al30"','</ul>'),R())
req(o,'os/',{**F,'al[]':['gluteen','kala'],'alok':'1','ing[2]':'Krevetid'});check('(15) a new ingredient with a new allergen takes the confirmation away','alok' not in R() and R()['al']==['gluteen','kala'],R())
req(o,'os/',{k:v for k,v in F.items() if k!='al_form'});check('(15) a save without the block keeps what was there',R()['al']==['gluteen','kala'],R())
# (17)
c,h=page('?v=retsept&r=aaaaaaaa&sein=1');S=cut(h,'class="sein30','</article>');check('(17) wall sheet: grams, oven, steps, print button',c==200 and not bad(h) and bal(h) and '<td>150</td>' in S and '300 C' in S and 'data-pp1869-print' in h and '<th>SÕ</th>' in S,S)
c,h=page('?v=retsept&r=bbbbbbbb&sein=1');check('(17) escaped','Tuuni &lt;b&gt;' in cut(h,'class="sein30','</article>'))
# (12)(8) campaign
c,h=page('?v=kampaaniad&uus=1&mall=louna');check('(12) template fills name, days and hours; four steps',c==200 and not bad(h) and bal(h) and 'value="Lõunapakkumine"' in h and 'name="h1" value="11:00"' in h and len(re.findall(r'name="wd\[\]" value="\d" checked',h))==5 and h.count('st30"><b>')==4,h[:200])
for m in ('kaks','kombo','pere','puha','nope'):
    c,h=page('?v=kampaaniad&uus=1&mall='+m);check('(12) template '+m,c==200 and not bad(h) and 'name="t"' in h)
r=php('echo json_encode(pp203000_mall("puha","2026-12-25"),JSON_UNESCAPED_UNICODE);');check('(12) holiday template: the next holiday','"t":"Teine jõulupüha"' in r and '"to":"2026-12-26"' in r and '"from":"2026-12-25"' in r,r)
K={'csrf':T,'action':'k95','what':'save','k':'','t':'Lõuna','d':'Kõik','p':'7,90','from':D(7),'to':D(1),'grp':'all','tn':'Margherita'}
K2={**K,'wd[]':['1','2','3','4','5'],'h1':'11:00','h2':'15:00','kitchen':'1'}
c,_,hd=req(o,'os/',{**K2,'dr':'1'});kid=re.search(r'k=([a-f0-9]{8})',hd.get('Location') or '').group(1)
tasks=lambda:json.load(open(PD+'/owner-tasks-v1881.json')) if os.path.exists(PD+'/owner-tasks-v1881.json') else {}
check('(8) draft saved, the kitchens get nothing','ok95=draft' in hd['Location'] and 'Kampaania' not in json.dumps(tasks()),hd['Location'])
c,h=page('?v=kampaaniad');check('(8) draft in its own group for the owner','<h3>Mustand</h3>' in h and 'E–R 11–15' in h,txt(cut(h,'<main','</main>'))[:400])
r=php('echo count(pp19950_visible([47,65])),count(pp19950_visible([47,65],true));');check('(8) a draft is not visible to anyone else',r=='01',r)
req(o,'os/',{**K,'k':kid});c,h=page('?v=kampaaniad&k='+kid);P=txt(cut(h,'class="report tk30"','</table>'))
check('(11) pieces before and during, by pizzeria','Kokku 210 630' in P and 'Kose 140 420' in P,P)
r=php('$p=[];foreach([47,65] as $i)$p[$i]=json_decode(file_get_contents(dirname($argv[1]."/x")."/private_data/analytics-days-$i.json"),true);echo json_encode(pp203000_pieces(["tn"=>"Margherita","from"=>$argv[2],"to"=>$argv[3],"ids"=>[47,65]],$p,$argv[4]));',D(7),D(1),D(0))
check('(11) 7 days: 30 instead of 10 a day',json.loads(r)=={'47':[70,210],'65':[140,420]},r)
r=php('echo json_encode(pp203000_pieces(["tn"=>"Margherita","from"=>"2026-12-14","to"=>"2026-12-20","ids"=>[1],"wd"=>[6,7]],[1=>["days"=>["2026-12-19"=>["n"=>1,"z"=>["Margherita"=>4]],"2026-12-12"=>["n"=>1,"z"=>["Margherita"=>1]],"2026-12-15"=>["n"=>1,"z"=>["Margherita"=>9]],"2026-12-08"=>["n"=>1,"z"=>["Margherita"=>9]]]]],"2026-12-25"));')
check('(11) only the weekdays of the offer count',json.loads(r)=={'1':[1,4]},r)
# (10)
c,h=page('?v=kampaaniad&osa=reklaam&k='+kid);check('(10) the picture is made from the campaign (v20.37)','name="hind" maxlength="24" value="7,90 €"' in h and 'value="Lõuna"' in h and bal(h))
c,h=page('?v=plakat&k='+kid+'&paber=a3');check('(10) A3 poster has its own sheet',c==200 and 'os-plakat-a3-v203000.css' in h and 'paber=a3" aria-current="true"' in h)
c,h=page('?v=plakat&k='+kid);check('(10) A4 stays A4','os-plakat-a3-v203000.css' not in h)
c,h=page('?v=tainas');check('new layer last',re.findall(r'assets/(os-[a-z0-9-]+)\.css',h)[-3:]==['os-pitsa-v206400','os-menuu-v206000','os-telefon-v206500'])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
