# 20.52: Aruanne → Millal koduleht oli kinni (188), Suured ja väikesed pitsad (189). Local files only.
# Run after tests/api/setup.sh.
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

def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-v1895","qr-v1865"] as $f)if(is_file("%s/auth/$f.php"))require_once "%s/auth/$f.php";%s'%(WEB,WEB,code)],capture_output=True,text=True,cwd=WEB+'/auth');return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
now=int(time.time());TZ=__import__('zoneinfo').ZoneInfo('Europe/Tallinn')
FILES=[PD+'/closures-v19240-%d.json'%i for i in (47,65)]+[PD+'/analytics-days-%d.json'%i for i in (47,65)]
def clean():
    for f in FILES+[PD+'/owner-site-v1847.json']:
        if os.path.exists(f):os.remove(f)
clean()
T0=datetime.datetime.now(TZ).date()
ms=lambda d,h,m=0:int(datetime.datetime.combine(d,datetime.time(h,m),TZ).timestamp()*1000)
ago=lambda n:T0-datetime.timedelta(days=n)
def days(sizes,n=70):
    o={}
    for i in range(1,n):
        h=[0]*24;h[18]=6;h[19]=4
        o[ago(i).isoformat()]={'n':10,'m':15000,'mn':10,'p':12,'h':h,'hm':[x*1500 for x in h],'z':{'Pepperoni':12},'s':{'k':10,'d':0,'h':0}}
        if i<=20:o[ago(i).isoformat()]['y']=sizes
    return o
json.dump({'days':days({'SÕ|Pepperoni':6,'VÕ|Pepperoni':3,'Pere P|Pepperoni':1})},open(FILES[2],'w'))
json.dump({'days':days({'SP|Mafioso':1,'VÕ|Mafioso':9})},open(FILES[3],'w'))
d3=ago(3);w=['E','T','K','N','R','L','P'][d3.weekday()]
# 47: closed by itself 18:30-19:30 three days ago; the week before the site was closed 18-19 too (that hour is not «usual»)
sp=[[ms(ago(10),18),ms(ago(10),19),'ise'],[ms(d3,18,30),ms(d3,19,30),'ise'],[ms(ago(4),18),ms(ago(4),18,20),'omanik'],[ms(ago(4),20),ms(ago(4),22),'ajakava']]
json.dump({'open':None,'at':now*1000,'list':sp,'d':{'open':None,'last':0,'seen':now*1000,'list':[[ms(ago(5),12),ms(ago(5),12,40)]]}},open(FILES[0],'w'))
json.dump({'open':None,'at':now*1000,'list':[]},open(FILES[1],'w'))
json.dump({'at':now+3600,'rows':{}},open(PD+'/owner-site-v1847.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
pg=lambda q:req(o,'os/?v='+q)[1]
sec=lambda h,i:h.split('id="%s"'%i)[1].split('</section>')[0] if 'id="%s"'%i in h else ''
h=pg('aruanne&p=7');K=sec(h,'kinni52');Z=sec(h,'suurus52')
check('Aruanne without errors, both reports are there, css linked',not bad(h) and K and Z and 'os-kinni-v205200.css' in h,re.findall(r'(?:Warning|Notice|Fatal)[^\n]{0,200}',h)[:2])
check('188: total without our own opening hours and without the courier','<b>1 h 20 min</b> kinni, 2 korda' in K,K[:700])
check('188: usual orders of the same weekday and hours: 6/2 + 4/2 = 5',w+' '+str(d3.day)+'.'+str(d3.month)+' 18:30–19:30<small>Pitseeria ise · tavaliselt umbes 5 tellimust' in K,K)
check('188: 20 minutes closed from OS: 6 × 20/60 = 2, all together 7','Robinsoni OS · tavaliselt umbes 2 tellimust' in K and 'tavaliselt <b>umbes 7 tellimust' in K,K)
check('188: courier off is listed, planned closing is only a note','class="by-kuller"' in K and 'by-ajakava' not in K and 'kinni veel 2 h' in K,K)
check('188: a pizzeria without closings is not listed','Kose' not in K and 'Kolde Selver' in K,K)
check('188: the hour closed on the most days','kell 18–19</b>, 2 päeval' in K,K)
check('188: row on the closed page shows the total','<b>1 h 20 min</b><span class="chev81"' in h.split('id="kinni52"')[0][-600:],h.split('id="kinni52"')[0][-600:])
r=subprocess.run(['php','-r','require "%s/auth/os-kinni-v205200.php";$h=[["2026-12-18",5,18,60]];$d=["2026-12-11"=>["n"=>1,"h"=>[18=>4]],"2026-12-04"=>["n"=>1,"h"=>[18=>2]]];echo json_encode([pp205200_usual([],$h,[]),pp205200_usual($d,$h,[]),pp205200_usual($d,$h,["2026-12-11 18"=>60]),count(pp205200_hours(strtotime("2026-10-25 02:30 Europe/Tallinn")*1000,strtotime("2026-10-25 05:00 Europe/Tallinn")*1000))]);'%WEB],capture_output=True,text=True).stdout
check('188: fewer than two comparable weeks = no guess',r.startswith('[null,3') and r.split(',')[2]=='null',r)
check('189: small / large / family in percent, sum 100','<dt>Väike</dt><dd>60%' in Z and '<dt>Suur</dt><dd>35%' in Z and '<dt>Pere</dt><dd>5%' in Z,Z[:700])
check('189: the pizzeria that hardly sells large is marked, the other not',Z.count('class="lo52"')==1 and 'Kose' in Z.split('class="lo52"')[1] and 'Kollane' in Z,Z)
check('189: thin and thick base','Õhuke põhi 90%, paks põhi 10%' in Z,Z[-500:])
check('189: 7 days are covered by sizes, no «alates»','alates' not in Z,Z[:300])
k=sec(pg('aruanne&p=koik'),'suurus52');a20=ago(20)
check('189: a longer period says since when sizes are read','alates %d.%d.%d'%(a20.day,a20.month,a20.year) in k,k[-600:])
json.dump({'open':None,'at':now*1000,'list':[]},open(FILES[0],'w'))
check('188: nothing closed is said in words','kordagi kinni' in sec(pg('aruanne&p=7'),'kinni52'))
for f in FILES[:2]:os.remove(f)
json.dump({'days':{ago(1).isoformat():{'n':5,'m':100,'mn':5,'p':5,'h':[0]*24,'hm':[0]*24,'z':{'Pepperoni':5},'y':{'VÕ|Pepperoni':5},'s':{'k':5,'d':0,'h':0}}}},open(FILES[2],'w'));os.remove(FILES[3])
h=pg('aruanne&p=7')
check('no tablet has read the site, few pizzas: neither report',not bad(h) and 'id="kinni52"' not in h and 'id="suurus52"' not in h)
clean()
for f in (OWNER,LOC):
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
