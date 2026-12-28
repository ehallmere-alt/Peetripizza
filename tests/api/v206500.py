# 20.65: Robinsoni OS on the phone (265–270): the note after a save, text size, the script layer. Local files only.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,base64,time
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
SET=[]
def req(jar,path,data=None):
    h={'Cookie':'; '.join(k+'='+v for k,v in jar.items())} if jar else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    SET[:]=hd.get_all('Set-Cookie') or []
    for v in SET:
        k,x=v.split(';')[0].split('=',1)
        if x in ('','deleted'):jar.pop(k,None)
        else:jar[k]=urllib.parse.unquote(x)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
note=lambda h:(lambda m:m.groups() if m else None)(re.search(r'<i id="n65" hidden data-k="([^"]*)" data-x="([^"]*)" data-t="(\d\d:\d\d)"',h))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
os.makedirs(PD,exist_ok=True);json.dump({'at':int(time.time())+3600,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
o={};c,h,_=req(o,'os/')
check('the login page has no script layer of the phone work saved','data-k=' not in h)
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
check('logging in leaves no note','pp_os_teade' not in o,o)
pg=lambda q:req(o,'os/?v='+q)[1]
T=csrf(pg('pitseeriad'))
def post(**d):
    d['csrf']=T;c,h,hd=req(o,'os/',d);return hd.get('Location','')
def after(**d):
    loc=post(**d);return note(req(o,'os/'+loc.replace('./','').split('#')[0])[1]),loc
# --- 269 ---
n,l=after(action='fr-demo-add')
check('a silent action now says it',n and n[0]=='ok' and n[1]=='Näidised lisatud.',(n,l))
check('the note is told once',note(pg('frantsiis')) is None)
n,l=after(action='fr-demo-del')
check('without the tick nothing is removed and it says so',n and n[:2]==('bad','Märgi enne linnuke.'),(n,l))
n,l=after(action='fr-demo-del',sure='1');check('examples removed',n and n[:2]==('ok','Näidised eemaldatud.'),n)
n,l=after(action='nd206',on='1');check('examples switch',n and n[0]=='ok',n)
after(action='nd206')
n,l=after(action='bk-link',on='1');check('brand link switch',n and n[0]=='ok',n);after(action='bk-link')
n,l=after(action='rc-del',r='olematu',sure='1');check('deleting what is not there is not a success',n and n[0]=='bad',n)
n,l=after(action='task-del',id='olematu');check('an action without an answer = nothing changed',n is None or n[0]=='bad' or 'ok=' in l,(n,l))
loc=post(action='nd206',on='1');ck=[x for x in SET if x.startswith('pp_os_teade=')]
check('the note lives a minute, not readable by scripts',ck and 'httponly' in ck[0].lower() and 'samesite=lax' in ck[0].lower() and 'Max-Age=60' in ck[0],ck)
o['pp_os_teade']=str(int(time.time())-300)+'.ok.';check('an old note is ignored',note(pg('punktid')) is None)
o['pp_os_teade']=str(int(time.time()))+'.ok.'+base64.urlsafe_b64encode(b'<script>x</script>"').decode().rstrip('=')
h=pg('punktid');check('the text of the note is escaped','<script>x' not in h and note(h) and '&lt;script&gt;' in note(h)[1],note(h))
o['pp_os_teade']='x';check('a broken note is ignored',note(pg('punktid')) is None)
h=req(o,'os/?v=pitseeriad&ok=taskbad')[1]
m=re.search(r'<div class="msg[^"]*"[^>]*>',h);check('a failure is no longer a green message',m and ' ok' not in m.group(0),m and m.group(0))
# --- 270 ---
h=pg('veel');check('three sizes, the usual one chosen',h.count('&amp;tekst=')==3 and re.search(r'class="s0"[^>]*aria-current',h) and not re.search(r'<body class="[^"]* tx\d',h) and not bad(h))
h=pg('veel&tekst=2');check('chosen and kept in this phone',re.search(r'<body class="[^"]* tx2"',h) and o.get('pp_os_tekst')=='2',o.get('pp_os_tekst'))
check('works on every page',re.search(r'<body class="[^"]* tx2"',pg('aruanne')))
pg('veel&tekst=9');check('an unknown size changes nothing',o.get('pp_os_tekst')=='2')
pg('punktid&tekst=0');check('only the page with the choice changes it',o.get('pp_os_tekst')=='2')
pg('veel&tekst=0');check('back to the usual size',o.get('pp_os_tekst')=='0' and not re.search(r'<body class="[^"]* tx\d',pg('punktid')))
h=pg('pitseeriad');check('Seaded has the row','Teksti suurus' in h and '#tekst' in h)
# --- 265–268: the script and what it must not keep ---
check('style and script are on the page','os-telefon-v206500.js' in h and 'os-telefon-v206500.css' in req(o,'os/?v=pitseeriad&css=eraldi')[1])
js=open(WEB+'/assets/os-telefon-v206500.js').read()
nv=re.search(r'const never=/(.+?)/;',js).group(1)
check('passwords, contacts, complaints, contracts are never kept',all(re.match(nv,a) for a in ('owner-login','kb-save','mgr-add','contacts','sms-save','yl54','fk59-save')) and 'input[type=password],input[type=email],input[type=tel]' in js and 'lepingud|partnerid' in js)
ask="fetch('../assets/os-login-v20200.css',{method:'HEAD',cache:'no-store',signal:c.signal})" # v21.0.24: «is the server there», an empty question
check('nothing leaves the browser',js.count(ask)==1 and not re.search(r'fetch\(|XMLHttp|sendBeacon|innerHTML',js.replace(ask,'')))
check('no inline style on the page','style="' not in h)
for f in (PD+'/owner-site-v1847.json',):
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
