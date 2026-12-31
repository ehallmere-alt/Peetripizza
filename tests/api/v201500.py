# 20.15: Robinsoni OS pack 12: Esitlus as slides, quiet heads in Frantsiis, contracts summary, training by pizzeria, one calm line on the pizzeria page.
# Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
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
    return code,txt,hd
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
import shutil
FR=glob.glob(PD+'/fr*')+glob.glob(PD+'/koolitus*')
for f in FR:
    if os.path.isfile(f):os.remove(f)
req(o,'os/',{'csrf':csrf(page('?v=fr')[1]),'action':'fr-demo-add'})
c,h=page('?v=fr&s=lepingud')
box=cut(h,'class="ct15"','</div>')
print(re.sub('<[^>]+>','|',box)[:300])
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>99,'name'=>'Uus <Koht>']];")
c,h=page('?v=fr&s=lepingud');box=cut(h,'class="ct15"','</div>')
check('Lepingud: summary, balanced',c==200 and not bad(h) and bal(h) and '0 / 3</b> pitseerial on kehtiv leping' in box,(c,box))
check('Lepingud: a pizzeria without a contract is a link, name escaped','id=uus&amp;pid=99">Uus &lt;Koht&gt;</a>' in box and 'pid=47' in box,box) # 21.0.56: the examples are not valid contracts
check('Lepingud: the fee is in the row',' · 5% käibest' in cut(h,'class="fr280-list"','</ul>'),cut(h,'class="fr280-list"','</ul>')[:600])
sel=lambda h:re.findall(r'<option value="(\d*)" selected',cut(h,'name="pid"','</select>'))
check('A new contract opens with the pizzeria chosen',sel(page('?v=fr&s=lepingud&id=uus&pid=99')[1])==['99'],sel(page('?v=fr&s=lepingud&id=uus&pid=99')[1]))
check('A foreign id is ignored',sel(page('?v=fr&s=lepingud&id=uus&pid=12345')[1]) in([],['']) and page('?v=fr&s=lepingud&id=uus&pid[]=1')[0]==200)
c,h=page('?v=fr&s=koolitus')
ids=re.findall(r's=koolitus&amp;id=([a-f0-9]+)',cut(h,'class="fr280-list"','</ul>'))
check('Koolitus: quiet head, nothing done = no table','rc251-head hd15' in h and 'class="tr15"' not in h and len(ids)>=2,ids)
tok=csrf(h)
req(o,'os/',{'csrf':tok,'action':'kl-add','l':ids[0],'p':47,'n':'Mari'});req(o,'os/',{'csrf':tok,'action':'kl-add','l':ids[1],'p':47,'n':'mari'})
c,h=page('?v=fr&s=koolitus');T=cut(h,'class="tr15"')
check('Koolitus: lessons by pizzeria, one worker counted once',bal(h) and '<b>2 / %d</b><small>1 töötaja</small>'%len(ids) in T and T.count('<b>0 / %d</b>'%len(ids))==2 and 'Puudu: ' in T,T[:900])
check('Koolitus: names of workers are not in the table','Mari' not in T,T[:400])
c,h=page('?v=esitlus')
check('Esitlus: slides button is hidden until the script runs','data-sl15 hidden>Näita slaididena</button>' in h and 'os-naita-v201500.js' in h and 'data-bb99-print' in h and 'style="' not in h)
check('The script is loaded only there','os-naita-v201500.js' not in page('')[1])
php=lambda code:subprocess.run(['php','-r','require $argv[1];'+code,WEB+'/auth/os-naita-v201500.php'],capture_output=True,text=True).stdout
calm=lambda dv,ot:php('echo pp201500_calm(json_decode(%r,true),%r);'%(json.dumps(dv),ot))
ok={'tabs':[{'ago':20}],'printer':{'ago':5,'err':''},'waiting':0}
check('Calm line when nothing is wrong','Tahvel võrgus' in calm(ok,'<p class="all580">') and 'Printer korras' in calm(ok,'<p class="all580">'),calm(ok,'<p class="all580">'))
check('Any trouble keeps the blocks',all(calm(d,t)=='' for d,t in [(ok,'<ul>'),({**ok,'tabs':[]},'all580'),({**ok,'tabs':[{'ago':20},{'ago':900}]},'all580'),({**ok,'waiting':2},'all580'),({**ok,'printer':{'ago':5,'err':'paber'}},'all580'),({**ok,'printer':{'ago':500,'err':''}},'all580')]))
c,h=page('?v=koht&id=47');check('Pizzeria page: no tablet = blocks stay',c==200 and not bad(h) and bal(h) and 'calm15' not in h and 'Tahvlid ja printer</h2>' in h)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
