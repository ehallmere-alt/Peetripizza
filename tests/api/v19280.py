# 19.28: Robinsoni OS → Frantsiis: hub, Koolitus, Lepingud, Partnerid, Pakkumised, Juhataja tasks; 19.29: examples («Näidis»). Local files only, mock site.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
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
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>80,'name'=>'Tartu']];")
FJ=PD+'/frantsiis-v19280.json'
c,html=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
def mreq(jar,path,fields,files):
    b='----pp'+str(time.time()).replace('.','');body=b''
    for k,v in fields:
        body+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v)).encode()
    for k,(fn,data,ct) in files.items():
        body+=('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\nContent-Type: %s\r\n\r\n'%(b,k,fn,ct)).encode()+data+b'\r\n'
    body+=('--%s--\r\n'%b).encode()
    r=urllib.request.Request(BASE+path,data=body,method='POST',headers={'Cookie':jar['c'],'Content-Type':'multipart/form-data; boundary='+b})
    try:resp=op.open(r);return resp.status,resp.headers.get('Location',''),resp.read().decode()
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location',''),e.read().decode()
def loc(jar,path,data):
    h={'Cookie':jar['c'],'Content-Type':'application/x-www-form-urlencoded'}
    r=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data,doseq=True).encode(),method='POST',headers=h)
    try:resp=op.open(r);return resp.status,resp.headers.get('Location','')
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location','')

def J(sec):
    x=json.load(open(FJ)).get(sec,{}) if os.path.exists(FJ) else {}
    return x if isinstance(x,dict) else {}
png=subprocess.run(['php','-r','$i=imagecreatetruecolor(800,600);imagefill($i,0,0,imagecolorallocate($i,30,120,80));ob_start();imagepng($i);echo ob_get_clean();'],capture_output=True,check=True).stdout
pdf=b'%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n'
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
d=lambda n:(today+datetime.timedelta(days=n)).isoformat()
# (1) tab + hub
c,html=req(o,'os/?v=frantsiis')
nav=re.sub(r' up96\b','',html).split('<nav class="tabs')[1].split('</nav>')[0];sub=html.split('<nav class="sub67"')[1].split('</nav>')[0]
# v19.67: v20.60: Frantsiis is a sub-tab of Pitseeriad; Pitseeriad lit, Frantsiis lit in the sub-tabs
check('Frantsiis under Pitseeriad, no Bränd / Retseptid tabs',c==200 and 'Fatal' not in html and 'Warning' not in html and 't67-kohad" aria-current="page"' in nav and 'brand' not in nav and 'retseptid' not in nav and re.search(r'<a href="\?v=frantsiis" aria-current="page">(?:<svg.*?</svg>)?<span>Frantsiis<',sub),nav[-600:])
tiles=re.findall(r'<a href="([^"]+)" class="t-(\w+)">',html)
check('hub: ten tiles in three groups, suppliers in Tainas ja ost (v21.0.67), Retseptid and Menüükaart only in Menüü (v20.60)',[k for _,k in tiles]==['votjad','teekond','kaart','lepingud','arved','yleandmine','brand','koolitus','eksam','raamat'],tiles)
check('owner: no «Sinu ülesanded»','Sinu ülesanded' not in html,'')
c,html=req(o,'os/?v=brand');check('Bränd still opens, with «← Frantsiis», sub-tab active','class="bk98" href="?v=frantsiis"' in html and 'class="bb99"' in html and re.search(r'<a href="\?v=frantsiis" aria-current="page"><svg.*?</svg><span>Frantsiis<',html),'')
c,html=req(o,'os/?v=veel');check('«Kõik lehed»: Frantsiis and Bränd are there','href="?v=frantsiis"' in html and 'href="?v=brand"' in html,'')
# (4) Partnerid
c,html=req(o,'os/?v=fr&s=partnerid')
check('Partnerid empty: one-tap Nõo, Pepsi, Balbino','value="fr-seed"' in html and 'Siin on veel tühi' in html,'')
c,l=loc(o,'os/',{'csrf':'vale','action':'fr-seed'});check('wrong csrf: nothing',not J('partnerid'),'')
c,l=loc(o,'os/',{'csrf':t,'action':'fr-seed'})
P=J('partnerid');names=sorted(x['title'] for x in P.values())
check('seed: three partners',c==303 and names==['Balbiino','Nõo','Pepsi'],names)
c,l=loc(o,'os/',{'csrf':t,'action':'fr-seed'});check('seed twice: still three',len(J('partnerid'))==3,'')
noo=[k for k,x in P.items() if x['title']=='Nõo'][0]
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','partnerid'),('id',noo),('title','Nõo Lihatööstus'),('what','Lihatooted'),('contact','Jaan'),('phone','+372 5555 1234'),('email','vale-email'),('web','noo.ee'),('terms','Tellimus E ja N\nMin 200 €')],{'file':('hinnakiri.pdf',pdf,'application/pdf')})
x=J('partnerid')[noo]
check('partner saved: bad e-mail not kept and said, web gets https, PDF kept',c==303 and l.endswith('id='+noo+'&muuda=1&err=frval') and x['title']=='Nõo Lihatööstus' and x['email']=='' and x['web']=='https://noo.ee' and re.match(r'^[a-f0-9]{10}$',x['file']) and open(PD+'/frantsiis-v19280/partnerid-'+noo+'.pdf','rb').read(5)==b'%PDF-',x)
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','partnerid'),('id',noo),('title','Nõo Lihatööstus'),('what','Lihatooted'),('contact','Jaan'),('phone','+372 5555 1234'),('web','https://noo.ee'),('terms','Tellimus E ja N\nMin 200 €')],{'file':('x.pdf',b'<html>not pdf','application/pdf')})
check('not a PDF: error, old file kept','err=frfile' in l and J('partnerid')[noo]['file']==x['file'],l)
c,html=req(o,'os/?v=fr&s=partnerid&id='+noo)
check('partner card: phone link, web link, terms, PDF button','href="tel:+37255551234"' in html and 'href="https://noo.ee"' in html and 'Min 200 €' in html and 'v=fr-file&amp;s=partnerid' in html,'')
# (5) Pakkumised
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','pakkumised'),('id',''),('title','Vorst -10%'),('partner',noo),('until',d(10)),('text','Jaanuaris')],{'photo':('p.png',png,'image/png')})
of1=re.search(r'id=([a-f0-9]{8})',l).group(1)
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','pakkumised'),('id',''),('title','Vana pakkumine'),('until',d(-3))],{})
of2=re.search(r'id=([a-f0-9]{8})',l).group(1)
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','pakkumised'),('id',''),('title','Ilma kuupäevata')],{})
check('offer without «Kehtib kuni» is refused',len(J('pakkumised'))==2 and 'err=frreq' in l,l)
c,html=req(o,'os/?v=fr&s=pakkumised')
check('owner: both offers, the old one marked',html.count('<li class="')==2 and '<li class="old">' in html and 'Aegunud' in html,'')
c,html=req(o,'os/?v=fr&s=partnerid&id='+noo)
check('partner card lists its valid offer','Kehtivad pakkumised' in html and 'Vorst -10%' in html and 'Vana pakkumine' not in html,'')
# (2) Koolitus
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','koolitus'),('id',''),('title','Tainas'),('text','Venita ühtlaselt.\n\nÄra rebi.'),('video','https://youtube.com/watch?v=x')],{'photo':('k.png',png,'image/png')})
les=re.search(r'id=([a-f0-9]{8})',l).group(1)
c,html=req(o,'os/?v=fr&s=koolitus&id='+les)
check('lesson card: text in paragraphs, video link, photo, «Läbinud» with all pizzerias','<p>Venita ühtlaselt.</p><p>Ära rebi.</p>' in html and 'Vaata videot' in html and 'k=photo' in html and 'id="labinud"' in html and html.count('<option value="')>=3,'')
r=urllib.request.Request(BASE+'os/?v=fr-file&s=koolitus&id='+les+'&k=photo',headers={'Cookie':o['c']});resp=op.open(r)
check('lesson photo served as JPEG',resp.headers.get('Content-Type')=='image/jpeg' and resp.read(2)==b'\xff\xd8','')
# (3) Lepingud
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','lepingud'),('id',''),('pid','65'),('start','2025-01-01'),('end',d(30)),('pay','5% käibest')],{'file':('l.pdf',pdf,'application/pdf')})
lk=re.search(r'id=([a-f0-9]{8})',l).group(1)
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','lepingud'),('id',''),('pid','47'),('end',d(200))],{'file':('l.pdf',pdf,'application/pdf')})
lo=re.search(r'id=([a-f0-9]{8})',l).group(1)
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','lepingud'),('id',''),('pid','999')],{})
check('contract for an unknown pizzeria refused',len(J('lepingud'))==2,'')
c,html=req(o,'os/?v=fr&s=lepingud')
check('owner: contracts by end date, Kose warned (30 päeva)',html.find('Kose')<html.find('Kolde Selver') and '<li class="warn">' in html and '30 päeva' in html,'')
c,html=req(o,'os/?v=frantsiis')
check('hub: «1 lõpeb varsti» on Lepingud','2 lepingut · 1 lõpeb varsti' in html,'')
# Juhataja
m={};c,html=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-mari-1'})
c,html=req(m,'os/')
tk=html.split('class="fr280-tasks')[1].split('</div>')[0] if 'class="fr280-tasks' in html else ''
check('(6) Juhataja lands on Frantsiis with tasks',c==200 and 'Sinu ülesanded' in tk and 'Kinnita brand book' in tk and '1 õppetund ilma läbinuteta' in tk and 'Kose: leping lõpeb 30 päeva pärast' in tk and 'kehtiv pakkumine' not in tk,tk[:600])
c,html=req(m,'os/?v=fr&s=lepingud')
check('Juhataja: only the own contract','Kose' in html and 'Kolde Selver' not in html and 'fr280-new' not in html,'')
c,html=req(m,'os/?v=fr&s=lepingud&id='+lo);check('Juhataja: other contract by link → the list','Kolde Selver' not in html and 'class="fr280-list"' in html,'')
c,txt=req(m,'os/?v=fr-file&s=lepingud&id='+lo+'&k=pdf');check('Juhataja: other contract PDF → 404',c==404,c)
r=urllib.request.Request(BASE+'os/?v=fr-file&s=lepingud&id='+lk+'&k=pdf',headers={'Cookie':m['c']});resp=op.open(r)
check('Juhataja: own contract PDF',resp.headers.get('Content-Type')=='application/pdf' and resp.read(5)==b'%PDF-','')
c,txt=req({},'os/?v=fr-file&s=lepingud&id='+lk+'&k=pdf');check('no login: no PDF','%PDF' not in txt and 'Parool' in txt,c)
c,html=req(m,'os/?v=fr&s=pakkumised');check('Juhataja: only valid offers','Vorst -10%' in html and 'Vana pakkumine' not in html,'')
c,html=req(m,'os/?v=fr&s=pakkumised&id='+of2);check('Juhataja: expired offer by link → the list','class="fr280-list"' in html and 'Vana pakkumine' not in html,'')
c,html=req(m,'os/?v=fr&s=koolitus&id='+les);mt=csrf(html)
check('Juhataja: lesson, no «Muuda», only own pizzeria in the form','>Muuda<' not in html and 'name="p" value="65"' in html and '<select name="p"' not in html,'')
c,l=loc(m,'os/',{'csrf':mt,'action':'kl-add','l':les,'p':'65','n':'Kati'})
c,l=loc(m,'os/',{'csrf':mt,'action':'kl-add','l':les,'p':'47','n':'Võõras'})
c,l=loc(m,'os/',{'csrf':mt,'action':'kl-add','l':les,'p':'65','n':'kati'})
dn=json.load(open(PD+'/frantsiis-koolitus-v19280.json'))[les]
check('Juhataja marks Kati (own pizzeria only, no duplicate)',[x['n'] for x in dn]==['Kati'] and dn[0]['p']==65,dn)
c,html=req(m,'os/')
check('task «õppetund» gone after a pass','õppetund' not in html.split('class="fr280-tasks')[1].split('</div>')[0],'')
n0={s:len(J(s)) for s in ['koolitus','lepingud','partnerid','pakkumised']}
c,l,_=mreq(m,'os/',[('csrf',mt),('action','fr-save'),('s','koolitus'),('id',''),('title','Häkk')],{})
c,l=loc(m,'os/',{'csrf':mt,'action':'fr-del','s':'lepingud','id':lk,'sure':'1'})
c,l=loc(m,'os/',{'csrf':mt,'action':'fr-seed'})
check('Juhataja cannot add, delete or seed',{s:len(J(s)) for s in n0}==n0,n0)
c,html=req(o,'os/?v=fr&s=koolitus&id='+les)
check('owner sees Kati under Kose','<span>Kati</span>' in html and 'Kose' in html.split('id="labinud"')[1],'')
r0=json.load(open(PD+'/frantsiis-koolitus-v19280.json'))[les][0]
c,l=loc(o,'os/',{'csrf':t,'action':'kl-del','l':les,'p':r0['p'],'n':r0['n'],'at':r0['at']}) # 21.0.53: by name, not by place
check('owner removes a pass',json.load(open(PD+'/frantsiis-koolitus-v19280.json'))[les]==[],'')
# delete
c,l=loc(o,'os/',{'csrf':t,'action':'fr-del','s':'partnerid','id':noo})
check('delete needs the checkbox',noo in J('partnerid'),'')
c,l=loc(o,'os/',{'csrf':t,'action':'fr-del','s':'partnerid','id':noo,'sure':'1'})
check('partner deleted with its PDF, its offer stays without partner',noo not in J('partnerid') and not os.path.exists(PD+'/frantsiis-v19280/partnerid-'+noo+'.pdf') and J('pakkumised')[of1]['partner']=='','')
c,l=loc(o,'os/',{'csrf':t,'action':'fr-del','s':'koolitus','id':les,'sure':'1'})
check('lesson deleted with its photo and passes',les not in J('koolitus') and les not in json.load(open(PD+'/frantsiis-koolitus-v19280.json')) and not os.path.exists(PD+'/frantsiis-v19280/koolitus-'+les+'.jpg'),'')
# v19.29: examples
RJ=PD+'/recipes-v19250.json'
demo=lambda sec:[k for k,x in J(sec).items() if x.get('demo')]
c,html=req(o,'os/?v=frantsiis');check('hub: «Lisa näidised» for the owner','value="fr-demo-add"' in html and 'Lisa näidised' in html,'')
c,l=loc(m,'os/',{'csrf':mt,'action':'fr-demo-add'});check('Juhataja cannot add examples',not demo('koolitus'),'')
c,l=loc(o,'os/',{'csrf':t,'action':'fr-demo-add'})
rc=json.load(open(RJ))['list'] if os.path.exists(RJ) else {};rc=rc if isinstance(rc,dict) else {}
check('examples added: 6 lessons, 3 offers, contracts, 3 recipes',c==303 and len(demo('koolitus'))==6 and len(demo('pakkumised'))==3 and 1<=len(demo('lepingud'))<=3 and sum(1 for x in rc.values() if x.get('demo'))==3,[len(demo(x)) for x in PP] if False else (len(demo('koolitus')),len(demo('pakkumised')),len(demo('lepingud'))))
P2=J('partnerid');pep=[k for k,x in P2.items() if x['title']=='Pepsi'][0]
check('existing Pepsi / Balbino reused, Nõo added as example',[x['title'] for x in P2.values() if x.get('demo')]==['Nõo Lihatööstus'] and any(x['partner']==pep for x in J('pakkumised').values() if x.get('demo')),[x['title'] for x in P2.values()])
c,l=loc(o,'os/',{'csrf':t,'action':'fr-demo-add'});check('adding twice does nothing',len(demo('koolitus'))==6,'')
c,html=req(o,'os/?v=fr&s=koolitus');check('lists show «Näidis»',html.count('class="demo290"')==6,'')
c,html=req(o,'os/?v=retseptid');check('recipes show «Näidis»',html.count('class="demo290"')>=3 and 'Margherita' in html,'')
c,html=req(o,'os/?v=frantsiis');check('hub: «Eemalda näidised» with a checkbox','value="fr-demo-del"' in html and 'name="sure"' in html,'')
c,html=req(m,'os/');tk=html[html.find('fr280-tasks'):];tk=tk[:tk.find('</div>')]
check('Juhataja: no demo panel, examples are no task (19.43)','fr-demo' not in html and 'õppetundi ilma läbinuteta' not in tk,tk[:300])
k1=demo('koolitus')[0]
c,l,_=mreq(o,'os/',[('csrf',t),('action','fr-save'),('s','koolitus'),('id',k1),('title','Minu õppetund'),('text','Päris tekst')],{})
check('an edited example becomes real',not J('koolitus')[k1].get('demo'),'')
c,l=loc(o,'os/',{'csrf':t,'action':'fr-demo-del'});check('remove needs the checkbox',len(demo('koolitus'))==5,'')
c,l=loc(o,'os/',{'csrf':t,'action':'fr-demo-del','sure':'1'})
rc=json.load(open(RJ))['list'];rc=rc if isinstance(rc,dict) else {}
check('examples removed; edited lesson, Pepsi and own records stay',not any(demo(x) for x in ['koolitus','partnerid','pakkumised','lepingud']) and k1 in J('koolitus') and pep in J('partnerid') and of1 in J('pakkumised') and lk in J('lepingud') and not any(x.get('demo') for x in rc.values()),'')
c,html=req(o,'os/?v=frantsiis');check('hub: «Lisa näidised» again','value="fr-demo-add"' in html,'')
raw=open(FJ).read()
check('files keep no secrets',all(x not in raw for x in ['juhataja-','omanik-test','csrf','PEETRI']),'')
c,html=req(o,'os/?v=punktid');check('Täna still opens',c==200 and 'Fatal' not in html and 'Warning' not in html,'')
if os.path.exists(OWNER):os.remove(OWNER)
if os.path.exists(LOC):os.remove(LOC)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
