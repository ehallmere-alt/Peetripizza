# 19.48: Robinsoni OS → Aruanne → «Kuidas makstakse» (owner 18.12 «в админку добавь чем больше всего оплачивают»).
# Reads private_data/orders-v1881-<id>.json (v18.81). Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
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
def panel(html):
    i=html.find('id="makseviis"');return html[i:html.find('</section>',i)] if i>=0 else ''
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
F47=PD+'/orders-v1881-47.json';F65=PD+'/orders-v1881-65.json'
for f in (F47,F65):
    if os.path.exists(f):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>50,'name'=>'Keila']];")
o={};c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})

c,html,_=req(o,'os/?v=aruanne&p=7')
check('Aruanne loads the css','assets/os-pay-v19480.css?v=19.48.0' in html,'')
p=panel(html)
check('no data: panel with one empty line',c==200 and 'Kuidas makstakse' in p and 'Selles perioodis makseviisi veel pole.' in p and 'pay480l' not in p,p[:500])

tz=datetime.timezone(datetime.timedelta(hours=2))
today=datetime.datetime.now(tz).date();d1=(today-datetime.timedelta(days=1)).isoformat();old=(today-datetime.timedelta(days=40)).isoformat()
n=[0]
def row(d,pay,m,x=False):
    n[0]+=1;r={'d':d,'at':1,'n':str(n[0]),'m':m}
    if pay:r['pay']=pay
    if x:r['x']=1;r['w']='s'
    return 'live-%024x'%n[0],r
o47={};o65={}
for _ in range(5):k,r=row(d1,'card',2000);o47[k]=r
for _ in range(2):k,r=row(d1,'online',1500);o47[k]=r
k,r=row(d1,'cash',1000);o47[k]=r
k,r=row(d1,'cash',9900,x=True);o47[k]=r        # cancelled: not counted
k,r=row(d1,'',1200);o47[k]=r                   # no payment type
for _ in range(3):k,r=row(d1,'online',1800);o65[k]=r
k,r=row(old,'cash',700);o65[k]=r                # outside 7 days
json.dump({'o':o47},open(F47,'w'));json.dump({'o':o65},open(F65,'w'))

c,html,_=req(o,'os/?v=aruanne&p=7')
p=panel(html)
# 7 days: card 5, online 5 (2 + 3), cash 1 → 11. Card wins on count tie by money? 5×20 € = 100 € vs 2×15+3×18 = 84 € → card first
check('headline: Enim Kaart kohapeal 45%','Enim <b>Kaart kohapeal</b><span class="p480">45%</span>' in p,p[:800])
li=re.findall(r'<li[^>]*><span class="nm">([^<]+)</span>',p)
check('list: most used first',li==['Kaart kohapeal','Makstud internetis','Sularaha'],li)
check('counts and money: 5 tell. · 100','5 tell. · 100' in p and '1 tell. · 10' in p,p)
check('cancelled order left out (no 99 €)','99' not in p,p)
check('unknown type: one hint line','1 tellimusel makseviis teadmata.' in p,p[-400:])
check('two pizzerias with data: one line each','pay480p' in p and p.count('<li><span class="n">')==2 and 'Kaart 63% · Internet 25% · Sularaha 13%' in p and 'Internet 100%' in p,p)
check('7 days with an older stored day: no «Loetakse alates»','Loetakse alates' not in p,p[-300:])
check('no customer data in the panel','customer' not in p.lower(),'')
check('panel is not inside an HTML comment',html.rfind('-->',0,html.find('makseviis'))>=html.rfind('<!--',0,html.find('makseviis')),'')
c,html,_=req(o,'os/?v=aruanne&p=koik')
p=panel(html)
check('Kõik: cash now 2 (old order counted)','Sularaha</span>' in p and '2 tell. · 17' in p,p)
os.remove(F65)
c,html,_=req(o,'os/?v=aruanne&p=30')
p=panel(html)
check('one pizzeria with data: no per-pizzeria list','pay480p' not in p and 'Enim <b>Kaart kohapeal</b>' in p,p[:600])
check('30 days, data starts yesterday: «Loetakse alates»','Loetakse alates '+datetime.date.fromisoformat(d1).strftime('%-d.%-m.%Y')+'.' in p,p[-300:])
c,t,_=req({},'os/?v=aruanne&p=7');check('locked without login','id="makseviis"' not in t)
for f in (F47,F65,OWNER,LOC):
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
