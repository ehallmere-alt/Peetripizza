# 19.25: Robinsoni OS → Bränd: a Juhataja confirms the brand book, the owner sees who did (per pizzeria).
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
def req(jar,path,data=None):
    h={}
    if jar.get('c'):h['Cookie']=jar['c']
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    if body:h['Content-Type']='application/x-www-form-urlencoded'
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:resp=op.open(r);code=resp.status;txt=resp.read().decode();hd=resp.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>80,'name'=>'Tartu']];")
F=PD+'/brand-ok-v19250.json'
c,html=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Jaan','password':'juhataja-jaan-1','mgr_ids':['47']})
def box(html):
    return html.split('id="kinnitus"')[1].split('</section>')[0] if 'id="kinnitus"' in html else ''
def line(b,name):
    m=re.search(r'<li class="(\w+)">(?:<img[^>]*>)?<b>'+re.escape(name)+r'</b>(.*?)</li>',b);return (m.group(1),m.group(2)) if m else ('','')
c,html=req(o,'os/?v=brand');b=box(html)
check('owner: Bränd opens with Kinnitused 0 / 3',c==200 and 'Fatal' not in html and 'Warning' not in html and '0 / 3 pitseeriat' in b,b[:300])
check('owner: Kose and Kolde wait, Tartu has no Juhataja',line(b,'Kose')[0]=='wait' and line(b,'Kolde Selver')[0]=='wait' and line(b,'Tartu')[0]=='none' and 'Juhatajat pole' in b,b[:600])
check('owner: no confirm button for the owner','Olen tutvunud ja kinnitan' not in html,'')
check('brand book still there, CSS linked','class="bb99"' in html and 'os-brand-v19250.css' in html,'')
check('owner box before the brand book',html.find('id="kinnitus"')<html.find('class="bb99"'),'')
m={};c,html=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-mari-1'})
c,html=req(m,'os/?v=brand');b=box(html)
check('Juhataja: button under the brand book',c==200 and 'Olen tutvunud ja kinnitan' in b and 'name="action" value="bb-ok"' in b and html.find('class="bb99"')<html.find('id="kinnitus"'),b[:300])
check('Juhataja: no owner list','pitseeriat</span>' not in html and 'Ootab kinnitust' not in html,'')
c,_=req(m,'os/',{'csrf':'vale','action':'bb-ok'})
check('wrong csrf: nothing stored',not os.path.exists(F),'file')
c,_=req(m,'os/',{'csrf':csrf(html),'action':'bb-ok'})
check('confirm: 303 back to Bränd',c==303,c)
j=json.load(open(F))
check('stored: one line, Mari, pizzeria 65, version, time',len(j['rows'])==1 and list(j['rows'].values())[0]['name']=='Mari' and list(j['rows'].values())[0]['ids']==[65] and len(list(j['rows'].values())[0]['v'])==10 and list(j['rows'].values())[0]['at']>0,j)
raw=open(F).read()
check('stored: no password, no session',all(x not in raw for x in ['juhataja','csrf','PEETRI','hash']),raw)
c,html=req(m,'os/?v=brand');b=box(html)
check('Juhataja: «Kinnitatud · Mari · date» instead of the button','<b>Kinnitatud</b>' in b and 'Mari · ' in b and 'Olen tutvunud' not in b,b[:300])
c,_=req(m,'os/',{'csrf':csrf(html),'action':'mgr-add','name':'X','password':'xxxxxxxxxx','mgr_ids':['65']})
c,html2=req(o,'os/?v=pitseeriad')
check('a Juhataja still cannot change anything else','>X<' not in html2 and 'X · ' not in html2,c)
c,html=req(o,'os/?v=brand');b=box(html)
check('owner: 1 / 3, Kose confirmed by Mari',('1 / 3 pitseeriat' in b) and line(b,'Kose')[0]=='ok' and 'Mari · ' in line(b,'Kose')[1] and line(b,'Kolde Selver')[0]=='wait',b[:600])
k=list(j['rows'].keys())[0];j['rows'][k]['v']='0000000000';json.dump(j,open(F,'w'))
c,html=req(m,'os/?v=brand');b=box(html)
check('brand book changed: Juhataja asked again','Brand book on muutunud' in b and 'Olen tutvunud ja kinnitan' in b,b[:300])
c,html=req(o,'os/?v=brand');b=box(html)
check('brand book changed: owner sees Kose waiting again','0 / 3' in b and line(b,'Kose')[0]=='wait',b[:300])
c,html=req(m,'os/?v=punktid')
check('Juhataja: other pages unchanged',c==200 and 'Fatal' not in html and 'id="kinnitus"' not in html,c)
if os.path.exists(OWNER):os.remove(OWNER)
if os.path.exists(LOC):os.remove(LOC)
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
