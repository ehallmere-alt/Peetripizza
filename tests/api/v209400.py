# 20.94: icons with a meaning: Esitlus, Kalender, Miks käive muutus, Tarnijad, Bränd on the phone, Tervis. Run after tests/api/setup.sh.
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
    r=subprocess.run(['php','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require "auth/os-sammud-v209100.php";require "auth/os-tahendus-v209400.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
main=lambda h:h[h.index('<main'):h.index('</main>')]
CSS=open(WEB+'/assets/os-tahendus-v209400.css').read();svg=lambda k:php('echo pp209400_ico($argv[2]);',k)
W=lambda t:php('echo pp209400_word($argv[2]);',t)
check('every kind and every word has a drawing',php('foreach(array_merge(array_values(PP209400_WORD),array_values(PP209400_KIND)) as $k)if(pp209400_ico($k)==="")echo $k." ";')=='')
check('words: the right icon, an unknown line gets a tick',W('Peetri Pizza Akadeemia')==svg('koolitus') and W('Kullerteenuse lahendused')==svg('d') and W('Pidevalt arenev menüü')==svg('menuu') and W('Tugev turundustugi')==svg('turundus') and W('Midagi muud')==svg('linnuke')!='')
check('every kind of the calendar is known',php('require "auth/os-tana-v204200.php";echo implode(" ",array_diff(array_keys(PP204200_KIND),array_keys(PP209400_KIND)));')=='')
for f in('recipes-v19250.json','recipes-site-v20500.json'): # the photos of the website come on the first visit
    if os.path.exists(PD+'/'+f):os.remove(PD+'/'+f)
c,h=page('esitlus');m=main(h);of=m.split('class="es480-offer"')[1].split('</ul>')[0];st=m.split('class="es480-steps"')[1].split('</ol>')[0]
I=re.findall(r'<i aria-hidden="true">(<svg.*?</svg>)',of);S=re.findall(r'<i aria-hidden="true">(<svg.*?</svg>)<em>(\d)</em></i>',st)
check('Esitlus: a different icon on every benefit',c==200 and not bad(h) and bal(h) and len(I)==of.count('<li>')>=8 and len(set(I))==len(I) and svg('linnuke') not in I,(len(I),len(set(I))))
M=re.findall(r'<b>(.*?)</b>',m.split('class="es480-menu"')[1].split('</ul>')[0]) if 'es480-menu' in m else []
check('Esitlus: eight different pizzas, one cheese pizza at most',len(M)==8==len(set(M)) and sum('juust' in x.lower() or 'formaggi' in x.lower() for x in M)<=1,M)
check('Esitlus: steps keep their numbers',[n for _,n in S]==[str(i+1) for i in range(st.count('<li>'))] and len(set(x for x,_ in S))==len(S))
c,h=page('kalender&kuu=2026-12');m=main(h);check('Kalender: icon of the kind in the list, the grid and the legend',c==200 and not bad(h) and bal(h) and m.count('k-puha"><i aria-hidden="true">'+svg('puha'))>=3 and all('<i aria-hidden="true"><svg' in x for x in re.findall(r'<li class="k-[a-z]+">.*?</li>',m.split('class="lg42"')[1].split('</ul>')[0])))
c,h=page('fr&s=partnerid');m=main(h);check('Tarnijad: three logos, said once that it is empty',c==200 and not bad(h) and bal(h) and m.count('Siin on veel tühi')==1 and m.split('class="tr94"')[1].split('</form>')[0].count('<img')==3 and 'value="fr-seed"' in m and all(svg(k) in m for k in('liha','jook','karp')))
c,h=page('fr&s=koolitus');check('Koolitus: the empty text is still there',c==200 and 'Siin on veel tühi' in main(h))
c,h=page('brand');check('Bränd: every logo can be downloaded',c==200 and not bad(h) and bal(h) and main(h).count('PNG ↓</a>')==8)
c,h=page('tervis');m=main(h);check('Tervis: icon by the name of the part',c==200 and not bad(h) and bal(h) and all(svg(k)+n+'</b>' in m for k,n in(('tahvel','Tahvel'),('printer','Printer'),('sait','Koduleht'))) if 'tv44p warn' in m or 'tv44p ok' in m else c==200)
check('no inline style',not any(' style="' in main(page(q)[1]) for q in('esitlus','kalender','fr&s=partnerid','brand','tervis')))
print(f'{sum(res)}/{len(res)}');sys.exit(0 if all(res) else 1)
