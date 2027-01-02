# 21.1.4: prices first in Hinnad, column names in sight, one fee said once in Arved. Local files only. Run after tests/api/setup.sh.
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
W=lambda f,d:json.dump(d,open(PD+'/'+f,'w'))
c,h,_=req(o,'os/?v=hinnad')
check('Hinnad: no campaign is one line, no heading and no button for it',c==200 and not bad(h) and h.count('Praegu kampaaniaid ei leitud.')==1 and 'kamp91' not in h and 'href="#pits91"' in h)
check('Hinnad: the menu check is one closed line with its number','<details class="mk48" id="kontroll48"><summary><b>Menüü kontroll</b><span>1 asi üle vaadata</span>' in h)
M['combos']=[{'n':'Sõbrakombo','c':1500,'was':1800,'t':['2 pitsat']}];json.dump({'at':int(time.time()),'d':M},open(SM+'/peetri-m-kolde-selver.json','w'))
c,h,_=req(o,'os/?v=hinnad')
check('Hinnad: with a campaign the heading and the button are back','href="#kamp91"' in h and 'id="kamp91">Kampaaniad</h3>' in h and 'Sõbrakombo' in h and 'ei leitud' not in h)
now=datetime.datetime.now(datetime.timezone(datetime.timedelta(hours=2)));p=(now.replace(day=1)-datetime.timedelta(days=3)).strftime('%Y-%m-%d')
ids=[47,65,1,2,3]
open(LOC,'w').write("<?php return ["+','.join("['id'=>%d,'name'=>'Koht %d']"%(i,i) for i in ids)+"];")
for i in ids:W('analytics-days-%d.json'%i,{'v':1,'days':{p:{'n':10,'m':2720402,'mn':10,'p':9,'h':{'12':10},'z':{'Margherita':9}}}})
def fees(L):W('frantsiis-v19280.json',{'lepingud':{'%08x'%(k+1):{'pid':i,'start':'2020-01-01','end':'','pay':x,'at':1} for k,(i,x) in enumerate(zip(ids,L))}})
fees(['5% käibest']*5);c,h,_=req(o,'os/?v=arved');S=re.findall(r'<details class="iv96.*?</summary>',h,re.S)
check('Arved: the fee that everyone has is said once',c==200 and not bad(h) and len(S)==5 and h.count('Tasu kõigil: 5% käibest.')==1 and not any('5% käibest' in x for x in S),[txt(x) for x in S])
check('Arved: the sum does not break in two',all('käive 27\u00a0204,02\u00a0€' in html.unescape(x).replace('\u202f','\u00a0') for x in S),S[:1])
fees(['5% käibest']*4+['300 € kuus']);c,h,_=req(o,'os/?v=arved');S=re.findall(r'<details class="iv96.*?</summary>',h,re.S)
check('Arved: different fees stand in their rows','Tasu kõigil' not in h and sum('5% käibest' in x for x in S)==4 and sum('300 € kuus' in html.unescape(x) for x in S)==1,[txt(x) for x in S])
os.remove(PD+'/frantsiis-v19280.json')
css=open(WEB+'/assets/os-telefon-v206500.css').read()
check('Omahind and Hinnad: the names of the columns stay under the header','thead{position:sticky;top:calc(64px + env(safe-area-inset-top))' in css and 'li.hd98{position:sticky' in css and 'td:not([colspan])::before{display:none}' in css)
src=open(WEB+'/omanik.php').read();check('Pitseeriad: blocks of a pizzeria are groups, not landmarks',src.count('role="group" aria-label="Köök"')==1 and not re.search(r'<section class="b70[^"]*" aria-label="(Köök|Tahvel|OS loeb ise)"',src))
c,h,_=req(o,'os/?v=ekraanid');check('Ekraanid: opens, seconds stay with their number',c==200 and not bad(h) and re.search('\\d\u00a0s</span>',h) and 'class="two38"' in h and '<aside><div class="rw42' in h,c)
check('Ekraanid: the picture of the screen stands above the list on a phone','.two38 aside{display:contents}' in css and '.two38 aside>.rw42,' in css and 'order:-1' in css)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
