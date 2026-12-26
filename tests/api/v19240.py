# 19.24: the kitchen can no longer open / close the pizzeria on the site; journal of closings (who); Robinsoni OS → Aruanne «Tõhusus».
# Mock site only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:400]))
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
def php(code):
    p=subprocess.run(['php','-r','require $argv[1];'+code,WEB+'/auth/os-tohusus-v19240.php'],capture_output=True,text=True)
    return p.stdout+p.stderr
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
CL=PD+'/closures-v19240-65.json'
if os.path.exists(CL):os.remove(CL)

# (1) kitchen: no switch, the API refuses
k={};c,html,_=req(k,'');c,_,_=req(k,'',{'csrf':csrf(html),'pizzeria_id':'65','password':'right-pass'})
c,html,_=req(k,'dashboard.php');tok=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html).group(1)
check('kitchen page has the read-only css','assets/site-v19240.css?v=19.24.0' in html,'')
for closed in (True,False):
    c,txt,_=req(k,'api/site-control-v1884.php',{'action':'closed','closed':closed},form=False,headers={'X-CSRF-Token':tok})
    check('kitchen close/open refused (closed=%s)'%closed,c==403 and json.loads(txt).get('error')=='owner_only',(c,txt))
js=open(WEB+'/assets/site-v1884.js').read()
check('kitchen JS: no switch, no toggleOpen','data-pp1884="open"' not in js and 'toggleOpen' not in js and 'pp1884-state' in js,'')

# (4) journal: who closed
T=1797480000000  # fixed ms
out=php(f'''
pp19240_sample(65,true,{T},null,true);           // closed by itself
pp19240_sample(65,true,{T}+60000,null,true);
pp19240_sample(65,false,{T}+5*60000,null,true);  // open again after 5 min
pp19240_sample(65,true,{T}+30*60000,"omanik",true); // OS «Pane kinni»
pp19240_sample(65,true,{T}+31*60000,null,true);  // OS time over, tablet reopens within the grace: still omanik
pp19240_sample(65,true,{T}+35*60000,null,true);  // still closed 4 min later → the pizzeria keeps itself closed
pp19240_sample(65,false,{T}+45*60000,null,true);
pp19240_sample(65,true,{T}+50*60000,"ajakava",true);
pp19240_sample(65,true,{T}+90*60000,"ajakava",true); // gap > 10 min → ends at the last reading
echo json_encode(pp19240_read(65));''')
try:j=json.loads(out)
except Exception:j={}
L=[[r[0]-T,r[1]-T,r[2]] for r in j.get('list',[])]
check('journal: ise 5 min, omanik until grace ran out, then ise, gap closes ajakava',
      L==[[0,300000,"ise"],[1800000,2100000,'omanik'],[2100000,2700000,'ise'],[3000000,3000000,'ajakava']][:3] and j.get('open',{}).get('by')=='ajakava',(L,j.get('open')))
check('journal has no customer fields','phone' not in out and 'address' not in out,'')
os.remove(CL)

# delivery off inside hours, only where delivery was on lately
out=php(f"""
pp19240_dsample(65,false,true,{T});            // never seen on → not counted
pp19240_dsample(65,true,true,{T}+60000);
pp19240_dsample(65,false,true,{T}+120000);     // off
pp19240_dsample(65,false,true,{T}+420000);
pp19240_dsample(65,true,true,{T}+720000);      // on again after 10 min
pp19240_sample(65,true,{T}+730000,null,true);  // closing sampler keeps the delivery part
echo json_encode(pp19240_read(65));""")
try:j=json.loads(out)
except Exception:j={}
d=j.get('d',{})
check('delivery: one 10 min span, closing sampler keeps it',[[a-T,b-T] for a,b in d.get('list',[])]==[[120000,720000]] and j.get('open',{}).get('by')=='ise',(d,j.get('open')))
os.remove(CL)

# (3) Ava ise 15 min pärast — tablet tick, switch OFF by default
MOCK=A+'/pizzeria-v1970.json';SW=PD+'/official-switch-v1843-65.json';RS=PD+'/reopen-v19240-65.json';OL=PD+'/os-log-v19100.json'
for f in [SW,RS,OL]:
    if os.path.exists(f):os.remove(f)
json.dump({'id':65,'is_temporarily_closed':True,'wait_time_minutes':20,'puts':[]},open(MOCK,'w'))
tick=lambda:req(k,'api/schedule-v1898.php',{},form=False,headers={'X-CSRF-Token':tok})
nm=int(time.time()*1000)
def closing(age_min):json.dump({'open':{'a':nm-age_min*60000,'by':'ise','last':nm-20000,'own':0},'list':[]},open(CL,'w'))
closing(16);c,txt,_=tick()
check('switch off: nothing is sent',c==200 and json.load(open(MOCK))['puts']==[],(c,txt,json.load(open(MOCK))))
json.dump({'reopen':True},open(SW,'w'))
closing(10);tick()
check('switch on, closed 10 min: still waits',json.load(open(MOCK))['puts']==[],json.load(open(MOCK)))
closing(16);c,txt,_=tick();m=json.load(open(MOCK))
check('switch on, closed 16 min by itself: opened on the site',m['puts']==[{'is_temporarily_closed':False}] and m['is_temporarily_closed'] is False,(c,txt,m))
lg=json.load(open(OL)).get('rows',[]) if os.path.exists(OL) else []
check('Muudatused: «reopen» by köök',lg and lg[-1]['w']=='reopen' and lg[-1]['by']=='köök',lg[-2:])
jr=open(PD+'/official-dryrun-65.jsonl').read().strip().splitlines()[-1]
check('site journal line, no tokens',json.loads(jr)['action']=='reopen' and json.loads(jr)['result']=='sent' and 'session' not in jr.lower(),jr)
m['is_temporarily_closed']=True;json.dump(m,open(MOCK,'w'));tick()
check('no second try within 5 min',len(json.load(open(MOCK))['puts'])==1,json.load(open(MOCK)))
json.dump({'open':{'a':nm-16*60000,'by':'omanik','last':nm-20000,'own':nm-20000},'list':[]},open(CL,'w'));os.remove(RS);tick()
check('closed by Robinsoni OS: never reopened',len(json.load(open(MOCK))['puts'])==1,json.load(open(MOCK)))
for f in [MOCK,SW,RS,CL]:
    if os.path.exists(f):os.remove(f)

# (5) OS Aruanne «Tõhusus»
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html,_=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
now=int(time.time());nowMs=now*1000
import datetime;tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
days={(today-datetime.timedelta(days=i)).isoformat():{'n':40,'m':80000,'h':{'12':40}} for i in range(1,7)}
json.dump({'days':days},open(PD+'/analytics-days-65.json','w'))
json.dump({'dev1':{'seen':now-20,'mode':'live','live_at':now-30,'version':'19.24.0'}},open(PD+'/heartbeat-65.json','w'))
hrs=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':10,'toHour':22}]
json.dump({'at':now+3600,'rows':{'65':{'wait':20,'closed':False,'hours':hrs,'phone':'','toppings':[],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
y=datetime.datetime.combine(today-datetime.timedelta(days=1),datetime.time(14,0),tz).timestamp()*1000
json.dump({'open':None,'list':[[int(y),int(y)+45*60000,'ise'],[int(y)+60*60000,int(y)+90*60000,'omanik']],'d':{'open':None,'last':0,'seen':int(y),'list':[[int(y)+120*60000,int(y)+140*60000]]}},open(CL,'w'))
c,html,_=req(o,'os/?v=aruanne&p=7')
t=html.split('id="tohusus"')[1].split('</section>')[0] if 'id="tohusus"' in html else ''
check('Aruanne opens with Tõhusus',c==200 and 'Fatal' not in html and 'Warning' not in html and t!='',html[:300])
check('css linked','os-tohusus-v19240.css?v=19.24.0' in html,'')
check('v19.36 Ise kinni as a chip: 45 min, once','<em class="x24">kinni 45 min · 1×</em>' in t,t[:900])
nt=datetime.datetime.now(tz);tm=max(0,min(12*60,(nt.hour-10)*60+nt.minute)) # today's open minutes so far
work=6*12*60+tm-30;days=6+(1 if tm>0 else 0)
hp={f'{(work+d)/60/days:.1f}'.replace('.',',') for d in (-1,0,1)}
check('v19.36 h päevas = working hours / open days',any((x+' h päevas') in t for x in hp),(hp,t[:900]))
nhs={f'{240/((work+d)/60):.1f}'.replace('.',',') for d in (-1,0,1)}
check('v19.36 one line: tell./h under the name, € tunnis big on the right',any((x+' tell./h') in t for x in nhs) and re.search(r'class="v24"><b>\d+ €<small>/h</small></b>',t),(nhs,t[:900]))
check('v19.36 network average line and bar vs the best','class="avg24">Keskmine <b>' in t and 'class="bar24"' in t and '<rect width="100" height="4" rx="2" class="fg"/>' in t,t[:900])
check('v19.36 no table, no «Lahti 76 h» totals','<table' not in t and 'data-l="Lahti"' not in t,'')
check('Kuller väljas chip: 20 min','<em class="x24">kuller väljas 20 min</em>' in t,t[:900])
K=html.split('id="kinni52"')[1].split('</section>')[0] if 'id="kinni52"' in html else '' # v20.52: the list has its own report
check('Kinni panemised: 3 lines, who shown',K.count('<li class="by-')==3 and 'class="by-kuller"' in K and 'Pitseeria ise' in K and 'Robinsoni OS' in K and 'kinni24' not in html,K[-900:])
check('no preparation time / average check','Valmistamine' not in t and 'Keskmine tšekk' not in t,'')
for f in [CL,PD+'/analytics-days-65.json',PD+'/owner-site-v1847.json',PD+'/heartbeat-65.json',OWNER]:
    if os.path.exists(f):os.remove(f)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
