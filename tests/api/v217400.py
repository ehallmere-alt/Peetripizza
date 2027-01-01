# 21.0.74: order on the pages of the OS: Retseptid, Partnerid, «‹ Täna», examples are not counted. Run after tests/api/setup.sh. Nothing real is contacted.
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
F=PD+'/frantsiis-v19280.json';o=login('omanik-test-123');P=lambda q:req(o,'os/?v='+q)[1]
ok=lambda h:not bad(h) and bal(h)
main=lambda h:h.split('<main')[1].split('</main>')[0]
nav=lambda h:re.findall(r'href="([^"]+)"',h.split('<nav class="sec67')[1].split('</nav>')[0])
h=main(P('retseptid'));box=h.split('class="rc251-add"')[1].split('</details></div>')[0]
check('Retseptid: by name and from a file in one card',ok(h) and 'value="rc-add"' in box and 'value="rc-fail"' in box and h.count('id="fail99"')==1 and box.count('<form')==2 and box.count('</form>')==2,box[:200])
check('the file form can send a file','enctype="multipart/form-data"' in box and box.count('name="csrf"')==2)
h=P('votjad');m=main(h);check('Partnerid: the list first, three tools under it',ok(h) and m.find('<h2>Partnerid')<m.find('id="lisa59"')<m.find('<nav class="sec67 to69') and len(nav(h))==3 and m.count('osa=pakk')==1,nav(h))
for q in('kysimus','kirjad','pakk'):
    h=P('votjad&osa='+q);check(q+': «‹ Partnerid» on top, not again below',ok(h) and 'class="bk98' in h and '?v=votjad' not in nav(h) and len(nav(h))==5,nav(h))
check('Partneri teekond still leads to Partnerid','?v=votjad' in nav(P('teekond')))
for q,k in(('kaebused','bt74"'),('kalender','bt74 k"')):
    h=P(q);check(q+': back to Täna',ok(h) and re.search(k+r'><a class="bk98[^>]*href="\?v=punktid"',h))
check('an open complaint and the settings have their own way back','bt74' not in P('kaebused&seaded=1'))
R=lambda **x:dict({'id':'a','pid':47,'start':'2026-01-01','end':time.strftime('%Y-%m-%d',time.localtime(time.time()+20*86400)),'fee':'5%','note':'','at':1},**x)
tile=lambda n:re.search(r'<b>'+n+r'</b><small[^>]*>([^<]*)',P('frantsiis')).group(1)
def put(d):json.dump(d,open(F,'w'));os.chmod(F,0o666)
K=json.load(open(F)) if os.path.exists(F) else None
put({'lepingud':{'aaaaaaa1':R(demo=1),'aaaaaaa2':R(demo=1)},'koolitus':{'bbbbbbb1':{'title':'A','text':'b','demo':1}}})
a=(tile('Lepingud'),tile('Koolitus'));check('examples are not counted on the tiles',a==('Pole veel lisatud','Pole veel lisatud'),a)
put({'lepingud':{'aaaaaaa1':R(demo=1),'aaaaaaa2':R()},'koolitus':{'bbbbbbb1':{'title':'A','text':'b','demo':1},'bbbbbbb2':{'title':'B','text':'c'}}})
a=(tile('Lepingud'),tile('Koolitus'));check('real ones are',a==('1 leping · 1 lõpeb varsti','1 õppetund'),a)
if K is None:os.remove(F)
else:put(K)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
