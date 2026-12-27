# 20.45: the owner's photos (126), prints with an old price (125), door sign and seal (128, 132), pictures for Facebook, Google, Wolt and Bolt (121, 122). Local files only.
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
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
F=PD+'/os-fotod-v204500.json';H43=PD+'/os-hinnad-v204500.json';SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
def menu(**c):
    P=[{'n':x,'c':c.get(x,700),'t':['Juust'],'l':[],'hh':False,'free':0} for x in['Margherita','Mafioso','Bolognese','<b>Bad</b>'] if c.get(x)!=0]
    json.dump({'at':n,'d':{'pizzas':P,'groups':[{'n':'Pastad','items':[{'n':'Bolognese','c':990,'t':'','off':0}]},{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0},{'n':'Saku Originaal õlu','c':350,'t':'','off':0}]}],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'))
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'));menu()
json.dump({'at':n,'hours':[{'days':[1,2,3,4,5],'mode':'range','fromHour':10,'toHour':22},{'days':[6],'mode':'range','fromHour':11,'toHour':21},{'days':[7],'mode':'closed'}]},open(PD+'/site-hours-v19320-47.json','w'))
J=lambda t:json.loads(t)
def upload(jar,name,data,tok):
    B='x43x';b=b''
    for k,v in{'action':'ft-fail','csrf':tok,'n':name}.items():b+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(B,k,v)).encode()
    b+=('--%s\r\nContent-Disposition: form-data; name="f"; filename="a.jpg"\r\nContent-Type: image/jpeg\r\n\r\n'%B).encode()+data+('\r\n--%s--\r\n'%B).encode()
    r=urllib.request.Request(BASE+'os/',data=b,method='POST',headers={'Cookie':jar.get('c',''),'Content-Type':'multipart/form-data; boundary='+B})
    return op.open(r).read().decode()
def raw(jar,path):
    r=urllib.request.Request(BASE+path,headers={'Cookie':jar.get('c','')})
    try:x=op.open(r);return x.status,x.read(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
tmp=tempfile.mkdtemp();subprocess.run(['php','-r','$i=imagecreatetruecolor(1600,1200);imagefilledellipse($i,800,600,900,900,0xCC8833);imagejpeg($i,$argv[1]);',tmp+'/a.jpg'],check=True)
pic=open(tmp+'/a.jpg','rb').read();pic=pic[:2]+b'\xff\xe1\x00\x16Exif\x00\x00GPSSECRET1234'+pic[2:]
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q:req(o,'os/?'+q)[1];R='v=kampaaniad&osa=reklaam';clean=lambda h:not bad(h) and ' style="' not in h.split('<main')[1]
h=page(R+'&leht=fotod');T=csrf(h);check('folder: empty at first, no errors, no inline style',clean(h) and 'Kaust on tühi' in h and 'id="up43"' in h)
check('no photo: the form of an ad only points to the folder','name="foto"' not in page(R) and 'leht=fotod' in page(R))
check('without a login nothing is taken',not J('{}') and 'done' not in upload({},'x',pic,T) and not os.path.exists(F))
check('an old page is told so','Laadi see uuesti' in upload(o,'x',pic,'zz'));check('a text is not a photo','Sobib JPG' in upload(o,'x',b'<?php echo 1;',T) and not os.path.exists(F))
r=J(upload(o,'<i>Meie</i> pitsa.jpg',pic,T));f=r.get('done','');f2=J(upload(o,'Teine.jpg',pic,T)).get('done','');check('photo is in the folder',re.fullmatch(r'[a-f][a-f0-9]{11}',f) and len(json.load(open(F))['f'])==2,r)
b=open(PD+'/fotod-v204500/'+f+'.jpg','rb').read();check('place and camera are taken off, a small copy is made',b'GPSSECRET' not in b and os.path.getsize(PD+'/fotod-v204500/'+f+'-s.jpg')<len(b))
c,x,hd=raw(o,'os/?v=ft-img&f='+f);check('shown to the owner only',c==200 and hd['Content-Type']=='image/jpeg' and x==b and raw({},'os/?v=ft-img&f='+f)[2]['Content-Type']!='image/jpeg')
check('address cannot leave the folder',raw(o,'os/?v=ft-img&f=../os-fotod-v204500')[0]==404 and raw(o,'os/?v=ft-img&f[]=x')[0]==404)
def post(**k):return req(o,'os/',dict({'csrf':T},**k))[2].get('Location','')
post(action='ft-save',f=f,n='Meie Mafioso',z='peetri|Mafioso');h=page(R+'&leht=fotod');check('name and pizza are saved, names escaped','Meie Mafioso' in h and 'foto='+f+'&amp;br=peetri&amp;p=Mafioso' in h and '<i>Meie' not in h)
post(action='ft-save',f=f,n='',z='peetri|Olematu');x=json.load(open(F))['f'][f];check('an unknown pizza is not kept, the name stays',x['z']=='' and x['n']=='Meie Mafioso',x);post(action='ft-save',f=f,n='Meie Mafioso',z='peetri|Mafioso')
# an ad with the photo, on a screen
h=page(R+'&br=peetri&p=Mafioso&foto='+f);check('ad: the photo is chosen','value="'+f+'" checked' in h and clean(h) and 'data-f37="stend"' in h)
post(action='r37',what='save',br='peetri',**{'p[]':'Mafioso'},t='Oma pilt',foto=f,date=(datetime.date.today()+datetime.timedelta(3)).isoformat());A37=json.load(open(PD+'/os-reklaam-v203700.json'))['r'];aid=list(A37)[0];check('ad keeps the photo',A37[aid]['o'].get('foto')==f,A37)
page('v=ekraanid');E=PD+'/os-ekraanid-v203800.json';kid=list(json.load(open(E))['k'])[0];code=json.load(open(E))['k'][kid]['c']
post(action='ek-save',what='add',k=kid,t='reklaam',x=aid);u='tv.php?c='+code+'&f=';L=J(raw({},'tv.php?j=1&id=47&c='+code)[1])['l'];a=[x['r'] for x in L if x.get('r')]
check('screen: the photo by the code of the screen',a and a[0]['foto']==u+f and raw({},u+f)[1]==b,a);check('screen: no other photo, no wrong code',raw({},u+f2)[0]==404 and raw({},'tv.php?c=e0123456789abcdef&f='+f)[0]==404)
check('screen: a photo of the folder as a part','ok38=add' in post(action='ek-save',what='add',k=kid,t='fail',f=f2) and 'ok38=fail' in post(action='ek-save',what='add',k=kid,t='fail',f='abcdefabcdef'));m=list(json.load(open(E))['m'].values());check('screen: it is a copy',len(m)==1 and m[0]['n'].startswith('Teine'),m)
# recipe
rid=re.search(r'r=([a-f0-9]{8})',post(action='rc-add',name='Proov'));rid=rid.group(1) if rid else '';h=page('v=retsept&muuda=1&r='+rid);check('recipe: the folder is offered','name="foto43"' in h and clean(h),h[-300:])
post(action='rc-save',r=rid,name='Proov',brand='koik',foto43=f);check('recipe has the photo','v=rc-img&amp;r='+rid in page('v=retsept&r='+rid))
# Wolt, Bolt, covers
h=page(R+'&leht=wolt&id=47');check('Wolt: own photo first, then ours; no beer; escaped',clean(h) and 'v=ft-img&amp;f='+f in h and 'reklaam-v203700/peetri-emnovbxos5xb06t1eeyp.webp' in h and 'Originaal' not in h and '&lt;b&gt;Bad' in h and '<b><b>Bad' not in h)
h=page(R+'&leht=profiil&id=47');d=json.loads(re.search(r'data-c43="([^"]+)"',h).group(1).replace('&quot;','"').replace('&amp;','&').replace('&#039;',"'"));check('covers: hours of the site, closed Sunday, three pizzas',clean(h) and d['h']==[['E–R','10:00–22:00'],['L','11:00–21:00'],['P','']] and len(d['pics'])==3 and d['brand']=='peetri',d['h'])
check('covers: words, pizzas and photo can be changed (20.93)',all(x in h for x in['data-t93="n"','data-t93="a"','data-t93="h"','data-sl93="2"','data-pz93="Mafioso"','data-ft93="'+f+'"','id="up93"']) and d['id']==47 and d['csrf']==T and 'Meie Mafioso' in h)
check('a pizzeria without hours: no picture of hours','ajad43' not in page(R+'&leht=profiil&id=65') and 'data-t93="h"' not in page(R+'&leht=profiil&id=65'))
# prints
S='v=trykised&osa=';h=page(S+'silt&silt=koogis&kell=14:30');check('door sign: three languages and the time',clean(h) and all(x in h for x in['Köök avaneb kell','Кухня откроется в','Kitchen opens at','<strong>14:30</strong>']))
h=page(S+'silt&silt=<x>&kell=99:99');check('door sign: bad values give the first sign with a line to write on','Kohe tagasi</h2>' in h and 'ln43' in h and '99:99' not in h);h=page(S+'silt&silt=suletud&paev=2027-01-02&kell=10:00');check('door sign: closed today, when we open','Täna suletud' in h and '2.01 10:00' in h)
h=page(S+'pitser');check('seal: 24 labels',clean(h) and h.count('class="pt43"')==24 and 'Suletud köögis' in h)
h=page(S+'menuu');check('every print has a file for a print shop',all('id="tk43"' in page(S+x) for x in['menuu','voldik','boonus','laud','ajad','varvi','kleebis']) and 'tab=stend' in h and 'vana43' not in h)
# old prices
note=lambda jar,**k:req(jar,'os/',dict({'csrf':T,'action':'hd-note'},**k))[1]
check('a print is remembered only with a login and our key','ok' not in note({},osa='menuu',id=47)[:20] and not J(note(o,osa='menuu',id=47,csrf='zz'))['ok'] and not os.path.exists(H43))
check('menu is remembered',J(note(o,osa='menuu',id=47,lisa='1'))['ok']);x=json.load(open(H43))['menuu47']['p'];check('the pizza Bolognese is not mixed up with the pasta, no beer',x['Bolognese']==700 and x['Pepsi']==250 and not [k for k in x if 'Originaal' in k],x)
check('unknown pizzeria and kind are refused',not J(note(o,osa='menuu',id=999))['ok'] and not J(note(o,osa='laud',id=47))['ok']);check('poster is remembered',J(note(o,osa='plakat',id=0,br='peetri',t='<b>Kuu</b>',**{'pz[]':['Mafioso']}))['ok'])
h=page(S+'menuu');check('same prices: all right, no number on the tab','Trükitud hinnad on korras <small>2' in h and 'n43' not in h and clean(h))
menu(Mafioso=750,Margherita=0);h=page(S+'menuu');check('a price changed, a pizza is gone',clean(h) and 'Mafioso: trükitud 7,00 €, kodulehel <b>7,50 €</b>' in h and 'Margherita: trükitud 7,00 €, kodulehel seda enam pole' in h and '2 hinda muutus' in h and 'n43" title="Vana hinnaga trükised">2<' in h,re.findall('n43.{60}',h));check('names are escaped','Kuu' in h.split('id="vana43"')[1] and '<b>Kuu' not in h,re.findall('Plakat.{40}',h))
check('a poster speaks of the site, not of the price on it','Mafioso: kodulehel oli 7,00 €, nüüd <b>7,50 €</b>' in h);check('the number is on Reklaam too','>2</em>' in page(R));note(o,osa='menuu',id=47,lisa='1');h=page(S+'menuu');check('printed again: only the poster is left','n43" title="Vana hinnaga trükised">1<' in h)
post(action='hd-del',k=[k for k in json.load(open(H43)) if k[0]=='p'][0]);check('taken off the wall','n43' not in page(S+'menuu'))
h=page('v=seaded');post(action='ft-save',what='del',f=f);check('delete asks first',f in json.load(open(F))['f']);post(action='ft-save',what='del',f=f,sure=1);check('deleted with both files',f not in json.load(open(F))['f'] and not glob.glob(PD+'/fotod-v204500/'+f+'*'))
h=page(R+'&r='+aid);check('an ad without its photo shows the pizza again',clean(h) and 'Oma pilt' in h and raw({},u+f)[0]==404)
sent=[x for x in open(A+'/seen.log').read().split('\n') if x] if os.path.exists(A+'/seen.log') else [];check('nothing is written to the sites',not [x for x in sent if re.match(r'(POST|PUT|DELETE)',x)],sent[:3])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
