# 20.27: Robinsoni OS pack 17: what is left of a pizza, prices form, recipes first, small texts.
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
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","os-hero-v19830","os-periood-v202600"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
# (1)(2) recipes, prices per kilo and the kept copy of the site menu
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
json.dump({'list':{'aabbccdd':{'name':'Margherita','brand':'koik','rows':[row('Tainas','250'),row('Mozzarella','100 g')]},
 'aabbccde':{'name':'Pepperoni','brand':'peetri','rows':[row('Tainas','250'),row('Pepperoni','50')]},
 'aabbccdf':{'name':'Pappa eri','brand':'pappa','rows':[row('Tainas','250')]}}},open(PD+'/recipes-v19250.json','w'))
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True)
now=int(time.time())
menu=lambda **k:{'at':now,'d':{'pizzas':[{'n':n.replace('_',' '),'c':c} for n,c in k.items()],'groups':[],'combos':[]}}
json.dump(menu(Margherita=890,Pepperoni=990),open(SM+'/peetri-m-kolde-selver.json','w'))
json.dump(menu(margherita=799,Pappa_eri=100),open(SM+'/peetri-m-kose.json','w'))
json.dump(menu(Pappa_eri=30,Margherita=500),open(SM+'/pappa-m-riia-7.json','w'))
json.dump({'p':{'tainas':120,'mozzarella':800},'fix':{'0':25},'vat':24},open(PD+'/os-omahind-v19960.json','w'))
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ').replace('\u202f',' ')
c,h=page('?v=kampaaniad&osa=omahind');T=cut(h,'<table class="oh96"','</section>');R={k:cut(T,'">'+k+'</a>','</th>') for k in('Margherita','Pepperoni','Pappa eri')}
check('page opens, tags closed',c==200 and not bad(h) and bal(h),h[:300])
# 7,99/1,24 = 6,44; 250 g * 1,20 + 100 g * 8 + 0,25 = 1,35
check('(1) lowest price of the brand and what is left','7,99' in txt(R['Margherita']) and 'jääb 5,09' in txt(R['Margherita']),txt(R['Margherita']))
check('(1) a missing price: only the site price','9,90' in txt(R['Pepperoni']) and 'jääb' not in R['Pepperoni'],txt(R['Pepperoni']))
check('(1) Pappa has its own prices; a loss is red','0,30' in txt(R['Pappa eri']) and 'neg27' in R['Pappa eri'] and '−' in R['Pappa eri'],txt(R['Pappa eri']))
F=cut(h,'class="oh96f"','</form>');a,b=F.find('value="pepperoni"'),F.find('<details class="hv27">')
check('(2) missing on top, two filled ones under a tap',0<a<b<F.find('value="tainas"') and 'Hind olemas: 2' in F and F.count('name="n[')==3 and len(set(re.findall(r'name="c\[(\d+)\]"',F)))==3,F[:900])
n=re.findall(r'name="n\[(\d+)\]" value="([^"]+)"',F);d={'csrf':csrf(h),'action':'o96','vat':'24'}
v={'pepperoni':'9','tainas':'1,20','mozzarella':'8'}
for i,k in n:d['n[%s]'%i]=k;d['c[%s]'%i]=v[k]
req(o,'os/',d);j=json.load(open(PD+'/os-omahind-v19960.json'));check('(2) saving keeps every price in its place',j['p']=={'pepperoni':900,'tainas':120,'mozzarella':800},j)
c,h=page('?v=kampaaniad&osa=omahind');check('(2) nothing missing: the list is open','<details class="hv27" open>' in h)
import shutil;shutil.rmtree(SM);c,h=page('?v=kampaaniad&osa=omahind');check('(1) no copy of the menu: no line, no request',c==200 and not bad(h) and 'lf27' not in h and not os.path.isdir(SM))
# (3)-(6)
c,h=page('?v=retseptid');check('(3) recipes first, then «Uus retsept»',c==200 and not bad(h) and bal(h) and 0<h.find('class="rc251-grid"')<h.find('class="rc251-add"') and h.count('class="rc251-add"')==1)
check('(4) the tick says what it does','Kinnitan, klient näeb seda kohe' in page('?v=koduleht')[1])
c,h=page('?v=tervis');b=cut(h,'class="tv44bk"','</p>');check('(5) Tervis: back to Pitseeriad',c==200 and '?v=kohad' in b and 'Pitseeriad' in b,b)
c,h=page('?v=pitseeriad');check('(6) no «5 sammuga»','5 sammuga' not in h and 'mida köögis teha' in h)
check('Frantsiis by its other address has its style','os-showcase-v19480' in page('?v=fr')[1])
c,h=page('?v=tainas');check('new layer last',re.findall(r'assets/(os-[a-z0-9-]+)\.css',h)[-3:]==['os-moistlik-v204800','os-menuu-v206000','os-telefon-v206500'])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
