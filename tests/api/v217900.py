# 21.0.79: a button only where there is something for it; examples ask for nothing; the own photo of a recipe. Run after tests/api/setup.sh. Nothing real is contacted.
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
ok=lambda h:not bad(h) and bal(h)
day=lambda n:time.strftime('%Y-%m-%d',time.localtime(time.time()-n*86400))
def orders(i):
    f=PD+'/analytics-days-%d.json'%i;json.dump({'days':{day(k):{'n':4,'m':8000,'mn':4,'p':5,'s':{'k':4,'d':0,'h':0},'z':{'Margherita':5},'x':{},'h':[0]*12+[4]+[0]*11} for k in range(1,70)}},open(f,'w'));os.chmod(f,0o666)
RF=PD+'/recipes-v19250.json';KEEP={f:(open(f).read() if os.path.exists(f) else None) for f in(RF,PD+'/frantsiis-v19280.json',PD+'/os-kampaaniad-v19950.json',PD+'/analytics-days-47.json',PD+'/analytics-days-65.json')}
def put(f,d):json.dump(d,open(f,'w'));os.chmod(f,0o666)
def rec(demo,g,photo=''):
    x={'name':'Kodupitsa','brand':'peetri','rows':[{'i':'Juust','g':[g,'','','','','']}],'bake':'','steps':['Küpseta'],'photo':photo,'at':1}
    if demo:x['demo']=1
    return x
o=login('omanik-test-123');P=lambda q:req(o,'os/?v='+q)[1]
orders(47);orders(65)
h=P('tainas');check('Tainas without orders: no print button',ok(h) and 'pole veel näha' in h and 'data-pr48' not in h)
I='0123abcd'
box=lambda h:h.split('<nav class="box32"')[1].split('</nav>')[0]
put(RF,{'list':{I:rec(1,'100')}})
h=P('retseptid');check('only examples: both pages stay, nothing is missing',ok(h) and box(h).count('ainult näidised')==2 and 'puudu' not in box(h),h[:200])
h=P('allergeenid');check('Allergeenid: only examples',ok(h) and 'Siin on ainult näidised' in h and 'kinnitamata</p>' not in h)
put(RF,{'list':{I:rec(0,'','abcdef1234567890')}})
h=P('retseptid');check('a real recipe is counted',ok(h) and box(h).count('1 / 1 puudu')==2)
h=P('ost');check('no grams: the button is there, no spare to choose',ok(h) and 'Need on veel lisamata' in h and '?v=grammid' in h and 'varu=20' not in h)
for v in('grammid','allergeenid'):
    h=P(v);check(v+': the own photo of the recipe',ok(h) and '<i class="ph70"><img src="?v=rc-img&amp;r='+I in h)
put(RF,{'list':{I:rec(0,'100')}})
h=P('ost');check('grams are there, sizes not yet: no button',ok(h) and 'esimene täis päev' in h and 'Lisa grammid' not in h and 'varu=20' not in h)
f=PD+'/analytics-days-47.json';d=json.load(open(f))
for x in d['days'].values():x['y']={'VÕ|Kodupitsa':5}
put(f,d);h=P('ost');check('with a list: spare, print, no button',ok(h) and 'varu=20' in h and 'data-pp1869-print' in h and 'Juust' in h)
h=P('fr&s=koolitus').split('<main')[1];check('21.0.80: Koolitus leads to Eksam once',ok('<main'+h) and len(re.findall(r'href="\?v=eksam"',h))==1,re.findall(r'href="[^"]*eksam[^"]*"',h))
h=P('kampaaniad&osa=kuupitsa');check('21.0.81: one brand, one card',ok(h) and h.count('kp41')==1)
h=P('kaebused');check('21.0.81: Kaebused does not say «0 lahti»',ok(h) and '<b>0</b> lahti' not in h and 'tööpäeva jooksul' in h)
bk=lambda h:re.findall(r'class="bk98[^"]*" href="([^"]*)"',h)
for q,to in(('fr&s=koolitus&id=uus','?v=fr&amp;s=koolitus'),('fr&s=lepingud&id=uus','?v=fr&amp;s=lepingud'),('fr&s=partnerid&id=uus','?v=fr&amp;s=partnerid'),('esitlus&muuda=1','?v=esitlus'),('kampaaniad&uus=1','?v=kampaaniad'),('fr&s=koolitus','?v=frantsiis'),('fr&s=partnerid','?v=tainas')):
    h=P(q);check('21.0.82: one step back from '+q,ok(h) and bk(h)==[to],bk(h))
h=P('brand').split('<main')[1];check('21.0.83: brand book first',h.index('Brand book')<h.index('id="kaust39"')<h.index('id="kinnitus"'))
h=P('koduleht').split('<main')[1];check('21.0.83: switches before the concept',h.index('class="kl213"')<h.index('id="sait30"'))
h=P('kaart').split('<main')[1];check('21.0.83: towns folded',ok('<main'+h) and re.search(r'id="linn43"><details class="fo78"><summary><h2>Linnad',h) is not None)
c=open(WEB+'/assets/os-uksleht-v209600.css').read();m=re.search(r'min-width:1281px\)\{[^}]*padding-left:(\d+)px',c);check('21.0.84: eleven tabs fit on a wide screen',m is not None and int(m.group(1))<=10)
import datetime
dd=lambda n:(datetime.date.today()+datetime.timedelta(days=n)).isoformat()
ka=lambda t,a,b:{'t':t,'d':'x','p':'7,90 €','was':'','from':dd(a),'to':dd(b),'ids':[47],'pic':'','cost':0,'task':'','at':1,'rc':'','tn':''}
put(PD+'/os-kampaaniad-v19950.json',{'k':{'0000000%d'%i:ka(*x) for i,x in enumerate([('Hiljem',40,44),('Varsti',4,9),('Kaib',-3,5),('L1',-20,-10),('L2',-60,-50),('L3',-90,-80),('L4',-120,-110),('L5',-150,-140)])}})
h=P('kampaaniad').split('<main')[1];check('21.0.85: nearest campaign first, old ones folded',ok('<main'+h) and h.index('<b>Kaib')<h.index('<b>Varsti')<h.index('<b>Hiljem')<h.index('<b>L1')<h.index('<b>L3')<h.index('Varasemad <small>2')<h.index('<b>L4'))
h=P('kampaaniad&osa=tulemused').split('<main')[1];check('21.0.85: campaigns without openings: no zeros',ok('<main'+h) and 'L1' in h and 'class="res95"' not in h and 'class="z85">–' in h and 'QR-koode pole veel avatud' in h)
FR=PD+'/frantsiis-v19280.json';j=json.load(open(FR)) if os.path.exists(FR) else {};j.setdefault('koolitus',{})
j['koolitus'].update({'000000a1':{'title':'Oma tund','text':'x','at':1},'000000a2':{'title':'Naide tund','text':'x','at':2,'demo':1}});y=datetime.date.today().year
j['lepingud']={'000000b1':{'pid':47,'start':'2020-01-01','end':'%d-12-31'%(y+2),'pay':'5% käibest','at':1}};put(FR,j)
h=P('fr&s=koolitus').split('<main')[1];check('21.0.87: own lessons first, examples folded',ok('<main'+h) and h.index('Oma tund')<h.index('nd87"><summary>Näidised')<h.index('Naide tund'))
h=P('arved').split('<main')[1];check('21.0.87: Minu ettevõte first until it is filled',ok('<main'+h) and h.index('id="mina96"')<h.index('<h2>Arved: ') and h.count('id="mina96"')==1 and '<em class="s95">Koosta arve' not in h)
import subprocess
ph=lambda c:subprocess.run(['php','-r',"require '"+WEB+"/auth/os-koogile-v218700.php';"+c],capture_output=True,text=True).stdout
w=ph("echo pp218700_who([['A',''],['B','tehtud 1.1'],['C','x'],['D','x'],['E<','']],'tehtud','ootab');")
check('21.0.87: five kitchens = one line, the missing named','<b>3 / 5</b> tehtud <small>ootab: A, E&lt;</small>' in w and w.index('>A<')<w.index('>B<'),w)
check('21.0.87: four kitchens stay in sight',ph("echo pp218700_who([['A',''],['B','']],'tehtud','ootab');").startswith('<ul class="who81">'))
check('21.0.87: bonuses off everywhere = one word, not 18 names','väljas kõigis pitseeriates.' in ph("echo pp218700_names('Boonused väljas',['A','B'],2);") and '<b>5 pitseerias</b>' in ph("echo pp218700_names('Boonused väljas',['A','B','C','D','E'],9);"))
mo=subprocess.run(['php','-r',"require '"+WEB+"/auth/os-stats-v19320.php';function pp1881_eur0($c){return (string)$c;}echo pp19320_months_svg(['months'=>['2026-12','2027-01'],'tot'=>['2026-12'=>100000],'same'=>5000,'day'=>1,'cur'=>'2027-01','part'=>false]);"],capture_output=True,text=True).stdout
check('21.0.87: a month without orders yet is not «▼ 100%»','kuni 1.1' in mo and '100%' not in mo,mo[:200])
w=ph("echo implode(',',array_keys(pp218700_sort(['n'=>['to'=>[1],'at'=>5],'d'=>['to'=>[1],'due'=>'2027-01-01','done'=>['1'=>['at'=>1]]],'l'=>['to'=>[1],'due'=>'2027-02-01'],'s'=>['to'=>[1],'due'=>'2027-01-05']],[1])));")
check('21.0.87: nearest date first, done last',w=='s,l,n,d',w)
for f,v in KEEP.items():
    if v is None:
        if os.path.exists(f):os.remove(f)
    else:open(f,'w').write(v)
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
