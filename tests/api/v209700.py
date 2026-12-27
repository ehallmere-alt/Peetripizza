# 20.97.0: Tooted on the kitchen asks which toppings a pizza of THIS pizzeria has on the public menu (site ids kept in the copy).
# Read only: nothing may be sent to the site. Run after tests/api/setup.sh.
import glob,json,os,re,shutil,sys,tempfile,time
import urllib.request,urllib.parse,urllib.error
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));PD=A+'/web/d1/d2/peetripizza/private_data';M=A+'/menu88';C=PD+'/site-menu-v19880';F=C+'/peetri-m-kose.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None,method=None):
    r=urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data).encode() if data else None,method=method,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status
    except urllib.error.HTTPError as e:x=e;code=e.code
    b=x.read().decode()
    for v in x.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,b
API='api/pitsa-otsas-v209700.php'
top=lambda i,n:{'id':i,'name':n,'price':1}
P=[{'name':'Pool ja pool','isHalfAndHalf':True,'originalToppings':[],'minPrice':6},{'name':'Margherita','originalToppings':[top(29,'Juust'),top(19,'Kaste')],'minPrice':6},
   {'name':'Americana','originalToppings':[top(29,'Juust'),top(34,'Salaami '),{'id':5,'name':''}],'minPrice':6}]
shutil.rmtree(M,ignore_errors=True);os.makedirs(M);shutil.rmtree(C,ignore_errors=True)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
c,b=req({},API);check('without a login: nothing',c in(302,303,401,403) and 'pizzas' not in b,(c,b))
o={};c,h=req(o,'');req(o,'',{'csrf':re.search(r'name="csrf" value="([^"]+)"',h).group(1),'pizzeria_id':'65','password':'right-pass'})
c,b=req(o,API);j=json.loads(b);check('no menu from the site: null, no error',c==200 and j['ok'] and j['pizzas'] is None,b)
shutil.rmtree(C,ignore_errors=True)
open(M+'/peetri-telli.html','w').write('<a class="location location--preorder" href="https://peetripizza.ee/pizzeria/kose"><div class="location__title">Kose</div></a>')
open(M+'/peetri-kose.html','w').write('<script>\nwindow.initialReactState = '+json.dumps({'productsData':{'pizzas':P}})+';\n</script>')
c,b=req(o,API);j=json.loads(b)
check('pizzas of Kose with the site ids of their toppings, no «Pool ja pool»',c==200 and j['pizzas']==[{'n':'Margherita','t':[[29,'Juust'],[19,'Kaste']]},{'n':'Americana','t':[[29,'Juust'],[34,'Salaami']]}] and abs(j['at']-time.time())<60,b)
d=json.load(open(F));[p.pop('ti') for p in d['d']['pizzas']];json.dump(d,open(F,'w'))
c,b=req(o,API);check('a copy from before 20.97 has names only (id 0)',json.loads(b)['pizzas'][1]['t']==[[0,'Juust'],[0,'Salaami']],b)
c,b=req(o,API,{'x':'1'});check('POST is refused',c==405,c)
j=PD+'/official-dryrun-65.jsonl';check('nothing sent to the site',not os.path.exists(j) or 'otsas' not in open(j).read(),'')
shutil.rmtree(C,ignore_errors=True);shutil.rmtree(M)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
