# 21.0.17: a Juhataja whose pizzerias are all Pappa sees Pappa, the others see what they saw. Run after tests/api/setup.sh. Nothing real is contacted.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>61,'name'=>'Järveküla']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
d=time.strftime('%Y-%m-%d')
for i in(47,61):json.dump({'days':{d:{'n':3,'m':3000,'mn':3,'p':4,'k':0,'h':{'12':3},'z':{'Margherita':4}}}},open(PD+'/analytics-days-%d.json'%i,'w'))
o=login('omanik-test-123');T=csrf(req(o,'os/?v=pitseeriad')[1])
for n,p,I in(('Pia','juhataja-pia-11',['61']),('Kai','juhataja-kai-11',['47']),('Mai','juhataja-mai-11',['47','61'])):req(o,'os/',{'csrf':T,'action':'mgr-add','name':n,'password':p,'mgr_ids[]':I})
P,K,M=login('juhataja-pia-11'),login('juhataja-kai-11'),login('juhataja-mai-11')
pg=lambda j,v:req(j,'os/?v='+v)[1]
for v in('frantsiis','kuu','trykised','brand','aruanne','tooted','punktid'):
    h=pg(P,v);check('Pappa: %s opens clean'%v,not bad(h) and bal(h) and 'v-'+v in h,h[:200])
logo=lambda j:re.search(r'class="fr280-logo" src="../assets/([\w-]+)',pg(j,'frantsiis'))[1]
check('Frantsiis logo by brand',(logo(P),logo(K),logo(M),logo(o))==('pappa-logo-v1848','peetri-pizza-logo','peetri-pizza-logo','peetri-pizza-logo'),(logo(P),logo(K),logo(M)))
foot=lambda j:re.search(r'<footer class="a4f">(.*?)</footer>',pg(j,'kuu'))[1]
check('Kuu aruanne names the site of the orders','summa pappapizza.ee lehelt' in foot(P) and 'summa peetripizza.ee lehelt' in foot(K) and 'peetripizza.ee ja pappapizza.ee' in foot(M),(foot(P),foot(K),foot(M)))
x=pg(P,'excel');y=pg(M,'excel');check('Excel too','andmed pappapizza.ee lehelt' in x and 'peetripizza.ee ja pappapizza.ee' in y,x[-300:])
tr=lambda j,q='':pg(j,'trykised'+q)
check('bonus poster: not for Pappa only, the address opens Menüü','osa=boonus' not in tr(P) and 'data-osa="menuu"' in tr(P,'&osa=boonus') and 'osa=boonus' in tr(K) and 'osa=boonus' in tr(M) and 'data-osa="boonus"' in tr(M,'&osa=boonus'))
L=lambda j:set(re.findall(r'<figcaption><b>([^<]+)',pg(j,'brand')))
check('Brand book: logos of his brand, both for the owner',L(P)=={'Pappa Pizza','Robinsoni OS'} and L(K)=={'Peetri Pizza','Robinsoni OS'} and len(L(M))==3 and len(L(o))==3,(L(P),L(K),L(M)))
ph=lambda j:(re.search(r'<i class="ph70"><img src="([^"]+)"[^>]*></i>[^<]*(?:<a[^>]*>)?Margherita',pg(j,'aruanne')) or [0,''])[1]
check('photo of Margherita is the one of the brand',ph(P)!='' and ph(P)!=ph(K) and ph(M)==ph(K),(ph(P),ph(K),ph(M)))
x=pg(P,'brand')
if 'value="bb-ok"' in x:req(P,'os/',{'csrf':csrf(x),'action':'bb-ok'})
check('Brand book can be confirmed and stays confirmed','value="bb-ok"' in x and 'value="bb-ok"' not in pg(P,'brand'))
os.remove(LOC);os.remove(OWNER)
os.remove(PD+'/owner-locations-v1847.json')
for i in(47,61):os.remove(PD+'/analytics-days-%d.json'%i)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
