# 21.0.91: pages of Menüü with a whole menu: folded groups, menu check without false alarms, share of a pizza among all. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,html
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:x=op.open(r);code=x.status
    except urllib.error.HTTPError as e:x=e;code=e.code
    t=x.read().decode()
    for v in x.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t,x.headers
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',html.unescape(h))).replace('\u202f',' ')
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
z=lambda name,t,l=[],**k:dict({'n':name,'c':700,'t':t,'l':l,'hh':False,'free':0},**k)
it=lambda n,t,c=200:{'n':n,'t':t,'c':c,'off':0}
M={'pizzas':[z('Margherita',['Juust','Kaste'],c=799),z('Oma Pizza',['Juust','Kaste']),z('UUS! Mafioso',['Peekon','Oliivid'])],'groups':[{'n':'Joogid','items':[it('Coca-Cola','0,33 l'),it('Coca-Cola','0,5 l',350),it('Fanta','0,5 l'),it('Fanta','0,5 l'),it('Fanta','0,5 l')]},{'n':'Magus','items':[it('Kook','1 tk',490)]}],'combos':[],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));json.dump({'at':n,'d':M},open(SM+'/peetri-m-kolde-selver.json','w'))
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
json.dump({'list':{'aabbccdd':{'name':'Margherita','brand':'koik','rows':[row('Tainas','250','400')]},'aabbccdf':{'name':'Mafioso','brand':'peetri','rows':[row('Tainas','250')]}}},open(PD+'/recipes-v19250.json','w'))
json.dump({'p':{'tainas':120},'fix':{'0':25},'vat':24},open(PD+'/os-omahind-v19960.json','w'))
import datetime
D=(datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2)))-datetime.timedelta(days=1)).strftime('%Y-%m-%d')
Z={'Pitsa %d'%i:10 for i in range(1,20)};Z['Margherita']=10;Z['Coca-Cola 0,5 l']=50
json.dump({'v':1,'days':{D:{'n':100,'m':100000,'mn':100,'p':200,'h':{'12':100},'z':Z,'y':{'VÕ|Margherita':10,'SÕ|Pitsa 1':10}}}},open(PD+'/analytics-days-47.json','w'))
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=hinnad');F=re.findall(r'<details class="fo78 gr91".*?</details>',h,re.S)
check('Hinnad: pizzas open, the other groups folded with number and prices',c==200 and not bad(h) and len(F)==2 and ' open' not in F[0][:60] and 'Joogid 5 · 2,00–3,50 €' in txt(F[0]) and 'Magus 1 · 4,90 €' in txt(F[1]),[txt(x)[:80] for x in F])
check('two places to jump to, not one per group','href="#muu91">Joogid ja muu <em>6</em>' in h and 'id="muu91"' in h and 'href="#osa91-' not in h)
K=txt(h.split('id="kontroll48"')[1].split('</details>')[0])
check('menu check: another volume is another product, three times is one line, «Oma Pizza» is no copy','Coca-Cola' not in K and K.count('Fanta')==1 and '3 korda' in K and 'Oma Pizza' not in K and '1 asi üle' in K,K)
check('«UUS! Mafioso» takes the recipe «Mafioso»','puudub' not in re.search(r'<li><i class="ph70">(?:(?!</li>).)*UUS! Mafioso.*?</li>',h,re.S).group(0))
c,h,_=req(o,'os/?v=toode&t=Olematu');check('a product that is not there has nothing to print',c==200 and not bad(h) and 'Seda toodet ei leitud' in h and 'data-pr48' not in h)
c,h,_=req(o,'os/?v=ost');check('Ostunimekiri: what is not counted stands above the list',c==200 and not bad(h) and 0<h.find('Nimekiri pole täielik')<h.find('<table class="report">') and 'href="?v=grammid">Lisa grammid' in h,(h.find('Nimekiri pole'),h.find('class="report"')))
c,h,_=req(o,'os/?v=aruanne');P=txt(h.split('class="panel wide pop21"')[1].split('</section>')[0])
check('Aruanne: the share is of all pizzas, not of the ten on the page; the link says how many there are','10 tk 5%' in P and '10 tk 10%' not in P and 'Kõik 20 pitsat ja muud tooted' in P,P[:400])
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
