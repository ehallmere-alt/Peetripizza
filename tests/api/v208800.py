# 20.88.0: dough on its way — ordered today comes tomorrow, ordered yesterday comes today; a missing order is «not seen», never «nothing comes».
import json,os,subprocess,sys
A=os.path.dirname(os.path.abspath(__file__));APP=A+'/web/d1/d2/peetripizza';PD=APP+'/private_data';ID=65;bad=0
def check(name,ok,detail=''):
    global bad
    print(('PASS ' if ok else 'FAIL ')+name+('' if ok else ' -> '+str(detail)[:400]))
    if not ok:bad+=1
PHP=r'''require $argv[1].'/auth/bootstrap.php';require $argv[1].'/auth/dough-real-v201200.php';require $argv[1].'/auth/dough-tuleb-v208800.php';
$cat=['chilled'=>['name'=>'Jahutatud pitsapall','pack'=>15],'frozen'=>['name'=>'Külmutatud pitsapall','pack'=>60]];
$now=new DateTimeImmutable($argv[2],new DateTimeZone('Europe/Tallinn'));$rows=json_decode($argv[3],true);
echo json_encode(pp208800_coming(65,pp201200_history(65,$rows,$cat,$now),$cat,$now),JSON_UNESCAPED_UNICODE);'''
def at(when,rows=()):
    r=subprocess.run(['php','-r',PHP,'--',APP,when,json.dumps(list(rows))],capture_output=True,text=True)
    try:return json.loads(r.stdout)
    except ValueError:return {'list':[],'state':r.stdout+r.stderr}
DAYS=PD+'/dough-site-days-65.json';SITE=PD+'/dough-site-65.json'
os.makedirs(PD,exist_ok=True)
def put(f,j):json.dump(j,open(f,'w'))
put(DAYS,{'2026-12-28':{'i':{'jahutatud':26,'kylmutatud':1,'uus_asi':2},'n':1,'t':'12:01'}})
r=at('2026-12-28 18:00');x=r['list'][0] if r['list'] else {}
check('Monday evening: comes tomorrow',(x.get('when'),x.get('day'),x.get('time'))==('tomorrow','2026-12-29','12:01'),r)
check('tubs, balls and an unknown product',[(i['n'],i['unit'],i['sub']) for i in x.get('items',[])]==[(26,'vanni','390 palli'),(1,'kast','60 palli'),(2,'','')],r)
r=at('2026-12-29 07:00');check('Tuesday: comes today',[(c['when'],c['day']) for c in r['list']]==[('today','2026-12-29')],r)
r=at('2026-12-31 09:00');check('nothing seen, not read yesterday',(r['list'],r['state'],r.get('read'),r.get('usual'))==([],'unknown','',True),r)
put(SITE,{'day':'2026-12-31','orders':[],'_at':1,'seen':{'2026-12-30':'16:20'}})
r=at('2026-12-31 09:00');check('nothing seen, says until when it was read',(r['state'],r.get('read'))==('unknown','16:20'),r)
put(DAYS,{'2026-12-26':{'i':{'jahutatud':15},'n':1,'t':'11:00'}})
r=at('2026-12-27 12:11');check('Saturday order comes on Sunday (owner 27.12)',[(c['when'],c['items'][0]['n']) for c in r['list']]==[('today',15)],r)
subprocess.run(['php','-r',"require $argv[1].'/auth/bootstrap.php';require_once $argv[1].'/auth/os-v1941.php';pp1941_days_save(65,'2026-12-26',[]);",'--',APP],check=True)
r=at('2026-12-27 12:11');check('an empty answer later that day does not wipe it',[c['items'][0]['n'] for c in r['list']]==[15],r)
put(DAYS,{})
own={'id':'a'*16,'created_at':'2026-12-30T10:00:00+02:00','status':'Tellitud','items':[{'key':'chilled','name':'Jahutatud pitsapall','packages':7}]}
r=at('2026-12-31 09:00',[own]);check('saved only here is not on its way',r['list']==[],r)
r=at('2026-12-31 09:00',[{**own,'site_status':'sent','site_sent_at':'2026-12-30T08:00:00+00:00'}]);check('sent from the app is',[i['n'] for c in r['list'] for i in c['items']]==[7],r)
seen=subprocess.run(['php','-r',"require $argv[1].'/auth/bootstrap.php';require_once $argv[1].'/auth/os-v1941.php';$s=[];for($i=1;$i<10;$i++)$s['seen']=pp208800_seen($s,'2026-12-0'.$i,'16:00');echo json_encode(pp208800_seen($s,'2026-12-09'));",'--',APP],capture_output=True,text=True).stdout
check('last 7 days kept, a failed read adds nothing',list(json.loads(seen))==['2026-12-0%d'%i for i in range(3,10)],seen)
for f in(DAYS,SITE):os.remove(f)
print('v208800:',bad,'failed');sys.exit(1 if bad else 0)
