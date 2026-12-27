# 20.26: Robinsoni OS pack 16: averages of finished days, pizzeria list by period, one count of problems, dough before a holiday.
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
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':59*k,'h':{'12':20*k,'18':30*k},'s':{'k':30*k,'d':(20 if pid==47 else 10),'h':0},'z':({'Margherita':30,'Kebab':29} if pid==47 else {'Margherita':110,'Kebab':8})} for i in range(0,45)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'r':{'live-%024d'%j:{'d':D(j%6),'at':(int(time.time())-3600)*1000,'n':str(100+j),'t':(2 if pid==65 else 5),'s':(3 if pid==65 else 5),'p':4,'w':'Mari','c':'Pitsa oli kylm <b>'} for j in range(6)}},open(PD+'/ratings-%d.json'%pid,'w'))
    json.dump({D(1):{'i':{'jahutatud_tainas':(5 if pid==47 else 9),'kylmutatud':(9 if pid==47 else 1)},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","os-hero-v19830","os-periood-v202600"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
# (1) averages
avg=lambda t,d:php('echo pp202600_avg(json_decode($argv[2],true),$argv[3]);',json.dumps(t),d)
check('(1) the unfinished day is left out',avg({'a':100,'b':300,'c':10},'c')=='200' and avg({'a':100,'b':300,'c':10},'')[:6]=='136.66',avg({'a':100,'b':300,'c':10},'c'))
check('(1) only today, or nothing yet',avg({'a':0,'c':10},'c')=='10' and avg({'a':0},'a')=='0',avg({'a':0,'c':10},'c'))
# every finished day: 1000 € and 2000 €; today 100 € and 200 €
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k if i else 5*k,'m':(100000 if i else 10000)*k,'mn':50*k if i else 5*k,'p':59*k,'h':{'0':5*k},'s':{'k':30*k,'d':0,'h':0},'z':{'Margherita':30}} for i in range(0,120)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ').replace('\u202f',' ')
def tile(h):
    m=re.search(r'Keskm\. (päevas|nädalas)</span><b>([^<]*)',h);return (m[1],int(re.sub(r'\D','',m[2]))) if m else None
for q in('?v=punktid&g=7','?v=punktid&g=30','?v=aruanne&p=7','?v=aruanne&p=30'):
    c,h=page(q);check('(1) '+q+': 3000 € a day',c==200 and not bad(h) and bal(h) and tile(h)==('päevas',3000),tile(h))
for q in('?v=punktid&g=all','?v=aruanne&p=koik'):
    c,h=page(q);t=tile(h);check('(1) '+q+': a week, not a day',c==200 and not bad(h) and t and t[0]=='nädalas' and 19000<=t[1]<=21000,t)
# (2)(3) Kose has a tablet that went offline, Kolde works
now=int(time.time())
for pid,seen in((47,now-20),(65,now-5400)):json.dump({'a%09d'%pid:{'seen':seen,'kind':'Android','version':'20.0.0','mode':'live','live_at':seen-10,'page':'','screen':'','name':'Köök','first':now-99999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
c,h=page('?v=punktid&g=7');L=cut(h,'<div class="points">','<details') or h;row=cut(h,'aria-label="Kose"','</article>')
check('(2) the list shows the 7 days, today small','12 200 €' in txt(row) and 'täna 200 €' in txt(row) and 'eile' not in row,txt(row))
check('(3) no second total','<span>Kokku</span>' not in cut(h,'class="sum830"','</ul>'))
c,h=page('');row=cut(h,'aria-label="Kose"','</article>');check('(2) Täna itself as before','eile 2 000 €' in txt(row) and '200 €' in txt(row),txt(row))
# (4)
c,h=page('?v=punktid&g=7');svg=re.search(r'<svg class="cols c830 n830".*?</svg>',h,re.S)[0];check('(4) amounts are drawn after the average line',svg.index('avg830')<svg.index('class="lbl'))
ya=float(re.search(r'avg830"[^>]* y1="([\d.]+)"',svg)[1]);ly=[float(y) for y in re.findall(r'class="lbl[^"]*" x="[\d.]+" y="([\d.]+)"',svg)];check('v20.99.8: the average line crosses no amount',ly and all(not y-12<ya<y+4 for y in ly),str((ya,ly)))
# (5) one count
num=lambda h:(re.search(r'(\d+) vaja(?:b|vad) pilku',re.sub(r'</b><span>',' ',h)) or [0,'0'])[1]
a=page('?v=kohad')[1];b=page('?v=tervis')[1];check('(5) Pitseeriad and Tervis agree',num(cut(a,'class="k93sum"'))==num(cut(b,'class="tv44sum"'))=='1',(num(a),num(b)))
check('(5) grammar',php('echo pp202600_look(1),"|",pp202600_look(2);')=='1 vajab pilku|2 vajavad pilku')
# (6) the moment is a parameter
cov=lambda t:php('$h=pp202100_holiday(new DateTimeImmutable($argv[2],$tz));echo $h?implode(",",pp202600_holiday_cover($h)):"-";',t)
check('(6) New Year on Friday: Wednesday order lasts until Monday',cov('2026-12-28 10:00')=='2026-12-31,2027-01-01,2027-01-02,2027-01-03,2027-01-04',cov('2026-12-28 10:00'))
H=lambda t:php('$n=new DateTimeImmutable($argv[2],$tz);echo pp202600_holiday_html(pp19963_orders($n),$n);',t)
x=H('2026-12-28 10:00');check('(6) said in words, no amount (v20.95)','R 1.1 on uusaasta' in x and 'kuni E 4.1' in x and 'vann' not in x,x)
check('(6) gone when the order moment has passed or is far',H('2026-12-30 15:10')=='' and H('2026-12-21 10:00').find('uusaasta')<0,H('2026-12-30 15:10'))
c,h=page('?v=tainas');check('Tainas opens with the layer',c==200 and not bad(h) and bal(h) and re.findall(r'assets/(os-[a-z0-9-]+)\.css',h).count('os-periood-v202600')==1)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
