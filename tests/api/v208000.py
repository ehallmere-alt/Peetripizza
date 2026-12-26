# 20.80: Andmed in groups, Hinnad on the phone, Kampaania without empty places, Kaebuste seaded as rows, pictures in Raske olukord. Run after tests/api/setup.sh.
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
    r=subprocess.run(['php','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require "auth/os-selge-v208000.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
c,h=page('pitseeriad');A=h[h.find('id="andmed"'):];ph=A[A.find('class="ad18"'):];ph=ph[:ph.find('</div>')];tb=A[A.find('class="d71'):] if 'class="d71' in A else A[A.find('<table'):];tb=tb[:tb.find('</table>')]
n=ph.count('Hoitakse: ')
check('Andmed: five closed groups on the phone',c==200 and not bad(h) and bal(h) and ph.count('<details class="fo78 gr80">')==5 and n>=35 and sum(map(int,re.findall(r'<small>(\d+)</small></span></summary><details',ph)))==n,(n,ph.count('gr80')))
check('Andmed: the table has every row under the same groups',tb.count('class="g80"')==5 and tb.count('<tr')==n+6,(tb.count('<tr'),n))
g=json.loads(php('$o=[];foreach([["Logid (sait)","x"],["Kliendi telefon ja aadress","ei hoita"],["Midagi uut","ainult räsi"],["Eksami tulemused","x"],["Midagi muud","x"]] as $r)$o[]=pp208000_group($r);echo json_encode($o);'))
check('Andmed: a row finds its group, a new one is not lost',g==['logi','klient','parool','partner','muu'],g)
e=php('echo pp208000_hint(true,true,true),"|",pp208000_hint(false,false,false),"|",pp208000_hint(false,true,false);')
check('Kampaania: one hint, or none',e.count('<p')==2 and '||' in e.replace('</p>|','|').replace('|<p','||<p') and 'müüdud tükke ja kasumit' in e and 'QR-kood' in e.split('|')[0] and 'QR-kood' not in e.split('|')[2],e)
r=re.compile(r'<section class="set47" id="(gmail|koodid|ai|mallid)"><details class="fo78 ks80"( open)?>')
op_=lambda h:[x for x,y in r.findall(h) if y]
c,h=page('kaebused&seaded=1');check('Kaebuste seaded: four rows with a state, Gmail open while it is not connected',c==200 and not bad(h) and bal(h) and len(r.findall(h))==4 and op_(h)==['gmail'] and 'ühendamata' in h and 'väljas, võti puudub' in h and '3 vastust' in h,(op_(h),bal(h)))
check('Kaebuste seaded: the switch for sending stays in sight','<section class="set47" id="saada"><h2>Vastamine</h2><form' in h)
check('Kaebuste seaded: every field is in the page',all(x in h for x in('name="client_id"','name="client_secret"','name="topic"','name="ai_key"','value="kb-codes"','value="kb-tpl"')) and h.count('name="codes_')>=1 and h.count('name="t_')==9,h.count('name="t_'))
for q,w in [('kbcodes','koodid'),('kbtpl','mallid'),('kbkeybad','ai'),('kbswitch&w=ai','ai')]:
    _,x=page('kaebused&seaded=1&ok='+q);check('… what was saved stays open: '+w,w in op_(x) and not bad(x),op_(x))
_,x=page('kaebused&seaded=1&ok=kbswitch');check('… the sending switch opens nothing',op_(x)==['gmail'],op_(x))
_,x=page('kaebused&seaded=1&ok[]=1');check('… a strange address is no error',not bad(x))
c,h=page('raske');check('Raske olukord: every card has its own picture',c==200 and not bad(h) and bal(h) and len(set(re.findall(r'<summary>(<i class="ic76">.*?</i>)<b>',h)))==5,re.findall(r'<summary>.{80}',h)[:2])
css=open(WEB+'/assets/os-selge-v208000.css').read();c,h=page('hinnad')
check('Hinnad: the composition is hidden only on the phone',c==200 and not bad(h) and '@media(max-width:640px)' in css and css.index('@media(max-width:640px)')<css.index('.it88 li>.ph70+div p{display:none}'))
r=json.loads(php('require_once "auth/security-v19710.php";echo json_encode(array_map(fn($R)=>array_column($R,0),pp208000_groups(pp19710_data_rows())));'))
check('Andmed: partners are among the partners',all(any(x.startswith(k) for x in r['partner']) for k in('Partnerid','Küsimus partneritele')) and not any('artner' in x for x in r['muu']),r['muu'])
ico=json.loads(php('foreach(["os-org-v19670","os-menuu-v206000"] as $f)require_once "auth/$f.php";require_once "auth/os-piltidega-v207000.php";$o=[];foreach(["aastapilt","votjad&osa=kysimus","votjad&osa=kirjad","votjad&osa=pakk"] as $k)$o[]=PP207000_ICO[$k]??"";echo json_encode($o);'))
check('Kõik lehed: the new pages have their own icons',len(set(ico))==4 and all(ico),ico)
check('no inline style',not any(' style="' in page(q)[1].split('<main')[1] for q in('raske','kaebused&seaded=1','hinnad')))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
