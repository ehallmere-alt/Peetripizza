# 21.0.86 (295–300): the rows of m.php: «Telli», favourites first, words, one row for big and small, files of the offline menu. Local files only.
import urllib.request,urllib.error,re,os,sys,json,time,html
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';LOC=A+'/web/d1/peetri_locations.php'
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def get(q,h={}):
    r=urllib.request.Request(BASE+'m.php?'+q,headers=h)
    try:x=urllib.request.urlopen(r);return x.status,x.read().decode(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read().decode(),e.headers
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
z=lambda name,t,l=[],**k:dict({'n':name,'c':700,'t':t,'l':l,'hh':False,'free':0},**k)
def php(code):return subprocess.run(['php','-r',code,WEB],capture_output=True,text=True).stdout
import subprocess
g=lambda name,c,t='Kastmed, juust, kebab':{'n':name,'t':t,'c':c}
MENU={'pizzas':[z('Margherita',['Juust','Kaste']),z('Pepperoni',['Pepperoni','Juust','Kaste']),z('Mafioso',['Kebab','Jalapeno','Juust'],['Terav']),z('Saladus',['Imeasi','Juust']),z('Al Tonno',['Tuunikala','Juust']),z('Oma Pizza',['Juust','Kaste']),z('Peetri Pizza',['Sink','Juust'])],
 'groups':[{'n':'Kebab','items':[g('Kebabirull kanaga suur',790),g('Muu',100),g('Kebabirull kanaga väike',590,'Juust, kebab, kastmed'),g('Kebabirull mix suur',800),g('Kebabirull mix väike',600,'Juust'),g('Üksik suur',500)]}],'combos':[],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
C=subprocess.run(['php','-r','foreach(["bootstrap","pizzeria-list-v1815","owner-v1847","owner-v1861","owner-more-v1881","owner-video-v1883","stop-v19320","qr-v1865","notify-v1875","os-menu-v19450","os-recipes-v19250","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";echo pp203900_code(47);'],capture_output=True,text=True).stdout.strip()
def menu():json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
today=php('date_default_timezone_set("Europe/Tallinn");echo date("Y-m-d");')
def sold(z):json.dump({'days':{today:{'n':9,'m':9000,'z':z}}},open(PD+'/analytics-days-47.json','w'))
def three(l='et',v=''):
    c,h,hd=get('c='+C+'&l='+l+v);assert c==200 and not bad(h),h[:500]
    m=re.search(r'<section class="ko68">.*?</section>',h,re.S);b=m.group(0) if m else ''
    return [html.unescape(x) for x in re.findall(r'<h3>(.*?)</h3>',b)],html.unescape(b),h
def page(l='et',v=''):
    c,h,hd=get('c='+C+'&l='+l+v,U2);assert c==200 and not bad(h),h[:500];return h
U2={'User-Agent':'Mozilla/5.0 (iPhone)'}
def rows(h,i=0):
    b=re.search(r'<section id="g%d">.*?</section>'%i,h,re.S).group(0);return [(html.unescape(re.search('<h3>(.*?)</h3>',x).group(1)),re.findall(r'<span class="(\w+)">',x),html.unescape(re.sub('<[^>]+>','',re.search('<strong>(.*?)</strong>',x).group(1)))) for x in re.findall(r'<li.*?</li>',b,re.S)]
names=lambda h:[x[0] for x in rows(h)]
sold({});h=page();check('no sales: the order of the site, no favourites',names(h)[:3]==['Margherita','Pepperoni','Mafioso'] and 'le86' not in h,names(h))
sold({'Peetri Pizza':9,'Mafioso':20,'Pepperoni':4,'Oma Pizza':90});h=page();R=rows(h)
check('favourites first, best seller on top; 4 sold is not enough, «Oma Pizza» never',[x[0] for x in R]==['Mafioso','Peetri Pizza','Margherita','Pepperoni','Saladus','Al Tonno','Oma Pizza'] and [x[0] for x in R if 'le86' in x[1]]==['Mafioso','Peetri Pizza'],R)
T=dict((x[0],x[1]) for x in R);check('words: spicy, no meat; nothing for an unknown topping, fish or own pizza',T['Mafioso']==['le86','te86'] and T['Margherita']==['li86'] and T['Saladus']==T['Al Tonno']==T['Oma Pizza']==T['Pepperoni']==[],T)
check('Russian and English','Любимая' in page('ru') and 'Острая' in page('ru') and 'Без мяса' in page('ru') and 'No meat' in page('en'))
K=rows(h,1);check('big and small with the same toppings are one row with two prices',K[0][0]=='Kebabirull kanaga' and re.sub(r'\s','',K[0][2])=='väike5,90€suur7,90€' and [x[0] for x in K]==['Kebabirull kanaga','Muu','Kebabirull mix suur','Kebabirull mix väike','Üksik suur'],K)
m=re.search(r'<a class="te-86" href="([^"]+)">Telli</a>',h);check('«Telli» leads to the page of this pizzeria','' if not m else m.group(1).endswith('/pizzeria/kolde-selver'),m and m.group(1))
check('«Telli» on the pages for kids and with questions too','te-86' in page(v='&v=laps') and 'te-86' in page(v='&v=0') and 'Заказать' in page('ru'))
check('two short buttons side by side','class="ab86"' in h and 'Kolm küsimust' not in h and 'class="ei50 la45"' in h)
check('words for the saved menu are in the page, one script, no cookie','class="va86"' in h and 'data-vana' not in h and h.count('<script')==1)
r=urllib.request.urlopen(BASE+'menuu-sw-v218600.js').read().decode();check('the worker keeps only m.php and assets','/m\\.php$/' in r and 'eel' in r and 'POST' not in r)
json.dump({'at':n,'d':{'pizzas':[],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'));h=page();check('no menu: no button, the page says so','te-86' not in h and 'on86' not in h)
c,h,_=get('c=mffffffffff',U2);check('unknown code: 404, no button',c==404 and 'te-86' not in h and not bad(h))
os.remove(LOC);print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
