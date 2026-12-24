# 20.8: Robinsoni OS pack 8 (owner 24.12 «Го дальше»): pizzeria page, site state, SMS form, Monday letter, Google links.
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
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
for pid in (47,65):
    json.dump({'days':{D(i):{'n':198,'m':198000,'mn':198,'p':198,'h':{'0':98,'12':100},'z':{'Margherita':30}} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'a%09d'%pid:{'seen':now-20,'kind':'Android','version':'20.0.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,hd=req(o,'os/')
c,h,hd=req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]

c,h=page('');c,h=page('?v=koht&id=47');box=h[h.find('class="ch208"'):]
check('(1) pizzeria page: day chart and week block share one row',c==200 and not bad(h) and box.find('id="graafik"')>0 and box.find('wk41')>box.find('id="graafik"') and h.count('class="ch208"')==1,h[-400:])
check('(1) every opened block is closed',h.count('<div')==h.count('</div>') and h.count('<section')==h.count('</section>'),(h.count('<div'),h.count('</div>')))
css=open(WEB+'/assets/os-seis-v20800.css').read()
check('(2) week chart is never narrower than its day letters','.wk41s{max-height:none}' in css)
check('(3) the long half of the fact is marked for the phone','<i class="w208"> tellimust</i>' in h,h[-400:])

c,h=page('?v=pitseeriad')
sms=h[h.find('sms75f'):];sms=sms[:sms.find('</form>')];fold=sms[sms.find('class="mr208"'):]
check('(5) SMS: price and e-mail inside the fold, account outside',c==200 and not bad(h) and 'name="price"' in fold and 'name="email_from"' in fold and 'name="sms_user"' in sms and 'name="sms_user"' not in fold,sms[:400])
check('(5) SMS: the fold is closed while empty','<details class="mr208">' in sms,fold[:80])
check('(6) letter preview and link help are folds','<details class="pv208">' in h and '<details class="hw208">' in h)
c,_=page('');c,h=page('?v=pitseeriad')
c,_,_=req(o,'os/',{'csrf':csrf(h),'action':'sms-save','sms_user':'api-user','sender':'PeetriPizza','accept':'1','price':'0,07','test_phone':''})
c,h=page('?v=pitseeriad')
check('(5) SMS: price saved from the fold, the fold then opens itself',c==200 and '<details class="mr208" open>' in h and re.search(r'name="price"[^>]*value="0[.,]07"',h) is not None,h[h.find('mr208')-30:][:500])

c,h=page('?v=koduleht')
check('(4) Koduleht: fewer than two unknown = every pizzeria its own row, no fold',c==200 and not bad(h) and 'class="un208"' not in h and h.count('<li class="r86')==2,h[-400:])
r=subprocess.run(['php','-r','require $argv[1];echo pp20800_site_list(["<li>K</li>"],["<li>A</li>","<li>B</li>"]),"|",pp20800_site_list(["<li>K</li>"],["<li>A</li>"]);',WEB+'/auth/os-seis-v20800.php'],capture_output=True,text=True).stdout.split('|')
check('(4) two unknown = one line with the count, rows inside','Seis teadmata: 2 pitseeriat' in r[0] and r[0].find('<li>A')>r[0].find('<details') and r[0].find('<li>K')<r[0].find('<details'),r)
check('(4) one unknown stays a row','<details' not in r[1] and '<li>A</li>' in r[1],r)
check('no style attribute in the new code',' style=' not in open(WEB+'/auth/os-seis-v20800.php').read())
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
