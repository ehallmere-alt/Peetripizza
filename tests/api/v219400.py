# 21.0.94: old campaigns with their result, contracts by year, what a partner has to do in words. Local files only. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,html
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,method='POST' if body else 'GET',headers=h)
    try:x=op.open(r);code=x.status
    except urllib.error.HTTPError as e:x=e;code=e.code
    t=x.read().decode()
    for v in x.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,t,x.headers
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',html.unescape(h))).replace('\u202f',' ')
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver']];")
import datetime
TZ=datetime.timezone(datetime.timedelta(hours=2));now=datetime.datetime.now(TZ);T=now.strftime('%Y-%m-%d');n=int(time.time())
H=lambda i:'%08x'%(0xc0000000+i);W=lambda f,j:json.dump(j,open(PD+'/'+f,'w'))
day=lambda d:(now+datetime.timedelta(days=d)).strftime('%Y-%m-%d')
ids=[47]+list(range(5,12))
open(LOC,'w').write('<?php return ['+','.join("['id'=>%d,'name'=>'%s']"%(i,'Kolde Selver' if i==47 else 'Koht %d'%i) for i in ids)+'];')
o={};_,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def add(s,**k):
    c,h,_=req(o,'os/?v=fr&s=%s&id=uus'%s);f=dict(re.findall(r'<input type="hidden" name="([^"]+)" value="([^"]*)"',h[h.index('name="action" value="fr-save"')-400:][:900]));f.update(k);return req(o,'os/',f)[0]
E=[30,20,400,410,800,810];Y=[day(d)[:4] for d in E]
for i,d in zip(ids,E):add('lepingud',pid=i,start='2024-01-01',end=day(d),pay='5% käibest')
c,h,_=req(o,'os/?v=fr&s=lepingud');T=txt(h);G=re.findall(r'<li class="yr94"><h3>(.*?)</h3>',h)
check('Lepingud: what ends soon first, then by year, with numbers',c==200 and not bad(h) and txt(G[0]).strip()=='Vajab pilku 2' and [txt(x).split()[1] for x in G[1:]]==sorted(set(Y[2:])),G)
check('Lepingud: one fee for all is said once',T.count('5% käibest')==1 and 'Tasu on kõigil 5% käibest.' in T,T.count('5% käibest'))
add('lepingud',pid=ids[6],start='2024-01-01',end=day(900),pay='300 €');c,h,_=req(o,'os/?v=fr&s=lepingud');T=txt(h)
check('Lepingud: different fees stay in their lines','Tasu on kõigil' not in T and T.count('5% käibest')==6 and '300 €' in T)
add('pakkumised',title='Karbid',until=day(3));add('pakkumised',title='Juust',until=day(40));c,h,_=req(o,'os/?v=fr&s=pakkumised')
check('Pakkumised: the last week is marked',c==200 and not bad(h) and re.search(r'class="warn"><a[^>]*>.*?Karbid.*?veel 3 päeva',h) and 'Juust' in h and txt(h).count(' veel ')==1,txt(h)[-500:])
def days(frm,n,sum):return {day(frm+i):{'n':5,'m':sum,'mn':5,'p':5,'h':{'12':5},'z':{'Margherita':5}} for i in range(n)}
W('analytics-days-47.json',{'v':1,'days':{**days(-120,30,10000),**days(-90,30,12000),**days(-60,59,9000)}})
c,h,_=req(o,'os/?v=kampaaniad&uus=1');f=dict(re.findall(r'<input type="hidden" name="([^"]+)" value="([^"]*)"',h));f.update({'t':'Sügis','d':'Pitsa','from':day(-90),'to':day(-84),'p':'7,90','ids[]':[str(i) for i in ids]})
c,h,hd=req(o,'os/',f);c,h,_=req(o,'os/?v=kampaaniad&osa=tulemused')
check('Tulemused: nothing in 30 days, the older campaign with its result',c==200 and not bad(h) and 'Viimase 30 päeva jooksul kampaaniaid polnud' in h and 'Varasemad kampaaniad' in h and 'Sügis' in h and '+20%' in txt(h),txt(h[h.find('Varasemad'):])[:300])
k=re.search(r'k=([a-f0-9]{8})"><span class="n95"><b>Sügis',h);c,h,_=req(o,'os/?v=kampaaniad&k='+(k.group(1) if k else ''))
check('Kampaania: eight pizzerias in one line, the result after it',c==200 and not bad(h) and 'pt94"><summary>Kõik 8 pitseeriat' in h and h.count('<ul class="pt95">')==1 and 'btn95 primary" href="?v=kampaaniad&amp;osa=reklaam' not in h,txt(h)[-500:])
W('os-votjad-v205900.json',{'v':{H(1):{'n':'Ostja','reg':'','c':'','ph':'','e':'','pids':[ids[7]],'at':n}}});c,h,_=req(o,'os/?v=votjad')
check('Partnerid: what is missing in words',c==200 and not bad(h) and 'Tegemata: leping' in txt(h) and ' ootab<' not in h,txt(h)[-400:])
print(f'{sum(res)}/{len(res)} passed');sys.exit(0 if all(res) else 1)
