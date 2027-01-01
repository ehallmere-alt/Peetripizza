# 21.0.88: the page travels packed, files and the empty 204 do not; an open report row always says something. Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
ok=lambda h:not bad(h) and bal(h)
day=lambda n:time.strftime('%Y-%m-%d',time.localtime(time.time()-n*86400))
import gzip
o=login('omanik-test-123')
def raw(path,**h):
    r=urllib.request.Request(BASE+path,headers={'Cookie':o['c'],**h})
    try:x=op.open(r);return x.status,x.read(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
GZ={'Accept-Encoding':'gzip, deflate, br'}
for v in('','aruanne','kohad','veel'):
    c,b,hd=raw('os/?v='+v,**GZ);c2,p,h2=raw('os/?v='+v)
    u=gzip.decompress(b).decode() if hd.get('Content-Encoding')=='gzip' else ''
    check('packed page «%s»: whole, smaller, marked'%v,c==200 and ok(u) and u.rstrip().endswith('</html>') and len(b)*3<len(u.encode()) and 'Accept-Encoding' in (hd.get('Vary') or '') and not hd.get('Content-Length'),(c,len(b),len(u),u[-80:]))
    check('without gzip «%s»: plain text'%v,c2==200 and not h2.get('Content-Encoding') and p.decode().rstrip().endswith('</html>'))
check('gzip;q=0 = plain',not raw('os/',**{'Accept-Encoding':'gzip;q=0'})[2].get('Content-Encoding'))
c,b,hd=raw('os/?v=veel',**GZ,**{'X-PP-Live':'1'});tag=hd.get('X-PP-Tag')
c2,b2,h2=raw('os/?v=veel',**GZ,**{'X-PP-Live':'1','X-PP-Have':tag or ''})
check('a live page: packed with its mark, then an empty 204',c==200 and hd.get('Content-Encoding')=='gzip' and tag and c2==204 and b2==b'' and not h2.get('Content-Encoding'),(c,tag,c2,len(b2)))
c,b,hd=raw('os/?v=excel',**GZ);check('Excel file is not packed',c==200 and not hd.get('Content-Encoding') and 'csv' in hd.get('Content-Type',''),hd.items())
# a file goes out byte for byte with its own length
data=os.urandom(300000);rid='ab12cd34'
f=PD+'/recipes-v19250/'+rid+'.jpg'
os.makedirs(os.path.dirname(f),exist_ok=True);open(f,'wb').write(data)
c,b,hd=raw('os/?v=rc-img&r='+rid,**GZ);check('a photo: byte for byte, its own length',c==200 and b==data and hd.get('Content-Length')==str(len(data)) and not hd.get('Content-Encoding'),(c,len(b),f));os.remove(f)
c,h,_=req(o,'os/?v=aruanne');i=h.find('Klientide hinded</span>')
check('a report without numbers is «pole veel» and explains itself',ok(h) and i>0 and '<b>pole veel</b>' in h[i:i+60] and 'Hindeid pole veel.' in h[i:i+900],h[i:i+300])
css=open(WEB+'/assets/os-telefon-v206500.css').read()
check('an open report row is never empty','.rp13 section.panel:has(>p.empty:only-of-type){display:block!important}' in css)
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
