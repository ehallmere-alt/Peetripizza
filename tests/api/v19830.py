# 19.83: Robinsoni OS Täna hero (owner 23.12 iPhone photo on «Kuu»: «Этот график тоже сделай информативнее и выровняй все»,
# «верни иконки точек»): own money chart (euros left, average, best/today, phone copy), fair ▲▼, even widths, brand logos.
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
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
def write(pid,rng):
    days={D(i):{'n':10,'m':20000+i*10,'mn':10,'p':20,'h':{'12':4,'18':6},'z':{'Margherita':5}} for i in rng}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
# Kolde: 40 days, Kose: 10 days (connected later) -> the 30 days before have 10 pizzeria-days vs 40 now: no percent
write(47,range(0,40));write(65,range(0,10))
now=int(time.time())
for pid in (47,65):json.dump({'t%08d'%pid:{'seen':now-20,'kind':'Android','version':'19.83.0','mode':'live','live_at':now-30,'name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def hero(q):
    c,h,_=req(o,'os/?v=punktid'+q);i=h.find('<section class="hero"');j=h.find('</section>',i);return c,h,h[i:j]
CSS=open(WEB+'/assets/os-hero-v19830.css',encoding='utf-8').read()
for q in ['','&g=7','&g=30','&g=all']:
    c,h,p=hero(q)
    check('Täna%s opens with the 19.83 layer'%q,c==200 and not bad(h) and p!='' and 'os-hero-v19830.css?v=19.83.0' in h,c)
c,h,p=hero('&g=7')
check('Nädal: own chart, wide + phone copy','class="cols c830 w830"' in p and 'class="cols c830 n830"' in p)
ax=[int(v.replace(' ','')) for v in re.findall(r'class="tick" x="\d+" y="[\d.]+" text-anchor="end">([\d ]+) €<',p.split('class="cols c830 n830"')[0])]
check('Nädal: euros on the axis, even steps of 1/2/5×10^k',len(ax)>=3 and ax[0]==0 and len(set(b-a for a,b in zip(ax,ax[1:])))==1 and str(ax[1]).strip('0') in ('1','2','25','5'),ax)
check('Nädal: every day written, the value on every column',p.count('class="lbl')>=14 and len(re.findall(r'class="tick"[^>]*>[EKTNRLP] \d',p))>=14,p.count('class="lbl'))
check('Nädal: average line + tile, today lighter','class="avg830"' in p and '<li class="avg">' in p and 'now830' in p)
check('Nädal: ▲▼ shown (both periods full)','class="d69' in p)
check('tiles Keskm. · Parim (the total is the big number, v20.26)','<ul class="sum830">' in p and '<span>Kokku</span>' not in p and 'Parim päev' in p)
c,h,p=hero('&g=30')
check('Kuu: no ▲▼ when the period before had too little data',"class=\"d69" not in p and 'eelmise perioodi kohta andmeid pole' in p,re.findall(r'class="vs69">.{0,200}',p))
check('Kuu: last date always written',re.search(r'text-anchor="end">%s<'%re.escape('%d.%d'%(today.day,today.month)),p),re.findall(r'class="tick"[^>]*>(\d+\.\d+)<',p)[-3:])
check('Kuu: only best (and today, if apart) written',2<=p.count('class="lbl')<=4,p.count('class="lbl'))
c,h,p=hero('&g=all')
check('Kogu aeg: chart, no ▲▼',('class="cols c830 w830"' in p) and 'class="d69' not in p)
c,h,p=hero('')
check('Täna: phone copy of the day line next to the old one','class="race cum96 ch800 n800"' in p and 'class="race cum96"' in p)
check('CSS: full-width switch and tiles, light ▲▼, one chart per screen','nav.seg90{display:grid!important;grid-template-columns:repeat(4,1fr)' in CSS and 'dl.facts{display:grid!important;grid-template-columns:1fr 1fr' in CSS and '.d69{color:#a6f0c4!important' in CSS and 'svg.c830.n830{display:block!important}' in CSS)
check('brand logos back on the rows (overrides 19.74)','main img.bl95[src*="brand-peetri"]{display:inline-block!important}' in CSS and 'class="bl95"' in h)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
