# 21.0.19: «0 €» only where it is a real zero; «–» = nobody read the orders, «≥» = read last in the middle of the day.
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
now=int(time.time());mid=int(php('echo (new DateTimeImmutable("today",new DateTimeZone("Europe/Tallinn")))->getTimestamp();'))
yday=php('echo (new DateTimeImmutable("yesterday",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");')
os.makedirs(PD+'/os-feed',exist_ok=True)
D=lambda n,m:{yday:{'n':n,'m':m,'mn':n,'p':n,'h':{'12':n}}}
def put(i,live=0,feed=0,days={}):
    json.dump({'t':{'seen':live,'mode':'live','live_at':live,'version':'21.0.19'}},open(PD+'/heartbeat-%d.json'%i,'w'))
    json.dump({'ok':feed,'try':now},open(PD+'/os-feed/%d.json'%i,'w'));json.dump({'days':days},open(PD+'/analytics-days-%d.json'%i,'w'))
json.dump({'at':now,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
row=lambda h,i:txt(next((x for x in re.findall(r'<article class="point r02.*?</article>',h,re.S) if 'id=%d"'%i in x),''))
put(47,live=now,days={});put(65,feed=mid-86400*2,days={});put(66,live=mid-12*3600,days=D(3,4400))
c,h=page('?v=punktid')
check('read now, no orders: a real zero for today and yesterday',c==200 and not bad(h) and re.search(r'0 € 0 tell\. eile 0 €',row(h,47)),row(h,47))
check('not read for two days: no zero anywhere',re.search(r'– pole näha eile –',row(h,65)) and '0 €' not in row(h,65),row(h,65))
check('read last yesterday at noon: at least',re.search(r'– pole näha eile ≥ 44 €',row(h,66)),row(h,66))
put(66,feed=mid-3600,days=D(3,4400));c,h=page('?v=punktid');check('read after closing: the exact sum',re.search(r'– pole näha eile 44 €',row(h,66)),row(h,66))
c,h=page('?v=punktid&g=7');check('another period: sums, today is still not a zero',c==200 and not bad(h) and 'täna –' in row(h,65) and 'täna 0 €' in row(h,47),row(h,65))
kn=lambda h:txt((re.search(r'<div class="kn22">.*?</div>\s*<div>.*?</div>',h,re.S) or [''])[0])
c,h=page('?v=koht&id=65');check('page of the pizzeria: a dash',c==200 and not bad(h) and re.search('Täna – .*Tellimusi –',kn(h)),kn(h))
c,h=page('?v=koht&id=47');check('page of a pizzeria that was read: zero',re.search('Täna 0 € .*Tellimusi 0',kn(h)),kn(h))
for f in [LOC,OWNER,PD+'/owner-site-v1847.json']+[PD+'/'+n%i for i in(47,65,66) for n in('heartbeat-%d.json','analytics-days-%d.json','os-feed/%d.json')]:
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
