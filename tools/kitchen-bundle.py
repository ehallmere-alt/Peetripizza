#!/usr/bin/env python3
"""Peetri Pizza v20.35: the kitchen page loads its ~80 CSS layers and ~57 JS layers as a few files.
dashboard.php keeps every separate tag (that list is the source and the order). This tool reads the tags, glues each
run into ONE file in the same order and writes auth/kitchen-bundle-andmed-v20350.php; auth/kitchen-bundle-v20350.php
swaps the tags when the page is sent. A run that no longer matches the page is simply sent as separate files.
v20.41: the same for the Taigna tellimine page (dough.php).
Not glued: app-v1767.css, app-a / app-core / app-b (they share global names) and the Pappa-only styles.
Every JS layer sits in its own try block, so an error in one layer does not stop the next ones (as with separate files).
usage: kitchen-bundle.py [APP_DIR]          rebuild after changing a layer or its tag
       kitchen-bundle.py --check [APP_DIR]  PASS/FAIL: bundles match their sources (used by release-check)"""
import hashlib,os,re,sys
TAG=re.compile(r'<link rel="stylesheet" href="assets/([^"?]+)[^"]*">|<script src="assets/([^"?]+)[^"]*" defer></script>|</head>')
ALONE=('app-v1767.css','app-a-v1767.js','app-core-v141.js','app-b-v1767.js',
 'dough-v169.js') # dough-v169.js starts with a global function
PAGES=(('dashboard.php','kitchen-all-','-v20350.'),('dough.php','dough-all-','-v204100.'))
DATA='auth/kitchen-bundle-andmed-v20350.php'
HEAD='/* Kitchen layers in one file, same order as in dashboard.php (tools/kitchen-bundle.py). Do not edit; edit the sources and rebuild. */\n'
def groups(html):
    """[[kind, [(tag, file)…]]…]; comments are blanked first, tags inside them do not work."""
    page=re.sub(r'<!--.*?-->',lambda m:' '*len(m.group(0)),html,flags=re.S)
    css,js,run=[],[],[]
    for m in TAG.finditer(page):
        if m.group(2):
            if m.group(2) not in ALONE:js.append((m.group(0),m.group(2)))
        elif not m.group(1) or m.group(1) in ALONE or 'pappa' in m.group(1):
            css.append(run);run=[]
        else:run.append((m.group(0),m.group(1)))
    css.append(run)
    return [('css',r) for r in css if len(r)>1]+[('js',js)]
def glue(app,kind,files):
    out=[HEAD]
    for _,f in files:
        s=open(os.path.join(app,'assets',f),encoding='utf-8').read().rstrip()+'\n'
        if kind=='css':
            if re.search(r'@(import|charset|namespace)\b',s):sys.exit('FAIL: '+f+' has @import/@charset, it cannot be glued')
            if s.count('{')!=s.count('}'):sys.exit('FAIL: '+f+' has unbalanced braces')
            out.append('/* == '+f+' == */\n'+s)
        else:
            code=re.sub(r'^(\s|/\*.*?\*/|//[^\n]*\n)+','',s,flags=re.S)
            if not re.match(r'[(!;]|if\s*\(',code):sys.exit('FAIL: '+f+' is not one closed function, it cannot be glued')
            out.append('/* == '+f+' == */\ntry{\n'+s+'}catch(e){setTimeout(function(){throw e;});}\n')
    return ''.join(out)
def build(app):
    want={};rows=[]
    for page,first,last in PAGES:
        html=open(os.path.join(app,page),encoding='utf-8').read();n=0
        for kind,files in groups(html):
            for t,_ in files:
                if html.count(t)!=1:sys.exit('FAIL: this tag must stand in '+page+' exactly once (also in comments): '+t)
            n+=kind=='css'
            name=first+('abcdef'[n-1] if kind=='css' else 'js')+last+kind
            body=glue(app,kind,files);want['assets/'+name]=body
            v=hashlib.sha256(body.encode()).hexdigest()[:12]
            rows.append(" ['"+name+"?v="+v+"',[\n"+''.join("  '"+t+"',\n" for t,_ in files)+' ]],\n')
    want[DATA]='<?php declare(strict_types=1);\n/* Written by tools/kitchen-bundle.py. Do not edit. */\nreturn [\n'+''.join(rows)+'];\n'
    return want
def main():
    a=[x for x in sys.argv[1:] if x!='--check'];check='--check' in sys.argv;bad=0
    app=a[0] if a else os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','app','peetripizza')
    for name,body in build(app).items():
        p=os.path.join(app,name)
        if not check:
            open(p,'w',encoding='utf-8',newline='').write(body);print(name,len(body.encode()),'bytes')
        elif not os.path.exists(p) or open(p,encoding='utf-8',newline='').read()!=body:
            print('FAIL:',name,'differs from its sources; run tools/kitchen-bundle.py');bad=1
    if check and not bad:print('PASS: kitchen bundles match their sources.')
    sys.exit(bad)
main()
