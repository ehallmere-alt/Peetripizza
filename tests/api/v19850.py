# 19.85: Robinsoni OS → Seaded → Lülitid did not open (owner 23.12 iPhone: «Не открывается lulitid»).
# Every menu line must have a section with the same key (id or data-st19-sec), and os-v19190.js must match by that key.
# Local files only. Run after tests/api/setup.sh.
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
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
now=int(time.time())
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=pitseeriad')
check('Seaded opens',c==200 and not bad(h),c)
nav=h.split('<nav class="st19-nav"')[1].split('</nav>')[0]
keys=re.findall(r'data-st19="([^"]+)"',nav)
secs=re.findall(r'<section class="[^"]*\bst19-sec\b[^"]*" id="([^"]+)"(?: data-st19-sec="([^"]+)")?',h)
skeys=[k or i for i,k in secs]
check('menu has Lülitid','lulitid' in keys,keys)
check('every menu line has its section',all(k in skeys for k in keys),(keys,skeys))
check('Lülitid section: own key, table keeps #lulitid','id="lulitid74" data-st19-sec="lulitid"' in h and '<details class="lt19100" id="lulitid" open>' in h)
check('new script version','os-v19190.js?v=20.48.0' in h)
JS=open(WEB+'/assets/os-v19190.js',encoding='utf-8').read()
check('script matches by data-st19-sec',"getAttribute('data-st19-sec')" in JS and 'key(secs[i])===id' in JS and 'key(s)===id' in JS)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
