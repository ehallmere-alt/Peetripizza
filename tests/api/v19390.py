# 19.39: Robinsoni OS → Pitseeriad on the phone (owner 18.12 «Раздел pitseriad улучшим», «Все»).
# (1) short rows, «Töötab» not written, not-started pizzerias folded at the bottom; (2) Lahti/Kinni by the clock;
# (3) call + KINNI/Ava + Ooteaeg together first; (4) Seaded switches in two groups, setup block hidden when done;
# (5) Lülitid kõrvuti + Muudatused after the list; (6) one pizzeria open at a time, its name sticks on top.
# Local files and the mock site only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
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
    body=None
    if data is not None:body=urllib.parse.urlencode(data).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)

# (2) the clock, without a server
php=r'''
const PP1861_WD=[1=>"E",2=>"T",3=>"K",4=>"N",5=>"R",6=>"L",7=>"P"];
require $argv[1]."/auth/schedule-v1898.php";require $argv[1]."/auth/os-kohad-v19390.php";
$tz=new DateTimeZone("Europe/Tallinn");
$h=[["days"=>[1,2,3,4,5],"mode"=>"range","fromHour"=>10,"toHour"=>22],["days"=>[6],"mode"=>"range","fromHour"=>11,"toHour"=>2],["days"=>[7],"mode"=>"closed"]];
$o=[];
foreach([["2026-12-18 01:58",[],0,30],["2026-12-18 12:00",[],0,30],["2026-12-18 12:00",[],1,30],["2026-12-18 21:45",[],1,30],["2026-12-19 23:30",[],1,30],["2026-12-20 01:45",[],1,30],["2026-12-18 12:00",[5=>["f"=>"14:00","t"=>"20:00"]],1,0],["2026-12-18 12:00",[5=>["k"=>1]],1,0],["2026-12-18 12:00",[5=>["k"=>1]],0,0]] as [$s,$own,$use,$stop]){
 $r=pp19390_now($h,$own,(bool)$use,$stop,new DateTimeImmutable($s,$tz));$o[]=$r?pp19390_text($r):null;}
$o[]=pp19390_now([],[],false,0,new DateTimeImmutable("now",$tz));
echo json_encode($o,JSON_UNESCAPED_UNICODE);
'''
out=subprocess.run(['php','-r',php,WEB],capture_output=True,text=True)
try:clk=json.loads(out.stdout)
except Exception:clk=[]
check('clock: night before opening',clk[:1]==['Kinni · avab 10:00'],clk or out.stderr)
check('clock: site hours only while the switch is off',clk[1:2]==['Lahti kuni 22:00'],clk)
check('clock: «Lõpeta tellimine 30 min» when the switch is on',clk[2:4]==['Lahti kuni 21:30','Kinni · homme 11:00'],clk)
check('clock: after midnight on a late day',clk[4:6]==['Lahti kuni 01:30','Kinni · homme 10:00'],clk)
check('clock: own Lahtiolekuaeg opens later / closes the day, only with the switch on',clk[6:9]==['Kinni · avab 14:00','Kinni · homme 11:00','Lahti kuni 22:00'],clk)
check('clock: unknown hours = no claim',len(clk)==10 and clk[9] is None,clk)

# pizzerias: 47 open now, 65 KINNI inside its hours, 50 closed now by the clock, 88 without a tablet
names=[(47,'Kolde Selver'),(65,'Kose'),(50,'Keila'),(88,'Aardla')]
open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'%s']"%(i,n) for i,n in names)+'];')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
now=int(time.time())
allday=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}]
shut=[{'days':[1,2,3,4,5,6,7],'mode':'closed'}]
rows={'47':{'wait':20,'closed':False,'hours':allday,'phone':'+372 5555 5555'},'65':{'wait':30,'closed':True,'hours':allday,'phone':''},'50':{'wait':20,'closed':True,'hours':shut,'phone':''},'88':{'wait':20,'closed':False,'hours':allday,'phone':''}}
json.dump({'at':now+3600,'rows':rows},open(PD+'/owner-site-v1847.json','w'))
for i in (47,65,50):json.dump({'dev1':{'seen':now-20,'mode':'live','live_at':now-30,'version':'19.39.0'}},open(PD+'/heartbeat-%d.json'%i,'w'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=kohad&open=47')
check('Pitseeriad opens',c==200 and 'id="k47"' in html,c)
check('page loads the 19.39 css + js',re.search(r'assets/os-kohad-v19390\.css\?v=19\.39\.0',html) and re.search(r'assets/os-kohad-v19390\.js\?v=19\.(39|59)\.0',html),'assets')
def summ(id):
    m=re.search(r'id="k%d"[^>]*>\s*<summary>(.*?)</summary>'%id,html,re.S);return m.group(1) if m else ''
check('(1) «Töötab» is not written on a working pizzeria','Töötab' not in summ(47) and 'class="st93"' not in summ(47),summ(47)[:300])
check('(2) open now: «Lahti kuni 24:00»-style pill + Ooteaeg','class="lahti70">Online</b><small>Lahti kuni ' in summ(47) and '20 min' in summ(47),summ(47)[-300:])
check('(2) KINNI inside its hours stays red','class="kinni70">Offline</b><small>Kodulehel kinni' in summ(65),summ(65)[-300:])
check('(2) closed by the clock is grey, not red','class="off37">Offline</b><small>Kinni' in summ(50) and 'kinni70' not in summ(50),summ(50)[-300:])
i_idle=html.find('id="idle37"')
check('(1) not-started pizzerias folded at the bottom',i_idle>html.find('id="k50"') and html.find('id="k88"')>i_idle and 'Alustamata <b>1</b>' in html,i_idle)
check('(5) v19.74: Lülitid kõrvuti and Muudatused are not under the list any more (Seaded → Lülitid)','id="lulitid"' not in html and 'id="muudatused"' not in html,'order')
k47=html[html.find('id="k47"'):html.find('id="k65"') if html.find('id="k65"')>html.find('id="k47"') else len(html)]
q=k47.find('class="b70 q37"')
check('(3) call, KINNI switch and Ooteaeg in the first block',q>0 and k47.find('href="tel:+37255555555"')>q and k47.find('class="row70 off37f"')>q and re.sub(r'<svg class="s91".*?</svg>','',k47).find('class="w37">Ooteaeg')>q and q<k47.find('aria-label="Köök"'),q)
check('(3) phone number not repeated on the call button','Helista +372' not in k47 and 'Helista köögile' in k47,'tel')
check('(4) Seaded: «N / 10 lülitit sees» (19.86: + OS saadab ise) and two groups','0 / 10 lülitit sees' in k47 and k47.count('class="g37"')==2 and 'Kodulehele' in k47 and '>Muu ' in k47,'groups')
check('(4) all 9 switches still there',k47.count('class="switches g37l"')==2 and len(re.findall(r'name="what" value="(status|wait|wolt|dough|bonus|pause|reopen|otsas|notify)"',k47.split('class="g37"',1)[1]))==9,'switches')
check('(4) setup block shown while setup is not done','class="pp1865-own"' in k47,'setup')
# switch on from the quick block → back to the pizzeria, then KINNI buttons show
t=csrf(html)
c,_,hd=req(o,'os/',{'csrf':t,'action':'switch','id':'47','what':'pause','on':'1','back':'kohad'})
check('«Lülita sisse» comes back to the pizzeria',c==303 and hd.get('Location','').startswith('./?v=kohad&open=47'),hd.get('Location'))
c,html,_=req(o,'os/?v=kohad&open=47');k47=html[html.find('id="k47"'):html.find('id="k65"')]
check('(3) with the switch on: Pane kinni 30 min / 1 tund / Täna','class="row70 kin37"' in k47 and 'value="close30"' in k47 and 'off37f' not in k47,'kin37')
check('(4) the count follows the switches','1 / 10 lülitit sees' in k47,'1/9')
req(o,'os/',{'csrf':t,'action':'switch','id':'47','what':'pause','on':'0','back':'kohad'})
# (6) one open at a time + sticky name — in a phone browser
js=r'''
const {chromium,devices}=require('playwright');
(async()=>{const b=await chromium.launch();const ctx=await b.newContext({...devices['iPhone 13']});const p=await ctx.newPage();const errs=[];p.on('pageerror',e=>errs.push(e.message));
await p.goto(process.argv[2]+'os/');await p.fill('input[name=password]','omanik-test-123');await p.press('input[name=password]','Enter');await p.waitForLoadState('networkidle');
await p.goto(process.argv[2]+'os/?v=kohad&open=47',{waitUntil:'networkidle'});
const before=await p.evaluate(()=>scrollY);
await p.evaluate(()=>{const d=document.querySelector('#k65');d.open=true;});await p.waitForTimeout(300); // not a tap (live refresh): nothing moves
const r1=await p.evaluate(()=>[...document.querySelectorAll('details.k70[open]')].map(d=>d.id).join(','));
await p.click('#k50>summary');await p.waitForTimeout(300);
const r2=await p.evaluate(()=>[...document.querySelectorAll('details.k70[open]')].map(d=>d.id).join(','));
const hd=await p.evaluate(()=>{const b=document.querySelector('header.band');return getComputedStyle(b).position==='sticky'?Math.round(b.getBoundingClientRect().bottom):0}); // 19.59: sticky header on the phone
const top=await p.evaluate(h=>Math.round(document.querySelector('#k50').getBoundingClientRect().top)-h,hd);
await p.evaluate(()=>scrollBy(0,400));await p.waitForTimeout(100);
const st=await p.evaluate(h=>Math.round(document.querySelector('#k50>summary').getBoundingClientRect().top)-h,hd);
const w=await p.evaluate(()=>[innerWidth,document.documentElement.scrollWidth]);
console.log(JSON.stringify({before,r1,r2,top,st,w,errs}));await b.close();})();
'''
env=dict(os.environ);env.setdefault('NODE_PATH',subprocess.run(['npm','root','-g'],capture_output=True,text=True).stdout.strip())
r=subprocess.run(['node','-e',js,'x',BASE],capture_output=True,text=True,env=env,timeout=120)
try:J=json.loads(r.stdout.strip().splitlines()[-1])
except Exception:J={}
check('(6) opening without a tap (live refresh) closes nothing',J.get('r1')=='k47,k65',J or r.stderr[-400:])
check('(6) a tap opens one pizzeria, the others close',J.get('r2')=='k50',J)
check('(6) the tapped pizzeria comes to the top',J.get('top') is not None and 0<=J['top']<=40,J)
check('(6) its name stays on top while scrolling (under the 19.59 header)',J.get('st') is not None and 0<=J['st']<=8,J)
check('phone: page not wider than the screen, no JS errors',J.get('w') and J['w'][1]<=J['w'][0] and not J.get('errs'),J)
for f in [PD+'/owner-site-v1847.json',LOC,OWNER]+glob.glob(PD+'/heartbeat-*.json'):
    if os.path.exists(f):os.remove(f)
print('ok' if all(res) else 'FAILED',sum(res),'/',len(res))
sys.exit(0 if all(res) else 1)
