# 21.0.21: the daily totals of a pizzeria are read once per page and again only when the file changed. Local files only. Run after tests/api/setup.sh.
import subprocess,json,os,sys
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
res=[]
def check(n,c,i=''):
    res.append(bool(c));print(('PASS ' if c else 'FAIL ')+n+('' if c else '  -> '+str(i)[:400]))
F=PD+'/analytics-days-47.json'
json.dump({'days':{'2026-12-%02d'%i:{'n':i,'m':i*100,'z':{'Pizza %d'%k:k for k in range(300)}} for i in range(1,29)}},open(F,'w'))
def run(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require_once "auth/owner-v1861.php";'+code,'--',WEB,F],capture_output=True,text=True);return r.stdout+r.stderr
check('the same totals as in the file',run('echo json_encode(pp1847_days(47)===json_decode(file_get_contents($argv[2]),true)["days"]);')=='true')
r=run('$k=[];$a=memory_get_usage();$k[]=pp1847_point(47);$b=memory_get_usage();for($i=0;$i<9;$i++)$k[]=pp1847_point(47);$c=memory_get_usage();echo json_encode([$b-$a,$c-$b]);')
x=json.loads(r);check('ten readers share one copy',x[0]>200000 and x[1]<x[0]/5,r)
r=run('$a=count(pp1847_days(47));file_put_contents($argv[2].".t",json_encode(["days"=>["2026-12-28"=>["n"=>7]]]));rename($argv[2].".t",$argv[2]);echo $a.":".json_encode(pp1847_days(47));unlink($argv[2]);echo ":".count(pp1847_days(47));')
check('new totals written during the page are seen, a missing file is empty',r=='28:{"2026-12-28":{"n":7}}:0',r)
open(F,'w').write('{broken');check('a broken file is empty, no error',run('echo count(pp1847_days(47));')=='0');os.remove(F)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
