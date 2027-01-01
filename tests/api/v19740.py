# 19.74: Robinsoni OS in order (owner 23.12 «Улучшим дизайн os, организуем все», «Го все»). Page markup and the new layer only.
# (1) Täna rows simpler (CSS), (2) Tervis inside Pitseeriad + server lines in Seaded → Andmed, (3) «Üldine», Seaded → Lülitid,
# (4) one look (CSS), (5) forecast once, taller Aruanne chart on the phone, (6) «Kaebusi pole», examples in Seaded → Andmed.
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
open(LOC,'w').write("<?php return [['id'=>65,'name'=>'Kose'],['id'=>47,'name'=>'Kolde Selver']];")
now=int(time.time())
tz=datetime.timezone(datetime.timedelta(hours=2));today=datetime.datetime.now(tz).date()
for pid,base in [(47,30),(65,20)]:
    days={(today-datetime.timedelta(days=i)).isoformat():{'n':base,'m':base*1800,'mn':base,'p':base+3,'h':{'12':base},'z':{'Margherita':5}} for i in range(0,10)}
    json.dump({'days':days},open(PD+'/analytics-days-%d.json'%pid,'w'))
json.dump({'aaaaaaaa11':{'seen':now-20,'kind':'Android','version':'19.74.0','mode':'live','live_at':now-30,'name':'Köök','first':now-9999}},open(PD+'/heartbeat-47.json','w'))
json.dump({'agent':{'seen':now-10,'printer':'POS-58','error':''},'jobs':[]},open(PD+'/print-queue-47.json','w'))
json.dump({'bbbbbbbb22':{'seen':now-30,'kind':'Android','version':'19.74.0','mode':'live','live_at':now-40,'name':'','first':now-9999}},open(PD+'/heartbeat-65.json','w'))
json.dump({'agent':{'seen':now-900,'printer':'POS-58','error':''},'jobs':[{'id':'q1','state':'queued'}]},open(PD+'/print-queue-65.json','w'))
bad=lambda h:any(w in h for w in ['Fatal','Warning:','Notice:','Deprecated:'])
o={};c,h,_=req(o,'os/');req(o,'os/',{'csrf':csrf(h),'action':'owner-login','password':'omanik-test-123'})
CSS=open(WEB+'/assets/os-tidy-v19740.css',encoding='utf-8').read()
for v in ['punktid','aruanne','kohad','kaebused','pitseeriad','frantsiis','tervis']:
    c,h,_=req(o,'os/?v='+v)
    # 19.75: the phone fix layer comes right after this one
    check(v+': opens, 19.74 layer after all older OS layers',c==200 and not bad(h) and 'os-tidy-v19740.css?v=19.74.0' in h and h.rfind('<link rel="stylesheet"',0,h.rfind('<link rel="stylesheet"',0,h.find('os-phone-v19750.css')))==h.find('os-tidy-v19740.css')-len('<link rel="stylesheet" href="../assets/'),c)
# (1) Täna: medal, 7-day bars and the Peetri logo hidden, the rest stays in the markup
c,h,_=req(o,'os/?v=punktid')
check('(1) markup kept (rank cell, name, money)','class="rk02"' in h and 'class="today t13"' in h)
check('(1) CSS hides medal + bars, Peetri logo only',all(s in CSS for s in ['.point.r02 .rk02','.point.r02 .sp02','.point.r02>svg','img.bl95[src*="brand-peetri"]']) and 'brand-pappa' not in CSS)
# (5) forecast written once (title), not again at the line end
check('(5) no «~N õhtuks» label in the chart','class="lbl fc-l"' not in h)
# (2) Pitseeriad: no Tervis sub-tab, Tervis lines in the rows, ?v=tervis still works
c,h,_=req(o,'os/?v=kohad&open=65')
sub=h.split('<nav class="sub67"')[1].split('</nav>')[0]
check('(2) sub-tabs Pitseeriad · Tainas · Koduleht (v21.0.33)','>Pitseeriad<' in sub and '>Koduleht<' in sub and '>Tainas ja ost<' in sub and 'Tervis' not in sub,sub)
k65=h[h.find('id="k65"'):]
k65=k65[:k65.find('</details>\n')] if '</details>\n' in k65 else k65
check('(2) Kose row: Tahvel · Printer · Peetri sait in words','<ul class="tv74" aria-label="Tervis">' in k65 and '<b>Printer</b><span>Ei vasta' in k65 and '<b>Koduleht</b>' in k65,k65[:600])
check('(2) old short list not shown with the new menu','<dl class="f93">' not in h)
check('(3) Lülitid kõrvuti not under the list','id="lulitid"' not in h)
c,h,_=req(o,'os/?v=tervis')
check('(2) ?v=tervis still opens, lit as Pitseeriad',c==200 and 'class="tv44sum"' in h and re.search(r'aria-current="page">(?:<svg.*?</svg>)?<span>Pitseeriad<',h.split('<nav class="sub67"')[1].split('</nav>')[0]))
# (3) Seaded: «Üldine», Lülitid section; (2) server lines; (6) examples
c,h,_=req(o,'os/?v=pitseeriad')
check('v20.60: Seaded has no sub-tabs, Frantsiis is under Pitseeriad','<nav class="sub67"' not in h)
check('(3) Seaded → Lülitid in the menu with a count','data-st19="lulitid"' in h and '<b>Lülitid</b><small>0 / 20 sees</small>' in h,re.findall(r'data-st19="lulitid".{0,300}',h))
check('(3) Lülitid section holds both tables, open','id="lulitid74"' in h and '<details class="lt19100" id="lulitid" open>' in h and '<details class="mu19100" id="muudatused" open>' in h)
an=h[h.find('id="andmed"'):]
check('(2) Andmed: server lines','<b>Server</b><span>Vaba ruumi ' in an and '<b>Programmi failid</b>' in an and '<b>Andmekaust</b>' in an,an[:300])
check('(6) Andmed: both example buttons','value="kb-demo-add"' in an and 'value="fr-demo-add"' in an)
check('(6) old example buttons hidden on their pages (CSS)','form.demo47,html body.os93.org67 form.fr280-demo{display:none' in CSS)
# (6) Kaebused with nothing: one line, no filter row
c,h,_=req(o,'os/?v=kaebused')
check('(6) «Kaebusi pole» in one line, no filters','<p class="none74">' in h and 'Kaebusi pole' in h and 'class="f47"' not in h,h[h.find('kb47sum')-20:][:600])
# (6) the example button in Andmed still adds the examples (same action), then Kaebused shows them with filters
c,h,_=req(o,'os/?v=pitseeriad');c,_,hd=req(o,'os/?v=pitseeriad',{'csrf':csrf(h),'action':'kb-demo-add'})
c,h,_=req(o,'os/?v=kaebused')
check('(6) examples from Andmed land in Kaebused','class="f47"' in h and 'Näidis' in h and 'none74' not in h,(c,h[:200]))
check('v21.0.66: the tabs do not count the examples','Lahti <b>0</b>' in h and 'Kõik <b>0</b>' in h,h[h.find('class="f47"'):][:400])
c,h,_=req(o,'os/?v=pitseeriad');an=h[h.find('id="andmed"'):]
check('(6) Andmed now offers «Eemalda» for Kaebused','value="kb-demo-del"' in an)
req(o,'os/?v=pitseeriad',{'csrf':csrf(h),'action':'kb-demo-del'})
# (5) Aruanne: a taller copy of the day chart for the phone
c,h,_=req(o,'os/?v=aruanne')
check('(5) Aruanne has a phone chart (19.87: the hero phone copy)','<svg class="cols c830 n830"' in h and h.count('<svg class="cols')>=2)
check('(5) CSS: one of the two charts at a time, tiles in one row','svg.cols.tall74{display:none}' in CSS and '.kpis92.t-all:has(>.kpi:nth-child(3):last-child)' in CSS)
# a Juhataja: no Seaded, no Lülitid
c,h,_=req(o,'os/?v=pitseeriad');req(o,'os/',{'csrf':csrf(h),'action':'mgr-add','name':'Mari','password':'juhataja-12345','mgr_ids':['65']})
m={};c,h,_=req(m,'os/');req(m,'os/',{'csrf':csrf(h),'action':'owner-login','password':'juhataja-12345'})
c,h,_=req(m,'os/?v=pitseeriad')
check('Juhataja: no Lülitid, no examples',c==200 and 'lulitid74' not in h and 'kb-demo-add' not in h.split('id="andmed"')[-1] if 'id="andmed"' in h else c==200 and 'lulitid74' not in h,c)
c,h,_=req(m,'os/?v=kohad')
check('Juhataja: Tervis lines in his pizzeria row',c==200 and 'class="tv74"' in h and 'id="k47"' not in h,c)
print('%d/%d passed'%(sum(res),len(res)));sys.exit(0 if all(res) else 1)
