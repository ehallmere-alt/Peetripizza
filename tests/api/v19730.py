# 19.73: owner 22.12 «по дизайну» 1, 2, 4, 5. Here (5) Robinsoni OS: Aruanne tiles one look, no «€ täna» twice on Täna,
# the number on the Täna chart never sits on its dot; and the kitchen links the one design layer. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    try:r=op.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status;t=r.read().decode();hd=r.headers
    except urllib.error.HTTPError as e:code=e.code;t=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for pid,base in [(47,30),(65,20)]:
    days={(today-datetime.timedelta(days=i)).isoformat():{'n':base,'m':base*1800,'mn':base,'p':base+3,'h':{'12':base},'z':{'Margherita':5}} for i in range(0,10)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
# (5) every owner page links the 19.73 layer
for v in ['punktid','aruanne','kohad','pitseeriad']:
    c,h=req(o,'os/?v='+v)
    check(v+': opens, 19.73 css linked',c==200 and not bad(h) and 'os-design-v19730.css?v=19.73.0' in h,c)
css=open(WEB+'/assets/os-design-v19730.css',encoding='utf-8').read()
check('(5) Käive tile white like the others, % readable, no wave','.kpis92 .kpi.main{background:#fff' in css and '.kpi.main .dl.up{color:#16703f' in css and '.wave17{display:none' in css)
check('(5) «€ täna» hidden only on Täna','body.os93.v-punktid .band .h58-eur{display:none' in css)
# (5) the «now» number on the Täna chart: data at the top of the chart -> left of the dot, not on it
c,h=req(o,'os/')
m=re.search(r'<circle class="dot" cx="([\d.]+)" cy="([\d.]+)" r="5"/>',h);t=re.search(r'<text class="lbl now96" x="([\d.]+)" y="([\d.]+)" text-anchor="(\w+)">',h)
# 19.74 (5): before the first order of the day (dot on the 0 line, y=192) the number «0» is not drawn
# 19.82: after the last chart hour (evening) the number stands at the right edge («Täna N», class today-l), not over the dot
check('(5) Täna chart has the dot and its number',m and (t or float(m[2])==192.0 or 'class="lbl today-l"' in h),h[:200])
if m and t:
    cx,cy,tx,ty,anc=float(m[1]),float(m[2]),float(t[1]),float(t[2]),t[3]
    ok=(anc=='end' and tx<=cx-8) or (anc=='middle' and ty<=cy-10)
    check('(5) number does not sit on the dot',ok,(cx,cy,tx,ty,anc))
# kitchen: one design layer, last, outside the HTML comment
d=open(WEB+'/dashboard.php',encoding='utf-8').read()
i=d.find('assets/design-v19730.css?v=19.73.0')
check('(1,2,4) kitchen links design-v19730.css after the bundles comment',i>0 and d.rfind('-->',0,i)>d.rfind('<!--',0,d.rfind('-->',0,i)) and d.find('</body>')>i)
k=open(WEB+'/assets/design-v19730.css',encoding='utf-8').read()
check('(2) one font: Inter from assets/os-v1900 (file exists)','url(os-v1900/inter-latin.woff2)' in k and os.path.exists(WEB+'/assets/os-v1900/inter-latin.woff2'))
for f in [PD+'/analytics-days-47.json',PD+'/analytics-days-65.json']:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');raise SystemExit(0 if all(res) else 1)
