# 20.41: pizza of the month (109), a new pizza by steps (110), which ad worked (111). Local files only.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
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
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)

def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","stop-v19320","os-recipes-v19250","os-kaebused-v19530","os-otsus-v201000","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
MENU={'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust'],'l':[],'hh':False,'free':0},{'n':'<b>Bad</b>','c':590,'t':['Juust'],'l':[],'hh':False,'free':0},{'n':'Pool ja pool','c':650,'t':[],'l':[],'hh':True,'free':0}]+[{'n':x,'c':700,'t':['Juust'],'l':[],'hh':False,'free':0} for x in['Margherita','Mafioso','Cananas','Americana','Siciliana','Bolognese','Al Tonno']],
 'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0},{'n':'Saku Originaal õlu','c':350,'t':'','off':0}]}],'combos':[{'n':'Pere','t':['2 pitsat'],'c':2000,'was':2500}],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))


t=datetime.datetime.now(__import__('zoneinfo').ZoneInfo('Europe/Tallinn')).date();D=lambda i:(t-datetime.timedelta(days=i)).isoformat()
Z={'Margherita':30,'Pepperoni':25,'Mafioso':20,'Americana':12,'Bolognese':9,'Romana':6,'Cananas':2,'Pepsi':50}
N=datetime.datetime.now(__import__('zoneinfo').ZoneInfo('Europe/Tallinn'));PART=(N.hour+N.minute/60)/24 # today is as far as the clock says
def days(k,grow=()):
    return {'days':{D(i):dict(n=int(40*k),m=int(40*k*1500*(1 if i else PART)),mn=40,p=int(104*k),h={str(x):4 for x in range(0,24)},z={a:int(b*k*(1 if a not in grow or i<=28 else .5)) for a,b in Z.items()}) for i in range(70)}}
for i,k in ((47,1),(65,.5)):json.dump(days(k,('Bolognese',)),open(PD+'/analytics-days-%d.json'%i,'w'))
P=[{'n':n,'c':650+i*10,'t':['Juust','Peekon'],'l':[],'hh':False,'free':0} for i,n in enumerate(['Margherita','Pepperoni','Mafioso','Americana','Bolognese','Romana','Cananas'])]
MENU['pizzas']=P;json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
O={};c,h,_=req(O,'os/');c,h,_=req(O,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(O,'os/?v=kampaaniad'+q)[1]
F=PD+'/os-kuupitsa-v204100.json';K=PD+'/os-kampaaniad-v19950.json';js=lambda f:json.load(open(f)) if os.path.exists(f) else {}
h=page('');T=csrf(h);check('Kampaaniad: two rows and a tab','osa=kuupitsa' in h and 'osa=uuspitsa' in h and 'osa=tulemused' in h and not bad(h))
post=lambda **d:req(O,'os/',{'csrf':T,'action':'m41',**d})[2]['Location']
# 109
h=page('&osa=kuupitsa');A=re.findall(r'name="n" value="([^"]+)"',h)
check('three pizzas are advised, not the first three, not a drink',len(A)==3 and not set(A)&{'Margherita','Pepperoni','Mafioso','Pepsi'},A)
check('a growing one comes first',A[:1]==['Bolognese'],A);check('nothing is written by looking',not os.path.exists(F) and not os.path.exists(K))
check('a pizza that was not advised is refused','ok41=viga' in post(what='kuu',b='peetri',n='Margherita') and 'ok41=viga' in post(what='kuu',b='pappa',n=A[0]) and not os.path.exists(K))
l=post(what='kuu',b='peetri',n=A[0]);k=js(K).get('k',{});r=list(k.values())[0] if k else {}
check('one tap: campaign with price of the site, toppings, all pizzerias','ok41=tehtud' in l and len(k)==1 and r['p']=='alates 6,90 €' and r['d']=='Juust, Peekon' and sorted(r['ids'])==[47,65] and r['tn']==A[0] and r['to'][:7]==r['from'][:7],(l,r))
tk=js(PD+'/owner-tasks-v1881.json').get('t',{});check('and a task for the kitchens',len(tk)==1 and A[0] in list(tk.values())[0]['t'],tk)
check('a second tap makes no second campaign','ok41=olemas' in post(what='kuu',b='peetri',n=A[1]) and len(js(K)['k'])==1)
h=page('&osa=kuupitsa');kid=list(k)[0];check('chosen: links to poster and post, no advice',f'v=plakat&amp;k={kid}' in h and 'Soovitus:' not in h and not bad(h))
c,h,_=req(O,f'os/?v=plakat&k={kid}&br=peetri');check('the poster opens',c==200 and A[0] in h and not bad(h))
j=js(K);j['k'][kid].update({'from':D(7),'to':D(1)});json.dump(j,open(K,'w'));h=page('&osa=kuupitsa')
check('result: pieces before and during','Tulemus: <b>91 tk' in h and 'enne 91 tk' in h,re.findall(r'Tulemus:.{0,120}',h))
# 110
check('bad date or empty name is refused','ok41=viga' in post(what='uus',b='peetri',n='',**{'from':D(0)}) and 'ok41=viga' in post(what='uus',b='peetri',n='X',**{'from':'2020-13-01'}))
post(what='uus',b='peetri',n='Romana',**{'from':D(28)});check('the same pizza twice: refused','ok41=olemas' in post(what='uus',b='peetri',n='romana',**{'from':D(0)}))
l=post(what='uus',b='peetri',n='<b>Talve</b>',**{'from':D(-5)});U=js(F)['u'];h=page('&osa=uuspitsa');check('names are escaped','<b>Talve</b>' not in h.replace('</b><b>','') and not bad(h))
sec=lambda h,x:h[h.index('id="u'+x+'"'):].split('Kustuta siit')[0]
u=[x for x,r in U.items() if r['n'].lower()=='romana'][0];w=[x for x in U if x!=u][0];s=sec(h,u)
check('price on the site ticks itself','Hind kodulehel: alates 7,00 €' in s,s[:900]);check('recipe is still open','name="action" value="rc-add"' in s and s.count('class="ok41"')==1)
check('four weeks: pieces, place, advice','Kokku <b>252 tk</b>, 6. koht' in s and 'lõpeta' in s,re.findall(r'Kokku.{0,120}',s));check('before the start no sales','Müük, 4 n' not in sec(h,w))
l=post(what='reklaam',u=u);h=page('&osa=uuspitsa');check('poster and task with one tap','ok41=tehtud' in l and sec(h,u).count('class="ok41"')==2 and 'v=plakat' in sec(h,u) and len(js(K)['k'])==2,l)
check('again: no second campaign','ok41=olemas' in post(what='reklaam',u=u) and len(js(K)['k'])==2)
post(what='otsus',u=u,d='lopetan');check('decision is kept','Lõpetatud' in sec(page('&osa=uuspitsa'),u) and js(F)['u'][u]['dec']=='lopetan')
post(what='kustuta',u=w);check('delete needs the second tap',w in js(F)['u']);post(what='kustuta',u=w,sure='1');check('deleted',w not in js(F)['u'] and len(js(K)['k'])==2)
# 111
json.dump({'u':{kid+'-p47':{'url':'https://peetripizza.ee','d':{D(2):7,D(45):100}},kid+'-p0':{'url':'https://peetripizza.ee','d':{D(1):2}}}},open(PD+'/os-qr-v19960.json','w'))
json.dump({'c':{'m0123456789':65},'d':{'65':{D(3):5,D(40):50}}},open(PD+'/os-laud-v203900.json','w'))
h=page('&osa=tulemused');check('v21.0.66: with numbers there is the print button','data-pr48' in h);row=lambda x:re.sub(r'<[^>]+>','|',re.search(r'<tr><th>(?:(?!</tr>).)*'+x+r'.*?</tr>',h,re.S).group(0))
check('openings of 30 days only, by campaign','|9|' in row(A[0]),row(A[0]));check('by pizzeria','|7|' in row('Kolde Selver') and '|5|' in row('Kose'),(row('Kolde Selver'),row('Kose')))
check('sums and the shared poster','<dd>9</dd>' in h and '<dd>5</dd>' in h and 'Ühist plakatit avati 2 korda' in h and not bad(h))
check('steady sales show no change','–' not in row('Kose').split('|')[-3] and not re.search(r'[+−-](?:[2-9]|\d\d)\d*%',row('Kose')),row('Kose'))
# rights
N={};c,h,_=req(N,'os/?v=kampaaniad&osa=tulemused');check('without a login nothing','töötas' not in h)
before=open(F).read();req(O,'os/',{'csrf':'wrong','action':'m41','what':'kustuta','u':u,'sure':'1'});check('without the form key nothing changes',open(F).read()==before)
c,h,_=req(O,'os/?v=pitseeriad');check('Andmed names the new file','Kuu pitsa ja uue pitsa sammud' in h or 'Kuu pitsa ja uue pitsa sammud' in req(O,'os/?v=pitseeriad&osa=andmed')[1])
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
