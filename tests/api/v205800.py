# 20.58 (223, 226, 227): the guest menu and the hall screen say how long now and open until when; share button. Local files only.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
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
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)

bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':{'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust'],'l':[],'hh':False,'free':0}],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'))
json.dump({'at':n,'rows':{'47':{'address':'Sõle 31, Tallinn, Estonia','phone':'+37251914888'}}},open(PD+'/owner-video-v1883.json','w'))
C='m0123456789';json.dump({'c':{C:47}},open(PD+'/os-laud-v203900.json','w'))
today=subprocess.check_output(['php','-r','date_default_timezone_set("Europe/Tallinn");echo date("Y-m-d");']).decode();T0=datetime.date.fromisoformat(today);D=lambda n:(T0+datetime.timedelta(n)).isoformat()
ALL=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}]
def site(wait=35,closed=False,hours=ALL,at=None):json.dump({'at':at or int(time.time()),'tried':int(time.time()),'rows':{'47':{'wait':wait,'closed':closed,'hours':hours,'phone':'','toppings':[],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
def life(n):json.dump({'days':{today:{'n':n,'m':1000*n}}},open(PD+'/analytics-days-47.json','w'))
def kitchen(m):json.dump({'minutes':m,'updated_at':None,'auto':False},open(PD+'/wait-47.json','w'))
def special(x):json.dump({'47':x},open(PD+'/%s'%HF,'w'))
HF=re.search(r"const PP203900_HOURS='([^']+)'",open(WEB+'/auth/os-trykis2-v203900.php').read()).group(1)
def M(l='et'):
    c,h,hd=req({},'m.php?c='+C+'&l='+l);assert c==200 and not bad(h),h[:600]
    x=re.search(r'<div class="pr58[^"]*">.*?</div>',h);return (html.unescape(x.group(0)) if x else ''),h,hd
site();life(3);kitchen(20)
s,h,hd=M();check('open: the minutes of the kitchen and the closing time',s.startswith('<div class="pr58"><b>Praegu umbes 20 min</b><span>Lahti kuni 00:00</span>'),s)
check('in Russian and English','Сейчас около 20 мин' in M('ru')[0] and 'Открыто до 00:00' in M('ru')[0] and 'About 20 min right now' in M('en')[0])
check('still no cookie, only our own script',not hd.get('Set-Cookie') and "script-src 'self'" in hd['Content-Security-Policy'] and h.count('<script')==1 and 'assets/lauamenuu-v205800.js' in h and 'style="' not in h)
check('share button: a link with a language, hidden without script','id="saada" hidden data-u="m.php?c='+C+'&amp;l=et"' in h and 'Saada menüü sõbrale' in h,h[-900:])
os.remove(PD+'/wait-47.json');check('the kitchen has set nothing: minutes of the site','umbes 35 min' in M()[0])
kitchen(20);life(0);s=M()[0];check('no sign of life: hours yes, minutes no','umbes' not in s and 'Lahti kuni' in s,s)
life(3);site(closed=True);s=M()[0];check('KINNI on the site: nothing is said',s=='',s)
site(at=int(time.time())-3600);s=M()[0];check('old copy of the site: hours only','umbes' not in s and 'Lahti kuni' in s,s)
site();special({D(0):'kinni',D(1):'11:00–18:00'});s,h,_=M();check('special day: closed today, opens tomorrow by the special hours','ki58' in s and 'Kinni, avame homme kell 11:00' in s and 'umbes' not in s,s)
d=T0+datetime.timedelta(1);check('special days are in the list of hours','<dt>%d.%02d</dt><dd>11:00–18:00</dd>'%(d.day,d.month) in h,h[-1500:])
special({D(0):'kinni',D(1):'kinni'});check('closed today and tomorrow: the next day it opens',re.search(r'<span>Kinni, avame [ETKNRLP] kell \d\d:\d\d</span>',M()[0]) and 'avame homme' not in M()[0],M()[0])
special({D(0):'00:00–23:59'});s=M()[0];check('special day: open until its own time','Lahti kuni 23:59' in s and 'umbes 20 min' in s,s)
special({});site(hours=[]);check('hours unknown: no strip',M()[0]=='',M()[0])
site()
HR=[{'days':[5],'mode':'range','fromHour':10,'toHour':2},{'days':[6],'mode':'range','fromHour':11,'toHour':21},{'days':[7],'mode':'closed'}]
fs=re.search(r"foreach\((\['bootstrap'.*?\]) as",open(WEB+'/m.php').read()).group(1)
def at(day,hm):
    code='foreach('+fs+' as $f)require_once $argv[1]."/auth/$f.php";$n=new DateTimeImmutable($argv[2],new DateTimeZone("Europe/Tallinn"));echo strip_tags(pp205800_strip(pp205800_now(47,$n),"et"));'
    return subprocess.run(['php','-r',code,WEB,day+' '+hm],capture_output=True,text=True).stdout
site(hours=HR,at=int(time.time()));FR,SA,SU='2027-03-05','2027-03-06','2027-03-07'
w=[at(FR,'09:59'),at(FR,'10:00'),at(FR,'23:30'),at(SA,'01:59'),at(SA,'02:00'),at(SA,'20:59'),at(SA,'21:00'),at(SU,'12:00')]
check('the clock: before, open, after midnight, next days unknown',w==['Kinni, avame kell 10:00','Lahti kuni 02:00','Lahti kuni 02:00','Lahti kuni 02:00','Kinni, avame kell 11:00','Lahti kuni 21:00','','Täna kinni'],w)
w=at('2027-12-24','12:00');check('a holiday without own hours: told that the hours may differ',w=='Lahti kuni 02:00Täna on püha, kellaajad võivad erineda.',w)
special({'2027-12-24':'10:00–15:00'});w=at('2027-12-24','12:00');check('a holiday with own hours: those hours, no remark',w=='Lahti kuni 15:00',w);special({})
# the hall screen
E1='e0123456789abcdef';V='v0123456789abcdef';json.dump({'k':{'aaaaaaaa':{'n':'Kava','c':V,'l':[{'i':'aaaaaa','t':'pitsad','s':12,'a':'','b':'','d':'all','to':'','x':''}]}},'s':{'bbbbbbbb':{'c':E1,'id':47,'k':'aaaaaaaa','n':'Saal'}},'m':{},'p':{}},open(PD+'/os-ekraanid-v203800.json','w'))
site();life(3);kitchen(20)
def J(k=E1):
    c,x,_=req({},'tv.php?j=1&c='+k);assert c==200,(c,x[:300]);return json.loads(x)
a=J();kitchen(40);b=J();check('screen: the minutes come with every poll, the programme does not restart',a['o']==20 and b['o']==40 and a['v']==b['v'],(a.get('o'),b.get('o')))
check('screen: a bare link of a programme names no pizzeria, so no minutes',J(V)['o'] is None and J(V)['l'])
life(0);check('screen: no sign of life, no minutes',J()['o'] is None)
check('screen: old browser syntax',not re.search(r'\?\.|=>|\basync\b|`|\blet\b|\bconst\b',re.sub(r'/\*.*?\*/','',open(WEB+'/assets/ekraan-v203800.js').read(),flags=re.S)))
bad_n=res.count(False);print('%d/%d'%(res.count(True),len(res)));sys.exit(1 if bad_n else 0)
