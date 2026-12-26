# 20.52: is a campaign ready (206), one order for a print shop (208). Local files only.
# Run after tests/api/setup.sh.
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

def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-partner-v201000","os-aasta-v201100","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>61,'name'=>'Pappa Sõpruse']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time());T=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2))).date();D=lambda k:str(T+datetime.timedelta(k))
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'},'kose':{'n':'Kose','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
def menu(s,c):json.dump({'at':n,'d':{'pizzas':[{'n':'Pepperoni','c':c,'t':['Juust'],'l':[],'hh':False,'free':0}],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-%s.json'%s,'w'))
menu('kolde-selver',790);menu('kose',850)
KF=PD+'/os-kampaaniad-v19950.json';VF=PD+'/os-valmis-v205200.json';OF=PD+'/os-tellimus-v205200.json';TF=PD+'/owner-tasks-v1881.json'
def camp(**x):return {'t':'Kuu <pitsa>','d':'','p':'7,90 €','was':'','pic':'pepperoni','cost':0,'task':'','at':1,'rc':'','tn':'Pepperoni','from':D(2),'to':D(20),'ids':[47,65],**x}
json.dump({'k':{'aaaaaaa1':camp(),'12345678':camp(t='Hiljem',**{'from':D(9)}),'aaaaaaa3':camp(t='Mustand',dr=1)}},open(KF,'w'))
json.dump({'k':{'abcd0001':{'n':'Kava','c':'v'+'a'*16,'l':[]}},'s':{'s1':{'c':'e'+'a'*16,'id':47,'n':'Kassa kohal','k':'abcd0001'}},'m':{},'p':{}},open(PD+'/os-ekraanid-v203800.json','w'))
SEEN=PD+'/os-ekraanid-seis-v203800.json';json.dump({'s1':[n-100,1920,1080]},open(SEEN,'w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
P=lambda k='aaaaaaa1':req(o,'os/?v=kampaaniad&k='+k)[1]
box=lambda h:{re.search(r'<b>([^<]+)<',x).group(1):(re.match(r'(\w+)52"',x).group(1),re.sub(r'<[^>]+>','',re.search(r'<small>(.*?)</small>',x).group(1))) for x in h.split('id="valmis52"')[1].split('</ul>')[0].split('<li class="')[1:]}
h=P();T0=csrf(h);b=box(h);clean=lambda h:not bad(h) and ' style="' not in h.split('<main')[1]
check('206: four rows, 3 are missing',clean(h) and list(b)==['Plakat','Ekraanid','Hind kodulehel','Köök teab'] and 'Puudu 3' in h,b)
check('206: the screen shows it by itself',b['Ekraanid'][0]=='ok' and '1 / 1' in b['Ekraanid'][1],b)
check('206: the price of one pizzeria is different',b['Hind kodulehel'][0]=='todo' and 'Sama 1 / 2' in b['Hind kodulehel'][1] and '8,50 €: Kose' in b['Hind kodulehel'][1] and 'Kampaanias 7,90' in b['Hind kodulehel'][1],b)
check('206: in the bell, only the one that starts soon',h.count('Kampaania pole valmis')==1 and 'Kuu &lt;pitsa&gt;' in h.split('<main')[0],h.split('<main')[0][-900:])
def post(jar=None,tok=None,**x):
    r=req(o if jar is None else jar,'os/',{'action':'vl52','csrf':T0 if tok is None else tok,'k':'aaaaaaa1',**x});return r[2].get('Location','')
check('206: poster is on the wall','ok52=1' in post(what='plakat') and box(P())['Plakat'][0]=='ok');post(what='plakat',off=1);check('206: tick taken back',box(P())['Plakat'][0]=='todo' and json.load(open(VF)) in({},[]))
s=re.search(r'name="s" value="(\w{16})"',P()).group(1);post(what='hind',s=s);b=box(P());check('206: price looked at',b['Hind kodulehel'][0]=='ok' and 'Sinu vaadatud' in b['Hind kodulehel'][1],b)
menu('kose',900);check('206: the price changed: the tick is gone',box(P())['Hind kodulehel'][0]=='todo');menu('kose',790);b=box(P());check('206: the same price needs no tick',b['Hind kodulehel'][0]=='ok' and 'Sama 2 / 2' in b['Hind kodulehel'][1],b)
os.rename(SM+'/peetri-m-kose.json',SM+'/x');r=php('foreach(["os-kampaania-v19950","os-trykis-v203400","os-ekraanid-v203800"] as $f)require_once "'+WEB+'/auth/$f.php";$r=pp19950_all()["aaaaaaa1"];foreach(pp205200_checks("aaaaaaa1",$r,new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")),fn($i)=>$i===47?"Kolde Selver":"Kose",false) as $x)if($x["id"]==="hind")echo $x["st"],"|",$x["text"];')
os.rename(SM+'/x',SM+'/peetri-m-kose.json');check('206: no copy of a menu is said, not guessed',r.startswith('todo|') and 'koopiat pole: Kose' in r,r)
l=post(what='kook');t=json.load(open(TF))['t'];k=json.load(open(KF))['k']['aaaaaaa1']['task'];check('206: sent to the kitchens once','ok52=kook' in l and list(t)==[k] and t[k]['to']==[47,65] and '7,90 €' in t[k]['t'],(l,t));check('206: not twice','viga' in post(what='kook') and len(json.load(open(TF))['t'])==1)
t[k]['done']={'47':{'at':n,'by':'Mari'}};json.dump({'t':t},open(TF,'w'));b=box(P());check('206: who has not read it',b['Köök teab'][0]=='wait' and '1 / 2' in b['Köök teab'][1] and 'Kose' in b['Köök teab'][1] and 'Kolde' not in b['Köök teab'][1],b)
json.dump({'s1':[n-90000,1920,1080]},open(SEEN,'w'));b=box(P());check('206: a screen silent for a day',b['Ekraanid'][0]=='todo' and 'Kassa kohal' in b['Ekraanid'][1],b);json.dump({'s1':[n,1920,1080]},open(SEEN,'w'))
check('206: a draft has no list','id="valmis52"' not in P('aaaaaaa3') and 'viga' in post(what='kook',k='aaaaaaa3'))
h=req(o,'os/?v=kampaaniad')[1];check('206: words in the list of campaigns',clean(h) and h.count('class="w52"')==2,h.count('class="w52"'))
x=open(KF).read()+str(json.load(open(VF)) if os.path.exists(VF) else '');post(tok='x',what='plakat');post(jar={},what='plakat');check('206: no token, no login: nothing changes',x==open(KF).read()+str(json.load(open(VF)) if os.path.exists(VF) else ''))
# 208
h=req(o,'os/?v=trykised')[1];check('208: the button on Trükised','osa=tellimus' in h and clean(h))
h=req(o,'os/?v=trykised&osa=tellimus&k=aaaaaaa1')[1];A=re.findall(r'data-a="([^"]+)" data-u="([^"]+)"[^>]*data-p="([^"]+)"',h);check('208: the page: campaigns and sheets, no draft',clean(h) and {'k-12345678-peetri','k-aaaaaaa1-peetri','menuu','retseptid'}<={a[0] for a in A} and 'Mustand' not in h,A)
check('208: bonuses only for Peetri',dict((a,p) for a,_,p in A)['boonus']=='47,65');check('208: the campaign and its pizzerias are chosen',len(re.findall(r'<input type="checkbox"[^>]* checked>',h.split('id="tl52"')[1]))==3,re.findall(r'<[^>]* checked>',h))
for a,u,p in A[:1]+[x for x in A if x[0] in('menuu','laud','kleebis')]:
    r=req(o,'os/?'+u.replace('&amp;','&')+'47')[1];check('208: a sheet is on its page: '+a,'class="sh34' in r or 'class="pl95' in r)
def order(R,tok=None,jar=None):
    r=req(o if jar is None else jar,'os/',{'action':'tl52','csrf':T0 if tok is None else tok,'r':json.dumps(R)})[1]
    try:return json.loads(r)['ok']
    except Exception:return False
ok=order([{'o':'k-aaaaaaa1-peetri','s':'A2','c':{'47':2,'65':1,'99':5}},{'o':'kleebis','s':'kleebis','c':{'47':500}},{'o':'menuu','s':'A2','c':{'47':1}},{'o':'../x','s':'A4','c':{'47':1}},{'o':'ajad','s':'A4','c':{'47':-3}}]);J=list(json.load(open(OF)).values())
check('208: only correct rows are kept',ok and len(J)==1 and [(r['o'],r['s'],r['c']) for r in J[0]['r']]==[('plakat','A2',{'47':2,'65':1}),('kleebis','kleebis',{'47':500})],J)
b=box(P());check('208→206: the poster is ordered',b['Plakat'][0]=='wait' and 'saabumist pole' in b['Plakat'][1],b);oid=list(json.load(open(OF)))[0]
h=req(o,'os/?v=trykised&osa=tellimus')[1];check('208: the order in the list',clean(h) and 'Pole saabunud' in h and ', plakat A2 3 tk' in h,h[-900:])
req(o,'os/',{'action':'tl52b','csrf':T0,'id':oid,'what':'kohal'});b=box(P());check('208→206: it has arrived','Tuli trükikojast' in b['Plakat'][1] and 'Kohal ' in req(o,'os/?v=trykised&osa=tellimus')[1],b)
x=open(OF).read();check('208: nothing without a token, a login or correct data',not order([{'o':'ajad','s':'A4','c':{'47':1}}],tok='x') and not order([{'o':'ajad','s':'A4','c':{'47':1}}],jar={}) and not order('zz') and not order([]) and open(OF).read()==x)
req(o,'os/',{'action':'tl52b','csrf':T0,'id':oid,'what':'del'});check('208: deleted',not json.load(open(OF)) and box(P())['Plakat'][0]=='todo')
check('without a login there is no page','tl52' not in req({},'os/?v=trykised&osa=tellimus')[1])
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
