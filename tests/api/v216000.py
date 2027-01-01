# 21.0.60: a remembered phone that opens the address from a chat is not asked for the password; milk is «Piim (laktoos)».
# Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(path,jar=None,data=None,site=None):
    h={}
    if jar:h['Cookie']='; '.join(k+'='+v for k,v in jar.items())
    if site:h.update({'Sec-Fetch-Site':site,'Sec-Fetch-Mode':'navigate','Sec-Fetch-Dest':'document'})
    r=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data).encode() if data else None,headers=h)
    try:x=op.open(r)
    except urllib.error.HTTPError as e:x=e
    t=x.read().decode();ck=x.headers.get_all('Set-Cookie') or []
    if jar is not None:
        for v in ck:
            m=re.match(r'(PEETRI_\w+)=([^;]*)',v)
            if m:jar[m[1]]=m[2]
    return x.status if hasattr(x,'status') else x.code,t,ck
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
DEV=PD+'/owner-devices-v18490.json'
if os.path.exists(DEV):os.remove(DEV)
def login(j):
    _,h,_=req('os/',j);return req('os/',j,{'action':'owner-login','csrf':re.search(r'name="csrf" value="([^"]+)"',h)[1],'password':'omanik-test-123','remember':'1'})[0]
j={};check('login, remembered',login(j)==303 and 'PEETRI_OWNER' in j,j.keys())
hop=lambda t:(re.search(r'http-equiv="refresh" content="0;url=([^"]+)"',t) or [0,''])[1].replace('&amp;','&')
for s in('cross-site','none'):
    c,t,ck=req('os/?v=tooted&p=30',None,None,s)
    check('OS from outside (%s): our own step, no password, no new session'%s,c==200 and hop(t)=='./?v=tooted&p=30&_k=1' and 'password' not in t and not ck,(c,t[:300],ck))
c,t,_=req('os/'+hop(t)[2:],dict(j),None,'same-origin');check('the step opens the page, still logged in',c==200 and 'name="password"' not in t and 'Tooted' in t,t[:200])
c,t,_=req('os/?v=tooted&_k=1',None,None,'none');check('a phone nobody remembers: one step, then the password; the step is not in «tagasi»',c==200 and 'name="password"' in t and '_k' not in (re.search(r'name="tagasi" value="([^"]*)"',t) or [0,'?'])[1],t[:200])
c,t,_=req('os/',dict(j),None,'cross-site');check('cookies came along: no step',not hop(t) and 'name="password"' not in t)
c,t,_=req('os/?v=%22%3E%3Cscript%3E&a[]=1',None,None,'none');check('a strange address stays text','<script>' not in t and hop(t).startswith('./?'),t[:400])
c,t,ck=req('',None,None,'cross-site');check('kitchen from outside: our own step',hop(t)=='./?_k=1' and not ck,t[:200])
c,t,_=req('?_k=1',None,None,'same-origin');check('kitchen nobody remembers: the login form',c==200 and 'name="password"' in t,t[:200])
c,t,_=req('os/');check('a browser that tells nothing: as before',not hop(t) and 'name="password"' in t)
c,t,_=req('os/',None,{'action':'x'},'cross-site');check('a sent form is never repeated',not hop(t))
j2=dict(j);j2.pop('PEETRI_OS');a=json.load(open(DEV))['devices'];n=len(a)
req('os/',j2,{'action':'x'}) # a session without the login
k={'PEETRI_OWNER':j['PEETRI_OWNER']}
p=subprocess.run(['php','-r','$_COOKIE["PEETRI_OWNER"]=$argv[2];require $argv[1]."/auth/bootstrap.php";require_once $argv[1]."/auth/owner-v1847.php";pp18490_owner_device_add();echo count(pp18490_owner_devices());',WEB,k['PEETRI_OWNER']],capture_output=True,text=True)
check('the same phone again is still one phone',p.stdout.strip()==str(n),(p.stdout,p.stderr,n))
g=open(WEB+'/auth/os-retsept-v203000.php',encoding='utf-8').read();check('milk is «Piim (laktoos)», never lactose alone',"'piim'=>['Piim (laktoos)'" in g and "'Laktoos'" not in g)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
