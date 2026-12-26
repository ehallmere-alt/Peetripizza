# 20.77 (278): «Kolm pitsat seltskonnale» in m.php: meat, spicy, vegetables of this pizzeria's own menu. Local files only. Run after tests/api/setup.sh.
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
MENU={'pizzas':[z('Pepperoni',['Pepperoni','Juust','Kaste'],c=700),z('Mafioso',['Kebab','Jalapeno','Juust'],['Terav'],c=850),z('Peetri Pizza',['Sink','Paprika','Juust'],c=900),z('Margherita',['Juust','Kaste']),
 z('Primavera Verde',['Rukola','Tomat','Juust'],c=650),z('Cananas',['Imeasi','Rukola','Juust']),z('Oma Pizza',['Sink','Juust']),z('Pool ja pool',[],hh=True)],'groups':[],'combos':[],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
C=subprocess.run(['php','-r','foreach(["bootstrap","pizzeria-list-v1815","owner-v1847","owner-v1861","owner-more-v1881","owner-video-v1883","stop-v19320","qr-v1865","notify-v1875","os-menu-v19450","os-recipes-v19250","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";echo pp203900_code(47);'],capture_output=True,text=True).stdout.strip()
def menu():json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
today=php('date_default_timezone_set("Europe/Tallinn");echo date("Y-m-d");')
def sold(z):json.dump({'days':{today:{'n':9,'m':9000,'z':z}}},open(PD+'/analytics-days-47.json','w'))
def three(l='et',v=''):
    c,h,hd=get('c='+C+'&l='+l+v);assert c==200 and not bad(h),h[:500]
    m=re.search(r'<section class="ko68">.*?</section>',h,re.S);b=m.group(0) if m else ''
    return [html.unescape(x) for x in re.findall(r'<h3>(.*?)</h3>',b)],html.unescape(b),h
sold({});L,b,h=three();check('meat, spicy, vegetables in this order',L==['Pepperoni','Mafioso','Primavera Verde'],(L,b))
check('names of the kinds, a photo each, the sum of the site prices','Kolm pitsat seltskonnale' in b and all(x in b for x in('Lihaga','Vürtsikas','Köögiviljadega')) and b.count('<img')==3 and 'alates <b>22,00' in b.replace('\xa0',' '),b)
check('it stands before the menu',h.index('ko68')<h.index('id="g0"') and 'style="' not in h)
sold({'Peetri Pizza':8,'Pepperoni':2,'Cananas':50});check('the best seller of this pizzeria; an unknown topping never comes in',three()[0]==['Peetri Pizza','Mafioso','Primavera Verde'],three()[0])
check('Russian and English','Три пиццы на компанию' in three('ru')[1] and 'С овощами' in three('ru')[1] and 'Three pizzas for a group' in three('en')[1])
check('not on the pages with questions',three(v='&v=0')[1]=='')
MENU['pizzas'][4]['c']=None;menu();check('a pizza without a price is not used: no set at all',three()[1]=='')
MENU['pizzas'][4]['c']=650;MENU['pizzas'].pop(1);menu();check('nothing spicy on the menu: no set',three()[1]=='')
os.remove(LOC);print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
