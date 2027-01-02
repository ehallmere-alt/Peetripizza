# 19.95: Robinsoni OS → Kampaaniad, Reklaam (post, A4 poster + QR, Video filled in) and «+ Uus pitseeria» (one list from the
# room to the first order). Only our own files: nothing may be sent to the site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time,html as H
from datetime import datetime,timedelta
from zoneinfo import ZoneInfo
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php';SITE=A+'/site-v19860.json'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
def req(jar,path,data=None):
    h={'Cookie':jar['c']} if jar.get('c') else {}
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers=h)
    try:x=op.open(r);code,txt,hd=x.status,x.read().decode(),x.headers
    except urllib.error.HTTPError as e:code,txt,hd=e.code,e.read().decode(),e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd.get('Location') or ''
csrf=lambda h:re.search(r'name="csrf" value="([^"]+)"',h).group(1)
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:','Uncaught'])
J=lambda f:json.load(open(PD+'/'+f))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>61,'name'=>'Pappa Mustamäe']];")
pz=lambda:{'is_temporarily_closed':False,'wait_time_minutes':20,'missingToppingIds':[],'missingSimpleProductIds':[]}
json.dump({'pz':{str(i):pz() for i in (65,47,61,70,71)},'puts':[]},open(SITE,'w'))
os.makedirs(PD,exist_ok=True)
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
T0=datetime.now(ZoneInfo('Europe/Tallinn')).replace(hour=12);D=lambda n:(T0+timedelta(days=n)).strftime('%Y-%m-%d')
# Kose: 10 orders / 100 € a day in the 3 days of the campaign, 5 / 50 € a week before; Kolde joined later (no days before)
day=lambda n,m:{'n':n,'m':m,'mn':n}
json.dump({'days':{**{D(-i):day(10,10000) for i in (1,2,3)},**{D(-i-7):day(5,5000) for i in (1,2,3)},D(0):day(99,990000)}},open(PD+'/analytics-days-65.json','w'))
json.dump({'days':{D(-i):day(7,7000) for i in (1,2,3)}},open(PD+'/analytics-days-47.json','w'))
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
c,h,_=req(o,'os/?v=kampaaniad&uus=1');T=csrf(h)
check('form opens, sub-tab lit',c==200 and not bad(h) and 'href="?v=kampaaniad" aria-current="page"' in h,h[:300])
def camp(**k):
    d={'csrf':T,'action':'k95','what':'save','t':'Suur <b>pitsa</b> nädal','d':'Kõik suured õhukesed','p':'7,9','was':'9.50 €','from':D(-3),'to':D(3),'grp':'valitud','ids[]':['65','47'],'pic':'pepperoni','cost':'50'}
    d.update(k);return req(o,'os/',d)
check('no pizzeria ticked: not saved','ok95=bad' in camp(**{'ids[]':[]})[2] and not os.path.exists(PD+'/os-kampaaniad-v19950.json'))
check('end before start: not saved','ok95=dates' in camp(to=D(-9))[2])
check('a pizzeria not in OS cannot be chosen','ok95=bad' in camp(**{'ids[]':['999']})[2])
c,_,l=camp(kitchen='1');k=re.search(r'k=([a-f0-9]{8})',l).group(1);r=J('os-kampaaniad-v19950.json')['k'][k]
check('saved and sent to the kitchens',c==303 and 'ok95=sent' in l and r['p']=='7,90 €' and r['was']=='9,50 €' and r['cost']==5000 and '<' not in r['t'],r)
t=J('owner-tasks-v1881.json')['t']
check('the kitchens get one task, only the chosen ones',list(t)==[r['task']] and sorted(t[r['task']]['to'])==[47,65] and '7,90 €' in t[r['task']]['t'],t)
c,h,_=req(o,'os/?v=kampaaniad&k='+k)
check('result: +100 %, only days that both have, today left out',not bad(h) and '300,00\u00a0€' in h and 'enne 150,00\u00a0€' in h and '+100%' in h and '3 päeva, 1 pitseeria' in h and 'reklaam maksis 50,00 €' in h,re.findall(r'<dl class="res95">.*?</p>',h,re.S))
camp(k=k,kitchen='1',d='Uus tekst');t=J('owner-tasks-v1881.json')['t']
check('sent again: the old task is replaced',len(t)==1 and 'Uus tekst' in list(t.values())[0]['t'],t)
c,h,_=req(o,'os/?v=kampaaniad');check('list: Käib',c==200 and not bad(h) and '<h3>Käib</h3>' in h and k in h)
c,h,_=req(o,'os/?v=kampaaniad&osa=reklaam&k='+k)
tx=H.unescape(re.search(r'<textarea id="tx95peetri"[^>]*>(.*?)</textarea>',h,re.S).group(1))
check('post text: offer, price, pizzerias, site',not bad(h) and all(w in tx for w in ['7,90 €','tavaliselt 9,50 €','Kose','Kolde Selver','Telli: ']),tx)
c,h,_=req(o,'os/?v=plakat&k='+k+'&br=peetri&p=65')
check('poster: QR, price, one pizzeria',not bad(h) and '<svg class="qr"' in h and '7,90 €' in h and '<article class="pl95 peetri95">' in h and '<b>Kolde Selver</b>' not in h,h[-900:])
c,h,_=req(o,'os/?v=video&k='+k+'&br=peetri');p=json.loads(H.unescape(re.search(r'data-prefill="([^"]*)"',h).group(1)))
check('Video is filled in',[x['pid'] for x in p['offers']]==r['ids'] and p['offers'][0]['p1v']=='7,90 €',p)
c,h,_=req(o,'os/?v=video');check('Video without a campaign as before','data-prefill' not in h and not bad(h))
camp(t='Pappa oma',**{'grp':'pappa','ids[]':[]});P=[x for x in J('os-kampaaniad-v19950.json')['k'].items() if x[1]['t']=='Pappa oma'][0]
c,h,_=req(o,'os/?v=plakat&k='+P[0]);check('Pappa: red poster',P[1]['ids']==[61] and 'pl95 pappa95' in h and not bad(h),P)

# a Juhataja: only his own pizzerias, no cost, no buttons, no new pizzeria
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':csrf(h),'action':'mgr-add','name':'Mari','password':'mari-parool-1','mgr_ids[]':['47']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'mari-parool-1'})
c,h,_=req(m,'os/?v=kampaaniad&k='+k);MT=csrf(h)
check('Juhataja: own pizzeria only, no cost',not bad(h) and 'Kolde Selver' in h and 'Kose' not in h and 'reklaam maksis' not in h and 'Muuda' not in h)
c,h,_=req(m,'os/?v=kampaaniad&k='+P[0]);check('Juhataja: a campaign of others is not shown','Pappa oma' not in h)
c,h,_=req(m,'os/?v=uus');check('Juhataja: no «Uus pitseeria»','name="action" value="a95"' not in h)
req(m,'os/',{'csrf':MT,'action':'k95','what':'del','k':k,'sure':'1'});check('Juhataja cannot delete',k in J('os-kampaaniad-v19950.json')['k'])
req(o,'os/',{'csrf':'x','action':'k95','what':'del','k':k,'sure':'1'});check('no csrf: nothing happens',k in J('os-kampaaniad-v19950.json')['k'])
req(o,'os/',{'csrf':T,'action':'k95','what':'del','k':k,'sure':'1'})
check('deleted: the task leaves the kitchens too',k not in J('os-kampaaniad-v19950.json')['k'] and not J('owner-tasks-v1881.json')['t'])

# + Uus pitseeria
c,h,_=req(o,'os/?v=kohad');check('Pitseeriad has the button','href="?v=uus"' in h and not bad(h))
c,h,_=req(o,'os/?v=uus');check('page: both starts, only pizzerias not in OS yet',not bad(h) and 'value="70">' in h and 'value="65">' not in h,h[-2500:])
av=lambda **k:req(o,'os/',{'csrf':T,'action':'a95',**k})[2]
l=av(what='new',n='Rakvere uus',addr='Rakvere',b='peetri',open=D(20));a=re.search(r'a=([a-f0-9]{8})',l).group(1)
R=lambda:J('os-avamised-v19950.json')['a']
c,h,_=req(o,'os/?v=uus&a='+a);n0=int(re.search(r'<b>(\d+)</b> / ',h).group(1))
check('new one: 0 done, days to go',not bad(h) and n0==0 and '20 päeva jäänud' in h,h[-3000:])
av(what='tick',a=a,s='ruum');av(what='tick',a=a,s='nope');check('tick by hand',list(R()[a]['m'])==['ruum'],R())
av(what='tick',a=a,s='ruum');check('tick again takes it off',not R()[a]['m'],R())
check('link to a number not on the site: refused','ok95=bad' in av(what='link',a=a,pid='999'))
check('link when it is on the site: in OS at once','ok95=added' in av(what='link',a=a,pid='70') and 70 in J('owner-locations-v1847.json')['added'])
c,h,_=req(o,'os/?v=uus&a='+a)
check('site and OS ticked by themselves, setup QR ready',not bad(h) and 'id="s95-sait" class="on"' in h and 'id="s95-os" class="on"' in h and 'seadistus.php?p=70' in h and 'id="s95-esimene" class=""' in h)
json.dump({'tablet':1,'home':1,'printer':1,'test':1,'sound':1},open(PD+'/setup-70.json','w'));json.dump({'days':{D(0):day(1,900)}},open(PD+'/analytics-days-70.json','w'))
c,h,_=req(o,'os/?v=uus&a='+a);check('tablet, printer, sound, first order tick by themselves',all('id="s95-%s" class="on"'%s in h for s in ('tahvel','printer','heli','esimene')))
check('the same pizzeria twice: refused','ok95=dup' in av(what='join',pid='70'))
l=av(what='join',pid='71');b=re.search(r'a=([a-f0-9]{8})',l).group(1);c,h,_=req(o,'os/?v=uus&a='+b)
check('a working one: short list, in OS',71 in J('owner-locations-v1847.json')['added'] and 's95-ruum' not in h and not bad(h))
av(what='done',a=b);c,h,_=req(o,'os/?v=uus');check('done goes under «Avatud pitseeriad»',not bad(h) and 'Avatud pitseeriad' in h)
av(what='del',a=b,sure='1');check('list deleted, the pizzeria stays',b not in R() and 71 in J('owner-locations-v1847.json')['added'])
check('nothing was sent to the site',json.load(open(SITE))['puts']==[],json.load(open(SITE))['puts'])
os.remove(SITE) # the mock answers every later suite from this file
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
