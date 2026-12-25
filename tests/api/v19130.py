# 19.13: Robinsoni OS → Täna pizzeria rows (7-day bars, less text) and Aruanne «Tühistatud» compact, «Millal klient tellida ei saanud» gone.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time

def os_css(html,name):  # 19.65: always-on OS stylesheets live in os-base-*-v19650.css (tools/os-css-bundle.py)
    import pathlib
    if name in html: return True
    a=pathlib.Path(__file__).resolve().parents[2]/'app/peetripizza/assets'
    return any(b in html and ('/* == '+name+' == */') in (a/b).read_text(encoding='utf-8') for b in ('os-base-a-v19650.css','os-base-b-v19650.css'))

BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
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
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date();now=int(time.time())
days={}
for k,m in enumerate([300,0,250,310,190,217,346]):
    d=(today-datetime.timedelta(days=6-k)).isoformat();days[d]={'n':m//25,'m':m*100,'h':{'12':m//25}}
json.dump({'days':days},open(PD+'/analytics-days-65.json','w'))
json.dump({'dev1':{'seen':now-20,'mode':'live','live_at':now-30,'version':'19.13.0'}},open(PD+'/heartbeat-65.json','w'))
json.dump({'at':now+3600,'rows':{'65':{'wait':20,'closed':False,'hours':[],'phone':'','toppings':[1,2,3],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
d1=(today-datetime.timedelta(days=2)).isoformat()
json.dump({'o':{'a1':{'x':1,'d':d1,'at':0,'n':'261214-2','m':1209,'w':'k','r':'Juust otsas'}}},open(PD+'/orders-v1881-65.json','w'))
c,html=req(o,'os/?v=punktid')
row=html.split('class="point r02')[1].split('</article>')[0] if 'class="point r02' in html else ''
check('Täna opens',c==200 and 'Fatal' not in html and 'Warning' not in html,html[:300])
check('row: open = green line «Lahti» (20.29), no «Töötab» text',row.startswith(' ok') and 'class="op29 o29-o"' in row and '>Lahti' in row and 'Töötab ·' not in row and 'class="state"' not in row,row[:400])
bars=re.findall(r'<svg class="bars13 peetri"[^>]*>(.*?)</svg>',row)
check('row: 7 bars, today marked',len(bars)==1 and bars[0].count('<rect')==7 and bars[0].count('class="t"')==1,bars)
check('row: no «toodet otsas», no tablet chip',' otsas' not in row and 'tahvlit' not in row,row[-400:])
check('row: v19.17 «eile» under today (yesterday 217 €)','<small class="y17">eile 217 €</small>' in row,row[-400:])
check('row: sum + «tell.» in the right column',re.search(r'class="today t13"><b>346 €</b><span class="s13">.*?13 tell\.',row),row[-300:])
check('new CSS linked',os_css(html,'os-v19130.css'),'')
c,html=req(o,'os/?v=aruanne')
x=html.split('id="tagasilukatud"')[1].split('</section>')[0] if 'id="tagasilukatud"' in html else '' # v19.84: «Tühistatud» → «Tagasilükatud»
check('Aruanne opens',c==200 and 'Fatal' not in html and 'Warning' not in html,html[:300])
check('Tagasilükatud: one summary line, no tiles',x and 'class="avg24">Kokku' in x and 'kpis81' not in x and 'Köök keeldus' in x and '12,09' in x,x[:500])
check('v19.17 Aruanne: no «Keskmine tšekk» / «Valmistamine»','Keskmine tšekk' not in html and 'Valmistamine' not in html,'')
check('v19.17→19.87 Aruanne: Käive in the green hero (the wave tile is gone)','<section class="hero ar87"' in html and 'class="wave17"' not in html,'')
check('v19.17→19.87 Aruanne: Päevade tabel in the bottom row under Populaarsemad pitsad',0<html.find('Populaarsemad pitsad')<html.find('Päevade tabel'),'')
c,h2=req(o,'os/?v=kuu');check('v19.17 Kuu aruanne A4: no «Keskmine tšekk» / «Valmistamine»',c==200 and 'Fatal' not in h2 and 'Keskmine tšekk' not in h2 and 'Valmistamine' not in h2,h2[:300])
check('«Millal klient tellida ei saanud» gone','id="kinni"' not in html and 'Millal klient tellida ei saanud' not in html,'')
# Tooted: one line per pizzeria, chips inside; Seaded → Köögile: «Kellele» is one line
json.dump({'toppings':{'1':'Alfredo kaste','2':'Bataat','3':'Edam'},'products':{}},open(PD+'/site-catalog-v1842.json','w'))
json.dump({'at':now+3600,'rows':{'65':{'wait':20,'closed':False,'hours':[],'phone':'','toppings':[1,2,3],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
if os.path.exists(PD+'/site-missing-since-v19580.json'):os.remove(PD+'/site-missing-since-v19580.json')
c,html=req(o,'os/?v=tooted')
# 19.58: what was already off when we first looked is «old», never «Täna otsas» (the long list is gone)
check('Tooted: old site-off products are not «Täna otsas» (19.58)',c==200 and 'id="otsas81"' in html and 'Kodulehel saab kõike tellida' in html and 'off-65' not in html,html[html.find('otsas81'):][:500])
check('new JS linked','os-v19130.js' in html,'')
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
c,html=req(o,'os/?v=pitseeriad')
check('Seaded opens',c==200 and 'Fatal' not in html and 'Warning' not in html,html[:300])
k=html.split('id="koogile"')[1] if 'id="koogile"' in html else ''
check('Kellele: one line «Kõik pitseeriad (2)», boxes folded, all checked',k.count('<span class="c13" data-all="2">Kõik pitseeriad (2)</span><u>Muuda</u>')==2 and k.count('name="to[]" value="47" checked')==2 and 'data-pick13="0"' in k,k[:600])
os.remove(LOC)
for f in [PD+'/orders-v1881-65.json',PD+'/owner-site-v1847.json']:os.remove(f)
c,html=req(o,'os/?v=aruanne')
check('no cancels → one short line (v19.84)',c==200 and 'Selles perioodis ei lükatud ühtegi tellimust tagasi.' in html,'')
if os.path.exists(OWNER):os.remove(OWNER)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
