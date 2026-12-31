# 19.48: Robinsoni OS «Esitlus partnerile» (owner 18.12 «Го все»): box on the Frantsiis hub, a clean page ?v=esitlus with
# numbers from the daily totals, Meist, Menüü photos, Mida partner saab, Kuidas avada, price and contact; empty texts are hidden;
# the owner edits it, a Juhataja neither sees nor writes it. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,time,datetime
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
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:body=urllib.parse.urlencode(data,doseq=True).encode();h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def clear():
    for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)

names=[(47,'Kolde Selver'),(65,'Kose')]
open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'%s']"%(i,n) for i,n in names)+'];')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
for f in ['frantsiis-esitlus-v19480.json','os-managers-v1894.json','recipes-v19250.json']:
    if os.path.exists(PD+'/'+f):os.remove(PD+'/'+f)
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for i in (47,65):
    days={(today-datetime.timedelta(days=d)).isoformat():{'n':10,'p':15,'m':20000,'mn':10} for d in range(0,40)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%i,'w'))
clear();o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=frantsiis')
check('hub: box for the owner','class="es480-box"' in html and 'href="?v=esitlus"' in html,html[:300])
check('hub: names what is still empty','Täitmata: Investeering ja tasu.' in html,'')
check('hub: css only on frantsiis/esitlus','os-showcase-v19480.css' in html,'')
c,html,_=req(o,'os/?v=esitlus')
check('page opens','class="es480"' in html and 'Ava oma Peetri Pizza' in html,c)
check('page: logo','peetri-pizza-logo.png' in html,'')
check('page: no internal blocks','rdy430' not in html and 'Näidised' not in html and 'kinnitanud' not in html,'')
check('page: official numbers by default','<b>1990</b><span>asutatud</span>' in html and '<b>102</b><span>restorani</span>' in html,re.findall(r'es480-nums.*?</ul>',html)[:1])
check('page: 30-day numbers off by default','tellimust 30 päevaga' not in html,'')
check('page: official Meist, offer, closing words','Eesti esimene ja vanim pitsakett' in html and '<b>Peetri Pizza Akadeemia</b><small>' in html and 'es480-value' in html,'')
check('page: three concepts with logos','Kolm kontseptsiooni' in html and 'class="es480-b-pappa"' in html and 'pappa-logo-v1848.png' in html and 'class="es480-b-go"' in html and '<em>GO</em>' in html and 'class="es480-b-peetri"' in html,'')
check('page: steps draft','<b>Tutvumine</b><small>Kohtume' in html,'')
check('page: empty price hidden, official contact shown','Investeering ja tasu</h3>' not in html and 'mailto:marko@peetripizza.ee' in html and 'href="https://www.frantsiis24.ee"' in html,'')
check('page: no pizzeria names of the OS','Kolde Selver' not in html,'')
check('page: no menu strip without own photos','es480-menu' not in html,'')
check('page: PDF button','data-bb99-print' in html,'')
c,html,_=req(o,'os/?v=esitlus&muuda=1')
check('form opens','name="action" value="es-save"' in html and 'name="about"' in html,'')
c,_,hd=req(o,'os/',{'csrf':csrf(html),'action':'es-save','tag':'Hea pitsa','about':'Rida üks.\n\nRida <b>kaks</b>.','facts':'2015 — asutatud\n7','offer':'A — B\nC','steps':'Üks\nKaks — selgitus',
  'price':'5% käibest','cname':'Robinsoni','cphone':'+372 5 5','cmail':'pole-email','cweb':'','value':'','nums':'1'})
check('save redirects, the wrong e-mail is said',c==303 and 'v=esitlus&muuda=1&err=2' in hd.get('Location',''),hd.get('Location'))
c,html,_=req(o,'os/?v=esitlus&ok=1')
check('saved texts shown, escaped','Hea pitsa' in html and 'Rida &lt;b&gt;kaks&lt;/b&gt;.' in html and '<b>2015</b><span>asutatud</span>' in html and '<b>7</b><span></span>' in html,'')
check('lists split by —','<b>A</b><small>B</small>' in html and '<b>C</b></span>' in html and '<b>Kaks</b><small>Selgitus</small>' in html,'')
check('30-day numbers when ticked (2 × 30 × 10)','<b>600</b><span>tellimust 30 päevaga</span>' in html and '<b>900</b><span>pitsat 30 päevaga</span>' in html,re.findall(r'es480-nums.*?</ul>',html)[:1])
check('average check 20 €','20' in re.search(r'<b>([^<]*)</b><span>keskmine',html).group(1),'')
check('emptied closing words hidden','es480-value' not in html,'')
check('price and contact shown, bad e-mail dropped','Investeering ja tasu</h3>' in html and 'href="tel:+37255"' in html and 'pole-email' not in html,'')
check('saved note','Salvestatud.' in html,'')
check('file is private',oct(os.stat(PD+'/frantsiis-esitlus-v19480.json').st_mode)[-3:]=='600','')
c,_,hd=req(o,'os/',{'csrf':'bad','action':'es-save','tag':'X'})
check('bad csrf changes nothing','Hea pitsa' in open(PD+'/frantsiis-esitlus-v19480.json').read(),'')
# Juhataja
c,h,_=req(o,'os/?v=pitseeriad')
req(o,'os/',{'csrf':csrf(h),'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
clear();m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'})
c,html,_=req(m,'os/?v=frantsiis')
check('Juhataja: no box on the hub','es480-box' not in html,'')
c,html,_=req(m,'os/?v=esitlus')
check('Juhataja: page closed','Seda lehte näeb ainult omanik' in html and 'class="es480"' not in html,'')
req(m,'os/',{'csrf':csrf(html),'action':'es-save','tag':'Mari muutis'})
check('Juhataja cannot save','Mari muutis' not in open(PD+'/frantsiis-esitlus-v19480.json').read(),'')
print('%d/%d'%(sum(res),len(res)))
raise SystemExit(0 if all(res) else 1)
