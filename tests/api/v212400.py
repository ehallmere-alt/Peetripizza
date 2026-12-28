# 21.0.24: the login ended in the middle of the work: back to the same page, and the lost change is said.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
JS=open(WEB+'/assets/os-telefon-v206500.js',encoding='utf-8').read();CSS=open(WEB+'/assets/os-telefon-v206500.css',encoding='utf-8').read()
PW='omanik-test-123'
def php(code,*a):
    p=subprocess.run(['php','-r','require $argv[1]."/auth/os-telefon-v206500.php";require $argv[1]."/auth/os-tagasi-v212400.php";'+code,WEB,*a],capture_output=True,text=True)
    return p.stdout if p.returncode==0 else 'ERR '+p.stdout+p.stderr
back=lambda q:php('echo pp212400_back($argv[2]);',q)
note=lambda hd:next((v for v in hd.get_all('Set-Cookie') or [] if v.startswith('pp_os_teade=') and '.bad.' in v),'')
hid=lambda h,n:(re.search(r'name="%s" value="([^"]*)"'%n,h) or [None,None])[1]

check('a page comes back as it was',back('v=tooted&p=30')=='v=tooted&p=30',back('v=tooted&p=30'))
check('old messages and downloads do not come back',back('v=retsept&r=5&ok=1&ok2=a&err=1&foto=1&pdf=x')=='v=retsept&r=5',back('v=retsept&r=5&ok=1&ok2=a&err=1&foto=1&pdf=x'))
check('nothing without a page, no files',[back(q) for q in ('','p=30','v=excel&p=30','v=kb-img&i=1','v=rc-img&r=1')]==['']*5)
check('an odd address is dropped',back('v[]=tooted')=='' and back('v=tooted%0d%0aX:1')=='' and back('v='+'a'*500)=='')
check('only inside the OS',back('//evil.example/?v=tooted')=='' and back('v=//evil.example').startswith('v=%2F%2F'),back('v=//evil.example'))

# a link opened without a login
j={};c,h,hd=req(j,'os/?v=tooted&p=30')
check('the login page keeps the address',hid(h,'tagasi')=='v=tooted&amp;p=30' and 'Pärast seda avaneb soovitud leht' in h and 'kadus' not in h,h[-900:])
c,b,hd=req(j,'os/?v=tooted&p=30',{'csrf':csrf(h),'action':'owner-login','password':'vale','tagasi':'v=tooted&p=30'})
check('a wrong password keeps it too','Vale parool' in b and hid(b,'tagasi')=='v=tooted&amp;p=30')
c,b,hd=req(j,'os/',{'csrf':csrf(b),'action':'owner-login','password':PW,'tagasi':'v=tooted&p=30'})
check('after the login the same page',c==303 and hd['Location']=='./?v=tooted&p=30' and not note(hd),(c,hd['Location']))
j0={};c,h,hd=req(j0,'os/')
check('a plain first page says nothing more',hid(h,'tagasi')=='' and 'soovitud leht' not in h and 'aegus' not in h)
c,b,hd=req(j0,'os/',{'csrf':csrf(h),'action':'owner-login','password':PW})
check('and opens Täna',c==303 and hd['Location']=='./',hd['Location'])

# a change sent after the login ended
c,h,hd=req(j,'os/?v=punktid');old=csrf(h)
x={};c,h,hd=req(x,'os/?v=punktid',{'csrf':old,'action':'memo-add','text':'Salajane tekst 77'})
check('said: the login ended, nothing was saved',c==200 and 'Sisselogimine aegus.' in h and 'ei salvestunud' in h and hid(h,'kadus')=='1',h[-900:])
check('what was typed does not travel','Salajane' not in h)
c,b,hd=req(x,'os/?v=punktid',{'csrf':csrf(h),'action':'owner-login','password':PW,'tagasi':'v=punktid','kadus':'1'})
check('after the login the page is told',c==303 and hd['Location']=='./?v=punktid' and note(hd),hd.items())
c,h,hd=req({'c':j['c']},'os/?v=punktid');check('nothing was written','Salajane' not in h)

# a page older than the last login (remembered device)
c,b,hd=req(j,'os/?v=punktid&ok=1',{'csrf':'vana','action':'memo-add','text':'Salajane tekst 78'})
check('an old page is not ignored in silence',c==303 and hd['Location']=='./?v=punktid' and note(hd),(c,hd.items()))
c,h,hd=req(j,'os/?v=punktid');check('and nothing was written','Salajane' not in h)
c,b,hd=req(j,'os/?v=fotod',{'csrf':'vana','action':'ft-fail'})
check('uploads keep their own answer',c==200 and json.loads(b).get('err')=='Leht on vana. Laadi see uuesti.',b[:200])
c,b,hd=req({},'os/',{'csrf':'vana','action':'owner-logout'})
check('locking is not a lost change',c==200 and 'Sisselogimine aegus' not in b)

check('offline: asks the server first, then stays on the page',"navigator.onLine!==false" in JS and "method:'HEAD'" in JS and 'Internetti pole, ei salvestunud' in JS)
check('the notice has its own row in a one-line form','.dh65{flex-wrap:wrap}' in CSS and "classList.add('dh65')" in JS)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')+[OWNER,LOC]:os.remove(f)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
