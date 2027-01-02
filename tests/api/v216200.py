# 21.0.62: the day picture opens on a day with orders and does not compare an unread day; reports without numbers stand last. Run after tests/api/setup.sh.
import os,sys,json,subprocess
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def php(code):
    r=subprocess.run(['php','-r','chdir($argv[1]);'+code,WEB],capture_output=True,text=True)
    try:return json.loads(r.stdout)
    except Exception:return r.stdout[-300:]+r.stderr[-300:]
rd=lambda f:open(WEB+'/'+f,encoding='utf8').read()
t=rd('auth/os-tana-v204200.php')
r=php(r'''$s=file_get_contents("auth/os-tana-v204200.php");foreach(["pp215600_any","pp216200_lastday"] as $f){$a=strpos($s,"function $f(");$b=strpos($s,"\nfunction ",$a+5)?:strlen($s);$c=substr($s,$a,$b-$a);$c=preg_replace("~\n/\*\*.*$~s","",$c);eval($c);}
$n=new DateTimeImmutable("2027-01-05 12:00");$C=static fn($d)=>["pts"=>[7=>["days"=>$d]]];echo json_encode([pp216200_lastday($C(["2027-01-05"=>["n"=>1]]),[7],$n),pp216200_lastday($C(["2027-01-02"=>["n"=>4],"2026-12-30"=>["n"=>2]]),[7],$n),pp216200_lastday($C([]),[7],$n)]);''')
check('today, else the newest day with orders, else yesterday',r==['2027-01-05','2027-01-02','2027-01-04'],r)
check('the picture asks whether the day was read to its end','pp211900_seen($i,$p)' in t and "&&!$hole?" in t)
r=php(r'''function pp206400_mine($x){return [];}function pp206400_reports($a,$b,$c){return "";}function pp206400_report_key($i,$t){return $i;}
$s=file_get_contents("auth/os-read-v201300.php");$a=strpos($s,"const PP219700_GROUP");$z=strpos($s,"function pp201300_rows(");eval("function pp201300_e(\$s){return \$s;}".substr($s,$a,strpos($s,"\n}\n",$z)+2-$a));
$x=static fn($i)=>"<section class=\"panel\" id=\"$i\"><header><h2>$i</h2></header><ul><li>1</li></ul></section>";$h=pp201300_rows($x("a").$x("b").$x("c"),["a"=>"pole veel","b"=>"5 tk"]);
preg_match_all('~<h2>(\w)</h2>~',$h,$m);echo json_encode($m[1]);''')
check('a report without numbers stands last',r==['b','c','a'],r)
check('no empty tile and no empty ratings',"Hinne</span><b><?= $stars?" not in rd('omanik.php') and 'pole veel ühtegi hinnet' not in rd('auth/os-ost-v203200.php'))
check('pages of partners have their own titles',all(x in rd('auth/os-menuu-v206000.php') for x in ("'Kirjad partneritele','votjad&osa=pakk'","'Tellimus trükikojale'][$view")))
check('the guide tells about the address in three languages',all(x in rd('juhend-text-v1846.php') for x in ('Aadress ja uks on kaardil','Адрес и дверь есть на карточке','The address and the door are on the card')))
r=php(r'''$s=file_get_contents("auth/os-v1900.php");$a=strpos($s,"function pp1922_pizzas(");eval(substr($s,$a,strpos($s,"\n}\n",$a)+2-$a));echo json_encode(array_keys(pp1922_pizzas(["Kebabirull kanaga suur"=>9,"Hawaii"=>3,"Kebabitasku"=>5,"Kebab"=>2])));''')
check('v21.0.66: a kebab roll is not a popular pizza, the pizza Kebab is',r==['Hawaii','Kebab'],r)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
