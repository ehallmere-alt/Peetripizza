# 20.10: Robinsoni OS pack 9 (owner 24.12 «Продолжаем улучшать»): big screen, day text, why, price, people, holidays.
# Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
# this week 47 sells less, 65 the same; 28 days before = steady
for pid in (47,65):
    json.dump({'days':{D(i):{'n':(90 if pid==47 and 1<=i<=7 else 100),'m':(144000 if pid==47 and 1<=i<=7 else 150000),'mn':(90 if pid==47 and 1<=i<=7 else 100),'p':(135 if pid==47 and 1<=i<=7 else 150),
        'h':{'11':10,'12':20,'18':(60 if pid==65 or not 1<=i<=7 else 50),'21':10},'z':{'Margherita':30,'Pepperoni':20,'Coca Cola or Pepsi':2,'Pepsi or Coca Cola':1},'x':{'+ Pepperoni':(5 if i<7 else 4)}} for i in range(0,60)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'a%09d'%pid:{'seen':int(time.time())-20,'kind':'Android','version':'20.0.0','mode':'live','live_at':int(time.time())-30,'page':'','screen':'','name':'Köök','first':1}},open(PD+'/heartbeat-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table'))

c,h=page('');check('Täna: day text and the link to the big screen',c==200 and not bad(h) and 'id="kokku10"' in h and 'href="?v=ekraan"' in h and 'os-otsus-v201000.js' in h and bal(h),h[-300:])
t=re.search(r'<pre id="kokku10t">(.*?)</pre>',h,re.S);t=t.group(1) if t else ''
# before 10:00 the text is about yesterday (Kolde sold less on days 1–7)
check('(2) text: money, orders, pizzerias, pizzas; no customer data','Käive ' in t and 'Tellimusi ' in t and ('Kolde Selver: 1 440 €' if t.startswith('Eile, ') else 'Kolde Selver: 1 500 €') in t and 'Kose: 1 500 €' in t.replace('\xa0',' ') and 'Margherita 60' in t,t)

c,h=page('?v=ekraan');S=h[h.find('class="ek10"'):]
check('(1) big screen: money, orders, pizzas, both pizzerias, live',c==200 and not bad(h) and '3 000 €' in S and '<b>200</b>' in S and '<b>300</b>' in S and 'Kolde Selver' in S and 'Kose' in S and 'os-live-v1894.js' in h and bal(h),([x for x in('3 000 €','<b>200</b>','<b>300</b>','Kolde Selver','Kose') if x not in S],[(t,h.count('<'+t),h.count('</'+t+'>')) for t in('section','details','ul','div','table')]))
c,h=page('?v=ekraan&raha=0');S=h[h.find('class="ek10'):]
check('(1) without money: not one euro sign on the screen',c==200 and '€' not in S and '<b>200</b>' in S and 'Näita raha' in S,S[:600])

c,h=page('?v=aruanne&p=7');W=h[h.find('id="miks10"'):];W=W[:W.find('</section>')]
check('(3) why: total, orders, order size, the pizzeria that fell',c==200 and not bad(h) and '>−420 €<' in W and '−1 050 €' in W and '+630 €' in W and 'Kolde Selver' in W and 'Kasvas enim' not in W and bal(h),W)
c,h=page('?v=aruanne&p=kuu');check('(3) why: only for 7 and 30 days',c==200 and 'id="miks10"' not in h)

c,h=page('?v=kampaaniad&osa=omahind');P=h[h.find('id="hind10"'):]
np=28*300-7*15
check('(4) price: 28 days × 0,50 €',c==200 and not bad(h) and ('%s €'%format(round(np*0.5),',').replace(',',' ')) in P and bal(h),P[:900])
c,h=page('?v=kampaaniad&osa=omahind&hind=1');P=h[h.find('id="hind10"'):];check('(4) price: 1 €',('%s €'%format(np,',').replace(',',' ')) in P,P[:900])
for x in ('abc','-1','99','%3Cscript%3E','0'):
    c,h=page('?v=kampaaniad&osa=omahind&hind='+x);check('(4) wrong price «%s» is said, page works'%x,c==200 and not bad(h) and 'role="alert"' in h[h.find('id="hind10"'):] and '<script>"' not in h)
c,h=page('?v=kampaaniad&osa=omahind&hind[]=1');check('(4) array instead of a number',c==200 and not bad(h))

c,h=page('?v=koht&id=65');Q=h[h.find('id="inimesed10"'):];Q=Q[:Q.find('</details>')]
# 65: 60 orders × 1,5 pizzas = 90 an hour → /12 = 8; 20 × 1,5 = 30 → 3; 11: 15 → 2
check('(5) people: busiest hour / rate, rounded up; closed fold',c==200 and not bad(h) and Q.count('>8<')>=7 and Q.count('>3<')==7 and '" open' not in Q[:60] and bal(h),Q[:900])
c,h=page('?v=koht&id=65&pt=20');Q=h[h.find('id="inimesed10"'):];Q=Q[:Q.find('</details>')];check('(5) people: 20 an hour → 5, fold open',Q.count('class="n5">5<')==7 and ' open>' in Q[:60],Q[:600])
c,h=page('?v=koht&id=65&pt=0');check('(5) people: wrong rate falls back',c==200 and not bad(h) and 'aria-current="true">12<' in h)

code='''$r=$argv[1];foreach(["owner-v1861","owner-v1847","owner-v1869","owner-v1881","owner-more-v1881","os-v1895","os-kaebused-v19530","os-otsus-v201000"] as $f)require_once $r."/auth/".$f.".php";
echo json_encode([pp201000_holidays(2027),pp201000_holiday_html([],new DateTimeImmutable("2026-12-24 12:00",new DateTimeZone("Europe/Tallinn"))),pp201000_holiday_html([],new DateTimeImmutable("2026-11-02 12:00",new DateTimeZone("Europe/Tallinn")))]);'''
r=subprocess.run(['php','-r',code,WEB],capture_output=True,text=True)
try:j=json.loads(r.stdout)
except Exception:j=[{},'','x']
check('(6) holidays of 2027: Good Friday 26.3, Easter 28.3, Whitsun 16.5',{'2027-03-26','2027-03-28','2027-05-16','2027-01-01'}<=set(j[0]),r.stdout[-300:]+r.stderr[-300:])
check('(6) 24.12: five days until 7.1, dough days marked, nothing in November',j[1].count('<li')==5 and j[1].count('tainapäev</small>')==2 and j[2]=='',j[1:])
check('no style attribute in the new code',' style=' not in open(WEB+'/auth/os-otsus-v201000.php').read())
json.dump({D(1):{'i':{'jahutatud_tainas':129,'kylmutatud':4,'gluteenivaba30':1},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-47.json','w'))
c,h=page('');req(o,'os/',{'csrf':csrf(h),'action':'fr-seed'})
# v20.18: the period before counts only up to this time of day; a day without hours counts whole, so the numbers do not depend on the clock
AD={f:open(f).read() for f in glob.glob(PD+'/analytics-days-*.json')}
for f,x in AD.items():
    j=json.loads(x);j['days'][D(7)].pop('h',None);open(f,'w').write(json.dumps(j))
c,h=page('?v=tooted&p=7');P=h[h.find('id="partner320"'):];P=P[:P.find('</section>')];N=P[P.find('<b>Nõo'):P.find('<b>Pepsi')]
for f,x in AD.items():open(f,'w').write(x)
check('Partneritele: three real logos',c==200 and not bad(h) and bal(h) and all('partner-%s-v201000.png'%x in P for x in('noo','pepsi','balbiino')),P[:600])
check('Partneritele: whole pizzas and toppings apart, share, ▲',all(x in N for x in('<b class="q">350 tk</b>','<b>280</b> toodet','<b>70</b> lisandit','<i>lisand</i>','<small>80%</small>','<small>20%</small>','▲ 4%')),N)
check('Partneritele: one drink under two names = one row','Coca Cola või Pepsi</span>' in P and ' or ' not in P and P.count('Coca Cola')==1 and '<b>42</b>' in P,P)
check('Partneritele: nothing sold is said in words','ei müüdud' in P and '>0 tk<' not in P)
check('Partneritele: dough as rows','<dt>Jahutatud</dt><dd>129 vanni</dd>' in P and '<dt>Külmutatud</dt><dd>4</dd>' in P and '<dt>Gluteenivaba 30 cm</dt><dd>1</dd>' in P,P[-900:])
c,h=page('?v=tooted&p=koik');P=h[h.find('id="partner320"'):];check('Partneritele: whole time = no ▲▼',c==200 and 'class="d69' not in P[:P.find('</section>')])
c,h=page('?v=fr&s=partnerid');check('Frantsiis → Partnerid: the same logos',c==200 and h.count('-v201000.png')==3 and bal(h))
req({},'os/?v=ekraan');c,h,_=req({},'os/?v=ekraan');check('big screen needs a login',c==200 and 'class="ek10' not in h)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
