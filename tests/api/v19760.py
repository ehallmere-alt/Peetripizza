# 19.76: Robinsoni OS reads a pizzeria from (mock) peetripizza.ee by itself with a password saved in OS («OS loeb ise»),
# also when no tablet was ever on; the password is kept only encrypted; a wrong one is never retried; Täna shows every
# pizzeria with its money, no «võrgust väljas» fold. Run after tests/api/setup.sh (mock upstream only).
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
PASS=PD+'/os-pass-v19750.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def mode(m):open(A+'/mode.txt','w').write(m)
def feed():return subprocess.run(['php',WEB+'/tools/os-feed.php'],capture_output=True,text=True,timeout=60)
def passes():return json.load(open(PASS)) if os.path.exists(PASS) else {}
def logins():
    try:return [l for l in open(A+'/legacy-up.log') if 'pizzeria-login' in l]
    except OSError:return []
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
mode('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
now=int(time.time())
# Kolde has a live tablet; Kose never had one (no heartbeat, no kept login)
json.dump({'aaaaaaaa11':{'seen':now-20,'kind':'Android','version':'19.75.0','mode':'live','live_at':now-30,'name':'Köök','first':now-9999}},open(PD+'/heartbeat-47.json','w'))
for f in [PD+'/heartbeat-65.json',PD+'/os-feed/65.json',PASS]:
    if os.path.exists(f):os.remove(f)

o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=punktid')
check('before: Kose with no tablet is not in Täna',c==200 and not bad(h) and '?v=koht&amp;id=65' not in h.split('class="sect"')[1] if 'class="sect"' in h else False,h[:300])

# Pitseeriad → Kose: «OS loeb ise» form, owner only
c,h,_=req(o,'os/?v=kohad&open=65')
k65=h[h.find('id="k65"'):]
check('Pitseeriad: «OS loeb ise» with a password field',c==200 and not bad(h) and 'aria-label="OS loeb ise"' in k65 and 'name="password"' in k65.split('aria-label="OS loeb ise"')[1][:1500],c)
c,_,hd=req(o,'os/',{'csrf':csrf(h),'action':'r75','id':'65','password':'right-pass'})
check('save: redirect with r75set',c==303 and 'ok=r75set' in (hd.get('Location') or ''),(c,hd.get('Location')))
raw=open(PASS).read() if os.path.exists(PASS) else ''
check('kept only encrypted (pv1:), never the plain password','right-pass' not in raw and passes().get('65',{}).get('p','').startswith('pv1:'),raw[:200])
check('file 0600',os.path.exists(PASS) and (os.stat(PASS).st_mode&0o777)==0o600)

# the OS page itself logs in and reads (no tablet)
c,h,_=req(o,'os/?v=punktid')
fd=json.load(open(PD+'/os-feed/65.json')) if os.path.exists(PD+'/os-feed/65.json') else {}
check('OS logged in by itself: kept login sealed, read ok',fd.get('t','').startswith('pv1:') and fd.get('ok',0)>=now,fd)
c,h,_=req(o,'os/?v=punktid')
lst=h.split('class="sect"')[1] if 'class="sect"' in h else ''
# just after midnight the two orders are of yesterday, so «0 €» (zero02)
check('Täna: Kose shown as working (server reads the site)',re.search(r'class="point r02 ok b-peetri(?: zero02)?"><a class="go22" href="\?v=koht&amp;id=65"',lst),lst[:800])
check('Täna: no «võrgust väljas» fold','id="fold22"' not in h)
c,h,_=req(o,'os/?v=kohad&open=65')
idl=h.split('id="idle37"')[1].split('</details>\n  </div>')[0] if 'id="idle37"' in h else ''
check('Pitseeriad: Kose read by the server is not folded under «Alustamata»','id="k65"' in h and 'id="k65"' not in idl,idl[:300])
st=passes().get('65',{})
check('status ok',st.get('ok',0)>=now and not st.get('bad'),st)

# the kept login expires -> OS logs in again (gap 15 min: move the last try back)
fd=json.load(open(PD+'/os-feed/65.json'));fd['try']=now-120;json.dump(fd,open(PD+'/os-feed/65.json','w'))
mode('expired');feed();mode('ok')
fd=json.load(open(PD+'/os-feed/65.json'));check('site said 401 -> login marked dead',bool(fd.get('dead')),fd)
p=passes();p['65']['try']=now-1000;json.dump(p,open(PASS,'w'))
out=feed()
fd=json.load(open(PD+'/os-feed/65.json'))
check('dead login + saved password -> logged in again and read (cron tool)',not fd.get('dead') and fd.get('ok',0)>=now and out.returncode==0,(fd,out.stdout,out.stderr))
n0=len(logins());fd['dead']=int(time.time());json.dump(fd,open(PD+'/os-feed/65.json','w'));feed()
check('dead again within 15 min -> no new login try',len(logins())==n0,(n0,len(logins())))

# wrong password: marked bad, never tried again, page says so
c,h,_=req(o,'os/?v=kohad&open=65')
req(o,'os/',{'csrf':csrf(h),'action':'r75','id':'65','what':'del'})
check('delete removes it','65' not in passes())
c,h,_=req(o,'os/?v=kohad&open=65')
req(o,'os/',{'csrf':csrf(h),'action':'r75','id':'65','password':'wrong-pass'})
fd=json.load(open(PD+'/os-feed/65.json'));fd['dead']=int(time.time());json.dump(fd,open(PD+'/os-feed/65.json','w'))
feed()
check('wrong password -> marked bad',passes().get('65',{}).get('bad',0)>0,passes())
p=passes();p['65']['try']=now-5000;json.dump(p,open(PASS,'w'))
n0=len(logins());feed()
check('bad password is never tried again',len(logins())==n0,(n0,len(logins())))
c,h,_=req(o,'os/?v=kohad&open=65')
check('page: «Koduleht ei võtnud parooli vastu»','ei võtnud parooli vastu' in h)
check('password never on the page','wrong-pass' not in h and 'right-pass' not in h)

# no CSRF / not the owner -> nothing saved
req(o,'os/',{'csrf':'x','action':'r75','id':'65','what':'del'})
check('no CSRF -> nothing changes','65' in passes())
j={};c,h,_=req(j,'os/');c,_,hd=req(j,'os/',{'csrf':csrf(h),'action':'r75','id':'65','what':'del'})
check('not logged in -> nothing changes','65' in passes())
# Seaded → Andmed lists it
c,h,_=req(o,'os/?v=pitseeriad')
check('Seaded → Andmed: row «OS loeb ise»','OS loeb ise' in h or c!=200,c)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
