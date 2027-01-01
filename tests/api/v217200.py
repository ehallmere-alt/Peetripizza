# 21.0.72: «Kes toob» (owner 01.01 «У каждой точки могут быть разные доставщики ! Где-то вообще нет доставки !»). Run after tests/api/setup.sh. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR);res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:500]))
def req(jar,path,data=None):
    body=urllib.parse.urlencode(data,doseq=True).encode() if data is not None else None
    r=urllib.request.Request(BASE+path,data=body,headers={'Cookie':jar['c']} if jar.get('c') else {})
    try:x=op.open(r);code=x.status;txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:code=e.code;txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_(?:STAFF|OS)=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return code,txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
bal=lambda h:all(len(re.findall('<%s[ >]'%t,h))==h.count('</%s>'%t) for t in('div','section','details','form','ul','nav'))
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
def login(pw):
    j={};_,h,_=req(j,'os/');req(j,'os/',{'csrf':csrf(h),'action':'owner-login','password':pw});return j
L=lambda hd:hd.get('Location') or ''
F=PD+'/os-toob-v217200.json';D=lambda:json.load(open(F)) if os.path.exists(F) else {}
W=lambda d:(json.dump(d,open(F,'w')),os.chmod(F,0o666))
day=lambda n:time.strftime('%Y-%m-%d',time.localtime(time.time()-n*86400))
def orders(i,s,d=2):json.dump({'days':{day(d):{'n':sum(s.values()),'m':1000,'mn':1,'p':3,'s':s,'z':{},'x':{},'h':[0]*24}}},open(PD+'/analytics-days-%d.json'%i,'w'))
o=login('omanik-test-123');c,h,_=req(o,'os/?v=toob');T=csrf(h)
row=lambda h,i:h.split('<li id="t%d">'%i)[1].split('</li>')[0]
check('the page: every pizzeria, nothing is guessed',c==200 and not bad(h) and bal(h) and '<h1>Kes toob</h1>' in h and all('value="%s"'%k in row(h,i) for i in(47,65) for k in 'wbon') and ' checked' not in h and ' style=' not in h.split('<main')[1],c)
k=req(o,'os/?v=kohad&open=47')[1];check('the row of the pizzeria asks to mark it','href="?v=toob#t47">Märgi, kes toob' in k)
check('Pitseeriad: a button with how many are not marked','<a href="?v=toob">Kes toob<small>2 märkimata</small></a>' in k)
check('on Kõik lehed','href="?v=toob"' in req(o,'os/?v=veel')[1])
S=lambda w,jar=None,t=None,**x:L(req(jar or o,'os/',dict({'csrf':t or T,'action':'toob-save','seen[]':[47,65]},**{'w[%d][]'%i:v for i,v in w.items()},**x))[2])
check('saved','ok=1' in S({47:['w','b'],65:['n']}) and D()['47']['w']==['w','b'] and D()['65']['w']==['n'],D())
h=req(o,'os/?v=toob&ok=1')[1];check('ticked after saving',row(h,47).count(' checked')==2 and row(h,65).count(' checked')==1 and 'Salvestatud' in h and bal(h))
k=req(o,'os/?v=kohad&open=47')[1];check('in the rows in words','Toob: Wolt, Bolt' in k and 'Kojuvedu ei ole' in k)
q=S({47:['n','w'],65:['o']});check('a courier and nobody at once is refused, the rest is saved','ok=0&kaks=47' in q and D()['47']['w']==['w','b'] and D()['65']['w']==['o'],(q,D()))
h=req(o,'os/'+q[2:].split('#')[0])[1];check('said at the row','Vali kas kuller' in row(h,47) and 'Vali kas' not in row(h,65))
b=D();S({47:['x','<b>'],65:['o'],99:['w']});check('strange values and another pizzeria are not kept','47' not in D() and '99' not in D() and D()['65']['w']==['o'],D())
W(b);S({47:['o']},t='x');check('no csrf, no change',D()==b)
# the facts next to the choice
W({'47':{'w':['n'],'at':1},'65':{'w':['o'],'at':1}});orders(47,{'k':5,'d':4,'h':0})
h=req(o,'os/?v=toob')[1];check('courier orders came all the same: said','30 päevaga 4 kulleri tellimust' in row(h,47) and 'Kodulehel saab siit kulleriga tellida' in row(h,47),row(h,47)[:500])
req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':'wolt','on':'1','back':'kohad'})
check('Wolt switch on, Wolt not marked: said','Wolt kuller” on sees' in row(req(o,'os/?v=toob')[1],65))
pt=lambda i:req(o,'os/?v=kohad&open=%d'%i)[1].split('id="k%d"'%i)[1].split('id="k%d"'%(65 if i==47 else 47))[0]
check('a switch that is on never hides','name="what" value="wolt"' in pt(65))
req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':'wolt','on':'0','back':'kohad'})
check('off and not carried by Wolt: no switch','name="what" value="wolt"' not in pt(65))
W({});check('not marked: as before','name="what" value="wolt"' in pt(65))
# Tervis, pictures
t=lambda:req(o,'os/?v=tervis')[1];check('Tervis: Bolt while not known','Boltil pole ametlikku' in t())
W({'47':{'w':['w'],'at':1},'65':{'w':['n'],'at':1}});ids=[int(x) for x in re.findall(r'<li id="t(\d+)">',req(o,'os/?v=toob')[1])]
check('Tervis: no Bolt when nobody uses it',sorted(ids)==[47,65] and 'Boltil pole ametlikku' not in t(),ids)
p=req(o,'os/?v=kampaaniad&osa=reklaam&leht=wolt&id=65')[1];check('pictures: not for a pizzeria without Wolt and Bolt','Siit ei too Wolt ega Bolt' in p and not bad(p) and bal(p))
# v21.0.73: the switch is not counted where Wolt does not carry
W({});A=lambda:re.sub('<[^>]+>','',pt(65).split('id="s70')[1].split('</summary>')[0]);n0=int(re.search(r'/ (\d+) lülitit',A()).group(1))
ls=lambda:req(o,'os/?v=pitseeriad&sec=lulitid')[1];li=lambda h:h.split('class="sl202"')[1].split('</ul>')[0]
check('not marked: Wolt is in the lists','Wolt kuller' in li(ls()) and 'Wolt kuller' in req(o,'os/?v=kontroll')[1])
W({'47':{'w':['o'],'at':1},'65':{'w':['n'],'at':1}});h=ls();check('nowhere Wolt: one switch less, not in the lists',int(re.search(r'/ (\d+) lülitit',A()).group(1))==n0-1 and 'Wolt kuller' not in li(h) and h.count('Wolt ei too')==2 and 'Wolt kuller' not in req(o,'os/?v=kontroll')[1] and not bad(h) and bal(h))
req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':'wolt','on':'1','back':'kohad'});h=ls();check('a switch that is on is always shown','Wolt kuller' in li(h) and h.count('Wolt ei too')==1);req(o,'os/',{'csrf':T,'action':'switch','id':'65','what':'wolt','on':'0','back':'kohad'})
u=L(req(o,'os/',{'csrf':T,'action':'a95','what':'new','n':'Test','b':'peetri'})[2]);h=req(o,'os/'+u[2:])[1];check('a new pizzeria: a step of its own','id="s95-toob"' in h and not bad(h),u)
# guests and the kitchen: nothing about a courier where there is none
C='m0123456789';json.dump({'c':{C:65}},open(PD+'/os-laud-v203900.json','w'));json.dump({k:{'ok':1} for k in('kuller','makse','ette')},open(PD+'/os-kkk-v205500.json','w'))
g=lambda u,j=None:req(j if j is not None else {},u)[1]
for l,x in(('et','Kulleriga tellimuse'),('ru','курьер'),('en','courier')):
    a=g('kkk.php?c='+C+'&l='+l);check('guest questions '+l+': no courier here',x not in a and '0,39' in a.replace('0.39','0,39') and not bad(a),a[-600:])
check('guest questions of the brand stay','Kas toote pitsa koju?' in g('kkk.php?b=peetri&l=et'))
j={};_,h,_=req(j,'');req(j,'',{'csrf':csrf(h),'pizzeria_id':'65','password':'right-pass'})
for l,x in(('et','uller'),('ru','урьер'),('en','ourier')):
    a=g('juhend.php?lang='+l,j);check('juhend '+l+': no courier here',not re.search(x+'|KULLER',a.split('<body')[1]) and not bad(a),re.findall('.{60}(?:%s|KULLER).{20}'%x,a)[:3])
check('abi: no step about Wolt','Wolt' not in g('abi.php?lang=et',j) and 'EI SALVESTUNUD' in g('abi.php?lang=et',j))
json.dump({'kuller':{'ok':1},'kukkus':{'ok':1}},open(PD+'/os-raske-v206100.json','w'))
a=g('raske.php',j);check('Raske olukord: no card about the courier','Kuller ei tule' not in a and 'Pitsa kukkus' in a and not bad(a))
orders(65,{'k':5,'d':1,'h':0});check('a courier order came: the texts are back','KULLERIGA' in g('juhend.php?lang=et',j) and 'Kuller ei tule' in g('raske.php',j) and 'Kas toote' in g('kkk.php?c='+C+'&l=et'))
os.remove(PD+'/analytics-days-65.json');W({'65':{'w':['o'],'at':1}})
a=g('raske.php',j);check('own courier: the card stays, without Wolt','Kuller ei tule' in a and 'Wolt' not in a and 'KULLERIGA' in g('juhend.php?lang=et',j))
W({});check('not marked: every text as before','Wolt' in g('abi.php?lang=et',j) and 'Wolti kullerit' in g('raske.php',j))
# Juhataja
W({'47':{'w':['w'],'at':1}});req(o,'os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['47']});m=login('juhataja-mari-1')
h=req(m,'os/?v=toob')[1];check('Juhataja: no page','tb72p' not in h);h=req(m,'os/?v=kohad&open=47')[1];check('Juhataja reads it, no link','Toob: Wolt' in h and 'v=toob' not in h)
b=D();S({47:['n']},jar=m,t=csrf(req(m,'os/?v=punktid')[1]));check('Juhataja can not change it',D()==b)
open(F,'w').write('{"47":{"w":["w"');c,h,_=req(o,'os/?v=toob');check('a damaged file does not stop the page',c==200 and not bad(h) and bal(h))
os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
