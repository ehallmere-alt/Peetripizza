# 20.78: Grammid, Omahind, Allergeenid, Ekraanid and Tainas short: rows with photos, the rest under one tap. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',A+'/web/d1/peetri_owner_auth.php'],check=True)
open(A+'/web/d1/peetri_locations.php','w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
import time
now=int(time.time());N=lambda n:subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->modify($argv[1]." days")->format("Y-m-d");','--',str(n)],capture_output=True,text=True).stdout
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
RF=PD+'/recipes-v19250.json';OF=PD+'/os-omahind-v19960.json'
R={'11111111':{'name':'Margherita','brand':'peetri','rows':[row('Juust','90','120'),row('Kaste','60')],'steps':['Rulli'],'al':['gluteen','piim'],'alok':True},
 '22222222':{'name':'Pepperoni','brand':'peetri','rows':[row('Juust'),row('Pepperoni')]},
 '33333333':{'name':'Unistuste pitsa','brand':'peetri','rows':[row('Sink')]},
 '44444444':{'name':'Romana','brand':'peetri','rows':[row('Juust','90'),row('Sink','40')]}}
json.dump({'list':R},open(RF,'w'));json.dump({'p':{'juust':800,'kaste':300},'fix':{},'vat':24},open(OF,'w'))
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q);txt=lambda h:re.sub(r'\s+',' ',html.unescape(re.sub('<[^>]+>',' ',h)))
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form','fieldset'))
SEC=lambda h,a:h.split(a)[1].split('</section>')[0]
IMG='<img src="../assets/menuu-v20500/'
c,h=page('grammid');G={re.search(r'<legend class="sr">([^<]+)',x).group(1):x for x in h.split('<fieldset class="pz32"')[1:]}
check('Grammid: a row per pizza, only the first empty one is open',c==200 and not bad(h) and bal(h) and len(G)>=4 and [k for k,x in G.items() if '<details class="fo78 pz78" open>' in x]==[next(k for k,x in G.items() if 'grammid puudu' in x)],list(G))
check('Grammid: filled sizes on the closed row, photo by the name',all(x in G['Margherita'] for x in('VÕ · SÕ',IMG)) and 'grammid puudu' in G['Pepperoni'] and IMG not in G['Unistuste pitsa'],G['Margherita'][:600])
check('Grammid: the fields are all in the page',all('data-s="5"' in x for x in G.values()) and 'data-puudu32' in h)
req(o,'os/',{'csrf':csrf(h),'action':'g-save','b':'peetri','c':json.dumps([['22222222','Juust',0,'80']])})
_,h=page('grammid');check('Grammid: saving as before','data-id="22222222" data-full' in h and json.load(open(RF))['list']['22222222']['rows'][0]['g'][0]=='80')
json.dump({'list':R},open(RF,'w'))
c,h=page('kampaaniad&osa=omahind');S=SEC(h,'<h2>Pitsade omahind');top,wt=S.split('<details class="fo78 wt78">')
check('Omahind: with a cost first, the rest under one tap',c==200 and not bad(h) and bal(h) and '>Margherita</a>' in top and '>Romana</a>' not in top and '>Romana</a>' in wt and '1 pitsa ootab hinda' in wt,txt(S))
check('Omahind: says what the missing price gives','Siis on omahind olemas ühel pitsal.' in txt(top),txt(top))
json.dump({'p':{},'fix':{},'vat':24},open(OF,'w'))
L=dict(R);L['55555555']={'name':'Pikk','brand':'peetri','rows':[row('Aine %02d'%i,'10') for i in range(20)]};json.dump({'list':L},open(RF,'w'))
c,h=page('kampaaniad&osa=omahind');F=h.split('class="oh96f"')[1].split('</form>')[0]
check('Omahind: ten prices first, the others under one tap, all in the form',bal(h) and F.split('<details')[0].count('name="c[')==10 and 'Veel 13 koostisosa' in F and F.count('name="c[')==23 and len(set(re.findall(r'name="c\[(\d+)\]',F)))==23,F.count('name="c['))
check('Omahind: no table when nothing has a cost',h.split('<details class="fo78 wt78">')[0].count('class="oh96"')==0)
json.dump({'list':dict(R,**{'66666666':{'name':'Americana','brand':'peetri','rows':[row('Tainas','200'),row('Juust','90')]}})},open(RF,'w'))
c,h=page('allergeenid');A=SEC(h,'al32">');a,b=A.split('<details class="fo78">')
check('Allergeenid: questions first, confirmed under one tap',c==200 and not bad(h) and bal(h) and 'Kinnitatud: 1' in b and '<b>Margherita</b>' in b and '<b>Margherita</b>' not in a and 0<a.rfind('class="q32"')<a.find('<li><details'),(bal(h),'Kinnitatud: 1' in b,'<b>Margherita</b>' in b,a.rfind('class="q32"'),a.find('<li><details'),b[:300]))
ids=re.search(r'name="ids" value="([^"]+)"',h).group(1);req(o,'os/',{'csrf':csrf(h),'action':'al-save','b':'peetri','ids':ids,'al[11111111][]':['gluteen','piim'],'ok[11111111]':'1','ok[44444444]':'1','al[44444444][]':['gluteen','piim']})
J=json.load(open(RF))['list'];check('Allergeenid: saving keeps the confirmed one and adds the new one',J['11111111'].get('alok') and J['44444444'].get('alok') and not J['22222222'].get('alok'),(ids,{k:(v.get('al'),v.get('alok')) for k,v in J.items() if k in ids}))
c,h=page('retseptid');check('Retseptid: a photo or a pizza, no «0 sammu»',c==200 and not bad(h) and '0 sammu' not in h.replace('10 sammu','') and '2 koostisosa · 1 samm<' in h and '1 koostisosa · grammid puudu' in h and h.split('rc251-grid')[1].split('</ul>')[0].count('class="ph70"')>=1)
c,h=page('ekraanid');E=[x.split('</summary>')[0] for x in h.split('<details class="fo78"><summary>')[1:]];check('Ekraanid: two closed rows',c==200 and not bad(h) and bal(h) and len(E)==2 and 'Valmis kavad' in E[0] and 'Kava seaded' in E[1] and 'name="mall" value=' in h,E)
D=[PD+'/analytics-days-%d.json'%i for i in(47,65)]
for f in D:json.dump({'days':{N(-1):{'n':9,'m':9000,'mn':9,'p':9,'h':{'12':9},'z':{'Margherita':9}}}},open(f,'w'))
def dough(a,b):
    for i,d in((47,a),(65,b)):json.dump({N(d):{'i':{'jahutatud_tainas':5},'n':1,'t':'13:%02d'%i if i<60 else '09:10'}},open(PD+'/dough-site-days-%d.json'%i,'w'))
    return page('tainas&p=7')[1]
h=dough(-1,-1);Q=h.split('id="kes60"')[1].split('</section>')[0];check('Tainas: the same day is said once',not bad(h) and bal(h) and txt(Q).count('viimati')==1 and 'Kõik tellisid viimati' in Q,txt(Q))
h=dough(-1,-2);Q=h.split('id="kes60"')[1].split('</section>')[0];check('Tainas: different days stay in their rows',not bad(h) and txt(Q).count('viimati')==2 and 'Kõik tellisid' not in Q,txt(Q))
check('no inline style',not any(' style="' in page(q)[1].split('<main')[1] for q in('grammid','kampaaniad&osa=omahind','allergeenid','tainas')))
for f in[RF,OF]+D+[PD+'/dough-site-days-%d.json'%i for i in(47,65)]:os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
