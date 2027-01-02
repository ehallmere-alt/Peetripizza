# 21.0.56: New Year's Day on the screens: no forecast without orders, no example money on the A4, «0» and «–» in the week, one-of-something words. Run after tests/api/setup.sh.
import re,os,sys,subprocess
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def php(code):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";$_SERVER["HTTPS"]="on";$_SERVER["REQUEST_METHOD"]="GET";date_default_timezone_set("Europe/Tallinn");chdir($argv[1]);foreach(["bootstrap","owner-v1847","owner-v1861","owner-v1869","owner-v1881","os-v1895","os-v1896","os-chart-v19800","os-koht-v19980","os-stats-v19320","os-franchise-v19280","os-naita-v201500","os-tana-v204200"] as $f)require_once "auth/$f.php";'+code,WEB],capture_output=True,text=True);return (p.stdout+p.stderr).strip()
H='$a=array_fill(0,24,0);$b=$a;$b[11]=10;$b[12]=20;$b[18]=60;'
r=php(H+'echo json_encode([pp1896_forecast($a,$b,12,0.9),substr_count(pp1896_cum_svg($a,$b,12,"E",0.9),"fc96"),pp19800_svg($a,$b,12,"T","E",false,false,true,false,0.9)[1]]);$a[11]=9;echo "|",json_encode([pp1896_forecast($a,$b,12,0.9)>20,substr_count(pp1896_cum_svg($a,$b,12,"E",0.9),"fc96"),pp19800_svg($a,$b,12,"T","E",false,false,true,false,0.9)[1]>20]);$a[11]=0;echo "|",json_encode(pp1896_forecast($a,$b,10,0.5));')
q=r.split('|');check('not one order while usually there are: no forecast in words or lines',q[0]=='[null,0,null]',r)
check('with orders the forecast is there',q[-2:][0]=='[true,1,true]',r);check('before the usual first order: last week as it was',q[-1]=='90',r)
W='$z=new DateTimeZone("Europe/Tallinn");$d=["2026-12-30"=>["m"=>5000],"2027-01-02"=>["m"=>4000]];$l=["2026-12-30","2026-12-31","2027-01-01","2027-01-02","2027-01-03"];$f=fn($t)=>implode(",",(function($h){preg_match_all("~<b>([^<]*)</b>~",$h,$m);return $m[1];})(pp19980_week($d,$l,$t===""?0:(new DateTimeImmutable($t,$z))->getTimestamp())));'
r=php(W+'echo $f("2027-01-03 09:00")," ",$f("2027-01-01 23:30")," ",$f("");').split(' ')
check('a day that was read to its end without orders is 0',r[0]=='50,0,0,40,0',r);check('a day after the last read is a dash',r[1]=='50,0,0,40,–',r);check('never read: a dash',r[2]=='50,–,–,40,–',r)
r=php('echo pp201500_contracts([["pid"=>47,"end"=>"2099-01-01","demo"=>1]],["boss"=>true,"ids"=>[47,65],"today"=>"2027-01-01","nameOf"=>fn($i)=>"P".$i]),"|",pp201500_contracts([["pid"=>47,"end"=>"2099-01-01"]],["boss"=>true,"ids"=>[47,65],"today"=>"2027-01-01","nameOf"=>fn($i)=>"P".$i]);')
q=r.split('|');check('an example is not a valid contract','<b>0 / 2</b>' in q[0] and '<b>1 / 2</b>' in q[-1],r)
s=open(WEB+'/omanik.php').read();check('the A4 counts no example contracts',re.search(r"\$fee320=\$boss\?array_filter\(pp19320_fees\(.*!\$f\['demo'\]",s))
rd=lambda f:open(WEB+'/assets/'+f).read()
check('«1 tellimus», «1 toode», «1 pilt», «1 tahvel»',"day.count===1?' tellimus · '" in rd('valmis-v1868.js') and "===1?' toode'" in rd('app-b-v1767.js') and "'1 pilt'" in rd('os-pildid-v204500.js') and "===1?' tahvel'" in rd('check-v1749.js'))
check('Tooted does not say «everything can be ordered» next to a red line','Kõik tooted saadaval' not in rd('ui-v1913.js'))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
