# 18.46: "Jäta see seade meelde" - remembered kitchen device. Mock upstream only (run after tests/api/setup.sh).
import urllib.request,urllib.parse,urllib.error,json,re,os,glob,sys
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
PD=A+'/web/d1/d2/peetripizza/private_data';WEB=A+'/web/d1/d2/peetripizza'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def mode(m):open(A+'/mode.txt','w').write(m)
def req(jar,path,method='GET',data=None,form=False,headers=None):
    h=dict(headers or {})
    c='; '.join(f'{k}={v}' for k,v in jar.items() if v)
    if c:h['Cookie']=c
    body=None
    if data is not None:
        body=urllib.parse.urlencode(data).encode() if form else json.dumps(data).encode()
        h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    r=urllib.request.Request(BASE+path,data=body,method=method,headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF|PEETRI_REMEMBER)=([^;]*)',v)
        if m:jar[m.group(1)]=('' if 'expires=Thu, 01 Jan 1970' in v or m.group(2) in ('','deleted') else m.group(2))
    return code,txt,hd
def login(jar,remember):
    c,html,_=req(jar,'');csrf=re.search(r'name="csrf" value="([^"]+)"',html).group(1)
    d={'csrf':csrf,'pizzeria_id':'65','password':'right-pass'}
    if remember:d['remember']='1'
    return req(jar,'','POST',d,form=True),html
def time_passes():
    # simulate the 15 s / 60 s pause between background logins
    for f in glob.glob(PD+'/remember/*.json'):
        r=json.load(open(f));r['ok_at']=0;r['fail_at']=0;json.dump(r,open(f+'.t','w'));os.replace(f+'.t',f)
def session_file(jar):
    return PD+'/sessions/sess_'+jar['PEETRI_STAFF']
# v19.71: session files are written encrypted (vault key outside the web folder); read and change them like the app
import subprocess
def vault(mode,data):
    return subprocess.run(['php',os.path.dirname(os.path.abspath(__file__))+'/vault-worker.php',WEB+'/auth/bootstrap.php',mode],input=data,capture_output=True,text=True).stdout
def sread(path):
    # the server may still be writing the session file at the end of the last request: wait for a whole one
    import time
    for _ in range(30):
        raw=open(path).read()
        if raw.startswith('pv1:') and vault('open',raw):return vault('open',raw)
        time.sleep(0.1)
    return vault('open',open(path).read())
def rewrite(path,a,b):
    new=vault('seal',sread(path).replace(a,b))
    open(path,'w').write(new)
import tempfile
# login attempts are limited per IP (8 / 15 min); earlier suites already used some
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
mode('ok')
# 1. form shows the checkbox, on by default
jar={}
c,html,_=req(jar,'')
check('login form has "Jäta see seade meelde", checked',re.search(r'name="remember" value="1" checked',html),c)
# 2. login with remember -> cookie + encrypted file, no plain password anywhere
(c,_,_),_=login(jar,True)
check('login with remember -> 303 + PEETRI_REMEMBER cookie',c==303 and len(jar.get('PEETRI_REMEMBER',''))==43,(c,jar))
files=glob.glob(PD+'/remember/*.json')
check('one remember file on server',len(files)==1,files)
blob=open(files[0]).read() if files else ''
check('remember file has no plain password and no token',('right-pass' not in blob) and (jar.get('PEETRI_REMEMBER','x') not in blob),blob[:200])
check('remember folder closed to the web (.htaccess)',os.path.isfile(PD+'/remember/.htaccess'))
# 3. our own session lost (cookie gone) -> dashboard comes back without the form
jar2={'PEETRI_REMEMBER':jar['PEETRI_REMEMBER']}
c,html,_=req(jar2,'')
check('session lost -> remembered device opens dashboard',c==200 and 'pp-wait-csrf' in html and 'Logi sisse</h1>' not in html,c)
c,txt,_=req(jar2,'api/live.php')
check('restored session reads LIVE',c==200 and json.loads(txt).get('ok'),(c,txt[:200]))
# 4. peetripizza.ee session expired -> live.php logs in again in the background
sf=session_file(jar2);raw=open(sf).read();s=sread(sf)
check('session file is encrypted (no plain token on disk)',raw.startswith('pv1:') and 'upstream-token' not in raw,raw[:60])
check('session file keeps upstream token',('upstream-token-123456789' in s),s[:120])
rewrite(sf,'upstream-token-123456789','upstream-token-EXPIRED00');time_passes()
c,txt,_=req(jar2,'api/live.php')
check('expired peetripizza.ee token -> background login, LIVE still 200',c==200 and json.loads(txt).get('ok'),(c,txt[:200]))
check('session holds the new upstream token',('upstream-token-123456789' in sread(sf)))
# 5. without remember: expired upstream -> "Logi sisse" (?aegus=1) really opens the form (was a loop back to dashboard)
jar3={}
(c,_,_),_=login(jar3,False)
check('login without remember -> no PEETRI_REMEMBER',c==303 and not jar3.get('PEETRI_REMEMBER'),jar3)
sf3=session_file(jar3);rewrite(sf3,'upstream-token-123456789','upstream-token-EXPIRED00')
c,txt,_=req(jar3,'api/live.php')
check('not remembered + expired -> 401 upstream_session_expired',c==401 and 'upstream_session_expired' in txt,(c,txt))
c,html,_=req(jar3,'?aegus=1')
check('?aegus=1 while logged in -> login form with notice (no loop)',c==200 and 'Sessioon aegus' in html and 'name="password"' in html,(c,html[:200]))
# 6. remembered + ?aegus=1 -> logs in again and goes back to the dashboard
time_passes()
c,_,hd=req(jar2,'?aegus=1')
check('remembered + ?aegus=1 -> 303 back to the dashboard',c==303,c)
# 7. logout forgets the device
c,html,_=req(jar2,'');m=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html)
c,_,_=req(jar2,'','POST',{'action':'logout','csrf':m.group(1) if m else ''},form=True)
check('logout -> remember cookie cleared and file deleted',not jar2.get('PEETRI_REMEMBER') and not glob.glob(PD+'/remember/*.json'),(jar2,glob.glob(PD+'/remember/*.json')))
c,html,_=req({'PEETRI_REMEMBER':jar['PEETRI_REMEMBER']},'')
check('old remember cookie after logout -> login form',c==200 and 'name="password"' in html,c)
# 8. password changed on the site -> device forgotten, form shown
jar4={};login(jar4,True)
check('second remembered login ok',len(jar4.get('PEETRI_REMEMBER',''))==43,jar4)
time_passes()
mode('down')
jar5={'PEETRI_REMEMBER':jar4['PEETRI_REMEMBER']}
c,html,_=req(jar5,'')
# 19.9: a remembered tablet no longer gets the password form while the site is down: it waits and retries itself
check('site down -> waiting page (no form), device still remembered',c==200 and 'Ühendan' in html and 'name="password"' not in html and glob.glob(PD+'/remember/*.json'),c)
mode('ok')
# 18.47: the owner hid the pizzeria -> a remembered tablet does not log in again and is forgotten
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
mode('ok');jh={};before=set(glob.glob(PD+'/remember/*.json'))
(c,_,_),_=login(jh,True);time_passes();mine=set(glob.glob(PD+'/remember/*.json'))-before
OV=PD+'/owner-locations-v1847.json'
json.dump({'added':[],'hidden':[65],'names':{}},open(OV,'w'))
jh2={'PEETRI_REMEMBER':jh.get('PEETRI_REMEMBER','')}
c,html,_=req(jh2,'')
check('hidden pizzeria: remembered tablet gets the login form',c==200 and 'name="password"' in html,c)
check('hidden pizzeria: its remember file deleted',len(mine)==1 and not any(os.path.exists(f) for f in mine),mine)
os.remove(OV)
print(f'\n{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
