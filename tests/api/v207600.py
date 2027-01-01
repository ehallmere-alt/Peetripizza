# 20.76: month grid of Kalender on the phone, photos and icons on the pages that were only words. Run after tests/api/setup.sh.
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
now=int(time.time());today=subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout
D=PD+'/analytics-days-47.json';json.dump({'days':{today:{'n':9,'m':9000,'mn':9,'p':9,'h':{'0':9},'z':{'Margherita':5,'Unistuste pitsa':3}}}},open(D,'w'))
K=PD+'/os-kampaaniad-v19950.json';json.dump({'k':{'aaaaaaa1':{'t':'Suur nädal','from':'2027-02-25','to':'2027-03-05','ids':[47],'at':now}}},open(K,'w'))
SW=PD+'/official-switch-v1843-47.json';json.dump({'status':True,'pause':True,'reopen':True},open(SW,'w'))
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
def days(h):
    g=h.split('class="mg76"')[1].split('</ol>')[0];return re.findall(r'<li(?: class="([^"]*)")?>(<a href="#p-([^"]+)">|<span>)<time datetime="([^"]+)">(\d+)</time><span class="ds76">(.*?)</span>',g)
c,h=page('kalender&kuu=2027-03');G=days(h);M=[x for x in G if 'out76' not in x[0]]
check('Kalender: March 2027 is a whole grid from Monday to Sunday',c==200 and not bad(h) and len(M)==31 and len(G)%7==0 and G[0][3]=='2027-03-01',(len(M),len(G)))
C=[x for x in M if 'k-kampaania' in x[5]]
check('a campaign from February has a dot on its five days, the links go to the first line',[x[4] for x in C]==['1','2','3','4','5'] and all(x[2]=='2027-03-01' for x in C),C)
A=re.findall(r'<li id="p-([^"]+)"',h);check('every link of the grid has its line in the list',all(x[2] in A for x in M if x[2]) and len(set(A))==len(A),(A,[x[2] for x in M if x[2]]))
check('dough days are Monday, Wednesday, Friday',[x[4] for x in M if 'dg76' in x[0]][:4]==['1','3','5','8'])
check('days without a plan are not links',any(x[1]=='<span>' for x in M))
c,h=page('kalender');check('today is marked once',not bad(h) and [x[3] for x in days(h) if 'tn76' in x[0]]==[today])
IMG=r'<i class="ph70"><img src="\.\./assets/menuu-v20500/[^"]+"'
c,h=page('koht&id=47');p=h.split('Populaarsemad pitsad')[1].split('</section>')[0];check('pizzeria page: photo by the pizza, a plain one for an unknown name',c==200 and not bad(h) and len(re.findall(IMG,p))==1 and p.count('class="ph70"')==2,p[:500])
c,h=page('ekraan');p=h.split('Täna enim tellitud')[1];check('Suur ekraan: the same',c==200 and not bad(h) and len(re.findall(IMG,p))==1 and p.count('class="ph70"')==2,p[:500])
c,h=page('kontroll');p=h.split('ko32p')[1].split('</section>')[0];check('Lülitite kontroll: ten rows with icons, one open',c==200 and not bad(h) and p.count('class="ic76"')==10 and p.count('<details open>')==1 and 'Võta märge tagasi' in p and p.count('</details></li>')==10,(p.count('class="ic76"'),p.count('<details open>')))
c,h=page('kkk');p=h.split('kk53')[1].split('</section>')[0];check('Küsimused: an icon by every question',c==200 and not bad(h) and p.count('<summary>')==p.count('<summary><i class="ic76"')>=8)
c,h=page('frantsiis');I=re.findall(r'<a href="([^"]+)" class="t-[a-z]+"><i aria-hidden="true">(.*?)</i>',h,re.S);check('Frantsiis: no two tiles with the same icon',c==200 and not bad(h) and len(I)>=10 and len({x[1] for x in I})==len(I),[x[0] for x in I])
c,h=page('pitseeriad');I=re.findall(r'class="st19-out" data-k68="\w+"><span class="st19-ico">(.*?)</span>',h,re.S);check('Seaded: help and Raske olukord differ',c==200 and not bad(h) and len(I)>=3 and len(set(I))==len(I),len(I))
check('no inline style',not any(' style="' in page(q)[1].split('<main')[1] for q in('kalender','kontroll','kkk','frantsiis')))
for f in[D,K,SW]:os.remove(f)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
