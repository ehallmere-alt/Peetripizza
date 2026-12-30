# 20.38: Robinsoni OS → Ekraanid and tv.php, the page a pizzeria screen keeps open (97, 98). Local files only.
# Run after tests/api/setup.sh.
import urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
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
    r=subprocess.run(['php','-d','display_errors=1','-r','foreach(["bootstrap","owner-v1847","owner-more-v1881","pizzeria-list-v1815","owner-v1861","owner-video-v1883","qr-v1865","notify-v1875","os-menu-v19450","os-kodufoto-v20500","os-tapp-v202800","os-kampaania-v19950","os-menuuleht-v203000"] as $f)require_once "'+WEB+'/auth/$f.php";'+code],capture_output=True,text=True);return r.stdout+r.stderr
bad=lambda h:re.search(r'(Warning|Notice|Deprecated|Fatal error|Parse error)</b>|(Warning|Notice|Deprecated|Fatal error): ',h)
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
F=PD+'/os-ekraanid-v203800.json';SEEN=PD+'/os-ekraanid-seis-v203800.json'
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
MENU={'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust'],'l':[],'hh':False,'free':0},{'n':'<b>Bad</b>','c':590,'t':['Juust'],'l':[],'hh':False,'free':0},{'n':'Pool ja pool','c':650,'t':[],'l':[],'hh':True,'free':0}]+[{'n':x,'c':700,'t':['Juust'],'l':[],'hh':False,'free':0} for x in['Margherita','Mafioso','Cananas','Americana','Siciliana','Bolognese','Al Tonno']],
 'groups':[{'n':'Joogid','items':[{'n':'Pepsi','c':250,'t':'','off':0},{'n':'Saku Originaal õlu','c':350,'t':'','off':0}]}],'combos':[{'n':'Pere','t':['2 pitsat'],'c':2000,'was':2500}],'delivery':[],'fee':None}
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':MENU},open(SM+'/peetri-m-kolde-selver.json','w'))
def raw(path,data=None,h={}):
    r=urllib.request.Request(BASE+path,data=data,headers=h)
    try:x=op.open(r);return x.status,x.read(),x.headers
    except urllib.error.HTTPError as e:return e.code,e.read(),e.headers
J=lambda path,data=None:json.loads(raw(path,data)[1])
D=lambda:json.load(open(F))
c,h,_=req({},'os/?v=ekraanid');check('without a login nothing is shown','kv38p' not in h and 'type="password"' in h)
c,h,hd=req({},'tv.php');check('tv.php: opens, no cookie, not indexed',c==200 and not bad(h) and not hd.get('Set-Cookie') and 'noindex' in hd.get('X-Robots-Tag','') and "frame-ancestors 'self'" in hd.get('Content-Security-Policy',''))
check('unknown code: 404 and no data',raw('tv.php?j=1&c=e0123456789abcdef')[0]==404 and raw('tv.php?j=1&c[]=x')[0] in(200,404))
check('a number is given only by POST',raw('tv.php?nr=uus')[0]==405 and not os.path.exists(F))
N=J('tv.php?nr=uus',b'x=1');check('new screen: four digits, waits',re.fullmatch(r'\d{4}',N['n']) and J('tv.php?nr=%s&t=%s'%(N['n'],N['t']),b'x=1')=={'wait':1})
check('number with a wrong key says nothing',J('tv.php?nr=%s&t=zz'%N['n'],b'x=1')=={'new':1})
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
page=lambda q='':req(o,'os/?v=ekraanid'+q)[1]
h=page();T=csrf(h);check('page: opens, tab lit, help, no errors, no inline style',not bad(h) and re.search(r'v=ekraanid" aria-current="page"><svg.*?</svg><span>Ekraanid',h) and 'mida pitseeriate ekraanid' in h and ' style="' not in h.split('<main')[1])
def post(**k):
    c,_,hd=req(o,'os/',dict({'csrf':T,'action':'ek-save'},**k));return hd.get('Location','')
kid=list(D()['k'])[0]
check('wrong number is refused','ok38=num' in post(what='pair',num='0000',id=47,k=kid) and not D()['s'])
check('unknown pizzeria is refused','ok38=fail' in post(what='pair',num=N['n'],id=999,k=kid) and not D()['s'])
check('screen is added','ok38=pair' in post(what='pair',num=N['n'],id=47,k=kid,n='Kassa'))
C=J('tv.php?nr=%s&t=%s'%(N['n'],N['t']),b'x=1').get('c','');check('the screen gets its own long code',re.fullmatch(r'e[a-f0-9]{16}',C))
check('the same number does not work twice','ok38=num' in post(what='pair',num=N['n'],id=47,k=kid) and len(D()['s'])==1)
f=J('tv.php?j=1&w=1920&h=1080&c='+C);H=''.join(x.get('h','') for x in f['l'])
check('feed: hits, pizzas, kombos with prices',f['br']=='peetri' and all(x in H for x in['Meie hitid','Pitsad','Kombod','6,50 €','20,00 €','<s>25,00 €']))
check('feed: names escaped, no half and half','&lt;b&gt;Bad' in H and '<b><b>Bad' not in H and 'Pool ja pool' not in H)
check('seen is written','Töötab' in page() and list(json.load(open(SEEN)).values())[0][1:]==[1920,1080])
check('20.86: pizzas are cut out, no photo with a white square',re.search(r'<section class="pz.*?assets/reklaam-v203700/peetri-',H,re.S) and 'menuu-v20500' not in H,H[:400])
v=f['v'];check('version stays while nothing changes',J('tv.php?j=1&c='+C)['v']==v)
post(what='add',k=kid,t='lisad');post(what='add',k=kid,t='boonus');post(what='add',k=kid,t='tekst',x1='<i>Lõuna</i>',x2='E–R',x3='7,90 €')
f=J('tv.php?j=1&c='+C);H=''.join(x.get('h','') for x in f['l']);check('drinks yes, alcohol no; bonus; own text escaped','Pepsi' in H and 'Originaal' not in H and '10 lõiku' in H and 'Lõuna' in H and '<i>Lõuna' not in H and f['v']!=v)
L=D()['k'][kid]['l'];i=L[-1]['i'];check('empty text is refused','ok38=text' in post(what='add',k=kid,t='tekst',x1=''))
post(what='item',k=kid,i=i,a='11:00',b='15:00',d='er',sec=20,to='2099-01-31',x1='Lõuna',x2='',x3='');x=J('tv.php?j=1&c='+C)['l'][-1]
check('times go to the screen',(x['a'],x['b'],x['d'],x['s'],x['to'])==('11:00','15:00','er',20,'2099-01-31'),x)
post(what='item',k=kid,i=i,a='99:99',b='<x>',d='zz',sec=1,to='2020-13-45',x1='Lõuna');x=D()['k'][kid]['l'][-1];check('bad values become empty',(x['a'],x['b'],x['d'],x['s'],x['to'])==('','','all',20,''),x)
m=len(J('tv.php?j=1&c='+C)['l']);post(what='item',k=kid,i=i,to='2020-01-01',d='all',x1='Lõuna');check('after the last day it is gone',len(J('tv.php?j=1&c='+C)['l'])==m-1)
post(what='up',k=kid,i=i);check('order changes',D()['k'][kid]['l'][-2]['i']==i)
# files
def up(b,name='f.jpg',piece=900000,u=None,tok=None,**more):
    u=u or os.urandom(6).hex();r={}
    for off in range(0,len(b),piece):
        B='xx'+u;d=b''
        for k,v in dict(csrf=tok or T,action='ek-fail',k=kid,u=u,off=off,size=len(b),name=name,**more).items():d+=('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n'%(B,k,v)).encode()
        d+=('--%s\r\nContent-Disposition: form-data; name="f"; filename="f"\r\n\r\n'%B).encode()+b[off:off+piece]+('\r\n--%s--\r\n'%B).encode()
        r=json.loads(raw('os/',d,{'Cookie':o['c'],'Content-Type':'multipart/form-data; boundary='+B})[1])
        if 'err' in r:break
    return r
png=open(WEB+'/assets/reel-v1883/peetri-logo-green.png','rb').read()
r=up(png,'Logo',piece=40000);M=r.get('done','');check('a picture in pieces arrives whole',M and open(PD+'/ekraanid-v203800/'+M+'.png','rb').read()==png,r)
check('a script is refused','err' in up(b'<?php echo 1;'*300) and 'err' in up(b'<svg onload=x>'*300))
mp4=lambda brand,codec:b'\0\0\0\x18ftyp'+brand+b'\0'*12+b'\0'*50000+codec+b'\0'*50000
check('phone video (HEVC, mov) is refused with a hint','H.264' in up(mp4(b'isom',b'hvc1')).get('err','') and 'H.264' in up(mp4(b'qt  ',b'apcn')).get('err',''))
q=up(mp4(b'qt  ',b'avc1'),'iPhone').get('done','');check('20.86: an iPhone .mov with H.264 is taken as mp4',q and open(PD+'/ekraanid-v203800/'+q+'.mp4','rb').read()[4:12]==b'ftypmp42')
qi=[x for x in D()['k'][kid]['l'] if x.get('x')==q][0]['i'];post(what='item-del',k=kid,i=qi)
V=up(mp4(b'isom',b'avc1'),'Film').get('done','');check('mp4 is taken',V)
check('no pieces are left',not glob.glob(PD+'/ekraanid-v203800/*.part'))
check('a piece at a wrong place is refused','err' in json.loads(raw('os/',b'action=ek-fail&csrf='+urllib.parse.quote(T).encode()+b'&u=aaaaaaaaaaaa&off=5&size=9',{'Cookie':o['c']})[1]))
check('upload without the right token is refused','err' in up(png,tok='x'))
f=J('tv.php?j=1&c='+C)['l'];check('the feed has both files',[x.get('v') for x in f if 'u' in x]==[0,1])
s,b,hd=raw('tv.php?c=%s&m=%s'%(C,M));check('the screen gets the picture',s==200 and b==png and hd['Content-Type']=='image/png')
s,b,hd=raw('tv.php?c=%s&m=%s'%(C,V),h={'Range':'bytes=4-11'});check('a video goes out by ranges',s==206 and b==b'ftypisom' and hd['Content-Range'].startswith('bytes 4-11/'))
check('range outside: 416',raw('tv.php?c=%s&m=%s'%(C,V),h={'Range':'bytes=99999999-'})[0]==416)
check('a file needs a code',raw('tv.php?m='+M)[1][:4]!=png[:4] and raw('tv.php?c=e0123456789abcdef&m='+M)[0]==404 and raw('tv.php?c=%s&m=../x'%C)[0]==404)
check('the folder is closed by .htaccess','private_data(?:/|$)' in open(WEB+'/.htaccess').read())
# 20.86: only the owner's files on one screen
sid=list(D()['s'])[0];h=page();check('20.86: own files from the card of the screen','data-s="'+sid+'"' in h and 'Näita ainult minu faile' in h and not bad(h))
n0=len(D()['k'][kid]['l']);a1=up(png,'A',s=sid,ainult=1);a2=up(png,'B',s=sid,ainult=1);own=a1.get('k','')
check('20.86: own programme, made once, the menu one untouched',own and own!=kid and a2.get('k')==own and [x['t'] for x in D()['k'][own]['l']]==['fail','fail'] and D()['s'][sid]['k']==own and len(D()['k'][kid]['l'])==n0,D()['k'].get(own))
f2=J('tv.php?j=1&c='+C)['l'];check('20.86: the screen shows only them',len(f2)==2 and all('u' in x for x in f2),f2)
check('20.86: the card of such a screen has no choice','Näita ainult minu faile' not in page())
post(what='scr',s=sid,k=kid,id=47,n='Kassa');check('20.86: back to the menu',D()['s'][sid]['k']==kid and own in D()['k'])
check('20.86: a wrong screen changes nothing','err' in up(png,s='zz',ainult=1) and len(D()['k'])==2)
r=up(png,'C',s=sid,ainult='');check('20.86: between the menu',r.get('k')==kid and len(D()['k'][kid]['l'])==n0+1)
post(what='item-del',k=kid,i=D()['k'][kid]['l'][-1]['i']);post(what='kava-del',k=own,sure=1);check('20.86: own programme can be deleted',own not in D()['k'] and len(D()['k'])==1)
# second programme
post(what='kava',**{'from':kid},n='Vaikne');k2=[k for k in D()['k'] if k!=kid][0];it=[x for x in D()['k'][k2]['l'] if x['t']=='fail']
check('copy of a programme',D()['k'][k2]['n']=='Vaikne' and len(it)==2 and D()['k'][k2]['c']!=D()['k'][kid]['c'])
i1=[x for x in D()['k'][kid]['l'] if x.get('x')==M][0]['i'];post(what='item-del',k=kid,i=i1);check('a file another programme uses stays',M in D()['m'] and raw('tv.php?c=%s&m=%s'%(C,M))[0]==404)
check('a programme in use is not deleted','ok38=used' in post(what='kava-del',k=kid,sure=1) and kid in D()['k'])
post(what='kava-del',k=k2,sure=1);check('the last use gone: the file is deleted',k2 not in D()['k'] and M not in D()['m'] and not os.path.exists(PD+'/ekraanid-v203800/'+M+'.png') and V in D()['m'])
P=D()['k'][kid]['c'];f=J('tv.php?j=1&eel=2&id=65&c='+P);check('preview works for a pizzeria without a menu, is not «seen»',f['l'] and len(json.load(open(SEEN)))==1)
sid=list(D()['s'])[0];post(what='scr-del',s=sid);check('delete asks for a tick',sid in D()['s']);post(what='scr-del',s=sid,sure=1);check('a removed screen: its code is dead',raw('tv.php?j=1&c='+C)[0]==404)
c,h,hd=req({},'tv.php?failid=1&eel=2&pysti=1&id=47&c='+P);check('ready pictures: page, date of the prices, blob only here',not bad(h) and 'Pildid ekraanile: Kolde Selver' in h and 'data-nimi="kolde-selver"' in h and datetime.datetime.now(ZoneInfo('Europe/Tallinn')).strftime('%Y') in h and ' blob:' in hd['Content-Security-Policy'] and ' blob:' not in raw('tv.php')[2]['Content-Security-Policy'])
w=req({},'tv.php?failid=1&eel=2&id=47&c='+P);check('21.0.49: the video for a USB stick only for a wide screen, blob video only here','id="tee"' not in h and 'id="tee"' in w[1] and not bad(w[1]) and "media-src 'self' blob:" in w[2]['Content-Security-Policy'] and 'blob:' not in raw('tv.php')[2]['Content-Security-Policy'] and 'Video USB-pulgale ja pildid' in page())
check('ready pictures: nothing without a code','failid' not in req({},'tv.php?failid=1&c=e0123456789abcdef')[1])
# others
b4=open(F).read();req(o,'os/',{'csrf':'x','action':'ek-save','what':'kava','n':'Z'});req({},'os/',{'action':'ek-save','what':'kava','n':'Z'});check('no token, no login: nothing changes',open(F).read()==b4)
check('odd addresses do not break the page',not bad(page('&k[]=1&p[]=2&ok38[]=x')) and not bad(page('&k=zz&p=-1&pysti=1')))
check('Seaded → Andmed names it','Ekraanide kavad' in req(o,'os/?v=pitseeriad&osa=andmed')[1] or 'Ekraanide kavad' in open(WEB+'/auth/security-v19710.php').read())
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
