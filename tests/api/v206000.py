# 20.60: Robinsoni OS menu in order: every page has one place, no page is lost, Halduskeskus opens from the kitchen's Seaded. Run after tests/api/setup.sh.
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
tabs=lambda h:re.findall(r'<span>([^<]+)</span></a>',re.sub(r'<a [^>]*x96.*?</a>','',h.split('<nav class="tabs tabs67"')[1].split('</nav>')[0]))
lit=lambda h:(re.findall(r't67-(\w+)[^"]*" aria-current',h) or ['gear' if re.search(r'gear60"[^>]*aria-current',h) else ''])[0]
sub=lambda h:h.split('<nav class="sub67"')[1].split('</nav>')[0] if '<nav class="sub67"' in h else ''
def walk(j,who,n=26):
    _,h=req(j,'os/?v=veel');h=re.sub(r'<section class="panel of61">.*?</section>','',h,flags=re.S);L=[html.unescape(x) for x in re.findall(r'<li><a href="(\?v=[^"]+)">',h.split('class="koik60"')[1].split('</main>')[0])]
    fails=[]
    for u in L:
        c,p=req(j,'os/'+u.split('#')[0]);v=re.match(r'\?v=(\w+)',u).group(1)
        if c!=200 or bad(p) or not re.search(r' v-%s[ "]'%v,p) or not lit(p) or (sub(p) and sub(p).count('aria-current')!=1):fails.append((u,c,lit(p)))
    check('%s: every one of the %d pages of «Kõik lehed» opens and has one lit place'%(who,len(L)),len(L)>=n and len(set(L))==len(L) and not fails,fails)
    return L
o=login('omanik-test-123');c,h=req(o,'os/')
check('owner: five tabs, Seaded in the header, no lock there',tabs(h)==['Täna','Aruanne','Menüü','Reklaam','Pitseeriad'] and 'gear60' in h and 'owner-logout' not in h.split('</header>')[0],tabs(h))
LO=walk(o,'owner')
_,src=0,open(WEB+'/omanik.php',encoding='utf-8').read()
views=set(re.findall(r"'([a-z-]+)'",src.split("if(!in_array($view,[")[1].split(']')[0]))
place=json.loads(subprocess.run(['php','-r','require $argv[1]."/auth/os-menuu-v206000.php";$o=[];foreach(array_slice($argv,2) as $v){$in=isset(PP206000_CHILD[$v]);foreach(pp206000_map() as $g)foreach($g[1] as $s)foreach($s[2] as $p)if(preg_match("/^".$v."(?![a-z-])/",$p[0]))$in=true;$o[$v]=$in;}echo json_encode($o);',WEB]+sorted(views),capture_output=True,text=True).stdout)
lost=[v for v,ok in place.items() if not ok and v not in ('kb-img','ek-fail','ft-img')]
check('a new page can not be forgotten: every view is on the map (pp206000_map) or belongs to one that is',not lost,lost)
_,h=req(o,'os/?v=grammid&b=peetri');check('v21.0.69: Grammid and Allergeenid lead to each other',lit(h)=='tooted' and re.search(r'class="sec67.*?v=allergeenid"',h,re.S) and re.search(r'class="sec67.*?v=grammid"',req(o,'os/?v=allergeenid')[1],re.S))
_,h=req(o,'os/?v=kampaaniad&osa=omahind');check('Omahind is in Menüü',lit(h)=='tooted' and '<h1>Omahind</h1>' in h)
_,h=req(o,'os/?v=kampaaniad&osa=reklaam');check('Postitused is in Reklaam, one strip of tabs, no old strip',lit(h)=='kampaaniad' and '<h1>Postitused</h1>' in h and 'aria-label="Kampaaniad"' not in h)
_,h=req(o,'os/?v=pitseeriad');check('Seaded: Kõik lehed and Lukusta, no video',lit(h)=='gear' and 'href="?v=veel"' in h and 'class="lk60"' in h and 'href="?v=video"' not in h)
_,h=req(o,'os/?v=frantsiis');check('Frantsiis: three groups, no Retseptid / Menüükaart twice, suppliers are in Tainas ja ost (v21.0.67)',h.count('class="fg60"')==3 and 's=partnerid"' not in h and 'class="t-retseptid"' not in h and 'class="t-menuu"' not in h)
p=subprocess.run(['php','-r','function pp206400_hidden(){return[];}function pp211500_empty(){return[];}require $argv[1]."/auth/os-menuu-v206000.php";echo pp206000_tiles([["x","?v=uusasi","Uus","",false]],fn($t)=>"<li>".$t[2]);',WEB],capture_output=True,text=True).stdout
check('a tile nobody grouped is still shown','<li>Uus' in p,p)
req(o,'os/',{'csrf':csrf(h),'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
m=login('juhataja-mari-1');_,h=req(m,'os/')
check('Juhataja: the same five tabs, the lock stays, no Seaded',tabs(h)==['Täna','Aruanne','Menüü','Reklaam','Pitseeriad'] and 'owner-logout' in h.split('</header>')[0] and 'gear60' not in h,tabs(h))
LM=walk(m,'Juhataja',24)
check('Juhataja does not see the pages of the owner',not [u for u in LM if re.search('omahind|arved|kontroll|pitseeriad|kkk|teekond',u)] and 'omahind' not in sub(req(m,'os/?v=tooted')[1]),LM)
c,h=req(o,'os/',{'csrf':csrf(req(o,'os/?v=pitseeriad')[1]),'action':'owner-logout'});check('Lukusta logs out','class="loginform"' in req(o,'os/')[1])
d=open(WEB+'/dashboard.php',encoding='utf-8').read();dr=d.split('<aside id="drawer"')[1].split('</aside>')[0]
check('kitchen: Halduskeskus opens from Seaded, its row in ☰ is hidden but kept',re.search(r'<a class="navitem" href="settings-pro-v1795.php" hidden style="display:none"',dr) and '<div class="pp1834-guide pp206000-haldus">' in d.split('id="settingsPage"')[1])
check('help page says the new way',open(WEB+'/abi.php',encoding='utf-8').read().count('☰ → Seaded → Halduskeskus')==3)
sec=lambda h:re.findall(r'href="([^"]+)"',h.split('<nav class="sec67')[1].split('</nav>')[0]) if '<nav class="sec67' in h else []
pg=lambda v:sec(html.unescape(req(o,'os/?v='+v)[1]))
o=login('omanik-test-123')
check('v21.0.67: what we buy stands together',pg('tainas')==['?v=karbid','?v=ost','?v=fr&s=partnerid','?v=fr&s=pakkumised'] and pg('fr&s=partnerid')==['?v=karbid','?v=ost','?v=fr&s=pakkumised'],(pg('tainas'),pg('fr&s=partnerid')))
check('v21.0.67: Frantsiis only its own part, pages with their own list have no second one',pg('arved')==['?v=fr&s=lepingud','?v=yleandmine'] and not any(pg(v) for v in('frantsiis','kohad','kampaaniad','aruanne','pitseeriad','veel','koht&id=47')),pg('arved'))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
