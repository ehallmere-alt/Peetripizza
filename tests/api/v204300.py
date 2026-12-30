# 20.46 (137): stars and one word from the order page (t.php → api/track-rating.php) and the row in Robinsoni OS → Aruanne.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,hashlib,time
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
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
TOK='65.ABCDEFGHJKLM';TOK2='65.ABCDEFGHJKLN';OLD='65.ABCDEFGHJKLP'
n=int(time.time());L1='live-'+'a'*24;L2='live-'+'b'*24
rec=lambda o,num,exp:{'sms':1,'order_id':o,'n':num,'created':n,'expires':exp}
H=lambda t:hashlib.sha256(t.encode()).hexdigest()
json.dump({'links':{H(TOK):rec(L1,'261226-5',n+9000),H(TOK2):rec(L2,'261226-6',n+9000),H(OLD):rec(L1,'261226-5',n-5)}},open(PD+'/tracking-links-65.json','w'))
json.dump({'live:'+L1:{'handed_at':n}},open(PD+'/pickup-65.json','w'))
json.dump({'orders':{L1:{'status':'done','seen':n}}},open(PD+'/live-index-65.json','w'))
F=PD+'/order-rating-65.json'
rate=lambda t,s,w='':req({},'api/track-rating.php',{'t':t,'n':s,'w':w})[0]
page=req({},'t.php?t='+TOK)[1]
check('t.php: the stars are there but hidden',re.search(r'id="t29-hinne"[^>]* hidden>',page) and page.count('data-n="')==5 and 'style=' not in page,page[-900:])
js=open(WEB+'/assets/tellimus-v1929.js').read();php=open(WEB+'/auth/order-rating-v204300.php').read()
keys=set(re.findall(r"'(\w+)'",js[js.index('{good:['):js.index('T.words[i+4]')]));check('the words of the page and of the server are the same',len(keys)==8 and all("'%s'=>'"%k in php for k in keys),keys)
check('GET is refused',req({},'api/track-rating.php?t='+TOK+'&n=5')[0]==405)
check('wrong, unknown and old links → 404',[rate(t,5) for t in ['65.AAAAAAAAAAAA','66.ABCDEFGHJKLM','x',OLD]]==[404]*4)
check('before Üle antud → 409',rate(TOK2,5)==409)
check('bad stars or an unknown word → 400',[rate(TOK,0),rate(TOK,6),rate(TOK,'5x'),rate(TOK,5,'<b>'),rate(TOK,5,'hilines')]==[400]*5)
check('nothing was stored by the refused ones',not os.path.exists(F))
j=json.loads(req({},'api/track-status.php?t='+TOK)[1]);check('status: handed, not rated yet',j['status']=='handed' and j['rated']==0,j)
check('five stars saved',rate(TOK,5)==200 and rate(TOK,2,'jahe')==200)
R=json.load(open(F))['r'];r=list(R.values())
check('one answer per order, the last tap wins',len(r)==1 and r[0]['n']==2 and r[0]['w']=='jahe' and r[0]['o']=='261226-5',R)
check('only day, time, stars, word and number; no token',set(r[0])=={'d','at','n','w','o'} and TOK not in open(F).read() and H(TOK) not in open(F).read(),r)
check('status gives the answer back after a reload',json.loads(req({},'api/track-status.php?t='+TOK)[1])['rated']==2)
# Robinsoni OS
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
o={};h=req(o,'os/')[1];check('without a login nothing is shown','hinne43' not in h);req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
h=req(o,'os/?v=aruanne&p=7')[1];sec=h.split('id="hinne43"')[1].split('</section>')[0] if 'id="hinne43"' in h else ''
check('Aruanne: the row with the average, no PHP errors',sec and 'Ainult meie köögirakenduse andmed' in h and '★ 2,0' in h and '1 vastus<' in sec and 'Jahe 1' in sec and not bad(h),(bad(h),sec[:400]))
check('Aruanne: a bad answer has the order number and «Saada kööki»','#261226-5' in sec and 'value="rate43-task"' in sec,sec)
k=re.search(r'name="k" value="(\w+)"',sec).group(1) if sec else ''
P=lambda i,k:req(o,'os/',{'csrf':csrf(h),'action':'rate43-task','p':'7','id':i,'k':k})[2]['Location']
check('unknown pizzeria or answer: no task','ok=' not in P('999',k) and 'ok=' not in P('65','h0'))
loc=P('65',k);h=req(o,'os/?v=aruanne&p=7')[1];T=''.join(open(f).read() for f in glob.glob(PD+'/*task*'))
check('«Saada kööki» makes one ordinary task','ok=r70task' in loc and 'Köögis' in h.split('id="hinne43"')[1].split('</section>')[0] and T.count('Halb hinne #261226-5')==1 and '2 \\u2605, jahe' in T or '2 ★, jahe' in T,(loc,T[:300]))
rate(TOK,5,'maitsev');h=req(o,'os/?v=aruanne&p=7')[1];check('changed to five stars: no longer among the bad ones','★ 5,0' in h and 'rate43-task' not in h)
os.remove(F);h=req(o,'os/?v=aruanne&p=7')[1];check('no answers: no row','hinne43' not in h)
check('Seaded → Andmed names the new data','Hinne tellimuse lehelt' in req(o,'os/?v=pitseeriad&s=andmed')[1])
if os.path.exists(LOC):os.remove(LOC)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
