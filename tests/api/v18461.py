#!/usr/bin/env python3
"""18.46.1 checks: topping names in Estonian, OFFLINE label layer, card layer loaded. No network."""
import subprocess, sys, pathlib, re
ROOT = pathlib.Path(__file__).resolve().parents[2] / 'app' / 'peetripizza'
ok = fail = 0
def check(name, cond):
    global ok, fail
    if cond: ok += 1; print('PASS', name)
    else: fail += 1; print('FAIL', name)
php = r'''
require %r;
echo pp1846_et_name('Pineapple'),'|',pp1846_et_name('SWEET PEPPER'),'|',pp1846_et_name(['name'=>'Onion']),'|',pp1846_et_name('Rukola');
''' % str(ROOT / 'api' / 'live-normalize-v150.php')
out = subprocess.run(['php', '-r', php], capture_output=True, text=True, cwd=ROOT)
parts = out.stdout.strip().split('|')
check('Pineapple -> Ananass', parts[:1] == ['Ananass'])
check('SWEET PEPPER -> Paprika', len(parts) > 1 and parts[1] == 'Paprika')
check('{name:Onion} -> Sibul', len(parts) > 2 and parts[2] == 'Sibul')
check('Estonian name kept', len(parts) > 3 and parts[3] == 'Rukola')
dash = (ROOT / 'dashboard.php').read_text()
check('release 18.46.1 or newer', (lambda m: m is not None and tuple(map(int, m.group(1).split('.'))) >= (18, 46, 1))(re.search(r'name="peetri-release" content="([0-9.]+)"', dash)))
check('offline layer loaded', 'assets/offline-v18461.js' in dash)
check('card layer loaded', 'assets/card-v18461.css' in dash)
check('Omaniku keskus in menu', 'href="omanik.php"' in dash)
core = (ROOT / 'assets' / 'app-core-v141.js').read_text()
check('example orders without (DEMO)', '(DEMO)' not in core and "number:'DEMO-" not in core)
c1834 = (ROOT / 'assets' / 'card-v1834.js').read_text()
check('address country stripped', 'Эстония' in c1834)
print(f'{ok}/{ok+fail}')
sys.exit(1 if fail else 0)
