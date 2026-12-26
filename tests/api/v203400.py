# 20.34: Robinsoni OS → Trükised: menu, folded leaflet, bonus poster (70, 72) and the QR question on the box (69). Local files only.
# Run after tests/api/setup.sh.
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

def php(code):
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","owner-video-v1883","os-kampaania-v19950","os-trykis-v203400"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
F=PD+'/os-kysitlus-v203400.json'
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
MENU={'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust','Kaste'],'l':[],'hh':False,'free':0},{'n':'<b>Bad</b>','c':590,'t':['Juust'],'l':[],'hh':False,'free':0},{'n':'Pool ja pool','c':650,'t':[],'l':[],'hh':True,'free':0}]+[{'n':'Pitsa %d'%i,'c':600+i,'t':['Juust','Kaste'],'l':[],'hh':False,'free':0} for i in range(40)],
 'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0},{'n':'Saku Originaal õlu','c':350,'t':'','off':0}]}],'combos':[],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
json.dump({'at':n,'rows':{'47':{'address':'Sõle 31, Tallinn, Estonia','phone':'+37251914888'}}},open(PD+'/owner-video-v1883.json','w'))
c,h,_=req({},'os/?v=trykised');check('without a login nothing is shown','sh34' not in h and 'type="password"' in h)
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/?v=trykised'+q)[1]
# 72 menu
h=page('&id=47')
check('menu: opens, tab lit, help, no PHP errors',not bad(h) and re.search(r'v=trykised" aria-current="page"><svg.*?</svg><span>Trükised',h) and 'Kõik, mida prindid' in h,h[:300])
check('menu: name, price, phone, address of this pizzeria',all(x in h for x in['<b>Pepperoni</b>','6,50 €','5191 4888','Sõle 31, Tallinn','Kaks pitsat']))
check('menu: names are escaped','&lt;b&gt;Bad&lt;/b&gt;' in h and '<b>Bad</b>' not in h)
check('menu: every pizza once, two sheets',all(h.count('<b>Pitsa %d</b>'%i)==1 for i in range(40)) and h.count('<article class="sh34 mn34')==2,h.count('<article'))
check('menu: soft drinks yes, alcohol no','<b>Pepsi</b>' in h and 'Originaal' not in h)
check('menu: only pizzas','Pepsi' not in page('&id=47&lisa=0'))
h=page('&osa=voldik&id=47');check('leaflet: two sides, landscape paper, cover',not bad(h) and h.count('<article class="sh34 fo34')==2 and 'os-trykis-lai-v203400.css' in h and 'cv34' in h)
h=page('&id=65');check('no menu from the site: says so, no print button',not bad(h) and 'ei saanud kodulehelt lugeda' in h and 'data-pp1869-print' not in h)
check('unknown pizzeria and paper fall back',not bad(page('&id=999&osa=zzz')) and not bad(page('&id[]=1&osa[]=2')))
check('no inline style (CSP)',' style="' not in page('&id=47').split('<main')[1])
r=php('$L=[["h","A","",1,""]];for($i=0;$i<120;$i++)$L[]=["p","x$i","",1,""];echo json_encode(pp203400_pack($L,4,234,10,17));').strip();check('too many lines: null, not a broken sheet',r=='null',r[:200])
# 70 bonuses
h=page('&osa=boonus');check('bonus poster: rules',not bad(h) and '10 lõiku = 1' in h and 'väike pool lõiku' in h and h.count('class="ten34"')==1)
check('small leaflet: four on a sheet',page('&osa=boonus&suurus=vaike').count('class="ten34"')==4)
# 69 survey
h=page('&osa=kleebis&id=47');check('stickers: 24 with a code',not bad(h) and h.count('class="lb34"')==24 and 'Vastuseid pole veel' in h)
page('&osa=kleebis&id=47');page('&osa=kleebis&id=65');C=json.load(open(F))['c'];k47=[k for k,v in C.items() if v==47];check('one steady code per pizzeria',len(k47)==1 and len(C)==2,C)
K=k47[0];c,h,hd=req({},'k.php?c='+K+'&l=ru')
check('public page: no login, no cookie, 5 buttons, language, not indexed',c==200 and not bad(h) and not hd.get_all('Set-Cookie') and h.count('<button')==5 and 'Понравилась' in h and 'noindex' in (hd.get('X-Robots-Tag') or '') and "default-src 'none'" in (hd.get('Content-Security-Policy') or ''))
check('unknown code: 404, nothing written',req({},'k.php?c=k0000000000')[0]==404 and req({},'k.php?c=k0000000000',{'n':5})[0]==404 and req({},'k.php?c[]=1')[0]==404 and 'd' not in json.load(open(F)))
c,h,hd=req({},'k.php?c='+K+'&l=et',{'n':'5'});check('answer: 303 and thanks',c==303 and 'ok=1' in hd['Location'] and 'Aitäh' in req({},hd['Location'])[1])
hd=req({},'k.php?c='+K+'&l=et',{'n':'1'})[2];h=req({},hd['Location'])[1];check('bad answer: phone of the pizzeria','ok=2' in hd['Location'] and 'tel:+37251914888' in h)
for x in('0','6','abc','5 '):req({},'k.php?c='+K,{'n':x})
j=json.load(open(F));day=list(j['d']['47'])[0];check('only 1–5 is counted',j['d']['47'][day]==[1,0,0,0,1],j['d'])
for i in range(40):req({},'k.php?c='+K,{'n':'4'})
j=json.load(open(F));check('no more than 30 in ten minutes',sum(j['d']['47'][day])<=60 and sum(j['d']['47'][day])>=30 and j['w']['47'][1]<=30,j)
check('only numbers are kept',set(j)=={'c','d','w'} and not re.search(r'127\.0|agent|ip"',json.dumps(j)))
r=php('$t=new DateTimeImmutable("2026-12-25 12:00");$ok=0;for($i=0;$i<400;$i++)$ok+=pp203400_vote("'+k47[0]+'",3,$t->modify("+".($i*2)." minutes")->setDate(2027,1,5))?1:0;echo $ok;').strip();check('no more than 300 a day',r.isdigit() and int(r)<=300,r)
h=page('&osa=kleebis&id=47');check('report under the sticker',not bad(h) and 'id="maitse34"' in h and 'vastust' in h and 'class="v4"' in h)
h=req(o,'os/?v=aruanne')[1];check('report is a row in Aruanne',not bad(h) and 'Kuidas maitses' in h)
check('data page lists it','Karbi QR-koodi vastused' in php('echo json_encode(pp19710_data_rows(),256);') or 'Karbi QR-koodi vastused' in req(o,'os/?v=pitseeriad&sec=andmed')[1])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
