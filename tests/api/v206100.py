# 20.61 (238, 246): raske.php, five cards for the kitchen that the owner confirms one by one; the big menu A3. Local files only. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
from zoneinfo import ZoneInfo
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>61,'name'=>'Pappa Sõpruse']];")
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
def menu(b,s,name,z):
    json.dump({'at':n,'d':{s:{'n':name,'r':'Tallinn'}}},open(SM+'/%s-list.json'%b,'w'))
    json.dump({'at':n,'d':{'pizzas':[{'n':x,'c':c,'t':['Juust'],'l':[],'hh':False,'free':0} for x,c in z],'groups':[{'n':'Joogid','items':[{'n':'Coca-Cola','c':290,'t':'','off':0}]}],'combos':[],'delivery':[],'fee':None}},open(SM+'/%s-m-%s.json'%(b,s),'w'))
menu('peetri','kolde-selver','Kolde Selver',[('Pitsa %d'%i,600+i) for i in range(1,21)]+[('Fitlap Pizza <tuunikalaga> väga pikk',990)])
menu('pappa','sopruse','Pappa Sõpruse',[('Salame',700),('Capricciosa',750)])
F=PD+'/os-raske-v206100.json'
if os.path.exists(F):os.remove(F)
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def kitchen(pid):
    j={};h=req(j,'')[1];req(j,'',{'csrf':csrf(h),'pizzeria_id':str(pid),'password':'right-pass'});return j
K=kitchen(47);KP=kitchen(61)
c,h,hd=req({},'raske.php');check('no login: the kitchen login page, no text',c==302 and 'segi' not in h,(c,h[:200]))
check('a stranger with ?eel=1 sees nothing',req({},'raske.php?eel=1')[0]==302)
c,h,_=req(K,'raske.php');check('kitchen: nothing confirmed, no draft leaks',c==200 and not bad(h) and 'Reegleid veel pole' in h and '<li class="step"' not in h and 'Vabanda' not in h,h[-600:])
check('kitchen with ?eel=1: still no drafts','Vabanda' not in req(K,'raske.php?eel=1')[1])
check('no row in ☰ yet',' ra61' not in req(K,'dashboard.php')[1].split('<head>')[0])
c,h,_=req(o,'os/?v=raske');T=csrf(h);ks=re.findall(r'<details id="k-([a-z]+)"',h)
check('OS: five cards in three languages, none confirmed, no «confirm all»',not bad(h) and ks==['segi','ootab','kukkus','kuller','allergia'] and '0 / 5 kinnitatud' in h and h.count('<fieldset>')==15 and 'value="koik"' not in h and 'style="' not in h.split('<main')[1],(ks,h[-400:]))
p=req(o,'os/?v=raske&eel=1&lang=ru')[1];check('the owner sees the drafts, marked',p.count('<li class="step"')==5 and p.count('<em>Черновик</em>')==5 and './?v=raske' in p and '../assets/raske-v206100.css' in p and 'eel=1' in p,p[:900])
check('drafts: not for a stranger','Черновик' not in req({},'os/?v=raske&eel=1&lang=ru')[1])
def field(k,l,f):
    b=h[h.index('id="k-'+k+'"'):].split('</details>')[0]
    x=re.search((r'name="h\[%s\]" value="([^"]*)"' if f=='h' else r'name="s\[%s\]"[^>]*>([^<]*)<')%l,b).group(1);return html.unescape(x)
def save(k,do='ok',**kw):
    d={'csrf':T,'action':'ra-save','k':k,'do':do}
    for l in('et','ru','en'):
        for f in 'hs':d['%s[%s]'%(f,l)]=kw.get(f+l,field(k,l,f))
    return req(o,'os/',d)[2].get('Location','')
check('every draft can be confirmed as it is (6 steps, 140 letters)',all('ok=1' in save(x) for x in ks) and all('ok=1' in save(x,'peida') for x in ks))
check('confirm one with my own words',save('segi',set='Minu <b>samm</b>\r\n\r\n  Teine samm  ').startswith('./?v=raske&ok=1&k=segi'))
c,h2,hd=req(K,'raske.php');check('kitchen: only that one, two steps, escaped',h2.count('<li class="step"')==1 and '<ol><li>Minu &lt;b&gt;samm&lt;/b&gt;</li><li>Teine samm</li></ol>' in h2 and '<em>' not in h2 and "default-src 'self'" in hd['Content-Security-Policy'] and 'no-store' in hd['Cache-Control'],h2[-900:])
check('Russian and English, unknown language falls back','Заказ перепутали' in req(K,'raske.php?lang=ru')[1] and 'The order was mixed up' in req(K,'raske.php?lang=en')[1] and 'lang="et"' in req(K,'raske.php?lang=xx')[1])
check('20.87: the row stays out of ☰ for now, both switches agree','const PP206100_MENU=false;' in open(WEB+'/auth/os-raske-v206100.php').read() and ' ra61' not in req(K,'dashboard.php')[1].split('<head>')[0])
check('Pappa kitchen in red','pp-brand-pappa' in req(KP,'raske.php')[1] and 'pp-brand-pappa' not in h2)
b4=open(F).read()
check('empty language, seven steps, a long step: nothing is saved',all(x.startswith('./?v=raske&ok=0') for x in(save('kuller',sru=' '),save('kuller',sen='\n'.join('abcdefg')),save('kuller',set='x'*141),save('kuller',hen='x'*41))) and open(F).read()==b4)
req(o,'os/',{'csrf':'x','action':'ra-save','k':'kuller','do':'ok'});req({},'os/',{'action':'ra-save','k':'kuller','do':'ok'});req(dict(K),'os/',{'csrf':T,'action':'ra-save','k':'kuller','do':'ok'});req(o,'os/',{'csrf':T,'action':'ra-save','k':'olematu','do':'ok'});req(o,'os/',{'csrf':T,'action':'ra-save','k[]':'kuller','do[]':'ok'})
check('no token, no owner, unknown card: nothing changes',open(F).read()==b4)
save('segi','peida');check('hidden again, my words stay, the row is gone',req(K,'raske.php')[0]==200 and 'Minu' not in req(K,'raske.php')[1] and 'Minu <b>samm</b>' in json.load(open(F))['segi']['s']['et'] and ' ra61' not in req(K,'dashboard.php')[1].split('<head>')[0])
open(F,'w').write('{broken');check('a broken file does not break the kitchen',req(K,'dashboard.php')[0]==200 and not bad(req(K,'dashboard.php')[1]) and req(K,'raske.php')[0]==200);os.remove(F)
s=req(o,'os/?v=pitseeriad')[1];check('OS: link in Seaded and the list of data','href="?v=raske"' in s and 'köögi menüüs peidus' in s and 'Raske olukorra reeglid' in req(o,'os/?v=pitseeriad&sec=andmed')[1])
# 246
c,h,_=req(o,'os/?v=trykised&osa=suur&id=47');m=h[h.index('<div class="pv34'):] if '<div class="pv34' in h else ''
check('big menu: one A3, every pizza with its price, no toppings or drinks',not bad(h) and m.count('<article')==1 and m.count('<li>')==21 and '<b>Pitsa 1</b><strong>6,01 €</strong>' in m and 'Juust' not in m and 'Coca' not in m and 'os-trykis-a3-v204900' in h and 'os-trykis-pusti' not in h and 'style="' not in m,m[:600])
check('a long name is escaped and smaller','<b class="l61">Fitlap Pizza &lt;tuunikalaga&gt; väga pikk</b>' in m)
check('says whose price, the day, allergens; QR','Väikseima suuruse hind' in m and datetime.datetime.now(ZoneInfo('Europe/Tallinn')).strftime('.%Y') in m and 'Allergeenide kohta küsi meilt' in m and '<svg' in m)
f=lambda x:int(re.search(r'cs61 c\d r\d+ f(\d+)',x).group(1))
m2=req(o,'os/?v=trykised&osa=suur&id=47&lehti=2')[1];m2=m2[m2.index('<div class="pv34'):]
check('two sheets: all pizzas once, bigger letters, the same on both',m2.count('<article')==2 and m2.count('<li>')==21 and f(m2)>f(m) and len(set(re.findall(r'cs61 (c\d r\d+ f\d+)',m2)))==1 and 'Leht 2 / 2' in m2,(f(m),f(m2)))
c,h,_=req(o,'os/?v=trykised&osa=suur&id=61&lehti=2');check('Pappa in red, a short menu stays on one sheet',h.count('<article class="sh34 su61 pappa34"')==1 and 'su61 peetri34' not in h)
x65=req(o,'os/?v=trykised&osa=suur&id=65')[1];check('no menu from the site: a message, no print button','ei saanud kodulehelt lugeda' in x65 and 'data-pp1869-print' not in x65)
h=req(o,'os/?v=trykised')[1];T=csrf(h)
r=json.loads(req(o,'os/',{'csrf':T,'action':'hd-note','osa':'suur','id':47,'lisa':'1'})[1]);H=json.load(open(PD+'/os-hinnad-v204500.json')) if os.path.exists(PD+'/os-hinnad-v204500.json') else {}
check('«Vanad hinnad» remembers the pizzas only',r['ok'] and any(x['o']=='suur' and len(x['p'])==21 and 'Coca-Cola' not in x['p'] and 'osa=suur' in x['q'] and 'lisa' not in x['q'] for x in H.values()),H)
menu('peetri','kolde-selver','Kolde Selver',[('Pitsa 1',650)])
check('a changed price is said',"Suur menüü A3" in req(o,'os/?v=trykised')[1] and 'hinda muutus' in req(o,'os/?v=trykised')[1])
check('it can be ordered from a print shop','data-a="suur"' in req(o,'os/?v=trykised&osa=tellimus')[1])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
