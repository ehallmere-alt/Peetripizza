# 21.0.35: the concept «3.0» shows the real hours, KINNI, Ooteaeg and Otsas (owner 29.12). Run after tests/api/setup.sh. The page here is our own small one. Nothing real is contacted.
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
ALL=[{'days':[1,2,3,4,5,6,7],'mode':'range','fromHour':11,'toHour':22}]
def site(closed=False,wait=35,at=None,hours=ALL,t=[5],p=[9]):json.dump({'at':at or int(time.time()),'tried':int(time.time()),'rows':{'47':{'wait':wait,'closed':closed,'hours':hours,'phone':'','toppings':t,'products':p}}},open(PD+'/owner-site-v1847.json','w'))
json.dump({'toppings':{'5':'Peekon','6':'Juust'},'products':{'9':'Vesi 0,5 l','10':'Pepsi </script>'}},open(PD+'/site-catalog-v1842.json','w'))
PAGE='''<!DOCTYPE html><html><head><title>S</title></head><body class="phone"><div id="cb"></div><script>
const S={lang:0,pt:'kolde',night:0,mode:'ise'},X={tom:['homme','завтра','tomorrow'],pre:['a','b','c'],preT:['a','b','c'],till:['Lahti kuni {t}','',''],shut:['suletud','',''],closed:['Ajutiselt kinni','',''],opens:['Kinni, avame homme kell {t}','',''],dDay:['','',''],concept:['K.','K.','K.']};
const P={a:{n:'Margherita',img:'i',t:['Juust']},b:{n:'Mafioso',img:'i',t:['Juust','Peekon']},c:{n:'Uus',img:'i',t:[]},d:{n:'Pool ja pool',hh:1,t:[]}},EX=[['Peekon',1.5],['Juust',1.5]];
const PT={"kolde":{"n":"Kolde","slug":"kolde-selver","w":20,"h":[[1,2],[1,2],[1,2],0,0,[1,2],[1,2]],menu:['a','b','c','d'],out:['a'],groups:{Joogid:[['Vesi 0,5 l','',100],['Pepsi','',200]]}},"xx":{"n":"X","slug":"tundmatu","w":15,"h":[[1,2],[1,2],[1,2],0,0,[1,2],[1,2]],menu:['a'],out:['a'],groups:{},closed:1}};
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
os.makedirs(D,exist_ok=True);F=D+'/sait.html';open(F,'w').write(PAGE)
h,_=req('os/');req('os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
def run(m=None,w=None,js=''):
    h,hd=req('os/?v=sait');assert int(hd['Content-Length'])==len(h.encode()) and not bad(h),h[:300]
    if m is not None:h=re.sub(r'"m":\d+,"w":\d',('"m":%d,"w":%d'%(m,w)),h)
    s='\n'.join(x for x in re.findall(r'<script>(.*?)</script>',h,re.S) if 'os213' not in x)
    r=subprocess.run(['node','-e','const document={fonts:{ready:Promise.resolve()}};Date.now=()=>0;'+s+'\n'+js+';console.log(JSON.stringify({l:lahti(PT.kolde),s:slots(),w:PT.kolde.w,o:PT.kolde.out,g:PT.kolde.groups,c:PT.kolde.closed,pt:S.pt,x:add(),xx:PT.xx,k:X.concept[0],tom:t("tom"),n,f:feat(),pr:prev(),hf:hf(),h:PT.kolde.h}))'],capture_output=True,text=True)
    return json.loads(r.stdout) if r.returncode==0 else {'err':r.stderr}
site();r=run(18*60+5,1)
check('open: until when and the waiting time are of the pizzeria',r.get('l')=='Lahti kuni 22:00' and r['w']==35 and r['s'][0]=='18:45' and r['s'][-1]=='22:00',r)
check('Otsas: the topping takes its pizza, its extra and the drink away; the example goes',r.get('o')==['b'] and r['x']==[1,'ex:Juust'] and r['g']=={'Joogid':[['Pepsi','',200]]},r)
check('a pizzeria OS does not know keeps its example, and it is said',r.get('xx',{}).get('closed')==1 and r['xx']['out']==['a'] and 'osal pitseeriatest näidis' in r['k'],r)
check('what is Otsas is not offered in the wheel, again or as a half',r.get('f')==['a','c'] and r['pr']==[['a','a']] and r['hf']==[['a','c'],['a','c']],r)
check('the week is of the site',r.get('h')==[[11,22]]*7,r)
check('drawn once',r.get('n')==1,r)
r=run(9*60,1);check('in the morning: today',r.get('l')=='Kinni, avame täna kell 11:00' and r['tom']=='täna' and r['s'][0]=='11:30',r)
r=run(22*60+30,1);check('late: tomorrow',r.get('l')=='Kinni, avame homme kell 11:00' and r['tom']=='homme',r)
r=run(21*60+50,1);check('ten minutes before closing there is still one time',r.get('s')==['22:30'],r)
r=run(12*60,1,'S.night=1');check('the switch of the demo works',r.get('l')=='Kinni, avame homme kell 11:00',r)
site(hours=[{'days':[1],'mode':'range','fromHour':10,'toHour':20},{'days':[2,3,4,5,6,7],'mode':'closed'}])
h,_=req('os/?v=sait');d=json.loads(re.search(r'const D=(\{.*?\}),t0=',h).group(1));q=d['p']['peetri/kolde-selver']['d']
check('hours of nine days, yesterday first',len(q)==9 and q.count([600,1200]) in (1,2) and q[(7-d['w'])%7+1]==[600,1200],q)
site(closed=True);r=run(18*60,1);check('KINNI on the site',r.get('c')==1 and r['l']=='Ajutiselt kinni' and r['pt']=='kolde',r)
site(t=[],p=[]);json.dump({'marks':{'pitsa|Margherita':int(time.time())}},open(PD+'/otsas-v19360-47.json','w'));r=run(18*60,1);check('what the kitchen marked, half and half goes with Margherita',r.get('o')==['a','d'],r);os.remove(PD+'/otsas-v19360-47.json')
site(t=[6]);r=run(18*60,1);check('no cheese: the wheel is not empty',r.get('o')==['a','b','d'] and r['f']==['c'],r)
site(p=[10]);h,_=req('os/?v=sait');check('a name can not close the script','pepsi </script>' not in h.lower() and h.count('</script>')==3,h.count('</script>'))
check('the file on the disk is the same',open(F).read()==PAGE)
h,_=req('os/?v=koduleht');check('the card says what is real',not bad(h) and 'tulevad siit OS-ist (1 pitseeriat 2-st, ülejäänud on näidis)' in h,re.findall(r'lv213.*?</p>',h))
json.dump({'at':1,'tried':int(time.time()),'rows':{'47':{'wait':35,'closed':False,'hours':ALL,'toppings':[],'products':[]}}},open(PD+'/owner-site-v1847.json','w'))
r=run(18*60,1);h,_=req('os/?v=koduleht');check('the site is silent: the example, and it is said',r.get('w')==20 and r['k']=='K.' and 'näidisandmeid' in h,r)
open(F,'w').write(PAGE.replace('S.night?1390','S.night?1391'));h,_=req('os/?v=sait');check('another build of the page goes out as it is','OS21' not in h and 'id="os213"' in h and 'OS-iga ta ei ole seotud' in req('os/?v=koduleht')[0])
os.remove(F);os.remove(LOC);os.remove(OWNER)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
