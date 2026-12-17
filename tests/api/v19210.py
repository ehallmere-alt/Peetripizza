# 19.21: Robinsoni OS — nothing runs over other text or out of the screen on phone, tablet and computer.
# Owner 17.12 (iPhone screenshot): «Проверь чтоб на телефоне и планшете и компьютере не вылезало ничего».
# 12 pizzerias with long names, every OS tab, every folded block opened; v19210-layout.js reports text over text,
# text outside the screen and a page wider than the screen. Local files only. Run after tests/api/setup.sh.
import json,os,random,datetime,subprocess,time,glob,tempfile,sys
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
names=[(65,'Kose'),(81,'Viimsi'),(82,'Peetri Selver'),(83,'Haabersti'),(47,'Kolde Selver'),(50,'Keila'),(84,'Laulasmaa'),(85,'Lasnamäe Virbi'),(86,'Maardu'),(87,'Mustamäe'),(88,'Aardla'),(89,'Pärnu mnt 326 Nõmme')]
open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'%s']"%(i,n) for i,n in names)+'];')
random.seed(3);tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date();now=int(time.time())
pz=['Pepperoni','Margherita','Kebabi pitsa erikastmega','Hawaii','Peetri lemmik','Coca-Cola 0,5l','Kana BBQ','Vegan suur aiapitsa']
for i,(id,n) in enumerate(names):
    days={}
    for k in range(60):
        d=(today-datetime.timedelta(days=k)).isoformat()
        if id==88 and k==0: continue
        nn=random.randint(1,30);m=nn*random.randint(1500,4500)
        days[d]={'n':nn,'m':m,'mn':nn,'p':nn*2,'late':0,'dl':nn,'ps':nn*14,'pn':nn,'h':{str(h):random.randint(0,4) for h in range(10,23)},'s':{'k':nn//3,'d':nn//3,'h':nn//3},'z':{p:random.randint(1,9) for p in pz}}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%id,'w'))
    if i%4!=3: json.dump({'dev1':{'seen':now-20,'mode':'live','live_at':now-30,'version':'19.20.0'}},open(PD+'/heartbeat-%d.json'%id,'w'))
    if i%3==0:
        r=[{'d':today.isoformat(),'at':now*1000,'n':'P-%d'%j,'s':random.randint(3,5),'c':'Väga maitsev pitsa, kuller oli kiire ja sõbralik, aitäh!','f':'Mari'} for j in range(4)]
        json.dump({'r':r},open(PD+'/ratings-%d.json'%id,'w'))
hrs=[{'days':[1,2,3,4,5],'mode':'range','fromHour':10,'toHour':22},{'days':[6],'mode':'range','fromHour':11,'toHour':23},{'days':[7],'mode':'closed'}]
rows={str(i):{'wait':20,'closed':i==86,'hours':hrs,'phone':'+372 5555 5555','toppings':[],'products':[]} for i,_ in names}
json.dump({'at':now+3600,'rows':rows},open(PD+'/owner-site-v1847.json','w'))
od=[];d=today
while len(od)<2:
    if d.isoweekday() in (1,3,5):od.append(d)
    d-=datetime.timedelta(days=1)
for i,_ in names[:8]:
    json.dump({od[0].isoformat():{'i':{'jahutatud':6+i%5,'kulmutatud':1},'n':1,'t':'13:46'},od[1].isoformat():{'i':{'jahutatud':12},'n':1,'t':'10:02'}},open(PD+'/dough-site-days-%d.json'%i,'w'))

for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
env=dict(os.environ);env.setdefault('NODE_PATH',subprocess.run(['npm','root','-g'],capture_output=True,text=True).stdout.strip())
r=subprocess.run(['node',A+'/v19210-layout.js'],capture_output=True,text=True,env=env,timeout=900)
print(r.stdout[-6000:],r.stderr[-2000:])
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
check('checker ran and logged in',r.returncode==0 and 'TOTAL' in r.stdout,r.stdout[-400:]+r.stderr[-400:])
for sz in ['phone','phoneS','tablet','tabletL','desktop']:
    bad=[l for l in r.stdout.splitlines() if l.startswith(sz+' ')]
    check(sz+': no text over text, nothing outside the screen',not bad,bad[:6])
for f in glob.glob(PD+'/analytics-days-*.json')+glob.glob(PD+'/heartbeat-*.json')+glob.glob(PD+'/ratings-*.json')+glob.glob(PD+'/dough-site-days-*.json')+[PD+'/owner-site-v1847.json',LOC,OWNER]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
