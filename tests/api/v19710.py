# 19.71: security pack. Vault key outside the site, per-account login limit, OS login journal + "log all out",
# kitchen tablets of one pizzeria logged out from OS, Juhataja must have a pizzeria, Andmed page, daily clean-up.
# Mock upstream only (run after tests/api/setup.sh).
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,time,shutil
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
D1=A+'/web/d1';WEB=D1+'/d2/peetripizza';PD=WEB+'/private_data'
OWNER=D1+'/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    h={}
    if jar:h['Cookie']='; '.join(k+'='+v for k,v in jar.items() if v)
    body=None
    if data is not None:
        body=urllib.parse.urlencode(data,doseq=True).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS|REMEMBER|OWNER\w*))=([^;]*)',v)
        if m:jar[m.group(1)]=('' if 'expires=Thu, 01 Jan 1970' in v or m.group(2) in ('','deleted') else m.group(2))
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def rj(p):
    try:return json.load(open(p))
    except Exception:return {}
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
for f in ['login-limit-v19710.json','os-logins-v19710.jsonl','os-epoch-v19710.json','cleanup-v19710.json','os-managers-v1894.json']:
    if os.path.exists(PD+'/'+f):os.remove(PD+'/'+f)
for f in glob.glob(PD+'/remember/*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)

# 2. per-account limit: 20 wrong passwords for pizzeria 65 within the hour -> even the right one gets 429
now=int(time.time())
json.dump({'p65':[now-60]*20},open(PD+'/login-limit-v19710.json','w'))
k={};c,html,_=req(k,'');c,txt,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
check('pizzeria with 20 wrong tries in an hour is blocked (429)',c==429 and 'liiga palju' in txt,c)
json.dump({'p65':[now-3700]*20},open(PD+'/login-limit-v19710.json','w'))
k={};c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
check('tries older than an hour do not block',c==303,c)
k={};c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'wrong-pass'})
check('a wrong kitchen password is counted for that pizzeria',len(rj(PD+'/login-limit-v19710.json').get('p65',[]))==1,rj(PD+'/login-limit-v19710.json'))

# 3. OS: wrong password counted + logged without the password; right one logged
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
o={};c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'not-the-pass'})
check('wrong OS password counted for the OS account',len(rj(PD+'/login-limit-v19710.json').get('os',[]))==1,rj(PD+'/login-limit-v19710.json'))
c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
check('owner logs in',c==303,c)
lg=open(PD+'/os-logins-v19710.jsonl').read() if os.path.exists(PD+'/os-logins-v19710.jsonl') else ''
rows=[json.loads(l) for l in lg.splitlines() if l.strip()]
check('OS login journal has the wrong try and the owner login',len(rows)==2 and rows[0].get('ok') is False and rows[1].get('ok') is True,rows)
check('journal has no password and no full IP','not-the-pass' not in lg and 'omanik-test-123' not in lg and '127.0.0.1' not in lg,lg[:300])
check('a right OS password clears the counter','os' not in rj(PD+'/login-limit-v19710.json'),rj(PD+'/login-limit-v19710.json'))
c,html,_=req(o,'os/?v=pitseeriad&open=seadmed')
check('Seaded shows the login list and "Logi kõik seadmed välja"',c==200 and 'Sisselogimised' in html and 'value="os-out-all"' in html,c)
c,html,_=req(o,'os/?v=pitseeriad&open=andmed')
check('Andmed page lists what we keep and says the key is outside the site',c==200 and 'Krüpteerimise võti' in html and 'väljaspool saidi kausta' in html and 'Kaebused' in html,c)
check('Andmed page shows no customer data columns leak (no phone/email in it)','customerPhone' not in html and '@' not in re.sub(r'<[^>]+>','',html.split('Andmed')[-1])[:4000],'')

# 4. Juhataja: at least one pizzeria, password at least 10 characters
t=csrf(html)
nloc=len(re.findall(r'name="mgr_ids\[\]"',req(o,'os/?v=pitseeriad&open=juhatajad')[1]))
c,_,hd=req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'lyhike-123'[:9]})
check('Juhataja password of 9 characters is refused',c==303 and 'mgrpw' in hd.get('Location',''),hd.get('Location'))
if nloc>1:
    c,_,hd=req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1'})
    check('Juhataja without a pizzeria is refused',c==303 and 'mgrids' in hd.get('Location',''),hd.get('Location'))
c,_,hd=req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids[]':['65']})
mg=rj(PD+'/os-managers-v1894.json')
check('Juhataja with a pizzeria is saved',c==303 and 'ok=mgr' in hd.get('Location','') and any(m.get('ids')==[65] for m in mg.get('list',{}).values()),(hd.get('Location'),mg))
# an old Juhataja with an empty list sees nothing (was: everything)
mg.setdefault('list',{})['0123456789ab']={'name':'Vana','hash':subprocess.run(['php','-r','echo password_hash("vana-juhataja-1",PASSWORD_DEFAULT);'],capture_output=True,text=True).stdout,'ids':[],'at':0}
json.dump(mg,open(PD+'/os-managers-v1894.json','w'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
j={};c,h2,_=req(j,'os/');c,_,_=req(j,'os/',{'csrf':csrf(h2),'action':'owner-login','password':'vana-juhataja-1'})
c,h2,_=req(j,'os/?v=kohad')
check('Juhataja with no pizzerias logs in and sees no pizzeria',c==200 and 'value="owner-login"' not in h2 and 'id="k65"' not in h2,c)

# 5. kitchen tablets of pizzeria 65 logged out from OS
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
k={};c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass','remember':'1'})
check('kitchen tablet remembered',c==303 and k.get('PEETRI_REMEMBER') and len(glob.glob(PD+'/remember/*.json'))==1,k)
c,html,_=req(k,'dashboard.php');check('tablet works before',c==200 and 'pp-wait-csrf' in html,c)
c,html,_=req(o,'os/?v=kohad&open=65')
check('Pitseeriad shows "Logi tahvlid välja (1)"',c==200 and 'Logi tahvlid välja (1)' in html,c)
time.sleep(1.1)
c,_,hd=req(o,'os/',{'csrf':csrf(html),'action':'r70','id':'65','what':'kout'})
check('Logi tahvlid välja done',c==303 and 'ok=r70kout' in hd.get('Location',''),hd.get('Location'))
check('remember file of pizzeria 65 deleted',not glob.glob(PD+'/remember/*.json'),glob.glob(PD+'/remember/*.json'))
c,html,_=req(k,'dashboard.php')
check('the tablet session ended (no dashboard)','pp-wait-csrf' not in html,c)

# 6. "Logi kõik seadmed välja": other OS sessions end, this one stays
c,_,_=req(j,'os/');c,html,_=req(o,'os/?v=pitseeriad&open=seadmed')
time.sleep(1.1)
c,_,hd=req(o,'os/',{'csrf':csrf(html),'action':'os-out-all'})
check('os-out-all accepted',c==303 and 'osout' in hd.get('Location',''),hd.get('Location'))
c,h3,_=req(o,'os/');check('this device stays in',c==200 and 'value="owner-login"' not in h3,c)
c,h4,_=req(j,'os/');check('the Juhataja session is logged out','value="owner-login"' in h4,c)

# 1b. vault key lives outside the web folder, not in private_data
check('vault key is outside the site folder',os.path.isfile(D1+'/peetri_vault.key') and not os.path.exists(PD+'/vault-v19710.key'),os.listdir(D1))

# 7. daily clean-up: old remember file and old patch-* backup go, new ones stay
os.makedirs(PD+'/remember',exist_ok=True)
old=PD+'/remember/'+'a'*64+'.json';new=PD+'/remember/'+'b'*64+'.json'
for p,u in ((old,now-40*86400),(new,now-86400)):
    json.dump({'pid':65,'used':u},open(p,'w'));os.utime(p,(u,u))
bk=D1+'/peetri-backups';shutil.rmtree(bk,ignore_errors=True)
for n,age in (('patch-old',70),('patch-new',5),('keep-me',90)):
    os.makedirs(bk+'/'+n);open(bk+'/'+n+'/x.php','w').write('x');tt=now-age*86400;os.utime(bk+'/'+n,(tt,tt))
if os.path.exists(PD+'/cleanup-v19710.json'):os.remove(PD+'/cleanup-v19710.json')
c,_,_=req(o,'os/')
check('old remember file deleted, recent stays',not os.path.exists(old) and os.path.exists(new),os.listdir(PD+'/remember'))
check('patch-* backup older than 60 days deleted, others stay',not os.path.exists(bk+'/patch-old') and os.path.isdir(bk+'/patch-new') and os.path.isdir(bk+'/keep-me'),os.listdir(bk))
check('clean-up mark written',rj(PD+'/cleanup-v19710.json').get('n',{}).get('backups')==1,rj(PD+'/cleanup-v19710.json'))
shutil.rmtree(bk,ignore_errors=True)
for f in (new,PD+'/login-limit-v19710.json'):
    if os.path.exists(f):os.remove(f)

print('v19.71: %d/%d passed'%(sum(res),len(res)))
raise SystemExit(0 if all(res) else 1)
