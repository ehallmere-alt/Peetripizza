# 19.44: Robinsoni OS → Tervis (owner 18.12 «Да», all six). One calm page: tablet, printer, Peetri sait, Wolt per pizzeria,
# kitchen errors (24 h), Bolt line, server (disk, files, data). Problems first. Read only, nothing goes to peetripizza.ee.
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
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>50,'name'=>'Keila']];")
now=int(time.time())
# 19.65: «today» is counted in Tallinn; just after midnight «15 min ago» was yesterday. Keep journal lines inside today.
from zoneinfo import ZoneInfo
day0=int(datetime.datetime.now(ZoneInfo('Europe/Tallinn')).replace(hour=0,minute=0,second=0,microsecond=0).timestamp())
ago=lambda s:max(now-s,day0+(1000-s)//100) if now-s<day0 else now-s
iso=lambda t:datetime.datetime.fromtimestamp(t,datetime.timezone.utc).astimezone().isoformat()
# Kolde: tablet online + live, printer agent alive, 2 sent today, Wolt on with one courier sent; 3 kitchen errors
json.dump({'aaaaaaaa11':{'seen':now-20,'kind':'Android · Chrome','version':'19.41.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'Köök','first':now-9999}},open(PD+'/heartbeat-47.json','w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[{'id':'j1','state':'printed','done_at':now-600}]},open(PD+'/print-queue-47.json','w'))
json.dump({'status':True,'wait':True,'wolt':True},open(PD+'/official-switch-v1843-47.json','w'))
L=lambda **k:json.dumps({'at':iso(k.pop('t')),'action':k.get('action','ready'),'number':'101','wait':None,'request':'x','site_status':None,'serving':k.get('serving'),'http':200,'result':k.get('result','sent'),'proposed':None})
open(PD+'/official-dryrun-47.jsonl','w').write('\n'.join([L(t=ago(900),action='confirm',serving='delivery'),L(t=ago(800),action='ready'),L(t=ago(700),action='ready',result='would_send')])+'\n')
open(PD+'/client-errors-47.log','w').write(''.join(json.dumps({'at':iso(now-100*i),'kind':'error','message':'x'},separators=(',',':'))+'\n' for i in range(1,4))+json.dumps({'at':iso(now-3*86400),'kind':'error','message':'old'},separators=(',',':'))+'\n')
# Kose: tablet online + live, printer not answering with 2 tickets waiting, Valmis failed (kitchen session)
json.dump({'bbbbbbbb22':{'seen':now-30,'kind':'Android','version':'19.41.0','mode':'live','live_at':now-40,'page':'','screen':'','name':'','first':now-9999}},open(PD+'/heartbeat-65.json','w'))
json.dump({'agent':{'seen':now-900,'printer':'POS-58','error':''},'jobs':[{'id':'q1','state':'queued'},{'id':'q2','state':'queued'}]},open(PD+'/print-queue-65.json','w'))
json.dump({'status':True},open(PD+'/official-switch-v1843-65.json','w'))
open(PD+'/official-dryrun-65.jsonl','w').write(L(t=ago(300),action='ready',result='kitchen_session_required')+'\n')
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=tervis')
check('Tervis opens',c==200 and 'Fatal' not in html and 'Warning' not in html and 'Notice' not in html and 'class="tv44sum"' in html,html[:600])
check('own stylesheet','os-health-v19440.css?v=19.44.0' in html)
html=re.sub(r'<svg class="s9[14]".*?</svg>','',html) # v20.91, v20.94: icons before the names
check('summary: 2 in work, 1 needs a look','<b>2</b> pitseeriat töös' in html and '1 vajab pilku' in html,re.findall(r'tv44sum.*?</section>',html,re.S))
ki=html.find('id="t65"');ko=html.find('id="t47"');ke=html.find('id="t50"')
check('(1) problems first, not started folded at the bottom',0<ki<ko<ke and html.find('id="tv44idle"')<ke,(ki,ko,ke))
kose=html[ki:html.find('</article>',ki)];kolde=html[ko:html.find('</article>',ko)]
check('(1)(4) Kose printer: not answering + 2 waiting','<li class="warn"><i aria-hidden="true"></i><b>Printer</b><span>Ei vasta · viimati 15 min tagasi · 2 tšekki ootab</span>' in kose,kose)
check('(2) Kose site: Valmis failed, plain words','<b>Koduleht</b><span>1 ei läinud · Valmis ' in kose and 'köögis tuleb kodulehele uuesti sisse logida' in kose,kose)
check('(3) no Wolt line where Wolt is off','<b>Wolt</b>' not in kose,kose)
check('(1) Kolde tablet ok','<li class="ok"><i aria-hidden="true"></i><b>Tahvel</b><span>Võrgus</span>' in kolde,kolde)
check('(4) Kolde printer ok with last ticket time',re.search(r'<li class="ok"><i aria-hidden="true"></i><b>Printer</b><span>Korras · viimane tšekk \d\d:\d\d</span>',kolde),kolde)
check('(2) Kolde site: 2 sent today (switch-off line not counted)','<b>Koduleht</b><span>2 saadetud täna</span>' in kolde,kolde)
check('(3) Kolde Wolt: 1 courier today',re.search(r'<b>Wolt</b><span>1 kullerit täna · viimane \d\d:\d\d</span>',kolde),kolde)
check('(6) Kolde kitchen errors in 24 h = 3 (old line not counted)','Köögi tahvli vead (24 h): 3' in kolde,kolde)
check('(4) Proovitšekk only where the tablet and printer work','value="test">Proovitšekk' in kolde and 'Proovitšekk' not in kose)
check('(3) Bolt one grey line','<li class="off"><i aria-hidden="true"></i><b>Bolt</b>' in html)
check('(5) server block for the owner','<b>Server</b><span>Vaba ruumi ' in html and '<b>Programmi failid</b>' in html and '<b>Andmed</b><span>Korras</span>' in html,re.findall(r'tv44more.*?</section>',html,re.S))
# the test copy has peetripizza.ee replaced by the mock in api/ and auth/ (setup.sh), so only those may differ
nb=int(subprocess.run(['bash','-c','grep -rl "127.0.0.1:8098" "$0/api" "$0/auth" | wc -l',WEB],capture_output=True,text=True).stdout.strip())
mm=re.search(r'Programmi failid</b><span>(?:(\d+) faili ei klapi|Kõik korras)',html)
check('(5) release files: only the files setup.sh changed differ',mm and int(mm.group(1) or 0)==nb,(mm and mm.group(0),nb))
check('no customer data, no red alarm','customerPhone' not in html and 'customerAddress' not in html and 'class="tv44p bad' not in html)
c,h2,_=req(o,'os/?v=veel');check('Veel menu has Tervis','href="?v=tervis"' in h2)
c,h3,_=req(o,'os/?v=kohad');check('Pitseeriad rows carry the Tervis lines (v19.74: no Tervis sub-tab)','<ul class="tv74" aria-label="Tervis">' in h3 and '<a href="?v=tervis">Tervis</a>' not in h3,'')
c,t,hd=req(o,'os/',{'csrf':csrf(html),'action':'r70','id':'47','what':'test','back':'tervis'})
check('Proovitšekk from Tervis comes back to Tervis',c==303 and hd.get('Location','').startswith('./?v=tervis&ok=r70test&t=47#t47'),(c,hd.get('Location')))
c,t,hd=req(o,'os/',{'csrf':csrf(html),'action':'r70','id':'47','what':'reload'})
check('Pitseeriad forms still go back to Pitseeriad',c==303 and hd.get('Location','').startswith('./?v=kohad&open=47'),(c,hd.get('Location')))
c,t,_=req({},'os/?v=tervis');check('locked without login','tv44sum' not in t)
for f in glob.glob(PD+'/*-47.json*')+glob.glob(PD+'/*-65.json*')+glob.glob(PD+'/client-errors-47.log')+[LOC,OWNER]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
