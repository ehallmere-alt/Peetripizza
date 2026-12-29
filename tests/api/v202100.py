# 20.21: Robinsoni OS pack 14: Tervis in rows, weeks in Kuu aruanne, holiday reminder for kitchens, Suur ekraan before the first order.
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
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
# (1) one pizzeria works, one has a printer that does not answer
now=int(time.time())
for pid,seen in ((47,now-10),(65,now-900)):
    json.dump({'a'*10:{'seen':now-20,'kind':'Android','version':'20.21.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
    json.dump({'agent':{'seen':seen,'printer':'POS-58','error':''},'jobs':[{'id':'q','state':'queued' if pid==65 else 'printed','done_at':now-60}]},open(PD+'/print-queue-%d.json'%pid,'w'))
c,h=page('?v=tervis');ok=cut(h,'<div class="ok21">','<section class="tv44more"')
check('(1) Tervis: trouble is a card, a working pizzeria is a closed row',c==200 and not bad(h) and bal(h) and 'id="t65"' in h and 'id="t65"' not in ok and 'id="t47"' in ok and ok.count('<details><summary>')==1 and h.count('class="ok21"')==1,ok)
c,h=page('?v=tervis&t=47');check('(1) after Proovitšekk the row stays open','<details open><summary>' in cut(h,'<div class="ok21">','<section class="tv44more"'))
c,_,hd=req(o,'os/',{'csrf':csrf(h),'action':'r70','id':'47','back':'tervis','what':'test'});check('(1) Proovitšekk comes back to it',c==303 and '&t=47#t47' in hd['Location'],(c,hd['Location']))
# (2)
wk=php('$l=[];for($i=1;$i<=31;$i++)$l[]=sprintf("2026-12-%02d",$i);echo pp202100_weeks($l,["2026-12-01"=>["n"=>2,"m"=>5000],"2026-12-06"=>["n"=>1,"m"=>2500],"2026-12-31"=>["n"=>1,"m"=>1500]],["2026-12-06"=>"<b>Laat"],$tz);')
check('(2) weeks of the month, sums and days',wk.count('<details>')==5 and re.findall(r'<summary><b>(.*?)</b>',wk)==['1.12–6.12','7.12–13.12','14.12–20.12','21.12–27.12','28.12–31.12'] and wk.count('<li')==31 and re.sub(r'\s','',re.search(r'</div>|<span>([^<]*)</span><i',wk).group(1) or '')=='75€' and '&lt;b&gt;Laat' in wk,wk[:900])
c,h=page('?v=kuu');check('(2) Kuu: weeks and the whole table are both there',c==200 and not bad(h) and bal(h) and 'class="wk21"' in h and 'class="a4t days"' in h)
# (3) the moment is a parameter
hol=lambda t:php('$h=pp202100_holiday(new DateTimeImmutable($argv[2],$tz));echo $h?pp202100_holiday_text($h):"-";',t)
check('(3) New Year: order on Wednesday before 15:05',hol('2026-12-25 10:00')==hol('2026-12-30 15:04')=='R 1.1 on uusaasta ja tainapäev. Küsi, kas tainas tuleb. Kui ei tule, telli rohkem K 30.12 enne 15:05.',hol('2026-12-25 10:00'))
check('(3) too late or no holiday = nothing',hol('2026-12-30 15:05')==hol('2026-12-31 09:00')==hol('2026-11-10 09:00')=='-',hol('2026-12-30 15:05'))
check('(3) an order day that is a holiday itself is skipped',hol('2029-12-20 09:00').endswith('telli rohkem R 21.12 enne 15:05.') and hol('2029-12-21 16:00')=='-' and hol('2026-12-20 09:00').endswith('telli rohkem K 23.12 enne 15:05.'),hol('2026-12-20 09:00'))
TF=PD+'/owner-tasks-v1881.json'
if os.path.exists(TF):os.remove(TF)
tasks=lambda:list(json.load(open(TF))['t'].values()) if os.path.exists(TF) else []
hh=lambda:php('echo pp202100_holiday_html([47,65],new DateTimeImmutable("2026-12-28 10:00",$tz),"x");')
check('(3) a button with the number of kitchens','Meenuta köökidele (2)</button>' in hh(),hh())
post=lambda t:php('echo pp202100_holiday_post([47,65],new DateTimeImmutable($argv[2],$tz));',t)
r=post('2026-12-28 10:00');post('2026-12-28 10:01');t=tasks()
check('(3) one whole task per kitchen, a second tap adds nothing',r=='r70task' and sorted(x['to'][0] for x in t)==[47,65] and all(x['t'].endswith('enne 15:05.') for x in t),(r,t))
check('(3) then it says the kitchens have it','Meenutus on köögis' in hh() and '<form' not in hh(),hh())
check('(3) too late = nothing',post('2026-12-30 16:00')=='' and len(tasks())==2);os.remove(TF)
c,_,hd=req(o,'os/',{'csrf':csrf(page('?v=tainas')[1] if 'name="csrf"' not in h else h),'action':'holiday-remind'});check('(3) the page action answers',c==303 and '?v=kohad' in hd['Location'],(c,hd['Location']))
c,_,hd=req(o,'os/',{'csrf':'bad','action':'holiday-remind'});check('(3) not without csrf',c!=303 or '?v=kohad' not in (hd['Location'] or ''),(c,))
if os.path.exists(TF):os.remove(TF)
c,h=page('?v=kohad');check('Pitseeriad opens',c==200 and not bad(h) and bal(h))
# (4)(5)
for v in('brand','aasta','frantsiis'):
    c,h=page('?v='+v);check(v+' opens with the new layer',c==200 and not bad(h) and 'os-lihtne-v202100.css' in h)
# (6)
json.dump({'days':{D(0):{'n':0,'m':0,'z':{'Margherita':6}},D(1):{'n':9,'m':9000,'mn':9,'p':9,'h':{'12':9},'z':{'Kebab':9}}}},open(PD+'/analytics-days-47.json','w'));os.remove(PD+'/analytics-days-65.json')
c,h=page('?v=ekraan');P6=cut(h,'class="pz10"','</div>');check('(6) no orders today = yesterday on the big screen, never as today',c==200 and 'Eile enim tellitud' in P6 and 'Kebab' in P6 and 'Margherita' not in P6,cut(h,'class="pz10"','</div>'))
for f in glob.glob(PD+'/heartbeat-*.json')+glob.glob(PD+'/print-queue-*.json'):os.remove(f)
check('no style attribute in the new code','style="' not in open(WEB+'/auth/os-lihtne-v202100.php').read())
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
