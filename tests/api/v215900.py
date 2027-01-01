# 21.0.59: unread days, worn-down history, copies without a tablet, pizzas without drinks, Tallinn clock. Run after tests/api/setup.sh.
import os,sys,json,subprocess,shutil
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';P=WEB+'/private_data';res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def php(code,*a):
    r=subprocess.run(['php','-r','chdir($argv[1]);'+code,WEB,*a],capture_output=True,text=True)
    try:return json.loads(r.stdout)
    except Exception:return r.stdout[-300:]+r.stderr[-300:]
r=php(r'''require "auth/os-naha-v211900.php";require "auth/os-augud-v215900.php";$tz=new DateTimeZone("Europe/Tallinn");$now=new DateTimeImmutable("2027-01-05 12:00",$tz);
$D=[];for($i=1;$i<=12;$i++)$D[$now->modify("-$i days")->format("Y-m-d")]=["n"=>20];unset($D["2027-01-03"],$D["2027-01-04"],$D["2026-12-27"]);
$t=static fn($s)=>(new DateTimeImmutable($s,$tz))->getTimestamp();$id=9911;
$w=[];for($i=0;$i<40;$i++)$w[(new DateTimeImmutable("2026-11-28",$tz))->modify("+$i days")->format("Y-m-d")]=["n"=>30];$ok=$w;foreach(["2026-11-14","2026-11-15","2026-11-16"] as $d){$w[$d]=["n"=>1];$ok[$d]=["n"=>25];}
echo json_encode([array_keys(pp215900_gaps($id,["days"=>$D,"live_at"=>$t("2027-01-02 22:00")],"2026-12-30","2027-01-06",$now)),pp215900_gaps($id,["days"=>$D,"live_at"=>$t("2027-01-05 11:00")],"2026-12-30","2027-01-06",$now),
pp215900_lost($w),pp215900_lost($ok),pp215900_lost_line([1=>["days"=>$w]],"2026-11-01"),pp215900_lost_line([1=>["days"=>$w]],"2026-12-01")]);''')
check('a day after the last read is unread, a day quiet last week too is not',r[0]==['2027-01-04'],r)
check('read today: no unread days',r[1]==[],r)
check('worn-down days are named, whole ones are not',r[2]=='2026-11-16' and r[3]=='',r)
check('the line only for a period that reaches them','Kuni 16.11.2026' in r[4] and r[5]=='',r)
I=9912;root=P+'/backups/%d'%I;shutil.rmtree(root,ignore_errors=True)
os.makedirs(root+'/2026-01-01',exist_ok=True);open(root+'/2026-01-01/meta.json','w').write('{"at":1,"files":1}')
F=P+'/analytics-days-%d.json'%I;open(F,'w').write('{"days":{"2026-12-01":{"n":3}}}')
r=php(r'''require "auth/koopia-v215900.php";$d=getcwd()."/private_data";pp215900_auto($d,9912);$a=pp1716b_list($d."/backups/9912");pp215900_auto($d,9912);echo json_encode([$a,pp1716b_list($d."/backups/9912")]);''')
check('the OS reader makes the copy of the day, old ones go',isinstance(r,list) and len(r[0])==1 and r[0][0]['files']==1 and r[0]==r[1],r)
check('the OS reader calls it','pp215900_auto(' in open(WEB+'/auth/os-feed-v1901.php').read())
shutil.rmtree(root,ignore_errors=True);os.remove(F)
r=php(r'''foreach(["sell-v19360","os-kodufoto-v20500","os-aasta-v201100"] as $f)require_once "auth/$f.php";echo json_encode(array_values(array_filter(["Margherita","Coca-Cola 0,5","Vesi","Carbonara"],static fn($n)=>!pp201100_not_pizza($n))));''')
check('popular pizzas without drinks',r==['Margherita','Carbonara'],r)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
