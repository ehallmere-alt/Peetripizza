# 21.0.36: the front page of the concept «3.0»: campaign, first pizza, notice (owner 30.12). Run after tests/api/setup.sh. The page here is our own small one. Nothing real is contacted.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__));WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data';D=PD+'/sait-v213400'
OWNER=A+'/web/d1/peetri_owner_auth.php';LOC=A+'/web/d1/peetri_locations.php';res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:600]))
jar={}
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
def req(path,data=None):
    try:x=op.open(urllib.request.Request(BASE+path,data=urllib.parse.urlencode(data).encode() if data else None,headers={'Cookie':jar['c']} if jar.get('c') else {}));txt=x.read().decode();hd=x.headers
    except urllib.error.HTTPError as e:txt=e.read().decode();hd=e.headers
    for v in hd.get_all('Set-Cookie') or []:
        m=re.match(r'(PEETRI_OS=[^;]*)',v)
        if m:jar['c']=m.group(1)
    return txt,hd
csrf=lambda x:re.search(r'name="csrf" value="([^"]+)"',x).group(1)
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
PAGE='''<!DOCTYPE html><html><head><title>S</title></head><body class="phone"><div id="cb"></div><script>
const S={lang:0,pt:'kolde',night:0,mode:'ise'},X={tom:['homme','завтра','tomorrow'],pre:['a','b','c'],preT:['a','b','c'],till:['Lahti kuni {t}','',''],shut:['suletud','',''],closed:['Ajutiselt kinni','',''],opens:['Kinni, avame homme kell {t}','',''],dDay:['','',''],concept:['K.','K.','K.']};
const P={"kolde-1":{"n":"Margherita","t":["Juust"],"img":"i"},"kolde-2":{"n":"Mafioso","c":650,"t":["Juust","Peekon"],"img":"i","b":[650,1050,1950]},"kolde-3":{"n":"Uus","t":[],"img":null},"pappa-1":{"n":"La Fresca","t":[],"img":"i"},d:{n:'Pool ja pool',hh:1,t:[]}},EX=[['Peekon',1.5],['Juust',1.5]];
const PT={"kolde":{"n":"Kolde","a":"Sõle","combos":[{"n":"Top","c":4900,"was":5030}],"slug":"kolde-selver","w":20,"h":[[1,2],[1,2],[1,2],0,0,[1,2],[1,2]],menu:['kolde-1','kolde-2','kolde-3'],out:['a'],groups:{Joogid:[['Vesi 0,5 l','',100],['Pepsi','',200]]}},"xx":{"n":"X","a":"Y","slug":"tundmatu","w":15,"h":[[1,2],[1,2],[1,2],0,0,[1,2],[1,2]],menu:['a'],out:['a'],groups:{},closed:1}};
const t=(k,o={})=>{let s=X[k][S.lang];for(const a in o)s=s.replaceAll('{'+a+'}',o[a]);return s};
const pt=()=>PT[S.pt],wait=()=>pt().w,nearest=()=>Object.keys(PT).find(i=>!PT[i].closed);
const DAY=1,hm=m=>String(Math.floor(m/60)%24).padStart(2,'0')+':'+String(m%60).padStart(2,'0'),NOW=()=>S.night?1390:1085;
const shutNow=p=>{const h=p.h[DAY];return !h||NOW()>=h[1]*60||NOW()<h[0]*60};
const lahti=p=>shutNow(p)?t('shut'):t('till',{t:hm(p.h[DAY][1]*60)});
const slots=()=>{const p=pt(),n=shutNow(p),h=p.h[DAY+(n?1:0)];if(!h)return [];let x=n?h[0]*60+30:Math.ceil((NOW()+wait()+5)/15)*15,o=[];for(;x<=h[1]*60&&o.length<60;x+=15)o.push(hm(x));return o};
const add=()=>{const p={},fr=0,XX=fr||p.hh?[]:EX;return [XX.length,`${EX.map(([k])=>b('ex:'+k)).join()}`]},b=x=>x;
const IMG={i:1},STAR={kolde:['Margherita','Mafioso','Uus']};
const feat=()=>(STAR[S.pt]||STAR.kolde).map(n=>pt().menu.find(i=>P[i].n==n)).filter(i=>i&&IMG[P[i].img]);
const head=()=>'',note=()=>'',menu=()=>`${head(1)}${note()}<section class="show"`;
const prev=()=>['a','b'].map(s=>[s,s]).filter(x=>x[0]);
const hf=()=>{const m=pt().menu.filter(i=>!P[i].hh);const o={},opts=pt().menu.filter(i=>!P[i].hh);return [m,opts]};
const sz=(p,s)=>s,eur=n=>n.toFixed(2);
const base=(p,s)=>{s=sz(p,s);return (p.b?p.b[s]:0)/100};
const price=o=>Math.max(...o.h.map(i=>base(P[i],o.s)));
const item=p=>`<span class="pr">${eur(base(p,S.size))} <small>`;
let n=0;function draw(){n++}
draw();document.fonts.ready.then(()=>{});
</script></body></html>'''

def site(t=[]):json.dump({'at':int(time.time()),'tried':int(time.time()),'rows':{'47':{'wait':35,'closed':False,'hours':[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':11,'toHour':22}],'phone':'','toppings':t,'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
json.dump({'toppings':{'5':'Peekon'},'products':{}},open(PD+'/site-catalog-v1842.json','w'))
os.makedirs(D,exist_ok=True);F=D+'/sait.html';open(F,'w').write(PAGE);site()
day=lambda n:time.strftime('%Y-%m-%d',time.gmtime(time.time()+n*86400))
def kamp(**x):
    k={'t':'Reede </script> pitsa','d':'x','p':'8,90 €','was':'10,90 €','from':day(-2),'to':day(5),'ids':[47],'pic':'','cost':0,'task':'','at':1,'rc':'abcdef12:1'};k.update(x);return k
def kset(d):json.dump({'k':d},open(PD+'/os-kampaaniad-v19950.json','w'))
h,_=req('os/');req('os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def run(js=''):
    h,hd=req('os/?v=sait');assert not bad(h) and h.count('</script>')==3,h[:300]
    s='\n'.join(x for x in re.findall(r'<script>(.*?)</script>',h,re.S) if 'os213' not in x)
    r=subprocess.run(['node','-e','const document={fonts:{ready:Promise.resolve()}};'+s+'\n'+js+';console.log(JSON.stringify({m:menu(),f:feat(),i:[0,1,2].map(z=>{S.size=z;return item(P["kolde-2"])}),hf:price({h:["kolde-2"],s:1}),b:P["kolde-2"].b,g:PT.kolde.groups.Joogid,c:PT.kolde.combos,k:X.concept[0]}))'],capture_output=True,text=True)
    return json.loads(r.stdout) if r.returncode==0 else {'err':r.stderr[-400:],'m':'','f':[]}
kset({});r=run();check('nothing chosen: the page is as it was',r['m']=='<section class="show"' and r['f']==['kolde-1','kolde-2'],r)
kset({'aaaaaaa1':kamp()});r=run();check('a campaign that runs shows by itself, safely',r['m'].startswith('<div class="os-tp n1"><div class="os-bn">') and '8,90 €' in r['m'] and '<s>10,90 €</s>' in r['m'] and '</script>' not in r['m'],r)
kset({'aaaaaaa1':kamp(dr=1),'aaaaaaa2':kamp(**{'from':day(3)}),'aaaaaaa3':kamp(ids=[65]),'aaaaaaa4':kamp(**{'from':day(-9),'to':day(-3)})});check('not a draft, a later one, an old one or one of another pizzeria','os-tp' not in run()['m'])
h,_=req('os/?v=koduleht');T=csrf(h);sel=re.search(r'name="k_peetri">(.*?)</select>',h,re.S).group(1)
check('the form: campaigns that run or will run, pizzas with a photo',not bad(h) and 'aaaaaaa2' in sel and 'aaaaaaa3' in sel and 'aaaaaaa1' not in sel and 'aaaaaaa4' not in sel and '<option value="Mafioso">' in h and '<option value="La Fresca">' in h and '<option value="Uus">' not in h,sel)
kset({'aaaaaaa1':kamp(t='Uuem',at=9),'aaaaaaa2':kamp(t='Valitud')})
P={'csrf':T,'action':'sait-valik','k_peetri':'aaaaaaa2','hp_peetri':'Mafioso','tet_peetri':'Oleme <b>avatud</b> & ootame','tru_peetri':'Мы открыты','ten_peetri':'','to_peetri':day(1),'k_pappa':'','hp_pappa':'Mafioso'}
req('os/',dict(P,csrf='x'));check('old csrf: nothing',not os.path.exists(PD+'/os-sait30-v213600.json'))
req('os/',P);j=json.load(open(PD+'/os-sait30-v213600.json'));check('saved, a pizza of the other brand is not taken',j['peetri']['hp']=='Mafioso' and j['pappa']['hp']=='' and '<' not in j['peetri']['tx'][0],j)
r=run();check('the chosen campaign, the notice and the first pizza',r['f']==['kolde-2','kolde-1'] and 'Valitud' in r['m'] and 'Uuem' not in r['m'] and 'n2' in r['m'] and '&#38; ootame' in r['m'],r)
check('the notice in Russian, English falls back','Мы открыты' in run('S.lang=1')['m'] and 'ootame' in run('S.lang=2')['m'])
h,_=req('os/?v=koduleht');check('the form remembers','value="Mafioso" selected' in h and 'value="aaaaaaa2" selected' in h and 'Мы открыты' in h)
site([5]);r=run();check('the first pizza is Otsas: the page opens with another one',r['f']==['kolde-1'],r);site()
req('os/',dict(P,to_peetri=day(-1)));check('after its last day the notice is gone','os-tx' not in run()['m'])
req('os/',dict(P,k_peetri='',tet_peetri=''));check('switched off','os-tp' not in run()['m'])
json.dump({'at':1,'tried':int(time.time()),'rows':{}},open(PD+'/owner-site-v1847.json','w'));req('os/',P);check('the choice does not need the site to answer','Valitud' in run()['m'])
def menu(at):os.makedirs(PD+'/site-menu-v19880',exist_ok=True);json.dump({'at':int(at),'d':{'pizzas':[{'n':'Mafioso','c':700,'t':[]},{'n':'Margherita','c':None,'t':[]},{'n':'Talvine','c':900,'t':[]}],'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':220}]}],'combos':[{'n':'Top','c':4500,'was':5100,'t':[]}]}},open(PD+'/site-menu-v19880/peetri-m-kolde-selver.json','w'))
def rec():json.dump({'list':{'abcdef12':{'name':'Mafioso','brand':'peetri','rows':[]}}},open(PD+'/recipes-v19250.json','w'))
rec();site();req('os/',dict(P,k_peetri='auto'));kset({'aaaaaaa1':kamp()});r=run()
check('the campaign pizza costs what the campaign says, in its size only, not as a half',r['i']==['<span class="pr">6.50 <small>','<span class="pr">8.90 <s class="os-was">10.50</s> <small>','<span class="pr">19.50 <small>'] and r['hf']==10.5 and 'data-a="open:kolde-2"' in r['m'],r)
kset({'aaaaaaa1':kamp(rc='abcdef12:3')});a=run()['i'][1];kset({'aaaaaaa1':kamp(p='2 ühe hinnaga')});b=run()['i'][1];kset({'aaaaaaa1':kamp(h1='00:00',h2='00:01')});c=run('OS21.now')['i'][1]
check('thick base, words for a price or other hours: the usual price',a==b==c=='<span class="pr">10.50 <small>',[a,b,c])
kset({'aaaaaaa1':kamp(rc='',tn='Mafioso')});r=run();check('only the name of the product: opens it, the price stays','open:kolde-2' in r['m'] and '10.50' in r['i'][1],r)
menu(time.time()-3600);r=run();check('prices of the site: every size moves by the same sum',r['b']==[700,1100,2000] and r['g']==[['Vesi 0,5 l','',100],['Pepsi','',220]] and r['c'][0]['c']==4500 and r['c'][0]['was']==5100,r)
h,_=req('os/?v=koduleht');check('a pizza the concept does not have is said',not bad(h) and 'veel ei ole: Talvine.' in h,re.findall('nw213.*?</p>',h))
menu(time.time()-8*86400);r=run();check('an old copy is not used',r['b']==[650,1050,1950] and 'Talvine' not in req('os/?v=koduleht')[0],r)
req('os/',{'csrf':T,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['47']});jar={}
h,_=req('os/');req('os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-mari-1'});h,_=req('os/');a=open(PD+'/os-sait30-v213600.json').read();req('os/',dict(P,csrf=csrf(h),hp_peetri='Margherita'));check('Juhataja changes nothing',open(PD+'/os-sait30-v213600.json').read()==a)
os.remove(F);os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
