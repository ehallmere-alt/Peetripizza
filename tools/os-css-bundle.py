#!/usr/bin/env python3
"""Peetri Pizza v19.65: Robinsoni OS loads two runs of always-on stylesheets (6 owner-v18xx + 15 os-v18xx/19xx).
Each run is glued into ONE file, byte for byte and in the same order, so the cascade does not change; the browser
just makes 2 requests instead of 21. The source files stay in assets/ (edit them, then rebuild).
usage: os-css-bundle.py [APP_DIR]          rebuild both bundles
       os-css-bundle.py --check [APP_DIR]  PASS/FAIL: bundles match their sources (used by release-check)"""
import sys,os
BUNDLES={
 'os-base-a-v19650.css':['owner-v1861.css','owner-v1869.css','owner-v1871.css','owner-v1875.css','owner-v1881.css','owner-v1890.css'],
 'os-base-b-v19650.css':['os-v1894.css','os-v1895.css','os-v1896.css','os-v1898.css','os-v1900.css','os-v1921.css','os-v1922.css',
  'os-v1923.css','os-v1960.css','os-v1970.css','os-v19100.css','os-v19130.css','os-v19170.css','os-v19210.css','os-dough-v19370.css'],
}
HEAD='/* Robinsoni OS: always-on stylesheets in one file, same order and bytes as before (tools/os-css-bundle.py). Do not edit; edit the sources and rebuild. */\n'
def build(app,name):
    out=[HEAD]
    for f in BUNDLES[name]:
        css=open(os.path.join(app,'assets',f),encoding='utf-8').read()
        out.append('/* == '+f+' == */\n'+css+('' if css.endswith('\n') else '\n'))
    return ''.join(out)
def main():
    a=[x for x in sys.argv[1:] if x!='--check'];check='--check' in sys.argv
    app=a[0] if a else os.path.join(os.path.dirname(os.path.abspath(__file__)),'..','app','peetripizza')
    bad=0
    for name in BUNDLES:
        want=build(app,name);p=os.path.join(app,'assets',name)
        if check:
            have=open(p,encoding='utf-8').read() if os.path.exists(p) else None
            if have!=want:print('FAIL:',name,'differs from its sources; run tools/os-css-bundle.py');bad=1
        else:
            open(p,'w',encoding='utf-8').write(want);print(name,len(want),'bytes from',len(BUNDLES[name]),'files')
    if check and not bad:print('PASS: Robinsoni OS CSS bundles match their sources.')
    sys.exit(bad)
main()
