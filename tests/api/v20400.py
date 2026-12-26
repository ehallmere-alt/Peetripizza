# 20.4: Robinsoni OS pack 5 (owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп»): ads, one campaign,
# missing prices, Frantsiis forms, examples. Local files only. Run after tests/api/setup.sh.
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
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
now=int(time.time())
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
for pid in (47,65):
    json.dump({'days':{D(i):{'n':198,'m':198000,'mn':198,'p':198,'h':{'0':98,'12':100},'z':{'Margherita':30}} for i in range(0,40)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'a%09d'%pid:{'seen':now-20,'kind':'Android','version':'20.0.0','mode':'live','live_at':now-30,'page':'','screen':'','name':'Köök','first':now-9999}},open(PD+'/heartbeat-%d.json'%pid,'w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
json.dump({'agent':{'seen':now-9000,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-65.json','w'))
M=lambda j:{'d':D(j),'at':(now-j*86400)*1000,'n':str(100+j),'t':5,'s':5,'p':2 if j==1 else 5}
json.dump({'r':{'live-%024d'%j:M(j) for j in range(1,6)}},open(PD+'/ratings-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def page(q):
    c,h,_=req(o,'os/'+q);return c,h
c,h=page('?v=veel');check('v20.60 Kõik lehed: the video has the name of its page','>Päevapakkumise video</span></a>' in h.replace('&shy;',''))
req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-add'})
c,h=page('?v=frantsiis');check('Valmis 6.01?: examples point to Seaded → Andmed','href="?v=pitseeriad#andmed">Seaded, Andmed</a>' in h and 'vajuta all' not in h)
c,h=page('?v=pitseeriad');check('… and the button is really there','value="fr-demo-del"' in h[h.find('id="andmed"'):])
c,h=page('?v=fr&s=koolitus');L=h[h.find('class="fr280-list"'):]
check('Koolitus: nobody yet = said once',c==200 and not bad(h) and h.count('Ühtegi õppetundi pole veel läbitud.')==1 and 'Keegi pole veel läbinud' not in h and L.count('<li')>=2)
c,h=page('?v=kampaaniad&osa=omahind');n=h.count('class="ms204"')
check('Omahind: missing prices named once per pizza',c==200 and not bad(h) and n>0 and h.count('class="no96"')==n and ('puudub: ' in h or re.search(r'\d hinda puudu</span></td>',h)),(n,h.count('class="no96"')))
base={'csrf':csrf(h),'action':'k95','what':'save','k':'','t':'Test pakkumine','d':'','p':'7,90','from':D(0),'to':D(-6),'grp':'all','pic':'pepperoni','cost':'','rc':'','was':''}
r=req(o,'os/',base);kk=re.search(r'k=([0-9a-z]+)',r[2].get('Location') or '');k=kk.group(1) if kk else ''
c,h=page('?v=kampaaniad&k='+k);m=h[h.find('Test pakkumine'):]
check('Kampaania: buttons once and before the result',c==200 and not bad(h) and 0<m.find('Tee reklaam</a>')<m.find('<h3>Tulemus') and m.count('Tee reklaam</a>')==1 and m.count('>Muuda</a>')==1)
check('Kampaania: no heading over an empty Kasum or Plakat, one line says how to get them',m.count('<h3>Kasum</h3>')==0 and m.count('<h3>Plakat</h3>')==0 and m.count('vali „Muuda” all')==1 and 'QR-kood hakkab lugema' in m and 'Kustuta kampaania' in m)
c,h=page('?v=kampaaniad&osa=reklaam&k='+k);check('Reklaam: text, copy, poster, video',c==200 and not bad(h) and 'class="ads204"' in h and h.count('data-copy95=')==2 and h.count('v=plakat&amp;k=')==1 and h.count('</section>')>=1)
for s,n in [('partnerid',10),('lepingud',6),('koolitus',4),('pakkumised',5)]:
    c,h=page('?v=fr&s=%s&id=uus'%s);check('Form opens: '+s,c==200 and not bad(h) and 'class="rc251-form fr280-form"' in h)
c,h=page('?v=pitseeriad');req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-del','sure':'1'});c,h=page('?v=frantsiis');check('Examples removed, no line about them','Näidised on veel sees' not in h and not bad(h))
for x in glob.glob(PD+'/*v19950*'):
    if os.path.isfile(x):os.remove(x)
os.remove(LOC);os.remove(OWNER)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
