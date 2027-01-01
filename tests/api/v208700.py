# 20.87: nothing is confirmed from a closed row, Omahind and Tulemused on the phone, icons on Aasta, Retseptid and Partnerid. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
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
    r=subprocess.run(['php','-r','declare(strict_types=1);chdir($argv[1]);require "auth/bootstrap.php";require "auth/os-kindel-v208700.php";'+code,'--',WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
o=login('omanik-test-123');page=lambda q:req(o,'os/?v='+q)
JS=open(WEB+'/assets/os-telefon-v206500.js').read();CSS=open(WEB+'/assets/os-kindel-v208700.css').read()
check('phone: the button at the bottom and the cards look past closed rows',JS.count('seenBox(')==3 and "closest('details:not([open])')" in JS,JS.count('seenBox('))
e=php('echo pp208700_split([[0,"<i>a</i>"],[1,"<i>b</i>"],[0,"<i>c</i>"]],"Ootab","Näha"),"|",pp208700_split([[1,"x"]],"Ootab","Näha"),"|",pp208700_split([],"a","b");')
check('split: what waits first, an empty group has no heading',e=='<h3 class="sp87 w87">Ootab <span>2</span></h3><i>a</i><i>c</i><h3 class="sp87 y87">Näha <span>1</span></h3><i>b</i>|<h3 class="sp87 y87">Näha <span>1</span></h3>x|',e)
for f in('os-kkk-v205500.json','os-raske-v206100.json'):
    if os.path.exists(PD+'/'+f):os.remove(PD+'/'+f)
c,h=page('kkk');ks=re.findall(r'<details id="k-([a-z]+)"',h)
check('Küsimused: one heading, no word in every row',c==200 and not bad(h) and bal(h) and len(ks)==8 and h.count('class="sp87')==1 and 'Kinnitamata' not in h and 'Külaline' not in h,ks)
F=h[h.find('id="k-'+ks[2]+'"'):];F=F[:F.find('</details>')];d={'csrf':csrf(h),'action':'kk-save','do':'ok','k':ks[2]}
for n,v in re.findall(r'<input type="text"[^>]* name="([^"]+)" value="([^"]*)"',F)+re.findall(r'<textarea[^>]* name="([^"]+)"[^>]*>([^<]*)',F):d[n]=html.unescape(v)
req(o,'os/',d);c,h=page('kkk');w,y=h.find('class="sp87 w87"'),h.find('class="sp87 y87"')
check('Küsimused: the confirmed one moves under «Klient näeb»',not bad(h) and bal(h) and 0<w<y<h.find('id="k-'+ks[2]+'"') and h.count('<details id="k-')==8 and 'Klient näeb <span>1</span>' in h,(w,y))
c,h=page('raske');check('Raske olukord: the same headings',c==200 and not bad(h) and bal(h) and 'Ootab kinnitust <span>5</span>' in h and 'Kinnitamata' not in h,h[-300:])
row=lambda i,*g:{'i':i,'g':(list(g)+['']*6)[:6]}
RF=PD+'/recipes-v19250.json';OF=PD+'/os-omahind-v19960.json'
json.dump({'list':{'11111111':{'name':'Margherita','brand':'peetri','rows':[row('Juust','90','120')],'steps':['Rulli']},'22222222':{'name':'Pepperoni','brand':'peetri','rows':[row('Sink','40')]}}},open(RF,'w'));json.dump({'p':{'juust':800},'fix':{},'vat':24},open(OF,'w'))
c,h=page('retseptid');G=h[h.find('rc251-grid'):];G=G[:G.find('</ul>')]
check('Retseptid: no logo in the rows of one brand, icons on what is missing',c==200 and not bad(h) and bal(h) and '<li>' in G and 'bl95' not in G and len(re.findall(r'<a href="\?v=(?:grammid|allergeenid)[^"]*"><svg',h))==2,G[:300])
c,h=page('kampaaniad&osa=tulemused');check('21.0.81: nothing opened yet: no row of zeros',c==200 and not bad(h) and bal(h) and 'class="res95"' not in h and 'QR-koode pole veel avatud' in h)
QF=PD+'/os-qr-v19960.json';json.dump({'u':{'abcdef12-p0':{'url':'https://peetripizza.ee','d':{time.strftime('%Y-%m-%d'):2}}}},open(QF,'w'));c,h=page('kampaaniad&osa=tulemused');os.remove(QF);D=h[h.find('class="res95"'):];D=D[:D.find('</dl>')]
check('Tulemused: an icon on each number',c==200 and not bad(h) and bal(h) and D.count('<dt><svg')==3,D[:300])
c,h=page('votjad');N=h[h.find('class="sec67 to69'):];N=N[:N.find('</nav>')];check('Partnerid: an icon on each button',not bad(h) and N.count('<svg')==N.count('<a ')==3,N)
c,h=page('aasta');check('Aasta: icons on the buttons',c==200 and not bad(h) and bal(h) and ('class="empty"' in h or h.count('class="xlbtn81"')==h.count('<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5"')+1),h[-300:])
check('Aasta: no photos on paper','@media print{html body.os93 .pi87 .ph70{display:none}}' in CSS)
c,h=page('kampaaniad&osa=omahind');check('Omahind: the size stays with its price on the phone',c==200 and not bad(h) and bal(h) and '<td data-s="VÕ">0,72 €</td>' in h and '<td data-s="SÕ">0,96 €</td>' in h,h[h.find('oh96'):][:900])
check('no style="" in the pages','style="' not in h.split('<main')[1])
for f in(RF,OF):os.remove(f)
print(sum(res),'/',len(res));sys.exit(0 if all(res) else 1)
