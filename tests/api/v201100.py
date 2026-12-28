# 20.11: Robinsoni OS pack 10 (owner 24.12 «Го дальше»): real product groups, dough in tubs, month end, by pizzeria, year on A4, short video form.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
Z={'Margherita':30,'Bolognese':20,'Fantaasia':5,'Vegan':4,'Mirinda':3,'7 UP':2,'Caesari salat':1}
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':59*k,'h':{'12':20*k,'18':30*k},'s':{'k':30*k,'d':(20 if pid==47 else 10),'h':0},'z':{a:b*k for a,b in Z.items()}} for i in range(0,45)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'r':{'live-%024d'%j:{'d':D(j%6),'at':(int(time.time())-3600)*1000,'n':str(100+j),'t':5,'s':(3 if pid==65 else 5),'p':4,'c':'Mari'} for j in range(6)}},open(PD+'/ratings-%d.json'%pid,'w'))
    json.dump({D(1):{'i':{'jahutatud_tainas':(5 if pid==47 else 9),'kylmutatud':(9 if pid==47 else 1)},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr'))
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
c,h=page('?v=tooted');L=cut(h,'id="muudi60"')
check('Tooted: pizzas are pizzas, Fantaasia is not a Fanta',c==200 and not bad(h) and all('>'+x+'<' in L for x in('Margherita','Bolognese','Fantaasia','Vegan')),L[:900])
check('Tooted: no drinks or salad among the pizzas',not any('>'+x+'<' in L for x in('Mirinda','7 UP','Caesari salat')),L[:900])
G=cut(h,'Tootegrupid');check('Tootegrupid: the pizza Bolognese is not pasta','Pasta' not in G and 'Joogid' in G and '>105<' in re.sub(r'\s','',G),G[:900])
json_z=subprocess.run(['php','-r','chdir($argv[1]);define("PP19360_DRINK","/pepsi|mirinda/iu");require "auth/os-stats-v19320.php";echo json_encode(pp19320_groups(["Margherita"=>10,"Bolognese"=>6],12));',WEB],capture_output=True,text=True).stdout
check('Tootegrupid: more pieces than pizzas in the orders = pasta',json.loads(json_z or '{}')=={'Pitsad':12,'Pasta':4},json_z)
c,h=page('?v=tainas');L=''.join(re.findall(r'<ul class="ls95">.*?</ul>',h,re.S)) # v21.0.21: a list per day the dough comes
check('Tainas: tubs, not a sum of units',c==200 and not bad(h) and sorted(re.findall(r'class="vn95"><b>([^<]*)</b>',L))==['5 vanni','9 vanni'] and L.count('<b>9 kasti</b>')==1,L[:900])
c,h=page('?v=aruanne&p=kuu');M=cut(h,'id="kuu11"');last=(today.replace(day=28)+datetime.timedelta(days=4)).replace(day=1)-datetime.timedelta(days=1)
want=f"{last.day*3000:,}".replace(',','\u00a0');N=re.sub(r'[\s\u00a0\u202f]','',M)
check('month end: usual days until the last one',c==200 and not bad(h) and bal(h) and (today==last and M=='' or 'umbes'+str(last.day*3000)+'€' in N),(last.day*3000,N[:600]))
c,h=page('?v=aruanne');check('month end: only for «See kuu»','id="kuu11"' not in h)
R=cut(h,'class="rk11"','</table>');check('reviews by pizzeria: the weakest first, below 4 marked',re.findall(r'<span class="n">([^<]*)<',R)==['Kose','Kolde Selver'] and '<td class="lo11">3,0</td>' in R,R[:900])
S=cut(h,'class="sv11"','</ul>');check('courier share by pizzeria',re.findall(r'<b>(\d+%)</b>',S)==['40%','14%'],S[:600])
check('Aruanne links to the year','href="?v=aasta"' in h)
c,h=page('?v=aasta');A4=cut(h,'<article class="a4 yr11"','</article>')
check('year: one page, money, both pizzerias, first day said',c==200 and not bad(h) and bal(h) and '€' in A4 and all(x in A4 for x in('Kose','Kolde Selver','Margherita','Kuude kaupa')) and 'kuu69' in h,A4[:600])
c,h=page('?v=aasta&raha=0');A4=cut(h,'<article class="a4 yr11"','</article>');check('year without money: not one euro','€' not in A4 and 'Käive' not in A4 and 'Tellimusi' in A4,A4[:600])
for y in('1999','abc','2026%27'):
    c,h=page('?v=aasta&y='+y);check('year: wrong «%s» = newest'%y,c==200 and not bad(h) and '<article class="a4 yr11"' in h)
c,h=page('?v=aasta&y[]=1&raha[]=0');check('year: arrays instead of text',c==200 and not bad(h),h[:300])
src=open(WEB+'/auth/os-aasta-v201100.php').read()+open(WEB+'/assets/reel-v1883.js').read();check('no style attribute in the new code','style="' not in src)
x={};c,h,_=req(x,'os/?v=aasta');check('year needs a login','yr11"' not in h)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
