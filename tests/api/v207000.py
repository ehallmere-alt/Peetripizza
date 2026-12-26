# 20.70: a picture where there were only words: icons of all pages, photos of pizzas, drawings of screens. Run after tests/api/setup.sh.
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
import datetime,time
now=int(time.time());today=subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout
D=PD+'/analytics-days-47.json';json.dump({'days':{today:{'n':9,'m':9000,'mn':9,'p':9,'h':{'12':9},'z':{'Margherita':5,'Unistuste pitsa':3,'Pepsi':1}}}},open(D,'w'))
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True)
json.dump({'at':now,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':now,'d':{'pizzas':[{'n':n,'c':690,'t':['Juust'],'l':[],'hh':False,'free':0} for n in('Margherita','Unistuste pitsa')],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'))
RC=PD+'/recipes-v19250.json';json.dump({'list':{'aaaaaaa1':{'name':'Margherita','brand':'peetri','rows':[{'i':'Juust','g':['80','','','','','']}],'bake':'','steps':[],'photo':'','at':1}}},open(RC,'w'))
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
IMG=r'<i class="ph70"><img src="(\.\./assets/menuu-v20500/[^"]+)"'
c,h=page('veel');k=h.split('class="koik60"')[1].split('</main>')[0];L=re.findall(r'<li><a href="[^"]+">(.*?)</a></li>',k,re.S)
check('Kõik lehed: every page has an icon and its name',c==200 and not bad(h) and len(L)>=35 and all(re.match(r'<svg viewBox="0 0 24 24".*?<(path|circle|rect|ellipse) .*</svg><span>[^<]+</span>$',x,re.S) for x in L),[x for x in L if not x.startswith('<svg')][:3])
def rows(h,pat):return {re.sub('<[^>]+>','',m[1]).strip():m[0] for m in re.finditer(pat,h,re.S)}
def both(R):
    a=next((v for k,v in R.items() if 'Margherita' in k),'');b=next((v for k,v in R.items() if 'Unistuste' in k),'');m=re.search(IMG,a)
    return bool(m) and os.path.isfile(WEB+'/'+m[1][3:]) and 'class="ph70"' in b and '<img' not in b
c,h=page('hinnad');check('Hinnad: photo by the name; an unknown pizza gets a plain one',c==200 and not bad(h) and both(rows(h,r'<li>(<i class="ph70">.*?</div>)')),h[h.find('it88'):][:600])
c,h=page('tooted&p=7');check('Tooted: the same in «Mida müüdi»',c==200 and not bad(h) and both(rows(h.split('id="muudi60"')[1],r'<li>(<span class="nm">.*?</a>)')))
c,h=page('tooted&p=7&mt=joogid');check('drinks stay without a plain pizza','class="ph70"' not in h.split('id="muudi60"')[1].split('</section>')[0])
c,h=page('aruanne');check('Aruanne: the same in «Populaarsemad pitsad»',c==200 and not bad(h) and both(rows(h,r'(<span class="nm87"><i class="ph70">.*?</a>)')))
c,h=page('kampaaniad&osa=omahind');check('Omahind: photo, the € sign stays with its number',c==200 and not bad(h) and re.search(r'class="th70">'+IMG,h) and 'kodulehel alates 6,90\u00a0€' in h,h[h.find('th70'):][:500])
c,h=page('ekraanid');check('Ekraanid: a drawing on each of the six buttons',c==200 and not bad(h) and h.count('<svg class="sc70"')==6 and 'NAN' not in h)
c,h=page('kampaaniad');check('Kampaaniad: three rows with icons',c==200 and not bad(h) and len(re.findall(r'<a class="i70" href="[^"]+"><svg',h))==3)
c,h=page('kampaaniad&osa=reklaam');n=h.split('nav37')[1].split('</nav>')[0];check('Postitused: every page has an icon',c==200 and not bad(h) and n.count('<a ')==n.count('<svg')==6,n[:400])
c,h=page('menuu');check('Menüükaart: back to Retseptid',c==200 and not bad(h) and re.search(r'class="rc251-back"><a [^>]*href="\?v=retseptid"',h),h[h.find('rc251-back'):][:300])
check('no inline style',not any(' style="' in page(q)[1].split('<main')[1] for q in('veel','hinnad','ekraanid','kampaaniad')))
for f in[D,RC,SM+'/peetri-list.json',SM+'/peetri-m-kolde-selver.json']:os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
