# 19.50: Robinsoni OS → Täna «Meelespea»: the owner's own reminders; Juhataja and logged out see nothing.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time,struct,zlib
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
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
    return code,txt,hd.get('Location','')
def mreq(jar,path,fields,files):
    b='----pp'+str(time.time()).replace('.','');body=b''
    for k,v in fields:body+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v)).encode()
    for k,(fn,data,ct) in files.items():body+=('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\nContent-Type: %s\r\n\r\n'%(b,k,fn,ct)).encode()+data+b'\r\n'
    body+=('--%s--\r\n'%b).encode()
    r=urllib.request.Request(BASE+path,data=body,method='POST',headers={'Cookie':jar['c'],'Content-Type':'multipart/form-data; boundary='+b})
    try:resp=op.open(r);return resp.status,resp.headers.get('Location','')
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location','')
def png(w=40,h=30):
    raw=b''.join(b'\x00'+bytes([200,60,40])*w for _ in range(h))
    ch=lambda t,d:struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d)&0xffffffff)
    return b'\x89PNG\r\n\x1a\n'+ch(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))+ch(b'IDAT',zlib.compress(raw))+ch(b'IEND',b'')
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
RJ=lambda:json.load(open(PD+'/recipes-v19250.json'))['list']
byname=lambda n:[k for k,r in RJ().items() if r['name']==n]
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
c,html,_=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
MF=PD+'/owner-memo-v19480.json'
if os.path.exists(MF):os.remove(MF)
c,h,_=req(o,'os/?v=punktid')
check('Täna: Meelespea with the first reminder (Apple Pay)',c==200 and 'id="meelespea"' in h and 'Apple Pay ja Google Pay' in h and 'os-memo-v19480.css' in h,h[:300])
check('Meelespea is outside the live block, under it (v19.67: money and pizzerias first)',h.find('id="meelespea"')>h.find('id="pp18490-live"')>0 and h.find('id="meelespea"')>h.find('Uueneb iga minut ise'))
t=csrf(h)
c,_,l=req(o,'os/',{'csrf':t,'action':'memo-add','text':'Helista <b>Woltile</b>'})
check('add -> back to Täna',c==303 and 'v=punktid&ok=memo' in l and l.endswith('#meelespea'),l)
J=json.load(open(MF))['m'];check('saved with the first one, tags stripped',len(J)==2 and any(x['t']=='Helista b Woltile /b' for x in J.values()) and 'applepay' in J,J)
c,h,_=req(o,'os/?v=punktid&ok=memo');check('shows both, message','Helista b Woltile /b' in h and 'Lisatud meelespeale' in h and '2 meeldetuletust' in h)
c,_,l=req(o,'os/',{'csrf':t,'action':'memo-add','text':'   '});check('empty refused','ok=memobad' in l and len(json.load(open(MF))['m'])==2)
c,_,l=req(o,'os/',{'csrf':t,'action':'memo-del','mid':'applepay'});check('Tehtud removes','ok=memo0' in l and 'applepay' not in json.load(open(MF))['m'])
c,h,_=req(o,'os/?v=punktid');check('first one does not come back','Apple Pay ja Google Pay' not in h and '1 meeldetuletus<' in h)
c,_,l=req(o,'os/',{'csrf':'vale','action':'memo-add','text':'x'});check('bad csrf: nothing saved',len(json.load(open(MF))['m'])==1)
# Juhataja Mari: no Meelespea, cannot write
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'})
c,h,_=req(m,'os/?v=punktid');check('Juhataja: no Meelespea',c==200 and 'meelespea' not in h and 'os-memo-v19480.css' not in h,h[:200])
req(m,'os/',{'csrf':csrf(h),'action':'memo-add','text':'juhataja'});check('Juhataja: memo-add does nothing',len(json.load(open(MF))['m'])==1)
x={};c,h,_=req(x,'os/?v=punktid');check('logged out: no Meelespea','meelespea' not in h)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
