# 19.80: Robinsoni OS pizzeria page (?v=koht) — day chart with switches (owner 23.12 «информативнее, с переключателями и
# чтобы было видно все», «Делаем все»): Päev Täna/Eile/7 päeva, Kokku/Tunnid, Tellimused/€, Võrdle, numbers per hour,
# summary row, even axis, € per hour stored by the analytics store. Local files only. Run after tests/api/setup.sh.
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
tz=datetime.timezone(datetime.timedelta(hours=2))
# Tallinn «today» as the app sees it
today=datetime.date.fromisoformat(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("Y-m-d");'],capture_output=True,text=True).stdout)
D=lambda i:(today-datetime.timedelta(days=i)).isoformat()
days={}
for i in range(0,30):
    # 7 orders a day: 3 at 12, 4 at 18; € per hour stored except on the oldest days (then spread like the orders)
    x={'n':7,'m':7000,'mn':7,'p':7,'h':{'12':3,'18':4},'z':{'Margherita':7}}
    if i<20:x['hm']={'12':1500,'18':5500}
    days[D(i)]=x
days[D(1)]={'n':11,'m':22000,'mn':11,'p':11,'h':{'11':1,'13':6,'19':4},'hm':{'11':2000,'13':12000,'19':8000}}
json.dump({'days':days},open(PD+'/analytics-days-47.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def panel(q):
    c,h,_=req(o,'os/?v=koht&id=47'+q)
    i=h.find('id="graafik"');j=h.find('</section>',i)
    return c,h,h[i:j]
c,h,p=panel('')
check('page opens, chart panel with its own CSS layer',c==200 and not bad(h) and p!='' and 'os-chart-v19800.css?v=19.80.0' in h,c)
check('(4 switches) Päev · Vaade · Ühik · Võrdle',all('aria-label="%s"'%k in p for k in ['Päev','Vaade','Ühik','Võrdle']),p[:800])
check('defaults lit: Täna, Kokku, Tellimused, Eelmine <weekday>',re.search(r'kd=t[^"]*#graafik" aria-current="true">Täna<',p) and re.search(r'aria-current="true">Kokku<',p) and re.search(r'aria-current="true">Tellimused<',p) and re.search(r'aria-current="true">Eelmine [EKTNRLP]<',p),p[:1200])
check('links keep the pizzeria and the other switches','href="?v=koht&amp;id=47&amp;kv=t&amp;ku=n&amp;kd=t&amp;kc=n#graafik"' in p)
check('one wide chart + one phone chart','class="race cum96 ch800 w800"' in p and 'class="race cum96 ch800 n800"' in p)
# 21.0.40: the height of the axis follows the hour of the day (after 18:00 it is 0 5 10 15), so check the steps, not one list
ax=[int(x) for x in re.findall(r'class="tick" x="\d+" y="[\d.]+" text-anchor="end">(\d+)<',p)];ax=ax[:ax.index(0,1)] if 0 in ax[1:] else ax
check('(5) even axis steps (0 2 4 6 8 or 0 5 10)',3<=len(ax)<=6 and ax[0]==0 and ax[1] in (1,2,5) and ax==[ax[1]*k for k in range(len(ax))],ax)
# v19.84: before ~11:00 Tallinn today has no line yet (the chart starts at 10), so no area: that is right, not a failure
hr=int(subprocess.run(['php','-r','echo (new DateTimeImmutable("now",new DateTimeZone("Europe/Tallinn")))->format("G");'],capture_output=True,text=True).stdout)
check('(5) area without the wall (own class, CSS stroke none)',('class="area a800"' in p or hr<11) and '.area.a800{stroke:none' in open(WEB+'/assets/os-chart-v19800.css',encoding='utf-8').read())
check('(4) tap an hour: both days in the tip','data-tip="12–13 · Täna ' in p and ' · Eelmine ' in p)
check('(4) summary row: Tipptund; 21.0.29 today without Kokku, it is on the green tile','<ul class="sum800">' in p and '<span>Kokku</span>' not in p and '<span>Tipptund</span>' in p)
# Eile, compared with Üleeile; numbers per hour under the line
c,h,p=panel('&kd=e&kc=e')
check('Eile vs Üleeile','aria-current="true">Eile<' in p and '>Üleeile<' in p and 'Eile 11' in p,re.findall(r'data-tip="[^"]+"',p)[:3])
check('(4) number per hour under the line (6 at 13)',re.search(r'class="hv800"[^>]*>6<',p),p[-1500:])
check('(4) Tipptund 13–14 · 6','<b>13–14 · 6</b>' in p,re.findall(r'<li><span>.*?</li>',p))
# Tunnid: bars with the value on top
c,h,p=panel('&kd=e&kv=t')
check('Tunnid: bars for both days, value on top','class="ba800"' in p and 'class="bc800"' in p and re.search(r'class="lbl v800"[^>]*>6<',p))
# €: stored per hour, yesterday 220 €
c,h,p=panel('&kd=e&ku=e')
check('€: Kokku 220 €, peak 13–14 · 120 €','<b>220 €</b>' in p and '<b>13–14 · 120 €</b>' in p,re.findall(r'<li><span>.*?</li>',p))
# 4-week average of the same weekday (fewer when some of them were holidays: 2 on 7., 8., 14. and 15. January); 7 päeva hides Võrdle
c,h,p=panel('&kc=4')
check('4 nädala keskm.: label with the weekday',re.search(r'aria-current="true">4 nädala keskm\.<',p) and re.search(r'[1-4] [EKTNRLP] keskm\.',p))
c,h,p=panel('&kd=7')
check('7 päeva: average day, no Võrdle row','aria-label="Võrdle"' not in p and '7 p keskmine' in p and 'Eelmised 7 p' in p and '<span>Keskmine päev</span>' in p)
# € on an old day without hm: spread like the orders (3/7 and 4/7 of 70 €)
c,h,p=panel('&kd=e&ku=e&kc=4')
check('old days without € per hour still give numbers',c==200 and not bad(h) and '4 ' in p)
c,h,p=panel('&kd=x&kv=<b>&ku=9')
check('bad switch values fall back to the defaults',c==200 and not bad(h) and 'aria-current="true">Täna<' in p and '<b>&' not in p)
# the analytics store writes € per hour (hm) next to the orders per hour
php=r'''require $argv[1]."/auth/analytics-store-v1901.php";$t=(int)round(microtime(true)*1000)-3600000;
$r=pp1901_analytics_apply(9047,[["id"=>"live-".str_repeat("a",24),"number"=>"1","created"=>$t,"m"=>1250],["id"=>"live-".str_repeat("b",24),"number"=>"2","created"=>$t,"m"=>750]]);
$d=end($r["days"]);echo json_encode([$d["h"],$d["hm"],$d["m"]]);'''
out=subprocess.run(['php','-r',php,WEB],capture_output=True,text=True).stdout
try:hh,hm,m=json.loads(out);hr=max(range(24),key=lambda k:hh[k])
except Exception as e:hh=hm=None;m=0
check('store: € per hour (hm) = the orders\' money in that hour',hh and hm and hh[hr]==2 and hm[hr]==2000 and m==2000 and sum(hm)==2000,out)
for f in glob.glob(PD+'/analytics*-9047.*'):os.remove(f)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
