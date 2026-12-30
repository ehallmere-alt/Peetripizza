# 21.0.45: price and cost side by side in Hinnad (260), «Lastele» in the menu behind the QR (279). Local files only. Run after tests/api/setup.sh.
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
G=[{'n':'Laste','items':[{'n':'Laste kombo','t':'Kananagitsad, friikartul','c':650,'off':0}]},{'n':'Joogid','items':[{'n':'Limonaad','t':'','c':200,'off':0}]}]
M={'pizzas':[z('Margherita',['Juust','Kaste'],c=799),z('Laste eine',['Kingitus','Kõrrejook','Juust','Kaste'],c=590),z('Pepperoni',['Pepperoni','Juust','Kaste'],c=30),z('Mafioso',['Peekon','Oliivid','Juust']),
 z('Tuline',['Sink','Jalapeno','Juust']),z('Terav sink',['Sink','Juust'],['Terav']),z('Neli',['Sink','Ananass','Mais','Juust']),z('Tundmatu',['Imeasi','Juust']),z('Pool ja pool',[],hh=True)],'groups':G,'combos':[],'delivery':[],'fee':None}
def menu():
    json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));json.dump({'at':n,'d':M},open(SM+'/peetri-m-kolde-selver.json','w'))
menu()
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
R={'aabbccdd':{'name':'Margherita','brand':'koik','rows':[row('Tainas','250'),row('Mozzarella','100 g')]},'aabbccde':{'name':'Pepperoni','brand':'peetri','rows':[row('Tainas','250')]},
 'aabbccdf':{'name':'Mafioso','brand':'peetri','rows':[row('Tainas','250'),row('Peekon','50')]},'aabbcce0':{'name':'Tuline','brand':'pappa','rows':[row('Tainas','250')]}}
json.dump({'list':R},open(PD+'/recipes-v19250.json','w'))
CF=PD+'/os-omahind-v19960.json'
def conf(p):json.dump({'p':p,'fix':{'0':25},'vat':24},open(CF,'w'))
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def rows(h):return {re.search(r'<b>(.*?)</b>',x).group(1):x for x in re.findall(r'<li><i class="ph70">.*?</li>',h.split('id="pits91"')[1].split('id="osa91-0"')[0],re.S)}
# --- 260 ---
conf({'tainas':120,'mozzarella':800});c,h,_=req(o,'os/?v=hinnad');L=rows(h)
check('page opens',c==200 and not bad(h) and ' style="' not in h.split('<main')[1] and len(L)==9,(c,len(L)))
# 7,99/1,24 = 6,44; 250 g * 1,20 + 100 g * 8 + 0,25 = 1,35
check('price, cost and what is left in one row',re.search(r'Hind alates 7,99 € Omahind 1,35 € Jääb 5,09 €',txt(L['Margherita'])),txt(L['Margherita']))
check('a loss is marked and has a minus','neg45' in L['Pepperoni'] and 'Jääb −' in txt(L['Pepperoni']),txt(L['Pepperoni']))
check('a missing price of an ingredient: «puudub», not a number','puudub' in L['Mafioso'] and 'Jääb —' in txt(L['Mafioso']) and '0,00' not in txt(L['Mafioso']),txt(L['Mafioso']))
check('a recipe of the other brand is not used','puudub' in L['Tuline'])
check('a pizza the customer puts together has no cost and is not missing one','puudub' not in L['Pool ja pool'] and 'Omahind —' in txt(L['Pool ja pool']))
check('the line says how many are missing and leads to the prices of ingredients','Omahind puudub: 6.' in txt(h) and 'href="?v=kampaaniad&amp;osa=omahind">Koostisosade hinnad' in h)
conf({});c,h,_=req(o,'os/?v=hinnad');check('nothing to count: the list is as before, one line how to get it',not bad(h) and 'class="c45"' not in h and 'class="c88"' in h and 'Lisa koostisosade hinnad' in h)
S=h.split('<nav class="sub67"')[1].split('</nav>')[0];check('one tab instead of two','v=hinnad' in S and 'omahind' not in S,S)
c,h,_=req(o,'os/?v=kampaaniad&osa=omahind');S=h.split('<nav class="sub67"')[1].split('</nav>')[0]
check('Omahind: the tab Hinnad is lit, a way back',not bad(h) and re.search(r'v=hinnad" aria-current',S) and 'bk98" href="?v=hinnad"' in h and 'action" value="o96"' in h)
check('Kõik lehed still has it','osa=omahind' in req(o,'os/?v=veel')[1])
conf({'tainas':120,'mozzarella':800});req(o,'os/',{'csrf':csrf(req(o,'os/?v=pitseeriad')[1]),'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['47']})
m={};_,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'});c,h,_=req(m,'os/?v=hinnad')
check('Juhataja sees prices, never the cost',c==200 and 'id="pits91"' in h and 'Omahind' not in h and 'class="c45"' not in h and 'class="hi45"' not in h)
# --- 279 ---
C=subprocess.run(['php','-r','foreach(["bootstrap","pizzeria-list-v1815","owner-v1847","owner-v1861","owner-more-v1881","owner-video-v1883","stop-v19320","qr-v1865","notify-v1875","os-menu-v19450","os-recipes-v19250","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";echo pp203900_code(47);'],capture_output=True,text=True).stdout.strip()
def kid(l='et',v='laps'):
    c,h,hd=req({},'m.php?c='+C+'&l='+l+('&v='+v if v else ''));assert c==200 and not bad(h),h[:500]
    return [html.unescape(x) for x in re.findall(r'<h3>(.*?)</h3>',h.split('<main>')[1])],h,hd
N,h,_=kid(v='');check('a button in the menu','v=laps"' in h and 'Lastele' in h and 'Limonaad' in N)
N,h,hd=kid();check("children's meals first, then simple pizzas; nothing spicy, strong, unknown or with many toppings",N==['Laste eine','Laste kombo','Margherita','Pepperoni'],N)
check('no script, no cookie, a way back to the menu','<script' not in h and not hd.get('Set-Cookie') and 'Kogu menüü' in h and 'style="' not in h)
check('the other languages stay on this page',h.count('&amp;v=laps')==3,h.count('v=laps'))
check('Russian and English','Детям' in kid('ru','')[1] and 'Ничего острого' in kid('ru')[1] and 'Kids’ meals' in html.unescape(kid('en')[1]))
check('an unknown address is the menu','Limonaad' in kid(v='lapsed')[0])
M['pizzas']=[z('Tuline',['Sink','Jalapeno','Juust'])];M['groups']=G[1:];menu();N,h,_=kid(v='');check('nothing simple on the menu: no button','v=laps' not in h)
N,h,_=kid();check('and the old address shows the menu','Tuline' in N)
for f in (CF,PD+'/recipes-v19250.json',LOC):os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
