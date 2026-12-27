# 19.91: /peetripizza/pappa/ — the kitchen login in Pappa Pizza red with only the Pappa points — and Pappa points working
# through pappapizza.ee. The two sites use the SAME numbers (2 = Peetri Kose here, Pappa Nõmme there): a password, a login,
# orders, names and writes of one site must never reach the other. Run after tests/api/setup.sh (mock sites only).
import urllib.request,urllib.parse,urllib.error,re,os,glob,json,tempfile,subprocess,sys,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';LOC=A+'/web/d1/peetri_locations.php';OWNER=A+'/web/d1/peetri_owner_auth.php'
SITES=A+'/two-sites-v19890.json';LOG=A+'/two-sites-v19890.log'
B=900000 # our number of a Pappa point = B + its number on pappapizza.ee
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None,js=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    if js is not None:body=json.dumps(js).encode();h['Content-Type']='application/json';h['X-CSRF-Token']=jar['csrf']
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
names=lambda h:re.findall(r'data-brand="(\w+)" data-name="([^"]*)"',h)
def log():return [json.loads(x) for x in open(LOG)] if os.path.exists(LOG) else []
def clear():
    if os.path.exists(LOG):os.remove(LOG)
def mode(m):open(A+'/mode.txt','w').write(m)
def login(pid,pw,page=''):
    j={};c,h,_=req(j,page);d={'csrf':csrf(h),'pizzeria_id':str(pid),'password':pw}
    if page:d['brand']='pappa'
    c,h,hd=req(j,'',d);j['code']=c;j['html']=h;j['loc']=hd.get('Location')
    if c==303:
        c,h,_=req(j,'');j['d']=h;j['csrf']=re.search(r'name="pp-wait-csrf" content="([^"]+)"',h).group(1)
    return j
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json')+glob.glob(PD+'/pizzeria-list*.json')+[PD+'/owner-site-v1847.json']:
    if os.path.exists(f):os.remove(f)
mode('ok');clear()
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
json.dump({'peetri':{'2':'Kose','47':'Kolde Selver','3':'Riia 71'},'pappa':{'2':'Nõmme, Pärnu mnt. 326','3':'Riia 7','4':'Tallinna 8'}},open(SITES,'w'))
try:
    # ---- the red page
    j={};c,h,_=req(j,'pappa/')
    check('/pappa/ opens, no PHP errors',c==200 and not bad(h),(c,h[:300]))
    check('red page: Pappa class, title, logo, icon',all(x in h for x in ['class="pl1848-pappa pl1989-pappa" data-brand-page="pappa"','<title>Pappa Pizza — Köögi sisselogimine','pappa-logo-v1848.png" alt="Pappa Pizza"','icon30-pappa-192-v1851.png','manifest-pappa-v1851.json','<base href="/peetripizza/">','login-pappa-v1989.css']),h[:600])
    n=names(h)
    check('only the points of pappapizza.ee',sorted(x[1] for x in n)==['nõmme, pärnu mnt. 326','riia 7','tallinna 8'] and all(b=='pappa' for b,_ in n),n)
    check('their numbers are ours, not the site ones',all('value="%d"'%(B+i) in h for i in (2,3,4)) and 'value="2"' not in h)
    check('form posts to the common login with brand=pappa','action="/peetripizza/"' in h and 'name="brand" value="pappa"' in h)
    c,h0,_=req({},'')
    check('common page: Peetri title, only Peetri points (21.0.7)',c==200 and not bad(h0) and '<title>Peetri Pizza' in h0 and 'pl1989-pappa' not in h0 and {x[1] for x in names(h0)}=={'riia 71','kose','kolde selver'} and all(b=='peetri' for b,_ in names(h0)),names(h0))
    # ---- 21.0.7: the Peetri / Pappa switch
    on=lambda h:re.findall(r'<a href="([^"]+)" class="is-(\w+)" aria-current="true"',h)
    check('switch on both pages, the open brand is marked',[x[1] for x in on(h0)]==['peetri'] and [x[1] for x in on(h)]==['pappa'],(on(h0),on(h)))
    check('the page knows the points of the other brand, for a device that has not chosen','data-other="%d,%d,%d"'%(B+2,B+3,B+4) in h0 and 'data-other' not in h,h0[h0.find('pl2107-brand"'):][:200])
    def sw(brand,extra='',ck=''):
        r=urllib.request.Request(BASE+'?brand='+brand+extra,headers={'Cookie':ck} if ck else {})
        try:x=op.open(r);return x.status,x.headers
        except urllib.error.HTTPError as e:return e.code,e.headers
    bc=lambda hd:[m.group(1) for v in hd.get_all('Set-Cookie') or [] for m in [re.match(r'PEETRI_BRAND=(\w+);',v)] if m]
    c,hd=sw('pappa');check('Pappa pressed: remembered on the device, back to the login page',c==303 and hd.get('Location')=='/peetripizza/' and bc(hd)==['pappa'],(c,hd.get('Location'),bc(hd)))
    c,hd=sw('peetri','&parool=1');check('a remembered device stays on the password form',c==303 and hd.get('Location')=='/peetripizza/?parool=1' and bc(hd)==['peetri'],hd.get('Location'))
    c,hd=sw('evil');check('unknown brand is ignored',c==200 and not bc(hd),(c,bc(hd)))
    c,hs,_=req({'c':'PEETRI_BRAND=pappa'},'');check('next time the page opens as Pappa, only Pappa points',c==200 and not bad(hs) and 'pl1989-pappa' in hs and {x[0] for x in names(hs)}=={'pappa'} and 'name="brand" value="pappa"' in hs and 'data-other' not in hs,names(hs))
    c,hs,_=req({'c':'PEETRI_BRAND=x%22%3E'},'');check('a broken cookie = Peetri',c==200 and 'pl1989-pappa' not in hs)
    c,hs,_=req({'c':'PEETRI_BRAND=peetri'},'pappa/');check('/pappa/ link is always Pappa',c==200 and 'pl1989-pappa' in hs)
    j={'c':'PEETRI_BRAND=peetri'};c,hs,_=req(j,'');clear();c,hs,_=req(j,'',{'csrf':csrf(hs),'pizzeria_id':str(B+2),'password':'wrong'})
    check('an old open page with a Pappa point: password still only to pappapizza.ee, error in red',[x['site'] for x in log() if x['path']=='/api/pizzeria-login']==['pappa'] and 'pl1989-pappa' in hs,log())
    # ---- login: the password goes only to the point's own site, with its number there
    clear();w=login(B+2,'wrong','pappa/')
    check('wrong password: error stays red',w['code']==200 and 'Vale parool' in w['html'] and 'pl1989-pappa' in w['html'],(w['code'],w['html'][:300]))
    L=[x for x in log() if x['path']=='/api/pizzeria-login']
    check('password went only to pappapizza.ee, number 2',[(x['site'],x['body']['pizzeriaId']) for x in L]==[('pappa','2')],L)
    clear();p=login(B+2,'pappa-pass','pappa/')
    check('right password: into the kitchen',p['code']==303 and p['loc']=='/peetripizza/',(p['code'],p['loc']))
    check('the kitchen opens red',not bad(p['d']) and 'pp-brand-pappa' in p['d'] and '<title>Pappa Pizza' in p['d'] and 'name="pp-location-id" content="%d"'%(B+2) in p['d'])
    clear();g=login(2,'peetri-pass')
    check('Peetri point with the same number: green, password only to peetripizza.ee',g['code']==303 and 'pp-brand-pappa' not in g['d'] and {x['site'] for x in log()}=={'peetri'},log())
    clear();x=login(2,'pappa-pass')
    check('a Pappa password does not open the Peetri point',x['code']==200 and {y['site'] for y in log()}=={'peetri'},x['code'])
    # ---- reading
    clear();c,t1,_=req(p,'api/site-status.php');s1=json.loads(t1);c2,t2,_=req(g,'api/site-status.php');s2=json.loads(t2)
    check('site-status: each point its own site',s1.get('wait_time_minutes')==40 and s2.get('wait_time_minutes')==20,(t1[:300],t2[:300]))
    check('names of toppings are not mixed',s1['missing_toppings']==[{'id':3,'name':'Pappa juust'}] and s2['missing_toppings']==[{'id':3,'name':'Peetri sink'}],(s1['missing_toppings'],s2['missing_toppings']))
    c,o1,_=req(p,'api/live.php');c2,o2,_=req(g,'api/live.php')
    check('LIVE: Pappa orders from pappapizza.ee',c==200 and 'Pappa Klient' in o1 and 'PA-1' in o1 and 'Peetri Klient' not in o1,(c,o1[:400]))
    check('LIVE: Peetri orders from peetripizza.ee',c2==200 and 'Peetri Klient' in o2 and 'Pappa Klient' not in o2,(c2,o2[:400]))
    check('LIVE: extra topping has the name of its own site','Pappa juust' in json.loads(json.dumps(o1)) and 'Peetri sink' in o2 and 'Peetri sink' not in o1,o1[:900])
    for f in ('products-v1839.php','live-health.php','dough-site.php','order-shape.php','integration-probe-v1768.php','integration-audit-v1766.php','order-mapping-v1768.php','order-sync-readiness-v1768.php','socket-readiness-v1768.php','socket-url-audit-v1768.php'):
        a,ta,_=req(p,'api/'+f);b_,tb,_=req(g,'api/'+f)
        if bad(ta) or bad(tb) or a!=b_:check(f+' answers the same way for both',False,(a,b_,ta[:200]))
    LL=log()
    check('no login token ever crossed to the other site',LL and all(x['tok']=='' or x['tok'].startswith('tok-'+x['site']+'-') for x in LL),[x for x in LL if x['tok'] and not x['tok'].startswith('tok-'+x['site'])][:4])
    check('only reading so far, no writes on either site',all(x['m']=='GET' for x in LL),[x for x in LL if x['m']!='GET'][:4])
    # ---- writes: OFF by default, and only to its own site when ON
    clear();c,t,_=req(p,'api/wait-time.php',js={'minutes':30})
    check('Ooteaeg saved here, switch OFF: nothing sent',c==200 and not [x for x in log() if x['m']!='GET'],(c,t[:200],log()))
    o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
    c,h,_=req(o,'os/?v=kohad');T=csrf(h)
    check('OS: Pappa points are in Pitseeriad with our numbers',c==200 and not bad(h) and all('id="k%d"'%(B+i) in h for i in (2,3,4)) and 'Nõmme, Pärnu mnt. 326' in h,(c,h[:300]))
    check('OS: points without a tablet are not folded away',re.search(r'<details class="idle37" id="idle37" open',h),h[h.find('idle37"')-40:][:120])
    check('OS: no second «Pappa» list','id="pappa90"' not in h)
    c,_,hd=req(o,'os/',[('csrf',T),('action','add-many'),('ids[]','2'),('ids[]',str(B+2)),('brand[2]','peetri'),('brand[%d]'%(B+2),'pappa')])
    ov=json.load(open(PD+'/owner-locations-v1847.json'));check('OS: both «2» can be added',c==303 and {2,B+2}<=set(ov.get('added',[])),ov)
    sf=lambda i:json.load(open(PD+'/official-switch-v1843-%d.json'%i)) if os.path.exists(PD+'/official-switch-v1843-%d.json'%i) else {}
    check('every write switch of the new Pappa point is OFF',not any(v is True for v in sf(B+2).values()),sf(B+2))
    req(o,'os/',{'csrf':T,'action':'switch','id':str(B+2),'what':'wait','on':'1','back':'kohad'})
    clear();c,t,_=req(p,'api/wait-time.php',js={'minutes':20});W=[x for x in log() if x['m']!='GET']
    check('switch ON: Ooteaeg goes to pappapizza.ee only',c==200 and [(x['site'],x['m'],x['path'],x['body']) for x in W]==[('pappa','PUT','/api/pizzeria',{'wait_time_minutes':20})],(c,t[:200],W))
    clear();c,t,_=req(g,'api/wait-time.php',js={'minutes':20})
    check('… and Peetri «2» still has it OFF',c==200 and not [x for x in log() if x['m']!='GET'],log())
    fs={os.path.basename(f) for f in glob.glob(PD+'/wait-*.json')}
    check('files of the two «2» are separate',{'wait-2.json','wait-%d.json'%(B+2)}<=fs,fs)
    req(o,'os/',{'csrf':T,'action':'switch','id':'2','what':'pause','on':'1','back':'kohad'});req(o,'os/',{'csrf':T,'action':'copy-switches','id':'2'})
    check('copied switches stay inside one site: Kolde yes, Pappa no',sf(47).get('pause') is True and sf(B+2).get('pause') is not True,(sf(47),sf(B+2)))
    # ---- OS reads the orders itself, each from its own site
    for f in glob.glob(PD+'/os-feed/*.json'):
        r=json.load(open(f))
        for k in ('try','at','ok'):r.pop(k,None)
        json.dump(r,open(f,'w'))
    clear();c,h,_=req(o,'os/?v=punktid');L=[x for x in log() if x['path']=='/api/orders']
    check('OS: orders of both «2», each with its own login',c==200 and not bad(h) and {x['site'] for x in L}=={'peetri','pappa'} and all(x['tok'].startswith('tok-'+x['site']+'-2-') for x in L),(c,L))
    # ---- one Otsas for many points skips Pappa (other product numbers)
    for w_ in ('ossend','otsas'):
        for i in (2,B+2):req(o,'os/',{'csrf':T,'action':'switch','id':str(i),'what':w_,'on':'1','back':'kohad'})
    clear();c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'otsas','item':'t:3','grp':'valitud','ids[]':['2',str(B+2)]})
    W=[x for x in log() if x['m']!='GET'];check('Otsas from OS for many never reaches pappapizza.ee',c==303 and all(x['site']=='peetri' for x in W),(hd.get('Location'),W))
    c,h,_=req(o,'os/?v=koduleht');check('Koduleht opens with both brands',c==200 and not bad(h) and 'id="k%d"'%(B+2) in h)
    # ---- brand look
    c,_,hd=req(p,'pappa/');check('/pappa/ while logged in -> kitchen',c==303 and hd.get('Location')=='/peetripizza/',(c,hd.get('Location')))
    c,_,hd=req(p,'',{'csrf':p['csrf'],'action':'logout'});check('logout of a Pappa point -> /pappa/, brand remembered',bc(hd)==['pappa'] and c==303 and hd.get('Location')=='/peetripizza/pappa/',(c,hd.get('Location')))
    c,_,hd=req(g,'',{'csrf':g['csrf'],'action':'logout'});check('logout of a Peetri point -> common page, brand remembered',bc(hd)==['peetri'] and c==303 and hd.get('Location')=='/peetripizza/',(c,hd.get('Location')))
    OV=PD+'/owner-locations-v1847.json';ov=json.load(open(OV)) if os.path.exists(OV) else {}
    ov.setdefault('brands',{})[str(B+3)]='peetri';ov['brands']['47']='pappa';json.dump(ov,open(OV,'w'))
    clear();k=login(B+3,'pappa-pass');check('marked «Peetri» by hand: green, but still its own site',k['code']==303 and 'pp-brand-pappa' not in k['d'] and {x['site'] for x in log()}=={'pappa'},log())
    clear();k=login(47,'peetri-pass');check('Peetri point marked «Pappa» by hand: red, but still peetripizza.ee',k['code']==303 and 'pp-brand-pappa' in k['d'] and {x['site'] for x in log()}=={'peetri'},log())
    # ---- pappapizza.ee is silent
    for f in glob.glob(PD+'/pizzeria-list*.json'):os.remove(f)
    mode('pappa-down');clear();c,h,_=req({},'');c2,h2,_=req({},'')
    check('pappapizza.ee silent: common page works, asked once in 5 min',c==200 and c2==200 and ('peetri','kose') in names(h) and len([x for x in log() if x['site']=='pappa'])==1,log())
    c,h,_=req({},'pappa/');check('… the red page opens and says so',c==200 and not bad(h),h[:200])
finally:
    mode('ok')
    for f in (SITES,LOG):
        if os.path.exists(f):os.remove(f)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
