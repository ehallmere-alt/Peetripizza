# 19.98: Robinsoni OS (owner 24.12 «Кнопку назад сделай красивее везде», «На плитке добавь график», «компактнее»): one back
# button on every page, 7-day money columns on the pizzeria tile, compare choice as one button, a pizzeria read by the
# server itself is not «Pole veel alustanud». Local files only. Run after tests/api/setup.sh.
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
tz=datetime.timezone(datetime.timedelta(hours=2))
# Tallinn «today» as the app sees it
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
days={D(i):{'n':4,'m':(i+1)*10000,'mn':4,'p':4,'h':{'12':4}} for i in range(0,14)};days[D(3)]={'n':0,'m':0,'h':{}}
json.dump({'days':days},open(PD+'/analytics-days-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
c,h=page('?v=koht&id=47')
check('pizzeria page opens with the new layer last',c==200 and not bad(h) and 'os-koht-v19980.css?v=19.98.0' in h,c)
tile=h[h.find('<section class="kh22'):];tile=tile[:tile.find('</section>')]
bars=re.findall(r'<b>([^<]*)</b><svg width="100%" height="(\d+)"',tile)
check('tile: 7 columns, today last, an empty day is a dash',[b[0] for b in bars]==['700','600','500','–','300','200','100'] and '<li class="now98"><b>100</b>' in tile,bars)
check('tile: column heights follow the money',[int(b[1]) for b in bars]==[56,48,40,2,24,16,8],bars)
check('no style="" (page CSP)','style="' not in tile)
check('no tablet and no server feed: not started','Pole veel alustanud' in tile)
g=h[h.find('id="graafik"'):];g=g[:g.find('</section>')]
check('compare: one button with the current choice, three links inside',re.search(r'<details class="cmp98" id="vordle98"><summary><small>Võrdle</small><b>Eelmine [EKTNRLP]</b></summary><nav class="cl98" aria-label="Võrdle">',g) and len(re.findall('<a ',g[g.find('class="cl98"'):g.find('</details>')]))==3,g[:1500])
c,h=page('?v=koht&id=47&kd=7')
check('7 päeva: what it is compared with, no choice','<span class="cmp98 off98"><small>Võrdlus</small><b>Eelmised 7 p</b></span>' in h and 'id="vordle98"' not in h)
os.makedirs(PD+'/os-feed',exist_ok=True)
json.dump({'ok':int(time.time())},open(PD+'/os-feed/47.json','w'))
c,h=page('?v=koht&id=47');check('server reads the orders itself: Töötab','class="state op29' in h and 'Pole veel alustanud' not in h and '>Tahvel pole võrgus' not in h,re.findall(r'<span class="state">.*?</span>',h))
json.dump({'ok':int(time.time())-900},open(PD+'/os-feed/47.json','w'))
c,h=page('?v=koht&id=47');check('old server data does not count as working','andmed kodulehelt' not in h)
json.dump({'days':{}},open(PD+'/analytics-days-47.json','w'))
c,h=page('?v=koht&id=47');check('no money yet: no empty chart',c==200 and not bad(h) and 'class="wk98"' not in h)
for q,to in [('?v=koht&id=47','?v=punktid'),('?v=koht&id=999','?v=punktid'),('?v=kuu','?v=aruanne'),('?v=fr&s=lepingud','?v=frantsiis'),('?v=esitlus','?v=frantsiis'),('?v=arved','?v=frantsiis'),('?v=muuk&id=47','?v=kohad#s7047'),('?v=uus','?v=kohad'),('?v=video','?v=kampaaniad&amp;osa=reklaam'),('?v=pitseeriad','?v=pitseeriad'),('?v=kaebused&seaded=1','?v=kaebused'),('?v=brand','?v=frantsiis')]:
    c,h=page(q);check('back button: '+q,c==200 and not bad(h) and re.search(r'<a class="bk98[^"]*" href="'+re.escape(to)+'"',h) and not re.search(r'>\s*(←|‹) (Täna|Aruanne|Frantsiis|Pitseeriad|Seaded|Kaebused)',h),re.findall(r'<a class="bk98.*?</a>',h)[:2])
# 19.99: the same button on the kitchen's side pages (abi and juhend open without a login)
for f,label in [('abi.php','Tellimused'),('juhend.php','Tagasi')]:
    c,h,_=req({},f);check('19.99 back button: '+f,c==200 and not bad(h) and re.search(r'<a [^>]*bk99[^>]*><i aria-hidden="true"><svg.*?</i><span>'+label+'</span></a>',h) and '← ' not in h and 'back-v19990.css?v=19.99.0' in h,re.findall(r'<a [^>]*bk99.*?</a>',h))
for f in ['settings-pro-v1795','health-v1795','devices-v1795','analytics-pro-v1795','site-sync-v1833','check','dough']:
    src=open(WEB+'/'+f+'.php',encoding='utf-8').read();check('19.99 back button: '+f,'pp19990_back(' in src and 'back-v19990.css?v=19.99.0' in src and '>← ' not in src)
check('19.99 the kitchen main screen does not load it','back-v19990' not in open(WEB+'/dashboard.php',encoding='utf-8').read())
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
