# 20.49: Meie top 3 on paper and on a screen (159), Aitäh! (162), recipes on A3 (165). Local files only.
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
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-partner-v201000","os-aasta-v201100","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time());T=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2))).date()
menu=lambda *N:json.dump({'at':n,'d':{'pizzas':[{'n':x,'c':700,'t':['Juust'],'l':[],'hh':False,'free':0} for x in N],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'))
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));menu('Margherita','Mafioso','Pepperoni','Americana','Uus asi')
def days(z,a=1,b=80,p=30,i=47):json.dump({'days':{str(T-datetime.timedelta(d)):{'n':20,'m':40000,'p':p,'z':z(T-datetime.timedelta(d)) if callable(z) else z} for d in range(a,b)}},open(PD+'/analytics-days-%d.json'%i,'w'))
top=lambda now:php('$T=pp204900_top3(47,"peetri",pp203800_menu(47,time())["d"]["pizzas"],new DateTimeImmutable("'+now+'",new DateTimeZone("Europe/Tallinn")));echo $T?implode(",",array_column($T["l"],0))."|".$T["k"]:"-";')
last=(T.replace(day=1)-datetime.timedelta(1));KUU=['jaanuari','veebruari','märtsi','aprilli','mai','juuni','juuli','augusti','septembri','oktoobri','novembri','detsembri']
days(lambda d:{'Mafioso':9,'Pepsi':50,'Pepperoni':7,'Americana':5,'Uus asi':99,'Cananas':60} if d<=last else {'Margherita':90,'Pepperoni':80,'Americana':70})
r=top(str(T)+' 12:00');check('last month: drinks, pizzas off the menu and pizzas without a photo do not count','Mafioso,Pepperoni,Americana|'+KUU[last.month-1].capitalize()+' lemmikud'==r,r)
days({'Margherita':3,'Mafioso':9,'Pepperoni':5},1,10);r=php('$T=pp204900_top3(47,"peetri",[],new DateTimeImmutable("'+str(T)+' 12:00"));echo $T?implode(",",array_column($T["l"],0))."|".$T["k"]:"-";')
check('a new pizzeria: the last 30 days; the site is silent: the pizzas of the brand',r=='Mafioso,Pepperoni,Margherita|Viimase 30 päeva lemmikud',r)
days({'Mafioso':9,'Pepperoni':5});check('two pizzas sold: nothing is made up',top(str(T)+' 12:00')=='-')
days({'Mafioso':9,'Pepperoni':5,'Margherita':4},1,4);check('three days are too few',top(str(T)+' 12:00')=='-')

jar={};c,h,_=req(jar,'os/');c,h,_=req(jar,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'});check('login',c in(302,303),c)
c,h,_=req(jar,'os/?v=trykised&osa=top3&id=47');check('too little: a message, no print button','Müüki on veel vähe' in h and 'data-pp1869-print' not in h and not bad(h),h[-900:])
days({'Mafioso':9,'Pepperoni':5,'Margherita':4})
c,h,_=req(jar,'os/?v=trykised&osa=top3&id=47');s=h[h.find('<article class="sh34 to49'):]
check('the poster: three in order, no price, no inline style',re.findall(r'<i>(\d)</i><div><b>([^<]+)',s)==[('1','Mafioso'),('2','Pepperoni'),('3','Margherita')] and '€' not in s[:s.find('</article>')] and 'style="' not in s[:s.find('</article>')] and not bad(h),s[:600])
check('both new prints and the wall sheet are in the groups',all(x in h for x in('<span>Meie top 3</span></a>','<span>Aitäh!</span></a>','<span>Retseptid A3</span></a>')))

# the screen
c,h,_=req(jar,'os/?v=ekraanid');tok=csrf(h);k=re.search(r'name="k" value="([^"]+)"',h).group(1);act=re.search(r'name="action" value="(ek-[^"]+)"',h).group(1)
c,_,hd=req(jar,'os/',{'csrf':tok,'action':act,'what':'add','k':k,'t':'top3'});c,h,_=req(jar,'os/?v=ekraanid');check('the part is in the programme',"ok38=add" in hd.get("Location","") and "Meie top 3" in h,hd.get('Location'))
code=re.search(r'tv\.php\?c=(v[a-f0-9]{16})',h).group(1);c,x,_=req({},'tv.php?c='+code+'&id=47&j=1');J=json.loads(x);t3=[z['h'] for z in J['l'] if 'class="ht t3"' in z.get('h','')]
check('the screen shows the same three with prices',len(t3)==1 and re.findall(r'<b>([^<]+)</b>',t3[0])==['Mafioso','Pepperoni','Margherita'] and t3[0].count('7,00 €')==3 and '../assets' not in t3[0],x[:600])
days({'Americana':9,'Pepperoni':5,'Margherita':4});c,x,_=req({},'tv.php?c='+code+'&id=47&j=1');hits=[z['h'] for z in json.loads(x)['l'] if '<section class="ht">' in z.get('h','')]
check('Hitid on a screen follow the sales, not the menu',hits and re.findall(r'<b>([^<]+)</b>',hits[0])==['Americana','Pepperoni','Margherita'],hits[:1])
days({'Mafioso':9},1,4);c,x,_=req({},'tv.php?c='+code+'&id=47&j=1');check('too little sold: the screen goes on without the part',c==200 and 'class=\\"ht t3' not in x and 'l' in json.loads(x))

# Aitäh!
num=lambda arg,now:php('$a=pp204900_thanks_args(47,'+arg+',$t=new DateTimeImmutable("'+now+'",new DateTimeZone("Europe/Tallinn")));echo json_encode(pp204900_thanks_num($a,$t),JSON_UNESCAPED_UNICODE);')
json.dump({'days':{**{'2026-01-%02d'%d:{'n':9,'m':1,'p':100,'z':{}} for d in range(2,22)},'2025-12-30':{'n':1,'m':1,'p':7,'z':{}}}},open(PD+'/analytics-days-47.json','w'))
r=json.loads(num('[]','2026-12-26 12:00'));check('2000 pizzas: «over 1 900», rounded down',r==['Üle 1\u00a0900','Sel aastal küpsetasime teile','pitsa'],r)
r=json.loads(num('["aeg"=>"2025"]','2026-12-26 12:00'));check('a year OS knows only in part says from which day',r==['7','Alates 30. detsembrist 2025 küpsetasime teile','pitsat'],r)
r=json.loads(num('[]','2027-01-05 12:00'));check('in January the poster is about the year that ended',r[1]=='2026. aastal küpsetasime teile',r)
r=json.loads(num('["aeg"=>"koik","arv"=>"123 456"]','2026-12-26 12:00'));check('a number of the owner stands as it is',r==['123\u00a0456','Oleme teile küpsetanud','pitsat'],r)
c,h,_=req(jar,'os/?v=trykised&osa=aitah&id=47&puhul=synna&saab=5&arv=%3Cb%3E5000&aeg=zzz');check('birthday poster, wrong values are dropped','Saame 5-aastaseks!' in h and '5\u00a0000' in h and '<b>5000' not in h and not bad(h))
os.remove(PD+'/analytics-days-47.json');c,h,_=req(jar,'os/?v=trykised&osa=aitah&id=47');check('no data: a message','Kirjuta oma arv' in h and 'data-pp1869-print' not in h and not bad(h))

# recipes
G=lambda a='',b='',c='':[a,b,c,'','','']
R={'aaaaaaa1':{'name':'Mafioso','brand':'peetri','rows':[{'i':'Juust','g':G('80','140')},{'i':'<i>Peekon</i>','g':G('30')}],'bake':'250 °C','steps':[],'photo':'','at':1},'aaaaaaa2':{'name':'Pepperoni','brand':'koik','rows':[{'i':'Juust','g':G()}],'bake':'','steps':[],'photo':'','at':1},
 'aaaaaaa3':{'name':'Margherita','brand':'peetri','rows':[],'bake':'','steps':[],'photo':'','at':1},'aaaaaaa4':{'name':'Cananas','brand':'peetri','rows':[{'i':'Juust','g':G('50')}],'bake':'','steps':[],'photo':'','at':1},'aaaaaaa5':{'name':'Americana','brand':'pappa','rows':[{'i':'Juust','g':G('50')}],'bake':'','steps':[],'photo':'','at':1}}
json.dump({'list':R},open(PD+'/recipes-v19250.json','w'))
sheet=lambda h:h[h.find('<article class="sh34 rs49'):h.rfind('</article>')] if 'rs49' in h else ''
c,h,_=req(jar,'os/?v=trykised&osa=retseptid&id=47');s=sheet(h);check('only pizzas of this menu and this brand, with grams',re.findall(r'<h3>([^<]+)',s)==['Mafioso'],re.findall(r'<h3>([^<]+)',s))
check('grams of both sizes, a missing one is a dash, names are safe text','<td>80</td><td>140</td>' in s and '<td>30</td><td>—</td>' in s and '&lt;i&gt;Peekon' in s and 'style="' not in s and not bad(h),s[:900])
check('the page says what is missing, A3 paper','Lehel pole 4 pitsat: grammid puudub' in h and 'os-trykis-a3-v204900' in h and 'os-trykis-pusti' not in h,re.findall(r'Lehel pole[^<]+',h))
c,h,_=req(jar,'os/?v=trykised&osa=retseptid&id=47&joon=1&pohi=paks');s=sheet(h);check('all with lines to write on; names of pizzas without toppings',re.findall(r'<h3>([^<]+)',s)==['Mafioso','Pepperoni'] and s.count('<u></u>')==6 and 'koostis puudub (' in h and 'Margherita' in h,(re.findall(r'<h3>([^<]+)',s),s.count('<u></u>')))
big={'bbbbbb%02d'%i:{'name':'Pitsa %02d'%i,'brand':'peetri','rows':[{'i':'Juust','g':G('80')}]*11,'bake':'','steps':[],'photo':'','at':1} for i in range(26)};json.dump({'list':big},open(PD+'/recipes-v19250.json','w'));menu(*[r['name'] for r in big.values()])
c,h,_=req(jar,'os/?v=trykised&osa=retseptid&id=47');check('26 pizzas: two sheets of 13',[a.count('<h3>') for a in h.split('<article class="sh34 rs49')[1:]]==[13,13] and 'Leht 2 / 2' in h)
menu('Margherita');json.dump({'list':{}},open(PD+'/recipes-v19250.json','w'));c,h,_=req(jar,'os/?v=trykised&osa=retseptid&id=47');check('no recipes: a message','retsepte pole veel' in h and 'data-pp1869-print' not in h and not bad(h))
c,h,_=req({},'os/?v=trykised&osa=retseptid&id=47');check('without a login there is nothing','rs49' not in h and 'Retseptid A3' not in h)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
