# 21.0.31: a page that refreshes itself keeps typed text, loads itself after an update; same words everywhere (the scenario itself is a browser one).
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
J=lambda f:open(WEB+'/assets/'+f,encoding='utf-8').read()
L=J('os-live-v1894.js');T=J('os-telefon-v206500.js');K=J('os-kaks-v212600.js')
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
files=lambda h:[x for x in re.findall(r'<(?:link rel="stylesheet" href|script src)="(\.\./[^"]+)"',h)]
for v in ['punktid','aruanne','tooted','tainas','kohad','koht&id=47','tervis','ekraan']:
    c,a,_=req(o,'os/?v='+v);_,b,_=req(o,'os/?v='+v)
    check(v+': refreshes itself, the list of files is the same every time',c==200 and 'os-live-v1894.js?v=21.0.31' in a and len(files(a))>3 and files(a)==files(b),(c,len(files(a))))
check('typed text stays, a page without that form is left alone','const keep=typed(fresh);if(!keep)return;' in L and 'g.replaceWith(document.adoptNode(f))' in L)
check('a new version loads the page once, not over typed text and not on a full screen','if(!keep.length&&!document.fullscreenElement&&updated(doc)){location.reload();return;}' in L and "sessionStorage.getItem('pp-os-files')===n)return false" in L)
check('an answer that hangs is given up','c.abort(),15000' in L and 'signal:c.signal' in L and 'clearTimeout(w);busy=false' in L)
check('a kept form keeps its age for the two-devices check','f.pp310=true' in L and 'if(!f.pp310)born.set' in K)
check('phone: the load handler is code, not a part of a comment',re.search(r"^\s*addEventListener\('load',\(\)=>\{cards\(\);place\(\);soon\(\);\}",T,re.M))
bad=[]
for f in glob.glob(WEB+'/assets/os-*.js'):
    for i,l in enumerate(open(f,encoding='utf-8'),1):
        if re.search(r"(?:^|[;{})\s])//[^'\"`]*\w(?:addEventListener|querySelectorAll|setInterval|setTimeout)\(",l):bad.append((os.path.basename(f),i))
check('no other script has code glued to a comment',not bad,bad)
_,h,_=req(o,'os/?v=pitseeriad');check('dough has one name','Tainas Peetrile' in h and 'Taigen' not in h)
_,h,_=req(o,'os/?v=fr&s=partnerid');check('Balbiino with two i','Nõo, Pepsi, Balbiino' in h)
_,h,_=req(o,'os/?v=esitlus&muuda=1');check('Estonian quotes','„number — silt”' in h and '«number' not in h)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
