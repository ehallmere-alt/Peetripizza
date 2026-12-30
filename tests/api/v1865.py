#!/usr/bin/env python3
"""18.64 + 18.65 checks: Windows print agent (api/print-agent-v1862.php + print queue) and «Uue punkti seadistus»
(seadistus.php, api/setup-v1865.php, Robinsoni OS block, server QR). Runs against tests/api/setup.sh (:8097).
Every check uses its own pizzerias (ids 9101-9104), so it does not depend on other test files or their order."""
import urllib.request, urllib.parse, urllib.error, json, re, os, subprocess, sys, time

BASE = 'http://127.0.0.1:8097/peetripizza/'
A = os.path.dirname(os.path.abspath(__file__))
WEB = A + '/web/d1/d2/peetripizza'
PD = WEB + '/private_data'
results = []


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


opener = urllib.request.build_opener(NoRedirect)


def check(name, cond, info=''):
    results.append(bool(cond))
    print(('PASS ' if cond else 'FAIL ') + name + ('' if cond else ' -> ' + str(info)[:300]))


def session(pid, name, owner=False):
    args = ['php', A + '/session-worker-v1865.php', WEB + '/auth/bootstrap.php', str(pid), name] + (['owner'] if owner else [])
    d = json.loads(subprocess.check_output(args).decode())
    # 18.94: Robinsoni OS (os/) reads its own cookie PEETRI_OS; same session file
    return {'Cookie': 'PEETRI_STAFF=' + d['id'] + '; PEETRI_OS=' + d['id'], 'X-CSRF-Token': d['csrf']}


def req(path, method='GET', data=None, headers=None, raw=False):
    h = dict(headers or {})
    body = None
    if data is not None:
        body = data if isinstance(data, bytes) else json.dumps(data).encode()
        h.setdefault('Content-Type', 'application/json')
    r = urllib.request.Request(BASE + path, data=body, method=method, headers=h)
    try:
        resp = opener.open(r)
        code, txt = resp.status, resp.read().decode()
    except urllib.error.HTTPError as e:
        code, txt = e.code, e.read().decode()
    if raw:
        return code, txt
    try:
        return code, json.loads(txt)
    except Exception:
        return code, None


def no_csrf(h):
    return {'Cookie': h['Cookie']}


# ---------- 18.64 print agent ----------
K = session(9101, 'Agent Test')
code, _ = req('api/print-agent-v1862.php', 'POST', {'action': 'create'}, no_csrf(K))
check('18.64 agent key needs CSRF', code == 403, code)
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'create'}, K)
token = (p or {}).get('token', '')
check('18.64 kitchen makes an agent key (64 hex)', code == 200 and re.fullmatch(r'[a-f0-9]{64}', token or ''), (code, p))
stored = open(PD + '/print-agents.json').read()
check('18.64 only the SHA-256 of the key is stored', token and token not in stored and '9101' in stored, stored[:120])
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'hello'}, {'X-Peetri-Agent': 'f' * 64})
check('18.64 wrong agent key refused', code == 401, (code, p))
A_H = {'X-Peetri-Agent': token}
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'hello'}, A_H)
check('18.64 agent hello names its pizzeria', code == 200 and p.get('pizzeria') == 'Agent Test', (code, p))
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'next', 'printer': 'POS-58', 'ver': '18.64.0'}, A_H)
check('18.64 empty queue: agent gets no job', code == 200 and p.get('job') is None, (code, p))
code, q = req('api/print-queue-v1822.php', headers=K)
check('18.64 queue status shows the agent and its printer', code == 200 and q.get('agent_seen_ago') is not None and q['agent_seen_ago'] <= 5 and q.get('agent_printer') == 'POS-58', q)
now = int(time.time() * 1000)
det = {'id': 'demo-agent-1', 'number': 'A1', 'items': [['Margherita', 1]], 'customerName': 'Test', 'created': now, 'deadline': now + 900000}
html = '<!doctype html><html><body>A1</body></html>'
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'enqueue', 'kind': 'manual', 'details': det, 'html': html}, K)
job_html = (p or {}).get('job', '')
det2 = dict(det, id='demo-agent-2', number='A2')
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'enqueue', 'kind': 'manual', 'details': det2}, K)
job_plain = (p or {}).get('job', '')
check('18.64 two tickets queued (with and without HTML)', bool(job_html) and bool(job_plain), p)
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'next', 'station': 'PC'}, K)
got = ((p or {}).get('job') or {}).get('id')
check('18.64 while the agent answers, Chrome takes only the ticket without HTML', got == job_plain, (got, job_plain, job_html))
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'next'}, A_H)
check('18.64 agent takes the HTML ticket, same HTML', code == 200 and (p.get('job') or {}).get('id') == job_html and p['job'].get('html') == html, p)
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'done', 'job': job_html, 'printed': True}, A_H)
qf = json.load(open(PD + '/print-queue-9101.json'))
row = next((j for j in qf['jobs'] if j['id'] == job_html), {})
check('18.64 printed: job marked printed, ticket data forgotten', code == 200 and row.get('state') == 'printed' and 'html' not in row and 'details' not in row, row)
det3 = dict(det, id='demo-agent-3', number='A3')
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'enqueue', 'kind': 'manual', 'details': det3, 'html': html}, K)
j3 = p.get('job')
req('api/print-agent-v1862.php', 'POST', {'action': 'next'}, A_H)
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'done', 'job': j3, 'printed': False, 'error': 'paper'}, A_H)
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'next', 'station': 'PC'}, K)
check('18.64 agent failed: the ticket goes back to Chrome', ((p or {}).get('job') or {}).get('id') == j3, p)
# other pizzeria never sees this agent's jobs
K2 = session(9102, 'Other')
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'create'}, K2)
t2 = p.get('token')
req('api/print-queue-v1822.php', 'POST', {'action': 'enqueue', 'kind': 'manual', 'details': dict(det, id='demo-agent-9'), 'html': html}, K)
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'next'}, {'X-Peetri-Agent': t2})
check('18.64 an agent never gets another pizzeria\'s ticket', code == 200 and p.get('job') is None, p)
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'revoke'}, K)
code, p = req('api/print-agent-v1862.php', 'POST', {'action': 'hello'}, A_H)
check('18.64 switched off key stops working', code == 401, (code, p))
code, txt = req('api/print-agent-v1862.php?file=agent', raw=True)
check('18.64 agent script downloads and holds no key', code == 200 and token not in txt and 'X-Peetri-Agent' in txt, txt[:80])

# ---------- 18.65 Uue punkti seadistus ----------
code, p = req('api/setup-v1865.php')
check('18.65 setup API needs login', code == 401, code)
S = session(9103, 'Uus Punkt')
code, p = req('api/setup-v1865.php', headers=S)
check('18.65 fresh point: nothing ticked', code == 200 and p.get('count') == 0 and p.get('done') is False and not any(p['steps'].values()), p)
code, p = req('api/setup-v1865.php', 'POST', {'action': 'sound'}, no_csrf(S))
check('18.65 ticks need CSRF', code == 403, code)
code, p = req('api/setup-v1865.php', 'POST', {'action': 'nonsense'}, S)
check('18.65 unknown action refused', code == 422, code)
code, p = req('api/setup-v1865.php', 'POST', {'action': 'test', 'job': '../../x'}, S)
check('18.65 bad test job id refused', code == 422, code)
req('api/heartbeat.php', 'POST', {'device': 'setuptestdevice01', 'version': '18.65.0', 'mode': 'live'}, S)
code, p = req('api/setup-v1865.php', headers=S)
check('18.65 tablet ticks by itself after a heartbeat', p['steps']['tablet'] is True and p['steps']['printer'] is False, p)
req('api/setup-v1865.php', 'POST', {'action': 'home'}, S)
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'next', 'station': 'PC'}, S)
code, p = req('api/setup-v1865.php', headers=S)
check('18.65 printer ticks when the kitchen PC asks the queue', p['steps']['home'] and p['steps']['printer'] and p.get('printer_how') == 'chrome', p)
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'enqueue', 'kind': 'test', 'details': {'id': 'demo-seadistus', 'number': 'TEST', 'items': [['Proovitšekk', 1]], 'created': now, 'deadline': now + 600000}}, S)
tj = p.get('job')
code, p = req('api/setup-v1865.php', 'POST', {'action': 'test', 'job': tj}, S)
check('18.65 test ticket sent but not printed yet: not ticked', code == 200 and p['steps']['test'] is False, p)
code, p = req('api/print-queue-v1822.php', 'POST', {'action': 'next', 'station': 'PC'}, S)
req('api/print-queue-v1822.php', 'POST', {'action': 'done', 'job': tj, 'printed': True}, S)
req('api/setup-v1865.php', 'POST', {'action': 'sound'}, S)
code, p = req('api/setup-v1865.php', headers=S)
check('18.65 test ticket printed + sound heard: point ready (5/5)', p['steps']['test'] and p['steps']['sound'] and p['done'] and p['count'] == 5, p)
st = json.load(open(PD + '/setup-9103.json'))
check('18.65 setup file holds only times and the test job id', set(st) <= {'tablet', 'home', 'printer', 'printer_how', 'noprinter', 'test_job', 'test', 'sound', 'done'}, st)
S4 = session(9104, 'Ilma printerita')
req('api/setup-v1865.php', 'POST', {'action': 'noprinter'}, S4)
code, p = req('api/setup-v1865.php', headers=S4)
check('18.65 «Printerit pole» counts printer and test as done', p['noprinter'] and p['steps']['printer'] and p['steps']['test'], p)
req('api/setup-v1865.php', 'POST', {'action': 'printer'}, S4)
code, p = req('api/setup-v1865.php', headers=S4)
check('18.65 «Siiski on printer» takes it back', not p['noprinter'] and not p['steps']['printer'], p)
check('18.65 one point never sees another point\'s ticks', p['steps']['sound'] is False and p['count'] == 0, p)

code, html_out = req('seadistus.php?p=9103&lang=ru', raw=True)
check('18.65 setup page opens without login, RU, no CSRF in the page', code == 200 and 'Настройка новой пиццерии' in html_out and 'pp-wait-csrf' not in html_out, code)
check('18.65 setup page has a strict CSP (no inline script)', '<script>' not in html_out and 'onclick=' not in html_out and ' style="' not in html_out)
code, html_out = req('seadistus.php?lang=xx', headers=S, raw=True)
check('18.65 logged in: own pizzeria, 4/4 ready, CSRF meta, bad lang falls back to ET', code == 200 and 'Uus Punkt' in html_out and '4 / 4' in html_out and 'pp-wait-csrf' in html_out and 'Uue pitseeria seadistus' in html_out, html_out[:200])
code, html_out = req('seadistus.php?p=9104', headers=S, raw=True)
check('18.65 link of another pizzeria warns instead of mixing', 'teise pitseeriasse' in html_out, code)
dash = open(WEB + '/dashboard.php').read()
check('18.65 kitchen screen loads only the small setup-mark layer', 'assets/setup-mark-v1865.js' in dash)

# Robinsoni OS → Pitseeriad (?v=kohad since 19.7): readiness + QR for every pizzeria (Kose 65 in the test config)
O = session(65, 'Kose', owner=True)
code, html_out = req('os/?v=kohad', headers=O, raw=True)
check('18.65 Robinsoni OS Pitseeriad (19.7+) shows Seadistus + QR + link per pizzeria', code == 200 and 'pp1865-own' in html_out and '<svg class="qr"' in html_out and 'seadistus.php?p=65' in html_out, code)
code, html_out = req('os/?v=pitseeriad', raw=True)
check('18.65 Seadistus block is hidden without the owner login', 'pp1865-own' not in html_out)

# server QR decodes back to the same link (needs the zxing-cpp + pillow Python packages; skipped when missing)
try:
    import zxingcpp  # noqa
    from PIL import Image  # noqa
    have_zx = True
except Exception:
    have_zx = False
if have_zx:
    url = 'https://www.crestudio.ee/peetripizza/seadistus.php?p=47&lang=ru'
    php = ('require "%s/auth/qr-v1865.php";$m=pp1865_qr_matrix($argv[1]);$n=count($m);$s=6;$q=4;$W=($n+2*$q)*$s;'
           '$im=imagecreate($W,$W);imagecolorallocate($im,255,255,255);$b=imagecolorallocate($im,0,0,0);'
           'foreach($m as $y=>$r)foreach($r as $x=>$d)if($d)imagefilledrectangle($im,($x+$q)*$s,($y+$q)*$s,($x+$q+1)*$s-1,($y+$q+1)*$s-1,$b);imagepng($im,$argv[2]);') % WEB
    ok = True
    for i, text in enumerate([url, 'A', 'x' * 150, 'Õ' * 40]):
        out = '/tmp/pp1865-qr-%d.png' % i
        subprocess.check_call(['php', '-r', php, text, out])
        r = zxingcpp.read_barcodes(Image.open(out))
        ok = ok and bool(r) and r[0].text == text
    check('18.65 server QR decodes back to the exact text (link, short, long, UTF-8)', ok)
else:
    print('SKIP 18.65 QR decode (pip install zxing-cpp pillow)')

print('\n%d/%d passed' % (sum(results), len(results)))
sys.exit(0 if all(results) else 1)
