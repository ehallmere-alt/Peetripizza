# 18.46: Omaniku keskus (omanik.php). Mock upstream only (run after tests/api/setup.sh).
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
AUTH=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v) # 18.94: Robinsoni OS has its own session cookie PEETRI_OS
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
if os.path.exists(AUTH):os.remove(AUTH)
for f in glob.glob(PD+'/owner-locations-v1847.json'):os.remove(f)
jar={}
c,html,_=req(jar,'os/')
check('no owner password yet -> says how to set it, no data',c==200 and 'omanik-seadista.php' in html and 'Punktid' not in html,c)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',AUTH],check=True)
c,html,_=req(jar,'os/')
check('owner page asks for the password',c==200 and 'name="password"' in html and 'Nädala aruanne' not in html,c)
c,html,_=req(jar,'os/',{'csrf':csrf(html),'action':'owner-login','password':'wrong'})
check('wrong owner password refused',c==200 and 'Vale parool' in html,c)
c,html,_=req(jar,'os/',{'csrf':'bad','action':'owner-login','password':'omanik-test-123'})
check('owner login without CSRF refused',c==200 and 'Vigane päring' in html,c)
c,html,_=req(jar,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
check('right owner password -> 303',c==303,c)
for v in ['punktid','kodulehel','aruanne','pitseeriad']:
    c,html,_=req(jar,'os/?v='+v)
    check('owner tab '+v+' opens',c==200 and 'aria-current="page"' in html and 'Fatal' not in html and 'Warning' not in html,(c,html[:300]))
c,html,_=req(jar,'os/?v=punktid')
# the random csrf (64 hex) can hold "5555" by itself: only the token is taken out, the rest of the page is checked
bare=re.sub(r'(name="csrf" value=")[0-9a-f]{64}"',r'\1"',html)
check('owner page shows no customer data',not re.search(r'Mari|Maasikas|5555|@',bare),re.findall(r'.{30}(?:Mari|Maasikas|5555|@).{30}',bare))
# 2. add / rename / hide
c,html,_=req(jar,'os/?v=pitseeriad');t=csrf(html)
c,_,_=req(jar,'os/',{'csrf':t,'action':'add','id':'47'})
c,html,_=req({}, '')
check('added pizzeria is configured on the login screen',re.search(r'value="47" required checked',html) or re.search(r'value="47"',html),html[:200])
ov=json.load(open(PD+'/owner-locations-v1847.json'))
check('owner list saved in private_data',47 in ov['added'],ov)
c,_,_=req(jar,'os/',{'csrf':t,'action':'rename','id':'47','name':'Kolde Selver'})
c,html,_=req({},'')
check('renamed pizzeria shows the new name on login',re.search(r'Kolde Selver',html),'')
c,_,_=req(jar,'os/',{'csrf':'bad','action':'hide','id':'65'})
c,html,_=req({},'')
check('hide without CSRF does nothing',re.search(r'value="65"',html),'')
c,_,_=req(jar,'os/',{'csrf':t,'action':'hide','id':'65'})
j={};c,html,_=req(j,'')
check('hidden pizzeria gone from the login list',not re.search(r'value="65"',html),'')
c,html,_=req(j,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
check('hidden pizzeria can not log in',c==200 and 'Vali seadistatud pitseeria' in html,c)
c,_,_=req(jar,'os/',{'csrf':t,'action':'show','id':'65'})
c,html,_=req({},'')
check('"Näita jälle" brings it back',re.search(r'value="65"',html),'')
# 18.48: brand per pizzeria (Peetri default, Pappa stored)
c,_,_=req(jar,'os/',{'csrf':t,'action':'brand','id':'47','brand':'pappa'})
ov=json.load(open(PD+'/owner-locations-v1847.json'))
check('Pappa Pizza brand saved',ov.get('brands',{}).get('47')=='pappa',ov)
c,html,_=req({},'pappa/') # 21.0.7: the common page lists only Peetri points
check('login tile of a Pappa point has its logo',re.search(r'data-brand="pappa"',html) and 'pappa-logo-96-v1848.png' in html,'')
c,_,_=req(jar,'os/',{'csrf':t,'action':'brand','id':'47','brand':'nonsense'})
ov=json.load(open(PD+'/owner-locations-v1847.json'))
check('unknown brand ignored',ov.get('brands',{}).get('47')=='pappa',ov)
c,_,_=req(jar,'os/',{'csrf':t,'action':'brand','id':'47','brand':'peetri'})
ov=json.load(open(PD+'/owner-locations-v1847.json'))
check('back to Peetri: no Pappa (19.4.1 keeps «peetri» = owner chose it)',ov.get('brands',{}).get('47','peetri')=='peetri',ov)
# 18.47: the message after a change comes from a fixed list, free text in the address is not shown
c,html,_=req(jar,'os/?v=pitseeriad&ok='+urllib.parse.quote('Helista kohe 5555 5555'))
check('free text in ?ok= is not shown',c==200 and 'Helista kohe' not in html,c)
c,html,_=req(jar,'os/?v=pitseeriad&ok=hide')
check('known ?ok= code shows its fixed message',c==200 and 'Peidetud sisselogimise nimekirjast.' in html,c)
# 18.47: juhend shows the pizza labels in every language
for lg,word in (('et','väike õhuke'),('ru','маленькая тонкая'),('en','small thin')):
    c,html,_=req({},'juhend.php?lang='+lg)
    check('juhend '+lg+': pizza labels (VÕ … GLUTEENIVABA)',c==200 and word in html and 'Gluteeni&shy;vaba' in html and 'Pere P' in html and 'JUUSTUÄÄR' in html and '− sibul' in html and 'Fit Lap Kanaga' in html,c)
# 18.49: owner phone remembered 30 days; Pappa juhend
c,html,_=req({},'juhend.php?brand=pappa')
check('Pappa juhend: Pappa logo, no Peetri pizza names',c==200 and 'pappa-logo-96-v1848.png' in html and 'Fit Lap Kanaga' not in html and 'Mafioso' not in html,c)
c,html,_=req({},'juhend.php')
check('Peetri juhend unchanged',c==200 and 'Fit Lap Kanaga' in html and 'pappa-logo' not in html,c)
# 19.14: juhend follows the kitchen of 19.12 (19.82: the dot next to the clock instead of OFFLINE / LIVE, «Gluteeni-vaba» in two lines) (every language, Pappa without «Peetri panel»)
for lg in ('et','ru','en'):
    c,html,_=req({},'juhend.php?lang='+lg)
    check('juhend '+lg+': 19.14 sections',c==200 and all(w in html for w in ('pp19820-dot','Kodulehel KINNI','ETTETELLIMUS','Keeldu tellimusest','Tšekk ootab','Prindi uuesti','RULL','TASKU','PASTA','Kullerile antud','abi.php?lang='+lg,'juhend-v19140.css')) and 'DEMO' not in html,c)
c,html,_=req({},'juhend.php?brand=pappa&lang=et')
check('Pappa juhend: no «Peetri paneel»',c==200 and 'Peetri paneel' not in html and 'ametlikku paneeli' in html,c)
# 20.23: both pages use the words the kitchen really shows; Pappa help page without «Peetri panel»
APP_JS=lambda f:open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'../../app/peetripizza',f),encoding='utf-8').read()
SHOWN={'Heli on vaigistatud':'assets/ops-v174.js','Lülita heli sisse':'assets/ops-v174.js','Sessioon aegus':'assets/ops-v174.js','Proovi heli':'assets/ui-v1828.js','Tšekk ootab':'assets/print-wait-v19100.js','Prindi uuesti':'assets/print-wait-v19100.js','Köögi printer ei vasta':'assets/printer-bar-v18470.js','Tellimusi ei uuendata':'assets/peetri-v164.js','EI SALVESTUNUD':'assets/live-status-v155.js','Ühendus katkes':'assets/live-status-v155.js','Peetri kodulehele ei läinud':'assets/launch-v1833.js','Wolt ei andnud kullerit':'assets/launch-v1833.js','✓ Saadetud':'assets/dough-send-v1843.js','QR pildilt':'assets/boonused-v1843.js','Kodulehel KINNI':'assets/site-v1884.js','Päris tellimused (LIVE)':'assets/dot-v19640.js','Uus versioon':'assets/ops-v1716.js','Jäta see seade meelde':'index.php','Kellele helistada':'settings-pro-v1795.php'}
for lg in ('et','ru','en'):
    c,html,_=req({},'abi.php?lang='+lg)
    miss=[w for w in SHOWN if w not in html]
    check('abi '+lg+': eight cards, screen words',c==200 and html.count('class="step"')==8 and not miss and 'Võta vastu' not in html and 'Testi heli' not in html,miss)
gone=[w for w,f in SHOWN.items() if w not in APP_JS(f)]
check('abi: every quoted word is still on the kitchen screen',not gone,gone)
c,html,_=req({},'juhend.php?lang=et')
check('juhend: ALLERGIA, Pool ja pool, Tühista valmis, dough really sent',c==200 and all(w in html for w in ('⚠ ALLERGIA','Pool ja pool','↶ Tühista valmis','✓ Saadetud','EI SALVESTUNUD','+ Lisa lõigud')) and 'Aktiveeri heli' not in html,c)
for lg,bad in (('et','Peetri paneel'),('ru','панел[а-я]* Peetri'),('en','Peetri panel')):
    for pg in ('abi','juhend'):
        c,html,_=req({},pg+'.php?brand=pappa&lang='+lg)
        check('Pappa '+pg+' '+lg+': own logo, no Peetri panel',c==200 and not re.search(bad,html) and 'pappa-logo-96-v1848.png' in html and 'brand=pappa' in html,c)
        if pg=='juhend': check('Pappa juhend '+lg+': new order frame and buttons are red (20.19)',not re.search('Roheline = uus|rohelist nuppu|Зелёная = новый|зелёную кнопку|Green = new|green button',html) and re.search('Punane = uus|Красная = новый|Red = new',html),c)
        check(pg+' '+lg+': lost connection explained','Ühendus katkes' in html,c)
# 18.71: add many pizzerias at once from the Peetri list, brand per row
import time as _t
json.dump({'at':int(_t.time()),'items':[{'id':47,'name':'Kolde','region':'Tallinn'},{'id':9201,'name':'Peetri Test A','region':'Tartu'},{'id':9202,'name':'Pappa Test B','region':'Tallinn'},{'id':9203,'name':'Peetri Test C','region':'Pärnu'}]},open(PD+'/pizzeria-list.json','w'))
c,html,_=req(jar,'os/?v=uus');t=csrf(html)
free=re.findall(r'name="ids\[\]" value="(\d+)"',html)
check('18.71 «Lisa mitu korraga» (v20.99.9: in Uus pitseeria) lists the Peetri pizzerias with checkboxes',c==200 and len(free)>=2 and 'Vali kõik' in html,len(free))
if len(free)>=2:
    a,b=free[0],free[1]
    c,_,hd=req(jar,'os/',[('csrf',t),('action','add-many'),('ids[]',a),('ids[]',b),('ids[]','999999'),('brand['+a+']','peetri'),('brand['+b+']','pappa')])
    ov=json.load(open(PD+'/owner-locations-v1847.json'))
    check('18.71 add-many saves the picked ones, brand per row, ignores unknown ids',c==303 and int(a) in ov['added'] and int(b) in ov['added'] and 999999 not in ov['added'] and ov['brands'].get(b)=='pappa' and ov['brands'].get(a,'peetri')=='peetri',ov)
    c,_,_=req(jar,'os/',[('csrf','bad'),('action','add-many'),('ids[]',free[2] if len(free)>2 else a)])
    ov2=json.load(open(PD+'/owner-locations-v1847.json'))
    check('18.71 add-many without CSRF does nothing',ov2['added']==ov['added'],ov2)
    check('v20.99.9: back to Uus pitseeria','?v=uus&ok=many#lisa' in str(hd),str(hd))
    c,html,_=req(jar,'os/?v=uus')
    check('18.71 added ones leave the list',f'name="ids[]" value="{a}"' not in html and c==200,c)
# 18.71 «Все»: copy switches (never Wolt), month goal, Täna sections
c,html,_=req(jar,'os/?v=kohad');t=csrf(html) # 19.7: each pizzeria's settings live in Pitseeriad
ids=re.findall(r'<details class="b70 set70[^"]*" id="s70(\d+)"',html)
check('18.71 Pitseeriad has «Kopeeri need lülitid teistele», 18.79 no «Kuu eesmärk»',c==200 and 'Kopeeri need lülitid teistele' in html and 'name="goal"' not in html and 'eesmärk' not in html and len(ids)>=2,len(ids))
if len(ids)>=2:
    src,dst=ids[0],ids[1]
    json.dump({'status':True,'wait':True,'dough':False,'bonus':True,'wolt':True},open(PD+'/official-switch-v1843-'+src+'.json','w'))
    if os.path.exists(PD+'/official-switch-v1843-'+dst+'.json'):os.remove(PD+'/official-switch-v1843-'+dst+'.json')
    c,_,_=req(jar,'os/',{'csrf':t,'action':'copy-switches','id':src})
    d=json.load(open(PD+'/official-switch-v1843-'+dst+'.json'))
    check('18.71 copy-switches copies status/wait/bonus, never Wolt kuller',c==303 and d.get('status') is True and d.get('wait') is True and d.get('bonus') is True and not d.get('wolt'),d)
    # 18.79 owner: month goal removed. A saved goal is not shown and the old action saves nothing.
    json.dump({'g':{src:1500000}},open(PD+'/owner-goals-v1871.json','w'))
    c,_,_=req(jar,'os/',{'csrf':t,'action':'goal','id':src,'goal':'20 000'})
    check('18.79 old goal action saves nothing',json.load(open(PD+'/owner-goals-v1871.json'))['g'].get(src)==1500000,c)
    c,html,_=req(jar,'os/?v=punktid')
    check('18.71 Täna has Tainas, 18.79 no Kuu eesmärk, 18.92 no Eile line / tablet alert',c==200 and 'class="eile71"' not in html and 'alert92' not in html and 'Kuu eesmärk' not in html and ('Tainas' in html or 't67-kohad' in html) and 'Warning' not in html,c)
    for f in [PD+'/owner-goals-v1871.json',PD+'/official-switch-v1843-'+src+'.json',PD+'/official-switch-v1843-'+dst+'.json']:
        if os.path.exists(f):os.remove(f)
# lock
c,_,_=req(jar,'os/',{'csrf':t,'action':'owner-logout'})
c,html,_=req(jar,'os/?v=aruanne')
check('Lukusta -> password again',c==200 and 'name="password"' in html and 'Pitsasid' not in html,c)
os.remove(AUTH);os.remove(PD+'/owner-locations-v1847.json')
if os.path.exists(PD+'/pizzeria-list.json'):os.remove(PD+'/pizzeria-list.json')
print(f'\n{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
