# 20.55 (195): kkk.php, common questions; only answers the owner has confirmed. Local files only. Run after tests/api/setup.sh.
import html,urllib.request,urllib.parse,urllib.error,re,os,glob,sys,subprocess,tempfile,json,datetime,time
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
open(LOC,'w').write("<?php return [['id'=>47,'name'=>'Kolde Selver'],['id'=>65,'name'=>'Kose']];")
SM=PD+'/site-menu-v19880';os.makedirs(SM,exist_ok=True);n=int(time.time())
json.dump({'at':n,'d':{'kolde-selver':{'n':'Kolde Selver','r':'Tallinn'}}},open(SM+'/peetri-list.json','w'))
json.dump({'at':n,'d':{'pizzas':[{'n':'Pepperoni','c':650,'t':['Pepperoni','Juust'],'l':[],'hh':False,'free':0}],'groups':[],'combos':[],'delivery':[],'fee':None}},open(SM+'/peetri-m-kolde-selver.json','w'))
json.dump({'at':n,'rows':{'47':{'address':'Sõle 31, Tallinn, Estonia','phone':'+37251914888'}}},open(PD+'/owner-video-v1883.json','w'))
C='m0123456789';json.dump({'c':{C:47}},open(PD+'/os-laud-v203900.json','w'))
F=PD+'/os-kkk-v205500.json'
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
g=lambda p:req({},p)
c,h,hd=g('kkk.php?b=peetri&l=et');check('nothing confirmed: nothing shown',c==404 and not bad(h) and '<details' not in h and 'tsöliaakia' not in h,h[:300])
m=g('m.php?c='+C+'&l=et')[1];check('nothing confirmed: no link in the menu',not bad(m) and 'Pepperoni' in m and 'kkk.php' not in m,m[-600:])
TK='t.php?t=47.ABCDEFGHJKLM';check('nothing confirmed: no link on the order page','kkk.php' not in g(TK)[1])
c,h,_=req(o,'os/?v=kkk');T=csrf(h);ks=re.findall(r'<details id="k-([a-z]+)"',h)
check('OS: eight questions in three languages, none confirmed',not bad(h) and len(ks)==8 and '0 / 8 kinnitatud' in h and h.count('<fieldset>')==24 and 'Ootab kinnitust <span>8</span>' in h and 'style="' not in h.split('<main')[1],(ks,h[-500:]))
def field(k,l,f):
    b=h[h.index('id="k-'+k+'"'):].split('</details>')[0]
    x=re.search((r'name="q\[%s\]" value="([^"]*)"' if f=='q' else r'name="a\[%s\]"[^>]*>([^<]*)<')%l,b).group(1);return html.unescape(x)
def save(k,do='ok',**kw):
    d={'csrf':T,'action':'kk-save','k':k,'do':do}
    for l in('et','ru','en'):
        for f in 'qa':d['%s[%s]'%(f,l)]=kw.get(f+l,field(k,l,f))
    return req(o,'os/',d)[2].get('Location','')
check('confirm one with my own words',save('makse',aet='Minu <b>vastus</b>\n\n\n\nteine rida').startswith('./?v=kkk&ok=1'))
c,h2,hd=g('kkk.php?b=peetri&l=et');check('guest: only that one, escaped, no script or cookie',c==200 and not bad(h2) and h2.count('<details')==1 and 'Minu &lt;b&gt;vastus&lt;/b&gt;<br>' in h2 and '<script' not in h2 and not hd.get('Set-Cookie') and "script-src 'none'" in hd['Content-Security-Policy'],h2[-900:])
check('guest: Russian and English, unknown language falls back','Как можно заплатить?' in g('kkk.php?b=peetri&l=ru')[1] and 'How can I pay?' in g('kkk.php?b=peetri&l=en')[1] and 'lang="et"' in g('kkk.php?b=peetri&l=xx')[1])
h3=g('kkk.php?c='+C+'&l=en')[1];check('from a table: the phone of this pizzeria and the way back','tel:+37251914888' in h3 and 'Kolde Selver' in h3 and 'm.php?c='+C in h3,h3[-700:])
check('links appear by themselves','kkk.php?c='+C+'&amp;l=ru' in g('m.php?c='+C+'&l=ru')[1] and 'kkk.php?b=peetri' in g(TK)[1] and 'tel:' not in g('kkk.php?b=peetri')[1])
b4=open(F).read()
check('an empty language is not shown to anyone',save('muuda',aru=' ').startswith('./?v=kkk&ok=0') and open(F).read()==b4 and save('muuda',aen='x'*701).startswith('./?v=kkk&ok=0') and open(F).read()==b4)
req(o,'os/',{'csrf':'x','action':'kk-save','do':'koik'});req({},'os/',{'action':'kk-save','do':'koik'});req(o,'os/',{'csrf':T,'action':'kk-save','k':'olematu','do':'ok'});req(o,'os/',{'csrf':T,'action':'kk-save','k[]':'makse','do[]':'ok'})
check('no token, no login, unknown question: nothing changes',open(F).read()==b4)
save('makse','peida');check('hidden again, my words stay',g('kkk.php?b=peetri')[0]==404 and 'Minu <b>vastus</b>' in json.load(open(F))['makse']['a']['et'])
save('makse','koik');p=g('kkk.php?b=peetri&l=et')[1];q=g('kkk.php?b=pappa&l=et')[1]
check('confirm all: eight for Peetri with my words, no bonus slices for Pappa',p.count('<details')==8 and 'Minu &lt;b&gt;' in p and '10 lõiku' in p and q.count('<details')==7 and 'lõiku' not in q and 'Peetri' not in q,(p.count('<details'),q.count('<details')))
c,h,_=req(o,'os/?v=kkk');check('OS: 8 / 8, no «confirm all», the page has its help',not bad(h) and '8 / 8 kinnitatud' in h and 'Kinnita kõik' not in h and 'Peida' in h)
check('OS: the tab and the list of data','href="?v=kkk"' in req(o,'os/?v=trykised')[1] and 'Korduvate küsimuste vastused' in req(o,'os/?v=pitseeriad&sec=andmed')[1])
print('%d/%d'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
