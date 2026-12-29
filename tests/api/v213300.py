# 21.0.33: «Kõik lehed» with words, page Koduleht (owner 29.12). Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
o=login('omanik-test-123');c,h,_=req(o,'os/?v=punktid');T=csrf(h);H=h.split('<header')[1].split('</header>')[0]
check('header: Kõik lehed and Seaded with words',c==200 and not bad(h) and re.search(r'class="h58-ico all213" href="\?v=veel"[^>]*>.*?<span>Kõik lehed</span></a>',H) and '<span>Seaded</span></a>' in H)
check('phone: the same way at the end of the page','class="ft213"><a href="?v=veel"' in h)
c,h,_=req(o,'os/?v=veel');H=h.split('<header')[1].split('</header>')[0]
check('on Kõik lehed only its own button is lit',re.search(r'all213"[^>]*aria-current="page"',H) and not re.search(r'gear60"[^>]*aria-current',H) and 'ft213' not in h)
c,h,_=req(o,'os/?v=koduleht');check('the page: three folds, the rest, what can not be changed',c==200 and not bad(h) and bal(h) and all(x in h for x in('id="kinni86"','id="oota86"','id="otsas86"','Hinnad kodulehel','OS-ist ei saa muuta')) and ' style=' not in h.split('<main')[1])
F=lambda h,i:h.split('id="%s"'%i)[1].split('</summary>')[0]
check('all off: said so',all('Väljas' in F(h,i) for i in('kinni86','oota86','otsas86')))
check('tried or not: the wait was, the rest was not','Proovimata' not in F(h,'oota86') and 'Proovimata' in F(h,'kinni86') and 'Proovimata' in F(h,'otsas86'))
rm=lambda i:json.load(open(PD+'/%s'%i)) if os.path.exists(PD+'/%s'%i) else {}
R=lambda:{f:open(f).read() for f in glob.glob(PD+'/*remote*47*')+glob.glob(PD+'/*remote*65*')}
b=R();c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'wait','m':'30','grp':'all'});check('switch off: nothing is sent','ok86=wait&n=0&s=2' in L(hd) and R()==b,L(hd))
req(o,'os/',{'csrf':T,'action':'switch','id':'47','what':'wait','on':'1','back':'kohad'})
c,h,_=req(o,'os/?v=koduleht');check('one of two is on','Sees 1 / 2' in F(h,'oota86'),F(h,'oota86'))
c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'wait','m':'30','grp':'all'});a=R();check('only the one with the switch gets the wait','./?v=koduleht&ok86=wait&n=1&s=1' in L(hd) and any('47' in f and '"m":30' in x.replace(' ','') for f,x in a.items()) and not any('65' in os.path.basename(f) and '"m":30' in x.replace(' ','') for f,x in a.items()),(L(hd),a))
c,h,_=req(o,'os/'+L(hd)[2:].split('#')[0]);check('said on the page, its fold is open','Ooteaeg: 1 pitseeriat. 1 jäi vahele' in h and 'id="oota86" open>' in h)
for m in('5','25','x'):
    c,_,hd=req(o,'os/',{'csrf':T,'action':'r86','what':'wait','m':m,'grp':'all'});check('minutes the site does not take: '+m,'n=0' in L(hd) and R()==a,L(hd))
c,_,hd=req(o,'os/',{'csrf':'x','action':'r86','what':'wait','m':'20','grp':'all'});check('no csrf, no change',R()==a)
c,h,_=req(o,'os/?v=kohad');check('Pitseeriad: no second copy, one link','id="mitu96"' not in h and 'class="to213"><a href="?v=koduleht"' in h)
req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['47']})
m=login('juhataja-mari-1');c,h,_=req(m,'os/?v=koduleht');check('Juhataja: his rows, no page and no tab Koduleht, but Kõik lehed',c==200 and not bad(h) and '<h1>Pitseeriad</h1>' in h and 'v=koduleht' not in h and 'mitu96' not in h and 'all213' in h)
c,_,hd=req(m,'os/',{'csrf':csrf(h),'action':'r86','what':'wait','m':'60','grp':'all'});check('Juhataja can not send',R()==a)
for v,t in(('teekond','Partneri teekond'),('raamat','Standardite raamat')):check('header: '+t,'<h1>%s</h1>'%t in req(o,'os/?v='+v)[1])
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
