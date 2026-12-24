# 20.7: Robinsoni OS pack 7 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»): dough, products,
# complaint settings, new pizzeria, report. Local files only. Run after tests/api/setup.sh.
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
for pid in (47,65):
    json.dump({'days':{D(i):{'n':198,'m':198000,'mn':198,'p':198,'h':{'0':98,'12':100},'z':{'Margherita':30}} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'a%09d'%pid:{'seen':now-20,'kind':'Android','version':'20.0.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
json.dump({'agent':{'seen':now-9000,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-65.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
Z={'Margherita':90,'Pepperoni':80,'Peetri':70,'Bolognese':60,'Mafioso':50,'Primavera':40,'Cananas':30}
for pid in (47,65):
    json.dump({'days':{D(i):{'n':198,'m':198000,'mn':198,'p':420,'h':{'0':98,'12':100},'z':Z} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
json.dump({D(1):{'i':{'jahutatud_tainas':15},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-47.json','w'))
json.dump({D(1):{'i':{'jahutatud_tainas':4,'gluteenivaba':2},'n':1,'t':'09:10'}},open(PD+'/dough-site-days-65.json','w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
bal=lambda h:all(h.count('<'+t)-h.count('</'+t+'>')==0 for t in('section','details','ul','div'))
c,h=page('?v=tainas');L=h[h.find('dq41l'):h.find('id="tp60"')]
check('Tainas: only tubs = the number once',c==200 and not bad(h) and '<b class="q">15 vanni</b>' in L and L.count('15 vanni')==1 and 'viimati' in L,L[:400])
check('Tainas: other dough still named',re.search(r'<b class="q">6</b>',L) and '4 vanni' in L and 'gluteenivaba' in L,L[:900])
check('Tainas: explanation folded',h.count('<details class="how207"><summary>Kuidas arvutatakse</summary>')==1 and bal(h))
req(o,'os/',{'csrf':csrf(h),'action':'fr-seed'})
c,h=page('?v=tooted');R=h[h.find('class="rt207"'):h.find('id="lisandid320"')]
check('Tooted: groups and partners in one column, Lisandid after',c==200 and not bad(h) and 'id="grupid320"' in R and 'id="partner320"' in R and bal(h))
check('Tooted: partners that sold nothing are a short row (20.10)','class="zero10"' in R and 'Balbiino' in R[R.find('zero10'):] and '>0 tk<' not in R,R[-900:])
c,h=page('?v=kaebused&seaded=1');ids=re.findall(r'class="set47" id="(\w+)"',h)
check('Kaebuste seaded: every section once, right order, two columns',c==200 and not bad(h) and ids==['gmail','koodid','saada','ai','mallid'] and h.count('class="sg207"')==1 and bal(h),ids)
check('Kaebuste seaded: not connected = the steps are visible',h.find('steps47')<h.find('tk207') and 'Ühenduse seaded' not in h and all('value="%s"'%a in h for a in('kb-gmail','kb-codes','kb-switch','kb-ai-key','kb-tpl')))
req(o,'os/',{'csrf':csrf(h),'action':'a95','what':'new','n':'Test Uus','addr':'','b':'peetri','open':''})
c,h=page('?v=uus');a=re.search(r'\?v=uus&amp;a=([a-f0-9]+)',h);check('new pizzeria list',bool(a),h[-500:])
c,h=page('?v=uus&a='+a.group(1))
n=re.search(r'class="nx207"><span>Järgmine</span><a href="#(s95-\w+)">([^<]+)<',h)
check('Uus pitseeria: next step points to a real line',c==200 and not bad(h) and n and 'id="%s"'%n.group(1) in h and bal(h),n and n.groups())
req(o,'os/',{'csrf':csrf(h),'action':'a95','what':'tick','a':a.group(1),'s':n.group(1)[4:]})
c,h=page('?v=uus&a='+a.group(1));m=re.search(r'class="nx207"><span>Järgmine</span><a href="#(s95-\w+)">',h)
check('… and moves on after a tick',m and m.group(1)!=n.group(1),m and m.group(1))
c,h=page('?v=aruanne');P=h[h.find('class="pz87"'):];P=P[:P.find('</ol>')]
check('Aruanne: more pizzas for the computer, the phone keeps five',c==200 and not bad(h) and P.count('<li>')==5 and P.count('<li class="pc207">')==2 and 'class="fr207"' in h and bal(h),(P.count('<li>'),P.count('pc207')))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
