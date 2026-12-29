# 20.37: Robinsoni OS → Kampaaniad → Reklaam: make an ad (85, 86, 88), the plan of posts (87), holiday sets (89). Local files only.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time,html as H
from zoneinfo import ZoneInfo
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
def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1861","os-v1900","os-otsus-v201000","os-aasta-v201100","os-tapp-v202800","os-kaebused-v19530","os-reklaam-v203700"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>61,'name'=>'Pappa Sõpruse']];")
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))
json.dump({'at':int(time.time()),'rows':{'47':{'address':'Sõle 31, Tallinn, Estonia','phone':'+37251914888'}}},open(PD+'/owner-video-v1883.json','w'))
T0=datetime.datetime.now(ZoneInfo('Europe/Tallinn')).date();D=lambda k:str(T0+datetime.timedelta(k))
json.dump({'days':{D(-k):{'n':20,'m':40000,'p':25,'z':{'Mafioso':9,'Pepperoni':5,'Pepsi 0,5l':30}} for k in range(1,29)}},open(PD+'/analytics-days-47.json','w'))
F=PD+'/os-reklaam-v203700.json';R='os/?v=kampaaniad&osa=reklaam'
items=lambda:json.load(open(F))['r'] if os.path.exists(F) else {}
c,h,_=req({},R);check('without a login nothing is shown','mk37' not in h and 'type="password"' in h)
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
# 85 the form
c,h,_=req(o,R);T=csrf(h)
check('form opens with the best seller',c==200 and not bad(h) and 'value="Mafioso" checked' in h and h.count(' checked><img')==1 and 'name="t" maxlength="40" value="Mafioso"' in h,h[:300])
check('no inline style or script (CSP), own files only',' style="' not in h.split('<main')[1] and 'reklaam-v203700.js' in h and 'os-reklaam-v203700.css' in h)
cfg=json.loads(H.unescape(re.search(r'data-c37="([^"]*)"',h).group(1)))
files=[WEB+'/assets/reklaam-v203700/'+x[0]+'.webp' for b in cfg['b'].values() for x in b['p'].values()]
check('every pizza of both brands has its picture',len(files)==len(cfg['b']['peetri']['p'])+len(cfg['b']['pappa']['p'])>100 and all(os.path.isfile(f) for f in files) and h.count('name="p[]"')==len(files),len(files))
check('address and phone of the pizzeria',cfg['pl']['47']=={'name':'Kolde Selver','addr':'Sõle 31, Tallinn','phone':'5191 4888'},cfg['pl'])
c,h,_=req(o,R+'&br=pappa&p[]=Salame&p[]=Nope&t=%3Cb%3EKuu&hind=7.9&silt=Uus!&id=47&puha=zzz&d[]=1')
check('filled in from an address, cleaned',not bad(h) and 'value="pappa" checked' in h and 'value="Salame" checked' in h and 'value="7,90 €"' in h and '<b>Kuu' not in h and 'value="47" data-b37="peetri" hidden disabled selected' not in h)
r=json.loads(php('echo json_encode(pp203700_data(["br"=>"peetri","p"=>["mafioso","Pepperoni","Mafioso"],"hind"=>"12","id"=>47,"from"=>"2027-01-05","to"=>"2027-01-30","wd"=>[1,2,3,4,5],"h1"=>"11:00","h2"=>"15:00"]));'))
check('data for the drawing',[x['n'] for x in r['pics']]==['Mafioso','Pepperoni'] and r['when']=='E–R 11–15 · 5.01–30.01.2027' and r['hind']=='12,00 €' and r['place']['phone']=='5191 4888' and r['t'] and all(x.startswith('../assets/') for x in [r['logo'],*r['fonts'],*[y['src'] for y in r['pics']]]),r)
check('files of the drawing exist',all(os.path.isfile(WEB+x[2:]) for x in [r['logo'],*r['fonts']]) and os.path.isfile(WEB+'/assets/reklaam-v203700/muusika.mp3'))
# 87 the plan
S={'csrf':T,'action':'r37','what':'save','br':'peetri','p[]':['Mafioso'],'t':'Kuu pitsa','hind':'7,90','date':D(3),'id':'47'}
check('without a pizza or a day nothing is saved',all('ok37=bad' in req(o,'os/',{**S,**x})[2]['Location'] for x in ({'p[]':[]},{'date':'x'},{'p[]':['Nope']})) and not items())
check('wrong csrf: nothing',not items() and (req(o,'os/',{**S,'csrf':'x'}),not items())[1])
l=req(o,'os/',S)[2]['Location'];k=re.search(r'uus=([a-f0-9]{8})',l).group(1);x=items()[k];check('added to the plan',x['date']==D(3) and x['o']['p']==['Mafioso'] and x['o']['hind']=='7,90 €' and x['o']['id']==47,x)
req(o,'os/',{**S,'r':k,'t':'Teine'});check('changed, not doubled',list(items())==[k] and items()[k]['o']['t']=='Teine')
c,h,_=req(o,R+'&r='+k);check('opens again from the plan',not bad(h) and 'value="Teine"' in h and 'name="r" value="'+k+'"' in h)
C={'csrf':T,'action':'k95','what':'save','k':'','t':'Lõuna','d':'Kõik','p':'6,90','from':D(5),'to':D(9),'grp':'valitud','ids[]':['47'],'pic':'pepperoni'}
req(o,'os/',C);req(o,'os/',{**C,'t':'Salajane','dr':'1','from':D(6),'to':D(7)})
l=req(o,'os/',{'csrf':T,'action':'r37','what':'plan','br':'peetri'})[2]['Location'];I=items();V=[(v['date'],v['o']) for v in I.values()]
check('plan of four weeks','ok37=plan' in l and 9<=len(V)<=14 and all(D(0)<d<=D(28) for d,_ in V) and len({d for d,_ in V})==len(V),V)
by=dict(V);check('campaign on its first and last day, a draft never',by[D(5)]['t']=='Lõuna' and by[D(9)].get('silt')=='Viimane päev' and 'Salajane' not in json.dumps(I),by)
new=[a for d,a in V if a['t'] not in('Lõuna','Teine')];check('no price is made up, only pizzas',all(a['hind']=='' for a in new) and not any('Pepsi' in n for a in new for n in a['p']))
n=len(I);l=req(o,'os/',{'csrf':T,'action':'r37','what':'plan','br':'peetri'})[2]['Location'];check('again: nothing is doubled','ok37=none' in l and len(items())==n,(l,n,len(items())))
req(o,'os/',{'csrf':T,'action':'r37','what':'plan','br':'pappa'});check('Pappa has its own plan',sum(v['o']['br']=='pappa' for v in items().values())>=7)
c,h,_=req(o,R+'&leht=plaan');check('plan page',c==200 and not bad(h) and h.count('data-o37=')==len(items()) and 'ads204' not in h and ' style="' not in h.split('<main')[1])
P={'csrf':T,'action':'r37','r':k}
req(o,'os/',{**P,'what':'done'});a=items()[k]['done'];req(o,'os/',{**P,'what':'done'});check('Avaldatud on and off',a==1 and items()[k]['done']==0)
req(o,'os/',{**P,'what':'move','date':D(20)});a=items()[k]['date'];req(o,'os/',{**P,'what':'move','date':'bad'});check('another day',a==D(20)==items()[k]['date'])
req(o,'os/',{**P,'what':'del'});check('deleted',k not in items());check('unknown id: nothing breaks',req(o,'os/',{**P,'what':'del'})[0]==303 and req(o,'os/',{**P,'r[]':'x','what':'zzz'})[0]==303)
j=json.load(open(F));j['r']['abcdefa1']={'o':{'br':'peetri','p':['Mafioso']},'date':D(-130),'done':1};j['r']['abcdefa2']={'o':'x'};json.dump(j,open(F,'w'))
r=php('echo pp203700_save(["br"=>"pappa","p"=>["Salame"],"t"=>"Kuu pitsa"]);').strip();I=items();check('saved from another page without a day, old ones go',re.fullmatch(r'[a-f0-9]{8}',r) and I[r]['date']=='' and 'abcdefa1' not in I,r)
check('an ad without a pizza is not saved',php('echo "[".pp203700_save(["t"=>"x"])."]";').strip()=='[]')
c,h,_=req(o,R+'&leht=plaan');check('no day: last in the list',not bad(h) and h.rfind('ilma kuupäevata')>h.rfind('<time datetime'))
# 89 the holidays
c,h,_=req(o,R+'&leht=puhad');check('five holidays, both brands',c==200 and not bad(h) and h.count('<article>')==5 and h.count('data-o37=')==10,h.count('<article>'))
r=php('echo implode(" ",array_map(fn($d)=>implode(",",array_map(fn($k,$v)=>"$k=$v",array_keys(pp203700_puha_days($d)),pp203700_puha_days($d))),["2026-12-25","2026-12-27"]));')
check('days of the holidays',r.startswith('joulud=2026-12-24,sober=2027-02-14,lihavotted=2027-03-28,jaan=2027-06-23,halloween=2027-10-31') and r.endswith('joulud=2027-12-24'),r)
c,h,_=req(o,R+'&br=peetri&p[]=Pepperoni&puha=jaan');check('a set opens in the form',not bad(h) and 'value="Head jaanipäeva!"' in h and '<option value="jaan" selected' in h)
# a Juhataja draws, but does not plan
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':csrf(h),'action':'mgr-add','name':'Mari','password':'mari-parool-1','mgr_ids[]':['47']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'mari-parool-1'})
c,h,_=req(m,R);cfg=json.loads(H.unescape(re.search(r'data-c37="([^"]*)"',h).group(1)));check('Juhataja: the form with own pizzerias only',not bad(h) and list(cfg['pl'])==['47'] and 'Lisa plaani' not in h and 'leht=plaan' not in h and 'data-b37="pappa"' not in h)
n=json.dumps(items());c,h,_=req(m,R+'&leht=plaan&r='+list(items())[0]);check('Juhataja: no plan','ls37' not in h and 'Salvesta plaanis' not in h)
req(m,'os/',{**S,'csrf':csrf(req(m,'os/')[1])});check('Juhataja: cannot save',json.dumps(items())==n)
check('the data page lists it','Postituste plaan' in req(o,'os/?v=pitseeriad&sec=andmed')[1])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
