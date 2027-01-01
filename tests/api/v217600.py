# 21.0.76: «Kes toob»: one courier for every pizzeria that is not marked. Run after tests/api/setup.sh. Nothing real is contacted.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>71,'name'=>'Saku']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
F=PD+'/os-toob-v217200.json';o=login('omanik-test-123')
ok=lambda h:not bad(h) and bal(h)
def put(d):json.dump(d,open(F,'w'));os.chmod(F,0o666)
if os.path.exists(F):os.remove(F)
P=lambda:req(o,'os/?v=toob')[1]
h=P();b=h.split('id="koik76"')[1].split('</div>')[0]
check('back to Pitseeriad',ok(h) and re.search(r'class="bk98[^>]*href="\?v=kohad"',h))
check('three couriers for all at once, no «Ei too», hidden until the script is there',re.findall('data-f76="(.)"',b)==['w','b','o'] and ' hidden>' in b and 'Kõigile 3 korraga' in b and b.count('type="button"')==3,b)
check('nothing is ticked by itself',' checked' not in h and h.split('id="todo76"')[1].split('</ul>')[0].count('<li id=')==3)
put({'47':{'w':['w'],'at':1}});h=P();check('two left: by hand',ok(h) and 'id="koik76"' not in h)
put({str(i):{'w':['w'],'at':1} for i in(47,65,71)});h=P();check('all marked: no button',ok(h) and 'id="koik76"' not in h and 'id="todo76"' not in h)
os.remove(F)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
