# 19.72: six fixes of the 22.12 check. Ids of digits only (Retseptid, remove examples), the tablet gets only the orders it needs,
# half slices in Boonused, the bonus ledger is trimmed, customer status page with a big file, «kinnitatud» SMS only after the
# site accepted, lock files cleaned, tools/diag.php reads encrypted sessions. Mock only (run after tests/api/setup.sh).
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,hashlib
from datetime import datetime,timezone
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';SMS=A+'/sms-v19290.json';GW=A+'/gw-v19720.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(jar,path,data=None,js=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if js is not None:body=json.dumps(js).encode();h['Content-Type']='application/json';h['X-CSRF-Token']=jar['csrf']
    elif data is not None:body=urllib.parse.urlencode(data,doseq=True).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def php(code):
    p=subprocess.run(['php','-r','require $argv[1];require $argv[2];require $argv[3];'+code,WEB+'/auth/bootstrap.php',WEB+'/auth/official-v1843.php',WEB+'/auth/notify-v1875.php'],capture_output=True,text=True,cwd=WEB)
    return p.stdout+p.stderr
def dump(name,v):json.dump(v,open(PD+'/'+name,'w'))
def load(name):return json.load(open(PD+'/'+name))
def mode(v):open(A+'/mode.txt','w').write(v)
def sms():
    try:return json.load(open(SMS))
    except Exception:return []
iso=lambda t:datetime.fromtimestamp(t,timezone.utc).strftime('%Y-%m-%dT%H:%M:%S+00:00')
lid=lambda n:'live-'+hashlib.sha256(('id:%s'%n).encode()).hexdigest()[:24]
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
for f in (SMS,GW):
    if os.path.exists(f):os.remove(f)
mode('ok');now=int(time.time())
nf=WEB+'/auth/notify-v1875.php';s=open(nf).read();open(nf,'w').write(s.replace('https://api.messente.com','http://127.0.0.1:8098'))
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
os.makedirs(PD,exist_ok=True)

# 1. ids of digits only
o={};c,h=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h=req(o,'os/?v=frantsiis');req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-add'})
for f,ks in (('recipes-v19250.json',['list']),('frantsiis-v19280.json',['koolitus','lepingud','partnerid','pakkumised'])):
    j=load(f);n=12345670
    for k in ks:
        j[k]={str(n+i):r for i,r in enumerate((j.get(k) or {}).values())};n+=100
    dump(f,j)
c,h=req(o,'os/?v=retseptid');check('Retseptid opens to the end with a digits-only id',c==200 and '</html>' in h and h.count('rc251-card')>=3,(c,h[-200:]))
c,h=req(o,'os/?v=frantsiis');c,_=req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-del','sure':'1'})
check('examples with digits-only ids are removed',c==303 and not load('recipes-v19250.json')['list'],c)

# kitchen login
k={};c,h=req(k,'');c,_=req(k,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'});c,h=req(k,'dashboard.php')
k['csrf']=re.search(r'name="pp-wait-csrf" content="([^"]+)"',h).group(1)

# 2. only what the tablet needs; files keep everything
old=now-20*86400
recs={lid('o%d'%i):{'status':'done','revision':2,'changed_at':iso(old-i),'changed_by':'Kose köök, tahvel 1','ready_at':iso(old-i),'prep_minutes':20,'prep_until':1} for i in range(2990)}
new=lid('new1');site=lid('o5')
recs[new]={'status':'active','revision':1,'changed_at':iso(now-60),'changed_by':'Kose','ready_at':None}
pk={'live:'+i:{'revision':1,'handed_at':r['changed_at'],'ready_at':None,'actor':'Kose','changed_at':r['changed_at']} for i,r in list(recs.items())[:2400]}
dump('internal-status-65.json',{'records':recs,'events':[]});dump('pickup-65.json',pk)
if os.path.exists(PD+'/live-index-65.json'):os.remove(PD+'/live-index-65.json')
c,t=req(k,'api/kitchen-status.php');check('no live-index → everything, as before',len(json.loads(t)['records'])==2991,t[:100])
dump('live-index-65.json',{'orders':{site:{'status':'active','seen':now-50}},'updated_at':now})
c,t=req(k,'api/kitchen-status.php');r=json.loads(t)['records'];check('status: recent + still on the site only',set(r)=={new,site} and len(t)<2000,(len(r),len(t)))
c,t=req(k,'api/pickup.php');r=json.loads(t)['records'];check('pickup: still on the site only',set(r)=={'live:'+site},len(r))
c,t=req(k,'api/kitchen-status.php',js={'id':new,'status':'done','official_status':'active','expected_revision':1});j=json.loads(t)
check('Valmis saved, short answer has this order',c==200 and j['records'][new]['status']=='done' and len(j['records'])==2,(c,t[:200]))
c,t=req(k,'api/kitchen-status.php',js={'id':new,'status':'active','official_status':'active','expected_revision':1});check('stale revision → 409 with this order',c==409 and new in json.loads(t)['records'],(c,t[:200]))
c,t=req(k,'api/pickup.php',js={'key':'live:'+new,'action':'handed','expected_revision':0});check('Üle antud saved',c==200 and 'live:'+new in json.loads(t)['records'],(c,t[:200]))
check('files keep the whole history',len(load('internal-status-65.json')['records'])==2991 and len(load('pickup-65.json'))==2401)

# 5a. status page with a big file
big=os.path.getsize(PD+'/internal-status-65.json');tok='65.'+'a'*64
dump('tracking-links-65.json',{'links':{hashlib.sha256(tok.encode()).hexdigest():{'order_id':site,'expires':now+3600}}})
c,t=req({},'api/track-status.php?t='+tok);check('customer status page works with a file over 600 KB',big>600000 and c==200 and json.loads(t)['status']=='handed',(big,c,t[:200]))

# 5b. SMS «kinnitatud» only after the site accepted
def order(n,st):return {'id':n,'order_number':'A%s'%n,'secure_id':'sec-%s'%n,'status':st,'serving':'takeaway','customer_phone':'5123 4567','time_sent':iso(now-60)}
json.dump({'orders':[order(1,'sent'),order(2,'confirmed'),order(3,'sent')]},open(GW,'w'))
php('pp1843_set_switch(65,"notify",true);pp1843_set_switch(65,"status",true);pp1875_save_settings(["sms_user"=>"api-user","sms_pass"=>"pw","sender"=>"PeetriPizza","accept"=>true,"ready"=>true,"test_phone"=>"","email_on"=>false,"email_from"=>"","link"=>false]);')
G='api/official-status-gateway-v1768.php'
def act(n,a,w=None):
    d={'id':lid(n),'action':a,'number':'A%s'%n}
    if w:d['waitTime']=w
    r=req(k,G,js=d);time.sleep(.4);return r
mode('gw-refuse');c,t=act(1,'confirm',20);check('site refuses → no «kinnitatud» SMS',c==409 and 'write_rejected' in t and len(sms())==0,(c,t,sms()))
mode('ok');c,t=act(1,'confirm',20);check('site accepts → one «kinnitatud» SMS',c==200 and len(sms())==1,(c,t,len(sms())))
mode('gw-refuse');c,t=act(2,'ready');check('«valmis» SMS goes even if the site refuses',c==409 and len(sms())==2,(c,t,len(sms())))
mode('ok');php('pp1843_set_switch(65,"status",false);');c,t=act(3,'confirm',20);check('sending to the site off → SMS as before',c==200 and 'DRY_RUN' in t and len(sms())==3,(c,t,len(sms())))
php('pp1843_set_switch(65,"notify",false);')

# 3. half slices
php('pp1843_set_switch(65,"bonus",true);')
subprocess.run(['php',A+'/session-worker.php',WEB+'/auth/bootstrap.php'],capture_output=True)
b=json.loads(subprocess.run(['php',A+'/session-worker.php',WEB+'/auth/bootstrap.php'],capture_output=True,text=True).stdout);B={'c':'PEETRI_STAFF='+b['id'],'csrf':b['csrf']}
c,t=req(B,'api/bonus-v1843.php?a=invoices');iv={x['number']:x['slices'] for x in json.loads(t).get('closed',[])};check('receipts: 0.5 and 3 slices',iv=={'HALF-1':0.5,'HALF-3':3},t[:300])
# 4. ledger: 5000 old operations no longer stop the bonus
ops={hashlib.sha256(b'x%d'%i).hexdigest():{'state':'complete','at':iso(now-(200 if i<100 else 60)*86400+i)} for i in range(5000)}
keep=hashlib.sha256(b'fresh').hexdigest();unk=hashlib.sha256(b'unk').hexdigest();ops[keep]={'state':'complete','at':iso(now-86400)};ops[unk]={'state':'unknown','at':iso(now-61*86400)}
dump('bonus-operations-65.json',{'operations':ops})
c,t=req(B,'api/bonus-v1843.php',js={'action':'earn','id':'cust-1','invoice':'HALF-1'});L=load('bonus-operations-65.json')['operations']
check('a full ledger is trimmed and the earn goes through',c==200 and len(L)<=3600 and keep in L and unk in L,(c,t,len(L)))
c,t=req(B,'api/bonus-v1843.php',js={'action':'earn','id':'cust-1','invoice':'HALF-1'});check('the same receipt again is refused',c==409 and 'already_recorded' in t,(c,t))
c,t=req(B,'api/bonus-v1843.php',js={'action':'earn','id':'cust-1','invoice':'HALF-3'});c,t=req(B,'api/bonus-v1843.php?a=today');check('today = 3.5 slices',json.loads(t).get('slices')==3.5,t)
c,h=req(o,'os/?v=aruanne');check('OS Aruanne shows +3,5','+3,5' in h,re.findall(r'bon410.{0,400}',h)[:1])

# 6. locks, diag
for n,age in (('old',3),('new',0)):
    f=PD+'/official-action-65-%s.lock'%n;open(f,'w').close();os.utime(f,(now-age*86400,)*2)
php('pp19710_cleanup(true);');check('old lock files go, fresh stay',not os.path.exists(PD+'/official-action-65-old.lock') and os.path.exists(PD+'/official-action-65-new.lock'))
df=WEB+'/tools/diag.php';s=open(df).read();open(df,'w').write(s.replace('https://peetripizza.ee','http://127.0.0.1:8098'))
p=subprocess.run(['php',df],capture_output=True,text=True).stdout;check('diag finds the tablet session','Tellimusi praegu: 3' in p,p[-400:])
os.remove(GW)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
