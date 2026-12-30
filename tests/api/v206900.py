# 20.69: partners — one question by personal links (291), six letters (292), the pack for a new pizzeria (293). Nothing is sent.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode('utf-8','replace');hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode('utf-8','replace');hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>900011,'name'=>'Mere pst']];")
now=datetime.datetime.now(datetime.timezone.utc);n=int(time.time())
def L(i,name,reg):return {'id':i,'name':name,'region':reg}
json.dump({'at':n,'items':[L(47,'Kolde Selver','Tallinn'),L(65,'Kose','Kose'),L(9,'Aardla','Tartu'),L(12,'Veeriku','Tartu'),L(64,'Vudila Go','Tartu'),L(2,'Saaremaa (Auriga)','Saaremaa'),L(18,'Viimsi','Viimsi'),L(99,'<b>Uus</b>','Kuu')]},open(PD+'/pizzeria-list.json','w'))
json.dump({'at':n,'items':[L(900011,'Mere pst','Tallinn')]},open(PD+'/pizzeria-list-pappa.json','w'))
json.dump({'at':n,'rows':{'47':{'wait':30,'closed':True,'hours':[],'phone':'','toppings':[],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
day=lambda k:(datetime.datetime.now()-datetime.timedelta(days=k)).strftime('%Y-%m-%d')
json.dump({'days':{day(2):{'n':10,'m':123400,'p':12},day(45):{'n':10,'m':999900}}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{day(3):{'n':2,'m':5000,'p':2}}},open(PD+'/analytics-days-65.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
get=lambda q,j=o:req(j,'os/?v='+q)[1]
def post(j,action,**k):
    d={'csrf':j['t'],'action':action};d.update(k);return req(j,'os/',d)[2].get('Location','')
import calendar
now0=datetime.datetime.now();prev=(now0.replace(day=1)-datetime.timedelta(days=1));PM=prev.strftime('%Y-%m')
ahead=lambda k:day(-k)
F=PD+'/os-kysimus-v206900.json';M=PD+'/os-kirjad-v206900.json';J=lambda f:json.load(open(f));main=lambda h:h.split('<main')[1].split('</main')[0]
import html as H,io
W=lambda name,d:json.dump(d,open(PD+'/'+name,'w'))
A='aaaa0001';B='aaaa0002'
h=get('frantsiis');o['t']=csrf(h)
h=get('votjad&osa=kysimus');check('question: partners first',not bad(h) and 'Lisa enne partnerid' in h and 'name="t"' not in main(h),h[-400:])
W('os-votjad-v205900.json',{'v':{A:{'n':'Tamme Toit OÜ','reg':'123','c':'Tiina','ph':'','e':'tiina@example.com','pids':[47,65],'at':n},B:{'n':'Kose <i>OÜ','reg':'','c':'','ph':'','e':'','pids':[900011],'at':n}}})
h=get('votjad');check('list: three tools',not bad(h) and all('osa='+k in h for k in['kysimus','kirjad','pakk']) and 'os-votjad-v206900.css' in h)
check('empty question is refused',post(o,'fa69',what='ask',t='  ').endswith('ok69=tyhi') and not os.path.exists(F))
check('asked',post(o,'fa69',what='ask',t='Kas teeme <b>jaanuaris</b> sama?').endswith('ok69=kysitud'));Q=list(J(F)['q'])[0]
check('the key of the links is encrypted',J(F)['q'][Q]['s'].startswith('pv1:'),J(F))
h=get('votjad&osa=kysimus');m=main(h);L=re.findall(r'/vastus\.php\?k=([a-f0-9]{40})',m)
check('page: a personal link for each, mail only where there is an address',not bad(h) and len(set(L))==2 and m.count('href="mailto:')==1 and 'Vastamata 2' in m and '<b>jaanuaris' not in m and '<i>OÜ' not in m and 'style="' not in m,m[:900])
K={k[8:16]:k for k in L}
j={};c,p,hd=req(j,'vastus.php?k='+K[A]);check('link: the question, two buttons, no cookie, no script',c==200 and not bad(p) and p.count('<button')==2 and 'Tamme Toit OÜ' in p and not j and not hd.get('Set-Cookie') and '<script' not in p,p[-500:])
check('opening changes nothing',not J(F)['q'][Q]['a'])
c,p,hd=req({},'vastus.php?k='+K[A],{'v':'jah'});check('answer',c==303 and J(F)['q'][Q]['a'][A]['v']=='jah' and 'Sinu vastus: <b>Jah' in req({},'vastus.php?k='+K[A])[1])
req({},'vastus.php?k='+K[A],{'v':'ei'});check('answer may be changed',J(F)['q'][Q]['a'][A]['v']=='ei')
req({},'vastus.php?k='+K[A],{'v':'võib-olla'});check('only jah or ei',J(F)['q'][Q]['a'][A]['v']=='ei')
fake=[K[A][:8]+B+K[A][16:],K[A][:-1]+('0' if K[A][-1]!='0' else '1'),'x','',K[A]+'0']
check('a changed key opens nothing',all(req({},'vastus.php?k='+k)[0]==404 for k in fake) and [req({},'vastus.php?k='+k,{'v':'jah'}) for k in fake] and list(J(F)['q'][Q]['a'])==[A])
m=main(get('votjad&osa=kysimus'));check('OS: who answered, who did not','Ei 1' in m and 'Vastamata 1' in m and K[A] not in m and K[B] in m and '1 vastamata' in get('votjad'))
post(o,'fa69',what='end',q=Q);req({},'vastus.php?k='+K[B],{'v':'jah'});m=main(get('votjad&osa=kysimus'))
check('closed: no more answers','Küsimus on suletud' in req({},'vastus.php?k='+K[B])[1] and list(J(F)['q'][Q]['a'])==[A] and 'ei vastanud' in m and K[B] not in m)
check('delete asks first','ok69' not in post(o,'fa69',what='del',q=Q) and Q in J(F)['q'] and post(o,'fa69',what='del',q=Q,sure='1').endswith('ok69=del') and req({},'vastus.php?k='+K[B])[0]==404)
# letters
h=get('votjad&osa=kirjad');check('six letters, all drafts',not bad(h) and main(h).count('osa=kirjad&amp;k=')==6 and 'Mustand, loe läbi ja kinnita <span>6<' in h and not os.path.exists(M))
KS=['tere','arve','kontroll','kampaania','hind','onnitlus'];hs={k:get('votjad&osa=kirjad&k='+k+'&f='+A) for k in KS}
check('a draft can not be used',all(not bad(x) and 'kb69' not in x and 'Kinnita tekst' in x for x in hs.values()))
form=lambda x:(H.unescape(re.search(r'name="s"[^>]*value="([^"]*)"',x).group(1)),H.unescape(re.search(r'<textarea name="b"[^>]*>(.*?)</textarea>',x,re.S).group(1)))
D={k:form(x) for k,x in hs.items()}
check('an unknown place is refused',post(o,'fa69',what='text',k='tere',s='A',b='Tere {summa}',kinnita='1').endswith('ok69=koht') and not os.path.exists(M))
check('all six confirmed as they are',all(post(o,'fa69',what='text',k=k,s=s,b=b,kinnita='1').endswith('ok69=kinnitatud') for k,(s,b) in D.items()) and 'Kinnitatud <span>6<' in main(get('votjad&osa=kirjad')))
def letter(q):
    x=get('votjad&osa=kirjad&'+q);assert not bad(x),q
    m=re.search(r'<textarea id="kb69"[^>]*>(.*?)</textarea>',x,re.S);return H.unescape(m.group(1)) if m else '',x
b,x=letter('k=tere&f='+A);check('greeting: name and pizzerias',b.startswith('Tere, Tiina!') and 'Kolde Selver, Kose' in b and '{' not in b and 'mailto:tiina%40example.com?subject=Tere%20tulemast' in x,b)
b,x=letter('k=tere&f='+B);check('no contact: the company name, no address','Kose' in b and 'mailto:?subject=' in x and 'E-posti pole kirjas' in x)
b,x=letter('k=arve&f='+A);check('invoice: says there is none',b=='' and 'arvet veel pole' in x)
inv=lambda m,s,st='ok':{'pid':47,'m':m,'st':st,'date':'2026-12-01','due':'2026-12-15','s':{},'b':{'name':'B','reg':'123'},'row':'','sub':'','net':s,'vat':0,'tax':0,'sum':s,'at':n}
W('os-arved-v19960.json',{'a':{'2026-001':inv('2026-10',10000),'2026-002':inv('2026-11',92050),'2026-003':inv('2026-11',777,'void')}})
b,x=letter('k=arve&f='+A);check('invoice: the newest valid one','2026-002 (november 2026)' in b and '920,50 €' in b and '15.12.2026' in b and 'pdf=2026-002' in x,b)
b,x=letter('k=kontroll&f='+A+'&paev=2027-01-12');check('visit: needs the time',b=='' and 'Täida kõik väljad' in x)
b,x=letter('k=kontroll&f='+A+'&paev=2027-01-12&kell=14:30');check('visit: day and time','12.01.2027 kell 14:30' in b,b)
W('os-kampaaniad-v19950.json',{'k':{'cccc0001':{'t':'Suur pitsa','p':'7,90 €','from':day(-3),'to':day(-9),'ids':[47],'at':n},'cccc0002':{'t':'Vana','from':day(30),'to':day(20),'ids':[47],'at':n}}})
b,x=letter('k=kampaania&f='+A+'&kp=cccc0001');check('campaign: from Kampaaniad, not the old ones','Suur pitsa 7,90 €' in b and 'cccc0002' not in x,b)
b,x=letter('k=hind&f='+A+'&alates=2027-02-01&muutus='+urllib.parse.quote('suur pitsa {nimi} <b>10,90 €'));check('price: the words of the owner stay words','Alates 1.02.2027' in b and '{nimi}' in b and '<b>' not in b,b)
b,x=letter('k=onnitlus&f='+A+'&puhul='+urllib.parse.quote('uue aasta puhul'));check('congratulation','Palju õnne uue aasta puhul!' in b,b)
post(o,'fa69',what='text',k='tere',s='Uus',b='Uus tekst',kinnita='0');check('changed as a draft: closed again',letter('k=tere&f='+A)[0]=='')
# pack
h=get('votjad&osa=pakk');check('pack: choose a pizzeria',not bad(h) and 'pk69' not in h)
h=get('votjad&osa=pakk&id=47');m=main(h);fs=json.loads(H.unescape(re.search(r'data-f="(\[.*?\])"',m).group(1)))
check('pack: parts and files that exist',not bad(h) and 'os-trykikoda-v204500.js' in h and m.count('type="checkbox"')==9 and len(fs)>10 and all(os.path.isfile(WEB+'/assets/'+u[10:]) for u,_ in fs) and all(x.split('/')[0] in('logod','fotod','kiri') for _,x in fs),fs[:3])
c,bk,hd=req(o,'os/?v=votjad&osa=pakk&fail=raamat&b=peetri');im=re.findall(r'<img[^>]* src="([^"]{0,30})',bk)
check('the book is one file',c==200 and 'attachment' in hd.get('Content-Disposition','') and not bad(bk) and bk.startswith('<!doctype html') and 'Sisukord' in bk and im and all(x.startswith('data:image/') for x in im) and 'csrf' not in bk and '../assets' not in bk and 'noprint"' not in bk,im[:5])
check('Andmed names the data','Küsimus partneritele' in get('pitseeriad'))
subprocess.run(['php','-r','file_put_contents($argv[1],json_encode(["list"=>[str_repeat("d",12)=>["name"=>"J","hash"=>password_hash("juhataja-99",PASSWORD_DEFAULT),"ids"=>[47],"at"=>0]]]));',PD+'/os-managers-v1894.json'],check=True)
mj={};c,h,_=req(mj,'os/');req(mj,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-99'});mj['t']=csrf(get('frantsiis',mj))
# the class and the form, not a bare «fa69»: four hex signs can turn up by chance in the random csrf of the page
jp=[k for k in['kysimus','kirjad','pakk'] if re.search(r'k95 fa69|value="fa69"',get('votjad&osa='+k,mj))]
jb='Sisukord' in get('votjad&osa=pakk&fail=raamat&b=peetri',mj);jl=post(mj,'fa69',what='ask',t='X')
check('Juhataja: nothing of it',not jp and not jb and jl=='./' and not J(F)['q'],(jp,jb,jl))
check('nobody without a login','Sisukord' not in req({},'os/?v=votjad&osa=pakk&fail=raamat&b=peetri')[1])
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
