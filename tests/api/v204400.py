# 20.47: Frantsiis — Partneri teekond (146), Eksam (147), Standardite raamat (148), Pitseeriate kaart (150). Local files only.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode('utf-8','replace');hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode('utf-8','replace');hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>900011,'name'=>'Mere pst']];")
now=datetime.datetime.now(datetime.timezone.utc);n=int(time.time())
def L(i,name,reg):return {'id':i,'name':name,'region':reg}
json.dump({'at':n,'items':[L(47,'Kolde Selver','Tallinn'),L(65,'Kose','Kose'),L(9,'Aardla','Tartu'),L(12,'Veeriku','Tartu'),L(64,'Vudila Go','Tartu'),L(2,'Saaremaa (Auriga)','Saaremaa'),L(18,'Viimsi','Viimsi'),L(99,'<b>Uus</b>','Kuu')]},open(PD+'/pizzeria-list.json','w'))
json.dump({'at':n,'items':[L(900011,'Mere pst','Tallinn')]},open(PD+'/pizzeria-list-pappa.json','w'))
json.dump({'at':n,'rows':{'47':{'wait':30,'closed':True,'hours':[],'phone':'','toppings':[],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
day=lambda k:(datetime.datetime.now()-datetime.timedelta(days=k)).strftime('%Y-%m-%d')
json.dump({'days':{day(2):{'n':10,'m':123400,'p':12},day(45):{'n':10,'m':999900}}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{day(3):{'n':2,'m':5000,'p':2}}},open(PD+'/analytics-days-65.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
get=lambda q,j=o:req(j,'os/?v='+q)[1]
def post(j,action,**k):
    d={'csrf':j['t'],'action':action};d.update(k);return req(j,'os/',d)[2].get('Location','')
h=get('frantsiis');o['t']=csrf(h)
check('hub: four new tiles',not bad(h) and all('?v='+x+'"' in h for x in['teekond','kaart','eksam','raamat']),h[-600:])

# 146
h=get('teekond');check('path: empty page with a sample',not bad(h) and 'Uus avaldus' in h and 'nd206-teekond' in h)
check('path: no name, no partner',post(o,'tk43',what='new',n=' ').endswith('ok43=nimi') and not os.path.exists(PD+'/os-teekond-v204400.json'))
r=post(o,'tk43',what='new',n='Mari <b>Maasikas',t='Valga',ph='+372 5555',e='vale',b='peetri',x='Rida 1\nRida 2');P=re.search(r'p=([a-f0-9]{8})',r).group(1)
check('path: saved, a wrong e-mail stays empty',r.endswith('ok43=mail') and json.load(open(PD+'/os-teekond-v204400.json'))['p'][P]['e']=='')
h=get('teekond&p='+P);check('path: application done, meeting is next',not bad(h) and 'Mari b Maasikas' in h and 'Kohtumine tehtud' in h and 'Alusta avamise nimekirja' not in h,h[-900:])
post(o,'tk43',what='date',p=P,d=day(3));h=get('teekond');check('path: a passed date is said',' · möödas' in h and '1 möödas' in get('frantsiis'))
post(o,'tk43',what='step',p=P,k='kohtumine');post(o,'tk43',what='step',p=P,k='leping');h=get('teekond&p='+P)
check('path: contract done, training next, the date is cleared','Koolitus tehtud' in h and 'möödas' not in h and 'Alusta avamise nimekirja' in h)
r=post(o,'tk43',what='av',p=P);a=re.search(r'v=uus&a=([a-f0-9]{8})',r);J=json.load(open(PD+'/os-avamised-v19950.json'))['a']
check('path: opening list made once',a and J[a.group(1)]['n']=='Valga' and post(o,'tk43',what='av',p=P)=='./?v=uus&a='+a.group(1) and len(json.load(open(PD+'/os-avamised-v19950.json'))['a'])==1,r)
J[a.group(1)]['pid']=65;json.dump({'a':J},open(PD+'/os-avamised-v19950.json','w'))
h=get('teekond&p='+P);check('path: first order found by itself = open','Pitseeria on avatud' in h and 'OS leidis ise' in h)
check('path: open partners are folded','Avatud 1' in get('teekond'))
J[a.group(1)]['pid']=0;json.dump({'a':J},open(PD+'/os-avamised-v19950.json','w'))
post(o,'tk43',what='step',p=P,k='leping');check('path: a step can be taken back','Leping tehtud' in get('teekond&p='+P))
post(o,'tk43',what='off',p=P);check('path: paused','Pooleli jäetud 1' in get('teekond'))
post(o,'tk43',what='del',p=P);x=len(json.load(open(PD+'/os-teekond-v204400.json'))['p']);post(o,'tk43',what='del',p=P,sure=1)
check('path: deleted only when sure',x==1 and json.load(open(PD+'/os-teekond-v204400.json'))['p']==[],x)

# 147
E=PD+'/os-eksam-v204400.json'
h=get('eksam');check('exam: closed until approved',not bad(h) and 'mustandina' in h and 'osa=tee' not in h and 'Lõpeta eksam' not in get('eksam&osa=tee'))
h=get('eksam&osa=kysimused');q=re.findall(r'name="(q\[\d+\]\[\d\])"[^>]*?(?:value="([^"]*)"|>([^<]*)</textarea>)',h)
import html as H
Q={k:H.unescape(a or b) for k,a,b in q};check('exam: ten questions, three answers each',len(Q)==40 and all(Q.values()),len(Q))
B=dict(Q);B['q[3][2]']=B['q[3][1]'];check('exam: two same answers can not be approved',post(o,'ks43',what='q',kinnita=1,**{'pass':8},**B).endswith('tyhi') and json.load(open(E))['ok']==0)
check('exam: approved',post(o,'ks43',what='q',kinnita=1,**{'pass':8},**Q).endswith('kinnitatud') and 'Alusta eksamit' in get('eksam'))
def take(j,wrong,pid=47,name='Jaan Tamm',**k):
    h=get('eksam&osa=tee',j);d={'what':'tee','n':name,'pid':pid,'ver':re.search(r'name="ver" value="([^"]+)',h).group(1)}
    for i in range(10):
        an={H.unescape(t):v for v,t in re.findall(r'name="a\['+str(i)+r'\]" value="([a-f0-9]{12})" required><span>([^<]*)',h)}
        d['a[%d]'%i]=an[Q['q[%d][%d]'%(i,2 if i<wrong else 1)]]
    d.update(k);return post(j,'ks43',**d)
h=get('eksam&osa=tee');check('exam: the page does not tell which answer is right',not re.search('data-|right|oige|õige vastus',h[h.index('<ol>'):h.index('</ol>',h.index('<ol>'))]))
r=take(o,2);R=re.search(r'r=([a-f0-9]{8})',r).group(1);h=get('eksam&r='+R)
check('exam: 8 of 10 passes, two to read again',not bad(h) and '8 / 10' in h and 'Eksam tehtud' in h and h.count('<li>'+H.escape(Q['q[0][0]'],quote=False))==1 and H.escape(Q['q[0][1]']) not in h,h[-900:])
h=get('eksam&osa=tunnistus&r='+R);check('certificate: name, pizzeria, points',not bad(h) and all(x in h for x in['Tunnistus','Jaan Tamm','Kolde Selver','8 / 10','tn43 peetri43']))
r=take(o,3);F=re.search(r'r=([a-f0-9]{8})',r).group(1);h=get('eksam&osa=tunnistus&r='+F);check('exam: 7 of 10 fails, no certificate','7 / 10' in h and 'tn43' not in h and 'Proovi uuesti' in h)
check('exam: a strange answer, an old page, a strange pizzeria',take(o,0,**{'a[1]':'x'}).endswith('vasta') and take(o,0,ver='1').endswith('muutus') and take(o,0,pid=12).endswith('nimi'))

# a Juhataja of Kose
req(o,'os/',{'csrf':o['t'],'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
j={};c,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'});h=get('frantsiis',j);j['t']=csrf(h)
check('Juhataja: exam and book, no path and no map','?v=eksam"' in h and '?v=raamat"' in h and '?v=teekond' not in h and '?v=kaart' not in h)
check('Juhataja: path and map do not open',all('class="mp43"' not in get(x,j) and 'Uus avaldus' not in get(x,j) for x in['teekond','kaart']))
post(j,'tk43',what='new',n='Vargsi');check('Juhataja: can not write the path','Vargsi' not in open(PD+'/os-teekond-v204400.json').read())
q0=open(E).read();post(j,'ks43',what='q',kinnita=1,**{'pass':1},**{k:'x'+k for k in Q});post(j,'ks43',what='del',r=R,sure=1);post(j,'rm43',reeglid='Vargsi')
check('Juhataja: questions, results of others and the book stay',open(E).read()==q0 and not os.path.exists(PD+'/os-raamat-v204400.json') and 'mustand' not in get('eksam&osa=kysimused',j))
check('Juhataja: does not see results of other pizzerias','Jaan Tamm' not in get('eksam',j) and 'Jaan Tamm' not in get('eksam&r='+R,j) and 'Jaan Tamm' not in get('eksam&osa=tunnistus&r='+R,j))
r=take(j,0,pid=47);check('Juhataja: only own pizzeria',r.endswith('nimi'));r=take(j,0,pid=65,name='Liis');check('Juhataja: exam at own pizzeria','r=' in r and 'Liis' in get('eksam',j) and '10 / 10' in get('eksam',j))
h=get('raamat&b=pappa',j);check('Juhataja: the book of own brand, no owner notes',not bad(h) and 'bk43 peetri43' in h and 'veel puudu' not in h and 'Muuda tekste' not in h)
check('nobody without a login',all(not re.search(r'class="[^"]*43[ "]',req({},'os/?v='+x)[1]) for x in['teekond','eksam','raamat','kaart'])) # only classes: the csrf token can end with 43 too

# 148
h=get('raamat');check('book: parts from OS, the missing ones are said',not bad(h) and all(x in h for x in['Sisukord','Bränd','Töö tellimustega','Raamatus on veel puudu','Pitseeria välimus']) and 'id="o43-2"' not in h,re.findall('id="o43-.*?</h3>',h))
json.dump({'list':{'aaaaaaaa':{'name':'Pepperoni','brand':'peetri','rows':[{'i':'Juust','g':['100','150','','']}],'steps':['Venita <i>']},'bbbbbbbb':{'name':'Tuunikala','brand':'koik','rows':[{'i':'Tuunikala','g':['','','','']}]},'cccccccc':{'name':'Näide','demo':1,'rows':[{'i':'Juust','g':['1','','','']}]},'dddddddd':{'name':'Punane','brand':'pappa','rows':[]}}},open(PD+'/recipes-v19250.json','w'))
h=get('raamat');b=h[h.index('class="bk43'):]
check('book: recipes with grams first, never invented, no examples','Koostis, g</th>' in b and '<td>100</td>' in b and b.index('Pepperoni')<b.index('Tuunikala') and b.count('Grammid lisanduvad')==1 and 'Näide' not in b and 'Punane' not in b and 'Venita &lt;i&gt;' in b and 'Grammid puudu: 1 / 2 pitsal' in h,b[-900:])
h=get('raamat&b=pappa');b=h[h.index('class="bk43'):];check('book: Pappa has its own',"Punane" in b and 'Pepperoni' not in b and 'pappa43' in b)
post(o,'rm43',valimus='Silt põleb.\n\nLett on puhas.',vorm='Must põll',reeglid='Üks\nKaks <b>');h=get('raamat');b=h[h.index('class="bk43'):]
check('book: own texts',all(x in b for x in['Lett on puhas.','Must põll','Kaks &lt;b&gt;','Töörõivad']) and '#r43-valimus' not in h)
check('book: no photo, 404',req(o,'os/?v=raamat&foto=valimus')[0]==404 and req(o,'os/?v=raamat&foto=../x')[0]==404 and 'JPEG' not in req({},'os/?v=raamat&foto=valimus')[1])

# 150
h=get('kaart');check('map: all pizzerias of both sites',not bad(h) and '<b>9</b><span>pitseeriat' in h and '&lt;b&gt;Uus' in h[h.index('Kaardil puudu'):] and '<b>Uus' not in h,h[-900:])
m=h[h.index('class="mp43"'):h.index('</svg>',h.index('class="mp43"'))]
check('map: circles by town',all(x in m for x in['Tallinn ja ümbrus: 4 pitseeriat, ','Tartu: 2 pitseeriat','Vudila: 1 pitseeria,','Kuressaare: 1']) and 'Haabneeme' not in m and 'Haabneeme: 1' in h and 'Kose: 1' in h,re.findall('aria-label="([^"]*)',m))
check('map: sales of 30 full days, only what OS knows','1 234 €' in h and 'OS näeb 2 pitseeria müüki, kokku on neid 9' in h and '9 999' not in h)
e=h[h.index('Kus meid veel pole'):];check('map: empty towns with distance','<b>Narva</b>' in e and 'lähim' in e and '<b>Tartu</b>' not in e and '<b>Maardu</b>' not in e.split('Näita kõiki')[0])
check('map: a tap opens the town','<details class="tw43" open><summary><i class="p43-' in get('kaart&linn=Tartu') and not bad(get('kaart&linn[]=x')))
os.remove(PD+'/analytics-days-47.json');os.remove(PD+'/analytics-days-65.json')
h=get('kaart');check('map: works without any sales',not bad(h) and 'Kus müüakse rohkem' not in h)
print(f'{sum(res)}/{len(res)}');raise SystemExit(0 if all(res) else 1)
