# 20.35: the kitchen page sends its layers as a few glued files, for a device that asked (?kiire=1). Run after tests/api/setup.sh.
import re,os,glob,tempfile,shutil,urllib.request,urllib.parse,urllib.error,subprocess
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);jar={};res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(path,data=None):
    body=urllib.parse.urlencode(data).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':'; '.join(k+'='+v for k,v in jar.items())})
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'([A-Za-z_]+)=([^;]*)',v);jar[m.group(1)]=m.group(2)
    return code,txt,hd
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
c,h,_=req('');t=re.search(r'name="csrf" value="([^"]+)"',h).group(1)
req('',{'csrf':t,'pizzeria_id':'65','password':'right-pass'})
files=lambda h:re.findall(r'(?:href|src)="assets/([^"?]+\.(?:css|js))\?',re.sub(r'(?s)<!--.*?-->','',h))
c,sep,_=req('dashboard.php');S=files(sep)
check('default: every layer is its own file, as before',c==200 and len(S)>130 and 'kitchen-all-' not in sep,(c,len(S)))
check('default: no cookie is set','pp_kiire' not in jar)
c,fast,hd=req('dashboard.php?kiire=1');F=files(fast) # 20.63: a fifth glued file, the two layers after the Pappa-only style
check('?kiire=1: a few files',c==200 and len(F)<20 and sum('kitchen-all-' in f for f in F)==5,(c,F))
ck=[v for v in hd.get_all('Set-Cookie') or [] if 'pp_kiire' in v]
check('the device remembers it, for this app only',ck and 'HttpOnly' in ck[0] and 'path=/peetripizza' in ck[0],ck)
# the glued files hold exactly the layers of the separate page, in the same order
def spread(fs):
    out=[]
    for f in fs:out+=re.findall(r'^/\* == (\S+) == \*/$',open(WEB+'/assets/'+f,encoding='utf-8').read(),re.M) if f.startswith('kitchen-all-') else [f]
    return out
for k in ('css','js'):
    a=[f for f in S if f.endswith(k)];b=spread([f for f in F if f.endswith(k)]);check(k+': same layers, same order',a==b,[x for x in zip(a,b) if x[0]!=x[1]][:3])
strip=lambda h:re.sub(r'<link rel="stylesheet"[^>]*>|<script src="[^"]*"[^>]*></script>|<meta name="pp-wait-csrf"[^>]*>','',h)
check('the rest of the page is the same',strip(sep)==strip(fast))
c,h,_=req('dashboard.php');check('next opening without the address: still fast',files(h)==F)
for f in F:
    c,b,_=req('assets/'+f)
    if c!=200:check('file opens '+f,False,c)
# a changed or missing piece: that run goes out as separate files
p=WEB+'/dashboard.php';old=open(p,encoding='utf-8').read()
open(p,'w',encoding='utf-8').write(old.replace('assets/otsas-v19350.js?v=19.35.0','assets/otsas-v19350.js?v=99.0.0'))
c,h,_=req('dashboard.php');G=files(h);open(p,'w',encoding='utf-8').write(old)
check('a new version of one layer: scripts go out separately, styles stay glued',sorted(spread(G))==sorted(spread(F)) and 'kitchen-all-js' not in h and h.count('kitchen-all-')==4,len(G))
b=WEB+'/assets/kitchen-all-b-v20350.css';shutil.move(b,b+'.x');c,h,_=req('dashboard.php');shutil.move(b+'.x',b)
check('a missing glued file is never asked for','kitchen-all-b-' not in h and sorted(spread(files(h)))==sorted(spread(F)))
d=WEB+'/auth/kitchen-bundle-andmed-v20350.php';shutil.move(d,d+'.x');c,h,_=req('dashboard.php');shutil.move(d+'.x',d)
check('no list at all: the page as before',c==200 and files(h)==S,c)
c,h,_=req('dashboard.php?kiire=0');check('?kiire=0: separate files again',files(h)==S and jar.get('pp_kiire')=='0')
c,h,_=req('dashboard.php');check('and it stays off',files(h)==S)
r=subprocess.run(['python3',A+'/../../tools/kitchen-bundle.py','--check',WEB],capture_output=True,text=True);check('bundles match their sources',r.returncode==0,r.stdout+r.stderr)
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
