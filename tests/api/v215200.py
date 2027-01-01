# 21.0.52: franchise invoices, SMS to the customer, campaigns, partners: what was counted or said wrongly. Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
from datetime import date,timedelta
o=login('omanik-test-123');c,h,_=req(o,'os/?v=punktid');T=csrf(h)
P=lambda **d:L(req(o,'os/',{'csrf':T,**d})[2])
def php(code,*a):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";$_SERVER["HTTPS"]="on";date_default_timezone_set("Europe/Tallinn");chdir($argv[1]);require_once "auth/bootstrap.php";'+code,WEB,*a],capture_output=True,text=True);return p.stdout+p.stderr
J=lambda f:json.load(open(PD+'/'+f)) if os.path.exists(PD+'/'+f) else {}
W=lambda f,x:json.dump(x,open(PD+'/'+f,'w'))
# --- the words of the contract
R=json.loads(php('require_once "auth/os-stats-v19320.php";echo json_encode(array_map("pp19320_fee_rule",json_decode($argv[2],true)));',json.dumps(['5% käibest','300 € kuus','300 € + 5% käibest','5% käibest, vähemalt 300 €','1 500 €','1.500 €','5,125%','kokkuleppel'])))
check('fee: both parts, thousands, no guess at a mix',R==[{'pct':5},{'eur':300},{'pct':5,'eur':300},None,{'eur':1500},{'eur':1500},{'pct':5.125},None],R)
# --- a contract from the middle of the month
t0=date.today().replace(day=1);b=t0-timedelta(days=1);a=b.replace(day=1);M=a.strftime('%Y-%m');D={(a+timedelta(days=i)).isoformat():{'n':10,'m':10000,'p':10,'z':{'Pepperoni':10}} for i in range(b.day)}
old=J('analytics-days-65.json') or {};W('analytics-days-65.json',{**old,'days':D} if 'days' in old or not old else {**old,**D})
def lep(pay,start,end=''):W('frantsiis-v19280.json',{**J('frantsiis-v19280.json'),'lepingud':{'aabbccdd':{'pid':65,'start':start,'end':end,'pay':pay,'note':'','at':1}}})
page=lambda:req(o,'os/?v=arved&m='+M)[1].replace('\u00a0',' ')
P(action='i96',what='seller',m=M,s_name='Näidis OÜ',s_reg='87654321',s_iban='EE382200221020145686',s_vat='24',s_days='14')
S=J('os-arved-v19960.json')['s'];check('IBAN with one wrong digit is not kept, the rest is',S['iban']=='' and S['name']=='Näidis OÜ',S)
l=P(action='i96',what='seller',m=M,s_name='Näidis OÜ',s_reg='87654321',s_iban='ee38 2200 2210 2014 5685',s_kmkr='12',s_vat='24',s_days='14');S=J('os-arved-v19960.json')['s']
check('good IBAN in groups of four; a bad KMKR is refused','ok96=kmkr' in l and S['iban']=='EE38 2200 2210 2014 5685' and S['kmkr']=='',(l,S))
l=P(action='i96',what='seller',m=M,s_name='Näidis OÜ',s_reg='87654321',s_iban='EE382200221020145685',s_vat='22 %',s_days='21',s_email='arved@naidis.ee');S=J('os-arved-v19960.json')['s']
check('v21.0.64: «22 %» is a VAT too',('ok96=seller' in l,S['vat'],S['days'],S['email'])==(True,'22','21','arved@naidis.ee'),(l,S))
for k,v,c in [('s_vat','kaks','vat'),('s_vat','-1','vat'),('s_days','200','days'),('s_days','21 päeva','days'),('s_email','arved@','mail')]:
    l=P(**{'action':'i96','what':'seller','m':M,'s_name':'Näidis OÜ','s_reg':'87654321','s_iban':'EE382200221020145685','s_vat':'22','s_days':'21','s_email':'arved@naidis.ee',k:v});S=J('os-arved-v19960.json')['s']
    check('v21.0.64: a wrong %s (%s) keeps the old one and says so'%(k,v),'ok96='+c in l and (S['vat'],S['days'],S['email'])==('22','21','arved@naidis.ee'),(l,S))
check('v21.0.64: … in words','E-posti aadress on vigane' in req(o,'os/'+l[l.index('?'):])[1],l)
P(action='i96',what='seller',m=M,s_name='Näidis OÜ',s_reg='87654321',s_iban='EE382200221020145685',s_vat='24',s_days='14')
val=lambda h:(re.search(r'name="sum"[^>]*value="([^"]*)"',h) or [0,None])[1]
lep('5%',(a-timedelta(days=60)).isoformat());h=page();check('whole month: 5 % of all days',val(h)=='%d,00'%(b.day*5) and 'Leping kehtis' not in h and not bad(h),val(h))
lep('5%',(a+timedelta(days=9)).isoformat());h=page();check('from the 10th: only its own days, and it says so',val(h)=='%d,00'%((b.day-9)*5) and 'Leping kehtis 10.%02d'%a.month in h,(val(h),h[-1500:]))
lep('300 €',(a-timedelta(days=60)).isoformat(),(a+timedelta(days=9)).isoformat());h=page();check('a fixed fee for a part of the month: for the owner to correct',val(h)=='300,00' and 'terve kuu eest' in h,val(h))
check('orders not read to the end of the month: said','Võrdle käivet kassaga' in h or 'võib olla suurem' in h)
lep('5% käibest, vähemalt 300 €',(a-timedelta(days=60)).isoformat());h=page();check('a mix: no sum, the words of the contract','Tasu ei saa ise arvutada („5% käibest, vähemalt 300 €”)' in h and not val(h),val(h))
P(action='fk59',what='new',n='Kose Pitsa OÜ',reg='14141414',**{'pids[]':'65'});h=page();check('the buyer comes from the card in Partnerid','value="Kose Pitsa OÜ"' in h and 'value="14141414"' in h,re.findall(r'name="b_\w+"[^>]*',h))
h=req(o,'os/?v=votjad&f='+list(J([os.path.basename(x) for x in glob.glob(PD+'/os-*.json') if '14141414' in open(x).read()][0])['v'])[0])[1];check('… and a fee OS can not count is still «arve tegemata»','arve tegemata' in h and not bad(h))
# --- SMS
tx=lambda serving,later:php('require_once "auth/notify-v1875.php";echo pp1875_text("Peetri Pizza","confirm",["order_number"=>"7","serving"=>$argv[2]],20,strtotime("2026-12-30 12:00"),$argv[3]==="1");',serving,later)
check('SMS: eating here is not a courier','Kuller' not in tx('dineIn','1') and 'Valmib umbes kell 12:20' in tx('dineIn','1') and 'Valmib' not in tx('delivery','1'),(tx('dineIn','1'),tx('delivery','1')))
check('SMS: «we will tell» only when the second SMS is on','Anname teada' in tx('takeAway','1') and 'Anname teada' not in tx('takeAway','0'))
# --- campaigns
d=lambda n:(date.today()+timedelta(days=n)).isoformat()
C={'action':'k95','what':'save','t':'Jaanuar','d':'Kõik suured','p':'7,90','from':d(1),'to':d(8),'grp':'valitud','ids[]':['65']}
l=P(**C,kitchen='1');k=re.search(r'k=([a-f0-9]{8})',l).group(1);K=lambda:J('os-kampaaniad-v19950.json')['k'][k];TK=lambda:J('owner-tasks-v1881.json');tid=K()['task'];check('campaign goes to the kitchen','ok95=sent' in l and tid in json.dumps(TK()),l)
check('same text saved: nothing to say','ok95=saved' in P(**C,k=k));l=P(**{**C,'p':'6,90'},k=k);check('new price, old text in the kitchens: said','ok95=old' in l and 'vana tekst' in req(o,'os/'+l[2:])[1],l)
l=P(**{**C,'p':'6,90'},k=k,kitchen='1');s=json.dumps(TK());check('sent again: one task, the new one','ok95=sent' in l and tid not in s and K()['task'] in s and s.count('Jaanuar')==1,s)
check('Kuu pitsa without prices: the true reason',not bad(req(o,'os/?v=kampaaniad&osa=kuupitsa')[1]))
# --- Uus pitseeria, Partneri teekond
l=P(action='a95',what='new',n='Valga',b='peetri',open=d(-3));i=re.search(r'a=([a-f0-9]{8})',l).group(1);h=req(o,'os/?v=uus&a='+i)[1];check('opening day has passed: said','kuupäev on möödas' in h)
keys=re.findall(r'name="s" value="(\w+)"',h)[:2]
for x in keys:P(action='a95',what='tick',a=i,s=x)
check('two ticks stay',sorted(J('os-avamised-v19950.json')['a'][i]['m'])==sorted(keys),J('os-avamised-v19950.json'));P(action='a95',what='tick',a=i,s=keys[0]);check('one taken back',list(J('os-avamised-v19950.json')['a'][i]['m'])==[keys[1]])
l=P(action='tk43',what='new',n='Mari',t='Valga',b='peetri');i=re.search(r'p=([a-f0-9]{8})',l).group(1);P(action='tk43',what='date',p=i,d=d(4));P(action='tk43',what='edit',p=i,n='Mari M',t='Valga',b='peetri');P(action='tk43',what='step',p=i,k='kohtumine')
r=J('os-teekond-v204400.json')['p'][i];check('partner: name, step and date live side by side',r['n']=='Mari M' and set(r['s'])=={'avaldus','kohtumine'} and r['d']=='',r)
# --- pages
for v,w in (('kontroll','Kontrollimata <span>'),('raske','<h2>Raske olukord'),('votjad&osa=kirjad','(arve number)'),('kampaaniad&osa=tulemused','Viimased 30 päeva')):
    c,h,_=req(o,'os/?v='+v);check('page '+v,c==200 and not bad(h) and bal(h) and w in h,h[-600:])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
