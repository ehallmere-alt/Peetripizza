# 20.3: Robinsoni OS pack 4 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»): complaint answer first,
# shorter forms, Arved, Esitlus, Video. Local files only. Run after tests/api/setup.sh.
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
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
c,h=page('?v=kaebused')
r=req(o,'os/',{'csrf':csrf(h),'action':'kb-demo-add'});c,h=page('?v=kaebused&f=koik')
ks=sorted(set(re.findall(r'v=kaebus&amp;k=(k[0-9a-f]+)',h)));T=[page('?v=kaebus&k='+k)[1] for k in ks]
check('Kaebus: example letters open',len(T)>0 and not any(bad(t) for t in T),len(T))
def known(t):return '<select name="pid"><option value="0">' in t and re.search(r'<select name="pid">.*?selected.*?</select>',t,re.S) and re.search(r'<select name="cat">.*?selected.*?</select>',t,re.S)
check('Kaebus: one line, open only while something is not known',all(('<details class="mt203">' in t)==bool(known(t)) and t.count('class="mt203"')==1 for t in T))
t=T[0];check('Kaebus: the form is whole inside the fold',all('name="%s"'%n in t[t.find('class="mt203"'):t.find('id="vastus"')] for n in ['pid','ord','cat','st']))
k=ks[0];r=req(o,'os/',{'csrf':csrf(t),'action':'kb-save','k':k,'pid':'0','ord':'','cat':'','st':'uus'});c,h=page('?v=kaebus&k='+k)
check('Kaebus: without pizzeria it is open and says so','<details class="mt203" open>' in h and 'Pitseeria valimata' in h,(r[0],h[h.find('mt203')-20:][:200]))
c,h=page('?v=kohad&open=47');s=h[h.find('aria-label="OS loeb ise"'):][:1500]
check('Pitseeriad: «OS loeb ise» folded, says «väljas»',c==200 and not bad(h) and '<details class="ls203"><summary>' in s and '>väljas</span>' in s and 'name="password"' in s,s[:300])
c,h=page('?v=kampaaniad&uus=1');f=h[h.find('name="what" value="save"'):];f=f[:f.find('</form>')]
m=f.find('class="mr203 w95">');e=f.find('</details>',m)
check('Kampaania: what is needed before «Veel»',c==200 and not bad(h) and 0<f.find('name="t"')<f.find('name="p"')<f.find('name="from"')<f.find('name="ids[]"')<m,(m,e))
check('Kampaania: the rest inside, nothing lost or doubled',all(m<f.find('name="%s"'%n)<e and f.count('name="%s"'%n)==1 for n in ['was','pic','cost','rc']) and f.count('name="kitchen"')==1)
base={'csrf':csrf(h),'action':'k95','what':'save','k':'','t':'Test pakkumine','d':'','p':'7,90','from':D(0),'to':D(-6),'grp':'all','pic':'pepperoni','cost':'','rc':'','was':''}
base.update(dict(re.findall(r'<input type="hidden" name="([^"]+)" value="([^"]*)"',h[h.find('class="f95"'):h.find('name="t"')])))
for was,want in (('9,90',True),('',False)):
    r=req(o,'os/',{**base,'was':was});loc=r[2].get('Location') or '';kk=re.search(r'k=([0-9a-z]+)',loc)
    c,h=page('?v=kampaaniad&uus=1&k='+(kk.group(1) if kk else ''))
    check('Kampaania saved; «Veel» open on edit: '+str(want),bool(kk) and 'value="Test pakkumine"' in h and ('class="mr203 w95" open' in h)==want,(r[0],loc))
c,h=page('?v=arved');check('Arved without contracts: button to Lepingud, company folded',c==200 and not bad(h) and 'href="?v=fr&amp;s=lepingud">Ava Lepingud' in h and '<details class="me96"><summary>' in h and 'name="s_iban"' in h)
c,h=page('?v=video');check('Video: own name in the header',c==200 and not bad(h) and '<h1>Video</h1>' in h,re.findall('<h1>.*?</h1>',h))
c,h=page('?v=esitlus');check('Esitlus opens',c==200 and not bad(h) and 'es480-offer' in h)
for x in glob.glob(PD+'/kaebused-v19530*')+glob.glob(PD+'/*v19950*'):
    if os.path.isfile(x):os.remove(x)
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
