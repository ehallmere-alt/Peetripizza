# 20.6: samples in empty Robinsoni OS sections (owner 24.12 «Демо данные добавь где пусто», «Заглушки»): marked, drawn only,
# gone with real data, one button hides them, only the owner sees them. Local files only. Run after tests/api/setup.sh.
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
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
SW=PD+'/os-naidis-v20600.json'
if os.path.exists(SW):os.remove(SW)
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q,j=None):
    c,h,_=req(o if j is None else j,'os/'+q);return c,h
st=lambda h:set(re.findall(r'class="nd206 nd206-([a-z]+)"',h))
idea='id="mida28"' in page('?v=kampaaniad')[1] # v20.28: real hints stand instead of the sample
P={'?v=kampaaniad':set() if idea else {'kampaania'},'?v=kampaaniad&osa=reklaam':{'reklaam'},'?v=kampaaniad&osa=omahind':{'omahind'},'?v=arved':{'arved'},
   '?v=pitseeriad':{'teade','ulesanne','juhataja','kontakt'},'?v=tainas':{'tainas'},'?v=tooted':{'lisandid'},'?v=kaebused':{'kaebus'},
   '?v=uus':{'uus'},**{'?v=fr&s='+k:{k} for k in ('koolitus','partnerid','pakkumised','lepingud')}}
before=sorted(glob.glob(PD+'/**',recursive=True))
for q,w in P.items():
    c,h=page(q);check('empty '+q+' shows its sample',c==200 and not bad(h) and st(h)==w and h.count('<em>Näidis</em>')==len(w) and h.count('class="nd206b" inert')==len(w),(c,st(h)))
seen=set()
for q in ('?v=aruanne','?v=aruanne&t=kliendid','?v=aruanne&t=raha','?v=aruanne&t=koik','?v=hinded'):
    c,h=page(q);seen|=st(h);check(q+' has no PHP error',c==200 and not bad(h),c)
check('Aruanne: payments, bonuses and stars have samples',{'makse','boonus','hinded'}<=seen,seen)
after=[f for f in sorted(glob.glob(PD+'/**',recursive=True)) if f not in before and not re.search(r'session|sess_|\.log|\.lock|cache|cleanup|seen|site-|htaccess',f)]
check('samples write nothing into private_data',not [f for f in after if re.search(r'kampaaniad|frantsiis|recipes|arved|kaebused|notice|tasks|omahind|naidis',f)],after)
c,h=page('?v=fr&s=lepingud');check('no style attribute (CSP) and pictures from our own folder','style=' not in h[h.find('nd206'):h.find('</main>')])
c,h=page('');check('Täna: a sample never reaches the main page',c==200 and not st(h),st(h))
# real data takes the place of the sample
c,h=page('?v=pitseeriad');K=csrf(h)
req(o,'os/',{'csrf':K,'action':'task-add','text':'Pese külmik','due':'','to':['47']})
req(o,'os/',{'csrf':K,'action':'contacts-save','cn[]':['Omanik'],'cp[]':['+372 5555 1234']})
req(o,'os/',{'csrf':K,'action':'k95','what':'save','k':'','t':'Päris pakkumine','d':'','p':'7,90','from':D(0),'to':D(-6),'grp':'all','pic':'pepperoni','cost':'','rc':''})
c,h=page('?v=pitseeriad');check('a real task and a real number remove their samples',st(h)=={'teade','juhataja'},st(h))
c,h=page('?v=kampaaniad');c2,h2=page('?v=kampaaniad&osa=reklaam');check('a real campaign removes both campaign samples',not st(h) and not st(h2) and 'Päris pakkumine' in h,(st(h),st(h2)))
json.dump({'2020-05-05':{'i':{'vann':3},'n':1,'t':'10:00'}},open(PD+'/dough-site-days-65.json','w'))
c,h=page('?v=tainas');check('dough ordered once, long ago: no sample even if this period is empty',not st(h),st(h))
# one button
c,h=page('?v=pitseeriad');A=h[h.find('id="andmed"'):]
check('Seaded → Andmed has the button','<b>Tühjad kohad</b>' in A and 'value="nd206"' in A and '>Peida</button>' in A)
req(o,'os/',{'csrf':'wrong','action':'nd206','on':'0'});c,h=page('?v=arved');check('a wrong csrf changes nothing',st(h)=={'arved'})
req(o,'os/',{'csrf':K,'action':'nd206','on':'0'})
c,h=page('?v=arved');c2,h2=page('?v=pitseeriad');check('hidden everywhere with one tap',not st(h) and not st(h2) and '>Näita</button>' in h2)
req(o,'os/',{'csrf':K,'action':'nd206','on':'1'});c,h=page('?v=arved');check('and back',st(h)=={'arved'})
# a Juhataja never sees samples
req(o,'os/',{'csrf':K,'action':'mgr-add','name':'Mari Test','password':'mari-parool-123','mgr_ids[]':['47']})
j={};c,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':'mari-parool-123'})
c,h=page('?v=tooted',j);c2,h2=page('?v=fr&s=koolitus',j);check('Juhataja sees no samples',c==200 and 'opw' not in h and not st(h) and not st(h2),(c,st(h),st(h2),'opw' in h))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
