# 19.45: Robinsoni OS «Menüü» (photo, name, Kirjeldus, sizes; A4 / A3), «Pildista neid» on Retseptid, Juhataja reads only.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time,struct,zlib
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
    return code,txt,hd.get('Location','')
def mreq(jar,path,fields,files):
    b='----pp'+str(time.time()).replace('.','');body=b''
    for k,v in fields:body+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v)).encode()
    for k,(fn,data,ct) in files.items():body+=('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\nContent-Type: %s\r\n\r\n'%(b,k,fn,ct)).encode()+data+b'\r\n'
    body+=('--%s--\r\n'%b).encode()
    r=urllib.request.Request(BASE+path,data=body,method='POST',headers={'Cookie':jar['c'],'Content-Type':'multipart/form-data; boundary='+b})
    try:resp=op.open(r);return resp.status,resp.headers.get('Location','')
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location','')
def png(w=40,h=30):
    raw=b''.join(b'\x00'+bytes([200,60,40])*w for _ in range(h))
    ch=lambda t,d:struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d)&0xffffffff)
    return b'\x89PNG\r\n\x1a\n'+ch(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))+ch(b'IDAT',zlib.compress(raw))+ch(b'IEND',b'')
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
RJ=lambda:json.load(open(PD+'/recipes-v19250.json'))['list']
byname=lambda n:[k for k,r in RJ().items() if r['name']==n]
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
c,html,_=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
req(o,'os/',{'csrf':t,'action':'brand','id':'65','brand':'pappa','back':'kohad'})
TZ=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(TZ).date().isoformat()
h=[0]*24;h[18]=10
json.dump({'days':{today:{'n':10,'m':30000,'mn':10,'p':8,'late':0,'dl':0,'ps':0,'pn':0,'ts':0,'tn':0,'h':h,'s':{'k':10,'d':0,'h':0},
  'z':{'Pepperoni':6,'Hawaii':4,'Margherita':2,'Pepsi 0,5 l':5,'Dipikaste Küüslauk':3}}}},open(PD+'/analytics-days-47.json','w'))

# 1 «Pildista neid»
c,h,_=req(o,'os/?v=retseptid');req(o,'os/',{'csrf':csrf(h),'action':'rc-add','name':'Pepperoni'})
pid=byname('Pepperoni')[0]
c,h,_=req(o,'os/?v=retseptid');box=h[h.index('class="mn450-snap'):h.index('</section>',h.index('class="mn450-snap'))] if 'class="mn450-snap' in h else ''
check('snap box on Retseptid, 0 / 3 best sellers',c==200 and '0 / 3 fotoga' in box and '<progress max="3" value="0">' in box,box[:300])
check('snap: drinks and dips are left out','Pepsi' not in box and 'Dipikaste' not in box)
check('snap: recipe without photo → rc-photo + back=list','Foto puudub' in box and 'value="rc-photo"' in box and 'name="back" value="list"' in box and 'value="'+pid+'"' in box)
check('snap: no recipe yet → mn-snap with the name','Retsepti pole' in box and 'value="mn-snap"' in box and 'name="name" value="Hawaii"' in box)
check('snap: camera input and the hint','capture="environment"' in box and 'Ülevalt, päevavalguses' in box)
check('photo JS v19.45 on the list','os-photo-v19450.js' in h and 'os-photo-v19360.js' not in h and 'os-menu-v19450.css' in h)
c,l=mreq(o,'os/',[('csrf',csrf(h)),('action','mn-snap'),('name','Hawaii')],{'photo':('foto.png',png(),'image/png')})
hw=byname('Hawaii')
check('mn-snap: new recipe with the photo, back to the list',c==303 and 'v=retseptid&foto=1#mn450' in l and len(hw)==1 and RJ()[hw[0]]['photo'],(c,l,hw))
c,l=mreq(o,'os/',[('csrf',csrf(h)),('action','mn-snap'),('name','hawaii')],{'photo':('foto.png',png(50,30),'image/png')})
check('mn-snap twice: same recipe, no copy',len(byname('Hawaii'))==1 and not byname('hawaii'),RJ().keys())
c,l=mreq(o,'os/',[('csrf',csrf(h)),('action','rc-photo'),('r',pid),('back','list')],{'photo':('foto.png',png(),'image/png')})
check('rc-photo back=list: saved, back to the list',c==303 and 'foto=1#mn450' in l and RJ()[pid]['photo'],(c,l))
c,l=mreq(o,'os/',[('csrf',csrf(h)),('action','rc-photo'),('r',pid),('back','list')],{'photo':('x.txt',b'nope','text/plain')})
check('rc-photo back=list: not a picture → foto=0','foto=0' in l,l)
c,h,_=req(o,'os/?v=retseptid&foto=1')
check('snap: 2 / 3, saved note, only Margherita left','2 / 3 fotoga' in h and 'Foto salvestatud' in h and 'name="name" value="Margherita"' in h and 'value="Hawaii"' not in h)
c,h,_=req(o,'os/?v=retseptid&foto=0');check('snap: error note','Foto ei salvestunud' in h)
# example photo counts as «not own»
c,h,_=req(o,'os/?v=retseptid');req(o,'os/',{'csrf':csrf(h),'action':'rc-add','name':'Margherita'})
mid=byname('Margherita')[0];J=json.load(open(PD+'/recipes-v19250.json'));J['list'][mid]['photo']='abc';J['list'][mid]['demo']=1;json.dump(J,open(PD+'/recipes-v19250.json','w'))
c,h,_=req(o,'os/?v=retseptid');check('snap: example photo still to do','Näidisfoto' in h and '2 / 3' in h)

# 5 Kirjeldus
c,h,_=req(o,'os/?v=retsept&r='+pid+'&muuda=1')
check('form: «Kirjeldus menüüs» field','name="desc"' in h and 'maxlength="120"' in h)
before=RJ()[hw[0]]
c,l=mreq(o,'os/',[('csrf',csrf(h)),('action','rc-save'),('r',pid),('name','Pepperoni'),('brand','koik'),('desc','Vürtsikas, <b>pepperoni</b>'),('ing[0]','Tainas'),('g[0][0]','250'),('ing[1]','Tomatikaste'),('g[1][0]','80'),('ing[2]','Mozzarella'),('g[2][0]','120'),('g[2][1]','90'),('ing[3]','Pepperoni'),('g[3][0]','60')],{})
check('desc saved',RJ()[pid].get('desc')=='Vürtsikas, <b>pepperoni</b>',RJ()[pid])
check('no desc key on recipes without one (Juhataja confirmations stay)','desc' not in RJ()[hw[0]] and RJ()[hw[0]]==before)
c,h,_=req(o,'os/?v=retsept&r='+hw[0]+'&muuda=1')
mreq(o,'os/',[('csrf',csrf(h)),('action','rc-save'),('r',hw[0]),('name','Hawaii'),('brand','peetri'),('desc',''),('ing[0]','Tainas'),('g[0][0]','250'),('ing[1]','Tomatikaste'),('g[1][0]','80'),('ing[2]','Sink'),('g[2][0]','60'),('ing[3]','Ananass'),('g[3][0]','50')],{})

# 3 + 4 Menüü
c,h,_=req(o,'os/?v=menuu')
check('menu 200, Peetri first, both brands to switch',c==200 and 'class="mn450 mn450-peetri"' in h and 'b=pappa' in h and 'peetri-logo-square-v185.png' in h)
check('menu: own photos only (Pepperoni, Hawaii), example left out',h.count('<li><figure>')==2 and '>Pepperoni</b>' in h and '>Hawaii</b>' in h and '>Margherita</b>' not in h,h.count('<li><figure>'))
check('menu: desc escaped','<p>Vürtsikas, &lt;b&gt;pepperoni&lt;/b&gt;</p>' in h)
check('menu: toppings line without dough','<p>Tomatikaste, sink, ananass</p>' in h)
check('menu: sizes used','<small>VÕ · SÕ</small>' in h)
check('menu: owner sees «1 pitsa ootab fotot»','1 pitsa ootab fotot' in h)
check('menu: Prindi A4 + A3 link, no prices','data-bb99-print' in h and 'Prindi A4' in h and 'paber=a3' in h and '€' not in h[h.index('class="mn450 '):])
check('menu: A4 page CSS only','os-menu-v19450.css' in h and 'os-menu-a3-v19450.css' not in h)
c,h,_=req(o,'os/?v=menuu&paber=a3');check('menu A3: poster CSS + «Prindi A3»','os-menu-a3-v19450.css' in h and 'Prindi A3' in h and ' a3"' in h)
c,h,_=req(o,'os/?v=menuu&b=pappa')
check('menu Pappa: red look, Pappa logo, peetri-only recipe gone, «koik» stays','mn450-pappa' in h and 'pappa-logo-v1848.png' in h and '>Hawaii</b>' not in h and '>Pepperoni</b>' in h)
c,h,_=req(o,'os/?v=menuu&b=xx');check('menu: bad brand → Peetri','mn450-peetri' in h)
css=open(WEB+'/assets/os-menu-v19450.css').read()
pap=re.findall(r'\.mn450-pappa[^{]*\{([^}]*)\}',css)
check('Pappa CSS has no green',pap and not any(g in ''.join(pap).lower() for g in ['#1f7a4f','#0f3d2a','#082619']),pap)
cssx=re.sub(r'/\*.*?\*/','',css,flags=re.S);check('no animation in CSS','animation' not in cssx and 'transition' not in cssx)
c,h,_=req(o,'os/?v=frantsiis');check('v20.60: Menüükaart is in Menüü → Retseptid, not a second time in Frantsiis','href="?v=menuu"' not in h and 'href="?v=menuu' in req(o,'os/?v=retseptid')[1])
c,h,_=req(o,'os/?v=retseptid');check('Retseptid: «Menüü» link','class="bb99-print mn450-go" href="?v=menuu"' in h)

# 6 Juhataja (Kose = Pappa): reads only, his brand only
m={};c,html,_=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-mari-1'})
c,h,_=req(m,'os/?v=menuu')
check('Juhataja: Pappa menu, no brand switch, no «ootab fotot»',c==200 and 'mn450-pappa' in h and 'b=peetri' not in h and 'ootab fotot' not in h and '>Pepperoni</b>' in h,h[:200])
c,h,_=req(m,'os/?v=menuu&b=peetri');check('Juhataja: cannot open the other brand','mn450-pappa' in h and 'mn450-peetri' not in h)
c,h,_=req(m,'os/?v=retseptid');check('Juhataja: no «Pildista neid»','mn450-snap' not in h and 'mn-snap' not in h)
n=len(RJ())
c,l=mreq(m,'os/',[('csrf',csrf(h)),('action','mn-snap'),('name','Kebab')],{'photo':('foto.png',png(),'image/png')})
check('Juhataja: mn-snap does nothing',len(RJ())==n)
# not logged in
x={};c,h,_=req(x,'os/?v=menuu');check('not logged in: no menu','mn450-grid' not in h and 'rc-img' not in h)
c,h,_=req(o,'os/?v=menuu');req(o,'os/',{'csrf':csrf(h),'action':'owner-logout'})

js=open(WEB+'/assets/os-photo-v19450.js').read()
check('JS: square for pizza photos, lessons as before',"act.value==='rc-photo'||act.value==='mn-snap'" in js and 'Math.min(sq,1200)' in js and '1400/Math.max(W,H)' in js and 'form.submit()' in js)
r=subprocess.run(['node','--check',WEB+'/assets/os-photo-v19450.js'],capture_output=True,text=True);check('JS parses',r.returncode==0,r.stderr)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
