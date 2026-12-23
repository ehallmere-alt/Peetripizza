# 19.79: Robinsoni OS Kaebused nicer (owner 23.12 «Сделаем красивее», iPhone screenshot): one line per complaint,
# status dot + name + Näidis, «Möödas» with a clock next to the date, short category, photo as an icon, header in one line,
# filter full width, open complaint in two columns on the computer. Markup + the new layer only.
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
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
now=int(time.time())
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for pid,base in [(47,30),(65,20)]:
    days={(today-datetime.timedelta(days=i)).isoformat():{'n':base,'m':base*1800,'mn':base,'p':base+3,'h':{'12':base},'z':{'Margherita':5}} for i in range(0,10)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
json.dump({'aaaaaaaa11':{'seen':now-20,'kind':'Android','version':'19.74.0','mode':'live','live_at':now-30,'name':'Köök','first':now-9999}},open(PD+'/heartbeat-47.json','w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
json.dump({'bbbbbbbb22':{'seen':now-30,'kind':'Android','version':'19.74.0','mode':'live','live_at':now-40,'name':'','first':now-9999}},open(PD+'/heartbeat-65.json','w'))
json.dump({'agent':{'seen':now-900,'printer':'POS-58','error':''},'jobs':[{'id':'q1','state':'queued'}]},open(PD+'/print-queue-65.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
CSS=open(WEB+'/assets/os-kaebused-v19790.css',encoding='utf-8').read()
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/?v=pitseeriad',{'csrf':csrf(h),'action':'kb-demo-add'})
c,h,_=req(o,'os/?v=kaebused')
check('list opens, 19.79 layer after the 19.75 phone layer',c==200 and not bad(h) and 'os-kaebused-v19790.css?v=19.79.0' in h and h.find('os-kaebused-v19790.css')>h.find('os-phone-v19750.css'),c)
ul=h[h.find('<ul class="kb47l">'):];ul=ul[:ul.find('</ul>')]
rows=re.findall(r'<li class="st-[^"]*">.*?</li>',ul,re.S)
check('(1) three rows, each «● name Näidis» in one <b>',len(rows)==3 and all('<b class="n79"><i class="dot79" aria-hidden="true"></i><span class="nm79">' in r and '<em class="d47">Näidis</em></b>' in r for r in rows),rows[:1])
check('(1) no status pill on top of the row, status word in the grey line',all(r.find('class="p47"')>r.find('class="m47"')>0 for r in rows),rows[:1])
check('(5) short category («Külm toit», not «Külm või vale temperatuur»)','Külm toit' in ul and 'Külm või vale temperatuur' not in ul,ul[:800])
check('(5) photo as an icon with a number','<span class="ph79" title="1 foto"><svg class="i79"' in ul,ul[:1500])
check('(2) date column: short words, never «Tähtaeg möödas» or «vastata» in a row','Tähtaeg möödas' not in ul and ' vastata' not in ul and 'tööpäeva</small>' in ul,ul[-900:])
late=[r for r in rows.copy() if ' late"' in r]
if late:check('(2) late row: clock + «Möödas» next to the date','<small class="l47"><svg class="i79"' in late[0] and 'Möödas</small>' in late[0],late[0])
check('(3) header «N lahti · N möödas» (if any) + gear link to Seaded','lahti' in h and 'tähtaeg möödas' not in h and 'class="set79" aria-label="Kaebuste seaded"' in h)
check('(4) filter full width: grid of four in the CSS','.f47{display:grid!important;grid-template-columns:repeat(4,minmax(0,1fr))' in CSS)
check('(2) no thick stripe: one thin border on every side','border:1px solid #e4ebe6!important;border-radius:16px!important' in CSS and 'border-left:5px' not in CSS)
k=re.search(r'v=kaebus&amp;k=([a-z0-9]+)',h).group(1)
c,t,_=req(o,'os/?v=kaebus&k='+k)
check('(6) complaint opens with the layer, left column then the answer',c==200 and not bad(t) and '<div class="c79l">' in t and t.find('<div class="c79l">')<t.find('</div><section class="rep47" id="vastus">'),c)
check('(6) language as a small chip','<em class="lg79" title="' in t)
check('(6) two columns on the computer only','@media(min-width:1100px){html body.os93 .kb47t{grid-template-columns' in CSS)
c,x,_=req(o,'os/?v=punktid')
check('layer only on Kaebused pages','os-kaebused-v19790.css' not in x)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
