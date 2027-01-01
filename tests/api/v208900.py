# 20.89: groups in Allergeenid and Kirjad, sizes in the cells of Grammid, Tarnijad, posters of campaigns. Run after tests/api/setup.sh.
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

bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
txt=lambda h:re.sub(r'\s+',' ',html.unescape(re.sub('<[^>]+>',' ',h)))
def php(code,*a):
    r=subprocess.run(['php','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require "auth/os-ruhmad-v208900.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
main=lambda h:h[h.index('<main'):h.index('</main>')]
check('group: nothing without rows',php('echo pp208900_group("A",0,""),"|",pp208900_group("A",2,"<li></li>","w89","B");')=='|<h3 class="sp89 w89">A <span>2</span></h3><p class="sw89">B</p><ul><li></li></ul>')
check('poster: brand colour, only a known photo',all(x in php('require "auth/owner-video-v1883.php";echo pp208900_poster("pappa","pepperoni"),pp208900_poster("peetri","../x");') for x in('mp89 pappa','/pepperoni.webp','mp89 peetri','brand-peetri-v1895.png')) and '../x' not in php('require "auth/owner-video-v1883.php";echo pp208900_poster("peetri","../x");'))
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
json.dump({'list':{'11111111':{'name':'Margherita','brand':'peetri','rows':[row('Juust','90')],'al':['gluteen','piim'],'alok':True},'22222222':{'name':'Pepperoni','brand':'peetri','rows':[row('Juust'),row('Pepperoni')]},
 '33333333':{'name':'Unistuste pitsa','brand':'peetri','rows':[row('Sink')]},'55555555':{'name':'Americana','brand':'peetri','rows':[row('Tainas','200'),row('Juust','90')]},'44444444':{'name':'Tühi','brand':'peetri','rows':[]}}},open(PD+'/recipes-v19250.json','w'))
page('retseptid')
c,h=page('allergeenid');m=main(h)
n=[int(x) for x in re.findall(r'class="sp89[^"]*">[^<]*<span>(\d+)<',m)]
check('Allergeenid: the numbers of the groups are the rows, said once',c==200 and not bad(h) and bal(h) and n and sum(n)+1==m.count('name="ok[') and 'Seda pitsat kodulehe tabelis pole' not in m and m.count('Kodulehe tabelis pole')<=1,(n,m.count('name="ok[')))
a=m.split('Küsimusi pole <span>');check('Allergeenid: «Õige kõigile» leaves out what has a question',len(a)==2 and 'class="q32"' not in a[1] and 'Kinnitatud: 1' in a[1] and 'Koostisosad on lisamata.' in a[0].split('Kodulehe tabelis pole')[0])
c,h=page('grammid');m=main(h);check('Grammid: the size in every cell',c==200 and not bad(h) and bal(h) and m.count('data-s="0"')>0 and m.count('data-s="0"')==m.count('placeholder="VÕ"'))
c,h=page('votjad&osa=kirjad');m=main(h);check('Kirjad: icons, one heading',c==200 and not bad(h) and bal(h) and m.count('class="ic76"')==6 and m.count('class="sp89')==1 and 'k=onnitlus' in m)
c,h=page('votjad&osa=pakk');m=main(h);check('Pakk: pictures of the sheets',c==200 and not bad(h) and bal(h) and m.count('trykis-pisi-v204000/')==7)
c,h=page('tainas');check('Tainas ja ost: suppliers are Tarnijad',re.search(r's=partnerid"[^>]*>.*?Tarnijad',h,re.S) and h.count('<b>Partnerid</b>')<=1)
c,h=page('votjad');check('Partnerid: a logo by every pizzeria',not bad(h) and main(h).count('name="pids[]"')>0 and main(h).count('name="pids[]"')<=main(h).count('class="bl95"'))
for v,b in(('paevapilt','Postitused'),('aastapilt','Postitused')):
    c,h=page(v);check(v+': a way back',c==200 and not bad(h) and bal(h) and b in txt(main(h).split('<section')[0]))
c,h=page('trykised&osa=tellimus');check('Tellimus: page is whole',c==200 and not bad(h) and bal(h))
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
