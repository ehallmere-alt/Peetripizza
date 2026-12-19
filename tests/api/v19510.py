# 19.51: Peetri / Pappa logo on the side pages and in Robinsoni OS (Bränd download, Juhataja header). Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,tempfile,subprocess
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    try:r=op.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status;t=r.read();hd=r.headers
    except urllib.error.HTTPError as e:code=e.code;t=e.read();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    try:t=t.decode()
    except UnicodeDecodeError:pass
    return code,t
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',A+'/web/d1/peetri_owner_auth.php'],check=True)
open(A+'/web/d1/peetri_locations.php','w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
o={};c,h=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h=req(o,'os/?v=pitseeriad');t=csrf(h)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Kaks','password':'juhataja-kaks-1','mgr_ids[]':['47','65']})
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Peeter','password':'juhataja-peeter-1','mgr_ids':['47']})
req(o,'os/',{'csrf':t,'action':'brand','id':'65','brand':'pappa','back':'kohad'})
# 5 Bränd
c,h=req(o,'os/?v=brand')
check('Bränd: green logo download',c==200 and 'peetri-logo-green-v19480.png' in h and 'Roheline, valgel taustal' in h,c)
c,b=req({},'assets/peetri-logo-green-v19480.png');check('green logo file served',c==200 and isinstance(b,bytes) and b[:4]==b'\x89PNG',c)
c,b=req({},'assets/peetri-logo-green-160-v19480.png');check('small green logo served',c==200 and isinstance(b,bytes) and b[:4]==b'\x89PNG',c)
# owner: no brand logo next to «Robinsoni OS» (both brands)
c,h=req(o,'os/');check('owner: no juhataja logo','pp19480-oslogo' not in h)
# 6 Juhataja
def mgr(pw):
    m={};c,h=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return req(m,'os/')[1]
h=mgr('juhataja-peeter-1');check('Peetri juhataja: Peetri logo',('class="pp19480-oslogo" src="../assets/peetri-logo-square-v185.png"' in h or '<span class="h58-logo"><img src="../assets/peetri-logo-square-v185.png"' in h) and 'logo-v19480.css' in h,h[:200]) # 19.65: header of 19.59
h=mgr('juhataja-mari-1');check('Pappa juhataja: Pappa logo, never green',('class="pp19480-oslogo" src="../assets/pappa-logo-96-v1848.png"' in h or '<span class="h58-logo"><img src="../assets/pappa-logo-96-v1848.png"' in h) and 'peetri-logo-square' not in h)
h=mgr('juhataja-kaks-1');check('two brands: no logo','pp19480-oslogo' not in h and 'Robinsoni OS' in h)
# 4 tracking (no login)
c,h=req({},'tracking.php');check('tracking: logo instead of words',c==200 and 'pp19480-track' in h and '<strong>Peetri Pizza</strong>' not in h,c)
# 3 Abi without a session: Peetri logo, no session cookie made
c,h=req({},'abi.php');check('abi: Peetri logo, page opens with no session',c==200 and 'peetri-logo-green-160-v19480.png' in h)
print(f'{sum(res)}/{len(res)} passed');raise SystemExit(0 if all(res) else 1)
