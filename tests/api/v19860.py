# 19.86: Robinsoni OS → Pitseeriad → Koduleht and «OS saadab ise»: the server sends KINNI / Ava / Ooteaeg / Otsas to
# (mock) peetripizza.ee itself with the pizzeria's own login, only with the new switch ON; KINNI / Ava for many at once;
# Otsas from OS; ✓ / ✗ from the public list. Run after tests/api/setup.sh (mock upstream only, nothing real is contacted).
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
SITE=A+'/site-v19860.json'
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
def mode(m):open(A+'/mode.txt','w').write(m)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
site=lambda:json.load(open(SITE))
def setsite(fn):
    s=site();fn(s);json.dump(s,open(SITE,'w'))
def remote(i):
    f=PD+'/os-remote-%d.json'%i
    return json.load(open(f)) if os.path.exists(f) else {}
def row(h,i):
    m=re.search(r'<details class="k93 k70 [^"]*" id="k%d".*?<section class="b70 (?:set70|os75)|<details class="k93 k70 [^"]*" id="k%d".*?</details>'%(i,i),h,re.S) # v20.96: the row of Pitseeriad
    return m.group(0) if m else ''
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
mode('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>61,'name'=>'Pappa Mustamäe']];")
pz=lambda:{'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[],'missingSimpleProductIds':[]}
json.dump({'pz':{'65':pz(),'47':pz(),'61':pz()},'puts':[]},open(SITE,'w'))
now=int(time.time())
os.makedirs(PD+'/os-feed',exist_ok=True)
for f in glob.glob(PD+'/heartbeat-*.json')+glob.glob(PD+'/os-feed/*.json')+glob.glob(PD+'/os-remote-*.json')+glob.glob(PD+'/official-switch-v1843-*')+glob.glob(PD+'/site-otsas-*')+[PD+'/os-pass-v19750.json',PD+'/owner-site-v1847.json',PD+'/os-site-v19860.json']:
    if os.path.exists(f):os.remove(f)
json.dump({'t':'tok-65-aaaaaaaa','saved':now},open(PD+'/os-feed/65.json','w')) # the login a tablet left (no tablet on now)
json.dump({'toppings':{'3':'Jalapeño'},'products':{'11':'Coca-Cola 0,5l','12':'Pepsi 0,5l'}},open(PD+'/site-catalog-v1842.json','w'))
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))

o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=kohad');T=csrf(h)
def sw(i,what,on=True):
    c,_,hd=req(o,'os/',{'csrf':T,'action':'switch','id':str(i),'what':what,'on':'1' if on else '0','back':'kohad'});return c
for i in (65,47):
    for w in ('pause','wait','otsas','ossend'):sw(i,w)
for w in ('pause','ossend'):sw(61,w)
c,_,hd=req(o,'os/',{'csrf':T,'action':'r75','id':'47','password':'right-pass'})
check('Kolde: password for «OS loeb ise» saved',c==303 and 'r75set' in (hd.get('Location') or ''),hd.get('Location'))

# 1. the page
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
check('Koduleht: 200, no PHP warnings',c==200 and not bad(h),h[:400])
check('v21.0.33: rows in Pitseeriad, the form for many only in Koduleht','<h1>Pitseeriad</h1>' in h and '<h1>Koduleht</h1>' in h and 'g67-kohad' in h and h.count('id="mitu96"')==1)
check('Koduleht: one row per pizzeria, none is KINNI',all('id="k%d"'%i in row(h,i) and 'kinni70' not in row(h,i) for i in (65,47,61)),[row(h,i)[:200] for i in (65,47,61)])
check('who sends: Kose/Kolde «OS saadab ise», Pappa «parool puudub»','os96">OS saadab ise' in row(h,65) and 'os96">OS saadab ise' in row(h,47) and 'OS: parool puudub' in row(h,61),[row(h,i)[-300:] for i in (65,47,61)])
check('v20.30: the menu of the site moved to Menüü → Hinnad','class="tabs88"' not in h and 'os-menuu-v19880.css' in h)
check('forms: KINNI for many with «Kinnitan» required, Otsas with the catalog','name="sure" value="1" required' in h and 'value="t:3">Jalapeño' in h and 'value="p:12">Pepsi 0,5l' in h)
check('the CSS layer is linked','os-koduleht-v19860.css?v=19.90.0' in h)

# 2. one pizzeria from Pitseeriad, no tablet: the server sends it at once
c,_,hd=req(o,'os/',{'csrf':T,'action':'r70','id':'65','what':'close30','back':'kohad'})
check('Kose KINNI 30 min: redirect',c==303 and 'r70close' in (hd.get('Location') or ''),hd.get('Location'))
check('… is KINNI on the site right away (OS sent it, no tablet)',site()['pz']['65']['is_temporarily_closed'] is True,site()['puts'][-3:])
check('… done mark for the tablet, so it never sends it twice',remote(65).get('done',{}).get('close',0)>=now,remote(65))
j=open(PD+'/official-dryrun-65.jsonl').read() if os.path.exists(PD+'/official-dryrun-65.jsonl') else ''
check('… in the site journal, no login in it','schedule-close' in j and 'tok-65' not in j,j[-300:])
c,_,hd=req(o,'os/',{'csrf':T,'action':'r70','id':'65','what':'wait','m':'30','back':'kohad'})
check('Kose Ooteaeg 30: on the site right away',site()['pz']['65']['wait_time_minutes']==30,site()['pz']['65'])
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
r=row(h,65)
check('row: Kodulehel kinni kuni …, 30 min, ✓ Kinni, ✓ Ooteaeg 30 min',re.search(r'Kodulehel kinni kuni \d\d:\d\d',r) and '30 min' in r and 'b86 ok86' in r and 'Kinni' in r and 'Ooteaeg 30 min' in r,r)
c,h,_=req(o,'os/?v=kohad&open=65')
k=h[h.find('id="k65"'):h.find('id="k65"')+30000]
check('Pitseeriad row shows the ✓ too',c==200 and not bad(h) and 'class="ck86"' in k and 'ok86' in k,k[:200])

# 3. many at once
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'close60','grp':'all','sure':'1'})
L=hd.get('Location') or ''
check('KINNI for all: three pizzerias asked',c==303 and 'ok86=close&n=3&s=0' in L,L)
s=site()
check('… Kolde closed with a new login from the saved password',s['pz']['47']['is_temporarily_closed'] is True and '47' in s.get('logins',[]),s.get('logins'))
check('… Pappa (no login anywhere) is not touched',s['pz']['61']['is_temporarily_closed'] is False)
c,h,_=req(o,'os/'+L.replace('./','').split('#')[0])
SN=h.split('sent213',1)[1].split('</section>')[0] if 'sent213' in h else ''
check('… Pappa shows ✗ «Kodulehe sisselogimine puudub» on the page Koduleht (v21.0.33)','<small>Kodulehe sisselogimine puudub</small>' in SN and SN.count('<li>')>=2,SN)
check('… message on top','Kinni: 3 pitseeriat.' in h)
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'open','grp':'valitud','ids[]':['65'],'sure':'1'})
check('Ava only Kose (Valitud)',site()['pz']['65']['is_temporarily_closed'] is False and site()['pz']['47']['is_temporarily_closed'] is True,(hd.get('Location'),site()['pz']))
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'close30','grp':'pappa','sure':'1'})
check('only Pappa: one pizzeria',re.search(r'ok86=close&n=1&',hd.get('Location') or ''),hd.get('Location'))
before=len(site()['puts'])
c,_,hd=req(o,'os/',{'csrf':'wrong','action':'r86','what':'open','grp':'all','sure':'1'})
check('bad CSRF: nothing sent',len(site()['puts'])==before and 'ok86' not in (hd.get('Location') or ''))
c,_,hd=req({},'os/',{'csrf':'x','action':'r86','what':'open','grp':'all','sure':'1'})
check('not logged in: nothing sent',len(site()['puts'])==before)

# 4. Otsas from OS
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'otsas','item':'t:3','grp':'all'})
L=hd.get('Location') or ''
s=site()
check('Jalapeño otsas: Kose + Kolde, Pappa skipped (Otsas switch off)','ok86=otsas&n=2&s=1' in L and s['pz']['65']['missingToppingIds']==[3] and s['pz']['47']['missingToppingIds']==[3] and s['pz']['61']['missingToppingIds']==[],(L,s['pz']))
ours=json.load(open(PD+'/site-otsas-65.json'))
check('… remembered as ours (the kitchen can switch it back too)',ours.get('toppings')==[3],ours)
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
check('… «Meie pandud otsa» with a Saadaval button, ✓ Otsas: Jalapeño','Meie pandud otsa' in h and 'value="t:3"><span>Jalapeño</span><button' in h and 'Otsas: Jalapeño' in row(h,65) and 'ok86' in row(h,65),row(h,65))
setsite(lambda s:s['pz']['65'].update({'missingSimpleProductIds':[11]})) # Kose never sells Coca-Cola (set in the Peetri panel)
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'tagasi','item':'p:11','grp':'valitud','ids[]':['65']})
check('Coca-Cola «saadaval»: refused, we never switched it off',site()['pz']['65']['missingSimpleProductIds']==[11])
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
check('… ✗ «Seda ei pannud otsa meie»','Seda ei pannud otsa meie' in row(h,65),row(h,65))
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'tagasi','item':'t:3','grp':'valitud','ids[]':['65']})
check('Jalapeño back at Kose only',site()['pz']['65']['missingToppingIds']==[] and site()['pz']['47']['missingToppingIds']==[3])

# 5. ✗ when the public list never shows it
mode('list86-stale');setsite(lambda s:s.update({'public':json.loads(json.dumps(s['pz']))}))
c,_,hd=req(o,'os/',{'csrf':T,'action':'r70','id':'65','what':'wait','m':'40','back':'kohad'})
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
check('Ooteaeg 40 sent, public list not yet: «…»',site()['pz']['65']['wait_time_minutes']==40 and 'Ooteaeg 40 min' in row(h,65) and 'w86' in row(h,65),row(h,65))
rm=remote(65);rm['chk']['wait']['at']-=400;rm['done']['wait']-=400;json.dump(rm,open(PD+'/os-remote-65.json','w'))
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
check('… 5 min later still not seen: ✗ «Kodulehel ei paista»','Kodulehel ei paista' in row(h,65),row(h,65))
mode('ok')

# 6. switch OFF = the old way (the tablet), the server sends nothing
sw(47,'ossend',False)
before=len(site()['puts'])
c,_,hd=req(o,'os/',{'csrf':T,'action':'r70','id':'47','what':'open','back':'kohad'})
check('Kolde «OS saadab ise» off: Ava waits for the tablet, nothing sent',len(site()['puts'])==before and site()['pz']['47']['is_temporarily_closed'] is True and remote(47).get('open'),remote(47))
c,h,_=req(o,'os/?v=kohad');h+=req(o,'os/?v=koduleht')[1] # v21.0.33: rows in Pitseeriad, many at once in Koduleht
check('… row says the tablet is off','Tahvel väljas' in row(h,47),row(h,47))
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'otsas','item':'p:12','grp':'valitud','ids[]':['47']})
check('… Otsas from OS skipped for Kolde','n=0&s=1' in (hd.get('Location') or ''),hd.get('Location'))
# 7. background: switched on again, the waiting Ava goes out on the next OS page (≤ 1×/min)
sw(47,'ossend',True)
if os.path.exists(PD+'/os-site-v19860.json'):os.remove(PD+'/os-site-v19860.json')
c,h,_=req(o,'os/?v=punktid')
check('background: the waiting Ava at Kolde went out from an OS page',c==200 and not bad(h) and site()['pz']['47']['is_temporarily_closed'] is False,site()['pz']['47'])
r=subprocess.run(['php',WEB+'/tools/os-feed.php'],capture_output=True,text=True,timeout=60)
check('tools/os-feed.php still runs (cron)',r.returncode==0 and 'Fatal' not in r.stdout+r.stderr,r.stdout+r.stderr)

# 8. Muudatused + Lülitid know the new things
c,h,_=req(o,'os/?v=pitseeriad&s=lulitid')
check('Lülitid: «OS saadab ise» column, Muudatused: Otsas kodulehel: Jalapeño','OS saadab ise' in h and 'Otsas kodulehel: Jalapeño' in h,c)
c,h,_=req(o,'os/?v=kohad&open=65')
check('pizzeria settings: «OS saadab ise» switch under Kodulehele','OS saadab ise' in h and not bad(h))
priv=''.join(open(f,errors='ignore').read() for f in glob.glob(PD+'/os-remote-*.json')+glob.glob(PD+'/official-dryrun-*.jsonl'))
check('no site login in our command / journal files','tok-' not in priv)
os.remove(SITE)
print('%d/%d passed'%(sum(res),len(res)))
sys.exit(0 if all(res) else 1)
