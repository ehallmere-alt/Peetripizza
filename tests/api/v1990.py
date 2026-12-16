# 19.9: kitchen tablets stop asking for the password. Mock upstream only (run after tests/api/setup.sh).
#  1 one odd answer of the site (404) does not forget a remembered tablet; 3 refusals over 10 min do
#  2 "Logi sisse" (?aegus=1) on a remembered tablet never shows the form; a remembered tablet that cannot log in right
#    now gets a small waiting page that retries by itself (?parool=1 still opens the form)
#  5 short login journal (no password, no token), read by php tools/login-log.php
import json,os,glob,sys,re,subprocess,tempfile,time
sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
A=os.path.dirname(os.path.abspath(__file__))
PD=A+'/web/d1/d2/peetripizza/private_data'
APPC=A+'/web/d1/d2/peetripizza'
import importlib.util
# reuse the small HTTP helpers of v1846 without running it
src=open(A+'/v1846.py').read().split('import tempfile')[0]
ns={'__file__':A+'/v1846.py'};exec(src,ns)
req,login,mode,time_passes,session_file,rewrite,check,res=ns['req'],ns['login'],ns['mode'],ns['time_passes'],ns['session_file'],ns['rewrite'],ns['check'],ns['res']
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
LOG=PD+'/login-log-v1990.json'
def events():return [r[2] for r in json.load(open(LOG))] if os.path.exists(LOG) else []
def rec():
    f=glob.glob(PD+'/remember/*.json');return json.load(open(f[0])) if f else None
def expire(jar):
    sf=session_file(jar);s=open(sf).read();open(sf,'w').write(s.replace('upstream-token-123456789','upstream-token-EXPIRED00'))
mode('ok')
jar={};(c,_,_),_=login(jar,True)
check('remembered login ok',c==303 and len(jar.get('PEETRI_REMEMBER',''))==43,(c,jar))
check('journal: login_form',events()[-1:]==['login_form'],events())
# 1. the site answers 404 to the background login -> tablet stays remembered
expire(jar);time_passes();mode('login404')
c,txt,_=req(jar,'api/live.php')
check('site 404 on relogin -> LIVE 401 (as before)',c==401,(c,txt[:120]))
r=rec()
check('site 404 once -> device NOT forgotten',r is not None and r.get('deny_n')==1,r)
check('journal: site_401 + relogin_denied',events()[-3:-1]==['site_401','relogin_denied'],events()[-4:])
for i in range(2):
    time_passes();expire(jar);req(jar,'api/live.php')
r=rec()
check('3 refusals within minutes -> still remembered',r is not None and r.get('deny_n')==3,r)
# 2a. "Logi sisse" from the red bar right after a failed try -> back to the dashboard, no form
c,html,hd=req(jar,'?aegus=1')
check('remembered + ?aegus=1 while the site refuses -> 303 to dashboard, no form',c==303 and 'name="password"' not in html,(c,html[:150]))
check('journal: aegus_wait',events()[-1]=='aegus_wait',events()[-3:])
# 2b. our own session gone + site not letting in right now -> waiting page, not the form
jw={'PEETRI_REMEMBER':jar['PEETRI_REMEMBER']}
c,html,_=req(jw,'')
check('remembered, cannot log in now -> waiting page that retries itself',c==200 and 'Ühendan' in html and 'http-equiv="refresh"' in html and 'name="password"' not in html,(c,html[:200]))
check('waiting page has «Logi sisse parooliga»',' href="/peetripizza/?parool=1"' in html)
c,html,_=req(jw,'?parool=1')
check('?parool=1 -> the normal form',c==200 and 'name="password"' in html,c)
# 1b. refusals for more than 10 minutes -> forgotten, the form comes back
f=glob.glob(PD+'/remember/*.json')[0];r=json.load(open(f));r['deny_first']=int(time.time())-700;r['fail_at']=0;r['ok_at']=0;json.dump(r,open(f,'w'))
expire(jar);req(jar,'api/live.php')
check('refused for >10 min -> device forgotten',not glob.glob(PD+'/remember/*.json'),glob.glob(PD+'/remember/*.json'))
check('journal: denied_forgotten','denied_forgotten' in events()[-2:],events()[-3:])
c,html,_=req({'PEETRI_REMEMBER':jar['PEETRI_REMEMBER']},'')
check('forgotten device -> the password form',c==200 and 'name="password"' in html,c)
# site back: login, token expires, background login works and resets the counter
mode('ok')
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
j2={};login(j2,True);time_passes();mode('login404');expire(j2);req(j2,'api/live.php')
check('one refusal counted',(rec() or {}).get('deny_n')==1,rec())
mode('ok');time_passes();expire(j2)
c,txt,_=req(j2,'api/live.php')
check('site back -> LIVE 200 by background login',c==200 and json.loads(txt).get('ok'),(c,txt[:120]))
check('good login clears the refusal counter','deny_n' not in (rec() or {'deny_n':1}),rec())
check('journal: relogin_ok',events()[-1]=='relogin_ok',events()[-3:])
# 5. journal holds no secrets and is closed to the web
raw=open(LOG).read()
check('journal has no password, no token, no cookie',all(x not in raw for x in ['right-pass','upstream-token',j2['PEETRI_REMEMBER'],j2.get('PEETRI_STAFF','zz')]),raw[:200])
check('journal rows are [time, id, code, 6-letter device]',all(len(r)==4 and isinstance(r[0],int) and re.fullmatch(r'[a-f0-9]{6}|-',r[3]) for r in json.load(open(LOG))),raw[:200])
# php -S ignores .htaccess, so check the Apache rules that close it on the server
ht=open(APPC+'/.htaccess').read()
check('journal closed on Apache (.json denied + private_data rewrite)','json|' in ht and 'RewriteRule ^private_data' in ht)
out=subprocess.run(['php',APPC+'/tools/login-log.php'],capture_output=True,text=True)
check('php tools/login-log.php prints the journal',out.returncode==0 and 'sait keeldus' in out.stdout and 'Täna:' in out.stdout,(out.returncode,out.stdout[-300:],out.stderr[-200:]))
# logout is journaled
c,html,_=req(j2,'');m=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html)
req(j2,'','POST',{'action':'logout','csrf':m.group(1) if m else ''},form=True)
check('journal: logout',events()[-1]=='logout',events()[-3:])
print(f'\n{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
