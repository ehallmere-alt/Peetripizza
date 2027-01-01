# 20.31: recipes on the kitchen (api/retseptid-v203100.php): login, brand of the pizzeria, uploaded photos, allergens only after a
# person confirmed them, nothing about customers, read-only. Run after tests/api/setup.sh.
import glob,tempfile
import urllib.request,urllib.parse,urllib.error,re,os,sys,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    r=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data).encode() if data else None,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status
    except urllib.error.HTTPError as e:x=e;code=e.code
    b=x.read()
    for v in x.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,b,x.headers
API='api/retseptid-v203100.php'
g=lambda *v:list(v)+['']*(6-len(v))
L={'aaaaaaa1':{'name':'Margherita','brand':'peetri','rows':[{'i':'Juust','g':g('100','200')}],'bake':'300 °C','steps':['Kaste','Juust'],'photo':'abc','at':1,'al':['gluteen','piim'],'alok':1},
   'aaaaaaa2':{'name':'Pappa eri','brand':'pappa','rows':[{'i':'Sink','g':g('50')}],'bake':'','steps':[],'photo':'','at':1},
   'aaaaaaa3':{'name':'Ühine','brand':'koik','rows':[{'i':'Oliiv','g':g()}],'bake':'','steps':[],'photo':'','site':'pappa-a8c0qn8wnsn2snm9thpb','at':1,'al':['piim']}}
os.makedirs(PD+'/recipes-v19250',exist_ok=True);json.dump({'list':L},open(PD+'/recipes-v19250.json','w'))
open(PD+'/recipes-v19250/aaaaaaa1.jpg','wb').write(b'\xff\xd8\xff\xd9');open(PD+'/recipes-v19250/aaaaaaa2.jpg','wb').write(b'\xff\xd8\xff\xd9')
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
c,b,_=req({},API);check('no login: refused',c in(302,401,403) and b'Margherita' not in b,c)
o={};c,h,_=req(o,'');t=re.search(r'name="csrf" value="([^"]+)"',h.decode()).group(1)
req(o,'',{'csrf':t,'pizzeria_id':'65','password':'right-pass'})
c,b,hd=req(o,API);j=json.loads(b);by={x['n']:x for x in j['list']}
check('Kose (Peetri): own and common recipes, not Pappa',c==200 and j['ok'] and set(by)=={'Margherita','Ühine'},by)
m=by.get('Margherita',{});check('grams per size, oven, steps, own photo',j['sizes'][:2]==['VÕ','SÕ'] and m.get('r')==[['Juust',['100','200','','','','']]] and m['b']=='300 °C' and m['s']==['Kaste','Juust'] and m['p'].startswith(API+'?pilt=aaaaaaa1') and m['f']==1,m)
check('allergens: only the confirmed ones',[a[0] for a in m['a']]==['Gluteen','Piim (laktoos)'] and by['Ühine']['a'] is None,by)
check('without grams: marked',by['Ühine']['f']==0)
check('not cached',hd.get('Cache-Control')=='no-store, private')
c,b,hd=req(o,API+'?pilt=aaaaaaa1');check('photo of an own recipe',c==200 and b[:2]==b'\xff\xd8' and hd.get('Content-Type')=='image/jpeg',c)
c,b,_=req(o,API+'?pilt=aaaaaaa2');check('photo of the other brand: 404',c==404,c)
c,b,_=req(o,API+'?pilt=../recipes-v19250.json');check('no path from the address',c==404,c)
c,b,_=req(o,API+'?pilt[]=x');check('array in the address: 404',c==404 and b'Warning' not in b,c)
c,b,_=req(o,API,{'x':'1'});check('POST refused',c==405,c)
c,b,_=req(o,'dashboard.php');h=b.decode();check('kitchen: recipe layer before «tap = made», outside the comment',0<h.find('assets/retseptid-v203100.js')<h.find('assets/million-v1956.js') and h.rfind('-->',0,h.find('assets/retseptid-v203100.js'))>h.rfind('<!--',0,h.find('assets/retseptid-v203100.js')))
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
