# 21.0.50: side pages of the kitchen and the pages a client sees: plain words, today counted apart, honest «otsas», a bad link says one thing.
# Run after tests/api/setup.sh.
import datetime,json,os,re,time,urllib.error,urllib.parse,urllib.request
BASE='http://127.0.0.1:8097/peetripizza/';A=os.path.dirname(os.path.abspath(__file__));W=A+'/web/d1/d2/peetripizza';PD=W+'/private_data';res=[]
def check(name,ok,info=''):res.append(bool(ok));print(('PASS ' if ok else 'FAIL ')+name+('' if ok else '  -> '+str(info)[:500]))
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    try:r=op.open(urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data).encode() if data else None,headers=h));code=r.status
    except urllib.error.HTTPError as e:r=e;code=e.code
    t=r.read().decode()
    for c in r.headers.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_STAFF=[^;]*)',c)
        if m:jar['c']=m.group(1)
    return code,t
bad=lambda h:re.search(r'Fatal error|Warning:|Notice:|Parse error',h)
open(A+'/mode.txt','w').write('ok')
def kitchen(pid):
    j={};req(j,'',{'csrf':re.search(r'name="csrf" value="([^"]+)"',req(j,'')[1]).group(1),'pizzeria_id':str(pid),'password':'right-pass'});return j
json.dump({'brands':{'65':'pappa'}},open(PD+'/owner-locations-v1847.json','w'));K=kitchen(47);P=kitchen(65);main=lambda h:h.split('<main')[1]
for f in ('settings-pro-v1795','devices-v1795','site-sync-v1833','analytics-pro-v1795','health-v1795'):
    c,h=req(K,f+'.php'+('?vana=1' if f=='analytics-pro-v1795' else ''));check(f+': opens, new layer last, no shouting',c==200 and not bad(h) and h.rfind('korvallehed-v215000.css')>h.rfind('back-v19990.css') and 'VÄLJAS' not in h and '↻' not in h,h[-400:])
c,h=req(K,'site-sync-v1833.php');check('Koduleht: three switches, state apart from the name, an error line at each',all('id="%s-%s"'%(k,x) in h for k in('pp1852','pp1853','pp1857') for x in('state','err','toggle')) and 'peetripizza.ee' in main(h) and 'pp19480-logo' in h)
c,h=req(P,'site-sync-v1833.php');check('Pappa sees its own site and no Peetri panel','pappapizza.ee' in main(h) and 'eetri' not in main(h),main(h)[:900])
now=time.time();row=lambda ago,r:json.dumps({'at':datetime.datetime.fromtimestamp(now-ago,datetime.timezone.utc).isoformat(),'action':'ready','number':'1','result':r})
open(PD+'/official-dryrun-47.jsonl','w').write('\n'.join([row(3*86400,'write_unknown'),row(3*86400,'sent'),row(1,'sent'),row(1,'would_send'),row(1,'rejected')])+'\n')
s=json.loads(req(K,'api/official-dryrun-v1833.php')[1])['summary'];check('presses of today are counted apart from the older days',(s['today'],s['today_ok'],s['today_bad'],s['total'])==(3,2,1,5),s)
f=PD+'/site-status-47.json';open(f,'w').write(json.dumps({'_at':int(now),'wait':20,'closed':False,'hours':[],'toppings':[987654],'products':[],'name':'x'}))
j=json.loads(req(K,'api/site-status.php')[1]);check('something off without a name is said, not «everything available»',j['ok'] and j['missing_toppings']==[] and j['missing_nameless']==1,j)
h=req(K,'settings-pro-v1795.php')[1];n=datetime.datetime.now(datetime.timezone.utc)+datetime.timedelta(hours=2);t=main(h)
check('dough: the hour is said on an order day','Täna saab tellida.' not in t and ('kuni 15:05' in t or 'ainult külmutatud' in t or 'küsi üle' in t or re.search('Järgmine tellimise päev',t)),t[:900])
check('Kellele helistada has a place to jump to','id="kontaktid"' in h)
check('health links there','settings-pro-v1795.php#kontaktid' in open(W+'/assets/health-v1795.js').read())
c,h=req(K,'raske.php');check('Raske olukord without rules: says whom to call','class="ty50"' in h and 'Helista juhatajale' in h)
for p,w in (('m.php?c=x','nu50'),('kkk.php?b=pappa','https://pappapizza.ee'),('k.php?c=x','https://peetripizza.ee'),('brand.php','logo-peetri')):
    c,h=req({},p);check(p+': a bad link still leads somewhere',c==404 and w in h and not bad(h),h[-400:])
h=req({},'tracking.php')[1];check('order link: no name of one pizzeria, no capitals','KOLDE' not in h and 'AMETLIK' not in h and 'Köögi info' in h)
for l,w in (('et','Uue pitseeria seadistus'),('ru','Настройка новой пиццерии'),('en','New pizzeria setup')):check('setup page '+l,w in req({},'seadistus.php?lang='+l)[1])
os.remove(f);print('%d/%d'%(sum(res),len(res)));raise SystemExit(0 if all(res) else 1)
