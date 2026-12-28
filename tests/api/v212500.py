# 21.0.25: copies of what the owner entered in Robinsoni OS: a damaged file repairs itself, a day can be taken back.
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
D=PD+'/os-koopia';REC=PD+'/recipes-v19250.json';FR=PD+'/frantsiis-v19280.json';INV=PD+'/os-arved-v19960.json';MGR=PD+'/os-managers-v1894.json'
import shutil
rd=lambda f:open(f,encoding='utf-8').read()
def wr(f,s):os.makedirs(os.path.dirname(f),exist_ok=True);open(f,'w',encoding='utf-8').write(s)
A1=json.dumps({'list':{'aaaaaaaa':{'name':'Proovipitsa üks'}}},ensure_ascii=False);A2=json.dumps({'list':{'aaaaaaaa':{'name':'Proovipitsa kaks'}}},ensure_ascii=False)
wr(REC,A1);wr(FR,'{"lepingud":{}}');wr(INV,'{"n":7}');wr(MGR,'{"list":{}}')
j={};c,h,hd=req(j,'os/');check('the login page makes no copies',not os.path.exists(D))
req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,hd=req(j,'os/?v=pitseeriad');DAY=sorted(os.path.basename(x) for x in glob.glob(D+'/20*'))[-1];cs=csrf(h)
check('opening the OS keeps a copy of the day',c==200 and 'Proovipitsa üks' in rd(D+'/'+DAY+'/recipes-v19250.json') and 'Proovipitsa üks' in rd(D+'/viimane/recipes-v19250.json'))
check('no copies of logins, passwords, managers, complaints',not [f for f in glob.glob(D+'/*/*') if re.search(r'manager|pass|device|kaebus|epoch|login|auth|seed',f)] and not re.search(r"'(os-managers|os-pass|owner-devices|kaebused|notify)",rd(WEB+'/auth/os-koopia-v212500.php')))
check('the copy is only for the server',oct(os.stat(D+'/viimane/recipes-v19250.json').st_mode)[-3:]=='600')
check('Seaded has it, with the day','Võta varukoopiast tagasi' in h and 'value="'+DAY+'"' in h and 'OS-i varukoopiad' in h)
wr(REC,A2);os.utime(REC,(time.time()+5,)*2);req(j,'os/?v=pitseeriad')
check('a change goes to the last copy, the day stays','kaks' in rd(D+'/viimane/recipes-v19250.json') and 'üks' in rd(D+'/'+DAY+'/recipes-v19250.json'))
# damage
for name,bad in (('cut in the middle',A2[:20]),('emptied',''),('zeroes',A2[:10]+'\0'*30)):
    wr(REC,bad);c,h,hd=req(j,'os/?v=pitseeriad')
    check(name+': repaired and said',rd(REC)==A2 and 'Fail oli rikutud, taastasin varukoopia: Retseptid ja omahind' in h,rd(REC)[:60])
    c,h,hd=req(j,'os/?v=pitseeriad');check(name+': said once','taastasin varukoopia' not in h)
check('the damaged file is kept aside',os.path.exists(D+'/rikutud/recipes-v19250.json'))
wr(FR,'{"lepi');c,b,hd=req(j,'os/',{'csrf':cs,'action':'fr-save','s':'pakkumised','title':'Uus pakkumine','partner':'X'})
check('a save over a damaged file does not lose the rest',isinstance(json.loads(rd(FR)).get('lepingud'),(dict,list)),rd(FR)[:200])
wr(INV,'');req(j,'os/?v=punktid');check('invoice numbers survive too',rd(INV)=='{"n":7}')
wr(MGR,'{"li');req(j,'os/?v=punktid');check('managers are never brought back',rd(MGR)=='{"li')
os.remove(MGR)
f2=PD+'/os-kkk-v205500.json';wr(f2,'{"x');req(j,'os/?v=punktid');check('no copy: left alone',rd(f2)=='{"x');os.remove(f2)
# by hand
back=lambda m,d,jar=j,t=None:req(jar,'os/',{'csrf':t or cs,'action':'ko-tagasi','mis':m,'paev':d})
c,b,hd=back('retseptid',DAY);check('a day is taken back',c==303 and 'üks' in rd(REC) and 'kaks' in rd(D+'/enne/recipes-v19250.json'))
back('retseptid','enne');check('and that too',  'kaks' in rd(REC))
b4=rd(REC)
for m,d in (('retseptid','2020-01-01'),('retseptid','../..'),('retseptid','viimane'),('arved',DAY),('',''),('os-managers',DAY)):back(m,d)
back('retseptid',DAY,t='vale');check('nothing else can be asked',rd(REC)==b4 and rd(INV)=='{"n":7}')
c,h,hd=req(j,'os/?v=pitseeriad');check('the list says what was done',re.search(r'ko125l.*Retseptid ja omahind, enne eelmist',h) is not None)
check('invoices, QR codes and the schedule are not on the list',not re.search(r'<option value="(arved|qr|ajakava)',h) and 'Arved</option>' not in h)
for i in range(1,20):wr(D+'/2026-01-%02d/recipes-v19250.json'%i,A1)
shutil.rmtree(D+'/'+DAY);req(j,'os/?v=punktid');ds=[os.path.basename(x) for x in glob.glob(D+'/20*')]
check('14 days are kept',len(ds)==14 and DAY in ds and '2026-01-01' not in ds,ds)
# the writer itself
t=tempfile.mkdtemp()+'/a.json'
r=subprocess.run(['php','-r','require $argv[1]."/auth/bootstrap.php";file_put_contents($argv[2],"{\\"a\\":1234567890}");$h=fopen($argv[2],"c+");$o=stream_get_contents($h);var_dump(pp_rewrite($h,json_encode("\\xff"),$o));echo file_get_contents($argv[2]);var_dump(pp_rewrite($h,"{}",$o));echo file_get_contents($argv[2]);',WEB,t],capture_output=True,text=True).stdout
check('an unwritable value keeps the old text',r.replace('\n','')=='bool(false){"a":1234567890}bool(true){}',r)
if os.path.exists('/dev/full'):
    r=subprocess.run(['php','-r','require $argv[1]."/auth/bootstrap.php";$h=fopen("/dev/full","c+");var_dump(pp_rewrite($h,"{}",""));',WEB],capture_output=True,text=True).stdout
    check('a full disk is a failure, not a success','bool(false)' in r,r)
shutil.rmtree(D)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')+[OWNER,LOC,REC,FR,INV]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
