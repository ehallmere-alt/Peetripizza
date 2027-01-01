# 21.0.58: the history of sales older than 35 days stays whole, worn-down days come back from the daily copies. Run after tests/api/setup.sh.
import os,sys,json,time,datetime,subprocess,zoneinfo
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';P=WEB+'/private_data';ID=991;res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
tz=zoneinfo.ZoneInfo('Europe/Tallinn');now=int(time.time());DAY=86400
key=lambda t:datetime.datetime.fromtimestamp(t,tz).strftime('%Y-%m-%d')
oid=lambda i:'live-%024x'%i
def order(t):return {'n':'1','c':t*1000,'m':1000,'s':'k','p':1}
def put(f,j):
    os.makedirs(os.path.dirname(f),exist_ok=True);open(f,'w').write(json.dumps(j))
code='require $argv[1]."/auth/bootstrap.php";require_once $argv[1]."/auth/analytics-store-v1901.php";$r=pp1901_analytics_apply((int)$argv[2],json_decode($argv[3],true));echo json_encode($r["days"]);'
def apply(i):
    r=subprocess.run(['php','-r',code,WEB,str(ID),json.dumps([{'id':oid(i),'number':'1-1','created':(now-60)*1000,'m':500,'s':'k','p':1}])],capture_output=True,text=True)
    try:return json.loads(r.stdout)
    except Exception:print(r.stdout[-300:],r.stderr[-300:]);return {}
F=P+'/analytics-%d.json'%ID;D=P+'/analytics-days-%d.json'%ID;B=P+'/backups/%d/'%ID
import shutil;shutil.rmtree(B,ignore_errors=True)
edge=now-35*DAY;e=key(edge+30);old=key(edge-5*DAY);older=key(edge-9*DAY);two=key(now-2*DAY);gone=key(now-3*DAY)
put(F,{'orders':{oid(1):order(edge-7200),oid(2):order(edge+30),oid(3):order(now-2*DAY),oid(4):order(now-2*DAY)}})
put(D,{'days':{older:{'n':7,'m':7000},old:{'n':1,'m':900},e:{'n':12,'m':12000},gone:{'n':4,'m':400},two:{'n':5,'m':5000}}})
put(B+key(now-13*DAY)+'/analytics-days.json',{'days':{older:{'n':3,'m':3000},old:{'n':40,'m':40000},two:{'n':99,'m':99000}}})
d=apply(50)
check('the 35th day keeps all its orders',d.get(e,{}).get('n')==12,d.get(e))
check('a worn-down day comes back from the copy',d.get(old,{}).get('n')==40 and d[old]['m']==40000,d.get(old))
check('a copy with fewer orders changes nothing',d.get(older,{}).get('n')==7,d.get(older))
check('recent days are still counted from the orders',d.get(two,{}).get('n')==2 and gone not in d,[d.get(two),d.get(gone)])
check('today is counted',d.get(key(now-60),{}).get('n')==1,d.get(key(now-60)))
put(B+key(now-12*DAY)+'/analytics-days.json',{'days':{old:{'n':55,'m':1}}})
d=apply(51)
check('the copies are read once',d.get(old,{}).get('n')==40 and json.load(open(D)).get('fix')==215800,d.get(old))
shutil.rmtree(B,ignore_errors=True)
for f in (F,D,P+'/analytics-%d.lock'%ID):
    if os.path.exists(f):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
