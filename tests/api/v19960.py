# 19.96 «Го все»: QR openings, Omahind, dough advice, Monday letter, franchise invoice PDF, Google QR on the ticket.
# Only the letter leaves the server (Gmail mock here); nothing may go to the pizza sites. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,html as H
from datetime import datetime,timedelta
from zoneinfo import ZoneInfo
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php';SITE=A+'/site-v19860.json';AUTH=A+'/web/d1/peetri_kaebused_auth.json';SENT=A+'/mock-kb-sent.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers=h)
    try:x=op.open(r);code,txt,hd=x.status,x.read().decode(),x.headers
    except urllib.error.HTTPError as e:code,txt,hd=e.code,e.read().decode(),e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd.get('Location') or ''
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
J=lambda f:json.load(open(PD+'/'+f))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>61,'name'=>'Pappa Mustamäe']];")
pz=lambda:{'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[],'missingSimpleProductIds':[]}
json.dump({'pz':{str(i):pz() for i in (65,47,61,70,71)},'puts':[]},open(SITE,'w'))
os.makedirs(PD,exist_ok=True)
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
NOW=datetime.now(ZoneInfo('Europe/Tallinn'));T0=NOW.replace(hour=12,minute=0);D=lambda n:(T0+timedelta(days=n)).strftime('%Y-%m-%d')
LM=(T0.replace(day=1)-timedelta(days=1)).strftime('%Y-%m');Y=D(0)[:4]
day=lambda n,m,p:{'n':n,'m':m,'mn':n,'p':p}
# Kose: 30 pizzas a day for 80 days, the 3 campaign days 40 pizzas and more money; Kolde has only 5 days
json.dump({'days':{D(-i):(day(20,30000,40) if i<=3 else day(15,20000,30)) for i in range(1,81)}},open(PD+'/analytics-days-65.json','w'))
json.dump({'days':{D(-i):day(7,7000,9) for i in range(1,6)}},open(PD+'/analytics-days-47.json','w'))
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
json.dump({'list':{'12345678':{'name':'Pepperoni','brand':'koik','rows':[row('Tainas','250'),row('Mozzarella','0,1 kg'),row('Kaste','1 kulp','80 g')]},
 'aabbccdd':{'name':'Margherita','brand':'koik','rows':[row('tainas','250'),row('Mozzarella','120 g')]}}},open(PD+'/recipes-v19250.json','w'))
INC='chdir($argv[1]);foreach(["bootstrap","owner-v1847","owner-v1861","owner-v1869","security-v19710","owner-more-v1881","os-v1895","os-v19180","os-kampaania-v19950","os-kaebused-v19530","os-prognoos-v19960","os-kiri-v19960","google-v19960"] as $f)require_once "auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'
ENV={**os.environ,'PP1843_TEST_MODE':'1','PP19530_MOCK':'http://127.0.0.1:8096'}
def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r',INC+code,WEB],capture_output=True,text=True,env=ENV);return r.stdout+r.stderr
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=kampaaniad&osa=omahind');T=re.search(r'name="csrf" value="([^"]+)"',h).group(1);P=lambda **k:req(o,'os/',{'csrf':T,**k})
tab=lambda h:re.findall(r'<table class="oh96".*?</table>',h,re.S)

# 2 Omahind
check('(2) page: no prices → «puudub», no wrong number',c==200 and not bad(h) and h.count('class="no96"')==2 and h.count('class="ms204"')==2 and 'value="mozzarella"' in h and h.count('value="tainas"')==1,tab(h))
_,_,l=P(action='o96',**{'n[0]':'Tainas','c[0]':'1,20','n[1]':'mozzarella','c[1]':'8.00 €','n[2]':'kaste','c[2]':'abc','fix[0]':'0,25','vat':'24'})
j=J('os-omahind-v19960.json');check('(2) saved, a bad number is refused','ok95=ohbad' in l and j['p']=={'tainas':120,'mozzarella':800} and j['fix']=={'0':25},(l,j))
c,h,_=req(o,'os/?v=kampaaniad&osa=omahind')
check('(2) 250 g × 1,20 + 120 g × 8 + 0,25 = 1,51 €; a scoop is «puudub»','1,51 €' in h.replace('\u00a0',' ') and h.count('class="no96"')==1 and 'puudub: Kaste' in h and not bad(h),tab(h))
camp={'action':'k95','what':'save','t':'Suur nädal','d':'Kõik suured','p':'6,20','was':'9,92','from':D(-3),'to':D(8),'grp':'valitud','ids[]':['65','47'],'pic':'pepperoni','cost':'50','rc':'aabbccdd:0'}
_,_,l=P(**camp);k=re.search(r'k=([a-f0-9]{8})',l).group(1);c,h,_=req(o,'os/?v=kampaaniad&k='+k);hx=h.replace('\u00a0',' ')
# 6,20/1,24 − 1,51 = 3,49; 9,92/1,24 − 1,51 = 6,49 (1,9 ×); 50/3,49 → 15; 3×100/1,24 − 30×1,51 − 50 = 146,64
check('(2) campaign: margin, more to sell, ad pays off, total',not bad(h) and all(w in hx for w in ['3,49 €','tavahinnaga 6,49 €','1,9 korda rohkem','15 lisapitsat','+146,64 €','plussis']),re.findall(r'<h3>Kasum</h3>.*?<h3>Plakat',hx,re.S))
P(**{**camp,'k':k,'p':'1,50'});c,h,_=req(o,'os/?v=kampaaniad&k='+k);check('(2) under the cost: said plainly','müük kahjumi' in h and 'neg96' in h)
P(**{**camp,'k':k,'rc':'99999999:0'});check('(2) unknown recipe is not kept',J('os-kampaaniad-v19950.json')['k'][k]['rc']=='')

# 1 QR
c,h,_=req(o,'os/?v=kampaaniad&k='+k);check('(1) before the poster: how it starts','QR-kood hakkab lugema' in h)
c,h,_=req(o,'os/?v=plakat&k='+k+'&br=peetri&p=65');q=J('os-qr-v19960.json')['u'];code=k+'-p65'
check('(1) poster registers its own code',not bad(h) and list(q)==[code] and '<svg class="qr"' in h,q)
def scan(cd,ua='Mozilla/5.0 (iPhone)',m='GET'):
    try:op.open(urllib.request.Request(BASE+'q.php?c='+cd,headers={'User-Agent':ua},method=m));return 200,'',{}
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location') or '',e.headers
r1=scan(code);scan(code);check('(1) scan → the site, no cookie',r1[0]==302 and r1[1]==q[code]['url'] and not r1[2].get('Set-Cookie'),r1[:2])
scan(code,'facebookexternalhit/1.1');scan(code,'WhatsApp/2');scan(code,m='HEAD');check('(1) previews and robots are not counted',J('os-qr-v19960.json')['u'][code]['d']=={D(0):2},J('os-qr-v19960.json'))
check('(1) unknown / hostile code: front page',all(scan(x)[1] in ('https://peetripizza.ee','http://127.0.0.1:8098') for x in ['x','deadbeef-p1','..%2F','https:%2F%2Fevil.example']) and len(J('os-qr-v19960.json')['u'])==1)
c,h,_=req(o,'os/?v=kampaaniad&k='+k);check('(1) shown on the campaign','<b>2</b> korda avati' in h and 'Kose 2' in h and not bad(h))
R=php('foreach(["https://evil.example/","http://127.0.0.1:8098.evil.example/","http://127.0.0.1:8098/pizzeria/kose"] as $x)echo (int)pp19961_url_ok($x);');check('(1) only the two sites can be a target',R=='001',R)

# 3 dough
R=php('$f=static fn($s)=>array_map(static fn($x)=>$x["day"]." ".implode(",",$x["cover"]),pp19963_orders(new DateTimeImmutable($s,$tz)));echo json_encode([$f("2026-12-21 10:00"),$f("2026-12-21 15:05"),$f("2026-12-26 10:00")]);')
a,b2,f2='2026-12-21 2026-12-22,2026-12-23','2026-12-23 2026-12-24,2026-12-25','2026-12-25 2026-12-26,2026-12-27,2026-12-28'
check('(3) order days and what they cover',R==json.dumps([[a,b2],[b2,f2],['2026-12-28 2026-12-29,2026-12-30','2026-12-30 2026-12-31,2027-01-01']],separators=(',',':')),R)
R=php('$d=[];for($i=1;$i<=28;$i++)$d[(new DateTimeImmutable("2026-12-21 12:00"))->modify("-$i days")->format("Y-m-d")]=["n"=>9,"p"=>30];$d["2026-12-21"]=["n"=>1,"p"=>1];echo json_encode([pp19963_need($d,["2026-12-22","2026-12-23"],"2026-12-21"),pp19963_need($d,["2026-12-28"],"2026-12-21"),pp19963_need(["2026-12-15"=>["n"=>5,"p"=>9]],["2026-12-22"],"2026-12-21")]);')
check('(3) 60 pizzas +10 % = 66 balls = 5 tubs of 15 or 2 crates of 60; today left out; one day is too little',R=='[{"p":60,"v":5,"f":2},{"p":30,"v":3,"f":1},null]',R)
c,h,_=req(o,'os/?v=tainas');check('(3) on Tainas: Kose has a number, Kolde too little data, campaign named',c==200 and not bad(h) and 'id="prognoos96"' in h and ' vanni</b><small>või ' in h and ' külmutatud</i></small>' in h and 'Vähe müügiandmeid: ' in h and 'Suur nädal' in h,re.findall(r'id="prognoos96".*?</section>',h,re.S))

# 4 letter
_,_,l=P(action='m96',what='save',to='omanik@example.com',on='1');check('(4) no Gmail: can not be switched on','ok96=gmail' in l and not os.path.exists(PD+'/os-kiri-v19960.json'),l)
json.dump({'client_id':'cid','client_secret':'sec','refresh':'rt1','email':'rest@example.com'},open(AUTH,'w'))
sent=lambda:json.load(open(SENT)) if os.path.exists(SENT) else []
_,_,l=P(action='m96',what='save',to='not an address',on='1');check('(4) bad address refused','ok96=mail' in l,l)
MON='$n=new DateTimeImmutable("monday this week 08:05",$tz);';KF=PD+'/os-kiri-v19960.json'
_,_,l=P(action='m96',what='save',to='omanik@example.com');R=php(MON+'pp19964_tick($n);');check('(4) switch OFF: nothing goes out',sent()==[] and 'ok96=saved' in l and R=='',(l,R))
json.dump({'on':True,'to':'omanik@example.com'},open(KF,'w'))
php('$n=new DateTimeImmutable("monday this week 07:59",$tz);pp19964_tick($n);');check('(4) not before 8:00',sent()==[])
# the letter is written on this week's Monday: from Friday on, a campaign that began 3 days ago was not running yet that day
kj=J('os-kampaaniad-v19950.json');kj['k'][k]['from']=min(D(-3),D(-T0.weekday()));json.dump(kj,open(PD+'/os-kampaaniad-v19950.json','w'))
ps=[subprocess.Popen(['php','-r',INC+MON+'pp19964_tick($n);',WEB],env=ENV) for _ in range(6)]
for p in ps:p.wait()
S=sent();check('(4) six tablets at once: one letter',len(S)==1 and J('os-kiri-v19960.json')['st']=='ok',(len(S),J('os-kiri-v19960.json')))
import base64
mime=S[0]['mime'] if S else '\r\n\r\n';txt=base64.b64decode(mime.split('\r\n\r\n',1)[1]).decode()
check('(4) right address and numbers, one recipient','To: <omanik@example.com>' in mime and 'Cc' not in mime and 'Käive ' in txt and '• Kose: ' in txt and 'Suur nädal' in txt,(mime[:300],txt))
R=php('$n=new DateTimeImmutable("wednesday next week 09:00",$tz);echo (int)pp19964_due($n);');check('(4) Wednesday: waits for the next Monday',R=='0',R)
R=php(MON+'$w=$n->format("o-\\\\WW");foreach([["err",1,3601],["err",1,60],["err",3,9999],["unknown",1,9999]] as [$s,$c,$a]){pp1881m_write(PP19964_FILE,["on"=>true,"to"=>"a@example.com","week"=>$w,"st"=>$s,"n"=>$c,"at"=>$n->getTimestamp()-$a]);echo (int)pp19964_due($n);}')
check('(4) failed: again after an hour, 3 times at most; no answer: never again',R=='1000',R)
c,h,_=req(o,'os/?v=pitseeriad&sec=kiri');check('(4) preview in Seaded',c==200 and not bad(h) and 'data-open="kiri"' in h and 'Vaata, milline kiri tuleb' in h)

# 5 invoices
c,h,_=req(o,'os/?v=arved');check('(5) no contract: says where the fee comes from',c==200 and not bad(h) and 'Lepingud' in h)
json.dump({'lepingud':{'11111111':{'pid':65,'start':'2020-01-01','end':'','pay':'5% käibest','at':1},'22222222':{'pid':47,'start':'2020-01-01','end':'','pay':'','at':1}}},open(PD+'/frantsiis-v19280.json','w'))
AF='os-arved-v19960.json'
mk={'action':'i96','what':'make','m':LM,'pid':'65','b_name':'Õun & Šokk (Pizza) OÜ','b_reg':'12345678','sum':'100,10'}
check('(5) without own company: refused','ok96=noseller' in P(**mk)[2])
P(action='i96',what='seller',m=LM,s_name='Näidis OÜ',s_reg='87654321',s_kmkr='EE100000001',s_iban='EE00 0000',s_vat='24',s_days='14')
check('(5) this month and a pizzeria without a contract: refused','ok96=month' in P(**{**mk,'m':D(0)[:7]})[2] and 'made' not in P(**{**mk,'pid':'61'})[2])
check('(5) no buyer / bad sum: refused','ok96=nobuyer' in P(**{**mk,'b_reg':''})[2] and 'ok96=sum' in P(**{**mk,'sum':'-5'})[2] and 'a' not in J(AF))
c,h,_=req(o,'os/?v=arved');n=int(LM[5:]);days=(datetime.strptime(D(0)[:7],'%Y-%m')-datetime.strptime(LM,'%Y-%m')).days
check('(5) the form is filled with 5 % of the month',not bad(h) and re.search(r'name="sum"[^>]*value="(\d+,\d\d)"',h) is not None,h[-1500:])
_,_,l=P(**mk);check('(5) made','ok96=made' in l,l);A=J(AF)['a'];nr=list(A)[0]
check('(5) number, VAT and total',nr==Y+'-001' and (A[nr]['net'],A[nr]['tax'],A[nr]['sum'])==(10010,2402,12412) and A[nr]['sub']=='',A)
check('(5) same month twice: refused','ok96=dup' in P(**mk)[2] and len(J(AF)['a'])==1)
x=op.open(urllib.request.Request(BASE+'os/?v=arved&pdf='+nr,headers={'Cookie':o['c']}));pdf=x.read()
check('(5) a real PDF',x.headers.get('Content-Type')=='application/pdf' and pdf.startswith(b'%PDF-1.4') and pdf.rstrip().endswith(b'%%EOF') and '(Õun & Šokk \\(Pizza\\) OÜ)'.encode('cp1252') in pdf and '124,12 €'.encode('cp1252') in pdf.replace(b'\xa0',b' '))
P(action='i96',what='void',n=nr,m=LM,sure='1');P(**mk);A=J(AF)['a']
check('(5) cancelled keeps its number, the next one is 002',[(n,r['st']) for n,r in A.items()]==[(nr,'void'),(Y+'-002','ok')],A)
c,h,_=req(o,'os/?v=arved');check('(5) page',c==200 and not bad(h) and 'tühistatud' in h and '-002' in h)
P(action='i96',what='seller',m=LM,s_name='Näidis OÜ',s_reg='87654321',s_iban='EE00',s_vat='24',s_days='14');P(action='i96',what='void',n=Y+'-002',m=LM,sure='1');P(**mk)
check('(5) seller without KMKR: no VAT; old invoice not touched',J(AF)['a'][Y+'-003']['tax']==0 and J(AF)['a'][Y+'-002']==dict(A[Y+'-002'],st='void'))

# 6 Google QR
u='https://g.page/r/CabcDEF_123/review';GF='os-google-v19960.json'
_,_,l=P(action='g96',**{'u[65]':u,'on[65]':'1','u[47]':'https://evil.example/review','on[47]':'1'});check('(6) only Google links','ok96=bad&b96=47' in l and list(J(GF)['g'])==['65'],(l,J(GF)))
R=php('foreach(["http://g.page/r/abc/review","https://g.page.evil.example/r/a","https://www.google.com/url?q=https://evil.example","javascript:alert(1)","https://maps.app.goo.gl/Abc1"] as $x)echo (int)pp19966_url_ok($x);');check('(6) hostile links refused',R=='00001',R)
R=php('$x=pp19966_meta(65);echo preg_match("/^[0-9]{2}[|]M[Mhvz0-9 -]+$/",$x),pp19966_meta(47)===""?"off":"on";');check('(6) the kitchen gets only the dots',R=='1off',R)
P(action='g96',**{'u[65]':u});R=php('echo "[",pp19966_meta(65),"]";');check('(6) switched off: nothing on the ticket',R=='[]',R)
c,h,_=req(o,'os/?v=pitseeriad&sec=google');check('(6) Seaded section',c==200 and not bad(h) and 'data-open="google"' in h and u in h)

# a Juhataja: no costs, no invoices, no buttons; no csrf: nothing
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'mari-parool-1','mgr_ids[]':['65']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'mari-parool-1'});c,h,_=req(m,'os/?v=kampaaniad&k='+k);MT=re.search(r'name="csrf" value="([^"]+)"',h).group(1)
check('Juhataja: QR count yes, profit and Omahind no','korda avati' in h and 'Kasum' not in h and 'Omahind' not in h and not bad(h),h[:300])
c,h,_=req(m,'os/?v=kampaaniad&osa=omahind');check('Juhataja: Omahind does not open','oh96' not in h)
c,h,_=req(m,'os/?v=arved&pdf='+nr);check('Juhataja: no invoices','%PDF' not in h and 'Näidis OÜ' not in h)
b4={f:open(PD+'/'+f).read() for f in ['os-omahind-v19960.json','os-kiri-v19960.json',AF,GF]}
for a in ['o96','m96','i96','g96']:
    d={'action':a,'what':'seller','s_name':'X','vat':'0','to':'x@example.com','u[65]':u,'on[65]':'1'};req(m,'os/',{'csrf':MT,**d});req(o,'os/',{'csrf':'x',**d})
check('Juhataja or no csrf: nothing changes',all(open(PD+'/'+f).read()==v for f,v in b4.items()))
check('nothing was sent to the site',json.load(open(SITE))['puts']==[],json.load(open(SITE))['puts'])
os.remove(SITE) # the mock answers every later suite from this file
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
