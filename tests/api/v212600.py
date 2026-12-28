# 21.0.26: the same OS page open on two devices: an old tab does not put back what was changed elsewhere (the script; the scenario itself is a browser one).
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
JS=open(WEB+'/assets/os-kaks-v212600.js',encoding='utf-8').read()
j={};c,h,hd=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
mark=lambda h:[(re.search(r'name="action" value="([^"]*)"',f) or [0,''])[1]+str(re.findall(r'<input type="hidden" name="(?!csrf)([^"]+)" value="([^"]*)"',f)) for f in re.findall(r'<form\b[^>]*method="post".*?</form>',h,re.S)]
for v in ('esitlus&muuda=1','pitseeriad','kkk','kohad','kampaaniad&uus=1','punktid'):
    a=req(j,'os/?v='+v)[1];b=req(j,'os/?v='+v)[1]
    check(v+': the script is there and finds the same forms again','os-kaks-v212600.js' in a and len(mark(a))>0 and mark(a)==mark(b))
check('it reads only its own page and sends nothing itself',JS.count('fetch(')==1 and 'fetch(location.pathname+location.search,' in JS and not re.search(r'XMLHttp|sendBeacon|innerHTML|localStorage|method:',JS))
check('passwords and files are not looked at','hidden|submit|button|image|reset|file|password' in JS)
check('a failed look saves as before',".catch(()=>'')" in JS and 'c.abort(),4000' in JS)
check('a confirmation is never given to a text the person has not seen','al-save|kk-save|ra-save' in JS and 'Vaata üle ja vajuta uuesti' in JS)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')+[OWNER,LOC]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
