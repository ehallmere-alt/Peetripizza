# 21.0.75: Google links in two parts, icons that do not repeat. Run after tests/api/setup.sh. Nothing real is contacted.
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
F=PD+'/os-google-v19960.json';o=login('omanik-test-123')
ok=lambda h:not bad(h) and bal(h)
sec=lambda h:h.split('id="google"')[1].split('</section>')[0]
U=lambda n:'https://g.page/r/abcDEF12%d/review'%n
def put(g):json.dump({'g':g},open(F,'w'));os.chmod(F,0o666)
def page(q=''):h=req(o,'os/?v=pitseeriad&sec=google'+q)[1];return h,sec(h)
if os.path.exists(F):os.remove(F)
h,s=page();T=csrf(h);check('no link yet: all in one list, no fold',ok(h) and 'fo78' not in s and s.count('name="u[')==2,s[:300])
put({'65':{'url':U(5),'on':True}})
h,s=page();check('with a link first, the rest in a fold',ok(h) and s.index('name="u[65]"')<s.index('<details class="fo78"><summary>Lingita <small>1</small>')<s.index('name="u[47]"')<s.index('>Salvesta<'),s)
check('one form, each field once',s.count('<form')==s.count('</form>')==1 and s.count('name="u[')==2 and s.count('name="on[')==2 and s.index('</details>',s.index('fo78'))<s.index('</form>'))
l=L(req(o,'os/',{'csrf':T,'action':'g96','u[65]':U(5),'on[65]':'1','u[47]':U(4)})[2]);g=json.load(open(F))['g']
check('a link from the fold is saved, the other stays',g['47']=={'url':U(4),'on':False} and g['65']=={'url':U(5),'on':True},(l,g))
h,s=page();check('all have a link: no fold',ok(h) and 'fo78' not in s and s.count('name="u[')==2)
put({'65':{'url':U(5),'on':True}})
l=L(req(o,'os/',{'csrf':T,'action':'g96','u[65]':U(5),'on[65]':'1','u[47]':'https://example.com/x'})[2]);h,s=page('&'+l.split('?',1)[1].split('#')[0].replace('v=pitseeriad&','') if '?' in l else '')
check('a wrong link is not hidden in the fold',ok(h) and 'class="bad"' in s and 'fo78' not in s,(l,s[:400]))
os.remove(F)
m=req(o,'os/?v=pitseeriad')[1];ic=re.findall(r'<span class="st19-ico">(<svg.*?</svg>)',m.split('<nav')[1] if '<nav' in m else m)
d=lambda t:re.search(r'<span class="st19-ico">(<svg(?:(?!</svg>).)*</svg>)</span><span class="st19-t"><b>'+t,m).group(1)
check('Andmed and Lukusta: two different icons',ok(m) and d('Andmed')!=d('Lukusta'))
k=req(o,'os/?v=koduleht')[1];i=lambda x:re.search(r'id="%s"[^>]*><summary>(<svg.*?</svg>)'%x,k).group(1)
check('Koduleht: closing and the waiting time have their own icons',ok(k) and i('kinni86')!=i('oota86'))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
