# 20.95: Tainas in OS is one list of real dough orders. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',A+'/web/d1/peetri_owner_auth.php'],check=True)
open(A+'/web/d1/peetri_locations.php','w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j

bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
txt=lambda h:re.sub(r'\s+',' ',html.unescape(re.sub('<[^>]+>',' ',h)))
def php(code,*a):
    r=subprocess.run(['php','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require "auth/os-sammud-v209100.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
main=lambda h:h[h.index('<main'):h.index('</main>')]
from datetime import date,timedelta
TZ='new DateTimeZone("Europe/Tallinn")'
def run(code,*a):
    r=subprocess.run(['php','-d','display_errors=1','-r','declare(strict_types=1);chdir($argv[1]);foreach(["bootstrap","owner-v1861","os-v1895","os-v19180","dough-real-v201200","os-prognoos-v19960","os-kaebused-v19530","os-otsus-v201000","os-tellitud-v209500"] as $f)require_once "auth/$f.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
SD=lambda i:PD+'/dough-site-days-%d.json'%i
put=lambda i,d:json.dump({k:{'i':v,'n':1,'t':'12:01'} for k,v in d.items()},open(SD(i),'w'))
# owner 27.12: 26 tubs on Mon 21.12, 15 on Sat 26.12
put(47,{'2026-12-14':{'jahutatud':20},'2026-12-21':{'jahutatud':26,'kylmutatud':1},'2026-12-26':{'jahutatud':15}});put(65,{})
O=json.loads(run('echo json_encode(pp209500_orders(47,new DateTimeImmutable("2026-12-27 12:00",'+TZ+')));'))
check('the quantity of the site is tubs; an order outside E, K, R counts',list(O)==['2026-12-26','2026-12-21','2026-12-14'] and O['2026-12-26']['v']==15 and O['2026-12-21']['v']==26 and O['2026-12-21']['f']==1,O)
U=lambda wd,t:run('echo pp209500_usual(pp209500_orders(47,new DateTimeImmutable("2026-12-27 12:00",'+TZ+')),(int)$argv[2],$argv[3]);',str(wd),t)
check('usual: the mean of two Mondays; one Saturday or today is not enough',U(1,'2026-12-27')=='23 vanni' and U(6,'2026-12-27')=='' and U(1,'2026-12-21')=='',(U(1,'2026-12-27'),U(6,'2026-12-27'),U(1,'2026-12-21')))
# the page, any day of the week
T=date.fromisoformat(run('echo (new DateTimeImmutable("now",'+TZ+'))->format("Y-m-d");'))
nx=run('echo pp19963_orders(new DateTimeImmutable("now",'+TZ+'),1)[0]["day"];');nx=date.fromisoformat(nx)
# the last two same weekdays that were not holidays (in January a Friday has 1.01 and 25.12 behind it)
off=lambda d:run('echo isset(pp201000_holidays((int)$argv[2])[$argv[3]])?1:0;',str(d.year),d.isoformat())=='1'
w=[d for d in (nx-timedelta(days=7*i) for i in range(1,7)) if not off(d)][:2]
json.dump({'days':{(T-timedelta(days=i)).isoformat():{'n':9,'m':9000,'mn':9,'p':10} for i in range(1,30)}},open(PD+'/analytics-days-47.json','w'))
put(47,{w[0].isoformat():{'jahutatud':26},w[1].isoformat():{'jahutatud':20}})
c,h=page('tainas');m=main(h);t=txt(m)
check('Tainas: one list, what a tub is stands on top',c==200 and not bad(h) and bal(h) and m.count('<section')==1 and '1 vann = 15 taignapalli' in t and '26 vanni' in t and 'data-pr48' in h and '390 palli' in t and t.count('23 vanni')==1,t)
check('no amount from pizzas, no «ei tellinud»',not any(x in t for x in('Kui palju tellida','Kes kui palju','pitsat','Ei tellinud','tellimata','Soovitus')) and 'Ühtegi tellimust pole näha: 1' in t and 'Kose' in t.split('Ühtegi tellimust pole näha')[1],t)
put(47,{w[0].isoformat():{'jahutatud':26}});c,h=page('tainas');check('one order: nothing is called usual',not bad(h) and 'Tavaliselt' not in txt(main(h)),txt(main(h)))
os.remove(SD(47));c,h=page('tainas');check('nothing seen at all: said plainly',c==200 and not bad(h) and bal(h) and 'Ühtegi taignatellimust pole veel näha' in h)
# v21.0.21 owner 28.12 «не понятно что куда»: by the day the dough comes; an old order never stands with the coming ones
G=lambda h:{re.sub('<[^>]+>','',x.split('</h3>')[0]).split(' ')[0]:x for x in main(h).split('class="gh95"><h3>')[1:]}
D=lambda n:(T-timedelta(days=n)).isoformat()
put(47,{D(0):{'jahutatud':20,'kylmutatud':1},D(12):{'jahutatud':9}});put(65,{D(12):{'jahutatud':14}})
c,h=page('tainas');g=G(h);check('groups: tomorrow and «pole näha»',not bad(h) and bal(h) and list(g)==['Homme','Uut'] and 'Kolde' in g['Homme'] and '360 palli' in g['Homme'] and 'Kose' not in g['Homme'] and 'Kose' in g['Uut'].split('</ul>')[0] and 'Kolde' not in g['Uut'].split('</ul>')[0],txt(main(h)))
check('the order before is under a tap','9 vanni' in txt(main(h)).split('Varasemad tellimused')[1] and '9 vanni' not in txt(main(h)).split('Varasemad tellimused')[0],txt(main(h)))
put(47,{D(0):{'jahutatud':20},D(1):{'jahutatud':7}});put(65,{D(0):{'jahutatud':3,'kylmutatud':2}})
c,h=page('tainas');g=G(h);check('ordered on two days: stands in both, the total of the day on top',not bad(h) and bal(h) and list(g)==['Täna','Homme'] and '7 vanni' in g['Täna'] and '23 vanni · 2 kasti külmutatud' in txt(g['Homme']) and '2 pitseeriat' in g['Homme'],txt(main(h)))
os.remove(SD(47))
check('no inline style',' style="' not in main(h))
check('dough is read on the other pages and by the cron too','pp1941_dough_poll($ids,1800)' in open(WEB+'/omanik.php').read() and 'pp1941_dough_poll($ids,1800)' in open(WEB+'/tools/os-feed.php').read())
for f in(SD(65),PD+'/analytics-days-47.json'):os.path.exists(f) and os.remove(f)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
