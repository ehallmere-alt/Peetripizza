# 21.0.20: the missing pizzeria passwords in one place (Pitseeriad -> #paroolid).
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

bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ')
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>66,'name'=>'Aardla']];")
php=lambda c:subprocess.run(['php','-r',c],capture_output=True,text=True).stdout.strip()
now=int(time.time());os.makedirs(PD+'/os-feed',exist_ok=True);PW=PD+'/os-pass-v19750.json';KEY=A+'/web/d1/peetri_vault.key'
def put(i,live=0,feed={}):
    json.dump({'t':{'seen':live,'mode':'live','live_at':live,'version':'21.0.20'}},open(PD+'/heartbeat-%d.json'%i,'w'));json.dump(feed,open(PD+'/os-feed/%d.json'%i,'w'))
json.dump({'at':now,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
if os.path.exists(PW):os.remove(PW)
put(47,live=now);put(65);put(66)
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
box=lambda h:(re.search(r'<details class="panel pr212".*?</details>',h,re.S) or [''])[0]
c,h=page('?v=punktid');check('Täna: the link opens the list',c==200 and not bad(h) and '<a href="?v=kohad&amp;paroolid=1#paroolid">2 vajab parooli</a>' in h,re.findall('.{80}vajab parooli',h))
c,h=page('?v=kohad');b=box(h);check('Pitseeriad: a field for each, not for the one whose tablet is on',c==200 and not bad(h) and '2 pitseeriat vajab parooli' in b and 'name="pw[65]"' in b and 'name="pw[66]"' in b and 'pw[47]' not in b and ' open>' not in b.split('<summary')[0],b[:600])
check('the browser may not fill its own password',b.count('autocomplete="new-password"')==2 and 'on loa andnud' in b)
c,h=page('?v=kohad&paroolid=1');check('from the link it is open',' open>' in box(h).split('<summary')[0])
T=csrf(h)
c,_,hd=req(o,'os/',{'csrf':T,'action':'r75','what':'many','pw[65]':'','pw[66]':' '});check('nothing typed: says so',c==303 and 'ok=r75none' in hd['Location'] and not os.path.exists(PW),hd['Location'])
c,_,hd=req(o,'os/',{'csrf':T,'action':'r75','what':'many','pw[65]':'salajane-65','pw[66]':'','pw[999]':''});raw=open(PW).read() if os.path.exists(PW) else ''
check('typed ones are saved encrypted, empty ones skipped','ok=r75many' in hd['Location'] and list(json.loads(raw))==['65'] and 'pv1:' in raw and 'salajane' not in raw,(hd['Location'],raw))
c,_,hd=req(o,'os/',{'csrf':T,'action':'r75','what':'many','pw[999]':'x'});check('a strange pizzeria is refused','ok=r75bad' in hd['Location'] and '999' not in json.load(open(PW)),hd['Location'])
P=json.load(open(PW));P['65']['bad']=now;json.dump(P,open(PW,'w'))
c,h=page('?v=kohad');check('a wrong password comes back to the list','Parool on vale' in box(h) and 'pw[65]' in box(h) and 'salajane' not in h,box(h))
req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'});c,h,_=req(m,'os/?v=kohad&paroolid=1')
before=open(PW).read();c2,_,_=req(m,'os/',{'csrf':csrf(h) if 'name="csrf"' in h else '','action':'r75','what':'many','pw[65]':'vargus'})
check('Juhataja: no list, cannot save',c==200 and not bad(h) and 'pr212' not in h and open(PW).read()==before)
put(65,live=now);put(66,live=now);c,h=page('?v=kohad');check('nobody needs one: no box',c==200 and 'pr212"' not in h)
for f in [LOC,OWNER,PW,PD+'/owner-site-v1847.json']+[PD+'/'+n%i for i in(47,65,66) for n in('heartbeat-%d.json','os-feed/%d.json')]:
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
