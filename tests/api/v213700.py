# 21.0.37: an order day of dough on a public holiday, Statistika of the Halduskeskus against yesterday up to the same minute. Run after tests/api/setup.sh.
import json,os,subprocess,sys,datetime as dt
from zoneinfo import ZoneInfo
A=os.path.dirname(os.path.abspath(__file__));APP=A+'/web/d1/d2/peetripizza';PD=APP+'/private_data';res=[]
def check(name,ok,info=''):res.append(bool(ok));print(('PASS ' if ok else 'FAIL ')+name+('' if ok else '  -> '+str(info)[:500]))
def php(code,*a):
    r=subprocess.run(['php','-r',code,'--',APP,*a],capture_output=True,text=True)
    try:return json.loads(r.stdout)
    except ValueError:return r.stdout+r.stderr
NEXT=r"require $argv[1].'/auth/bootstrap.php';require $argv[1].'/auth/dough-puha-v213700.php';$o=[];foreach(array_slice($argv,2) as $t)$o[]=pp213700_next(new DateTimeImmutable($t,new DateTimeZone('Europe/Tallinn')));echo json_encode($o);"
r=php(NEXT,'2026-12-30 09:00','2026-12-31 09:00','2027-01-01 09:00','2027-01-02 09:00','2026-12-28 09:00','2027-02-22 10:00','2027-02-24 10:00','2027-03-24 10:00','2027-03-26 10:00')
N={'day':'2027-01-01','name':'uusaasta'}
check('Wednesday before: next order day is a holiday, today can be ordered',r[0]=={**N,'today':False,'order_today':True},r)
check('Thursday: the same, today no ordering',r[1]=={**N,'today':False,'order_today':False},r)
check('the day itself',r[2]=={**N,'today':True,'order_today':True},r)
check('Saturday after and an ordinary Monday: nothing',r[3] is None and r[4] is None,r)
check('24 February (Wednesday) and Good Friday are found the same way',r[5] and r[5]['day']=='2027-02-24' and r[6]['today'] and r[7]['day']=='2027-03-26' and r[8]['today'],r)
TUL=r"require $argv[1].'/auth/bootstrap.php';foreach(['dough-real-v201200','dough-tuleb-v208800','dough-puha-v213700'] as $f)require_once $argv[1].'/auth/'.$f.'.php';$o=[];foreach(array_slice($argv,2) as $t)$o[]=pp208800_coming(987654,[],[],new DateTimeImmutable($t,new DateTimeZone('Europe/Tallinn')))['usual'];echo json_encode($o);"
r=php(TUL,'2027-01-02 09:00','2026-12-31 09:00');check('the day after a holiday: a missing order is no alarm, after a usual day it is',r==[False,True],r)
W=lambda f:open(APP+'/'+f,encoding='utf-8').read()
check('dough API gives the holiday to the page',"'holiday'=>pp213700_next($nowG)" in W('api/dough.php') and 'ph137' in W('assets/dough-tuleb-v208800.js'))
# Statistika API through a real kitchen session
S=r"""session_name('PEETRI_STAFF');require $argv[1].'/auth/bootstrap.php';pp_start();$_SESSION['pp_pizzeria']=['id'=>987654,'name'=>'T'];$_SESSION['pp_staff']='T';$_SESSION['pp_logged_in']=$_SESSION['pp_last_seen']=time();$_GET['period']=$argv[2];$_SERVER['REQUEST_METHOD']='GET';ob_start();register_shutdown_function(function(){$x=ob_get_clean();echo $x;});require $argv[1].'/api/kitchen-analytics.php';"""
T=ZoneInfo('Europe/Tallinn');now=dt.datetime.now(T);y0=(now-dt.timedelta(days=1)).replace(hour=0,minute=0,second=0,microsecond=0);yn=now-dt.timedelta(days=1)
ms=lambda d:int(d.timestamp()*1000)
F=PD+'/analytics-987654.json';D=PD+'/analytics-days-987654.json';os.makedirs(PD,exist_ok=True)
early=y0+dt.timedelta(seconds=1);late=y0.replace(hour=23,minute=59,second=59)
rows={'live-%024x'%1:{'n':'1','c':ms(early)},'live-%024x'%2:{'n':'2','c':ms(late)}}
def api(rows,days,p='today'):
    json.dump({'orders':rows},open(F,'w'));json.dump({'days':days},open(D,'w'));return php(S,p)
edge=now.hour==23 and now.minute>=57 or now.hour==0 and now.minute<3
r=api(rows,{});check('today: yesterday counted only up to now',edge or (isinstance(r,dict) and r.get('yesterday_sofar')==1),r)
r=api({},{});check('no order of yesterday known: no comparison',isinstance(r,dict) and 'yesterday_sofar' in r and r['yesterday_sofar'] is None,r)
r=api(rows,{},'yesterday');check('other periods: no comparison',isinstance(r,dict) and r['yesterday_sofar'] is None,r)
for f in(F,D):os.path.exists(f) and os.remove(f)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
