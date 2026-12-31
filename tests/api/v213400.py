# 21.0.34: the concept of the new site 3.0 opens from Koduleht (owner 29.12). Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';D=WEB+'/private_data/sait-v213400';F=D+'/sait.html'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None,file=None):
    H={'Cookie':jar['c']} if jar.get('c') else {};body=None
    if file is not None:
        b='----pp213400';H['Content-Type']='multipart/form-data; boundary='+b
        body=b''.join(('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v)).encode() for k,v in data.items())+('--%s\r\nContent-Disposition: form-data; name="f"; filename="f"\r\nContent-Type: application/octet-stream\r\n\r\n'%b).encode()+file+('\r\n--%s--\r\n'%b).encode()
    elif data is not None:body=urllib.parse.urlencode(data,doseq=True).encode()
    try:x=op.open(urllib.request.Request(BASE+path,data=body,headers=H));code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
def send(j,t,page,u,step=700000):
    r=None
    for o in range(0,len(page),step):
        r=json.loads(req(j,'os/',{'csrf':t,'action':'sait-fail','u':u,'off':o,'size':len(page)},page[o:o+step])[1])
        if 'err' in r:break
    return r
PAGE=b'<!DOCTYPE html><html><head><title>S</title></head><body class="phone"><div id="cb"></div>'+b'x'*1500000+b'<i>LOPP</i></body></html>'
o=login('omanik-test-123');c,h,_=req(o,'os/?v=koduleht');T=csrf(h)
check('nothing yet: the card asks for the file',c==200 and not bad(h) and 'id="sait30"' in h and 'Lisa kodulehe fail' in h and 'href="?v=sait"' not in h and 'os-sait30-v213400.js' in h)
c,_,hd=req(o,'os/?v=sait');check('nothing yet: ?v=sait goes to Koduleht',c==302 and 'v=koduleht' in hd['Location'])
check('old csrf: refused',send(o,'x',PAGE,'a'*12).get('err') and not os.path.exists(F))
check('not a page: refused',send(o,T,b'PK\x03\x04'+b'y'*2000,'b'*12).get('err') and not os.path.exists(F) and not glob.glob(D+'/*.part'))
check('half a page: refused',send(o,T,PAGE[:-20],'c'*12).get('err') and not os.path.exists(F))
check('a bad name of the piece: refused',send(o,T,PAGE,'../../../abcd').get('err'))
check('a page in three pieces',send(o,T,PAGE,'d'*12)=={'done':1} and open(F,'rb').read()==PAGE)
c,h,_=req(o,'os/?v=koduleht');check('the card opens it',c==200 and not bad(h) and 'href="?v=sait">Ava sait 3.0</a>' in h and 'Lisa kodulehe fail' not in h)
c,h,hd=req(o,'os/?v=sait');P=hd['Content-Security-Policy']
check('the whole page with the way back',c==200 and 'LOPP' in h and h.index('id="os213"')<h.index('id="cb"') and h.count('id="os213"')==1 and int(hd['Content-Length'])==len(h.encode()))
check('in a sandbox, no network, not kept',len(hd.get_all('Content-Security-Policy'))==1 and 'sandbox allow-scripts' in P and 'allow-same-origin' not in P and "connect-src 'none'" in P and 'no-store' in hd['Cache-Control'])
send(o,T,b'nope'*200,'e'*12);check('a wrong file does not spoil the old one',open(F,'rb').read()==PAGE)
req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['47']})
m=login('juhataja-mari-1');c,h,_=req(m,'os/?v=sait');mt=csrf(h);check('Juhataja: no concept',c==200 and 'LOPP' not in h and 'id="sait30"' not in req(m,'os/?v=koduleht')[1])
req(m,'os/',{'csrf':mt,'action':'sait-del','sure':'1'});req(m,'os/',{'csrf':mt,'action':'sait-fail','u':'f'*12,'off':0,'size':len(PAGE)},PAGE[:900]);check('Juhataja changes nothing',open(F,'rb').read()==PAGE and not glob.glob(D+'/*.part'))
c,h,_=req({},'os/?v=sait');check('without a login: the login page',c==200 and 'LOPP' not in h and 'type="password"' in h)
req(o,'os/',{'csrf':T,'action':'sait-del'});check('no tick, not deleted',os.path.exists(F))
req(o,'os/',{'csrf':T,'action':'sait-del','sure':'1'});check('deleted',not os.path.exists(F) and 'Lisa kodulehe fail' in req(o,'os/?v=koduleht')[1])
c,h,_=req(o,'os/?v=pitseeriad&sec=andmed');check('said in Andmed',c==200 and 'Uue kodulehe 3.0 kontseptsioon' in h)
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
