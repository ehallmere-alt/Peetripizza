# 21.0.53: campaign hours, contracts, exam, holiday hours, damaged files. Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
from datetime import date,timedelta
o=login('omanik-test-123');c,h,_=req(o,'os/?v=punktid');T=csrf(h)
P=lambda **d:L(req(o,'os/',{'csrf':T,**d})[2])
def php(code,*a):
    p=subprocess.run(['php','-r','$_SERVER["HTTP_HOST"]="x.test";$_SERVER["HTTPS"]="on";date_default_timezone_set("Europe/Tallinn");chdir($argv[1]);require_once "auth/bootstrap.php";'+code,WEB,*a],capture_output=True,text=True);return p.stdout+p.stderr
J=lambda f:json.load(open(PD+'/'+f)) if os.path.exists(PD+'/'+f) else {}
W=lambda f,x:json.dump(x,open(PD+'/'+f,'w'))
t=date.today();d=lambda n:(t+timedelta(days=n)).isoformat();ok=lambda l:(re.search(r'ok95=(\w+)',l) or [0,''])[1]
K='os-kampaaniad-v19950.json';kids=lambda:(J(K).get('k') or {})
camp=lambda **x:P(action='k95',t='Test',d='Suur pitsa',p='9,90',**{'from':d(1),'to':d(8),'grp':'valitud','ids[]':'47',**x})
# --- campaigns
check('one time without the other: refused, nothing saved',ok(camp(h1='16:00'))=='hours' and not kids())
check('until earlier than from: refused',ok(camp(h1='18:00',h2='11:00'))=='hours' and not kids())
wd=str((t+timedelta(days=5)).isoweekday());check('a weekday that is not in the dates: refused',ok(camp(**{'to':d(2),'wd[]':wd}))=='wdays' and not kids())
h=req(o,'os/?v=kampaaniad&uus=1&ok95=hours')[1];check('… and the page says why','Kirjuta mõlemad kellaajad' in h and not bad(h))
l=camp(h1='16:00',h2='00:00',**{'wd[]':wd});k=re.search(r'k=(\w{8})',l)[1];r=kids()[k];h=req(o,'os/?v=kampaaniad&k='+k)[1]
check('until midnight is kept and reads «16–24»',r['h1']=='16:00' and r['h2']=='23:59' and '16–24' in h and not bad(h),(r,l))
raw=open(PD+'/'+K).read();open(PD+'/'+K,'w').write(raw[:len(raw)//2]);camp();b=glob.glob(PD+'/'+K+'.vigane-*')
check('damaged OS file: put aside, not lost',(len(b)==1 and open(b[0]).read()==raw[:len(raw)//2] and len(kids())==1) or (k in kids() and len(kids())==2),(b,kids())) # or brought back from the daily copy
# --- contracts and suppliers
fr=lambda **x:P(action='fr-save',**x);F='frantsiis-v19280.json'
l=fr(s='lepingud',id='',pid=47,start=d(30),end=d(1));check('contract that ends before it starts: refused','err=frorder' in l and not J(F).get('lepingud'),l)
fr(s='lepingud',id='',pid=47,start=d(-30),end=d(1),pay='5%');h=req(o,'os/?v=fr&s=lepingud')[1];hub=req(o,'os/?v=frantsiis')[1]
check('one day left, one contract','veel 1 päev<' in h.replace(' · 5%','<') and '1 leping ·' in hub and '1 lepingut' not in hub and not bad(h+hub) and bal(h),re.findall(r'.{60}lõpeb.{40}|veel 1.{20}',h+hub))
fr(s='lepingud',id='',pid=65,start=d(-300),end=d(-1));hub=req(o,'os/?v=frantsiis')[1];check('an ended contract is «on lõppenud», not «lõpeb varsti»','1 lõpeb varsti · 1 on lõppenud' in hub)
fr(s='partnerid',id='',title='Näidis',email='a@b.ee',web='b.ee');i=list(J(F)['partnerid'])[-1];l=fr(s='partnerid',id=i,title='Näidis 2',email='a@@b',web='kaks sona')
r=J(F)['partnerid'][i];h=req(o,'os/?v=fr&s=partnerid&id='+i+'&muuda=1&err=frval')[1];check('wrong e-mail and web: the old ones stay, it is said',r['title']=='Näidis 2' and r['email']=='a@b.ee' and r['web']=='https://b.ee' and 'err=frval' in l and 'jäi endiseks' in h,(r,l))
fr(s='pakkumised',id='',title='Pakkumine',until=d(20),text='Pikkasona '*30);h=req(o,'os/?v=fr&s=pakkumised')[1];check('a long offer ends at a word with …','Pikkasona…</small>' in h)
# --- who passed a lesson
fr(s='koolitus',id='',title='Tund',text='x');les=list(J(F)['koolitus'])[-1];D='frantsiis-koolitus-v19280.json'
for n in ('Mari','Jaan','Kati'):P(action='kl-add',l=les,p=47,n=n)
h=req(o,'os/?v=fr&s=koolitus&id='+les)[1];f=lambda n:dict(re.findall(r'name="(\w+)" value="([^"]*)"',[x for x in re.findall(r'<form.*?</form>',h,re.S) if 'kl-del' in x and 'value="%s"'%n in x][0]))
a,b=f('Mari'),f('Jaan');req(o,'os/',a);req(o,'os/',b);check('two old pages remove their own people, not the neighbour',[x['n'] for x in J(D)[les]]==['Kati'],J(D))
req(o,'os/',b);check('a second tap removes nobody else',[x['n'] for x in J(D)[les]]==['Kati'])
# --- exam
q=re.findall(r'name="(q\[\d+\]\[\d\])"[^>]*?(?:value="([^"]*)"|>([^<]*)</textarea>)',req(o,'os/?v=eksam&osa=kysimused')[1]);import html as H
P(action='ks43',what='q',kinnita='1',**{'pass':'8'},**{a:H.unescape(b or c) for a,b,c in q});h=req(o,'os/?v=eksam&osa=tee')[1]
A={};[A.setdefault(a,b) for a,b in re.findall(r'name="(a\[\d+\])" value="(\w+)"',h)];ver=re.search(r'name="ver" value="(\w+)"',h)[1];T2=csrf(h)
E=[L(req(o,'os/',{'csrf':T2,'action':'ks43','what':'tee','n':'Mari','pid':47,'ver':ver,**A})[2]) for _ in (1,2)];check('exam: a double tap is one result',len(J('os-eksam-v204400.json')['r'])==1 and E[0]==E[1] and '&r=' in E[0],E)
# --- hours of a holiday
Z=J('os-ajad-v203900.json') if os.path.exists(PD+'/os-ajad-v203900.json') else {};h=req(o,'os/?v=trykised&osa=ajad&id=47')[1];day=re.search(r'name="m\[([\d-]+)\]"',h)[1]
sp=lambda:json.loads(php('require_once "auth/owner-more-v1881.php";require_once "auth/os-trykis2-v203900.php";echo json_encode(pp203900_special(47));'))
S=lambda a,b:P(action='tr-ajad',id=47,**{'m[%s]'%day:'lahti','a[%s]'%day:a,'b[%s]'%day:b})
S('10:00','16:00');l=S('11:00','');check('half a time: the holiday keeps what it had',sp().get(day)=='10:00–16:00' and 'ok39=aeg' in l,(sp(),l))
l=S('12:00','12:00');check('the same time twice is not a time',sp().get(day)=='10:00–16:00' and 'ok39=aeg' in l)
X=lambda s:php('require_once "auth/os-otsus-v201000.php";echo pp215300_span($argv[2]);',s);check('10–16 and 10:00–16:00 are one time',X('10–16')==X('10:00–16:00') and X('08:00–00:00')==X('8–24')!=X('8:30–24'),(X('08:00–00:00'),X('8–24')))
# --- presentation, reports
base=dict(re.findall(r'<input type="text" name="(\w+)" value="([^"]*)"',req(o,'os/?v=esitlus&muuda=1')[1]));l=P(action='es-save',**{**base,'tag':'Uus lause','cmail':'marko@@x'});h=req(o,'os/?v=esitlus&muuda=1&err=2')[1]
check('presentation: a wrong e-mail does not erase the old one','err=2' in l and 'value="marko@peetripizza.ee"' in h and 'Uus lause' in h and 'jäi endiseks' in h,l)
check('closed site: «vähemalt» when a part could not be counted',php('require_once "auth/os-kinni-v205200.php";echo pp205200_n(3.2),"|",pp205200_n(3.2,true),"|",pp205200_n(.4,true);')=='umbes 3 tellimust|vähemalt 3 tellimust|alla 1 tellimuse')
G=lambda s:php('require_once "auth/sell-v19360.php";echo preg_match(PP19360_DRINK,$argv[2]);',s);check('Kalifornia is not a drink, kali is',G('Kalifornia rull')=='0' and G('Kali 0.5')=='1' and G('Linnuse kali')=='1')
for f,x in (('os-schedule-v1898.json','require_once "auth/schedule-v1898.php";echo pp1898_save(47,[1=>"11:00"],[1=>"20:00"],[]);'),('sell-v19360.json','require_once "auth/sell-v19360.php";echo pp19360_set(47,[5],[])?"":"x";')):
    open(PD+'/'+f,'w').write('{"65":{"1"');e=php(x);check('damaged '+f+': aside, the new one is saved',e.split(']')[-1].strip() in ('','%s damaged, put aside'%f) and '47' in J(f) and len(glob.glob(PD+'/'+f+'.vigane-*'))==1,e)
for v in ('kohad','aruanne','hinnad','esitlus','muuk&id=47','kampaaniad&osa=omahind'):
    c,h,_=req(o,'os/?v='+v);check('page '+v,c==200 and not bad(h) and bal(h),h[-400:])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
