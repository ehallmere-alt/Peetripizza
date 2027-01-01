# 19.29: SMS kliendile — «kinnitatud» SMS with a short status link (t.php), «valmis» SMS, kitchen mark «✓ SMS»,
# Robinsoni OS section always shown with this month's count. Mock site + mock Messente only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';SMS=A+'/sms-v19290.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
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
def php(code):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="www.crestudio.ee";require $argv[1];require $argv[2];require $argv[3];'+code,
        WEB+'/auth/official-v1843.php',WEB+'/auth/notify-v1875.php',WEB+'/api/tracking-store.php'],capture_output=True,text=True,cwd=WEB)
    return p.stdout+p.stderr
def sms():
    try:return json.load(open(SMS))
    except Exception:return []
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
if os.path.exists(SMS):os.remove(SMS)
# Messente → the mock router (the copy only; the app keeps api.messente.com)
nf=WEB+'/auth/notify-v1875.php';s=open(nf).read()
check('app talks to Messente over https','https://api.messente.com/v1/omnimessage' in s,'')
open(nf,'w').write(s.replace('https://api.messente.com','http://127.0.0.1:8098'))

# 20.35: public contacts of the pizzeria from the 6 h cache
json.dump({'at':int(__import__('time').time()),'rows':{'65':{'address':'Jõe tänav 1b, Kose, Harju maakond, Estonia','phone':'+37255512345'}}},open(PD+'/owner-video-v1883.json','w'))
LIVE='live-'+'a1b2c3d4e5f6a7b8c9d0e1f2';LIVE2='live-'+'ffffffffffffffffffffffff'
ORDER={'order_number':'261217-5','serving':'takeaway','customer_phone':'5123 4567','secure_id':'s-1','customer_name':'Mari Maasikas'}
KULLER={'order_number':'261217-6','serving':'delivery','customer_phone':'5123 4567','secure_id':'s-2','estimated_delivery_minutes':25}
out=php('pp1843_set_switch(65,"notify",true);pp1875_save_settings(["sms_user"=>"api-user","sms_pass"=>"pw","sender"=>"PeetriPizza","accept"=>true,"ready"=>true,"test_phone"=>"","email_on"=>false,"email_from"=>"","link"=>true,"price"=>""]);'
        'pp155_capture_live(65,[["id"=>"'+LIVE+'","status"=>"new"],["id"=>"'+LIVE2+'","status"=>"new"]]);echo "ok";')
check('setup: switch on, account saved, order in LIVE index',out.strip()=='ok',out)

# (1) Võta vastu → one SMS with the time and the link
out=php('pp1875_on_status(65,"confirm",'+json.dumps(ORDER).replace('{','[').replace('}',']').replace('":"','"=>"').replace('":','"=>')+',20,"'+LIVE+'",pp1929_base_url()."/peetripizza");echo "ok";')
S=sms();t=S[0]['messages'][0]['text'] if S else ''
check('Võta vastu: one SMS to +37251234567',len(S)==1 and S[0]['to']=='+37251234567',(out,S))
m=re.search(r'https://www\.crestudio\.ee/peetripizza/t\.php\?t=(65\.[A-Za-z0-9]{12})$',t)
check('text: kinnitatud + time + «Vaata:» short link at the end',t.startswith('Peetri Pizza: tellimus #261217-5 on kinnitatud. Valmib umbes kell ') and ' Vaata: https://' in t and 'Anname teada' not in t and m,t)
check('fits one SMS (≤160, GSM letters only)',len(t)<=160 and all(ord(ch)<128 for ch in t),(len(t),t))
check('no name in the SMS','Mari' not in t,t)
TOK=m.group(1) if m else 'x'
lf=json.load(open(PD+'/tracking-links-65.json'))
check('link store keeps a hash, never the token',TOK not in json.dumps(lf) and len(lf['links'])==1,'')

# (2) the customer page
c,txt,_=req({},'api/track-status.php?t='+TOK);j=json.loads(txt) if c==200 else {}
check('track-status: short token works',c==200 and j.get('ok') and j['status']=='new' and j['number']=='261217-5' and j['brand']=='peetri' and j['ready_at'],(c,txt))
check('track-status: name, address and phone of the pizzeria (20.35)',j.get('place')=={'name':'Kose','address':'Jõe tänav 1b, Kose','phone':'5551 2345'},j.get('place'))
check('track-status: no phone or name','5123' not in txt and 'Mari' not in txt,txt)
for bad in ['65.AAAAAAAAAAAA','65.'+TOK.split('.')[1][:11]+'0','66.'+TOK.split('.')[1],'65.'+TOK.split('.')[1]+'x']:
    c,_,_=req({},'api/track-status.php?t='+urllib.parse.quote(bad));check('track-status: wrong token -> 404 ('+bad[:6]+'…)',c==404,c)
c,html,hd=req({},'t.php?t='+TOK)
check('t.php renders (Peetri, token, own css/js, no inline style)',c==200 and 'Peetri Pizza' in html and 'data-token="'+TOK+'"' in html and 'tellimus-v1929.js' in html and 'style=' not in html,(c,html[:300]))
check('t.php: strict CSP, no-store, noindex',"default-src 'none'" in hd.get('Content-Security-Policy','') and 'no-store' in hd.get('Cache-Control','') and 'noindex' in hd.get('X-Robots-Tag',''),dict(hd))
check('t.php: four steps, address block hidden until known (20.35)',html.count('<li>')==4 and 'Käes' in html and 'id="t29-koht" hidden' in html,html[-900:])
old=json.load(open(PD+'/tracking-links-65.json'));keep=json.dumps(old);[r.pop('p',None) for r in old['links'].values()];open(PD+'/tracking-links-65.json','w').write(json.dumps(old))
c,txt,_=req({},'api/track-status.php?t='+TOK);check('link made before 20.35 still works, empty place',c==200 and json.loads(txt)['place']=={'name':'','address':'','phone':''},(c,txt));open(PD+'/tracking-links-65.json','w').write(keep)
c,html,_=req({},'t.php?t=%3Cscript%3E');check('t.php: bad token → page without token',c==200 and 'data-token=""' in html and '<script>' not in html.split('</title>')[0],html[:200])
# Pappa point
php('file_put_contents("'+PD+'/owner-locations-v1847.json",json_encode(["brands"=>[65=>"pappa"]]));')
ov=json.load(open(PD+'/owner-locations-v1847.json')) if os.path.exists(PD+'/owner-locations-v1847.json') else {}
c,html,_=req({},'t.php?t='+TOK)
check('t.php: Pappa point gets Pappa name and red theme','Pappa Pizza' in html and 'b-pappa' in html,html[:400])
os.remove(PD+'/owner-locations-v1847.json')

# (3) Valmis → second SMS; again → nothing (once per order and step)
php('pp1875_on_status(65,"ready",["order_number"=>"261217-5","serving"=>"takeaway","customer_phone"=>"5123 4567","secure_id"=>"s-1"],null,"'+LIVE+'","https://www.crestudio.ee/peetripizza");')
php('pp1875_on_status(65,"ready",["order_number"=>"261217-5","serving"=>"takeaway","customer_phone"=>"5123 4567","secure_id"=>"s-1"],null,"'+LIVE+'","https://www.crestudio.ee/peetripizza");')
S=sms()
check('Valmis: «on valmis! Ootame sind.», only once',len(S)==2 and S[1]['messages'][0]['text']=='Peetri Pizza: tellimus #261217-5 on valmis! Ootame sind.',S[1:])
# (4) kuller: confirmation without a link; Valmis says nothing
php('pp1875_on_status(65,"confirm",["order_number"=>"261217-6","serving"=>"delivery","customer_phone"=>"5123 4567","secure_id"=>"s-2"],20,"'+LIVE2+'","https://www.crestudio.ee/peetripizza");')
php('pp1875_on_status(65,"ready",["order_number"=>"261217-6","serving"=>"delivery","customer_phone"=>"5123 4567","secure_id"=>"s-2"],null,"'+LIVE2+'","https://www.crestudio.ee/peetripizza");')
S=sms()
check('kuller: confirmation without link, no Valmis SMS',len(S)==3 and 't.php' not in S[2]['messages'][0]['text'] and 'kinnitatud' in S[2]['messages'][0]['text'],S[2:])
# (5) a link that would make it 2 SMS is left out
php('pp1875_on_status(65,"confirm",["order_number"=>"261217-7","serving"=>"takeaway","customer_phone"=>"5123 4567","secure_id"=>"s-3"],20,"'+LIVE2+'","https://www.crestudio.ee/'+'x'*60+'");')
S=sms();t=S[3]['messages'][0]['text'] if len(S)>3 else ''
check('too long with the link → sent without it (one SMS)',t.endswith('Anname teada, kui on valmis.') and 't.php' not in t,t)
# (6) link switched off in the settings
php('$s=pp1875_settings();$s["link"]=false;pp1875_save_settings($s);pp1875_on_status(65,"confirm",["order_number"=>"261217-8","serving"=>"takeaway","customer_phone"=>"5123 4567","secure_id"=>"s-4"],20,"'+LIVE2+'","https://www.crestudio.ee/peetripizza");$s["link"]=true;pp1875_save_settings($s);')
S=sms();check('«link» off → no link',len(S)==5 and 't.php' not in S[4]['messages'][0]['text'],S[4:])
# (7) month count
out=php('echo json_encode(pp1929_month());');mj=json.loads(out)
check('month count = 5 SMS, by pizzeria',mj=={'sms':5,'by':{'65':5}},out)

# (8) kitchen mark
k={};c,html,_=req(k,'');req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,html,_=req(k,'dashboard.php')
check('dashboard loads the mark layer (19.31)','assets/notify-v1929.js?v=19.31.0' in html and 'assets/notify-v1929.css?v=19.31.0' in html,'')
# 19.32: a later layer adds its own short comment after this one, so «not inside a comment» is checked directly
_i=html.index('notify-v1929.js');check('mark layer is not inside an HTML comment',html.rfind('-->',0,_i)>html.rfind('<!--',0,_i),'')
c,txt,_=req({},'api/notify-state-v1929.php');check('notify-state: no login → 401',c==401,(c,txt))
c,txt,_=req(k,'api/notify-state-v1929.php');j=json.loads(txt)
check('notify-state: Valmis SMS of the kaasa order is «sent», kuller has none',c==200 and j['on'] and j['ready']=={LIVE:'sent'},txt)
check('notify-state: no phone, no number','5123' not in txt and '261217' not in txt,txt)
php('pp1843_set_switch(65,"notify",false);')
c,txt,_=req(k,'api/notify-state-v1929.php');check('switch off → on:false, nothing shown',json.loads(txt)=={'ok':True,'on':False},txt)
php('pp1843_set_switch(65,"notify",true);')
# Messente refuses → «fail» mark, nothing counted
php('$s=pp1875_settings();$s["sms_user"]="wrong";pp1875_save_settings($s);pp1875_on_status(65,"ready",["order_number"=>"261217-8","serving"=>"takeaway","customer_phone"=>"5123 4567","secure_id"=>"s-4"],null,"'+LIVE2+'","https://www.crestudio.ee/peetripizza");$s["sms_user"]="api-user";pp1875_save_settings($s);')
c,txt,_=req(k,'api/notify-state-v1929.php');j=json.loads(txt)
check('Messente error → «fail» mark, not counted',j['ready'].get(LIVE2)=='fail' and json.loads(php('echo json_encode(pp1929_month());'))['sms']==5,txt)

# (9) Robinsoni OS
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=pitseeriad')
check('OS Seaded: «SMS kliendile» in the menu with the month count',c==200 and 'data-st19="sms"' in html and 'see kuu 5 SMS' in html,re.findall(r'data-st19="sms".{0,300}',html)[:1])
sec=html.split('id="sms"')[1].split('</section>')[0] if 'id="sms"' in html else ''
check('OS SMS section: See kuu 5 SMS, link + price fields','See kuu' in sec and '5 SMS' in sec and 'name="link"' in sec and 'name="price"' in sec and 'Fatal' not in html and 'Warning' not in html,sec[:600])
c,_,hd=req(o,'os/',{'csrf':csrf(html),'action':'sms-save','sms_user':'api-user','sender':'PeetriPizza','accept':'1','ready':'1','link':'1','price':'0,05','test_phone':''})
check('save price 0,05',c==303 and json.load(open(A+'/web/d1/peetri_notify_auth.json'))['price']=='0.05',(c,hd.get('Location')))
sp=json.load(open(A+'/web/d1/peetri_notify_auth.json'))['sms_pass'] # v19.71: kept encrypted
check('password kept when the field is empty (encrypted on disk)',sp.startswith('pv1:') and subprocess.run(['php',A+'/vault-worker.php',A+'/web/d1/d2/peetripizza/auth/bootstrap.php','open'],input=sp,capture_output=True,text=True).stdout=='pw',sp[:20])
c,html,_=req(o,'os/?v=pitseeriad');sec=html.split('id="sms"')[1].split('</section>')[0]
check('OS: 5 SMS · umbes 0,25 €','umbes 0,25 €' in sec,re.findall(r'See kuu.{0,120}',sec))
c,_,hd=req(o,'os/',{'csrf':csrf(html),'action':'sms-save','sms_user':'api-user','sender':'','link':'','price':'abc','test_phone':'','email_from':'info@'})
cf=json.load(open(A+'/web/d1/peetri_notify_auth.json'))
check('v21.0.64: nonsense price or sender e-mail keeps the old one and is said, link off saved',cf['price']=='0.05' and cf['link'] is False and cf['email_from']=='' and 'ok=smspart' in hd.get('Location',''),(cf,hd.get('Location')))
check('… in words','oli vigane ja jäi endiseks' in req(o,'os/?v=pitseeriad&ok=smspart')[1])
php('pp1843_set_switch(65,"notify",false);pp1843_set_switch(47,"notify",false);')
c,html,_=req(o,'os/?v=pitseeriad')
check('OS: section stays when every pizzeria has it off («väljas»)','data-st19="sms"' in html and 'id="sms"' in html and '<small>väljas</small>' in html,re.findall(r'data-st19="sms".{0,300}',html)[:1])
c,html,_=req(o,'os/?v=kohad&open=65')
check('OS Pitseeriad: switch «SMS kliendile» shown while off',c==200 and 'SMS kliendile' in html and 'value="notify"' in html,'')
print('\n%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
