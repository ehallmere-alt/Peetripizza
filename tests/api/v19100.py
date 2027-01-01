# 19.10: Robinsoni OS → Pitseeriad «Muudatused» (who changed what) and «Lülitid kõrvuti» (mock peetripizza.ee only).
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json

def os_css(html,name):  # 19.65: always-on OS stylesheets live in os-base-*-v19650.css (tools/os-css-bundle.py)
    import pathlib
    if name in html: return True
    a=pathlib.Path(__file__).resolve().parents[2]/'app/peetripizza/assets'
    return any(b in html and ('/* == '+name+' == */') in (a/b).read_text(encoding='utf-8') for b in ('os-base-a-v19650.css','os-base-b-v19650.css'))

BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';LOG=PD+'/os-log-v19100.json'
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
def rows():
    try:return json.load(open(LOG)).get('rows',[])
    except Exception:return []
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
for f in [LOG]+glob.glob(PD+'/official-switch-v1843-65.json'):
    if os.path.exists(f):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');c,_,_=req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=pitseeriad');t=csrf(html)
# v19.74 (3): the two tables moved from Pitseeriad to Seaded → Lülitid (open inside their own section)
check('Seaded → Lülitid has «Lülitid kõrvuti» and «Muudatused»',c==200 and '<details class="lt19100" id="lulitid" open>' in html and '<details class="mu19100" id="muudatused" open>' in html and 'id="lulitid74"' in html,c)
check('empty journal says so','30 päeva jooksul muudatusi pole.' in html,'empty')
check('switch table: pizzeria 65 row links to its settings, all off',re.search(r'<a href="\?v=kohad&amp;open=65#s7065">',html) and 'class="y19100"' not in html.split('id="lulitid"')[1].split('</table>')[0],'row')
check('own css loaded',os_css(html,'os-v19100.css'),'css')
# switch from the OS
sw=lambda what,on:req(o,'os/',{'csrf':t,'action':'switch','id':'65','what':what,'on':on,'back':'kohad'})
sw('status','1')
r=rows()
check('OS switch is logged as the owner\'s',len(r)==1 and r[0]['id']==65 and r[0]['w']=='sw:status' and r[0]['b']=='1' and r[0]['by']=='omanik',r)
sw('status','1')
check('same value again adds nothing',len(rows())==1,rows())
# OS KINNI and Ooteaeg
req(o,'os/',{'csrf':t,'action':'r70','id':'65','what':'close60'})
req(o,'os/',{'csrf':t,'action':'r70','id':'65','what':'wait','m':'40'})
req(o,'os/',{'csrf':t,'action':'r70','id':'65','what':'wait','m':'25'}) # not allowed, not logged
r=rows()
check('KINNI 1 tund and Ooteaeg 40 logged, a refused value not',[(x['w'],x['b']) for x in r[1:]]==[('close','60'),('wait','40')],r)
# brand and name
req(o,'os/',{'csrf':t,'action':'brand','id':'65','brand':'pappa','back':'kohad'})
req(o,'os/',{'csrf':t,'action':'rename','id':'65','name':'Kose  keskus','back':'kohad'})
r=rows()
check('brand and name logged',[(x['w'],x['b']) for x in r[3:]]==[('brand','pappa'),('name','Kose keskus')],r)
req(o,'os/',{'csrf':t,'action':'rename','id':'65','name':'','back':'kohad'})
req(o,'os/',{'csrf':t,'action':'brand','id':'65','brand':'peetri','back':'kohad'})
# kitchen switch: logged as köök
k={};c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,html,_=req(k,'dashboard.php');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html).group(1)
c,txt,_=req(k,'api/official-wait-switch-v1852.php',{'what':'wait','on':True},form=False,headers={'X-CSRF-Token':tok})
r=rows()
check('kitchen switch is logged as köök',c==200 and r[-1]['w']=='sw:wait' and r[-1]['by']=='köök',(c,txt,r[-1:]))
# page shows it all
c,html,_=req(o,'os/?v=pitseeriad')
mu=html.split('id="muudatused"')[1].split('</details>')[0]
check('Muudatused shows the lines, newest first','Ooteaeg kodulehele: sees' in mu and mu.index('Ooteaeg kodulehele: sees')<mu.index('Tellimused kodulehele: sees') and 'Pane kinni 1 tund' in mu and 'Ooteaeg 40 min' in mu and 'Bränd: Pappa Pizza' in mu,mu[:400])
check('who: köök and omanik','<small>köök</small>' in mu and '<small>omanik</small>' in mu,'who')
tb=html.split('id="lulitid"')[1].split('</table>')[0]
check('switch table shows the two switches on',tb.count('class="y19100"')==2,tb.count('class="y19100"'))
c,html,_=req(o,'os/?v=kohad&open=65')
own=html.split('id="s7065"')[1].split('</details>\n    <?php')[0] if 'id="s7065"' in html else ''
check('the pizzeria\'s own Seaded has its Muudatused','<div class="mu19100 own"><h4>Muudatused</h4>' in own,'own')
raw=open(LOG).read()
check('journal keeps no secrets',all(s not in raw for s in ['right-pass','omanik-test-123','csrf','session']),raw[:200])
# a Juhataja does not see it
c,_,_=req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-123','mgr_ids':['65']})
r=rows();check('Juhataja added is logged by name, not password',r[-1]['w']=='mgr-add' and r[-1]['b']=='Mari' and 'juhataja-123' not in open(LOG).read(),r[-1])
m={};c,html,_=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-123'})
c,html,_=req(m,'os/?v=kohad')
check('a Juhataja sees neither table nor journal',c==200 and 'id="lulitid"' not in html and 'id="muudatused"' not in html,c)
# 6 → 19.19: Seaded = one menu of sections with icons, one section per anchor; the section with the answer opens after a save
c,html,_=req(o,'os/?v=pitseeriad')
secs=re.findall(r'<section class="panel wide[^"]*st19-sec[^"]*" id="([a-z]+)">',html)
check('Seaded has its sections (19.29: SMS kliendile always; 19.71: Andmed; 19.96: kiri, google), none open by default',secs==['koogile','kontaktid','juhatajad','sms','seadmed','kiri','google','andmed'] and not re.search(r'st19-sec[^"]* on"',html) and 'data-open=""' in html,secs)
check('old anchors still there (redirects use them)',all('id="'+x+'"' in html for x in ['koogile','kontaktid','juhatajad','seadmed']),'anchors')
nav=html.split('<nav class="st19-nav"')[1].split('</nav>')[0] if '<nav class="st19-nav"' in html else ''
check('menu: a line with an icon for every section + Raske olukord (20.61), Kui midagi ei tööta, Kõik lehed, Lukusta (v20.60)',nav.count('data-st19=')==9 and nav.count('<svg class="i19"')==13 and nav.count('class="gr68"')==4 and 'href="?v=raske"' in nav and 'data-st19="lulitid"' in nav and 'href="?v=video"' not in nav and 'href="?v=veel"' in nav and 'href="../abi.php"' in nav,nav[:300])
c,html,_=req(o,'os/?v=pitseeriad&ok=contacts')
check('after saving contacts Kontaktid is open','data-open="kontaktid"' in html and 'st19-sec on" id="kontaktid"' in html and 'st19-sec on" id="lisa"' not in html,'open')
c,html,_=req(o,'os/?v=pitseeriad&ok=forgot')
check('after «Unusta» Seadmed is open','data-open="seadmed"' in html,'open')
c,html,_=req(o,'os/?v=video')
check('the video page has «‹ Postitused» (v20.60)','<p class="st19-backlink"><a class="bk98" href="?v=kampaaniad&amp;osa=reklaam">' in html and 'os-v19190.css?v=19.20.0' in html,'video')
print('ok' if all(res) else 'FAILED',sum(res),'/',len(res))
sys.exit(0 if all(res) else 1)
