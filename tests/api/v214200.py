# 21.0.42: damaged files do not stop the kitchen, a file being written is never empty, complaints: one letter, one code, nothing wiped.
# Run after tests/api/setup.sh.
import glob,hashlib,json,os,re,subprocess,sys,time,urllib.error,urllib.parse,urllib.request
BASE='http://127.0.0.1:8097/peetripizza/';A=os.path.dirname(os.path.abspath(__file__));W=A+'/web/d1/d2/peetripizza';PD=W+'/private_data';res=[]
def check(name,ok,info=''):res.append(bool(ok));print(('PASS ' if ok else 'FAIL ')+name+('' if ok else '  -> '+str(info)[:500]))
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
def req(jar,path,data=None,head=None,form=False):
    h=dict(head or {})
    if jar.get('c'):h['Cookie']=jar['c']
    body=None
    if data is not None:body=urllib.parse.urlencode(data).encode() if form else json.dumps(data).encode();h['Content-Type']='application/x-www-form-urlencoded' if form else 'application/json'
    try:r=op.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status
    except urllib.error.HTTPError as e:r=e;code=e.code
    t=r.read().decode()
    for c in r.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',c)
        if m:jar['c']=m.group(1)
    try:return code,json.loads(t)
    except ValueError:return code,t
def php(code,*a):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";chdir($argv[1]);'+code,W,*a],capture_output=True,text=True);return p.stdout+p.stderr
open(A+'/mode.txt','w').write('ok');J={};csrf=re.search(r'name="csrf" value="([^"]+)"',req(J,'')[1]).group(1)
req(J,'',{'csrf':csrf,'pizzeria_id':'65','password':'right-pass'},form=True);CS={'X-CSRF-Token':re.search(r'name="pp-wait-csrf" content="([^"]+)"',req(J,'')[1]).group(1)}
now=int(time.time());ms=now*1000
for d in glob.glob(PD+'/backups/65/*'):subprocess.run(['rm','-rf',d])
L=req(J,'api/live.php')[1]['orders'];new=[o for o in L if o['status']=='new'][0]['id'];new2=[o for o in L if o['id']!=new][0]
# --- damaged files of the kitchen
a=req(J,'api/kitchen-status.php',{'id':new,'status':'active','official_status':'new','expected_revision':0},CS);check('an order is accepted',a[0]==200,a)
json.dump([{'id':'0'*16,'created_at':'2026-12-28T10:00:00+02:00','delivery_date':'2026-12-29','status':'Tellitud','revision':0,'items':[],'total_packages':0}],open(PD+'/dough-65.json','w'))
json.dump({'live:'+new2['id']:{'revision':1,'handed_at':'2026-12-30T10:00:00+02:00','changed_at':'2026-12-30T10:00:00+02:00'}},open(PD+'/pickup-65.json','w'))
r=req(J,'api/backup.php');check('copy of the day',r[1]['made'],r)
for n in('internal-status','pickup','dough'):open(PD+'/%s-65.json'%n,'w').write('{"records":{"li')
r=req(J,'api/kitchen-status.php');check('damaged statuses: the copy is back, no «storage_corrupt»',r[0]==200 and r[1]['records'][new]['status']=='active',r)
r=req(J,'api/kitchen-status.php',{'id':new,'status':'done','official_status':'new','expected_revision':1},CS);check('and «Valmis» goes on working',r[0]==200,r)
r=req(J,'api/pickup.php');check('damaged handed list: the copy is back',r[0]==200 and len(r[1]['records'])==1,r)
r=req(J,'api/dough.php');check('damaged dough orders: the copy is back',r[0]==200 and len(r[1]['orders'])==1,r)
check('the damaged files are kept aside',len(glob.glob(PD+'/*-65.json.vigane-*'))==3)
open(PD+'/pickup-65.json','w').write('');subprocess.run(['rm','-rf',PD+'/backups/65']);r=req(J,'api/pickup.php');check('empty file and no copy: an empty list, not a stop',r[0]==200 and r[1]['records']=={},r)
open(PD+'/live-index-65.json','w').write('{"or');req(J,'api/live.php');j=json.load(open(PD+'/live-index-65.json'));check('list of the customer pages heals with the next LIVE read',new in j['orders'],j)
D={'order':new,'number':'A1','device':'Tahvel'}
req(J,'api/print-log.php',{'action':'claim','kind':'auto',**D},CS);req(J,'api/backup.php');open(PD+'/print-log-65.json','w').write('{')
r=req(J,'api/print-log.php',{'action':'claim','kind':'auto',**D},CS);check('damaged print log: the automatic ticket is not printed again',r[1]['claimed'] is False,r)
# --- owner's files
R='require_once "auth/bootstrap.php";require_once "auth/owner-v1847.php";require_once "auth/owner-v1861.php";require_once "auth/owner-v1881.php";'
o1='live-'+'1'*24;o2='live-'+'2'*24
code=lambda oid,extra='':'usleep(150000);for($i=0;$i<25;$i++)pp1881_capture(65,[["id"=>"live-".str_pad(dechex($i+%s),24,"0",STR_PAD_LEFT),"created"=>time()*1000,"number"=>"1","amount"=>10,"payment"=>"card","status"=>"new"]]);'%oid
f=PD+'/orders-v1881-65.json';os.path.exists(f) and os.remove(f)
P=[subprocess.Popen(['php','-r','chdir($argv[1]);'+R+code(str(1000*k)),W]) for k in range(1,5)]+[subprocess.Popen(['php','-r','chdir($argv[1]);'+R+'usleep(200000);pp1881_mark_refused(65,$argv[2],"9","Ahi katki");',W,o1])];[p.wait() for p in P]
j=json.load(open(f))['o'];check('tablet, OS and «Keeldu» at once: nothing is lost, the reason stays',len(j)==101 and j[o1]['r']=='Ahi katki',(len(j),j.get(o1)))
f=PD+'/ratings-65.json';json.dump({'r':{'live-%024x'%i:{'d':time.strftime('%Y-%m-%d'),'at':ms,'n':str(i),'t':5,'c':'x'*400} for i in range(5000)}},open(f,'w'))
php(R+'pp1861_ratings_capture(65,[["id"=>$argv[2],"created"=>time()*1000,"number"=>"õõõõõõõõõõõõõõõ1","rating"=>["taste"=>4],"items"=>[]]]);',o1)
j=json.load(open(f))['r'];check('over 2 MB of ratings: a new one is added, the old ones stay',os.path.getsize(f)>2000000 and len(j)==5000 and o1 in j,(os.path.getsize(f),len(j)))
php(R+'require_once "auth/os-remote-v1970.php";pp1970_close(65,"day");')
bg=subprocess.Popen(['php','-r','chdir($argv[1]);'+R+'require_once "auth/os-remote-v1970.php";$t=microtime(true);while(microtime(true)-$t<2)pp1970_update(65,static function(array $j){$j["res"]["x"]=str_repeat("y",random_int(10,60000));return $j;});',W])
n=php(R+'require_once "auth/os-remote-v1970.php";usleep(100000);$n=0;$t=microtime(true);while(microtime(true)-$t<1.5)if(pp1970_want(pp1970_get(65),time())!=="closed")$n++;echo $n;');bg.wait();check('KINNI from OS is never «gone» while the file is being written',n=='0',n);os.remove(PD+'/os-remote-65.json')
n=php(R+'$f=$argv[2];file_put_contents($f,"abcdef");$h=fopen($f,"c+");var_dump(pp214200_put($h,"xy"),pp214200_put($h,false),pp214200_put($h,""));echo file_get_contents($f);',PD+'/x.txt');os.remove(PD+'/x.txt');check('in place: shorter text leaves no tail, nothing to write changes nothing',re.findall('true|false',n)==['true','false','false'] and n.endswith('xy'),n)
# --- complaints
K=R+'require_once "auth/os-kaebused-v19530.php";';kf=PD+'/kaebused-v19530.json'
mk='pp19530_ingest(["gid"=>"g","thread"=>$argv[2],"email"=>"a@example.com","name"=>"A","subject"=>"S","msgid"=>"","text"=>"T","photos"=>[],"at"=>time()]);'
for q in(kf,):os.path.exists(q) and os.remove(q)
a=php(K+'echo '+mk,'t1');check('a complaint is saved',a.startswith('k') and len(json.load(open(kf))['t'])==1,a)
good=open(kf).read();open(kf,'w').write(good[:-9]);a=php(K+'echo '+mk+'echo "|",pp19530_poll(true),"|",json_encode(pp214200_broken());','t2')
check('damaged complaints are not written over',open(kf).read()==good[:-9] and a=='|0|true',a);open(kf,'w').write(good)
php(K+'$s=pp19530_settings();$s["codes"]["pitsa"]=array_map(fn($i)=>"K$i",range(1,12));pp19530_settings_save($s);')
P=[subprocess.Popen(['php','-r','chdir($argv[1]);'+K+'usleep(200000);echo pp19530_code_take("pitsa");',W],stdout=subprocess.PIPE,text=True) for _ in range(10)];c=[p.communicate()[0] for p in P];check('ten people take a code at once: ten different codes',len(set(c))==10 and '' not in c,c)
a=php(K+'echo pp214200_utf8("Pitsa oli k\\xfclm","text/plain; charset=iso-8859-1"),"|",pp214200_utf8("tere \\xff",""),"|",pp214200_utf8("külm","text/plain; charset=iso-8859-1");');check('a letter in an old encoding is read',a.startswith('Pitsa oli külm|tere') and a.endswith('|külm'),a)
b=lambda t:__import__('base64').urlsafe_b64encode(t).decode()
a=php(K+'echo pp19530_parse(json_decode($argv[2],true))["text"];',json.dumps({'id':'1','threadId':'1','payload':{'mimeType':'text/plain','headers':[{'name':'From','value':'a@example.com'},{'name':'Content-Type','value':'text/plain; charset=windows-1257'}],'body':{'data':b('Külm pitsa õhtul'.encode('cp1257'))}}}));check('and becomes the text of the complaint',a=='Külm pitsa õhtul',a)
for q in glob.glob(PD+'/*.vigane-*')+[kf]:os.remove(q)
# --- phones and names
php(R+'require_once "auth/os-remote-v1970.php";pp1970_phone_save(65,"5559876");')
a=php(R+'require_once "auth/owner-video-v1883.php";require_once "auth/hoia-v214100.php";echo pp214100_phone(65,""),"|",pp214100_phone(47,"");');check('phone: also without any known one no error',a=='555 9876|',a);php(R+'require_once "auth/os-remote-v1970.php";pp1970_phone_save(65,"");')
r=req(J,'api/heartbeat.php',{'device':'abcdef1234','name':'Köök '+'õ'*40,'version':'1','mode':'demo'},CS);n=[d for d in r[1]['devices'] if d['device']=='abcdef'][0]['name'];check('a long tablet name is not cut in the middle of a letter',len(n)==30 and '\ufffd' not in n,n)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
