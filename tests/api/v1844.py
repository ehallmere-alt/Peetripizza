import urllib.request,urllib.parse,urllib.error,json,re,os,datetime,sys,subprocess
BASE='http://127.0.0.1:8097/peetripizza/'
A=os.path.dirname(os.path.abspath(__file__))
WEB=A+'/web/d1/d2/peetripizza'
PD=WEB+'/private_data'
cookie={'v':''}
results=[]
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None
opener=urllib.request.build_opener(NoRedirect)
def req(path,method='GET',data=None,headers=None,ctype=None,raw=False):
    h=dict(headers or {})
    if cookie['v']: h['Cookie']=cookie['v']
    body=None
    if data is not None:
        body=data if isinstance(data,bytes) else (urllib.parse.urlencode(data).encode() if ctype=='form' else json.dumps(data).encode())
        h['Content-Type']='application/x-www-form-urlencoded' if ctype=='form' else (ctype or 'application/json')
    request=urllib.request.Request(BASE+path,data=body,method=method,headers=h)
    try:
        response=opener.open(request);code=response.status;txt=response.read().decode();headers_out=response.headers
    except urllib.error.HTTPError as error:
        code=error.code;txt=error.read().decode();headers_out=error.headers
    for value in headers_out.get_all('Set-Cookie') or []:
        match=re.match(r'(PEETRI_STAFF=[^;]*)',value)
        if match:cookie['v']=match.group(1)
    try: payload=json.loads(txt)
    except Exception: payload=None
    return code,txt if raw else payload
def check(name,condition,detail=''):
    results.append((name,bool(condition)))
    print(('PASS ' if condition else 'FAIL ')+name+('' if condition else ' -> '+str(detail)[:240]))
def mode(value):
    with open(A+'/mode.txt','w') as stream: stream.write(value)

mode('ok')
code,html=req('',raw=True)
match=re.search(r'name="csrf" value="([^"]+)"',html or '')
if not match: raise SystemExit('FAIL login page did not return CSRF')
code,_=req('','POST',{'csrf':match.group(1),'pizzeria_id':'65','password':'right-pass'},ctype='form',raw=True)
if code!=303: raise SystemExit('FAIL test login '+str(code))
code,html=req('',raw=True)
match=re.search(r'name="pp-wait-csrf" content="([^"]+)"',html or '')
if not match: raise SystemExit('FAIL dashboard CSRF missing')
CS={'X-CSRF-Token':match.group(1)}

# Dough sender: persisted send state, no duplicate, uncertain response and local-status guard.
code,payload=req('api/dough-send-v1843.php')
check('18.44 dough switch defaults OFF',code==200 and payload.get('enabled') is False,(code,payload))
code,payload=req('api/dough-send-v1843.php','POST',{'action':'switch','on':True},CS)
check('20.14.0 the kitchen cannot switch dough sending (only Robinsoni OS)',code==403 and payload.get('error')=='only_in_os',(code,payload))
def dough_switch(on): subprocess.run(['php',A+'/switch-worker.php',WEB+'/auth/official-v1843.php','dough','1' if on else '0'],check=True)
dough_switch(True)
code,payload=req('api/dough-send-v1843.php')
check('18.44 dough switch can be enabled in test copy',code==200 and payload.get('enabled') is True,(code,payload))
code,payload=req('api/dough.php')
frozen=[key for key,value in payload['catalog'].items() if value.get('frozen')]
if not frozen: raise SystemExit('FAIL frozen dough catalog item missing')
delivery=(datetime.date.today()+datetime.timedelta(days=2)).isoformat()
code,payload=req('api/dough.php','POST',{'action':'create','items':{frozen[0]:2},'delivery_date':delivery},CS)
first=payload['order']['id'] if code==201 else ''
code,payload=req('api/dough-send-v1843.php','POST',{'action':'send','id':first},CS)
check('18.44 dough send succeeds against mock',code==200 and payload.get('ok'),(code,payload))
code,payload=req('api/dough-send-v1843.php','POST',{'action':'send','id':first},CS)
check('18.44 sent dough order cannot be sent twice',code==409 and payload.get('error')=='already_sent',(code,payload))
code,payload=req('api/dough.php','POST',{'action':'create','items':{frozen[0]:1},'delivery_date':delivery},CS)
second=payload['order']['id'] if code==201 else ''
mode('internal-ambiguous')
code,payload=req('api/dough-send-v1843.php','POST',{'action':'send','id':second},CS)
check('18.44 ambiguous upstream response is not success',code==502 and payload.get('error')=='result_unknown',(code,payload))
mode('ok')
code,payload=req('api/dough-send-v1843.php','POST',{'action':'send','id':second},CS)
check('18.44 uncertain dough result is blocked from retry',code==409 and payload.get('error')=='result_unknown',(code,payload))
dough_rows=json.load(open(PD+'/dough-65.json'))
second_row=next((row for row in dough_rows if row['id']==second),{})
check('18.44 uncertain dough state is persisted',second_row.get('site_status')=='unknown',second_row)
mock_orders=json.load(open(A+'/internal-orders.json'))
check('18.44 mock upstream saw exactly two dough POSTs',len(mock_orders)==2,len(mock_orders))
code,payload=req('api/dough.php','POST',{'action':'create','items':{frozen[0]:1},'delivery_date':delivery},CS)
third=payload['order']['id'] if code==201 else ''
code,payload=req('api/dough.php','POST',{'action':'status','id':third,'status':'Kinnitatud','expected_revision':0},CS)
code,payload=req('api/dough-send-v1843.php','POST',{'action':'send','id':third},CS)
check('18.44 confirmed dough order cannot be sent',code==409 and payload.get('error')=='order_not_sendable',(code,payload))
dough_switch(False)
code,payload=req('api/dough-send-v1843.php')
check('18.44 dough switch turned OFF after tests',code==200 and payload.get('enabled') is False,(code,payload))

# Bonus API: POST-only QR lookup, invoice state, balance, deduplication and unknown-result protection.
code,payload=req('api/bonus-v1843.php')
check('18.44 bonus changes default OFF',code==200 and payload.get('enabled') is False,(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'login','password':'right-pass'},CS)
check('18.44 mock bonus session connected',code==200 and payload.get('connected') is True,(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'switch','on':True},CS)
check('18.44 bonus switch enabled in test copy',code==200 and payload.get('enabled') is True,(code,payload))
code,payload=req('api/bonus-v1843.php?a=customer&id=MOCKCUSTOMER1')
check('18.44 QR lookup GET with id is refused',code==405,(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'customer','id':'MOCKCUSTOMER1'},CS)
check('18.44 QR lookup uses POST body',code==200 and payload.get('name')=='Mock Customer' and payload.get('balance')==20,(code,payload))
code,payload=req('api/bonus-v1843.php?a=invoices')
check('18.44 invoices read from local mock',code==200 and len(payload.get('closed',[]))>=2 and len(payload.get('open',[]))>=2,(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'earn','id':'MOCKCUSTOMER1','invoice':'MOCK-CLOSED-1'},CS)
check('18.44 earn accepts a closed unused invoice',code==200 and payload.get('ok'),(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'earn','id':'MOCKCUSTOMER1','invoice':'MOCK-CLOSED-1'},CS)
check('18.44 duplicate earn is blocked locally',code==409 and payload.get('error')=='operation_already_recorded',(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'spend','id':'MOCKCUSTOMER1','invoice':'MOCK-OPEN-1','pizzas':2},CS)
check('18.44 spend checks open invoice and balance',code==200 and payload.get('ok'),(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'spend','id':'MOCKCUSTOMER1','invoice':'MOCK-OPEN-1','pizzas':2},CS)
check('18.44 duplicate spend is blocked locally',code==409 and payload.get('error')=='operation_already_recorded',(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'spend','id':'MOCKCUSTOMER1','invoice':'MOCK-OPEN-2','pizzas':3},CS)
check('18.44 spend above available balance is refused',code==409 and payload.get('error')=='insufficient_slices',(code,payload))
code,payload=req('api/bonus-v1843.php','POST',{'action':'earn','id':'MOCKCUSTOMER1','invoice':'MOCK-OPEN-1'},CS)
check('18.44 earn rejects an open invoice',code==409 and payload.get('error')=='invoice_state_mismatch',(code,payload))
mode('bonus-ambiguous')
code,payload=req('api/bonus-v1843.php','POST',{'action':'earn','id':'MOCKCUSTOMER1','invoice':'MOCK-CLOSED-AMBIG'},CS)
check('18.44 ambiguous bonus response is not success',code==502 and payload.get('error')=='operation_result_unknown',(code,payload))
mode('ok')
code,payload=req('api/bonus-v1843.php','POST',{'action':'earn','id':'MOCKCUSTOMER1','invoice':'MOCK-CLOSED-AMBIG'},CS)
check('18.44 uncertain bonus operation cannot be retried',code==409 and payload.get('error')=='operation_result_unknown',(code,payload))
ledger=open(PD+'/bonus-operations-65.json').read()
check('18.44 bonus ledger contains no customer or raw invoice values','MOCKCUSTOMER1' not in ledger and 'MOCK-CLOSED-1' not in ledger and 'MOCK-OPEN-1' not in ledger,ledger[:250])
mock_bonus=json.load(open(A+'/bonus-ops.json'))
check('18.44 mock upstream saw exactly three unique bonus POSTs',len(mock_bonus)==3,len(mock_bonus))
code,payload=req('api/bonus-v1843.php','POST',{'action':'switch','on':False},CS)
check('18.44 bonus switch turned OFF after tests',code==200 and payload.get('enabled') is False,(code,payload))
mode('ok')
print('%d/%d passed'%(sum(1 for _,ok in results if ok),len(results)))
if not all(ok for _,ok in results): sys.exit(1)
