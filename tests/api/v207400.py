# 20.74 (261, 289, 290): Reklaam starts with a question, the picture of a year, the wall calendar A3. Local files only. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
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
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)

bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose'],['id'=>61,'name'=>'Pappa Sõpruse']];")
json.dump({'brands':{'61':'pappa'}},open(PD+'/owner-locations-v1847.json','w'))

K=PD+'/os-kampaaniad-v19950.json';now=datetime.datetime.now(ZoneInfo('Europe/Tallinn')).date();Y=now.year;D=lambda n:str(now+datetime.timedelta(n))
for i in(47,65,61):
    f=PD+'/analytics-days-%d.json'%i
    json.dump({'days':{}},open(f,'w'))
b={'d':'','p':'6,90 €','was':'','pic':'','cost':0,'task':'','at':1,'rc':'','ids':[47]}
json.dump({'k':{}},open(K,'w'))
O={};c,t,_=req(O,'os/');req(O,'os/',{'csrf':csrf(t),'action':'owner-login','password':'omanik-test-123'});pg=lambda q:req(O,'os/?v='+q)[1]
t=pg('kampaaniad');box=lambda t:(re.search(r'<section class="panel wide k95 vj74">.*?</section>',t,re.S) or [''])[0]
check('261: the question is the first block of the tab',box(t) and t.index('vj74')<t.index('Kampaaniaid pole veel') and not bad(t),t[-500:])
B=box(t);L=[html.unescape(x) for x in re.findall(r'href="([^"]+)"',B)]
check('261: four answers',re.findall(r'<span class="n95"><b>([^<]+)',B)==['Uus kampaania','Facebook, Instagram, TikTok','Plakat või menüü','Pilt ekraanile'],B)
for u in L:
    c,x,_=req(O,'os/'+u.split('#')[0]);check('261: opens '+u,c==200 and not bad(x) and 'class="vj74' not in x and (('id="%s"'%u.split('#')[1]) in x if '#' in u else True),c)
check('261: everything else stays',all(x in t for x in('osa=kuupitsa','osa=uuspitsa','osa=tulemused','v=hinnad')))
json.dump({'k':{'aaaaaaa1':{**b,'t':'Kauge','from':D(90),'to':D(95)},'aaaaaaa2':{**b,'t':'Lähedane <b>','from':D(3),'to':D(9)},'aaaaaaa3':{**b,'t':'Vana','from':D(-30),'to':D(-20)},'aaaaaaa4':{**b,'t':'Salajane','from':D(1),'to':D(2),'dr':1}}},open(K,'w'))
B=box(pg('kampaaniad'));check('261: posters of live and coming campaigns, the nearest first, no draft, no old one',re.findall(r'<b>Plakat: ([^<]+)',B)==['Lähedane &lt;b&gt;','Kauge'],B)
# 289
e=pg('aastapilt');check('289: no data, no picture','data-p74' not in e and 'veel midagi' in e and not bad(e),e[-800:])
z={'Mafioso':300,'Coca-Cola':900,'Margherita':100}
def days(i,L):json.dump({'days':{d:{'n':n,'m':n*1000,'p':p,'z':z} for d,n,p in L}},open(PD+'/analytics-days-%d.json'%i,'w'))
P=Y-1
days(47,[(f'{P}-05-12',20,30),(f'{P}-05-15',70,900),(f'{P}-12-31',10,71),(f'{Y}-01-01',5,6)]);days(65,[(f'{P}-05-15',10,500)]);days(61,[(f'{P}-01-02',40,44)])
J=lambda q:json.loads(html.unescape((re.search(r'data-p74="([^"]*)"',pg('aastapilt'+q)) or [0,'null'])[1]))
j=J('&y=%d'%P);nb='\u00a0'
check('289: Peetri: pizzas of the year, rounded down',j['num']=='1'+nb+'500' and j['over']==1 and j['name']=='Peetri Pizza' and j['on']==2,j)
wd=['Esmaspäev','Teisipäev','Kolmapäev','Neljapäev','Reede','Laupäev','Pühapäev'][datetime.date(P,5,15).weekday()]
check('289: favourite is a pizza, not a drink; the busiest day',j['top']=='Mafioso' and j['pic'].endswith('.webp') and j['day']==wd and j['date']=='15. mai',j)
check('289: says from which day the numbers are',j['note']==f'Andmed alates 12. maist {P}',j)
check('289: no money on the picture and in its data','€' not in json.dumps(j,ensure_ascii=False) and not {'m','eur'}&set(j),j)
j=J('&y=%d&id=61'%P);check('289: one pizzeria, Pappa red, data from January need no note',j['name']=='Pappa Sõpruse' and j['pappa']==1 and j['num']=='44' and j['over']==0 and j['note']=='' and j['on']==0,j)
j=J('&y=%d&arv=48+200'%P);check('289: own number of the owner',j['num']=='48'+nb+'200' and j['over']==0 and j['note'].startswith('Lemmik ja päev'),j)
j=J('&y=%d&id=koik'%P);check('289: everybody together',j['name']=='Robinsoni Restoranid' and j['on']==3 and j['num']=='1'+nb+'500',j)
check('289: this year is another year',J('&y=%d'%Y)['num']=='6' and J('')['y']==J('&y=1999')['y']==str(P if now.month==1 else Y) # all January opens the year that has ended (21.0.30)
      and J('&id=999')['name']=='Peetri Pizza')
check('289: linked from Aasta, in Kõik lehed, with help','?v=aastapilt&amp;y=' in pg('aasta') and 'v=aastapilt' in pg('veel') and 'Oma arv' in pg('aastapilt'))
# 290
y=pg('trykised&osa=kalender&id=47&aasta=%d'%Y);S=(re.search(r'<article class="sh34 ka74.*?</article>',y,re.S) or [''])[0]
M=re.findall(r'<section><h3>([^<]+)</h3>(.*?)</section>',S,re.S)
check('290: twelve months, the right number of days',len(M)==12 and S.count('</b></li>')>=365 and not bad(y) and len(re.findall(r'<b>\d+</b></li>',S))==(datetime.date(Y+1,1,1)-datetime.date(Y,1,1)).days,len(M))
ok=True
for i,(n,m) in enumerate(M):
    L=re.findall(r'<li(?: class="([^"]*)")?><b>(\d+)</b></li>',m)
    for c,d in L:
        w=datetime.date(Y,i+1,int(d)).isoweekday();c=c.split();ok=ok and ('t' in c)==(w in(1,3,5)) and ('v' in c)==(w>5) and (d!='1' or 's%d'%w in c)
check('290: weekdays and dough days (E, K, R) are right',ok)
check('290: holidays',all(x in S for x in('uusaasta','iseseisvuspäev','jaanipäev','esimene jõulupüha')) and re.search(r'class="[^"]*p[^"]*"><b>24</b>',M[1][1]))
a,w=datetime.date.fromisoformat(D(3)),datetime.date.fromisoformat(D(3)).year
q=pg('trykised&osa=kalender&id=47&aasta=%d'%w);check('290: first day of a campaign of this pizzeria, no draft','Lähedane &lt;b&gt;' in q and 'Salajane' not in q and re.search(r'class="[^"]*k[^"]*"><b>%d</b>'%a.day,q),q[-300:])
check('290: another pizzeria does not see it','Lähedane' not in re.search(r'<article.*</article>',pg('trykised&osa=kalender&id=61&aasta=%d'%w),re.S)[0])
d=pg('trykised&osa=kalender');check('290: the year is this one or the next',('<h2>%d</h2>'%(Y+1 if now.month>=9 else Y)) in d and '<h2>%d</h2>'%Y in pg('trykised&osa=kalender&aasta='+str(Y)) and '<h2>1999' not in pg('trykised&osa=kalender&aasta=1999'))
check('290: A3 page, own picture in the list, in the order for a print shop','os-trykis-a3' in d and 'peetri-kalender.webp' in d and 'Kalender kööki' in pg('trykised&osa=tellimus'))
check('nothing is stored',not glob.glob(PD+'/*v2074*'))
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
