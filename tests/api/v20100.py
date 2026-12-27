# 20.1: Robinsoni OS pack 2 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»): another pizzeria in one tap,
# Aruanne side by side, month report header, one period in Tooted, unknown is not «lahti», «Kõigil puudu» once.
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
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
c,h=page('?v=koht&id=47');j=h[h.find('class="jump201"'):];j=j[:j.find('</details>')]
check('pizzeria: the list has the other pizzeria, not this one',c==200 and not bad(h) and 'id=65' in j and 'Kose' in j and 'id=47' not in j,j)
c,h=page('?v=aruanne');t=h[h.find('class="two20"'):]
check('Aruanne: Pitseeriad and Populaarsemad pitsad in one row',c==200 and not bad(h) and 0<t.find('pz92')<t.find('pop21')<t.find('class="dl87"') and h.count('<div')==h.count('</div>'),(h.count('<div'),h.count('</div>')))
c,h=page('?v=kuu');check('month report: usual header, no empty «Kuidas telliti»',c==200 and not bad(h) and '<h1>Kuu aruanne</h1>' in h and 'Kuidas telliti' not in h and 'Mida müüdi' in h)
c,h=page('?v=tooted');s=h[h.find('id="muudi60"'):]
check('Tooted: only pizzas sold = no tabs with 0',c==200 and not bad(h) and 'tabs580' not in s and 'Margherita' in s)
check('Tooted: one period switch on the page',h.count('class="pmini60"')==1 and 'id="grupid320"' in h,h.count('class="pmini60"'))
c,h=page('?v=koduleht');s=h[h.find('class="k93grid'):h.find('id="mitu96"')]
check('Koduleht: unknown is not counted as open',c==200 and not bad(h) and '<b>1 / 2</b><span>online' in h and s.count('>Offline <span>1</span></h3>')==1 and s.count('>Offline</b>')==1 and s.count('Kõik müügil')==1,s[:700])
c,h=page('?v=frantsiis');s=h[h.find('id="valmis"'):];s=s[:s.find('</details>')]
check('Valmis 6.01?: missing everywhere is said once',c==200 and not bad(h) and 'Kõigil puudu' in s and s.count('Juhataja')==1 and s.count('Leping')==1 and '<li>' not in s,s)
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
