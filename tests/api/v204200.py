# 20.44: screens of the pizzerias (115, 116, 117, 119), own order of Täna (139), picture of a day (141), Kalender (143). Local files only.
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
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
F=PD+'/os-ekraanid-v203800.json';SEEN=PD+'/os-ekraanid-seis-v203800.json'
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
MENU={'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust'],'l':[],'hh':False,'free':0},{'n':'<b>Bad</b>','c':590,'t':['Juust'],'l':[],'hh':False,'free':0},{'n':'Pool ja pool','c':650,'t':[],'l':[],'hh':True,'free':0}]+[{'n':x,'c':700,'t':['Juust'],'l':[],'hh':False,'free':0} for x in['Margherita','Mafioso','Cananas','Americana','Siciliana','Bolognese','Al Tonno']],
 'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0},{'n':'Saku Originaal õlu','c':350,'t':'','off':0}]}],'combos':[{'n':'Pere','t':['2 pitsat'],'c':2000,'was':2500}],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
def raw(path,data=None,h={}):
    r=urllib.request.Request(BASE+path,data=data,headers=h)
    try:x=op.open(r);return x.status,x.read(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
J=lambda path,data=None:json.loads(raw(path,data)[1])
D=lambda:json.load(open(F))
T0=php('echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");').strip()[-10:]
DAY=lambda i:(datetime.date.fromisoformat(T0)+datetime.timedelta(days=i)).isoformat()
for f in ['os-ekraanid-v203800.json','os-ekraanid-seis-v203800.json','os-kampaaniad-v19950.json','os-tana-v204200.json','os-reklaam-v203700.json','frantsiis-v19280.json','os-tana-v204200.json','os-kuupitsa-v204100.json']:
    if os.path.exists(PD+'/'+f):os.remove(PD+'/'+f)
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q='':req(o,'os/?v=ekraanid'+q)[1]
h=page();T=csrf(h)
def post(**k):return req(o,'os/',dict({'csrf':T,'action':'ek-save'},**k))[2].get('Location','')
post(what='kava',n='Tavaline')
kid=list(D()['k'])[0]
# 115
h=page();check('115: four ready programmes and side by side, no errors',not bad(h) and all(x in h for x in['Valmis kavad','Hommik','Lõuna','Õhtu','Püha','Ekraanid kõrvuti']) and ' style="' not in h.split('<main')[1],bad(h))
l=post(what='mall',mall='louna',k=kid);k2=re.search(r'k=([a-f0-9]+)',l).group(1);L=D()['k'][k2]
check('115: a new programme: lunch only on weekdays 11–14, the menu all day',L['n']=='Lõuna' and [(x['t'],x['a'],x['b'],x['d']) for x in L['l']]==[('tekst','11:00','14:00','er'),('hitid','','','all'),('kombod','11:00','14:00','er'),('pitsad','','','all'),('kombod','','','all'),('lisad','','','all')],L)
n=len(D()['k'][kid]['l']);post(what='mall',mall='ohtu',k=kid,siia=1);check('115: «Lisa siia» adds only its own parts',len(D()['k'][kid]['l'])==n+2)
b=open(F).read();check('115: unknown template changes nothing','ok38=fail' in post(what='mall',mall='x',k=kid) and open(F).read()==b)
P=lambda k:D()['k'][k]['c'];feed=lambda k,q='',id=47:J('tv.php?j=1&id=%d&c=%s%s'%(id,P(k),q))
post(what='mall',mall='puha',k=kid);kp=[k for k,x in D()['k'].items() if x['n']=='Püha'][0]
R=php('$n=fn($d)=>new DateTimeImmutable($d,new DateTimeZone("Europe/Tallinn"));$l=[["i"=>"a1","t"=>"puha","x"=>"","s"=>10,"a"=>"","b"=>"","d"=>"all","to"=>""]];foreach(["2027-02-06 12:00","2027-02-07 12:00","2027-02-14 20:00","2027-02-15 12:00"] as $d)echo count(pp203800_feed($l,47,"x",$n($d),["ak"=>0])["l"]);echo "|",count(pp203800_feed($l,47,"x",$n("2027-01-20 12:00"),["ak"=>0],true)["l"]);')
check('115: holiday advertising comes 7 days before and goes after the day; the preview always shows it',R.strip().endswith('0110|1'),R[-300:])
# 116
CF=PD+'/os-kampaaniad-v19950.json'
def camp(**k):return dict({'t':'Kaks ühe hinnaga','d':'Ainult kohapeal','p':'10 €','was':'','from':DAY(-1),'to':DAY(1),'ids':[47],'pic':'','cost':0,'task':'','at':n0,'rc':'','tn':''},**k)
n0=int(time.time());wr=lambda **k:json.dump({'k':k},open(CF,'w'))
txt=lambda f:''.join(x.get('h','')+json.dumps(x.get('r',''),ensure_ascii=False) for x in f['l'])
wr(aaaaaaa1=camp());f=feed(kid);check('116: a running campaign is on the screen, second, with its last day','Kaks ühe hinnaga' in f['l'][1].get('h','') and f['l'][1]['to']==DAY(1),f['l'][1])
check('116: not in another pizzeria','Kaks ühe' not in txt(feed(kid,id=65)))
wr(aaaaaaa1=camp(**{'from':DAY(1),'to':DAY(3)}),aaaaaaa2=camp(t='Vana',**{'from':DAY(-9),'to':DAY(-1)}),aaaaaaa3=camp(t='Mustandike',dr=1),aaaaaaa4=camp(t='Saku õlu kaasa'))
x=txt(feed(kid));check('116: not before, not after, no draft, no alcohol',not any(w in x for w in['Kaks ühe','Vana','Mustandike','õlu']),x[-300:])
wr(aaaaaaa1=camp(tn='Pepperoni',t='Kuu pitsa'));f=feed(kid);check('116: a campaign with its pizza comes as a picture','r' in f['l'][1] and 'Kuu pitsa' in json.dumps(f['l'][1]['r'],ensure_ascii=False) and '../assets' not in json.dumps(f).replace('\\/','/'),f['l'][1])
post(what='seade',k=kid,y=0);check('116: switched off for one programme',D()['k'][kid]['ak']==0 and 'Kuu pitsa' not in txt(feed(kid)) and 'Kuu pitsa' in txt(feed(k2)))
# 117
l=post(what='rida',n3=3);G=[k for k,x in D()['k'].items() if x.get('g')];fs=[feed(k) for k in G]
check('117: three programmes with one step',len(G)==3 and [f['y'] for f in fs]==[12,12,12] and isinstance(fs[0]['now'],(int,float)),[f.get('y') for f in fs])
nm=lambda f:re.findall(r'<b>([^<]+)</b>',''.join(x.get('h','') for x in f['l'] if '"pz' in x.get('h','')))
al=nm(feed(k2));a,b2=nm(fs[0]),nm(fs[1]);check('117: left and middle have every pizza once',a and b2 and not set(a)&set(b2) and set(a)|set(b2)==set(al),(a,b2,al))
check('117: the campaign stands only on the right one, last','Kuu pitsa' in json.dumps(fs[2]['l'][-1],ensure_ascii=False) and not any('Kuu pitsa' in txt(f) for f in fs[:2]))
post(what='seade',k=G[0],y=20,ak=0);check('117: one step for the whole row',[D()['k'][k]['y'] for k in G]==[20,20,20] and D()['k'][k2].get('y',0)==0)
h=page('&k='+G[0]);check('117: preview shows the row',not bad(h) and h.count('<iframe')==3 and 'rw42 r3' in h)
# 119
N=J('tv.php?nr=uus',b'x=1');post(what='pair',num=N['n'],id=47,k=kid,n='Kassa kohal');sid=list(D()['s'])[0]
REQ='foreach(["stop-v19320","os-kohad-v19390","schedule-v1898","official-v1843"] as $f)if(is_file("'+WEB+'/auth/$f.php"))require_once "'+WEB+'/auth/$f.php";'
def silent(now,at,site=True):
    json.dump({sid:[at,1920,1080]},open(SEEN,'w'))
    return php(REQ+'$t=new DateTimeImmutable("%s",new DateTimeZone("Europe/Tallinn"));echo "|",json_encode(pp204200_bell([47,65],$t),JSON_UNESCAPED_UNICODE),"|",count(pp204200_silent([65],$t));'%now).split('|')[-2:]
SITE=PD+'/owner-site-v1847.json'
def site(closed=False):json.dump({'at':int(time.time()),'rows':{str(i):{'wait':30,'closed':closed,'hours':[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':11,'toHour':22}],'phone':'','toppings':[],'products':[]} for i in (47,65)}},open(SITE,'w'))
site();ts=lambda s:int(php('echo "|",(new DateTimeImmutable("%s",new DateTimeZone("Europe/Tallinn")))->getTimestamp();'%s).split('|')[-1])
x=silent('2027-03-03 15:00',ts('2027-03-03 14:40'));check('119: silent in opening hours: in the bell with the pizzeria and the screen','Kassa kohal' in x[0] and 'Kolde' in x[0] and x[1].strip()=='0',x)
check('119: 5 minutes of silence is not a signal',silent('2027-03-03 15:00',ts('2027-03-03 14:55'))[0]=='[]')
check('119: closed or just opened: no signal',silent('2027-03-03 23:00',ts('2027-03-03 21:00'))[0]=='[]' and silent('2027-03-03 11:10',ts('2027-03-02 21:59'))[0]=='[]' and silent('2027-03-03 11:21',ts('2027-03-02 21:59'))[0]!='[]')
site(True);check('119: the website says closed: no signal',silent('2027-03-03 15:00',ts('2027-03-03 14:00'))[0]=='[]');site()
os.remove(SEEN);check('119: a screen that never worked is not a signal',php('echo "|",json_encode(pp204200_bell([47],new DateTimeImmutable("2027-03-03 15:00",new DateTimeZone("Europe/Tallinn"))));').split('|')[-1]=='[]')
json.dump({'at':int(time.time()),'rows':{'47':{'wait':30,'closed':False,'hours':[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}],'phone':'','toppings':[],'products':[]}}},open(SITE,'w'));json.dump({sid:[int(time.time())-1500,1920,1080]},open(SEEN,'w'))
h=req(o,'os/')[1];check('119: the bell of the page has the row','Kassa kohal' in h.split('<main')[0] and not bad(h))
# 139 (today has orders too: from 10:00 the summary is about today, and a day without orders has none)
Y=DAY(-1);day=lambda n,m:{'n':n,'m':m,'mn':n,'p':n+5,'h':{'12':n},'z':{'Pepperoni':9,'Coca Cola or Pepsi':50},'y':{}}
for i,k in((47,10),(65,4)):json.dump({'days':{DAY(0):day(k,k*1000),Y:day(k,k*1000),DAY(-8):day(k,k*500)}},open(PD+'/analytics-days-%d.json'%i,'w'))
TF=PD+'/os-tana-v204200.json';today=lambda jar=None:req(jar if jar is not None else o,'os/?v=punktid')[1];order=lambda h:re.findall(r'data-b42="(\w+)"',h)
h=today();check('139: the usual order',order(h)==['raha','pitseeriad','kokku','memo'] and 'Muuda seda lehte' in h and not bad(h),order(h))
def tana(jar,**k):return req(jar,'os/',dict({'csrf':csrf(today(jar)),'action':'tana42'},**k))[2].get('Location','')
A9=['kalender','tainas','raha','pilk','hinded','kampaania','pitseeriad','kokku','memo']
l=tana(o,**{'on[]':A9+['zz','raha']});h=today();check('139: own order, unknown and doubled left out',json.load(open(TF))=={'omanik':A9} and 'ok42=valmis' in l and [x for x in order(h)]==[x for x in A9 if x in order(h)] and len(order(h))>=8 and not bad(h) and ' style="' not in h.split('<main')[1],order(h))
check('139: nothing chosen is refused','ok42=tyhi' in tana(o) and json.load(open(TF))=={'omanik':A9})
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':csrf(h),'action':'mgr-add','name':'Mari','password':'mari-parool-1','mgr_ids[]':['47']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'mari-parool-1'})
h=today(m);check('139: Juhataja has the usual page, no Meelespea',order(h)==['raha','pitseeriad','kokku'] and 'value="memo"' not in h,order(h))
tana(m,**{'on[]':['tainas','memo','raha']});j=json.load(open(TF));check('139: Juhataja has an own set, the owner keeps theirs',len(j)==2 and j['omanik']==A9 and [v for k,v in j.items() if k!='omanik']==[['tainas','raha']] and order(today(m))==['tainas','raha'],j)
b=open(TF).read();req(o,'os/',{'csrf':'x','action':'tana42','on[]':['raha']});req({},'os/',{'action':'tana42','on[]':['raha']});check('139: no token, no login: nothing changes',open(TF).read()==b)
tana(o,tavaline=1);check('139: back to the usual order',order(today())==['raha','pitseeriad','kokku','memo'])
# 143
d1,d2=DAY(2),DAY(3);wr(aaaaaaa1=camp(t='Kaks <b>ühe',to=DAY(4)),aaaaaaa2=camp(t='Teine koht',ids=[65]),aaaaaaa3=camp(t='Salajane',dr=1))
json.dump({'m':{},'u':{'bbbbbbb1':{'n':'Talvepitsa','b':'peetri','from':d1,'ids':[47],'k':'','dec':'','at':n0}}},open(PD+'/os-kuupitsa-v204100.json','w'))
json.dump({'lepingud':{'cccccccc':{'at':1,'pid':65,'end':d2}}},open(PD+'/frantsiis-v19280.json','w'))
cal=lambda jar,q='':req(jar,'os/?v=kalender'+q)[1]
hs=''.join(cal(o,'&kuu='+x) for x in sorted({T0[:7],d1[:7],d2[:7]}));check('143: campaign, new pizza, end of a contract, draft marked',not bad(hs) and all(x in hs for x in['Kaks &lt;b&gt;ühe','Talvepitsa','k-uus','k-leping','Salajane (mustand)','Teine koht']) and ' style="' not in hs.split('<main')[1])
hs=''.join(cal(m,'&kuu='+x) for x in sorted({T0[:7],d1[:7],d2[:7]}));check('143: Juhataja sees own pizzerias only, no drafts','Kaks &lt;b&gt;ühe' in hs and not any(x in hs for x in['Teine koht','Salajane','Talvepitsa','ev42 k-leping']))
h=cal(o,'&kuu=2027-02');check('143: February 2027: holidays, 12 dough days (E, K, R)','Veebruar 2027' in h and 'k-puha' in h and (lambda g:g.count(">tainas<")>=11 and g.count(">tainas?<")==1)(h.split('class="ag42"')[0]),h.count('>tainas<'))
check('143: odd addresses',not bad(cal(o,'&kuu=2027-13')) and not bad(cal(o,'&kuu[]=1')) and 'type="password"' in cal({}))
# 141
import html as H
pic=lambda jar,q:(lambda h:(h,json.loads(H.unescape((re.search(r'data-p42="([^"]*)"',h) or [0,'null'])[1]))))(req(jar,'os/?v=paevapilt'+q)[1])
h,p=pic(o,'&p='+Y);check('141: money, orders, best pizza (not the drink), comparison',not bad(h) and p and p['n']==14 and '140' in p['m'] and p['top']=='Pepperoni' and p['topn']==18 and p['pc']==100 and [x[0] for x in p['r']][0].startswith('Kolde'),p)
h,p=pic(o,'&p=%s&id=65'%Y);check('141: one pizzeria',p['n']==4 and p['r']==[] and 'Kose' in p['name'],p)
h,p=pic(m,'&p=%s&id=65'%Y);check('141: Juhataja cannot open another pizzeria',p and p['n']==10,p)
h,p=pic(o,'&p='+DAY(-20));check('141: a day without orders says so',p is None and 'Sel päeval pole tellimusi' in h)
for q in('&p=%s'%DAY(5),'&p[]=1','&id[]=2'):check('141: odd address '+q[:5],not bad(pic(o,q)[0]))
check('the data page lists it', 'Täna lehe järjekord' in req(o,'os/?v=pitseeriad&sec=andmed')[1])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
