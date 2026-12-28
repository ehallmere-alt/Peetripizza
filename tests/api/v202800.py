# 20.28: Robinsoni OS pack 18: narrow phone, tap area, one name per drink, Pühad, dough time.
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
for pid,k in ((47,1),(65,2)):
    json.dump({'days':{D(i):{'n':50*k,'m':100000*k,'mn':50*k,'p':59*k,'h':{'12':20*k,'18':30*k},'s':{'k':30*k,'d':(20 if pid==47 else 10),'h':0},'z':({'Margherita':30,'Coca Cola or Pepsi':17,'Pepsi or Coca Cola':12} if pid==47 else {'Margherita':110,'Pepsi or Coca Cola':8})} for i in range(0,45)}},open(PD+'/analytics-days-%d.json'%pid,'w'))
    json.dump({'r':{'live-%024d'%j:{'d':D(j%6),'at':(int(time.time())-3600)*1000,'n':str(100+j),'t':(2 if pid==65 else 5),'s':(3 if pid==65 else 5),'p':4,'w':'Mari','c':'Pitsa oli kylm <b>'} for j in range(6)}},open(PD+'/ratings-%d.json'%pid,'w'))
    json.dump({D(1 if pid==47 else 2):{'i':{'jahutatud_tainas':(5 if pid==47 else 9),'kylmutatud':(9 if pid==47 else 1)},'n':1,'t':'13:20'}},open(PD+'/dough-site-days-%d.json'%pid,'w'))
o={};c,h,_=req(o,'os/')
req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/'+q)[:2]
bal=lambda h:all(h.count('<'+t)==h.count('</'+t+'>') for t in('section','details','ul','div','table','tr','form'))
cut=lambda h,a,b='</section>':h[h.find(a):h.find(b,h.find(a))] if a in h else ''
def php(code,*a):
    r=subprocess.run(['php','-r','$_SERVER["REQUEST_METHOD"]="GET";require $argv[1]."/auth/bootstrap.php";foreach(["os-v1895","os-v1900","owner-v1861","owner-v1881","owner-more-v1881","os-v1941","os-kaebused-v19530","os-v19180","os-read-v201300","os-otsus-v201000","os-vordlus-v201800","os-lihtne-v202100","owner-v1847","os-kampaania-v19950","os-prognoos-v19960","os-hero-v19830","os-periood-v202600","os-partner-v201000","os-tapp-v202800"] as $f)require_once $argv[1]."/auth/$f.php";$tz=new DateTimeZone("Europe/Tallinn");'+code,WEB,*a],capture_output=True,text=True);return r.stdout+r.stderr
txt=lambda h:re.sub(r'\s+',' ',re.sub('<[^>]+>',' ',h)).replace('\u00a0',' ').replace('\u202f',' ')
NBSP='\u00a0'
r=php('echo json_encode(pp202800_names(["Coca Cola or Pepsi"=>2,"Margherita"=>4,"Pepsi or Coca Cola"=>3]),JSON_UNESCAPED_UNICODE),pp202800_n(5059),"|",pp202800_n(12);')
check('(4) two English names are one Estonian line, biggest first',r=='{"Coca Cola või Pepsi":5,"Margherita":4}5'+NBSP+'059|12',r)
# (4) in the pages: 30 whole days are 30*(17+12+8)=1110 drinks
c,h=page('?v=kuu&m='+(today.replace(day=1)-datetime.timedelta(days=1)).strftime('%Y-%m'))
check('Kuu opens, tags closed',c==200 and not bad(h) and bal(h),h[:300])
T=cut(h,'<h3>Mida müüdi</h3>','</table>');check('(4) Kuu: one line for the drink',T.count('Pepsi')==1 and ' or ' not in T and 'Coca Cola või Pepsi' in T,txt(T))
check('(4) Kuu: thousands with a space',re.search(r'\d'+NBSP+r'\d{3}</td>',T) and not re.search(r'>\d{4,}<',cut(h,'<article','</article>')),re.findall(r'>\d{4,}<',h))
c,h=page('?v=tooted&p=30&mt=joogid');S=cut(h,'id="muudi60"');check('(4) Tooted: the same',c==200 and not bad(h) and txt(S).count('Pepsi')==1 and 'Coca Cola või Pepsi' in S and NBSP in S,txt(S))
check('(4) Tooted: groups have the space too',not re.search(r'>\d{4,} ',cut(h,'id="grupid320"')) and 'id="grupid320"' in h)
# (5) fixed days: Fri 25.12.2026 is a holiday and a dough day, the next one Fri 1.1.2027
P='$n=new DateTimeImmutable($argv[2]." 10:00",$tz);echo pp201000_holiday_html([47],$n),"@@",pp202800_holidays([47],$n,"x");'
a,b=php(P,'2026-12-25').split('@@')
check('(5) today says «täna», only today',b.count('class="tn28"')==1 and 'esimene jõulupüha<small class="tn28">täna</small><small>tainapäev</small>' in b,b)
check('(5) the reminder is inside, the note does not repeat it','Tainapäeval küsi' in a and 'Tainapäeval küsi' not in b and 'class="ph21"' in b and b.endswith('</section>') and bal(b),b)
a,b=php(P,'2026-12-31').split('@@');check('(5) too late for a reminder: the note stays','Tainapäeval küsi' in b and 'class="ph21"' not in b,b)
check('(5) no holiday near: nothing',php(P,'2026-10-05')=='@@')
# (6)
c,h=page('?v=tainas');Q=cut(h,'id="tainas81"','</section>')
check('(6) when they ordered: the hour in the row, the day in the row or in the heading (v21.0.21)',c==200 and not bad(h) and len(re.findall(r'<small><span class="nw11">(?:[EKRTNLP] \d+\.\d+ )?13:20</span> · ',Q))==2 and re.search(r'[EKRTNLP] \d+\.\d+',txt(Q)),txt(Q))
# (7) owner 25.12 «Это меню практически не видно»
c,h=page('?v=kohad');N=cut(h,'<nav class="sub67"','</nav>');S=cut(h,'class="kt28"','</ul>')
check('(7) three sub-tabs (v20.96: no Koduleht), each with an icon, one open',c==200 and not bad(h) and bal(h) and N.count('<svg')==3 and N.count('aria-current')==1 and all('<span>%s</span>'%x in N for x in('Pitseeriad','Tainas','Frantsiis')),N)
r=php('echo pp202800_summary(58,["ok"=>0,"all"=>5],5),"@@",pp202800_summary(1,["ok"=>1,"all"=>1],0),"@@",pp202800_summary(3,["ok"=>0,"all"=>0],0);').split('@@')
check('(7) numbers count pizzerias; a problem opens Tervis','<b>58</b>' in r[0] and '<b>0 / 5</b>' in r[0] and '?v=tervis' in r[0] and 'vajavad pilku' in r[0],r[0])
check('(7) all well; nothing started = no «0 / 0»','kõik korras' in r[1] and '?v=tervis' not in r[1] and r[2].count('<li')==1,r)
check('(7) the same «töötab» as in the header',(re.search(r'<b>(\d+) / (\d+)</b><span>online',S) or [0])[0]==0 or '%s/%s online'%re.search(r'<b>(\d+) / (\d+)</b><span>online',S).groups() in txt(h),S)
c,h=page('?v=pitseeriad');check('v20.60: Seaded has no strip',c==200 and '<nav class="sub67"' not in h)
# (8)-(11) owner 25.12 «Добавь инфы, лишнюю убери вот где интернет у всех точек»
r=php('echo pp202800_pay_one("Internet",1200,500000,27);')
check('(8) one way to pay is one line','Internet 100%' in r and '1 200 tellimust' in txt(r) and '27 pitseeriat' in r and r.count('<p')==1,r)
c,h=page('?v=kampaaniad');I=cut(h,'id="mida28"')
check('(9) Kampaaniad: hints from 28 finished days, no sample next to them',c==200 and not bad(h) and bal(h) and 'Vaikseim aeg' in I and 'Enim ostetud' in I and 'Margherita' in I and 'nd206-kampaania' not in h,I)
r=php('$d=[];$n=new DateTimeImmutable("2026-12-25 12:00",$tz);for($i=0;$i<40;$i++){$x=$n->modify("-$i days");$d[$x->format("Y-m-d")]=["n"=>$x->format("N")==="2"?10:50,"h"=>["12"=>20,"14"=>5,"16"=>9,"18"=>30,"20"=>8],"z"=>["Margherita"=>9,"Pepperoni"=>5,"Hawaii"=>4]];}$c=["now"=>$n->getTimestamp(),"tz"=>$tz,"ids"=>[47],"pts"=>[47=>["days"=>$d]],"nameOf"=>fn($i)=>"Kolde"];echo pp202800_ideas($c);$c["pts"][47]["days"]=array_slice($d,0,5);echo "@@",pp202800_ideas($c);').split('@@')
check('(9) quietest weekday and hours are right','teisipäev' in r[0] and 'umbes 10 tellimust' in txt(r[0]) and '13–15' in r[0] and 'järgmised: Pepperoni, Hawaii' in r[0],r[0])
check('(9) less than two weeks: nothing',r[1]=='',r[1])
r=php('echo pp202800_first(["a"=>["n"=>"Sool <b>","u"=>1],"b"=>["n"=>"Juust","u"=>9]]),"@@",pp202800_first([]);').split('@@')
check('(10) the most used price first, escaped','Juust, Sool &lt;b&gt;' in r[0] and r[1]=='',r)
r=php('$p=["idle"=>false,"parts"=>["tahvel"=>["warn","x"],"printer"=>["ok","x"]]];echo pp202800_why([$p,$p,["idle"=>true]+$p]),"@@",pp202800_why([["idle"=>false,"parts"=>["tahvel"=>["ok","x"]]]]);').split('@@')
check('(11) why «vajavad pilku»','Tahvel pole võrgus: <b>2</b>' in r[0] and 'Printer' not in r[0] and r[1]=='',r)
c,h=page('?v=tainas')
check('new layer last',re.findall(r'assets/(os-[a-z0-9-]+)\.css',h)[-3:]==['os-pitsa-v206400','os-menuu-v206000','os-telefon-v206500'])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
