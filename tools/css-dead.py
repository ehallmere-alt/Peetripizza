#!/usr/bin/env python3
"""Peetri Pizza 21.1.1: styles for elements that no longer exist.
A selector is removed only when it asks for a class or an id that appears nowhere in the PHP, JS, HTML and JSON of the app.
Names put together while running ('k-'+x, `k-${x}`, 'k-'.$x, k-<?=) keep everything that starts the same way;
$word.'41' keeps every word of the app that ends with 41.
Inside :not() / :is() / [..] nothing is judged. Every style file that a page of the app names (21.1.9: also the side pages and dough.php).
usage: css-dead.py APP_DIR            count and names
       css-dead.py APP_DIR --write    remove (then run css-overlap.py, kitchen-bundle.py and raise ?v= of the changed files)"""
import re,sys,glob,os,importlib.util,collections
sp=importlib.util.spec_from_file_location('css_overlap',os.path.join(os.path.dirname(os.path.abspath(__file__)),'css-overlap.py'))
o=importlib.util.module_from_spec(sp);sp.loader.exec_module(o)
def main():
    app=sys.argv[1];write='--write' in sys.argv
    files=[]
    for p in ['dashboard.php','omanik.php']+sorted(os.path.relpath(x,app) for x in glob.glob(app+'/*.php')+glob.glob(app+'/auth/*.php')):
        page=re.sub(r'<!--.*?-->','',open(app+'/'+p,encoding='utf-8').read(),flags=re.S)
        files+=[x for x in re.findall(r'assets/([\w.-]+\.css)',page) if x not in files and '-all-' not in x and os.path.isfile(app+'/assets/'+x)]
    corp=''
    for f in glob.glob(app+'/**/*',recursive=True):
        if f.endswith(('.php','.js','.html','.json')) and '/tools/' not in f and 'kitchen-all' not in f and 'dough-all' not in f:corp+=open(f,encoding='utf-8',errors='ignore').read()+'\n'
    words=set(re.findall(r'[\w-]+',corp));words|={x for w in words for x in w.split('--')}
    glued=set(re.findall(r'(?<![\w-])([A-Za-z][\w-]*)(?:[\'"`]\s*[+.]|\$\{|<\?|\{\$)',corp))
    ends=set(re.findall(r"(?:[.+]\s*['\"`]|\}|\?>)([\w-]+)",corp))  # $word.'41' : a name put together from the other side
    alone=set(re.findall(r'[\'"`]([\w-]+)[\'"`]',corp))|set(re.findall(r'[{,]\s*([\w]+)\s*:',corp))  # $brand.'-'.$colour : both halves are words of their own
    def alive(t):
        return t in words or any(t[:i] in alone and t[i+1:] in alone for i,c in enumerate(t) if c=='-') or any(t!=e and t.endswith(e) and (t[:-len(e)] in words or t[:-len(e)] in glued) for e in ends) or any(t.startswith(p) and (p[-1] in '-_' or re.fullmatch(r'\w{1,8}' if len(p)>1 else r'\d{1,3}|[0-9a-f]{6}',t[len(p):])) for p in glued)
    names=collections.Counter();rules=parts=0
    for f in files:
        p=app+'/assets/'+f;s=open(p,encoding='utf-8').read();cut=[]
        for r in o.rules(s,f):
            sp=o.top_split(r.sel,',');sels=[r.sel[a:b].strip() for a,b in sp];keep=[]
            for x in sels:
                y=x
                for _ in range(3):y=re.sub(r':(not|is|where|has|matches)\((?:[^()]|\([^()]*\))*\)','',y)
                y=re.sub(r'\[[^\]]*\]','',y)
                gone=[t[1:] for t in re.findall(r'[.#][A-Za-z_][\w-]*',y) if not alive(t[1:])]
                if gone:names.update(set(gone))
                else:keep.append(x)
            if len(keep)==len(sels):continue
            if keep:parts+=len(sels)-len(keep);cut.append((r.a,r.b,','.join(keep)))
            else:rules+=1;cut.append((r.a,r.end+1,''))
        if cut and write:
            for a,b,t in sorted(cut,reverse=True):
                old=s[a:b];c=re.findall(r'/\*.*?\*/',old.split('{')[0],flags=re.S)
                t=''.join(x for x in c if t or '== ' in x)+t  # the marks of the sections stay (bundle-drift.py)
                s=s[:a]+('\n' if not t and '\n' in old[:len(old)-len(old.lstrip())] else '')+t+s[b:]
            while True:  # an @media left empty
                n=re.sub(r'@(media|supports)[^{};]*\{\s*\}','',s)
                if n==s:break
                s=n
            s=re.sub(r'\n{2,}','\n',s);list(o.rules(s,f));open(p,'w',encoding='utf-8').write(s)
    print('dead rules',rules,'dead selectors in living rules',parts,'names',len(names));print(' '.join(sorted(names)))
if __name__=="__main__":main()
