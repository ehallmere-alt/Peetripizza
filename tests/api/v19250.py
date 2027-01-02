# 19.25: Robinsoni OS → Bränd and Retseptid: a Juhataja confirms, the owner sees who did (per pizzeria); the owner writes recipes.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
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
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>80,'name'=>'Tartu']];")
F=PD+'/os-confirm-v19250.json'
c,html=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Jaan','password':'juhataja-jaan-1','mgr_ids':['47']})
def box(html):
    return re.split(r'</section>|</details>',html.split('id="kinnitus"')[1])[0] if 'id="kinnitus"' in html else ''
def line(b,name):
    m=re.search(r'<li class="(\w+)">(?:<img[^>]*>)?<b>'+re.escape(name)+r'</b>(.*?)</li>',b);return (m.group(1),m.group(2)) if m else ('','')
c,html=req(o,'os/?v=brand');b=box(html)
check('owner: Bränd opens with Kinnitused 0 / 3',c==200 and 'Fatal' not in html and 'Warning' not in html and '0 / 3 pitseeriat' in b,b[:300])
check('owner: Kose and Kolde wait, Tartu has no Juhataja',line(b,'Kose')[0]=='wait' and line(b,'Kolde Selver')[0]=='wait' and line(b,'Tartu')[0]=='none' and 'Juhatajat pole' in b,b[:600])
check('owner: no confirm button for the owner','Olen tutvunud ja kinnitan' not in html,'')
check('brand book still there, CSS linked','class="bb99"' in html and 'os-brand-v19250.css' in html,'')
check('owner box after the brand book (21.0.83)',-1<html.find('class="bb99"')<html.find('id="kinnitus"'),'')
m={};c,html=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-mari-1'})
c,html=req(m,'os/?v=brand');b=box(html)
check('Juhataja: button under the brand book',c==200 and 'Olen tutvunud ja kinnitan' in b and 'name="action" value="bb-ok"' in b and html.find('class="bb99"')<html.find('id="kinnitus"'),b[:300])
check('Juhataja: no owner list','pitseeriat</span>' not in html and 'Ootab kinnitust' not in html,'')
c,_=req(m,'os/',{'csrf':'vale','action':'bb-ok'})
check('wrong csrf: nothing stored',not os.path.exists(F),'file')
c,_=req(m,'os/',{'csrf':csrf(html),'action':'bb-ok'})
check('confirm: 303 back to Bränd',c==303,c)
j=json.load(open(F));j={'rows':j['docs']['brand']}
check('stored: one line, Mari, pizzeria 65, version, time',len(j['rows'])==1 and list(j['rows'].values())[0]['name']=='Mari' and list(j['rows'].values())[0]['ids']==[65] and len(list(j['rows'].values())[0]['v'])==10 and list(j['rows'].values())[0]['at']>0,j)
raw=open(F).read()
check('stored: no password, no session',all(x not in raw for x in ['juhataja','csrf','PEETRI','hash']),raw)
c,html=req(m,'os/?v=brand');b=box(html)
check('Juhataja: «Kinnitatud · Mari · date» instead of the button','<b>Kinnitatud</b>' in b and 'Mari · ' in b and 'Olen tutvunud' not in b,b[:300])
c,_=req(m,'os/',{'csrf':csrf(html),'action':'mgr-add','name':'X','password':'xxxxxxxxxx','mgr_ids':['65']})
c,html2=req(o,'os/?v=pitseeriad')
check('a Juhataja still cannot change anything else','>X<' not in html2 and 'X · ' not in html2,c)
c,html=req(o,'os/?v=brand');b=box(html)
check('owner: 1 / 3, Kose confirmed by Mari',('1 / 3 pitseeriat' in b) and line(b,'Kose')[0]=='ok' and 'Mari · ' in line(b,'Kose')[1] and line(b,'Kolde Selver')[0]=='wait',b[:600])
k=list(j['rows'].keys())[0];j['rows'][k]['v']='0000000000';json.dump({'docs':{'brand':j['rows']}},open(F,'w'))
c,html=req(m,'os/?v=brand');b=box(html)
check('brand book changed: Juhataja asked again','Brand book on muutunud' in b and 'Olen tutvunud ja kinnitan' in b,b[:300])
c,html=req(o,'os/?v=brand');b=box(html)
check('brand book changed: owner sees Kose waiting again','0 / 3' in b and line(b,'Kose')[0]=='wait',b[:300])
c,html=req(m,'os/?v=punktid')
check('Juhataja: other pages unchanged',c==200 and 'Fatal' not in html and 'id="kinnitus"' not in html,c)

# ---------- Retseptid ----------
R=PD+'/recipes-v19250.json'
def mreq(jar,path,fields,files):
    b='----pp'+str(time.time()).replace('.','');body=b''
    for k,v in fields:
        body+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v)).encode()
    for k,(fn,data,ct) in files.items():
        body+=('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\nContent-Type: %s\r\n\r\n'%(b,k,fn,ct)).encode()+data+b'\r\n'
    body+=('--%s--\r\n'%b).encode()
    r=urllib.request.Request(BASE+path,data=body,method='POST',headers={'Cookie':jar['c'],'Content-Type':'multipart/form-data; boundary='+b})
    try:resp=op.open(r);return resp.status,resp.headers.get('Location',''),resp.read().decode()
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location',''),e.read().decode()
def loc(jar,path,data):
    h={'Cookie':jar['c'],'Content-Type':'application/x-www-form-urlencoded'}
    r=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data,doseq=True).encode(),method='POST',headers=h)
    try:resp=op.open(r);return resp.status,resp.headers.get('Location','')
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location','')
png=subprocess.run(['php','-r','$i=imagecreatetruecolor(1800,1200);imagefill($i,0,0,imagecolorallocate($i,200,40,40));ob_start();imagepng($i);echo ob_get_clean();'],capture_output=True,check=True).stdout
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date().isoformat()
json.dump({'days':{today:{'n':8,'m':9000,'z':{'Pepperoni':5,'Kana Pesto':2,'Coca-Cola 0,5l':3}}}},open(PD+'/analytics-days-65.json','w'))
c,html=req(o,'os/?v=retseptid')
check('Retseptid: own sub-tab of Menüü lit (v20.30), empty list, add form, no Kinnitused yet',c==200 and 'Fatal' not in html and 'Warning' not in html and re.search(r'<a href="\?v=retseptid" aria-current="page"><svg.*?</svg><span>Retseptid<',html) and 'Retsepte veel pole' in html and 'value="rc-add"' in html and 'id="kinnitus"' not in html,html[:300])
dl=html.split('<datalist id="rc251-sug">')[1].split('</datalist>')[0] if '<datalist id="rc251-sug">' in html else ''
check('Lisa: names of sold pizzas offered, drinks not','value="Pepperoni"' in dl and 'value="Kana Pesto"' in dl and 'Coca' not in dl,dl)
t=csrf(html)
c,l=loc(o,'os/',{'csrf':'vale','action':'rc-add','name':'X'})
check('wrong csrf: no recipe',not os.path.exists(R),'')
c,l=loc(o,'os/',{'csrf':t,'action':'rc-add','name':'Pepperoni'})
m1=re.search(r'v=retsept&r=([a-f0-9]{8})&muuda=1',l);rid=m1.group(1) if m1 else ''
check('Lisa → 303 to the edit form',c==303 and rid!='',l)
c,html=req(o,'os/?v=retsept&r='+rid+'&muuda=1')
check('edit form: 8 ingredient rows × 6 sizes, file input, delete with checkbox',html.count('name="ing[')==8 and html.count('name="g[0][')==6 and 'type="file" name="photo"' in html and 'name="sure"' in html and 'enctype="multipart/form-data"' in html,html[:200])
f=[('csrf',t),('action','rc-save'),('r',rid),('name','Pepperoni'),('brand','peetri'),
   ('ing[0]','Mozzarella'),('g[0][0]','120'),('g[0][1]','160'),('ing[1]','Pepperoni'),('g[1][0]','40'),('g[1][1]','60'),('ing[2]',''),('g[2][0]','99'),
   ('bake','300 °C · 4 min'),('steps','1. Venita tainas 30 cm\n\nKaste: 1 kulp\n')]
c,l,_=mreq(o,'os/',f,{'photo':('pilt.png',png,'image/png')})
check('save → back to the recipe, no error',c==303 and l.endswith('v=retsept&r='+rid),l)
j=json.load(open(R))['list'][rid]
check('stored: 2 rows (empty name dropped), steps without numbers, brand, oven, photo hash',[x['i'] for x in j['rows']]==['Mozzarella','Pepperoni'] and j['steps']==['Venita tainas 30 cm','Kaste: 1 kulp'] and j['brand']=='peetri' and j['bake']=='300 °C · 4 min' and re.match(r'^[a-f0-9]{10}$',j['photo']),j)
img=PD+'/recipes-v19250/'+rid+'.jpg'
check('photo re-encoded to JPEG, max 1400 px',os.path.exists(img) and open(img,'rb').read(2)==b'\xff\xd8' and subprocess.run(['php','-r','echo getimagesize($argv[1])[0];',img],capture_output=True).stdout==b'1400','')
c,html=req(o,'os/?v=retsept&r='+rid)
card=html.split('class="rc251-card"')[1].split('</article>')[0] if 'class="rc251-card"' in html else ''
check('card: only the sizes in use (VÕ, SÕ), grams, oven, 2 steps, photo, Muuda + Prindi','<th>VÕ</th><th>SÕ</th></tr>' in card and '<th>VP</th>' not in card and '<td>120<i class="gu11"> g</i></td>' in card and '300 °C · 4 min' in card and card.count('<li>')==2 and '?v=rc-img&amp;r='+rid in card and '>Muuda<' in card and 'data-bb99-print' in card,card[:600])
r=urllib.request.Request(BASE+'os/?v=rc-img&r='+rid,headers={'Cookie':o['c']});resp=op.open(r);data=resp.read()
check('photo served to the owner as JPEG',resp.headers.get('Content-Type')=='image/jpeg' and data[:2]==b'\xff\xd8','')
c,txt=req({},'os/?v=rc-img&r='+rid)
check('photo not served without login','Parool' in txt and 'JFIF' not in txt,c)
c,l,_=mreq(o,'os/',[('csrf',t),('action','rc-save'),('r',rid),('name','Pepperoni'),('brand','peetri'),('ing[0]','Mozzarella'),('g[0][0]','120'),('g[0][1]','160'),('ing[1]','Pepperoni'),('g[1][0]','40'),('g[1][1]','60'),('bake','300 °C · 4 min'),('steps','Venita tainas 30 cm\nKaste: 1 kulp')],{'photo':('x.png',b'not an image','image/png')})
j2=json.load(open(R))['list'][rid]
check('bad photo: error shown, old photo kept','err=rcphoto' in l and j2['photo']==j['photo'] and os.path.exists(img),l)
c,html=req(o,'os/?v=retsept&r='+rid+'&muuda=1&err=rcphoto')
check('bad photo message on the form','Foto ei salvestunud' in html,'')
c,l=loc(o,'os/',{'csrf':t,'action':'rc-add','name':'Pappa Diavola'});pid=re.search(r'r=([a-f0-9]{8})',l).group(1)
c,l,_=mreq(o,'os/',[('csrf',t),('action','rc-save'),('r',pid),('name','Pappa Diavola'),('brand','pappa'),('ing[0]','Salaami'),('g[0][0]','50')],{})
c,html=req(o,'os/?v=retseptid');hpa=req(o,'os/?v=retseptid&b=pappa')[1] # v20.5: one brand at a time
check('list: 2 recipes, owner sees Kinnitused (closed) 0 / 3, print copies inside',html.count('<li><a href="?v=retsept&amp;r=')+hpa.count('Pappa Diavola</b>')==2 and '<details class="bb250 owner" id="kinnitus">' in html and '0 / 3 pitseeriat' in html and html.count('class="rc251-card"')==1 and hpa.count('class="rc251-card"')==1,'')
# Juhataja (Kose = Peetri)
c,html=req(m,'os/?v=retseptid')
check('Juhataja: sees only Peetri + common recipes, no add form, confirm button',c==200 and 'Pepperoni' in html and 'Pappa Diavola' not in html and 'value="rc-add"' not in html and 'value="rc-ok"' in html and 'pitseeriat</span>' not in html,'')
c,html=req(m,'os/?v=retsept&r='+pid)
check('Juhataja: a Pappa recipe by link → the list, not the card','Pappa Diavola' not in html and 'class="rc251-grid"' in html,'')
c,html=req(m,'os/?v=retsept&r='+rid)
check('Juhataja: recipe without «Muuda», with Prindi','>Muuda<' not in html and 'data-bb99-print' in html and 'muuda=1' not in html,'')
n0=len(json.load(open(R))['list'])
c,l=loc(m,'os/',{'csrf':csrf(html),'action':'rc-add','name':'Häkk'})
c,l2=loc(m,'os/',{'csrf':csrf(html),'action':'rc-del','r':rid,'sure':'1'})
check('Juhataja cannot add or delete recipes',len(json.load(open(R))['list'])==n0,n0)
c,l=loc(m,'os/',{'csrf':csrf(html),'action':'rc-ok'})
check('Juhataja confirms recipes → 303 back',c==303 and 'v=retseptid' in l,l)
c,html=req(m,'os/?v=retseptid')
check('Juhataja: «Kinnitatud» on Retseptid','<b>Kinnitatud</b>' in box(html),box(html)[:200])
c,html=req(o,'os/?v=retseptid');b=box(html)
check('owner: Retseptid 1 / 3, Kose by Mari','1 / 3 pitseeriat' in b and line(b,'Kose')[0]=='ok',b[:400])
c,l,_=mreq(o,'os/',[('csrf',t),('action','rc-save'),('r',rid),('name','Pepperoni'),('brand','peetri'),('ing[0]','Mozzarella'),('g[0][0]','130'),('bake','300 °C · 4 min'),('steps','Venita')],{})
c,html=req(m,'os/?v=retseptid')
check('recipe changed → Juhataja asked again','Retseptid on muutunud' in box(html),box(html)[:200])
c,l=loc(o,'os/',{'csrf':t,'action':'rc-del','r':pid})
check('delete without the checkbox: kept',pid in json.load(open(R))['list'],'')
c,l=loc(o,'os/',{'csrf':t,'action':'rc-del','r':rid,'sure':'1'})
check('delete with the checkbox: gone with its photo',rid not in json.load(open(R))['list'] and not os.path.exists(img),'')
raw=open(R).read()+open(F).read()
check('recipe files keep no secrets',all(x not in raw for x in ['juhataja-','omanik-test','csrf','PEETRI']),'')
if os.path.exists(OWNER):os.remove(OWNER)
if os.path.exists(LOC):os.remove(LOC)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
