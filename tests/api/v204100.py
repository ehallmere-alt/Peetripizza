# 20.41: Robinsoni OS sends its stylesheets as a few files (103), small photos (104), Taigna tellimine glued (105). Local files only.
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

def raw(path,h={}):
    try:r=op.open(urllib.request.Request(BASE+path,headers=h));return r.status,r.read(),r.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
O={}
c,h,_=req(O,'os/');c,h,_=req(O,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
# 103: the glue itself (the test server runs with PP_OS_CSS_ONE=0, so the other suites see the list)
import gzip,html as H
LK=r'<link rel="stylesheet" href="\.\./assets/([a-z0-9-]+)\.css(?:\?v=[0-9.]*)?">'
def glue(head):
    r=subprocess.run(['php','-d','display_errors=1','-r','require $argv[1];echo pp204100_css(stream_get_contents(STDIN));',WEB+'/auth/os-css-v204100.php'],input=head,capture_output=True,text=True);return r.stdout+r.stderr
SEEN=set()
for v in ['punktid','aruanne','kohad','retseptid','trykised&osa=voldik','ekraanid','video','kaebused','kuu']:
    c,h,_=req(O,'os/?v='+v);head=h[:h.index('</head>')];names=re.findall(LK,head)
    if len(names)<30 or bad(h):check('page '+v,False,(c,len(names)));continue
    g=glue(head);new=[H.unescape(x) for x in re.findall(r'href="\.\./(oscss\.php\?[^"]+)"',g)]
    got=[];ok=True
    for u in new:
        c,b,hd=raw(u);t=b.decode();got+=re.findall(r'^/\* == (\S+) == \*/$',t,re.M)
        got=[x for x in got if not x.endswith('.css')]
        ok=ok and c==200 and 'immutable' in hd['Cache-Control'] and hd['Content-Type'].startswith('text/css');SEEN.add(u)
    check(v+': '+str(len(names))+' files -> '+str(len(new))+', same order',ok and got==names and len(new)<=4,(ok,len(got),len(names)))
    check(v+': the rest of the head stays',re.sub(LK,'',head)==re.sub(r'<link rel="stylesheet" href="\.\./oscss[^"]*">','',g))
check('parts are shared between pages',len(SEEN)<=22,len(SEEN))
c,b,_=raw('oscss.php?f=os-base-b-v19650');t=b.decode();src=open(WEB+'/assets/os-base-b-v19650.css').read()
fonts=re.findall(r'url\(["\']?([^"\')]+)',t);check('addresses inside point to assets/',fonts and all(x.startswith(('assets/','data:','#')) for x in fonts) and re.sub(r'url\((["\']?)assets/',r'url(\1',t).split('\n',1)[1].strip()==src.strip(),fonts[:3])
c,b,hd=raw('oscss.php?f=os-base-b-v19650&k=000000000000');check('an old fingerprint is not kept for a year',hd['Cache-Control']=='no-cache')
c,b,hd=raw('oscss.php?f=os-base-b-v19650',{'Accept-Encoding':'gzip'});check('packed for the phone',hd['Content-Encoding']=='gzip' and gzip.decompress(b).decode()==t)
for x in ['','../auth/bootstrap','os-base-b-v19650/../../index','%00os','f[]=1']:
    c,b,_=raw('oscss.php?f='+x);check('nothing else can be read: '+x,c==404 and b==b'404',(c,b[:80]))
c,b,_=raw('oscss.php?f[]=os-base-b-v19650');check('a list in the address: 404',c==404)
check('an unusual link: the page stays as it was',(lambda q:glue(q)==q)('<link rel="stylesheet" href="../assets/os-v1900.css?v=1"><link rel="stylesheet" media="print" href="../assets/os-v1921.css">'))
check('a missing file: the page stays as it was',(lambda q:glue(q)==q)('<link rel="stylesheet" href="../assets/os-pole.css?v=1">'))
# 104
big=max(glob.glob(WEB+'/assets/menuu-v20500/*.webp'),key=os.path.getsize);n=os.path.basename(big);sm=WEB+'/assets/menuu-v20500/v/'+n
check('small copy is much lighter',os.path.isfile(sm) and os.path.getsize(sm)*2.5<os.path.getsize(big),(os.path.getsize(big),))
lost=[f for f in glob.glob(WEB+'/assets/menuu-v20500/v/*') if not os.path.isfile(WEB+'/assets/menuu-v20500/'+os.path.basename(f))];check('every small copy has its big photo',not lost,lost[:3])
check('every photo over 12 KB has a small copy',not [f for f in glob.glob(WEB+'/assets/menuu-v20500/*.webp') if os.path.getsize(f)>12288 and not os.path.isfile(WEB+'/assets/menuu-v20500/v/'+os.path.basename(f))])
def small(s):return subprocess.run(['php','-r','require $argv[1];echo pp204100_small($argv[2]);',WEB+'/auth/os-kodufoto-v20500.php',s],capture_output=True,text=True).stdout
check('address: small one when there is one',small('../assets/menuu-v20500/'+n)=='../assets/menuu-v20500/v/'+n)
check('address: otherwise the same',small('../assets/menuu-v20500/pole.webp')=='../assets/menuu-v20500/pole.webp' and small('')=='')
D=PD+'/recipes-v19250';os.makedirs(D,exist_ok=True);F=D+'/abcdef12.jpg'
subprocess.run(['php','-r','$i=imagecreatetruecolor(1200,1200);for($k=0;$k<4000;$k++)imagefilledellipse($i,rand(0,1200),rand(0,1200),40,40,rand(0,16777215));imagejpeg($i,$argv[1],90);',F],check=True)
def pic(q,j=O):return raw('os/?v=rc-img&r=abcdef12'+q,{'Cookie':j.get('c','')})
c,b,hd=pic('');c2,b2,hd2=pic('&s=1')
check('own photo: the list gets a small one, the recipe the whole one',c==c2==200 and b==open(F,'rb').read() and len(b2)*5<len(b) and b2[:2]==b'\xff\xd8',(c,c2,len(b),len(b2)))
open(F,'wb').write(b'\xff\xd8 broken');c,b,_=pic('&s=1');check('a strange file goes as it is',c==200 and b==b'\xff\xd8 broken',(c,b[:60]))
os.remove(F);c,b,_=pic('&s=1',{});check('without a login no photo',b[:2]!=b'\xff\xd8')
# 105
K={}
c,h,_=req(K,'');req(K,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'})
files=lambda h:re.findall(r'(?:href|src)="assets/([^"?]+\.(?:css|js))\?',h)
c,a,_=req(K,'dough.php');S=files(a);check('dough page: separate files by default',c==200 and len(S)>30 and 'dough-all' not in a,(c,len(S)))
c,b,_=req(K,'dough.php?kiire=1');F=files(b);out=[]
for f in F:out+=re.findall(r'^/\* == (\S+) == \*/$',open(WEB+'/assets/'+f,encoding='utf-8').read(),re.M) if '-all-' in f else [f]
# 21.0.38: fetch-limit stays alone in <head>, it must run before the layers that wrap fetch
check('dough page with ?kiire=1: three files and fetch-limit, same layers',len(F)==4 and F[0]=='fetch-limit-v213800.js' and out==S,(F,len(out),len(S)))
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
