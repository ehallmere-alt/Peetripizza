# 20.50 (158): «Ei tea, mida võtta?» in m.php, three questions → a pizza of this pizzeria. Local files only. Run after tests/api/setup.sh.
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
MENU={'pizzas':[z('Pepperoni',['Pepperoni','Juust','Kaste']),z('Macho',['Kebab','Jalapeno','Juust'],['Terav']),z('Cananas',['Suitsukana','Ananass','Juust']),z('Al Tonno',['Tuunikala','Rukola','Juust']),z('Margherita',['Juust','Kaste']),
 z('Formaggi',['Mozzarella juust','Parmesan','Juust']),z('Saladus',['Imeasi','Mozzarella juust','Parmesan','Feta','Juust']),z('Laste eine',['Kingitus','Mozzarella juust','Juust']),z('Oma Pizza',['Juust']),z('Pool ja pool',[],hh=True),z('<b>Sink</b>',['Sink','Rukola','Juust'])],'groups':[],'combos':[],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
import subprocess
C=subprocess.run(['php','-r','foreach(["bootstrap","pizzeria-list-v1815","owner-v1847","owner-v1861","owner-more-v1881","owner-video-v1883","stop-v19320","qr-v1865","notify-v1875","os-menu-v19450","os-recipes-v19250","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";echo pp203900_code(47);'],capture_output=True,text=True).stdout.strip()
U={'User-Agent':'Mozilla/5.0 (iPhone)','Accept-Language':'et'}
first=lambda h:html.unescape(re.search(r'<div class="so50">.*?<h2>(.*?)</h2>',h).group(1)) if 'so50' in h else None
c,h,hd=get('c='+C,U);check('menu: the way in, the menu itself is there',c==200 and not bad(h) and 'Ei tea, mida võtta?' in h and 'v=0"' in h and '<nav class="gr">' in h,h[:300])
c,h,hd=get('c='+C+'&l=et&v=0',U);check('question 1: four answers, no menu, no cookie, no script',not bad(h) and h.count('class="va50"')==4 and 'class="gr"' not in h and not hd.get('Set-Cookie') and '<script' not in h,h[:300])
check('questions 2 and 3',get('c='+C+'&l=et&v=01',U)[1].count('va50')==2 and get('c='+C+'&l=et&v=011',U)[1].count('va50')==3)
g=lambda v,l='et':get('c='+C+'&l='+l+'&v='+v,U)[1]
h=g('0111');check('meat, spicy is fine → the spicy one first',first(h)=='Macho' and not bad(h),(first(h),h[-900:]))
check('no pizza with more cheese there → said honestly','see on kõige lähem' in h)
check('meat, not spicy, greens; names escaped',first(g('0122'))=='<b>Sink</b>' and '<b>Sink</b>' not in g('0122') and 'Macho' not in g('0122'),first(g('0122')))
h=g('0223');check('chicken, sweet: exact, reason in words',first(h)=='Cananas' and 'Sobib, sest peal on ananass.' in h,first(h))
check('fish',first(g('0322'))=='Al Tonno')
h=g('0421');check('no meat: cheese first, an unknown topping is never offered here',first(h)=='Formaggi' and 'Saladus' not in h and 'Margherita' in h,first(h))
check('own, half and kids pizzas are never suggested',not any(x in g('0%d2%d'%(a,b)) for a in(1,2,3,4) for b in(1,2,3) for x in('Oma Pizza','Pool ja pool','Laste eine')))
F=subprocess.run(['php','-r','foreach(["bootstrap","owner-v1847","os-recipes-v19250"] as $f)require_once "'+WEB+'/auth/$f.php";echo pp19251_file();'],capture_output=True,text=True).stdout.strip()
json.dump({'list':{'aaaaaaa1':{'name':'Cananas','brand':'peetri','rows':[{'i':'Juust','g':{}}],'al':['piim'],'alok':1},'aaaaaaa2':{'name':'Al Tonno','brand':'peetri','rows':[{'i':'Juust','g':{}}],'al':['kala']}}},open(F,'w'))
check('allergens: only the confirmed ones, as in the menu','Allergeenid: piim' in g('0223') and 'Allergeenid:' not in g('0322'))
check('Russian and English','Подходит' in g('0223','ru') and 'ананас' in g('0223','ru') and 'It fits' in g('0223','en'))
check('language switch keeps the answers','l=ru&amp;v=0223' in g('0223'))
check('a wrong address shows the menu',all('class="gr"' in g(v) for v in('9','05','013','0114','01111','x','%3Cb%3E')))
MENU['pizzas']=MENU['pizzas'][:2];json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'));h=g('0322');check('nothing fits → said in words',"Sellist pitsat siin menüüs pole" in h and not bad(h),h[-600:])
check('unknown code: 404 without questions',get('c=m0123456789&v=0',U)[0]==404 and 'va50' not in get('c=m0123456789&v=0',U)[1])
os.remove(LOC);print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
