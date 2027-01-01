# 21.0.57: long orders keep every topping on the way to the card and the ticket, clocks in Tallinn time. Run after tests/api/setup.sh.
import os,sys,subprocess
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
code=r'''chdir($argv[1]);require "auth/bootstrap.php";require_once "api/live-normalize-v150.php";
function pp_kitchen_customer_name($o){return "x";}function pp_kitchen_customer_phone($o){return "";}
$t=[];for($i=1;$i<=24;$i++)$t[]=["topping_id"=>"z".$i,"name"=>"Pikanimeline lisand ".$i,"isSauce"=>false,"isOriginal"=>false];
$h=array_slice($t,0,6);
$o=["id"=>1,"order_number"=>"12","status"=>"sent","time_sent"=>"2026-12-31T10:00:00Z","pizzas"=>[["name"=>"Suur nimi","size"=>"large","base"=>"thin","toppings"=>$t],["name"=>"Half and half","size"=>"large","halves"=>["left"=>["name"=>"Margherita","toppings"=>$h],"right"=>["name"=>"Pepperoni","toppings"=>$h]]]]];
$c=pp150_clean_order($o);echo json_encode($c["items"],JSON_UNESCAPED_UNICODE);'''
r=subprocess.run(['php','-r',code,WEB],capture_output=True,text=True);r=r.stdout+r.stderr
check('24 added toppings: the last one is still there','Pikanimeline lisand 24"' in r,r[-300:])
check('a half with six additions is whole',r.count('+ Pikanimeline lisand 6')==2,r[-500:])
rd=lambda f:open(WEB+'/'+f,encoding='utf8').read()
check('the print queue and the 31-day list keep the same length',"pp1822_str($it[0]??'',1000)" in rd('api/print-queue-v1822.php') and "$str($it[0]??'',1000)" in rd('api/handed-v1868.php') and "slice(0,1000);" in rd('assets/print-v169.js'))
check('the Pappa ticket has its own logo file',os.path.isfile(WEB+'/assets/receipt-logo-pappa-v1850.png') and 'receipt-logo-pappa-v1850.png' in rd('assets/print-v169.js'))
check('no lookbehind in the kitchen (old iPads stop on it)',all('(?<!' not in rd('assets/'+f) and '(?<=' not in rd('assets/'+f) for f in ('app-core-v141.js','cards-v19680.js','print-v169.js')))
check('login: Tallinn time, the button does not cover the password',"timeZone:'Europe/Tallinn'" in rd('assets/login-v175.js') and ':not(:has(.pl1828-open))' in rd('assets/login-v1884.css'))
check('Süsteemi tervis checks the clock of the device',"key:'clock'" in rd('assets/health-v1795.js'))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
