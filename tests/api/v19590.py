# 19.59: Robinsoni OS header in one line (owner 19.12 «Сделай шапку солиднее и функциональнее», «Го все»): page name,
# «N/M töötab», € today, bell (Kaebused + Meelespea), lock icon; Frantsiis hub with one line. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    try:r=op.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status;t=r.read().decode();hd=r.headers
    except urllib.error.HTTPError as e:code=e.code;t=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for pid,base in [(47,30),(65,20)]:
    days={(today-datetime.timedelta(days=i)).isoformat():{'n':base,'m':base*1800,'mn':base,'p':base,'h':{'12':base}} for i in range(0,3)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
now=int(time.time())
json.dump({'t':{'seen':now,'mode':'live','live_at':now,'version':'19.59.0'}},open(PD+'/heartbeat-47.json','w'))
json.dump({'t':{'seen':now-4000,'mode':'live','live_at':now-4000,'version':'19.59.0'}},open(PD+'/heartbeat-65.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h=req(o,'os/');check('logged out: plain header, no one-line header','class="h58"' not in h and 'Robinsoni OS' in h)
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
names={'punktid':'Täna','aruanne':'Aruanne','tooted':'Tooted','kohad':'Pitseeriad','pitseeriad':'Seaded','frantsiis':'Frantsiis','veel':'Kõik lehed','tervis':'Tervis','kaebused':'Kaebused'}
for v,n in names.items():
    c,h=req(o,'os/?v='+v)
    check('%s: one-line header named «%s», css linked'%(v,n),c==200 and not bad(h) and 'class="h58' in h and '<h1>%s</h1>'%n in h and 'os-head-v19590.css' in h and 'hd59' in h,(c,h[:300]))
c,h=req(o,'os/?v=punktid')
check('(3) 1 of 2 pizzerias open, amber dot','data-st="1/2 online"' in h and 'bad58' in h,re.findall(r'<b class="os94-live[^>]*>',h))
check('(5) € today = 900 € (both pizzerias)',re.search(r'id="h58-eur"[^>]*><b>900 €</b><small>täna</small>',h),re.findall(r'id="h58-eur".{0,80}',h))
check('(4) bell: 1 Meelespea note, opens it',re.search(r'id="h58-bell"><summary[^>]*aria-label="Teated: 1".*?href="\?v=punktid#meelespea"',h),re.findall(r'id="h58-bell".{0,90}',h))
check('(2) v20.60: Seaded is an icon in the header, the lock is in Seaded and still logs out','class="h58-ico gear60" href="?v=pitseeriad"' in h and 'owner-logout' not in h.split('</header>')[0] and 'class="lk60"' in (s60:=req(o,'os/?v=pitseeriad')[1]) and 'value="owner-logout"' in s60)
check('(1) no «Robinsoni OS» title + date in the header','<h1>Robinsoni OS</h1>' not in h)
check('live script cache-busted','os-live-v1894.js?v=21.0.31' in h)
c,h=req(o,'os/?v=tainas')
check('(menu) v19.67: five tabs, Tainas under Pitseeriad (lit) with its sub-tab, no phone row, no «Veel»','class="h59-q"' not in h and re.search(r'<nav class="tabs tabs67"[^>]*>.*?t67-punktid.*?t67-aruanne.*?t67-tooted.*?t67-kampaaniad.*?t67-kohad up96" aria-current="page"',h,re.S) and re.search(r'<a href="\?v=tainas" aria-current="page"><svg.*?</svg><span>Tainas ja ost<',h) and '>Veel<' not in h.split('</header>')[0],re.findall(r'<nav class="tabs.{0,200}',h))
c,h=req(o,'os/?v=brand');check('(menu) Bränd lights Pitseeriad and the Frantsiis sub-tab','t67-kohad up96" aria-current="page"' in h and re.search(r'<a href="\?v=frantsiis" aria-current="page"><svg.*?</svg><span>Frantsiis<',h))
c,h=req(o,'os/?v=frantsiis')
check('(6) Frantsiis: no strip (21.0.61), no long text, no pills','Standardid, koolitus ja lepingud.' not in h and 'fr280-hero' not in h and 'Ühtne juhtimiskeskus' not in h and 'fr280-points' not in h and 'ROBINSONI RESTORANID · PEETRI PIZZA' not in h,h[:200])
c,h=req(o,'os/?v=kuu')
check('kuu (A4): the same header as every page (20.1), hidden in print',c==200 and 'class="h58' in h and '<h1>Kuu aruanne</h1>' in h and not bad(h))
os.remove(PD+'/heartbeat-65.json')
c,h=req(o,'os/?v=punktid');check('all started pizzerias are open -> green','data-st="Online"' in h and 'bad58' not in h and 'no216' not in h,re.findall(r'<b class="os94-live[^>]*>',h))
for f in [PD+'/analytics-days-65.json',PD+'/analytics-days-47.json',PD+'/heartbeat-47.json',LOC,OWNER]:
    try:os.remove(f)
    except FileNotFoundError:pass
print('%d/%d'%(sum(res),len(res)));raise SystemExit(0 if all(res) else 1)
