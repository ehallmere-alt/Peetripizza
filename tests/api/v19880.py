# 19.88: Robinsoni OS → Koduleht → Menüü ja hinnad: menu, prices and offers read from the (mock) public pages of peetripizza.ee
# and pappapizza.ee. Read only, cached, and the page keeps working when a site is down.
# Run after tests/api/setup.sh (mock upstream only, nothing real is contacted).
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,shutil
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
PD=A+'/web/d1/d2/peetripizza/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
M=A+'/menu88';C=PD+'/site-menu-v19880'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
def mode(m):open(A+'/mode.txt','w').write(m)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
hits=lambda:open(M+'/hits.log').read().splitlines() if os.path.exists(M+'/hits.log') else []
def card(host,slug,town,name):return '<a class="location location--preorder" href="%s/pizzeria/%s">\n<div class="location__region"><span class="location__pretitle">%s</span></div><div class="location__title">%s</div></a>'%(host,slug,town,name)
def page(menu):
    j=json.dumps(menu).replace('/','\\/') # as the site does it: «</script>» can never appear inside
    return '<html><script>window.dataLayer=[]</script><div id="page"><script>\nwindow.initialReactState = '+j+';\n</script></div></html>'
def pizza(n,p,t=(),l=(),**k):return {'name':n,'minPrice':p,'originalToppings':[{'name':x} for x in t],'labels':[{'name':x} for x in l],'freeCustomToppings':0,'isHalfAndHalf':False,**k}
def text(h1,body):return '<div class="page__main"><h1>%s</h1><div class="text">%s</div></div><footer class="footer">Jalus</footer>'%(h1,body)
def put(n,s):open(M+'/'+n+'.html','w').write(s)

for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
shutil.rmtree(M,ignore_errors=True);os.makedirs(M);shutil.rmtree(C,ignore_errors=True);mode('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>71,'name'=>'Pappa Riia 7']];")
json.dump({'brands':{'71':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
P='https://peetripizza.ee';Q='https://pappapizza.ee'
put('peetri-telli','<a href="/telli">x</a>'+card(P,'kolde-selver','Tallinn','Kolde Selver')+card(P,'kose','Kose','Kose')+card(P,'otepaa-golf-centre','Otepää','Otepää Golf &amp; Country Club'))
put('pappa-telli',card(Q,'riia-71','Tartu','Riia 71')+card(Q,'riia-7','Tartu','Riia 7')+card(Q,'mere-pst','Tallinn','Mere pst'))
kolde={'pizzeria':{'name':'Kolde Selver','phone':'+37250000000'},'deliveryEnabled':True,'deliveryCostLevels':[{'threshold':0,'cost':2.99}],'serviceFee':0.39,
 'productCategories':[{'id':21,'name':'Kebab'},{'id':1,'name':'Joogid'}],
 'productsData':{'pizzas':[pizza('Pool ja pool',6.5,isHalfAndHalf=True),pizza('Mafioso',6.5,['Juust','Peekon'],['Popp']),pizza('Oma Pizza',7.7,['Juust'],freeCustomToppings=4),pizza('<img src=x onerror=alert(1)>',None)],
  'simpleProducts':[{'name':'Pepsi','unitPrice':2.5,'categoryId':1,'discountPercentage':0},{'name':'Kebabirull','unitPrice':8.5,'categoryId':21,'description':'Juust, kanakebab','discountPercentage':10}],
  'combos':[{'name':'Top 3','contents':{'lines':[{'countLabel':'2×','name':'Rustica','detail':''}]},'price':{'discounted':30,'original':30.999999999999996}}]}}
put('peetri-kolde-selver',page(kolde))
kose=json.loads(json.dumps(kolde));kose['productsData']['pizzas']=[pizza('Kose eri',9.9)];kose['productsData']['combos']=[];put('peetri-kose',page(kose))
pap=json.loads(json.dumps(kolde));pap['productsData']['pizzas']=[pizza('Quattro Stagioni',6.6)];put('pappa-riia-7',page(pap))
for b in ('peetri','pappa'):
    put(b+'-kampaania',text('Kampaania!','<p>Dipikastmete hind kodulehel on 0,89&euro;<br><img src="x.png"></p>'))
    put(b+'-pysi',text('Püsisoodustused','<h3>Palju õnne</h3><h3>sünnipäevaks!</h3><p>Neljas pizza tasuta</p>'))

allday=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':0,'toHour':24}]
def pt(i,n,t,closed=False,wait=30,hours=allday):return {'id':i,'name':n,'region':{'name':t},'is_temporarily_closed':closed,'wait_time_minutes':wait,'opening_hours':hours}
put('pappa-points',json.dumps([pt(2,'Mere pst','Tallinn'),pt(3,'Riia 7','Tartu'),pt(4,'Riia 71','Tartu',True,15),pt(47,'Randvere <b>','Randvere',False,20,[{'days':[1,2,3,4,5,6,7],'mode':'closed'}])]))

o={};c,h=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h=req(o,'os/?v=koduleht')
check('Juhtimine: 200, no menu tabs (v20.30: Menüü → Hinnad), only the public Pappa list is asked',c==200 and not bad(h) and 'class="tabs88"' not in h and {x.split()[1] for x in hits()}=={'/pappa/api/pizzeria-list'} and len(hits())<=3,hits())
# v19.91: Pappa points are ordinary pizzerias of OS with our numbers (900000 + the site's), not a separate list
row=lambda i:(re.search(r'<li class="r86[^"]*"><a class="n86" href="\?v=kohad&amp;open=%d#k%d">.*?</li>'%(i,i),h,re.S) or [''])[0]
check('Pappa points are rows like the others: Lahti, KINNI, Ooteaeg','Mere pst' in row(900002) and 'Lahti' in row(900002) and '30 min' in row(900002) and 'KINNI' in row(900004) and '15 min' in row(900004) and 'Randvere &lt;b&gt;' in row(900047),row(900002)+row(900004))
check('… and no second list of them','id="pappa90"' not in h)
c,h=req(o,'os/?v=kohad')
check('Pitseeriad shows them too, and Pappa number 47 never becomes our 47 (Kolde)',c==200 and not bad(h) and h.count('id="k47"')==1 and h.count('id="k900047"')==1 and 'Randvere' not in h[h.find('id="k47"'):][:800] and 'id="k2"' not in h)
ids=[x['id'] for x in json.load(open(C+'/pappa-points.json'))['d']]
check('Pappa numbers are kept in their own range',ids==[900002,900003,900004,900047],ids)
open(M+'/hits.log','w').close()
c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=kolde-selver')
check('menu: 200, no PHP warnings, own CSS',c==200 and not bad(h) and 'os-menuu-v19880.css?v=20.55.0' in h,h[:300])
check('pizza: name, toppings, label, «alates» price','<b>Mafioso</b><span class="lb88">Popp</span><p>Juust, Peekon</p>' in h and 'alates</small> 6,50 €' in h)
check('Pool ja pool, Oma Pizza said in words','Kaks pitsat' in h and 'Juust, 4 lisandit kliendi valikul' in h)
check('groups in the order of the site: Kebab, then Joogid',0<h.find('Kebab <small>')<h.find('Joogid <small>') and '8,50 €' in h and '−10%' in h and '2,50 €' in h)
check('kombo: 30 instead of 31, saves 1',all(x in h for x in ['Top 3','2× Rustica','<strong>30,00 €</strong>','<s>31,00 €</s>','−1,00 €']))
check('campaign and discounts, cut heading in one piece','Dipikastmete hind kodulehel on 0,89€' in h and '<h4>Palju õnne sünnipäevaks!</h4>' in h and 'Jalus' not in h)
check('delivery and service fee','Kohaletoomine 2,99 € · teenustasu 0,39 €' in h)
check('a name from the site is escaped, no price = «—»','<img src=x' not in h and '&lt;img src=x' in h and 'alates</small> —' in h)
check('owner chooses any pizzeria, own ones first','<optgroup label="Minu pitseeriad">' in h and 'Otepää Golf &amp; Country Club' in h and 'value="kolde-selver" selected' in h)
n=len(hits());c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=kolde-selver')
check('4 pages read once, the second look asks nothing',n==4 and len(hits())==4,hits())
c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=kose')
check('Kose has its own menu, no kombos',c==200 and 'Kose eri' in h and 'Mafioso' not in h and 'class="cb88"' not in h and len(hits())==5,hits())
c,h=req(o,'os/?v=koduleht&osa=menuu&br=pappa&p=riia-7')
check('Pappa: riia-7 is not riia-71, all points are «mine»',c==200 and not bad(h) and 'Quattro Stagioni' in h and 'GET /pappa/pizzeria/riia-7 cookie= sid=' in hits(),hits())
c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=../../api/orders')
check('an address that is not in the list is never asked',c==200 and not any('orders' in x for x in hits()),hits())
c,h=req(o,'os/?v=koduleht&osa=menuu&br[]=x&p[]=y')
check('odd parameters: still a page',c==200 and not bad(h))
check('only GET, no cookie, no login ever sent',all(re.fullmatch(r'GET \S+ cookie= sid=',x) for x in hits()),hits())

keep=''.join(open(f).read() for f in glob.glob(C+'/*.json'))
check('phone of the pizzeria is not kept','Mafioso' in keep and '37250000000' not in keep)

# the site is down
def old(f):
    p=C+'/'+f+'.json';j=json.load(open(p));j['at']-=90000;json.dump(j,open(p,'w'))
mode('menu88-down');old('peetri-m-kolde-selver');old('peetri-list');n=len(hits())
c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=kolde-selver')
check('down: the last good menu with its time, one try only',c==200 and not bad(h) and 'Uut seisu ei saanud, siin on seis' in h and 'Mafioso' in h and len(hits())==n+1,(len(hits())-n))
c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=kolde-selver')
check('… and left alone for 5 minutes',len(hits())==n+1)
c,h=req(o,'os/?v=koduleht&osa=menuu&br=pappa&p=mere-pst')
check('never read before + down: said plainly',c==200 and not bad(h) and 'Menüüd ei õnnestunud lugeda' in h)
mode('ok')
for f in glob.glob(C+'/*-down.json'):os.remove(f)
put('peetri-kolde-selver','<html>uus leht</html>')
j=json.load(open(C+'/peetri-m-kolde-selver.json'));j.pop('tried',None);json.dump(j,open(C+'/peetri-m-kolde-selver.json','w'))
c,h=req(o,'os/?v=koduleht&osa=menuu&br=peetri&p=kolde-selver')
check('the site changed its page: the old copy stays, no error',c==200 and not bad(h) and 'Uut seisu ei saanud, siin on seis' in h and 'Mafioso' in h)
shutil.rmtree(C);mode('menu88-down')
c,h=req(o,'os/?v=koduleht&osa=menuu')
check('nothing read at all: a plain sentence',c==200 and not bad(h) and 'koduleht ei vastanud' in h)
mode('ok')
c,h=req({},'os/?v=koduleht&osa=menuu')
check('not logged in: no menu','menuu88' not in h)

# Juhataja: only his own pizzeria
shutil.rmtree(C,ignore_errors=True)
c,h=req(o,'os/?v=pitseeriad');T=csrf(h)
c,_=req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-pass-1','mgr_ids[]':['65']})
m={};c,h=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-pass-1'})
c,h=req(m,'os/?v=koduleht&osa=menuu&br=pappa&p=kolde-selver')
check('Juhataja: his Kose, no Pappa, no other pizzeria',c==200 and not bad(h) and 'Kose eri' in h and 'class="br88"' not in h and 'pappa90' not in h and 'Kolde Selver' not in h,h[h.find('menuu88'):][:500])
shutil.rmtree(M)
print('%d/%d passed'%(sum(res),len(res)))
sys.exit(0 if all(res) else 1)
