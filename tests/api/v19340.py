# 19.34: Robinsoni OS statistics: Frantsiisitasu, Käive kuude kaupa, Tootegrupid, Lisandid, Partneritele, pitseeria kuuaruanne.
# Local files only, mock site. Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza';PD=WEB+'/private_data'
OWNER=A+'/web/d1/peetri_owner_auth.php'
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*a,**k):return None
op=urllib.request.build_opener(NR)
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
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
    return code,txt
csrf=lambda html:re.search(r'name="csrf" value="([^"]+)"',html).group(1)
for f in glob.glob(tempfile.gettempdir()+'/pp-login-*.json'):os.remove(f)
open(A+'/mode.txt','w').write('ok')
subprocess.run(['php','-r','file_put_contents($argv[1],"<?php return ".var_export(["hash"=>password_hash("omanik-test-123",PASSWORD_DEFAULT)],true).";");',OWNER],check=True)
o={};c,html=req(o,'os/');req(o,'os/',{'csrf':csrf(html),'action':'owner-login','password':'omanik-test-123'})
LOC=A+'/web/d1/peetri_locations.php';open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver'],['id'=>80,'name'=>'Tartu']];")

FJ=PD+'/frantsiis-v19280.json'
c,html=req(o,'os/?v=pitseeriad');t=csrf(html)
req(o,'os/',{'csrf':t,'action':'mgr-add','name':'Mari','password':'juhataja-mari-1','mgr_ids':['65']})
TZ=datetime.timezone(datetime.timedelta(hours=2))
today=datetime.datetime.now(TZ).date()
def day(n,m,p,z,x=None):
    h=[0]*24;h[18]=n
    d={'n':n,'m':m,'mn':n,'p':p,'late':0,'dl':0,'ps':0,'pn':0,'ts':0,'tn':0,'h':h,'s':{'k':n,'d':0,'h':0},'z':z}
    if x:d['x']=x
    return d
# 47: six months back, 10 days each month; 65: this month only. Today: Pepsi, rolls, extras.
def mstart(k):
    y,mo=today.year,today.month-k
    while mo<=0:mo+=12;y-=1
    return datetime.date(y,mo,1)
D47={}
for k in range(6):
    s=mstart(k)
    for i in range(10):
        dd=s+datetime.timedelta(days=i)
        if dd>today:break
        D47[dd.isoformat()]=day(10,30000+k*1000,8,{'Pepperoni':5,'Margherita':3,'Pepsi 0,5 l':4,'Kebabirull':2,'Dipikaste Küüslauk':1})
D47[today.isoformat()]=day(10,25000,8,{'Pepperoni':5,'Margherita':3,'Pepsi 0,5 l':4,'Kebabirull':2,'Dipikaste Küüslauk':1,'Kanapasta':1,'Jäätis':2},{'+ Pepperoni':3,'+ Jalapeno':2,'− Sibul':4})
json.dump({'days':D47},open(PD+'/analytics-days-47.json','w'))
json.dump({'days':{today.isoformat():day(4,12000,4,{'Pepperoni':4,'Pepsi Max 1,5 l':1})}},open(PD+'/analytics-days-65.json','w'))
end=(today+datetime.timedelta(days=300)).isoformat();start=(today-datetime.timedelta(days=400)).isoformat()
json.dump({'lepingud':{'aaaa0001':{'pid':47,'start':start,'end':end,'pay':'5% käibest','note':'','file':'','at':1},
                       'aaaa0002':{'pid':65,'start':start,'end':end,'pay':'300 € kuus','note':'','file':'','at':2}},
           'partnerid':{'bbbb0001':{'title':'Pepsi','what':'Joogid','at':1},'bbbb0002':{'title':'Balbino','what':'Jäätis','at':2},
                        'bbbb0003':{'title':'Pagar','what':'Leib','kw':'','at':3}},
           'koolitus':{},'pakkumised':{}},open(FJ,'w'))
# 1 extras parser (PHP) and the store keeps x
r=subprocess.run(['php','-r','require $argv[1];echo json_encode(pp19320_extras("Põhi: õhuke; Ilma: sibul; Lisandid: 2x pepperoni, jalapeno",2),JSON_UNESCAPED_UNICODE);',WEB+'/auth/os-feed-v1901.php'],capture_output=True,text=True)
check('extras parse',json.loads(r.stdout or '{}')=={'− Sibul':2,'+ Pepperoni':4,'+ Jalapeno':2},r.stdout+r.stderr)
ms=int(time.time()*1000)
r=subprocess.run(['php','-r','require $argv[1];pp1901_analytics_apply(99,[["id"=>"live-'+'a'*24+'","created"=>'+str(ms)+',"m"=>1000,"s"=>"k","p"=>1,"z"=>["Pepperoni"=>1],"x"=>["+ Jalapeno"=>2,"bad"=>1,"− Sibul"=>1]]]);',WEB+'/auth/analytics-store-v1901.php'],capture_output=True,text=True)
dj=json.load(open(PD+'/analytics-days-99.json'))['days'];dx=list(dj.values())[0].get('x',{})
check('store keeps + and − toppings only',dx=={'+ Jalapeno':2,'− Sibul':1},str(dx)+r.stderr)
for f in glob.glob(PD+'/analytics*-99.*'):os.remove(f)
# 2 live-push extras (JS) = PHP
js=open(WEB+'/assets/live-push-v1894.js').read()
fn=js[js.index(' const up='):js.index(' function facts(')]
r=subprocess.run(['node','-e',fn+';const o={};extras("Põhi: õhuke; Ilma: sibul; Lisandid: 2x pepperoni, jalapeno",2,o);console.log(JSON.stringify(o))'],capture_output=True,text=True)
check('JS extras = PHP extras',json.loads(r.stdout or '{}')=={'− Sibul':2,'+ Pepperoni':4,'+ Jalapeno':2},r.stdout+r.stderr)
check('JS keeps under the limit of the server (192 KB)',"encode(JSON.stringify({action:'sync',orders:list})).length>180000" in js)
# 3 Aruanne
c,a=req(o,'os/?v=aruanne&p=kuu')
check('aruanne 200',c==200,c)
check('Frantsiisitasu section',re.search(r'id="tasu320".*Frantsiisitasu',a,re.S),a[:200])
sec=a[a.index('id="tasu320"'):a.index('</section>',a.index('id="tasu320"'))]
k47=sum(v['m'] for d,v in D47.items() if d>=today.replace(day=1).isoformat())
eur=lambda c:'{:,.2f}'.format(c/100).replace(',',' ').replace('.',',')+' €'
check('5% of Kolde turnover',eur(round(k47*5/100)) in sec,(eur(round(k47*5/100)),sec[:600]))
check('fixed 300 € for Kose (one month)','300,00 €' in sec,sec[:600])
check('fee total row','Kokku' in sec)
check('Käive kuude kaupa',re.search(r'id="kuud320".*Käive kuude kaupa',a,re.S))
check('six month columns',a.count('<rect class="b"')+a.count('<rect class="now"')==6,a.count('<rect class="b"'))
check('per pizzeria by month table','Pitseeriad kuude kaupa' in a)
check('no inline style',' style="' not in a[a.index('id="tasu320"'):])
c,a7=req(o,'os/?v=aruanne&p=7')
sec7=a7[a7.index('id="tasu320"'):a7.index('</section>',a7.index('id="tasu320"'))]
check('fixed fee by days for 7 days','70,00 €' in sec7,sec7[:600])
# 4 Tooted
c,tt=req(o,'os/?v=tooted&p=7')
check('tooted 200',c==200,c)
g=tt[tt.index('id="grupid320"'):tt.index('</section>',tt.index('id="grupid320"'))]
check('Tootegrupid after Mida müüdi (19.58)',tt.index('id="muudi60"')<tt.index('id="grupid320"'))
for nm in ['Pitsad','Rullid ja taskud','Pasta','Joogid','Kastmed','Magustoidud']:check('group '+nm,'>'+nm+'<' in g,g[:800])
l=tt[tt.index('id="lisandid320"'):tt.index('</section>',tt.index('id="lisandid320"'))]
check('Lisandid + and −','Pepperoni' in l and 'Jalapeno' in l and 'Sibul' in l and '+ Lisatakse' in l,l[:500])
p=tt[tt.index('id="partner320"'):tt.index('</section>',tt.index('id="partner320"'))]
pep=sum(v['z'].get('Pepsi 0,5 l',0) for d,v in D47.items() if d>=(today-datetime.timedelta(days=6)).isoformat())+1
check('Pepsi sold (default keywords)',re.search(r'<b>Pepsi</b>.*?<b class="q">%d tk</b>'%pep,p,re.S),p[:800])
check('Balbino ice cream',re.search(r'<b>Balbiino</b>.*?<b class="q">2 tk</b>',p,re.S),p[:800])
check('partner without keywords not shown','Pagar' not in p)
# 5 own keywords
c,pf=req(o,'os/?v=fr&s=partnerid&id=bbbb0003&muuda=1')
check('keyword field in form','name="kw"' in pf,pf[:300])
req(o,'os/',{'csrf':csrf(pf),'action':'fr-save','s':'partnerid','id':'bbbb0003','title':'Pagar','what':'Leib','kw':'margherita'})
c,tt=req(o,'os/?v=tooted&p=7');p=tt[tt.index('id="partner320"'):tt.index('</section>',tt.index('id="partner320"'))]
check('own keywords count',re.search(r'<b>Pagar</b>.*?<b class="q">\d+ tk</b>',p,re.S),p[:900])
# 6 kuu aruanne
c,k=req(o,'os/?v=kuu')
check('kuu: the fee is a column of «Pitseeriad» (v21.0.89)','<h3>Frantsiisitasu</h3>' not in k and '<th>Frantsiisitasu</th>' in k and 'Robinsoni Restoranid' in k)
check('kuu: pizzeria picker','class="pick320"' in k and '?v=kuu&amp;m=' in k)
c,k=req(o,'os/?v=kuu&id=47')
check('kuu one: title',re.search(r'<h2>Kolde Selver</h2><p>Pitseeria kuuaruanne',k),k[:300])
check('kuu one: the fee; no hours known, no dashes (v21.0.77)','<h3>Frantsiisitasu</h3>' in k and 'Tellimusi tunnis' not in k and '5%' in k)
check('kuu one: no other pizzerias','<h3>Pitseeriad</h3>' not in k and '>Kose<' not in k[k.index('<article'):])
check('kuu one: month links keep id','&amp;id=47' in k)
check('kuu one: no Excel','class="xlbtn81"' not in k)
c,lc=req(o,'os/?v=fr&s=lepingud&id=aaaa0001')
check('contract → kuuaruanne link','?v=kuu&amp;id=47' in lc)
# 7 Juhataja: no fee, own pizzeria only
m={};c,html=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-mari-1'})
c,ma=req(m,'os/?v=aruanne&p=kuu')
check('mgr: aruanne 200',c==200,c)
check('mgr: no fee','Frantsiisitasu' not in ma)
c,mk=req(m,'os/?v=kuu&id=47')
check('mgr: cannot open other pizzeria','Kolde Selver' not in mk,mk[:300])

# 8 examples: own drawings and fuller texts (owner 17.12 «Добавь фото в франшизу и побольше текста»)
json.dump({'koolitus':{},'lepingud':{},'partnerid':{},'pakkumised':{}},open(FJ,'w'))
c,h=req(o,'os/?v=frantsiis');req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-add'})
J=json.load(open(FJ))
kl=[r for r in J['koolitus'].values() if r.get('demo')]
check('six lessons',len(kl)==6,len(kl))
check('every lesson has a photo',all(r.get('photo') for r in kl),[r.get('photo') for r in kl])
check('lessons are detailed',all(len(r['text'])>300 for r in kl),[len(r['text']) for r in kl])
of=[r for r in J['pakkumised'].values() if r.get('demo')]
check('offers have photos',len(of)==3 and all(r.get('photo') for r in of))
files=glob.glob(PD+'/frantsiis-v19280/*.jpg')
check('photo files written',len(files)==9,len(files))
RJ=json.load(open(PD+'/recipes-v19250.json'))
rr=[r for r in (RJ.get('list') or {}).values() if isinstance(r,dict) and r.get('demo')]
check('recipes have photos',len(rr)==3 and all(r.get('photo') for r in rr),str(rr)[:300])
lid=[k for k,r in J['koolitus'].items() if r.get('demo')][0]
c,lh=req(o,'os/?v=fr&s=koolitus&id='+lid)
m2=re.search(r'src="\?v=fr-file&amp;s=koolitus&amp;id=%s&amp;k=photo&amp;h=([0-9a-f]+)"'%lid,lh)
check('lesson page shows the photo',m2,lh[:300])
if m2:
    rq=urllib.request.Request(BASE+'os/?v=fr-file&s=koolitus&id=%s&k=photo&h=%s'%(lid,m2.group(1)),headers={'Cookie':o['c']})
    rs=op.open(rq);check('photo is served as JPEG',rs.status==200 and rs.read(3)==b'\xff\xd8\xff',rs.status)
c,h=req(o,'os/?v=frantsiis');req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-del','sure':'1'})
check('remove examples deletes photos',not glob.glob(PD+'/frantsiis-v19280/*.jpg'),glob.glob(PD+'/frantsiis-v19280/*'))

# 9 v19.36 «Улучшим»: fee list, chart deltas, Pildista
import struct,zlib
def mreq(jar,path,fields,files):
    b='----pp'+str(time.time()).replace('.','');body=b''
    for k,v in fields:body+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(b,k,v)).encode()
    for k,(fn,data,ct) in files.items():body+=('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\nContent-Type: %s\r\n\r\n'%(b,k,fn,ct)).encode()+data+b'\r\n'
    body+=('--%s--\r\n'%b).encode()
    r=urllib.request.Request(BASE+path,data=body,method='POST',headers={'Cookie':jar['c'],'Content-Type':'multipart/form-data; boundary='+b})
    try:resp=op.open(r);return resp.status,resp.headers.get('Location','')
    except urllib.error.HTTPError as e:return e.code,e.headers.get('Location','')
def png(w=40,h=30):
    raw=b''.join(b'\x00'+bytes([200,60,40])*w for _ in range(h))
    ch=lambda t,d:struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d)&0xffffffff)
    return b'\x89PNG\r\n\x1a\n'+ch(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))+ch(b'IDAT',zlib.compress(raw))+ch(b'IEND',b'')
json.dump({'lepingud':{'aaaa0001':{'pid':47,'start':start,'end':end,'pay':'5% käibest','note':'','file':'','at':1},
                       'aaaa0002':{'pid':65,'start':start,'end':end,'pay':'5% käibest','note':'','file':'','at':2},
                       'aaaa0003':{'pid':80,'start':start,'end':end,'pay':'5% käibest','note':'','file':'','at':3}},
           'partnerid':{},'koolitus':{},'pakkumised':{}},open(FJ,'w'))
c,a=req(o,'os/?v=aruanne&p=kuu');sec=a[a.index('id="tasu320"'):a.index('</section>',a.index('id="tasu320"'))]
check('fee: one line per pizzeria','<ul class="fee360">' in sec and sec.count('<li>')==2,sec[:500])
check('fee: «Kokku» line with the sum',re.search(r'<li class="tot">.*Kokku.*<b class="s">[\d ]+,\d\d €</b>',sec,re.S),sec[-500:])
check('fee: pizzeria without turnover in one line','Käivet pole: Tartu' in sec,sec[-300:])
check('chart: ▲▼ under months and «kuni» on this month',re.search(r'<text class="d (up|dn|eq)"',a) and re.search(r'<text class="k"[^>]*>kuni %d\.%d<'%(today.day,today.month),a),'')
check('chart: narrow columns in real pixels',re.search(r'<svg class="mon320" width="\d+" height="214"',a) and 'width="36"' in a)
# Pildista
c,h=req(o,'os/?v=frantsiis');req(o,'os/',{'csrf':csrf(h),'action':'fr-demo-add'})
RJ=json.load(open(PD+'/recipes-v19250.json'))['list'];rid=[k for k,r in RJ.items() if r.get('demo')][0];old=RJ[rid]['photo']
c,rp=req(o,'os/?v=retsept&r='+rid)
check('recipe: «Pildista» button with the camera','value="rc-photo"' in rp and 'capture="environment"' in rp and 'data-pp19360-snap' in rp)
check('recipe: example photo says «asenda oma fotoga»','asenda oma fotoga' in rp)
c,l=mreq(o,'os/',[('csrf',csrf(rp)),('action','rc-photo'),('r',rid)],{'photo':('foto.png',png(),'image/png')})
R2=json.load(open(PD+'/recipes-v19250.json'))['list'][rid]
check('recipe: photo saved at once, «Näidis» off',c==303 and 'muuda' not in l and R2['photo'] and R2['photo']!=old and not R2.get('demo'),(c,l,R2.get('photo'),old))
c,rp=req(o,'os/?v=retsept&r='+rid);check('recipe: no hint after own photo','asenda oma fotoga' not in rp)
c,l=mreq(o,'os/',[('csrf',csrf(rp)),('action','rc-photo'),('r',rid)],{'photo':('x.txt',b'not an image','text/plain')})
check('recipe: not a picture → edit form with error','err=rcphoto' in l,l)
J=json.load(open(FJ));lid=[k for k,r in J['koolitus'].items() if r.get('demo')][0];oldp=J['koolitus'][lid]['photo']
c,lp=req(o,'os/?v=fr&s=koolitus&id='+lid)
check('lesson: «Pildista» button','value="fr-photo"' in lp)
c,l=mreq(o,'os/',[('csrf',csrf(lp)),('action','fr-photo'),('s','koolitus'),('id',lid)],{'photo':('foto.png',png(60,40),'image/png')})
L2=json.load(open(FJ))['koolitus'][lid]
check('lesson: photo saved, «Näidis» off',c==303 and 'muuda' not in l and L2['photo']!=oldp and not L2.get('demo'),(c,l))
c,l=mreq(o,'os/',[('csrf',csrf(lp)),('action','fr-photo'),('s','lepingud'),('id',lid)],{'photo':('foto.png',png(),'image/png')})
check('contract has no photo → refused','err=frfile' in l,l)
c,l=mreq(o,'os/',[('csrf','bad'),('action','rc-photo'),('r',rid)],{'photo':('foto.png',png(),'image/png')})
check('wrong csrf → nothing',json.load(open(PD+'/recipes-v19250.json'))['list'][rid]['photo']==R2['photo'])
m={};c,html=req(m,'os/');req(m,'os/',{'csrf':csrf(html),'action':'owner-login','password':'juhataja-mari-1'})
c,mp=req(m,'os/?v=retsept&r='+rid);check('Juhataja: no «Pildista»','rc-photo' not in mp)
c,l=mreq(m,'os/',[('csrf',csrf(mp) if 'name="csrf"' in mp else 'x'),('action','rc-photo'),('r',rid)],{'photo':('foto.png',png(),'image/png')})
check('Juhataja cannot upload',json.load(open(PD+'/recipes-v19250.json'))['list'][rid]['photo']==R2['photo'])
js=open(WEB+'/assets/os-photo-v19360.js').read()
check('JS sends the form after making the picture smaller','form.submit()' in js and "toBlob" in js)
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
