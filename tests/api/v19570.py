# 19.57: Robinsoni OS + Halduskeskus «ровно, кликабельно, на миллион» (owner 18.12 «Го все», six items).
# Page markup only (the look is checked by eye and by tests/browser/run-tests.js). Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime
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
    days={(today-datetime.timedelta(days=i)).isoformat():{'n':base,'m':base*1800,'mn':base,'p':base+3,'h':{'12':base},'z':{'Margherita':5}} for i in range(0,10)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
# every owner page loads the new layer
for v in ['punktid','aruanne','kohad','pitseeriad','tooted']:
    c,h=req(o,'os/?v='+v)
    check(v+': opens, 19.57 css + js linked',c==200 and not bad(h) and 'os-million-v19570.css?v=19.57.1' in h and 'os-million-v19570.js?v=19.57.0' in h,c)
# (2) Täna: the chart says what it counts
c,h=req(o,'os/')
check('(2) Täna chart caption','<figcaption><span>Tellimused päeva jooksul</span>' in h)
# (3) Aruanne
c,h=req(o,'os/?v=aruanne&p=7')
check('(3) Aruanne opens',c==200 and not bad(h),h[:300])
check('(3) legend under the chart, one line per pizzeria','class="leg90 leg570"' in h and h.count('<li class="p0"><i></i>')>=1 and '<li class="p1"><i></i>' in h,'')
check('(3) Päevade tabel closed','<details class="panel wide daystable"><summary>' in h and '<details class="panel wide daystable" open>' not in h)
i=h.find('id="veel570"')
check('(3) «Veel aruandeid» after Populaarsemad pitsad',i>0 and h.find('Populaarsemad pitsad')<i and 'Veel aruandeid' in h)
fold=h[i:h.find('<p class="note">Ainult meie',i)] if i>0 else ''
check('(3) the rest is inside the fold',all(x in fold for x in ['id="pitsad41"','Millal on kõige rohkem tööd']) and 'id="nadal41"' not in fold,fold[:300])
check('(3) the main blocks stay on top',h.find('id="nadal41"')<i and h.find('Päevade tabel')<i)
check('(3) no Tõhusus made of dashes (no hours known)','id="tohusus"' not in h)
check('(3) Boonused still there (inside the fold)','id="boonused410"' in fold)
# (4) Pitseeriad: phone card labels, Tervis
c,h=req(o,'os/?v=kohad')
c2,h2=req(o,'os/?v=pitseeriad') # v19.74 (3): Lülitid kõrvuti lives in Seaded → Lülitid
check('(4) Lülitid kõrvuti cells carry their label',c2==200 and h2.count('<td data-l="')>=2 and 'id="lulitid"' in h2 and 'id="lulitid"' not in h,'')
check('(4) v19.74: old short list gone from Pitseeriad rows (Tervis lines take its place, see v19740)','<dl class="f93">' not in h,'')
# 19.57.1 owner 19.12 «Seaded практически не видно»: Seaded / Seadmed rows show a chevron
css=open(WEB+'/assets/os-million-v19570.css',encoding='utf-8').read()
check('(19.57.1) chevron on Seaded, Seadmed and QR rows','details.set70>summary::after' in css and 'details.t93>summary::after' in css and 'details.qr70>summary::after' in css)
check('(19.57.1) Seaded row on the pizzeria','class="b70 set70 set' in h)
# (6) Halduskeskus (kitchen side)
src=open(WEB+'/settings-pro-v1795.php',encoding='utf-8').read()
check('(6) Halduskeskus: new layer, no intro line, short empty text','admin-million-v19570.css?v=19.57.0' in src and 'class="intro"' not in src and 'Teateid pole.' in src)
for f in [PD+'/analytics-days-47.json',PD+'/analytics-days-65.json']:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');raise SystemExit(0 if all(res) else 1)
