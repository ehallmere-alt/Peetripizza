# 20.13: Robinsoni OS pack 11: reports as rows, one ratings list, «Saada kööki», pizza shares by pizzeria, dough in one block, complaint answer started.
# Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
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
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':59*k,'h':{'12':20*k,'18':30*k},'s':{'k':30*k,'d':(20 if pid==47 else 10),'h':0},'z':({'Margherita':30,'Kebab':29} if pid==47 else {'Margherita':110,'Kebab':8})} for i in range(0,45)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'r':{'live-%024d'%j:{'d':D(j%6),'at':(int(time.time())-3600)*1000,'n':str(100+j),'t':(2 if pid==65 else 5),'s':(3 if pid==65 else 5),'p':4,'w':'Mari','c':'Pitsa oli kylm <b>'} for j in range(6)}},open(PD+'/ratings-%d.json'%pid,'w'))
    json.dump({D(1):{'i':{'jahutatud_tainas':(5 if pid==47 else 9),'kylmutatud':(9 if pid==47 else 1)},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
TF=PD+'/owner-tasks-v1881.json';tasks=lambda:list((json.load(open(TF))['t'] if os.path.exists(TF) else {}).values()) if os.path.exists(TF) and json.load(open(TF))['t'] else []
if os.path.exists(TF):os.remove(TF)
c,h=page('?v=aruanne');F=cut(h,'id="veel570"','<p class="note">')
check('Aruanne: whole markup balanced',c==200 and not bad(h) and bal(h),{t:(h.count('<'+t),h.count('</'+t+'>')) for t in('section','details','div')})
rows=re.findall(r'<details class="rp13"><summary><span class="h13">(?:<svg.*?</svg>)?([^<]*)</span><b>([^<]*)</b>',F,re.S);T=dict(rows)
check('(1) every report is a closed row with its number',all(x in T for x in('Pitsad pitseeriate kaupa','Millal on kõige rohkem tööd','Kuidas telliti','Klientide hinded','Halvad hinded')) and T['Halvad hinded']=='6 halba' and T['Millal on kõige rohkem tööd']=='kell 18–19' and 'class="rp13" open' not in F,rows)
out=[x for x in re.findall(r'(?<!</summary>)<section class="panel.*?</section>',F,re.S)]
check('(1) outside a row only the empty ones (hidden by CSS)',all('class="empty"' in x and '<ul' not in x and '<table' not in x for x in out),[x[:200] for x in out])
R=cut(h,'id="halvad"')
check('(2) one list: bad ones first, the latest under a tap',h.count('Halvad hinded</h2>')==1 and R.count('Saada kööki</button>')==6 and 'Viimased 12 hinnet' in R and '&lt;b&gt;' in R and 'Maitse <b>2,0</b>' in R,R[:900])
check('(4) shares by pizzeria, only clear differences coloured',re.findall(r'<td( class="[a-z]+13")?>(\d+%)</td>',cut(h,'class="mx13"','</table>'))[-4:]==[('','93%'),(' class="lw13"','7%'),(' class="lw13"','51%'),(' class="hi13"','49%')],cut(h,'class="mx13"','</table>')[-700:])
def field(n,s):return re.search(r'name="'+n+'" value="([^"]*)"',s).group(1)
fm=cut(R,'<form','</form>');d={k:field(k,fm) for k in('csrf','action','p','id','at','n')}
c,_,hd=req(o,'os/',d);t=tasks()
check('(3) a bad rating becomes one task for its own pizzeria',c==303 and hd['Location'].endswith('ok=r70task#halvad') and len(t)==1 and t[0]['to']==[65] and t[0]['t'].startswith('Halb hinne #') and 'Maitse 2,0, Teenindus 3,0. Vaadake' in t[0]['t'],(c,hd['Location'],t))
check('(3) no name and no comment in the task','Mari' not in json.dumps(t) and 'kylm' not in json.dumps(t),t)
req(o,'os/',d);check('(3) twice = still one task',len(tasks())==1,tasks())
c,h=page('?v=aruanne');R=cut(h,'id="halvad"');check('(3) the row says it is in the kitchen',R.count('>Köögis<')==1 and R.count('Saada kööki</button>')==5,R[:600])
j=json.load(open(TF));k=next(iter(j['t']));j['t'][k]['done']={'65':{'at':1,'by':'x'}};json.dump(j,open(TF,'w'))
c,h=page('?v=aruanne');check('(3) after «Tehtud»','Köök vaatas üle' in cut(h,'id="halvad"'))
for bad_d in({'id':'999'},{'at':'1'},{'n':'nope'},{'id':'47'},{'csrf':'x'}):
    req(o,'os/',{**d,**bad_d})
check('(3) unknown pizzeria, wrong rating, a good rating, no csrf: nothing is made',len(tasks())==1,tasks())
req({},'os/',d);check('(3) needs a login',len(tasks())==1)
c,h=page('?v=tainas');L=cut(h,'dq41l','</ul>')
check('(5) pizzas per tub inside «Kes kui palju tellis», no second block',c==200 and not bad(h) and bal(h) and L.count('pitsat vannist')==2 and 'id="tp60"' not in h and L.count('vähem kui teistel')<=1,L[:900])
c,h=page('?v=kaebused');req(o,'os/',{'csrf':csrf(h),'action':'kb-demo-add'})
KF=PD+'/kaebused-v19530.json';c,h=page('?v=kaebused');ks=re.findall(r'v=kaebus&amp;k=(k[a-f0-9]{10})',h)
J={k:page('?v=kaebus&k='+k)[1] for k in dict.fromkeys(ks)}
ru=next((h for h in J.values() if 'olga.primer' in h),'')
check('(6) a new complaint opens with the apology in its language',re.search(r'<textarea id="kb47text"[^>]*>[^<]*[А-Яа-я]{4}',ru) is not None and 'aria-current="true">Vabandus' in ru,cut(ru,'id="kb47text"','</textarea>')[:400])
kid=next((k for k,h in J.items() if 'mari.naidis' in h),'');csr=csrf(J[kid])
check('(6) example: the button is off','disabled>Näidis' in J[kid] and 'Küsi köögilt' in J[kid])
req(o,'os/',{'csrf':csr,'action':'kb-task','k':kid});check('(6) an example never reaches a kitchen',len(tasks())==1,tasks())
raw=open(KF).read();q=json.loads(raw);tab=q.get('t',q);tab[kid]['demo']=False;json.dump(q,open(KF,'w'))
c,_,hd=req(o,'os/',{'csrf':csr,'action':'kb-task','k':kid});t=tasks();n=[x for x in t if x['t'].startswith('Kaebus')]
check('(6) a real complaint: order and category to its pizzeria',c==303 and 'ok=r70task' in hd['Location'] and len(n)==1 and len(n[0]['to'])==1 and 'tellimus' in n[0]['t'],(hd['Location'],t))
check('(6) no customer name, address or words',not any(w in json.dumps(n,ensure_ascii=False) for w in('Mari','example.com','karp')),n)
c,h=page('?v=kaebus&k='+kid);check('(6) then it says «Köögis»',c==200 and not bad(h) and bal(h) and 'Köögis' in h)
os.remove(KF);os.remove(TF)
src=open(WEB+'/auth/os-read-v201300.php').read();check('no style attribute in the new code','style="' not in src)
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
