# 20.70.1: ☰ → Retseptid on the kitchen has only the pizzas on the menu of that pizzeria (m 0 = hidden there). The menu comes from the (mock)
# public page of the site, a copy is kept, and without it the list stays whole. Run after tests/api/setup.sh.
import glob,json,os,re,shutil,sys,tempfile,time
import urllib.request,urllib.parse,urllib.error
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));PD=A+'/web/d1/d2/peetripizza/private_data';M=A+'/menu88';C=PD+'/site-menu-v19880'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    r=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data).encode() if data else None,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status
    except urllib.error.HTTPError as e:x=e;code=e.code
    b=x.read().decode()
    for v in x.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,b
API='api/retseptid-v203100.php'
def rec(n,b='peetri'):return {'name':n,'brand':b,'rows':[{'i':'Juust','g':['100','200','','','','']}],'bake':'','steps':[],'photo':'','at':1}
names=['Margherita','Mafioso pizza','Tartufo','Uus Kolde pitsa','Pitsakaste']
json.dump({'list':{'aaaaaaa%d'%i:rec(n) for i,n in enumerate(names)}},open(PD+'/recipes-v19250.json','w'))
def page(P):return '<script>\nwindow.initialReactState = '+json.dumps({'productsData':{'pizzas':[{'name':n,'minPrice':6} for n in P]}})+';\n</script>'
card=lambda s,n:'<a class="location location--preorder" href="https://peetripizza.ee/pizzeria/%s"><div class="location__title">%s</div></a>'%(s,n)
def put(n,s):open(M+'/'+n+'.html','w').write(s)
def clean():shutil.rmtree(C,ignore_errors=True)
def shown():
    c,b=req(o,API);j=json.loads(b);return c,{x['n'] for x in j['list'] if x.get('m')!=0},{x['n'] for x in j['list']}
hits=lambda:len(open(M+'/hits.log').read().splitlines()) if os.path.exists(M+'/hits.log') else 0
def age(s):
    f=C+'/peetri-m-kose.json';j=json.load(open(f));j['at']=int(time.time())-s;json.dump(j,open(f,'w'))
shutil.rmtree(M,ignore_errors=True);os.makedirs(M);clean()
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
o={};c,h=req(o,'');req(o,'',{'csrf':re.search(r'name="csrf" value="([^"]+)"',h).group(1),'pizzeria_id':'65','password':'right-pass'})
c,s,a=shown();check('no menu from the site: the whole list, as before',c==200 and s==a==set(names),s)
clean();put('peetri-telli',card('kose','Kose')+card('kolde-selver','Kolde Selver'));put('peetri-kose',page(['MARGHERITA','Mafioso','Pool ja pool']))
os.makedirs(C);json.dump({'at':int(time.time()),'d':{'pizzas':[{'n':'Uus Kolde pitsa'}]}},open(C+'/peetri-m-kolde-selver.json','w'))
c,s,a=shown();check('only the menu of Kose; the own recipe no site menu knows stays',c==200 and s=={'Margherita','Mafioso pizza','Pitsakaste'},s)
check('hidden ones are still sent for a tap on an order',a==set(names),a)
n=hits();c,s,_=shown();check('a fresh copy: the site is not asked again',hits()==n and len(s)==3,hits()-n)
put('peetri-kose',page(['Tartufo']));age(4000);shown();time.sleep(.5);c,s,_=shown();check('an old copy is refreshed and the new menu counts',s=={'Tartufo','Pitsakaste'},s)
put('peetri-kose','<html>katki</html>');age(4000);shown();time.sleep(.5);c,s,_=shown();check('the site is broken: the last good menu stays',s=={'Tartufo','Pitsakaste'},s)
clean();put('peetri-kose',page(['Midagi muud']));c,s,_=shown();check('no pizza of the menu has a recipe: the whole list',s==set(names),s)
clean();shutil.rmtree(M)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
