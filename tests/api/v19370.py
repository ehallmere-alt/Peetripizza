# 19.37: Robinsoni OS → Tainas (owner 18.12 «Улучшим», all six). «Viimased tellimused» on top, rows open the pizzeria,
# pizzerias that ordered nothing go to one line «Ei tellinud», honest «tellimata» before 15:05, site keys in plain words,
# «Kes kui palju tellis» styles in a new file (phones cached old os-v1923.css).
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime

def os_css(html,name):  # 19.65: always-on OS stylesheets live in os-base-*-v19650.css (tools/os-css-bundle.py)
    import pathlib
    if name in html: return True
    a=pathlib.Path(__file__).resolve().parents[2]/'app/peetripizza/assets'
    return any(b in html and ('/* == '+name+' == */') in (a/b).read_text(encoding='utf-8') for b in ('os-base-a-v19650.css','os-base-b-v19650.css'))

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
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>50,'name'=>'Keila']];")
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
tz=datetime.timezone(datetime.timedelta(hours=2));now=datetime.datetime.now(tz);today=now.date()
od=[];d=today
while len(od)<2:
    if d.isoweekday() in (1,3,5):od.append(d)
    d-=datetime.timedelta(days=1)
last,prev=od[0],od[1]
# Kose ordered on the previous order day with site keys «gluteenivaba30» and «kylmutatud»; Keila is visible (file) but ordered nothing
json.dump({prev.isoformat():{'i':{'jahutatud':10,'gluteenivaba30':1,'kylmutatud':1},'n':1,'t':'14:39'}},open(PD+'/dough-site-days-65.json','w'))
json.dump({},open(PD+'/dough-site-days-50.json','w'))
c,html=req(o,'os/?v=tainas')
check('Tainas opens',c==200 and 'Fatal' not in html and 'Warning' not in html and 'Notice' not in html,html[:400])
check('(6) «Viimased tellimused» above «Kes kui palju tellis»','id="tainas81"' in html and 'id="kes60"' in html and html.index('id="tainas81"')<html.index('id="kes60"'))
t=html.split('id="tainas81"')[1].split('</details>')[0] if 'id="tainas81"' in html else ''
k=html.split('id="kes60"')[1].split('</section>')[0] if 'id="kes60"' in html else ''
check('(6) row opens the pizzeria','class="go37" href="?v=koht&amp;id=65"' in t,t[:800])
check('(4) only Kose is a row; Keila (seen, nothing ordered) in one line «Ei tellinud»',t.count('<tr><th><a class="go37"')==1 and 'class="none37"><b>Ei tellinud</b> <a href="?v=koht&amp;id=50">Keila</a></p>' in t,t[-700:])
check('(4) no dashes-only row for Keila; Kolde (not seen) stays in the «tellimusi ei näe» line','>Keila</a></th>' not in t and '1 pitseeria: tellimusi ei näe' in t,t[-500:])
early=last==today and now.strftime('%H:%M')<'15:05'
if early:check('(3) before 15:05 on an order day: grey «Täna kuni 15:05 · tellinud 0/2», no red','class="wait37">Täna kuni 15:05 · tellinud 0/2<' in t and 'tellimata' not in t,t[:500])
else:check('(3) after the cut-off: red «2 tellimata»','class="miss37">2 tellimata</b>' in t and 'wait37' not in t,t[:500])
check('(5) plain words in Viimased tellimused','1 gluteenivaba 30 cm · 1 külmutatud' in t and 'gluteenivaba30' not in t and 'kylmutatud' not in t,t)
k=k.replace('\u00a0',' ') # v20.28: a part is not broken over two lines
check('(5) plain words in Kes kui palju tellis','10 vanni</b>' in k and '1 gluteenivaba 30 cm · 1 külmutatud' in k and 'kylmutatud' not in k,k)
check('(1) new stylesheet and fresh ?v= for os-v1923.css',os_css(html,'os-dough-v19370.css') and os_css(html,'os-v1923.css') and 'os-v1923.css?v=19.4.0' not in html)
css=open(WEB+'/assets/os-dough-v19370.css',encoding='utf-8').read()
check('(1)(2) CSS: list without bullets/underline, no glued «−» on the title','ul.dq41l>li{list-style:none' in css and 'text-decoration:none' in css and '#tainas81>summary h2::after{content:none' in css)
check('no customer data on the page','customerPhone' not in html and 'customerAddress' not in html)
for f in [PD+'/dough-site-days-65.json',PD+'/dough-site-days-50.json',LOC,OWNER]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
