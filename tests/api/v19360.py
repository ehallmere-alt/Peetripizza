# 19.36: «Mida pitseeria müüb» (Robinsoni OS: Müüme / Ei müü per pizzeria), Tooted «Otsas» shared by every device of a pizzeria,
# the site read again after «Otsas kodulehele» / «Ei müü». Local files only, mock site. Run after tests/api/setup.sh.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';MOCK=A+'/pizzeria-v1970.json'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None,form=True,headers=None):
    h=dict(headers or {})
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:
        body=urllib.parse.urlencode(data,doseq=True).encode() if form else json.dumps(data).encode()
        h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def rj(p):
    try:return json.load(open(p))
    except Exception:return {}
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
json.dump({'id':65,'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[],'missingSimpleProductIds':[9],'puts':[]},open(MOCK,'w'))
json.dump({'toppings':{'1':'Edam','2':'Bataat','3':'Jalapeño'},'products':{'11':'Coca-Cola 0,5l','12':'Kebabirull','9':'Fanta 0,5l'},'_at':int(time.time())},open(PD+'/site-catalog-v1842.json','w'))
# owner
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
k={};c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,kh,_=req(k,'dashboard.php');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',kh).group(1)
check('kitchen loads the shared Otsas layer, new bundle number',c==200 and re.search(r'assets/otsas-sync-v19360\.js\?v=[0-9.]+"',kh) and (lambda m:m and tuple(map(int,m.group(1).split('.')))>=(19,38,0))(re.search(r'app-b-v1767\.js\?v=([0-9.]+)',kh)) and (lambda m:m and tuple(map(int,m.group(1).split('.')))>=(19,38,0))(re.search(r'name="peetri-release" content="([0-9.]+)"',kh)),'') # 19.39: release may be newer
_i=kh.index('otsas-sync-v19360.js');check('shared Otsas layer is not inside an HTML comment',kh.rfind('-->',0,_i)>kh.rfind('<!--',0,_i),'')
c,html,_=req(o,'os/?v=kohad')
check('OS Pitseeriad → Seaded: «Mida müüb» line per pizzeria (19.58, was in Tooted)',c==200 and 'Mida müüb' in html and 'href="?v=muuk&amp;id=65"' in html and 'müüb kõike' in html and 'sell-v19360.css' in html,html[:300])
json.dump({'at':int(time.time())+3600,'rows':{'65':{'wait':20,'closed':False,'hours':[],'phone':'','toppings':[],'products':[9]}}},open(PD+'/owner-site-v1847.json','w'))
c,html,_=req(o,'os/?v=muuk&id=65')
check('editor: every topping and product with a ticked box',c==200 and html.count('type="checkbox"')==6 and html.split('<main')[1].count(' checked')==6 and 'Joogid' in html and 'Muud tooted' in html and 'Fatal' not in html and 'Warning' not in html,html[:400])
check('editor: switch off → says the site is not changed',"Kodulehte see ei muuda" in html,'')
check('editor: Fanta is off on the site → «kodulehel otsas»','kodulehel otsas' in html,'')
t=csrf(html)
c,_,hd=req(o,'os/',{'csrf':t,'action':'sell-save','id':'65','st[]':['1','2','3'],'t[]':['1','3'],'sp[]':['9','11','12'],'p[]':['9','12']})
check('save → back to the editor with ✓',c==303 and hd.get('Location','').startswith('./?v=muuk&id=65&ok=1'),hd.get('Location'))
sv=rj(PD+'/sell-v19360.json').get('65',{})
check('stored: Bataat and Coca-Cola not sold (ids only)',sv.get('toppings')==[2] and sv.get('products')==[11],sv)
c,html,_=req(o,'os/?v=muuk&id=65&ok=1')
check('editor shows the saved state',html.split('<main')[1].count(' checked')==4 and 'Salvestatud' in html,'')
c,_,hd=req(o,'os/',{'csrf':t,'action':'sell-save','id':'999','st[]':['1'],'t[]':[]})
check('unknown pizzeria: nothing stored','999' not in rj(PD+'/sell-v19360.json'),'')
c,_,hd=req(o,'os/',{'csrf':'bad','action':'sell-save','id':'65','st[]':['1','2','3'],'t[]':[]})
check('bad csrf: nothing changed',rj(PD+'/sell-v19360.json').get('65',{}).get('toppings')==[2],'')
c,html,_=req(o,'os/?v=kohad');check('Pitseeriad line: «ei müü 2»','ei müü 2' in html,'')
# kitchen: products list marks «Ei müü», asks the site to follow
c,txt,_=req(k,'api/products-v1839.php');j=json.loads(txt)
tp={x['id']:x for x in j['toppings']}
check('products-v1839: notsold only on the «Ei müü» ids, sync asked',c==200 and j.get('sync') is True and all(not x.get('notsold') for x in j['toppings']) and j['notsold']=={'toppings':1,'products':1},txt[:300])
# site switch off → 409, nothing sent
site=lambda body:req(k,'api/site-control-v1884.php',body,form=False,headers={'X-CSRF-Token':tok})
c,txt,_=site({'action':'notsold'})
check('notsold with the «otsas» switch off: 409, nothing sent',c==409 and 'switch_off' in txt and not rj(MOCK).get('puts'),(c,txt))
c,_,hd=req(o,'os/',{'csrf':t,'action':'switch','id':'65','what':'otsas','on':'1'})
c,txt,_=site({'action':'notsold'});m=rj(MOCK)
check('notsold with the switch on: Bataat and Coca-Cola go to the site, Fanta stays',c==200 and m.get('missingToppingIds')==[2] and sorted(m.get('missingSimpleProductIds'))==[9,11],(c,txt,m))
check('pushed list keeps only what we added',rj(PD+'/sell-pushed-v19360-65.json').get('toppings')==[2] and rj(PD+'/sell-pushed-v19360-65.json').get('products')==[11],'')
c,txt,_=req(k,'api/products-v1839.php');check('after the sync: nothing more to sync',json.loads(txt).get('sync') is False,txt[:200])
# back to «Müüme» for Coca-Cola: taken off the site again; Fanta (off on the site by itself) is never switched on
req(o,'os/',{'csrf':t,'action':'sell-save','id':'65','sp[]':['9','11','12'],'p[]':['9','11','12']})
c,txt,_=site({'action':'notsold'});m=rj(MOCK)
check('Müüme again: only Coca-Cola back on the site',c==200 and m.get('missingSimpleProductIds')==[9] and m.get('missingToppingIds')==[2],(c,txt,m))
# the site says 200 but keeps nothing → honest error, journal «not_applied»
open(A+'/mode.txt','w').write('missing-ignored')
req(o,'os/',{'csrf':t,'action':'sell-save','id':'65','st[]':['1','2','3'],'t[]':['2','3']})
c,txt,_=site({'action':'notsold'})
check('site does not keep it: 502 site_not_applied',c==502 and 'site_not_applied' in txt,(c,txt))
c,txt,_=site({'action':'otsas','type':'topping','id':3,'missing':True})
check('Otsas kodulehele: also read back',c==502 and 'site_not_applied' in txt,(c,txt))
jr=open(PD+'/official-dryrun-65.jsonl').read()
check('journal has «not_applied»','"not_applied"' in jr,'')
open(A+'/mode.txt','w').write('ok')
c,txt,_=site({'action':'otsas','type':'topping','id':3,'missing':True})
check('Otsas kodulehele when the site keeps it: ok',c==200 and 3 in rj(MOCK).get('missingToppingIds',[]),(c,txt))
# shared Otsas marks
c,txt,_=req(k,'api/otsas-v19360.php');j=json.loads(txt)
check('shared marks: empty, unknown at first',c==200 and j['known'] is False and j['marks']==[],txt)
c,txt,_=req(k,'api/otsas-v19360.php',{'changes':[{'k':'Joogid|Pepsi','a':False},{'k':'Lisandid|Edam','a':False},{'k':'<b>|x','a':False},{'k':'nopipe','a':False}]},form=False,headers={'X-CSRF-Token':tok})
j=json.loads(txt);check('shared marks: two saved, bad keys dropped',c==200 and sorted(j['marks'])==['Joogid|Pepsi','Lisandid|Edam'],txt)
c,txt,_=req(k,'api/otsas-v19360.php',{'changes':[{'k':'Joogid|Pepsi','a':True}]},form=False,headers={'X-CSRF-Token':tok})
check('shared marks: back to Saadaval',json.loads(txt)['marks']==['Lisandid|Edam'],txt)
c,txt,_=req(k,'api/otsas-v19360.php',{'changes':[]},form=False,headers={'X-CSRF-Token':'bad'})
check('shared marks: bad csrf 403',c==403,(c,txt))
c,txt,_=req({},'api/otsas-v19360.php');check('shared marks: no login 401',c==401,(c,txt))
# Muudatused
c,html,_=req(o,'os/?v=pitseeriad')
check('no customer data in the new files','customerPhone' not in open(PD+'/otsas-v19360-65.json').read() and 'customerPhone' not in open(PD+'/sell-v19360.json').read(),'')
os.remove(MOCK)
print(f"\n{sum(res)}/{len(res)} passed");sys.exit(0 if all(res) else 1)
