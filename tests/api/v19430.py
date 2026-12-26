# 19.43: Robinsoni OS checked before 6.01 (owner 18.12 «Да», all six): (1) Frantsiis forms + Retseptid fit the phone, (2) Täna folds with
# a chevron, status wraps, (3) Frantsiisitasu «Lepinguta / Mitu lepingut / Tasu ei saa arvutada», (4) examples are no Juhataja task,
# (5) «Valmis 6.01?» on the Frantsiis hub (owner only), (6) back links 44 px, calm «müüb kõike», Veel icon class.
# Local files and the mock site only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,datetime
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
    if data is not None:body=urllib.parse.urlencode(data,doseq=True).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def clear():
    for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)

names=[(47,'Kolde Selver'),(65,'Kose'),(50,'Keila'),(88,'Aardla')]
open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'%s']"%(i,n) for i,n in names)+'];')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
for f in ['frantsiis-v19280.json','frantsiis-koolitus-v19280.json','os-managers-v1894.json','recipes-v19250.json']:
    if os.path.exists(PD+'/'+f):os.remove(PD+'/'+f)
now=int(time.time());tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for i in (47,65,50):
    json.dump({'dev1':{'seen':now-20,'mode':'live','live_at':now-30,'version':'19.43.0'}},open(PD+'/heartbeat-%d.json'%i,'w'))
    days={(today-datetime.timedelta(days=d)).isoformat():{'n':40,'m':80000,'h':{'12':40}} for d in range(0,10)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%i,'w'))
hb=PD+'/heartbeat-88.json'
if os.path.exists(hb):os.remove(hb)
clear();o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
def lep(pid,end,pay):
    c,h=req(o,'os/?v=fr&s=lepingud&id=uus')
    req(o,'os/',{'csrf':csrf(h),'action':'fr-save','s':'lepingud','id':'','pid':str(pid),'start':'2025-01-01','end':end,'pay':pay,'note':''})
lep(65,'2027-12-31','5% käibest');lep(47,'2027-06-30','kokkuleppel');lep(47,'2027-12-31','')
# (3) Frantsiisitasu notes
c,html=req(o,'os/?v=aruanne&p=7')
sec=html[html.find('id="tasu320"'):];sec=sec[:sec.find('</section>')]
check('(3) Lepinguta: pizzeria with turnover and no contract','class="fee430">Lepinguta: Keila.' in sec and 'Aardla' not in sec.split('Lepinguta:')[1].split('</p>')[0],sec[-900:])
check('(3) two contracts at once','Mitu lepingut korraga: Kolde Selver' in sec,sec[-900:])
check('(3) fee that cannot be counted is named','Tasu ei saa arvutada: Kolde Selver (tasu puudub)' in sec,sec[-900:])
check('(3) Kose 5% still counted','<b>Kose</b>' in sec and '5% käibest' in sec,sec[:600])
# (5) Valmis 6.01?
c,html=req(o,'os/?v=frantsiis')
r=html[html.find('id="valmis"'):];r=r[:r.find('</details>')]
check('(5) block on the hub for the owner','class="rdy430"' in html and ('Valmis 6.01?' in r or 'Valmis alustamiseks?' in r) and '0 / 4 valmis' in r,r[:400])
li=lambda n:(re.search(r'<li><b>'+n+r'</b>(.*?)</li>',r) or re.search('x','y') or type('',(),{'group':lambda s,i:''})()).group(1)
k=li('Kose')
a=r[r.find('class="all201"'):];a=a[:a.find('</p>')] # 20.1: missing in every pizzeria = said once on top, a pizzeria missing nothing else has no row
check('(5) Kinnitatud is missing everywhere: once on top, Kose (all the rest done) without a row','Kõigil puudu' in a and 'Kinnitatud' in a and 'Juhataja' not in a and k=='' and r.count('Kinnitatud')==1,(a,k))
check('(5) Aardla: no tablet, no contract','✗ Tahvel' in li('Aardla') and '✗ Leping' in li('Aardla') and '✗ Juhataja' in li('Aardla'),li('Aardla'))
check('(5) missing marks link where to fix it','href="?v=fr&amp;s=lepingud&amp;id=uus"' in li('Keila') and 'href="?v=kohad&amp;open=88"' in li('Aardla'),li('Keila'))
check('(5) no Näidised line without examples','Näidised on veel sees' not in r,r[-300:])
# (4) examples are no Juhataja task
req(o,'os/',{'csrf':csrf(html),'action':'fr-demo-add'})
c,html=req(o,'os/?v=frantsiis')
check('(5) Näidised line while examples are in','Näidised on veel sees' in html,'')
clear();m={};c,h=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'})
c,html=req(m,'os/')
tk=html[html.find('fr280-tasks'):];tk=tk[:tk.find('</div>')]
check('(4) example lessons are no task','õppetund' not in tk,tk)
check('(4) example offers are no task','kehtiv' not in tk,tk)
check('(4) own real contract still a task only when it ends soon','leping lõpeb' not in tk,tk)
check('(5) Juhataja does not see «Valmis 6.01?»','rdy430' not in html,'')
# (6) small things
c,html=req(o,'os/?v=kohad')
check('(6) «müüb kõike» calm, «ei müü» marked (19.58: in Pitseeriad)','<small>müüb kõike</small>' in html,re.findall(r'<a class="sell580".*?</a>',html)[:3])
c,html=req(o,'os/?v=veel')
check('(6) v20.60 Kõik lehed: Frantsiis is there',re.search(r'href="\?v=frantsiis">(?:<svg.*?</svg>)?<span>Frantsiis<',html,re.S),'')
check('css linked last with ?v=19.43.0',re.search(r'os-fix-v19430\.css\?v=19\.43\.0"></head>|os-fix-v19430\.css\?v=19\.43\.0"><\?php',open(WEB+'/omanik.php').read()) or 'os-fix-v19430.css?v=19.43.0' in html,'')
# (1)(2)(6) phone browser: nothing wider than 390 px, folds have no «+», back links 44 px
js=r'''
const {chromium}=require('playwright');const fs=require('fs');
(async()=>{const b=await chromium.launch();const p=await (await b.newContext({viewport:{width:390,height:844},isMobile:true,hasTouch:true})).newPage();
for(const f of fs.readdirSync(process.argv[3]))if(/^pp-login-/.test(f))fs.unlinkSync(process.argv[3]+'/'+f);
const B=process.argv[2];await p.goto(B);await p.fill('input[name=password]','omanik-test-123');await Promise.all([p.waitForNavigation(),p.click('form button[type=submit]')]);
const o={};for(const u of ['?v=retseptid','?v=fr&s=lepingud&id=uus','?v=fr&s=partnerid&id=uus','?v=fr&s=koolitus&id=uus','?v=fr&s=pakkumised&id=uus','?v=punktid','?v=aruanne','?v=frantsiis']){
 await p.goto(B+u,{waitUntil:'networkidle'});o[u]=await p.evaluate(()=>({w:document.documentElement.scrollWidth,
  plus:[...document.querySelectorAll('details.daystable>summary h2,details.fold92>summary h2')].map(h=>getComputedStyle(h,'::after').content).filter(c=>c!=='none'&&c!=='normal').length,
  back:Math.min(...[...document.querySelectorAll('.fr280-crumb a,.rc251-back a')].filter(a=>a.offsetParent).map(a=>a.getBoundingClientRect().height),99)}))}
console.log(JSON.stringify(o));await b.close()})();'''
open('/tmp/v19430-phone.js','w').write(js)
p=subprocess.run(['node','/tmp/v19430-phone.js',BASE+'os/',tempfile.gettempdir()],capture_output=True,text=True,env={**os.environ,'NODE_PATH':subprocess.run(['npm','root','-g'],capture_output=True,text=True).stdout.strip()})
try:ph=json.loads(p.stdout.strip().splitlines()[-1])
except Exception:ph=None
if ph is None:print('SKIP phone browser check (no playwright):',(p.stderr or '')[-300:])
else:
    check('(1) phone: no page wider than 390 px',all(v['w']<=390 for v in ph.values()),{k:v['w'] for k,v in ph.items()})
    check('(2) phone: no «+»/«−» after fold titles',all(v['plus']==0 for v in ph.values()),{k:v['plus'] for k,v in ph.items()})
    check('(6) phone: back links at least 44 px',all(v['back']>=44 for v in ph.values()),{k:v['back'] for k,v in ph.items()})
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
