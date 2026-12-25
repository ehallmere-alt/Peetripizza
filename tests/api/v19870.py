# 19.87: Robinsoni OS → Aruanne «супер вау» (owner 23.12, all 6 from the mock-up): green hero with the periods, Käive,
# ▲▼ «enne N €» and the money chart; Tellimusi · Pitsasid · Hinne in a row; pizzerias as a share; top 5 pizzas with %;
# Päevade tabel · Kuu A4 · Excel in one row. Local files only. Run after tests/api/setup.sh.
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
def cut(h,start,end):
    i=h.find(start)
    return h[i:h.find(end,i)] if i>=0 else ''
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
for f in glob.glob(PD+'/orders-v1881-*.json')+glob.glob(PD+'/ratings-*.json')+glob.glob(PD+'/analytics-days-*.json'):os.remove(f)
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
PZ={'Margherita':30,'Pepperoni':20,'Peetri':15,'Bolognese':10,'Mafioso':8,'Primavera':5}
# 47: 30 000 c a day, 65: 10 000 c a day, both in this week and the week before → comparable, Kolde = 75 %
for pid,m in ((47,30000),(65,10000)):
    json.dump({'days':{D(i):{'n':10,'m':m,'mn':10,'p':12,'h':({} if i==7 else {'12':5,'18':5}),'z':PZ,'ps':140,'pn':10} for i in range(0,14)}},open(PD+'/analytics-days-%d.json'%pid,'w'))  # v20.18: day 7 has no hours = compared whole at any time of day
json.dump({'r':{'live-'+'a'*24:{'d':D(2),'at':(now-2*86400)*1000,'n':'1','t':5,'s':4,'p':4},'live-'+'b'*24:{'d':D(9),'at':(now-9*86400)*1000,'n':'2','t':5,'s':5,'p':5}}},open(PD+'/ratings-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=aruanne&p=7')
check('Aruanne opens with the 19.87 layer',c==200 and not bad(h) and 'os-aruanne-v19870.css?v=19.87.0' in h,h[:300])
hero=cut(h,'<section class="hero ar87"','</section>')
check('(1) hero holds the five periods, 7 päeva current',hero.count('?v=aruanne&amp;p=')==5 and re.search(r'p=7" aria-current="true">7 päeva<',hero),hero[:800])
check('(1) old period bar and white Käive tile gone','class="pbar69"' not in h and 'kpis92' not in h)
check('(1) Käive big = 7 × 400 € = 2 800 €','<b class="big">2 800 €</b>' in hero,hero[:1500])
check('(1) «enne» with the same week before (= 0%)','enne 2 800 €' in hero and '= 0%' in hero,hero[:1500])
check('(2) money chart inside the hero, wide + phone copy','svg class="cols c830 w830"' in hero and 'svg class="cols c830 n830"' in hero and 'data-tip=' in hero)
check('(2) weekend behind the columns (2 days × 2 copies)',hero.count('class="we870"')==4,hero.count('class="we870"'))
check('(2) Keskm. päevas + Peetri legend','Keskm. päevas' in hero and 'Parim päev' in hero)
kp=cut(h,'<section class="kp87"','</section>')
check('(3) three numbers in a row','>Tellimusi<' in kp and '>Pitsasid<' in kp and '>Hinne<' in kp and '<b>140</b>' in kp,kp)
check('(3) star ▲▼ in points (4,3 now vs 5,0 before)','▼ 0,7' in kp,kp)
pt=cut(h,'<ol class="pt87">','</ol>')
check('(4) pizzerias with share %, Kolde first 75 %, Kose 25 %',pt.find('Kolde Selver')<pt.find('Kose') and '>75%<' in pt and '>25%<' in pt,pt[:1500])
check('(4) no medals, no minutes','rank92' not in h and ' min ·' not in pt and ' min<' not in pt)
check('(4) «osa käibest»','osa käibest' in h)
pz=cut(h,'<ol class="pz87">','</ol>')
check('(5) top 5 pizzas, the 6th only on the computer (v20.7), share %',pz.count('<li>')==5 and 0<=pz.find('class="pc207"')<pz.find('Primavera') and '>34%<' in pz,pz[:900])
check('(5) link to the rest','Kõik 6 pitsat ja muud tooted' in h)
dl=cut(h,'<nav class="dl87"','</nav>')
check('(6) bottom row: table, A4, Excel','Päevade tabel' in dl and '?v=kuu' in dl and '?v=excel' in dl,dl)
check('(6) table closed until asked','id="tabel87"' not in h and 'id="paevad"' in h)
c,h2,_=req(o,'os/?v=aruanne&p=7&t87=1')
check('(6) t87=1 opens the day table',c==200 and not bad(h2) and 'id="tabel87"' in h2 and h2.count('<tr')>=7)
check('Veel aruandeid (Käive tunnis, Tagasilükatud) still there','id="veel570"' in h and 'id="tagasilukatud"' in h)
c,h3,_=req(o,'os/?v=aruanne&p=koik')
check('Kõik: no ▲▼ «enne»',c==200 and not bad(h3) and 'enne ' not in cut(h3,'<section class="hero ar87"','</section>'))
for f in glob.glob(PD+'/analytics-days-*.json')+glob.glob(PD+'/ratings-*.json'):os.remove(f)
c,h4,_=req(o,'os/?v=aruanne&p=7')
check('empty period: one line inside the hero',c==200 and not bad(h4) and 'Selles perioodis tellimusi pole.' in cut(h4,'<section class="hero ar87"','</section>'))
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
