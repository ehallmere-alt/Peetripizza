# 19.89: /peetripizza/pappa/ — the kitchen login in Pappa Pizza red with only the Pappa points (same passwords, same login);
# a Pappa point (owner's choice or the shared pappapizza.ee list) opens the kitchen red and logs out back to /pappa/.
# Run after tests/api/setup.sh (mock upstream only, nothing real is contacted).
import urllib.request,urllib.parse,urllib.error,re,os,glob,json,tempfile
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
names=lambda h:re.findall(r'data-brand="(\w+)" data-name="([^"]*)"',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>71,'name'=>'Pappa Pizza Järveküla'],['id'=>72,'name'=>'Riia 7'],['id'=>73,'name'=>'Riia 71']];")
z={'wait_time_minutes':20,'is_temporarily_closed':False,'missingToppingIds':[],'missingSimpleProductIds':[]}
json.dump({'pz':{str(i):dict(z) for i in (47,65,71,72,73)},'puts':[]},open(A+'/site-v19860.json','w'))

j={};c,h,_=req(j,'pappa/')
check('/pappa/ opens, no PHP errors',c==200 and not bad(h),(c,h[:300]))
check('red page: Pappa class, title, logo, icon',all(x in h for x in ['class="pl1848-pappa pl1989-pappa" data-brand-page="pappa"','<title>Pappa Pizza — Köögi sisselogimine','pappa-logo-v1848.png" alt="Pappa Pizza"','icon30-pappa-192-v1851.png','manifest-pappa-v1851.json','<base href="/peetripizza/">','login-pappa-v1989.css']),h[:600])
n=names(h)
check('only Pappa points (named Pappa + the shared list), «Riia 71» is not «Riia 7»',[x[1] for x in n]==['pappa pizza järveküla','riia 7'] and all(b=='pappa' for b,_ in n),n)
check('form posts to the common login with brand=pappa','action="/peetripizza/"' in h and 'name="brand" value="pappa"' in h,'')
c,h0,_=req({},'')
check('common page unchanged: all points, Peetri title, Pappa tiles marked from the list',c==200 and not bad(h0) and '<title>Peetri Pizza' in h0 and 'pl1989-pappa' not in h0 and ('pappa','riia 7') in names(h0) and ('peetri','riia 71') in names(h0) and ('peetri','kose') in names(h0),names(h0))
c,h2,_=req(j,'',{'csrf':csrf(h),'pizzeria_id':'72','password':'wrong','brand':'pappa'})
check('wrong password on the Pappa page: error stays red',c==200 and 'Vale parool' in h2 and 'pl1989-pappa' in h2 and 'name="brand" value="pappa"' in h2,(c,h2[:300]))
c,_,hd=req(j,'',{'csrf':csrf(h2),'pizzeria_id':'72','password':'right-pass','brand':'pappa'})
check('right password: into the kitchen',c==303 and hd.get('Location')=='/peetripizza/',(c,hd.get('Location')))
c,d,_=req(j,'')
check('kitchen of a listed point opens red (Pappa logo, title)',c==200 and 'pp-brand-pappa' in d and '<title>Pappa Pizza' in d and 'brand-pappa-v1848.css' in d,(c,d[:200]))
c,_,hd=req(j,'pappa/')
check('/pappa/ while logged in -> kitchen',c==303 and hd.get('Location')=='/peetripizza/',(c,hd.get('Location')))
c,_,hd=req(j,'',{'csrf':re.search(r'name="pp-wait-csrf" content="([^"]+)"',d).group(1),'action':'logout'})
check('logout of a Pappa point -> /pappa/',c==303 and hd.get('Location')=='/peetripizza/pappa/',(c,hd.get('Location')))
# the owner's choice wins over the list
OV=PD+'/owner-locations-v1847.json'
ov=json.load(open(OV)) if os.path.exists(OV) else {}
ov.setdefault('brands',{})['72']='peetri';json.dump(ov,open(OV,'w'))
c,h,_=req(j,'pappa/')
check('marked «Peetri» in OS: not on the Pappa page',[x[1] for x in names(h)]==['pappa pizza järveküla'],names(h))
k={};c,h,_=req(k,'');req(k,'',{'csrf':csrf(h),'pizzeria_id':'72','password':'right-pass'})
c,d,_=req(k,'')
check('marked «Peetri»: kitchen green',c==200 and 'pp-brand-pappa' not in d and '<title>Peetri Pizza' in d,c)
c,_,hd=req(k,'',{'csrf':re.search(r'name="pp-wait-csrf" content="([^"]+)"',d).group(1),'action':'logout'})
check('logout of a Peetri point -> common page',c==303 and hd.get('Location')=='/peetripizza/',(c,hd.get('Location')))
k={};c,h,_=req(k,'');req(k,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'})
c,d,_=req(k,'')
check('Kose (Peetri) kitchen stays green',c==200 and 'pp-brand-pappa' not in d,c)
os.remove(OV) if not ov.get('hidden') and len(ov)==1 else None
print('%d/%d passed'%(sum(res),len(res)));import sys;sys.exit(0 if all(res) else 1)
