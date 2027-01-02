# 20.73 (259, 262, 263, 264): one page per pizza, pages nobody opens, one's own reports, one word for one thing. Run after tests/api/setup.sh.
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

import datetime
now=datetime.datetime.now(datetime.timezone.utc).astimezone(__import__('zoneinfo').ZoneInfo('Europe/Tallinn')).date();day=lambda n:(now-datetime.timedelta(days=n)).isoformat()
cut=lambda h,a,b:h.split(a,1)[1].split(b,1)[0] if a in h else ''
J=lambda f:json.load(open(PD+'/'+f)) if os.path.exists(PD+'/'+f) else {}
DAY=lambda z:{'n':10,'t':9000,'p':sum(z.values()),'h':{'12':4,'18':6},'m':9000,'s':{},'z':z,'x':{},'hc':{'12':9000}}
json.dump({'days':{day(n):DAY({'Margherita':5,'Kebab pizza':2,'Coca-Cola':3}) for n in range(1,12)}},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{day(n):DAY({'Margherita':1}) for n in range(1,12)}},open(PD+'/analytics-days-65.json','w'))
row=lambda i,g:{'i':i,'g':{'0':g}}
def rec(n,b,g,**k):return dict({'name':n,'brand':b,'photo':'','rows':[row('Juust',g)],'bake':'','steps':[],'desc':''},**k)
def login(pw):
    j={};_,h=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
o=login('omanik-test-123');page=lambda q:req(o,'os/'+q)
_,h=page('?v=retseptid');T=csrf(h);F=PD+'/recipes-v19250.json'
st=J('recipes-v19250.json');L=st.get('list') or {};L.update({'aaaaaaaa':rec('Margherita','peetri','150'),'bbbbbbbb':rec('Kebab','peetri','',al=['gluteen']),'cccccccc':rec('Margherita','pappa','140')});st['list']=L;json.dump(st,open(F,'w'))
# ---- 259
c,h=page('?v=retsept&r=aaaaaaaa');M=cut(h,'<main','</main>');c2,h2=page('?v=toode&n=Margherita');M2=cut(h2,'<main','</main>')
check('259: recipe address: pieces, grams, days and pizzerias on one page',c==200 and not bad(h) and all(x in M for x in ['7 päeva','30 päeva','Retsept ja grammid','150<i class="gu11"> g</i>','id="paevad30"','Pitseeriate kaupa']),re.sub(r'<[^>]+>',' ',M)[:700])
check('259: the product address shows the same',c2==200 and not bad(h2) and 'Retsept ja grammid' in M2 and '150<i class="gu11"> g</i>' in M2 and 'id="paevad30"' in M2)
check('259: allergens nobody confirmed are named as missing, with the way to them','Allergeenid kinnitamata' in M and 'muuda=1#allergeenid' in M)
check('259: a site name with «pizza» at the end is counted for the recipe',re.search(r'30 päeva</dt><dd>22 tk',page('?v=retsept&r=bbbbbbbb')[1]),re.findall(r'päeva</dt><dd>[^<]*',page('?v=retsept&r=bbbbbbbb')[1]))
check('259: a drink keeps its own page',all(x in page('?v=toode&n=Coca-Cola')[1] for x in ['Coca-Cola','id="paevad30"']) and 'Retsept ja grammid' not in page('?v=toode&n=Coca-Cola')[1])
check('259: edit form opens and goes back to the pizza','class="bk98" href="?v=retsept&amp;r=aaaaaaaa"' in page('?v=retsept&r=aaaaaaaa&muuda=1')[1])
c,h=page('?v=veel');check('259: Grammid and Allergeenid are not in the menu, their pages open',not re.search(r'v=(grammid|allergeenid)"',cut(h,'class="koik60"','</main>')) and all(page('?v='+v)[0]==200 and 't67-tooted" aria-current' in page('?v='+v)[1] for v in ['grammid','allergeenid']))
# ---- 262
check('262: before 30 days it says when the answer comes','class="nt64"' in h and 'avamata64' not in h)
C=J('os-lehed-v206400.json');check('262: only pages and numbers are kept',set(C)=={'from','d'} and all(isinstance(n,int) for x in C['d'].values() for n in x.values()) and 'omanik' not in json.dumps(C),C)
json.dump({'from':day(40),'d':{'tooted':{day(2):4},'kuu':{day(39):3}}},open(PD+'/os-lehed-v206400.json','w'))
c,h=page('?v=veel');U=cut(h,'id="avamata64"','</section>');check('262: after 30 days: the unopened ones, an opened one is not there','v=kuu"' in U and 'v=tooted"' not in U and 'Kaebused' in U,U[:300])
c,_=req(o,'os/',{'csrf':T,'action':'lehed64','k':'hinnad'});c,h=page('?v=veel');A0=h.split('id="peidetud64"')[0]
check('262: hidden: only under Peidetud, no sub-tab, the address works','v=hinnad"' in cut(h,'id="peidetud64"','</section>') and 'v=hinnad"' not in A0 and 'v=hinnad"' not in cut(page('?v=tooted')[1],'<nav class="sub67"','</nav>') and page('?v=hinnad')[0]==200)
check('262: on the hidden page itself its sub-tab is lit',re.search(r'v=hinnad" aria-current',page('?v=hinnad')[1]))
req(o,'os/',{'csrf':T,'action':'lehed64','k':'hinnad','tagasi':'1'});check('262: Too tagasi','v=hinnad"' in cut(page('?v=tooted')[1],'<nav class="sub67"','</nav>') and 'peidetud64' not in page('?v=veel')[1])
for k in ['punktid','pitseeriad','<x>','aruanne2']:req(o,'os/',{'csrf':T,'action':'lehed64','k':k})
check('262: tabs, Seaded and unknown words can not be hidden',J('os-minu-v206400.json')['omanik']['h']==[],J('os-minu-v206400.json'))
req(o,'os/',{'csrf':'bad','action':'lehed64','k':'hinnad'});check('262: no csrf, no change',J('os-minu-v206400.json')['omanik']['h']==[])
# ---- 263
c,h=page('?v=aruanne&p=30');K=re.findall(r'name="koik\[\]" value="([^"]+)"',h);R0=h.count('class="rp13"')
check('263: the choice lists every report once, nothing put away yet',R0>3 and len(K)==R0 and len(set(K))==R0 and 'id="koik64"' not in h,(R0,K))
c,_=req(o,'os/',{'csrf':T,'action':'aruanded64','p':'30','koik[]':K,'on[]':K[:2]});c,h=page('?v=aruanne&p=30');N=cut(h,'id="koik64"','class="vr64"')
check('263: two stay, the rest lie in «Näita kõiki»',h.split('id="koik64"')[0].count('class="rp13"')==2 and N.count('class="rp13"')==R0-2 and 'veel %d'%(R0-2) in N and not bad(h),N[:200])
req(o,'os/',{'csrf':T,'action':'aruanded64','p':'30','koik[]':K,'on[]':K});check('263: all back','id="koik64"' not in page('?v=aruanne&p=30')[1])
# ---- 264
c,h=page('?v=frantsiis');T67=page('?v=tainas')[1];check('264: Partnerid are the franchisees, Tarnijad the suppliers',re.search(r'v=votjad" class="t-votjad">.*?Partnerid',h,re.S) and 't-partnerid' not in h and 'Tarnijad</span>' in T67 and 'Frantsiisivõtjad' not in h)
old=[]
for f in glob.glob(WEB+'/*.php')+glob.glob(WEB+'/auth/*.php')+glob.glob(WEB+'/api/*.php')+glob.glob(WEB+'/assets/*.js'):
    s=re.sub(r'/\*.*?\*/','',open(f,encoding='utf-8',errors='replace').read(),flags=re.S)
    old+=[(os.path.basename(f),m) for m in re.findall(r'.{0,20}(?:[Ss]aidi(?:le|l|lt)\b|[Ff]rantsiisivõtja|Päevapakkumise|Viimased hinnangud|Peetri lehe(?:le|l|lt)\b).{0,20}',s) if 'sellele saidile' not in m and 'отдельным' not in m]
check('264: the old words are gone from the texts',not old,old[:8])
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
