# 20.2: Robinsoni OS pack 3 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»): login page, Seaded on the phone,
# Frantsiis page names, recipes first. Local files only. Run after tests/api/setup.sh.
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
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
for pid in (47,65):
    json.dump({'days':{D(i):{'n':198,'m':198000,'mn':198,'p':198,'h':{'0':98,'12':100},'z':{'Margherita':30}} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'a%09d'%pid:{'seen':now-20,'kind':'Android','version':'20.0.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
json.dump({'agent':{'seen':now-9000,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-65.json','w'))
M=lambda j:{'d':D(j),'at':(now-j*86400)*1000,'n':str(100+j),'t':5,'s':5,'p':2 if j==1 else 5}
json.dump({'r':{'live-%024d'%j:M(j) for j in range(1,6)}},open(PD+'/ratings-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/')
check('login: password with «Näita», no kitchen or OS layers loaded',c==200 and not bad(h) and 'id="opw-show"' in h and 'os-login-v20200.js' in h and 'os-seaded-v20200.css' not in h and 'class="loginform"' in h)
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
c,h=page('');check('after login the login files are gone',c==200 and 'os-login-v20200' not in h)
c,h=page('?v=pitseeriad');s=h[h.find('class="sl202"'):];s=s[:s.find('</ul>')]
check('Lülitid: one row per switch, all off here',c==200 and not bad(h) and s.count('<li')==10 and s.count('väljas')==10,s[:300])
check('Lülitid: the table is still there for the computer','<details class="lt19100" id="lulitid" open>' in h and 'class="sc19100"' in h)
sms=h[h.find('id="sms"'):];sms=sms[:sms.find('</section>')]
check('SMS without an account: no counters, no empty «Viimased»','seadistamata' in sms and 'See kuu' not in sms and 'Viimased' not in sms and 'name="sms_user"' in sms,sms[:400])
for q,t in [('fr&s=lepingud','Lepingud'),('fr&s=koolitus','Koolitus'),('fr&s=partnerid','Partnerid'),('fr&s=zzz','Frantsiis')]:
    c,h=page('?v='+q);check('header name: '+t,not bad(h) and '<h1>'+t+'</h1>' in h,(c,re.findall('<h1>.*?</h1>',h)))
c,h=page('?v=retseptid');check('Retseptid: recipes before «Pildista neid»',c==200 and not bad(h) and 0<h.find('aria-label="Retseptid"')<h.find('id="mn450"'),(h.find('aria-label="Retseptid"'),h.find('id="mn450"')))
c,h=page('?v=brand');check('Bränd: no Juhataja anywhere = one line',c==200 and not bad(h) and 'Ühelgi pitseerial pole juhatajat.' in h and 'Juhatajat pole' not in h)
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
