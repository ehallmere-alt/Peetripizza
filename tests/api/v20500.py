# 20.5: website photos (owner 24.12 «Добавь все фото с сайта и пиццы по меню и напитки также»): pizzas in Retseptid, food and drinks in Menüü.
# Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt.decode('utf-8','replace'),hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
RF=PD+'/recipes-v19250.json';SF=PD+'/recipes-site-v20500.json'
RJ=lambda:json.load(open(RF))['list']
def by(n,b=None):return [(k,r) for k,r in RJ().items() if r['name']==n and (b is None or r['brand']==b)]
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=json.loads(subprocess.run(['php','-r','echo json_encode(require $argv[1]);',WEB+'/auth/os-kodufoto-andmed-v20500.php'],capture_output=True,text=True).stdout)
used={p[3] for p in D['pizzas']}|{f[4] for f in D['food']};used.discard('')
have={os.path.basename(f)[:-5] for f in glob.glob(WEB+'/assets/menuu-v20500/*.webp')}
check('list and photo files match',used==have and len(used)>300,(used^have))
g=['']*6
# before: an example, an own photo, a name only, an own recipe without a photo, a written recipe for both brands with an own photo
json.dump({'list':{
 'aaaaaaa1':{'name':'Margherita','brand':'koik','rows':[{'i':'Tainas','g':['250']+['']*5}],'bake':'300','steps':['a'],'photo':'abc','at':1,'demo':1},
 'aaaaaaa2':{'name':'Mafioso','brand':'koik','rows':[],'bake':'','steps':[],'photo':'own1','at':1},
 'aaaaaaa3':{'name':'cananas','brand':'koik','rows':[],'bake':'','steps':[],'photo':'','at':1},
 'aaaaaaa4':{'name':'Romana','brand':'koik','rows':[{'i':'Minu juust','g':['99']+['']*5}],'bake':'','steps':[],'photo':'','at':1},
 'aaaaaaa5':{'name':'Kebab','brand':'koik','rows':[{'i':'Kebab','g':['50']+['']*5}],'bake':'','steps':[],'photo':'own2','at':1}}},open(RF,'w'))
os.remove(SF)
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=pitseeriad');t=csrf(h);check('other pages add nothing',len(RJ())==5)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'})
c,h,_=req(m,'os/?v=retseptid');check('a Juhataja adds nothing',c==200 and len(RJ())==5)
c,h,_=req(o,'os/?v=retseptid');J=RJ()
check('Retseptid opens with all website pizzas',c==200 and not bad(h) and len(J)>100,(c,len(J)))
check('own photo and own ingredients stay',J['aaaaaaa2']['photo']=='own1' and 'site' not in J['aaaaaaa2'] and J['aaaaaaa4']['rows'][0]['i']=='Minu juust' and J['aaaaaaa4'].get('site','').startswith('peetri-'),J['aaaaaaa4'])
check('name only: toppings and photo from the site',[x['i'] for x in J['aaaaaaa3']['rows']]==['Juust','Ananass','Suitsukana','Kaste','Paprika'] and J['aaaaaaa3'].get('site'),J['aaaaaaa3'])
check('example: website photo, still Näidis, Pappa has its own',J['aaaaaaa1'].get('site','').startswith('peetri-') and J['aaaaaaa1'].get('demo')==1 and len(by('Margherita'))==2 and by('Margherita','pappa')[0][1]['site'].startswith('pappa-'),by('Margherita'))
check('recipe for both brands with an own photo: no copies',len(by('Kebab'))==1 and J['aaaaaaa5']['photo']=='own2' and 'site' not in J['aaaaaaa5'])
new=[r for k,r in J.items() if not k.startswith('aaaaaaa')]
check('no invented grams',new and all(v=='' for r in new for x in r['rows'] for v in x['g']) and all(not r['steps'] and r['bake']=='' for r in new))
check('list: one brand, switch, static photo, «Grammid lisamata»','nav205' in h and 'b=pappa' in h and '../assets/menuu-v20500/peetri-' in h and 'menuu-v20500/pappa-' not in h and 'Grammid lisamata' in h)
c,hp,_=req(o,'os/?v=retseptid&b=pappa');check('list: Pappa',not bad(hp) and len(re.findall('menuu-v20500/(?:v/)?pappa-',hp))>30 and len(re.findall('menuu-v20500/(?:v/)?peetri-',hp))==2,hp.count('menuu-v20500/peetri-')) # both = Romana (written for both brands): list + print copy
img=re.search(r'\.\./(assets/menuu-v20500/[^"]+)',h).group(1);c,_,hd=req({},img);check('photo file opens',c==200 and 'webp' in hd.get('Content-Type',''),(c,hd.get('Content-Type')))
rid=by('Topolino')[0][0]
c,h,_=req(o,'os/?v=retsept&r='+rid);check('recipe page: photo from the site, Pildista stays',c==200 and not bad(h) and 'Foto kodulehelt' in h and 'value="rc-photo"' in h and 'Ananass' in h)
c,h,_=req(o,'os/?v=retsept&r='+rid+'&muuda=1');check('edit form opens',c==200 and not bad(h) and 'menuu-v20500/' in h)
req(o,'os/',{'csrf':csrf(h),'action':'rc-save','r':rid,'name':'Topolino','brand':'peetri','ing[0]':'Juust','g[0][0]':'120','photo_del':'1'});r=RJ()[rid]
check('«Kustuta foto» takes the website photo off',r['photo']=='' and 'site' not in r,r)
req(o,'os/',{'csrf':t,'action':'rc-del','r':by('Siciliana')[0][0],'sure':'1'});req(o,'os/?v=retseptid')
check('a deleted pizza does not come back',not by('Siciliana') and RJ()[rid]['photo']=='')
# a newer list adds only what is new
S=json.load(open(SF));S['v']='old';S['seen'].remove('peetri|americana');json.dump(S,open(SF,'w'));J=RJ();J.pop(by('Americana')[0][0]);json.dump({'list':J},open(RF,'w'));req(o,'os/?v=menuu')
check('next list: only new names',by('Americana') and not by('Siciliana') and json.load(open(SF))['v']==D['v'])
# Menüü
c,h,_=req(o,'os/?v=menuu');sheet=h[h.index('class="mn450-sheet"'):h.index('class="rest205"')];rest=h[h.index('class="rest205"'):]
check('Menüü: pizzas, food, drinks',c==200 and not bad(h) and '>Pepperoni</b>' in sheet and '<h3>Pastad</h3>' in sheet and '<h3>Joogid</h3>' in sheet and '>Pepsi</b><small>0,5 l</small>' in sheet)
check('Menüü: specials and alcohol only in the fold','>Burgizza</b>' in rest and '>Burgizza</b>' not in sheet and '>Heineken</b>' in rest and '>Heineken</b>' not in sheet and '>Saku Originaal</b>' not in sheet)
check('Menüü: 4-juustu and Caesari on the sheet with their pizzerias',all(re.search('>'+n+' Pizza</b>(?:(?!</li>).)*Ainult: Kolde Selver, Telliskivi',sheet) for n in ['4-juustu','Caesari']) and sheet.count('at209')==2 and 'at209' not in rest and '>Caesari Pizza</b>' not in rest,sheet.count('at209'))
c,h,_=req(o,'os/?v=menuu&b=pappa');check('Menüü Pappa: own photos and drinks',not bad(h) and h.count('menuu-v20500/pappa-')>30 and h.count('menuu-v20500/peetri-')==1 and '<h3>Joogid</h3>' in h)
for q in ['frantsiis','esitlus','kampaaniad&osa=omahind']:
    c,h,_=req(o,'os/?v='+q);check('page opens: '+q,c==200 and not bad(h),c)
# Juhataja: only written recipes are to be confirmed
fp=lambda:subprocess.run(['php','-r','chdir($argv[1]);foreach(["auth/bootstrap.php","auth/owner-v1847.php","auth/os-recipes-v19250.php","auth/os-menu-v19450.php","auth/os-kodufoto-v20500.php"] as $f)require_once $f;echo pp19251_fingerprint();',WEB],capture_output=True,text=True).stdout
try:n=len(json.loads(fp()[fp().index('{'):]))
except Exception as e:n=repr(e)+fp()[:300]
check('to confirm: the written ones only',isinstance(n,int) and 3<=n<=6,n)
# examples off
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-del','sure':'1'})
r=by('Margherita','peetri');check('«Eemalda näidised»: Margherita stays without the example grams',len(r)==1 and 'demo' not in r[0][1] and r[0][1].get('site') and [x['i'] for x in r[0][1]['rows']]==['Juust','Kaste'],r)
c,h,_=req(m,'os/?v=menuu');check('Juhataja sees the menu',c==200 and not bad(h) and '<h3>Joogid</h3>' in h)
check('Juhataja of Kose: no pizzas of Kolde and Telliskivi','Caesari Pizza' not in h and '4-juustu' not in h)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Jaan','password':'juhataja-jaan-1','mgr_ids':['47']})
k={};c,h,_=req(k,'os/');req(k,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-jaan-1'})
c,h,_=req(k,'os/?v=menuu');check('Juhataja of Kolde: sees them',c==200 and not bad(h) and '>Caesari Pizza</b>' in h and '>4-juustu Pizza</b>' in h)
x={};c,h,_=req(x,'os/?v=menuu');check('not logged in: no menu','fd205' not in h)
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
