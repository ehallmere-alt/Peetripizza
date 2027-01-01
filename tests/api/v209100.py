# 20.91: icons of an opened pizzeria, Kuu aruanne, Hinnad, the way in pictures, Standardite raamat, Tervis. Run after tests/api/setup.sh.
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
    r=subprocess.run(['php','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require "auth/os-sammud-v209100.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
main=lambda h:h[h.index('<main'):h.index('</main>')]
CSS=open(WEB+'/assets/os-sammud-v209100.css').read()
check('steps: a picture and a word each, no unknown icon',php('echo pp209100_steps([["leping","A"],["puudub","B"]]);').count('<svg')==1 and php('echo pp209100_ico("puudub");')=='')
c,h=page('kohad&open=47');m=main(h)
check('Pitseeriad: icons on the parts, the buttons do the same',c==200 and not bad(h) and bal(h) and all(re.search(r'<svg class="s91"[^>]*>.*?</svg>'+x,m) for x in('Köök</h3>','OS loeb ise</h3>','Tahvel</h3>','Värskenda<span class="w91">&nbsp;tahvel','Proovitšekk</button>','Logi tahvlid välja','Uus tahvel QR-iga')) and 'name="what" value="reload"' in m and 'name="what" value="test"' in m)
c,h=page('kuu');check('Kuu aruanne: whole, the pictures are not on paper',c==200 and not bad(h) and bal(h) and '@media print' in CSS and '.a4t th>:is(.ph70,.s91,.lg91){display:none!important}' in CSS)
c,h=page('teekond');check('Teekond: five steps',c==200 and not bad(h) and bal(h) and main(h).split('class="st91"')[1].split('</ol>')[0].count('<li>')==5)
c,h=page('eksam');check('Eksam: the way before the questions are confirmed',c==200 and not bad(h) and bal(h) and 'class="st91"' in h and 'Vaata küsimused üle' in h)
c,h=page('yleandmine');check('Üleandmine: four steps',c==200 and not bad(h) and bal(h) and main(h).split('class="st91"')[1].split('</ol>')[0].count('<li>')==4)
c,h=page('raamat');k=main(h).split('class="ms43"')[1].split('</ul>')[0];check('Raamat: an icon by everything missing',not bad(h) and bal(h) and k.count('<li>')>2 and k.count('<svg')==k.count('<li>'))
c,h=page('tervis');k=main(h).split('tv44more')[1];check('Tervis: icons on the last list',c==200 and not bad(h) and bal(h) and k.count('class="s91"')==5)
c,h=page('hinnad');m=main(h);J=re.findall(r'<a class="btn95" href="#([a-z0-9-]+)"',m);check('Hinnad: our word, every link has its part',c==200 and not bad(h) and bal(h) and 'Pakkumised' not in m and all('id="'+x+'"' in m for x in J),J)
check('no inline style',not any(' style="' in main(page(q)[1]) for q in('teekond','eksam','yleandmine','tervis','hinnad')))
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
