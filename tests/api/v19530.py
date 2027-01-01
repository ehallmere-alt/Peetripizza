# 19.53: Robinsoni OS → Kaebused (owner 18.12 «Все шесть, с AI»). Gmail → ticket with photo, order + pizzeria, AI category
# (Claude mock), reply into the same Gmail thread behind its own switch, promo code in one tap, Juhataja sees only his
# pizzerias, Aruanne per 100 orders, examples, Pub/Sub push, 3 working days. Google and Claude are a local mock (:8096).
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time,base64,html as H
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php';AUTH=A+'/web/d1/peetri_kaebused_auth.json'
APP=os.path.join(A,'..','..','app','peetripizza')
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:700]))
def req(jar,path,data=None,raw=False):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;b=resp.read();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;b=e.read();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,(b if raw else b.decode()),hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
loc=lambda hd:hd.get('Location') or ''
def tickets():
    try:return json.load(open(PD+'/kaebused-v19530.json'))['t']
    except Exception:return {}
def mock(f,d=None):
    try:return json.load(open(A+'/'+f))
    except Exception:return d if d is not None else []
b64=lambda s:base64.urlsafe_b64encode(s if isinstance(s,bytes) else s.encode()).decode().rstrip('=')
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>50,'name'=>'Keila']];")
tz=datetime.timezone(datetime.timedelta(hours=2))
now=int(time.time());today=datetime.datetime.now(datetime.timezone.utc).astimezone(datetime.timezone(datetime.timedelta(hours=2)))
# Tallinn date of «now» via PHP (DST safe)
ymd=subprocess.run(['php','-r','$d=new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn"));echo $d->format("ymd|Y-m-d|").$d->setTime(0,0)->getTimestamp();'],capture_output=True,text=True).stdout.split('|')
# the order is «today» in Tallinn even just after midnight
octime=max(now-3600,int(ymd[2])+60)
# Kolde: order 12 today (in our analytics), 40 orders in 7 days; Kose: 10 orders
json.dump({'orders':{'live-'+'a'*24:{'n':'12','c':octime*1000,'m':2390,'s':'d','z':{'Pepperoni':1,'Margherita':1}}}},open(PD+'/analytics-47.json','w'))
json.dump({'days':{ymd[1]:{'n':40,'m':80000,'mn':40,'p':50,'h':{'0':40},'z':{}}}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{ymd[1]:{'n':10,'m':20000,'mn':10,'p':12,'h':{'0':10},'z':{}}}},open(PD+'/analytics-days-65.json','w'))

# --- 3 working days (Estonian holidays) ---
php="require $argv[1].'/auth/os-kaebused-v19530.php';$z=new DateTimeZone('Europe/Tallinn');$f=fn($s)=>(new DateTimeImmutable('@'.pp19530_due((new DateTimeImmutable($s,$z))->getTimestamp())))->setTimezone($z)->format('Y-m-d H:i');"\
    "echo json_encode(['fri'=>$f('2026-12-18 10:00'),'mon'=>$f('2026-12-21 09:00'),'sat'=>$f('2026-12-19 12:00'),'easter'=>pp19530_easter(2027),'gf'=>$f('2027-03-25 08:00')]);"
d=json.loads(subprocess.run(['php','-r',php,APP],capture_output=True,text=True).stdout or '{}')
check('(1) due: Friday → Wednesday (3 working days)',d.get('fri')=='2026-12-23 10:00',d)
check('(1) due: 24.–26.12 are holidays (Mon 21.12 → Mon 28.12)',d.get('mon')=='2026-12-28 09:00',d)
check('(1) due: Saturday letter counts from Monday (→ Wed)',d.get('sat')=='2026-12-23 12:00',d)
check('(1) due: Good Friday is a holiday (Easter 2027 = 28.3; Thu 25.3 → Wed 31.3)',d.get('easter')=='2027-03-28' and d.get('gf')=='2027-03-31 08:00',d)

o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
c,html,_=req(o,'os/?v=kaebused')
check('Kaebused opens for the owner',c==200 and 'class="kb47sum' in html and 'Fatal' not in html and 'Warning' not in html,html[:500])
check('own stylesheet + tab + phone menu link','os-kaebused-v19530.css?v=20.96.0' in html and '<li><a href="?v=kaebused">' in html,'') # v20.30: Kaebused opens from the bell
check('Gmail not connected → one hint','Gmail pole veel ühendatud' in html,'')
t=csrf(html)

# --- Gmail connect (OAuth) ---
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-gmail','client_id':'cid-123.apps.googleusercontent.com','client_secret':'sec-456','topic':''})
check('(2) Google client saved',c==303 and 'ok=kbgsaved' in loc(hd),loc(hd))
check('(2) secrets outside the site folder',os.path.isfile(AUTH) and 'sec-456' in open(AUTH).read() and not os.path.exists(PD+'/kaebused-auth-v19530.json'),'')
c,html,_=req(o,'os/?v=kaebused&seaded=1')
m=re.search(r'href="(http://127\.0\.0\.1:8096/auth\?[^"]+)"',html)
check('(2) «Ühenda Gmail» goes to Google with scope gmail.modify, offline access, own state',m and 'gmail.modify' in H.unescape(m.group(1)) and 'access_type=offline' in H.unescape(m.group(1)),html[html.find('id="gmail"'):][:1500])
q=urllib.parse.parse_qs(urllib.parse.urlparse(H.unescape(m.group(1))).query) if m else {}
check('(2) redirect address shown and used',q.get('redirect_uri',[''])[0].endswith('/peetripizza/os/?v=kaebused&gmail=cb') and 'v=kaebused&amp;gmail=cb' in html,q)
c,body,_=req({},'os/?v=kaebused&gmail=cb&code=good-code&state=wrong')
check('(2) wrong state refused (no cookie needed for the answer)',c==200 and 'ok=kbgstate' in body,body[:300])
c,html,_=req(o,'os/?v=kaebused&seaded=1');m=re.search(r'href="(http://127\.0\.0\.1:8096/auth\?[^"]+)"',html);st=urllib.parse.parse_qs(urllib.parse.urlparse(H.unescape(m.group(1))).query)['state'][0]
c,body,_=req({},'os/?v=kaebused&gmail=cb&code=good-code&state='+st)
check('(2) callback without the SameSite cookie: token stored, same-site step back into the OS','ok=kbgok' in body and 'http-equiv="refresh"' in body,body[:300])
a=json.load(open(AUTH))
check('(2) refresh token + mailbox remembered',a.get('refresh')=='rt1' and a.get('email')=='kaebused.test@example.com',a)
c,body,_=req({},'os/?v=kaebused&gmail=cb&code=good-code&state='+st)
check('(2) the same state cannot be used twice','ok=kbgstate' in body,body[:200])

# --- AI key + switch ---
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-ai-key','ai_key':'bad key!'})
check('(3) a wrong-looking key is refused','ok=kbkeybad' in loc(hd),loc(hd))
req(o,'os/',{'csrf':t,'action':'kb-ai-key','ai_key':'sk-ant-test-key-1234567890'})
req(o,'os/',{'csrf':t,'action':'kb-switch','w':'ai','on':'1'})
check('(3) AI key outside, switch in settings',json.load(open(AUTH)).get('ai_key')=='sk-ant-test-key-1234567890' and json.load(open(PD+'/kaebused-seaded-v19530.json')).get('ai') is True,'')

# --- letters ---
img=subprocess.run(['php','-r','$i=imagecreatetruecolor(40,30);imagefill($i,0,0,imagecolorallocate($i,200,40,40));ob_start();imagepng($i);echo base64_encode(ob_get_clean());'],capture_output=True,text=True).stdout
def msg(mid,thread,frm,subj,text,att=None,msgid=None,at=None):
    parts=[{'mimeType':'text/plain','body':{'data':b64(text),'size':len(text)}}];x={}
    if att:parts.append({'mimeType':'image/png','filename':'pilt.png','body':{'attachmentId':'att-'+mid,'size':500}});x['att-'+mid]=b64(base64.b64decode(att))
    return {'id':mid,'threadId':thread,'internalDate':str((at or now-600)*1000),'payload':{'mimeType':'multipart/mixed','headers':[
        {'name':'From','value':frm},{'name':'Subject','value':subj},{'name':'Message-ID','value':msgid or '<'+mid+'@mail.example>'}],'parts':parts},'_att':x}
inbox=[msg('m1','t1','Mari Tamm <mari@example.com>','Pitsa oli külm','Tere!\nTellimus '+ymd[0]+'-12 tuli külmana. Pilt manuses.\nMari',att=img),
       msg('m2','t2','"John Smith" <john@example.com>','Wrong pizza','Hi, I got the wrong pizza from Kose today. John'),
       msg('m3','t9','Peetri <kaebused.test@example.com>','Re: x','our own letter')]
# v21.0.46: a letter that was in the box before «Ühenda Gmail» is not a complaint
GS=PD+'/kaebused-gmail-v19530.json';gs=json.load(open(GS));check('v21.0.46: start of the mailbox is remembered',now-90<=gs.get('from',0)<=time.time(),gs.get('from'))
json.dump([msg('m0','t0','Vana <vana@example.com>','Vana kiri','Tere')],open(A+'/mock-kb-inbox.json','w'));req(o,'os/',{'csrf':t,'action':'kb-poll'})
check('v21.0.46: an older letter is not turned into a ticket',tickets()=={},tickets())
gs=json.load(open(GS));gs['from']=now-86400;json.dump(gs,open(GS,'w'))
json.dump(inbox,open(A+'/mock-kb-inbox.json','w'))
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-poll'})
T=tickets();by={v['email']:(k,v) for k,v in T.items()}
check('(2) two letters → two tickets, our own letter skipped',c==303 and 'ok=kbnew' in loc(hd) and len(T)==2 and set(by)=={'mari@example.com','john@example.com'},(loc(hd),list(by)))
k1,t1=by.get('mari@example.com',('',{}));k2,t2=by.get('john@example.com',('',{}))
check('(3) order number in the letter → Kolde Selver + order found in our files',t1.get('pid')==47 and t1.get('ord')==ymd[0]+'-12' and t1.get('ord_ok') is True,t1)
check('(3) pizzeria named in the text (Kose)',t2.get('pid')==65 and t2.get('ord_ok') is False,t2)
check('(1) new, due in 3 working days, language guessed',t1.get('st')=='uus' and t1.get('due',0)>t1.get('at',0)+86400 and t1.get('lang')=='et' and t2.get('lang')=='en',t1)
check('(2) photo from the attachment saved (outside the web, denied)',len(t1.get('msgs',[{}])[0].get('ph',[]))==1 and os.path.isfile(PD+'/kaebused-v19530/'+t1['msgs'][0]['ph'][0]) and os.path.isfile(PD+'/kaebused-v19530/.htaccess'),t1.get('msgs'))
check('(3) AI suggested the category, it is preselected',t1.get('cat_ai')=='kulm' and t1.get('cat')=='kulm' and t2.get('cat_ai')=='vale' and t1.get('sum')=='Pitsad tulid külmana, karp oli märg',(t1.get('cat_ai'),t2.get('cat_ai')))
ai=mock('mock-kb-ai.json')
r0=ai[0]['req'] if ai else {}
check('(3) Claude call: claude-opus-5-5, json_schema output, low effort, API version header',r0.get('model')=='claude-opus-5-5' and r0.get('output_config',{}).get('format',{}).get('type')=='json_schema' and r0.get('output_config',{}).get('effort')=='low' and ai[0]['version']=='2026-10-21',r0.get('output_config'))
check('(3) no e-mail address or name goes to Claude',ai and all('mari@example.com' not in json.dumps(x['req']) and 'john@example.com' not in json.dumps(x['req']) and 'Mari Tamm' not in json.dumps(x['req']) for x in ai),'')
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-poll'})
check('(2) the same letters are not read twice',len(tickets())==2 and 'ok=kbnone' in loc(hd),loc(hd))

# --- list + ticket ---
c,html,_=req(o,'os/?v=kaebused')
check('(1) list: 2 open, both rows, tab badge',html.count('class="st-uus')==2 and '<b>2</b> lahti' in html and '2 ootab vastust' in html,re.findall(r'kb47sum.*?</section>',html,re.S))
check('(1) v20.96: no box on Täna, the bell counts','kb47tana' not in html and 'ootab vastust' in html.split('<main')[0])
c,html,_=req(o,'os/?v=kaebus&k='+k1)
check('(1)(3) ticket page: letter, photo, order box, AI mark',c==200 and 'Tellimus '+ymd[0]+'-12' in html and 'Pepperoni' in html and '23,90 €' in html and '?v=kb-img&amp;k='+k1 in html and 'Külm või vale temperatuur · AI<' in html,html[html.find('kb47t'):][:600])
c,img_b,hd=req(o,'os/?v=kb-img&k='+k1+'&f='+t1['msgs'][0]['ph'][0],raw=True)
check('(2) photo served to the owner as an image, sandboxed',c==200 and hd.get('Content-Type')=='image/png' and 'sandbox' in (hd.get('Content-Security-Policy') or ''),(c,hd.get('Content-Type')))
c,_,_=req(o,'os/?v=kb-img&k='+k1+'&f=../kaebused-v19530.json',raw=True)
check('(2) other files are not served',c==404,c)
c,body,_=req({},'os/?v=kb-img&k='+k1+'&f='+t1['msgs'][0]['ph'][0],raw=True)
check('(2) not logged in → login page, not the photo',not body.startswith(b'\x89PNG'),body[:20])

# --- save: pizzeria / order / category / status ---
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-save','k':k2,'pid':'65','ord':'','cat':'vale','st':'toos'})
check('(3) saved by a person',tickets()[k2]['st']=='toos' and tickets()[k2]['cat']=='vale' and 'ok=kbsaved' in loc(hd),tickets()[k2])

# --- compensation ---
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-comp','k':k1,'kind':'pitsa'})
check('(5) no codes yet → plain message, nothing given','ok=kbnocode' in loc(hd) and not tickets()[k1]['comp'],loc(hd))
req(o,'os/',{'csrf':t,'action':'kb-codes','codes_pitsa':'PIZZA-001\nPIZZA-002\nPIZZA-001','codes_soodus':'SOOD20'})
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-comp','k':k1,'kind':'pitsa'})
s=json.load(open(PD+'/kaebused-seaded-v19530.json'))
check('(5) one tap: next code to the ticket, taken from the list',tickets()[k1]['comp'][0]['code']=='PIZZA-001' and s['codes']['pitsa']==['PIZZA-002'] and 'mall=vabandus' in loc(hd),(tickets()[k1]['comp'],s['codes']))
c,html,_=req(o,'os/?v=kaebus&k='+k1+'&mall=vabandus&keel=et')
ta=H.unescape(re.search(r'<textarea id="kb47text"[^>]*>(.*?)</textarea>',html,re.S).group(1))
check('(4)(5) Estonian apology with first name, pizzeria, code and brand',ta.startswith('Tere, Mari!') and 'Kolde Selver' in ta and 'PIZZA-001' in ta and ta.rstrip().endswith('Peetri Pizza'),ta)
c,html,_=req(o,'os/?v=kaebus&k='+k2+'&mall=vabandus&keel=ru')
ta2=H.unescape(re.search(r'<textarea id="kb47text"[^>]*>(.*?)</textarea>',html,re.S).group(1))
check('(4) Russian template; no code → the code line is left out',ta2.startswith('Здравствуйте, John!') and '{kood}' not in ta2 and 'код' not in ta2,ta2)

# --- reply: switch off → draft only ---
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-reply','k':k1,'text':ta})
check('(4) send switch off: kept as draft, nothing goes to Gmail','ok=kbdraft' in loc(hd) and not mock('mock-kb-sent.json') and tickets()[k1]['msgs'][-1].get('sent') is False and tickets()[k1]['st']!='vastatud',loc(hd))
c,html,_=req(o,'os/?v=kaebus&k='+k1)
check('(4) the draft is marked on the page','mustand, ei saadetud' in html and 'Salvesta vastus' in html,'')
req(o,'os/',{'csrf':t,'action':'kb-switch','w':'send','on':'1'})
c,html,_=req(o,'os/?v=kaebus&k='+k1)
check('(4) switch on: button says it goes to the customer','Saada vastus' in html and 'Läheb kliendile mari@example.com samasse kirjavahetusse.' in html,'')
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-reply','k':k1,'text':ta})
sent=mock('mock-kb-sent.json');mime=sent[0]['mime'].decode('latin-1') if sent and isinstance(sent[0]['mime'],bytes) else (sent[0]['mime'] if sent else '')
check('(4) sent into the same Gmail thread as a reply',len(sent)==1 and sent[0]['threadId']=='t1' and 'To: <mari@example.com>' in mime and 'In-Reply-To: <m1@mail.example>' in mime and 'Subject: =?UTF-8?' in mime,mime[:600])
body=base64.b64decode(mime.split('\r\n\r\n',1)[1]).decode() if '\r\n\r\n' in mime else ''
check('(4)(5) the letter carries the code',('PIZZA-001' in body) and 'ok=kbsent' in loc(hd) and tickets()[k1]['st']=='vastatud',(loc(hd),body[:200]))
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-reply','k':k1,'text':ta})
check('v21.0.46: the same reply pressed twice: the customer gets one letter',len(mock('mock-kb-sent.json'))==1 and 'ok=kbsent' in loc(hd),loc(hd))
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-reply','k':k1,'text':'   '})
check('(4) empty reply refused','ok=kbempty' in loc(hd),loc(hd))

# --- the customer answers in the same thread ---
inbox.append(msg('m4','t1','Mari Tamm <mari@example.com>','Re: Pitsa oli külm','Aitäh!',at=now-60,msgid='<m4@mail.example>'))
json.dump(inbox,open(A+'/mock-kb-inbox.json','w'))
req(o,'os/',{'csrf':t,'action':'kb-poll'})
T=tickets()
check('(2) a reply in the thread joins the ticket and opens it again',len(T)==2 and len(T[k1]['msgs'])==4 and T[k1]['st']=='toos',(len(T),T[k1]['st'],len(T[k1]['msgs'])))

# --- Juhataja: only his pizzerias ---
c,html,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':csrf(html),'action':'mgr-add','name':'Juku','password':'juhataja-juku-1','mgr_ids':['47']})
m={};c,html,_=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-juku-1'})
c,html,_=req(m,'os/?v=kaebused')
check('(6) Juhataja sees the Kolde complaint, not the Kose one',c==200 and '?v=kaebus&amp;k='+k1 in html and '?v=kaebus&amp;k='+k2 not in html and 'Seaded</a>' not in html,'')
c,html,_=req(m,'os/?v=kaebus&k='+k2)
check('(6) Kose complaint cannot be opened by the Kolde Juhataja','class="kb47t' not in html,'')
c,_,_=req(m,'os/?v=kb-img&k='+k1+'&f='+t1['msgs'][0]['ph'][0],raw=True)
check('(6) Juhataja sees the photo of his own pizzeria',c==200,c)
mt=csrf(req(m,'os/?v=kaebused')[1])
req(m,'os/',{'csrf':mt,'action':'kb-save','k':k2,'pid':'47','ord':'','cat':'muu','st':'suletud'})
check('(6) Juhataja cannot change a Kose complaint',tickets()[k2]['st']=='toos' and tickets()[k2]['pid']==65,tickets()[k2]['st'])
req(m,'os/',{'csrf':mt,'action':'kb-save','k':k1,'pid':'65','ord':ymd[0]+'-12','cat':'kulm','st':'toos'})
check('(6) Juhataja cannot move a complaint out to another pizzeria',tickets()[k1]['pid']==47,tickets()[k1]['pid'])
c,_,hd=req(m,'os/',{'csrf':mt,'action':'kb-reply','k':k1,'text':'Tere, Mari! Vabandame veel kord.'})
check('(6) Juhataja answers his own complaint (by name)',len(mock('mock-kb-sent.json'))==2 and tickets()[k1]['msgs'][-1].get('by')=='Juku',tickets()[k1]['msgs'][-1])
n0=len(json.load(open(PD+'/kaebused-seaded-v19530.json'))['codes']['pitsa'])
for a_ in ['kb-codes','kb-switch','kb-demo-add','kb-gmail-off']:req(m,'os/',{'csrf':mt,'action':a_,'w':'send','codes_pitsa':'X'})
check('(6) Juhataja cannot change settings',json.load(open(PD+'/kaebused-seaded-v19530.json'))['codes']['pitsa']==['PIZZA-002'] and json.load(open(AUTH)).get('refresh')=='rt1' and len(tickets())==2,'')
c,html,_=req(m,'os/?v=kaebused&seaded=1')
check('(6) Juhataja gets the list, not the settings','Kaebuste seaded' not in html,'')

# --- Aruanne ---
c,html,_=req(o,'os/?v=aruanne&p=7')
sec=html[html.find('id="kaebused"'):];sec=sec[:sec.find('</section>')]
check('(6) Aruanne: 2 complaints, per 100 orders (2 / 50 = 4,00), per pizzeria',c==200 and '<b>2</b> kaebust' in sec and '4,00 iga 100 tellimuse kohta' in sec and 'Kolde Selver' in sec and '2,50' in sec and '10,00' in sec,sec[:900])
check('(6) Aruanne: categories','Külm või vale temperatuur <b>1</b>' in sec and 'Vale või puudulik tellimus <b>1</b>' in sec,sec[-500:])

# --- examples ---
req(o,'os/',{'csrf':t,'action':'kb-demo-add'})
T=tickets();D=[k for k,v in T.items() if v.get('demo')]
check('(6) 3 example complaints, marked «Näidis»',len(D)==3 and 'Näidis' in req(o,'os/?v=kaebused')[1],len(D))
ns=len(mock('mock-kb-sent.json'))
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-reply','k':D[0],'text':'Tere!'})
check('(6) an example never sends',len(mock('mock-kb-sent.json'))==ns and 'ok=kbdemo' in loc(hd),loc(hd))
c,html,_=req(o,'os/?v=aruanne&p=7');sec=html[html.find('id="kaebused"'):];sec=sec[:sec.find('</section>')]
check('(6) examples are not counted in Aruanne','<b>2</b> kaebust' in sec,sec[:300])
req(o,'os/',{'csrf':t,'action':'kb-demo-del'})
check('(6) examples removed, real ones stay',len(tickets())==2 and not any(v.get('demo') for v in tickets().values()),'')

# --- Pub/Sub push ---
req(o,'os/',{'csrf':t,'action':'kb-gmail','client_id':'cid-123.apps.googleusercontent.com','client_secret':'','topic':'projects/peetri-test/topics/kaebused'})
check('(2) empty secret field keeps the saved secret',json.load(open(AUTH)).get('client_secret')=='sec-456','')
c,html,_=req(o,'os/?v=kaebused&seaded=1')
pm=re.search(r'gmail-push-v19530\.php\?t=([a-f0-9]{32})',html)
check('(2) push address with its own secret shown',pm is not None,'')
c,_,_=req({},'api/gmail-push-v19530.php?t='+'0'*32,{'message':'x'})
check('(2) push with a wrong secret → 404',c==404,c)
inbox.append(msg('m5','t5','Olga <olga@example.com>','Жалоба','Здравствуйте, пицца была холодная.',at=now-30))
json.dump(inbox,open(A+'/mock-kb-inbox.json','w'))
c,_,_=req({},'api/gmail-push-v19530.php?t='+(pm.group(1) if pm else ''),{'message':'x'})
time.sleep(0.5)
check('(2) push wakes the reader at once',c==204 and any(v['email']=='olga@example.com' for v in tickets().values()),c)
check('(2) watch renewed on the topic','POST /gmail/gmail/v1/users/me/watch' in mock('mock-kb-calls.json'),'')

# --- retention: closed > 365 days are deleted with photos ---
T=json.load(open(PD+'/kaebused-v19530.json'))
T['t']['k0000000001']={'at':now-400*86400,'closed':now-370*86400,'upd':0,'due':0,'st':'suletud','thread':'old','email':'old@example.com','name':'','subj':'','lang':'et','pid':0,'ord':'','ord_ok':False,'cat':'','cat_ai':'','sum':'','msgs':[],'comp':[],'demo':False,'draft':''}
json.dump(T,open(PD+'/kaebused-v19530.json','w'))
req(o,'os/',{'csrf':t,'action':'kb-save','k':k1,'pid':'47','ord':ymd[0]+'-12','cat':'kulm','st':'toos'})
check('(privacy) closed complaints older than 365 days are deleted','k0000000001' not in tickets(),'')

# --- CLI + privacy ---
r=subprocess.run(['php',WEB+'/tools/kaebused.php'],capture_output=True,text=True,env=dict(os.environ,PP1843_TEST_MODE='1',PP19530_MOCK='http://127.0.0.1:8096'))
check('(2) cron tool reads the box',r.returncode==0 and 'Uusi kirju: 0' in r.stdout,r.stdout+r.stderr)
logs=''.join(open(f,errors='ignore').read() for f in glob.glob(PD+'/*.jsonl')+glob.glob(PD+'/*.log'))
check('(privacy) no customer e-mail in journals','mari@example.com' not in logs and 'john@example.com' not in logs,'')
c,_,hd=req(o,'os/',{'csrf':t,'action':'kb-gmail-off'})
check('(2) disconnect forgets the token',json.load(open(AUTH)).get('refresh')=='' and 'ok=kbgoff' in loc(hd),'')
c,html,_=req({},'os/?v=kaebused')
check('not logged in → login, no complaints','kb47' not in html and 'mari@example.com' not in html,'')
print('\n%d/%d passed'%(sum(res),len(res)))
sys.exit(0 if all(res) else 1)
