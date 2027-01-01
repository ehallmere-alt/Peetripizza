# 21.0.61: the door note of a delivery order, numbered tablets' data, monthly copy of the sales history, OS pages without empty parts. Run after tests/api/setup.sh.
import os,sys,json,re,subprocess,shutil
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';P=WEB+'/private_data';res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def php(code,*a):
    r=subprocess.run(['php','-r','chdir($argv[1]);'+code,WEB,*a],capture_output=True,text=True)
    try:return json.loads(r.stdout)
    except Exception:return r.stdout[-300:]+r.stderr[-300:]
rd=lambda f:open(WEB+'/'+f,encoding='utf8').read()
r=php(r'''require "auth/bootstrap.php";require_once "api/live-normalize-v150.php";
function pp_kitchen_customer_name($o){return "x";}function pp_kitchen_customer_phone($o){return "";}
$o=["id"=>1,"order_number"=>"12","status"=>"sent","time_sent"=>"2026-12-31T10:00:00Z","pizzas"=>[],"delivery_notes"=>"  korter 5, uks 12 ".str_repeat("a",400)];
$d=pp150_clean_order($o+["serving"=>"delivery"]);$t=pp150_clean_order($o+["serving"=>"takeaway"]);echo json_encode([$d["addressNote"]??"",$t["addressNote"]??""]);''')
check('door note: only for a courier order, at most 200 signs',isinstance(r,list) and r[0].startswith('korter 5, uks 12') and len(r[0])<=200 and r[1]=='',r)
check('it never reaches the history of OS',"addressNote" in rd('auth/os-feed-v1901.php'))
I=9913;root=P+'/backups/%d'%I;shutil.rmtree(root,ignore_errors=True);F=P+'/analytics-days-%d.json'%I;open(F,'w').write('{"days":{"2026-12-01":{"n":3}}}')
r=php(r'''require "auth/koopia-v215900.php";$d=getcwd()."/private_data";$r=$d."/backups/9913";pp215900_auto($d,9913);$a=count(glob($r."/kuud/*.json"));$t=(new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");
$same=md5_file($r."/kuud/".substr($t,0,7).".json")===md5_file($d."/analytics-days-9913.json");$again=pp216100_month($r,$t);
foreach(range(1,12) as $i)file_put_contents($r."/kuud/2025-".sprintf("%02d",$i).".json","{}");pp216100_month($r,$t);$F=array_map("basename",glob($r."/kuud/*.json"));
echo json_encode([$a,$same,$again,count($F),in_array("2025-01.json",$F,true),pp216100_copies($d,[9913]),count(pp1716b_list($r))]);''')
check('one copy of the sales history a month, twelve kept, the newest stays',isinstance(r,list) and r[:5]==[1,True,False,12,False],r)
check('Tervis counts it, the daily list does not',isinstance(r,list) and r[5][1:]==[1,12] and r[5][0]>0 and r[6]==1,r)
open(root+'/2020-01-02.txt','w').close();shutil.rmtree(root,ignore_errors=True);os.remove(F)
r=php(r'''require "auth/os-naha-v211900.php";require "auth/os-augud-v215900.php";$tz=new DateTimeZone("Europe/Tallinn");$now=new DateTimeImmutable("2027-01-05 12:00",$tz);$D=[1=>["days"=>["2026-11-20"=>["n"=>5],"2026-11-10"=>["n"=>5]]]];$t=$now->getTimestamp();
echo json_encode([pp216100_history($D,[$t-3600,1,2],$now),pp216100_history($D,[$t-5*86400,1,0],$now),pp216100_history($D,[0,0,0],$now),pp216100_history([],[0,0,0],$now)]);''')
check('since when the history is kept and the last copy',isinstance(r,list) and r[0]==['ok','Alates 10.11.2026. Viimane koopia 5.1 kell 11:00, kuukoopiaid 2'],r)
check('an old copy or none is a warning, no days yet is not',isinstance(r,list) and [x[0] for x in r]==['ok','warn','warn','off'],r)
o=rd('omanik.php');t=rd('auth/os-tellitud-v209500.php')
check('one print button in Tainas, in its heading',t.count('data-pr48')==1 and "$view==='tainas'" in rd('auth/os-moistlik-v204800.php') and "closest('[data-pr48]')" in rd('assets/os-moistlik-v204800.js'))
check('no empty tile for the rating',"Klientide hinne</span><b><?= $mSt" not in o and "$v==='—'?''" in rd('auth/os-aasta-v201100.php'))
check('«Lisa partner» is folded','id="lisa59"><details' in rd('auth/os-votjad-v205900.php'))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
