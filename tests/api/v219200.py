# 21.0.92: pizza on the guest's table (301), Eesti kaart on the big screen (303), Hommik minutiga (304). Local files only.
# Run after tests/api/setup.sh.
import sys,struct,zipfile,io,html as H,urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode('utf-8','replace');hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode('utf-8','replace');hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>900011,'name'=>'Mere pst']];")
now=datetime.datetime.now(datetime.timezone.utc);n=int(time.time())

def L(i,name,reg):return {'id':i,'name':name,'region':reg}
json.dump({'at':n,'items':[L(47,'Kolde Selver','Tallinn'),L(65,'Kose','Kose'),L(9,'Aardla','Tartu'),L(12,'Veeriku','Tartu'),L(2,'Saaremaa (Auriga)','Saaremaa'),L(18,'Viimsi','Viimsi'),L(21,'Narva Fama','Narva'),L(22,'Pärnu Port Artur','Pärnu'),L(23,'Kakumäe','Tallinn'),L(24,'Mustika','Tallinn'),L(99,'<b>Uus</b>','Kuu')]},open(PD+'/pizzeria-list.json','w'))
json.dump({'at':n,'items':[L(900011,'Mere pst','Tallinn')]},open(PD+'/pizzeria-list-pappa.json','w'))
LT=datetime.date.fromisoformat(subprocess.run(['php','-r','date_default_timezone_set("Europe/Tallinn");echo date("Y-m-d");'],capture_output=True,text=True).stdout)
day=lambda k:(LT-datetime.timedelta(days=k)).isoformat()
def days(pid,today,y,w,z):json.dump({'days':{day(0):{'n':today,'m':today*1500,'mn':today,'p':today*2,'h':{'12':today},'z':z},day(1):{'n':y,'m':y*1500,'mn':y,'p':y*2,'h':{'12':4,'18':y-4},'z':z},day(8):{'n':w,'m':w*1500,'mn':w,'p':w*2,'h':{'18':w},'z':z}}},open(PD+'/analytics-days-%d.json'%pid,'w'))
days(47,31,80,64,{'Mafioso':30,'Pepperoni':22,'Margherita':9});days(65,12,40,36,{'Pepperoni':14});days(900011,20,52,50,{'Pepperoni':25})
for pid in (47,65,900011):json.dump({'a%09d'%pid:{'seen':n-20,'kind':'Android','version':'21.0.92','mode':'live','live_at':n-30,'page':'','screen':'','name':'Köök','first':1}},open(PD+'/heartbeat-%d.json'%pid,'w'))
# the menu of Kolde
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True)
z=lambda name,t,**k:dict({'n':name,'c':700,'t':t,'l':[],'hh':False,'free':0},**k)
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':{'pizzas':[z('Margherita',['Juust','Kaste']),z('Pepperoni',['Pepperoni','Juust','Kaste']),z('Pole Fotot',['Juust']),z('Mafioso',['Kebab','Jalapeno','Juust'])],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q,j=o:req(j,'os/'+q)[:2]
def raw(q):
    try:x=urllib.request.urlopen(BASE+q);return x.status,x.read(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
# ---- 301
c,h=page('?v=trykised&osa=laud&id=47');C=re.search(r'm\.php\?c=(m[a-f0-9]{10})',h).group(1)
menu=lambda q='':raw('m.php?c='+C+'&l=et'+q)
c,b,hd=menu();m0=b.decode();check('no diameter written: the menu is as before, no link to a table',c==200 and not bad(m0) and 'la92' not in m0 and 'vi92' not in m0)
check('no diameter: no 3D file',raw('laud.php?p=peetri-fxm5libjahmvnqzx9qcy&s=v&f=pitsa.glb')[0]==404)
def save(a,b2,j=o):
    _,x=page('?v=trykised&osa=laud&id=47',j);c,t,hh=req(j,'os/',{'csrf':csrf(x),'action':'laual92','id':'47','dia[0]':a,'dia[1]':b2});return hh.get('Location','')
check('small must be smaller than large, a wrong number is refused','ok92=viga' in save('38','28') and 'ok92=viga' in save('3','38') and 'ok92=viga' in save('abc','38') and not os.path.exists(PD+'/os-labimoot-v203000.json') or 'la92' not in menu()[1].decode())
check('the owner writes the diameters','ok92=1' in save('28','38'))
c,b,hd=menu();m=b.decode();K=re.findall(r'<a class="la92" href="([^"]+)"[^>]*>',m);check('the photo of a pizza opens the table page; a pizza without a photo stays plain',c==200 and not bad(m) and len(K)==3 and '<h3>Pole Fotot</h3>' in m and m.count('class="vi92"')==1,K)
u=H.unescape(K[0]);key=re.search('p=([a-z0-9-]+)',u).group(1);c,b,hd=raw(u);p=b.decode();check('table page: both sizes with centimetres, a hidden button, a way back, no set-cookie',c==200 and not bad(p) and '28 cm' in p and '38 cm' in p and 'class="w75"' in p and 'class="w100"' in p and re.search(r'id="laud92"[^>]*hidden',p) and 'Tagasi menüüsse' in p and not hd.get('Set-Cookie') and 'laud-v219200.js' in p and 'id="g0"' not in p,p[-900:])
c,b,hd=raw(u+'&s=v');check('only the small one',b.decode().count('<figure')==1 and 'aria-current="true">Väike 28 cm' in b.decode())
c,b,hd=raw(u.replace(key,'peetri-xxxxxxxxxxxx'));check('an unknown pizza shows the menu',c==200 and b'id="g0"' in b and b'laud92' not in b)
ru=raw(u.replace('l=et','l=ru'))[1].decode();check('how much more pizza the large one is: by the area',' 1,8 korda suurem' in p and 'в 1,8 раза' in ru and 'korda suurem' not in raw(u+'&s=v')[1].decode() and '&amp;s=s' in re.search(r'<nav class="lg".*?</nav>',raw(u+'&s=s')[1].decode(),re.S).group(0));check('Russian',"Посмотреть на своём столе" in ru and 'v=laud&amp;p='+key in ru and '28 см' in ru)
ln=lambda s:raw('laud.php?p='+key+'&s='+s+'&f=pitsa.glb')
c,g,hd=ln('m');mg,ver,tot,jl,jt=struct.unpack('<4sIIII',g[:20]);J=json.loads(g[20:20+jl]);P=[J['accessors'][x['attributes']['POSITION']] for x in J['meshes'][0]['primitives']]
w=lambda a:round((a['max'][0]-a['min'][0])*100,2)
check('Android file: a right GLB with both pizzas in centimetres, middle in the middle',c==200 and hd['Content-Type']=='model/gltf-binary' and mg==b'glTF' and ver==2 and tot==len(g) and [w(x) for x in P]==[28.0,38.0] and abs(P[0]['min'][0]+P[1]['max'][0])<1e-6 and P[0]['min'][1]==0,(hd['Content-Type'],[w(x) for x in P]))
bl=struct.unpack('<I',g[20+jl:24+jl])[0];bn=g[28+jl:];iv=J['bufferViews'][J['images'][0]['bufferView']];check('GLB: views inside the buffer, aligned, the photo is a JPEG',bl==len(bn)==J['buffers'][0]['byteLength'] and all(v['byteOffset']%4==0 and v['byteOffset']+v['byteLength']<=bl for v in J['bufferViews']) and bn[iv['byteOffset']:iv['byteOffset']+2]==b'\xff\xd8')
ok=True
for x in J['meshes'][0]['primitives']:
    a=J['accessors'][x['indices']];v=J['bufferViews'][a['bufferView']];I=struct.unpack('<%dH'%a['count'],bn[v['byteOffset']:v['byteOffset']+v['byteLength']]);ok=ok and max(I)<J['accessors'][x['attributes']['POSITION']]['count'] and len(I)%3==0
check('GLB: every triangle points at a point that exists',ok)
c,b,hd=raw('laud.php?p='+key+'&s=s&f=pitsa.usdz');Z=zipfile.ZipFile(io.BytesIO(b));al=[(i.header_offset+30+sum(struct.unpack('<HH',b[i.header_offset+26:i.header_offset+30])))%64 for i in Z.infolist()]
t=Z.read('pitsa.usda').decode();X=[float(v.split(',')[0]) for v in re.findall(r'\(([-\d., ]+)\)',re.search(r'point3f\[\] points = \[(.*?)\]',t,re.S).group(1))]
check('iPhone file: a zip without packing, 64-byte steps, real size in metres',c==200 and hd['Content-Type']=='model/vnd.usdz+zip' and Z.testzip() is None and al==[0,0] and [i.compress_type for i in Z.infolist()]==[0,0] and Z.namelist()[0]=='pitsa.usda' and 'metersPerUnit = 1' in t and abs(max(X)-min(X)-.38)<1e-4 and t.count('{')==t.count('}'),(al,max(X)-min(X)))
check('bad addresses give nothing',all(raw('laud.php?'+q)[0]==404 for q in ['','p=../../m&s=v&f=pitsa.glb','p='+key+'&s=x&f=pitsa.glb','p='+key+'&s=v&f=x.php','p[]=1&s=v&f=pitsa.glb','p=peetri-zzzzzzzzzzzz&s=v&f=pitsa.glb']))
check('every round photo of the ads has its table copy',sorted(x[:-5] for x in os.listdir(WEB+'/assets/reklaam-v203700') if x.startswith('p') and x.endswith('.webp'))==sorted(x[:-4] for x in os.listdir(WEB+'/assets/laud-v219200')))
# ---- 303
c,h=page('?v=ekraan&kuva=kaart');G=dict((a,(b2,nn)) for b2,a,nn in re.findall(r'<g class="(kp92[^"]*)" data-id="(\d+)" data-n="(\d+)"',h))
check('map: one dot for every pizzeria with a known town, today\'s orders on it',c==200 and not bad(h) and len(G)==11 and G['47'][1]=='31' and G['65'][1]=='12' and G['9'][1]=='0' and 'pappa92' in G['900011'][0] and 'Kaardil puudu 1' in h,G)
check('map: pizzas today, no money at all','data-pitsad92="126"' in h and '€' not in h[h.find('class="ek10 ka92"'):h.find('</main>')] and 'os-kaardil-v219200.js' in h)
xy=re.findall(r'data-id="(?:47|23|24|900011)".*?<circle class="tp92" cx="([\d.]+)" cy="([\d.]+)"',h,re.S);check('map: pizzerias of Tallinn do not cover each other',len(set(xy))==4 and min(((float(a[0])-float(b3[0]))**2+(float(a[1])-float(b3[1]))**2)**.5 for i,a in enumerate(xy) for b3 in xy[i+1:])>13,xy)
old=open(PD+'/pizzeria-list.json').read();J2=json.loads(old);J2['items']+=[L(200+i,t+' %d'%i,t) for i,t in enumerate(['Tallinn']*9+['Peetri','Viimsi','Maardu','Keila','Saue'])];json.dump(J2,open(PD+'/pizzeria-list.json','w'))
c,h=page('?v=ekraan&kuva=kaart');T=h[h.find('class="tl92"'):h.find('<figcaption>')];xy=[(float(a),float(b3)) for a,b3 in re.findall(r'<circle class="tp92" cx="([\d.]+)" cy="([\d.]+)"',T)]
tx=[(float(a),float(b3),len(H.unescape(w2))*(27 if k else 22)*.31,27 if k else 22) for k,a,b3,w2 in re.findall(r'<text( class="b92")? x="([\d.-]+)" y="([\d.-]+)">([^<]+)</text>',T)]
check('20 pizzerias around Tallinn: no dot on a dot, no dot on a name, Tallinn has its name',c==200 and not bad(h) and len(xy)>=18 and min(((a[0]-b3[0])**2+(a[1]-b3[1])**2)**.5 for i,a in enumerate(xy) for b3 in xy[i+1:])>=16 and not [1 for q in xy for t2 in tx if abs(q[0]-t2[0])<t2[2]+7 and t2[1]-t2[3]*.8<q[1]+7 and q[1]-7<t2[1]+t2[3]*.2] and '>Tallinn</text>' in T,(len(xy),tx))
open(PD+'/pizzeria-list.json','w').write(old)
c,h=page('?v=ekraan');check('the screen with numbers is as before and links to the map',c==200 and 'class="ek10"' in h and 'kuva=kaart' in h and 'data-kaart92' not in h)
c,h=page('?v=veel');check('both pages are in the list of pages','?v=hommik' in h and 'kuva=kaart' in h)
# ---- 304
card=lambda h,k:re.sub(r'\s+',' ',H.unescape(re.sub('<[^>]+>',' ',re.search(r'<article id="h92-%s".*?</article>'%k,h,re.S).group(0))))
def voice(h,k):return [H.unescape(x) for x in re.search(r'<article id="h92-%s"[^>]*data-et="([^"]*)" data-ru="([^"]*)"'%k,h).groups()]
c,h=page('?v=hommik');check('five cards',c==200 and not bad(h) and re.findall(r'<article id="h92-(\w+)"',h)==['raha','parim','hitt','pilk','tee'],h[-500:])
check('money of yesterday: 172 orders',('2 580 €' in card(h,'raha') or '2 580 €' in card(h,'raha')) and '172 tellimust' in card(h,'raha'),card(h,'raha'))
check('the best pizzeria and the pizza of the day with its photo','Kolde Selver' in card(h,'parim') and '1 200 €' in card(h,'parim').replace('\xa0',' ') and 'Pepperoni' in card(h,'hitt') and '61 tk' in card(h,'hitt') and 'class="pi92"' in h,(card(h,'parim'),card(h,'hitt')))
v=voice(h,'raha');check('words for the voice, Estonian and Russian','172' in v[0] and 'евро' in v[1] and '172 заказа' in v[1],v)
check('no «keskmine tellimus» (the owner took it away)','eskmine' not in card(h,'raha'))
c,x=page('?v=pitseeriad');req(o,'os/',{'csrf':csrf(x),'action':'mgr-add','name':'Mari','password':'mari-parool-1','mgr_ids[]':['65']})
j={};_,x,_=req(j,'os/');req(j,'os/',{'csrf':csrf(x),'action':'owner-login','password':'mari-parool-1'})
c,h=page('?v=hommik',j);check('a Juhataja with one pizzeria: only its money, the busiest hour instead of the best pizzeria',c==200 and not bad(h) and '600 €' in card(h,'raha').replace('\xa0',' ') and 'Kõige kiirem tund' in card(h,'parim') and '18–19' in card(h,'parim') and 'Kolde' not in h,card(h,'raha')+card(h,'parim') if 'h92-raha' in h else h[-400:])
c,h=page('?v=ekraan&kuva=kaart',j);check('a Juhataja sees only their dot',c==200 and not bad(h) and re.findall(r'class="kp92[^"]*" data-id="(\d+)"',h)==['65'],re.findall(r'data-id="(\d+)"',h))
check('needs a login',"data-hommik92" not in req({},'os/?v=hommik')[1])
for pid in (47,65,900011):json.dump({'days':{}},open(PD+'/analytics-days-%d.json'%pid,'w'));os.remove(PD+'/heartbeat-%d.json'%pid)
c,h=page('?v=hommik');check('nothing known of yesterday: no invented numbers',c==200 and not bad(h) and '0 €' not in card(h,'raha') and card(h,'hitt').count('–')==1,card(h,'raha')+card(h,'hitt'))
c,h=page('?v=ekraan&kuva=kaart');check('an empty day on the map',c==200 and not bad(h) and 'pole' in h[h.find('kr92'):])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
