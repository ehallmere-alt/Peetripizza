# 19.58: Robinsoni OS → Tooted (owner 19.12 «Го все», six items): Täna otsas, no Ei müü / unnamed, one line, Võta kodulehelt,
# page order + «Mida müüb» in Pitseeriad, «Mida müüdi» tabs. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,time,sys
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
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    try:r=op.open(urllib.request.Request(BASE+path,data=body,headers=h));code=r.status;t=r.read().decode();hd=r.headers
    except urllib.error.HTTPError as e:code=e.code;t=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for pid in (47,65):
    days={(today-datetime.timedelta(days=i)).isoformat():{'n':10,'m':18000,'mn':10,'p':12,'h':{'12':10},'z':{'Margherita':5,'Pepsi 0,5 l':3,'Küüslaugukaste':2}} for i in range(0,10)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
now=int(time.time());D=86400
json.dump({'toppings':{'1':'Ananass','2':'Bataat','3':'Edam'},'products':{'3':'Fanta 0,5 l','4':'Tiramisu','5':'Sprite 0,5 l'}},open(PD+'/site-catalog-v1842.json','w'))
row=lambda t,p:{'wait':20,'closed':False,'hours':[],'phone':'','toppings':t,'products':p}
json.dump({'at':now+3600,'rows':{'47':row([1,2,99],[3,4]),'65':row([],[])}},open(PD+'/owner-site-v1847.json','w'))
# 47: Ananass off since 1 h (today), Bataat off when we started 8 days ago, Fanta off 8 days, Tiramisu «Ei müü», id 99 has no name
json.dump({'47':{'t1':now-3600,'t2':-(now-8*D),'p3':now-8*D,'p4':now-3600,'t99':now-3600}},open(PD+'/site-missing-since-v19580.json','w'))
json.dump({'47':{'toppings':[],'products':[4],'at':now}},open(PD+'/sell-v19360.json','w'))
json.dump({'marks':{'Joogid|Sprite 0,5 l':now-60,'Joogid|Vana jook':now-9*D},'at':now},open(PD+'/otsas-v19360-65.json','w'))
o={};c,h=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h=req(o,'os/?v=tooted&p=7')
check('Tooted opens, 19.58 css linked',c==200 and not bad(h) and 'os-tooted-v19580.css?v=19.58.0' in h,h[:300])
t=h[h.find('id="otsas81"'):h.find('id="muudi60"')]
check('(1)(3) one line «2 toodet otsas · 2 pitseeriat», closed','<details class="sum580" id="otsas580"><summary><b>2 toodet otsas</b><span>2 pitseeriat</span>' in t,t[:600])
check('(1) today: Ananass (site, 1 h) + Sprite (kitchen mark)','<li>Ananass</li>' in t and '<li>Sprite 0,5 l</li>' in t,t[:900])
check('(1) old (8 days / from the start) not today','<li>Bataat</li>' not in t and '<li>Fanta 0,5 l</li>' not in t and 'Vana jook' not in t,t[:900])
check('(2) «Ei müü» and unnamed not counted','Tiramisu' not in t and 'nimeta' not in t and '99' not in re.sub(r'<[^>]+>','',t),t[:900])
check('(4) «Võta kodulehelt» for 2 old products','class="auto580"' in t and '<b>2 toodet</b> on kodulehel üle 7 päeva väljas' in t and 'value="sell-auto"' in t,t[-700:])
check('(5) order: Täna otsas → Mida müüdi → Tootegrupid',0<h.find('id="otsas81"')<h.find('id="muudi60"')<h.find('id="grupid320"'),'')
check('(5) «Mida pitseeria müüb» no longer on Tooted','Mida pitseeria müüb' not in h and 'id="muuk36"' not in h,'')
s=h[h.find('id="muudi60"'):];s=s[:s.find('</section>')]
check('(6) Mida müüdi: tabs Pitsad / Joogid / Muu, one column','class="tabs580"' in s and '>Pitsad <small>' in s and '>Joogid <small>' in s and '>Muu <small>' in s and 'class="top one580"' in s,s[:700])
check('(6) Pitsad tab: Margherita only','Margherita' in s and 'Pepsi' not in s.split('class="tabs580"')[1].split('</nav>')[1],s[:900])
check('(6) no euro line on Tooted','mitte eurodes' not in h,'')
c,h2=req(o,'os/?v=tooted&p=7&mt=joogid');s=h2[h2.find('id="muudi60"'):];s=s[:s.find('</section>')]
check('(6) Joogid tab: Pepsi, current tab marked','Pepsi 0,5 l' in s.split('class="tabs580"')[1].split('</nav>')[1] and 'Margherita' not in s and 'mt=joogid#muudi60" aria-current="true"' in s,s[:900])
c,h2=req(o,'os/?v=tooted&p=7&mt=muu');s=h2[h2.find('id="muudi60"'):];s=s[:s.find('</section>')]
check('(6) Muu tab: the sauce','Küüslaugukaste' in s.split('class="tabs580"')[1].split('</nav>')[1],s[:900])
# (4) press «Võta kodulehelt»
c,_=req(o,'os/',{'csrf':'bad','action':'sell-auto','id':'0'})
check('(4) bad csrf: nothing changed',json.load(open(PD+'/sell-v19360.json'))['47']['products']==[4],'')
c,_=req(o,'os/',{'csrf':csrf(h),'action':'sell-auto','id':'0'})
sv=json.load(open(PD+'/sell-v19360.json'))
check('(4) old ones became «Ei müü», today stays on sale',sv.get('47',{}).get('toppings')==[2] and sv['47'].get('products')==[3,4] and '65' not in sv,sv)
c,h=req(o,'os/?v=tooted&ok58=2')
check('(4) after: ✓ line, button gone, today unchanged','2 toodet läks „Ei müü” alla.' in h and 'class="auto580"' not in h and '<li>Ananass</li>' in h,h[h.find('otsas81'):][:600])
# the since file: back on sale → forgotten; a new pizzeria starts with «old» ids
json.dump({'at':now+3600,'rows':{'47':row([2],[3,4]),'65':row([],[5])}},open(PD+'/owner-site-v1847.json','w'))
os.remove(PD+'/site-missing-since-v19580.json');os.remove(PD+'/otsas-v19360-65.json');json.dump({'47':{'t1':now-3600,'t2':now-8*D}},open(PD+'/site-missing-since-v19580.json','w'))
c,h=req(o,'os/?v=tooted')
sn=json.load(open(PD+'/site-missing-since-v19580.json'))
check('since: Ananass back on sale → forgotten; new ids of a known pizzeria get «now»','t1' not in sn['47'] and sn['47']['t2']==now-8*D and sn['47']['p3']>=now,sn)
check('since: first look at a pizzeria → «old» (negative)',sn['65']['p5']<0,sn)
check('since: file holds ids and times only',all(re.fullmatch(r'[tp]\d+',k) and isinstance(v,int) for r in sn.values() for k,v in r.items()),'')
check('everything fine → one line «✓ Kodulehel saab kõike tellida»','Kodulehel saab kõike tellida' in h and 'id="otsas580"' not in h,h[h.find('otsas81'):][:400])
# (5) Pitseeriad → Seaded: «Mida müüb», muuk editor goes back to Pitseeriad
c,h=req(o,'os/?v=kohad')
check('(5) Pitseeriad: «Mida müüb» line per pizzeria',c==200 and not bad(h) and h.count('class="sell580"')==2 and 'href="?v=muuk&amp;id=47"><span>Mida müüb</span><small class="no">ei müü 3</small>' in h,re.findall(r'<a class="sell580".*?</a>',h)[:2])
c,h=req(o,'os/?v=muuk&id=47')
check('(5) editor: back to Pitseeriad',c==200 and not bad(h) and '<a href="?v=kohad#s7047">← Pitseeriad</a>' in h,h[:300])
# pizzeria page: same rule
json.dump({'47':{'t1':now-3600}},open(PD+'/site-missing-since-v19580.json','w'))
json.dump({'at':now+3600,'rows':{'47':row([1],[]),'65':row([],[])}},open(PD+'/owner-site-v1847.json','w'))
c,h=req(o,'os/?v=koht&id=47')
k=h[h.find('off580'):];k=k[:k.find('</section>')]
check('pizzeria page: «Täna otsas» with the same rule',c==200 and not bad(h) and 'Täna otsas' in k and '<b>1 toode otsas</b>' in k and '<li>Ananass</li>' in k and 'pitseeriat' not in k,k[:600])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
