#!/usr/bin/env python3
"""Peetri Pizza 21.1.1: kitchen styles that can never show, because another rule of the page always wins over them.
A declaration is removed only when this is PROVEN from the text of the styles, not from what one screen looks like:
 * another rule of dashboard.php matches at least every element this one matches (its selector asks for less),
 * it holds under the same or fewer @media conditions, sets the same property (or its shorthand),
 * and it always wins: !important, then specificity, then order.
The winner must be a rule and a value every old tablet browser understands (Safari 13), otherwise it does not count.
Files that other pages load too, Pappa-only styles and print rules are only read, never changed.
--os looks at Robinsoni OS (omanik.php) instead: a file loaded only on some pages can win only over a file with the very same
condition, a file for everybody logged in only over files for the logged in.
usage: css-overlap.py APP_DIR [--os]     count
       css-overlap.py APP_DIR [--os] --write    remove (then run kitchen-bundle.py and raise ?v= of the changed files)"""
import os,re,sys,glob,collections
def mask(s):
    """Same length: comments and strings become blanks, so braces and ; inside them do not count."""
    o=list(s);i=0;n=len(s)
    while i<n:
        if s.startswith('/*',i):
            j=s.find('*/',i+2);j=n if j<0 else j+2
            for k in range(i,j):
                if o[k]!='\n':o[k]=' '
            i=j;continue
        if s[i] in '"\'':
            q=s[i];j=i+1
            while j<n and s[j]!=q:j+=2 if s[j]=='\\' else 1
            for k in range(i+1,min(j,n)):o[k]='_'
            i=j+1;continue
        i+=1
    return ''.join(o)
def top_split(s,ch):
    out=[];d=0;a=0
    for i,c in enumerate(s):
        if c in '([':d+=1
        elif c in ')]':d-=1
        elif c==ch and d==0:out.append((a,i));a=i+1
    out.append((a,len(s)));return out
class Rule:pass
OWNER=('$owner','$org67','$owner&&$org67','$hd59')  # all three are set for everybody who is logged in (omanik.php)
def os_files(app):
    """[(file, condition)] of the <head> of omanik.php, in order; '' = also on the login page, 'owner' = everybody logged in"""
    s=open(app+'/omanik.php',encoding='utf-8').read();i=s.index('os-base-a-v19650.css');s=s[s.rindex('ob_start',0,i):s.index('</head>',i)]
    out=[];cur=[]
    for m in re.finditer(r'<\?php(.*?)\?>|<link rel="stylesheet" href="\.\./assets/([^"?]+)',s,re.S):
        if m[2]:
            c=[x for x in cur if x not in OWNER];out.append((m[2],'owner' if cur and not c else ' & '.join(c)));continue
        for k in re.findall(r'\b(endif|else)\b\s*[;:]|\bif\s*\((.*)\):',re.sub(r'//[^\n]*','',re.sub(r'/\*.*?\*/','',m[1],flags=re.S))):
            if k[0]=='endif':cur.pop()
            elif k[0]=='else':cur[-1]='not '+cur[-1]
            else:cur.append(k[1])
    if cur:sys.exit('FAIL: the <head> of omanik.php is not understood')
    n=collections.Counter(f for f,_ in out)
    return [x for x in out if n[x[0]]==1 and x[0].endswith('.css')]  # loaded in two places or under a name made while running: not judged
def rules(src,name,start=0):
    m=mask(src);out=[]
    def walk(i,end,cond):
        while i<end:
            b=m.find('{',i,end)
            if b<0:return
            semi=m.rfind(';',i,b);p=max(i,semi+1)
            d=0;j=b
            while j<end:
                if m[j]=='{':d+=1
                elif m[j]=='}':
                    d-=1
                    if d==0:break
                j+=1
            if d:sys.exit('FAIL: unbalanced '+name)
            pre=re.sub(r'\s+',' ',re.sub(r'/\*.*?\*/',' ',src[p:b],flags=re.S)).strip()
            if pre.startswith('@'):
                if re.match(r'@(media|supports)\b',pre):walk(b+1,j,cond+(pre.lower(),))
            else:
                r=Rule();r.file=name;r.cond=cond;r.sel=pre;r.a=p;r.b=b;r.end=j;r.decls=[]
                for x,y in top_split(m[b+1:j],';'):
                    raw=m[b+1+x:b+1+y]
                    k=raw.find(':')
                    if k<0 or not raw.strip():continue
                    prop=raw[:k].strip();prop=prop if prop.startswith('--') else prop.lower()
                    val=re.sub(r'/\*.*?\*/',' ',src[b+1+x+k+1:b+1+y],flags=re.S).strip()
                    imp=bool(re.search(r'!\s*important\s*$',val,re.I));val=re.sub(r'\s*!\s*important\s*$','',val,flags=re.I)
                    r.decls.append([prop,re.sub(r'\s+',' ',val),imp,b+1+x,b+1+y,False])
                out.append(r)
            i=j+1
    walk(0,len(m),());return out
SIMPLE=re.compile(r'#[\w-]+|\.[\w-]+|\[[^\]]*\]|::[\w-]+|:[\w-]+(?:\((?:[^()]|\([^()]*\))*\))?')
OLDPSEUDO=re.compile(r'::?(before|after|hover|active|focus|checked|disabled|enabled|first-child|last-child|only-child|first-of-type|last-of-type|empty|root|nth-child\([\dn+ -]+|nth-child\((odd|even)|nth-last-child\([\dn+ -]+|nth-of-type\([\dn+ -]+|not\()')
def parse_sel(s):
    """[(combinator before, tag, frozenset(simple), pseudo element)], specificity; None = not understood"""
    parts=[];i=0;n=len(s);comb='';spec=[0,0,0]
    while i<n:
        mm=re.match(r'\s*([>+~])\s*|\s+',s[i:])
        if mm:comb=(mm.group(1) or ' ') if parts else '?';i+=mm.end();continue
        mm=re.match(r'(\*|[a-zA-Z][\w-]*)?',s[i:]);tag=(mm.group(1) or '').lower();j=i+mm.end();si=[];pe=''
        while True:
            q=SIMPLE.match(s,j)
            if not q:break
            x=q.group(0);j=q.end()
            if x.startswith('::') or x in(':before',':after'):pe='::'+x.lstrip(':');spec[2]+=1;continue
            if x[0]=='#':spec[0]+=1
            elif x[0] in '.[':spec[1]+=1
            elif x.startswith(':not('):
                inner=x[5:-1].strip()
                if ',' in inner:return None
                z=parse_sel(inner)
                if not z or len(z[0])!=1:return None
                for k in range(3):spec[k]+=z[1][k]
            elif re.match(r':(is|where|has|matches|any)\(',x):return None
            else:spec[1]+=1
            si.append(x)
        if j==i or comb=='?':return None
        if tag and tag!='*':spec[2]+=1
        parts.append((comb if parts else '',tag if tag!='*' else '',frozenset(si),pe));i=j;comb=''
    return (parts,tuple(spec)) if parts else None
def comp(t,s):return (not t[1] or t[1]==s[1]) and t[2]<=s[2]
def covers(T,S,rooty):
    """every element that matches S also matches T"""
    if T[-1][3]!=S[-1][3]:return False
    if not comp(T[-1],S[-1]):return False
    def anc(ti,si):  # T[ti] is placed on S[si]; place the rest of T to the left
        if ti==0:return True
        c=T[ti][0]
        if c in '>+~' and c!='':
            if c=='~':return S[si][0]=='~' and comp(T[ti-1],S[si-1]) and anc(ti-1,si-1)
            return si>0 and S[si][0]==c and comp(T[ti-1],S[si-1]) and anc(ti-1,si-1)
        k=si
        while k>0:
            up=S[k][0] in(' ','>')
            k-=1
            if up and comp(T[ti-1],S[k]) and anc(ti-1,k):return True
        # «html», «body», «html body» in front are true for everything inside <body>
        left=[(x[1],x[2]) for x in T[:ti]];ok=[[('html',frozenset())],[('body',frozenset())],[('html',frozenset()),('body',frozenset())]]
        return left in ok and all(x[0] in('',' ') for x in T[:ti]) and not rooty(S[-1]) and not(len(S)>1 and False)
    return anc(len(T)-1,len(S)-1)
SHORT={'margin':['margin-top','margin-right','margin-bottom','margin-left'],'padding':['padding-top','padding-right','padding-bottom','padding-left'],
 'border':['border-'+a+b for a in('top','right','bottom','left') for b in('','-width','-style','-color')]+['border-width','border-style','border-color'],
 'background':['background-'+x for x in('color','image','position','size','repeat','attachment','origin','clip')],'overflow':['overflow-x','overflow-y'],
 'border-radius':['border-'+a+'-'+b+'-radius' for a in('top','bottom') for b in('left','right')],'border-color':['border-'+a+'-color' for a in('top','right','bottom','left')],
 'border-width':['border-'+a+'-width' for a in('top','right','bottom','left')],'border-style':['border-'+a+'-style' for a in('top','right','bottom','left')],
 'flex':['flex-grow','flex-shrink','flex-basis'],'gap':['row-gap','column-gap','grid-gap'],'grid-gap':[]}
for a in('top','right','bottom','left'):SHORT['border-'+a]=['border-'+a+'-'+b for b in('width','style','color')]
OVER=collections.defaultdict(set)
for k,v in SHORT.items():
    for x in v:OVER[x].add(k)
PROPS=set('''color background background-color background-image background-position background-size background-repeat border border-top border-right border-bottom border-left border-color border-width border-style
border-top-color border-right-color border-bottom-color border-left-color border-top-width border-right-width border-bottom-width border-left-width border-radius margin margin-top margin-right margin-bottom margin-left
padding padding-top padding-right padding-bottom padding-left width height min-width min-height max-width max-height display position top right bottom left z-index opacity visibility overflow overflow-x overflow-y
font-size font-weight font-style line-height letter-spacing text-align text-transform text-decoration white-space box-shadow text-shadow transform cursor flex flex-grow flex-shrink flex-basis flex-direction flex-wrap
align-items align-self align-content justify-content justify-self justify-items order gap row-gap column-gap grid-template-columns grid-template-rows grid-column grid-row grid-area grid-template-areas grid-auto-flow
outline outline-offset vertical-align float clear content pointer-events text-overflow box-sizing list-style transition animation filter font-variant-numeric object-fit'''.split())
OKWORD=set('''none auto block inline inline-block inline-flex inline-grid flex grid table table-row table-cell table-header-group list-item contents static relative absolute fixed sticky hidden visible scroll solid dashed dotted double
transparent currentcolor inherit initial center left right top bottom middle baseline flex-start flex-end start end stretch space-between space-around space-evenly nowrap wrap normal pre pre-wrap pre-line row column row-reverse
column-reverse wrap-reverse bold italic uppercase lowercase capitalize underline ellipsis pointer default not-allowed border-box content-box inset repeat no-repeat repeat-x repeat-y cover contain ease ease-in ease-out ease-in-out linear
all both forwards infinite alternate white black red green minmax calc rgba rgb repeat translate translatex translatey scale rotate span dense tabular-nums var to fill clip x y opacity color background box-shadow border-color'''.split())-{'clip'}
def old_value(prop,v):
    if prop not in PROPS:return False
    if prop=='position' and v=='sticky':return False
    if prop in('justify-items','place-items','gap','row-gap','column-gap') and not re.fullmatch(r'[\d.]+(px|rem|em)?( [\d.]+(px|rem|em)?)?|normal|center|start|end|stretch',v):return False
    t=re.sub(r'#[0-9a-fA-F]{3,8}\b',' ',re.sub(r'"[^"]*"|\'[^\']*\'',' ',v));t=re.sub(r'--[\w-]+',' ',t)
    if '/' in t and prop not in('grid-column','grid-row','grid-area'):return False
    t=re.sub(r'(?<![\w-])-?(\d+\.?\d*|\.\d+)(px|rem|em|%|vw|vh|ms|s|deg|fr)?(?![\w])',' ',t)
    if re.search(r'[^\w\s,()+*./-]',t):return False
    return all(w.lower() in OKWORD for w in re.findall(r'[a-zA-Z][\w-]*',t))
def main():
    app=sys.argv[1];write='--write' in sys.argv;osm='--os' in sys.argv;me='omanik.php' if osm else 'dashboard.php'
    page=re.sub(r'<!--.*?-->','',open(app+'/'+me,encoding='utf-8').read(),flags=re.S)
    lvl=dict(os_files(app)) if osm else {}
    files=list(lvl) if osm else [os.path.basename(x) for x in re.findall(r'<link rel="stylesheet" href="(assets/[^"?]+\.css)',page)]
    others=''
    for f in glob.glob(app+'/*.php')+glob.glob(app+'/auth/*.php')+glob.glob(app+'/assets/*.js'):
        if not f.endswith(('/'+me,'kitchen-bundle-andmed-v20350.php')):others+=open(f,encoding='utf-8',errors='ignore').read()
    src={};R=[]
    for f in files:
        src[f]=open(app+'/assets/'+f,encoding='utf-8').read();R+=rules(src[f],f)
    rootcls=set()
    for r in R:
        for c in re.findall(r'(?:^|[\s,>])(?:html|body)((?:[.#\[:][\w="\'()-]+\]?)+)',r.sel):rootcls|=set(re.findall(r'[.#][\w-]+',c))
    rootcls|={'.'+x for m in re.findall(r'<(?:html|body)[^>]*class="([^"]*)"',page) for x in re.findall(r'[\w-]+',m)}
    # classes <body> always has, so a rule that asks for them asks for nothing
    ALWAYS={'.pp1861-owner','.os93'} if osm else set();LOGGED=ALWAYS|{'.hd59','.org67'} if osm else set()
    def bare(parts,always):return [(c,t,frozenset(x for x in si if x not in always) if t=='body' else si,pe) for c,t,si,pe in parts]
    def may(win,lose):
        if not osm:return True
        a,b=lvl[win.file],lvl[lose.file]
        return a=='' or a==b or a=='owner' and b!='' and not b.startswith('not ')
    def rooty(c):return c[1] in('html','body') or any(x in rootcls or x.startswith((':root','[')) for x in c[2]) or not(c[1] or c[2])
    W=collections.defaultdict(list)  # property -> possible winners
    for o,r in enumerate(R):
        r.o=o;r.sels=[parse_sel(r.sel[a:b].strip()) for a,b in top_split(r.sel,',')]
        r.fine=None not in r.sels and not re.search(r'::?(-webkit|-moz|-ms|focus-visible|focus-within|placeholder|marker|backdrop|is|where|has)',r.sel) and all(OLDPSEUDO.match(x) for s in r.sels if s for c in s[0] for x in c[2] if x[0]==':')
        r.safe='pappa' not in r.file and not any('supports' in c for c in r.cond)
        if r.fine and r.safe:
            for d in r.decls:
                if old_value(d[0],d[1]):
                    for s in r.sels:W[d[0]].append((d[2],s[1],o,s[0],frozenset(r.cond),r))
    # fast lookup: the last part of the winner must be a subset of the last part of the loser
    IX={}
    for p,l in W.items():
        ix=collections.defaultdict(list)
        for w in l:
            c=w[3][-1];key=min(c[2]) if c[2] else '<'+c[1]
            ix[key].append(w)
        IX[p]=ix
    dead=0;per=collections.Counter();why=[]
    for r in R:
        if 'pappa' in r.file or r.file in others or None in r.sels or any('print' in c for c in r.cond):continue
        for n,d in enumerate(r.decls):
            if d[0].startswith(('-','--')):continue
            names=[d[0],*OVER.get(d[0],())];allok=True;first=None
            for s in r.sels:
                last=s[0][-1];keys=set(last[2])|{'<'+last[1],'<'};hit=None
                for p in names:
                    for k in keys:
                        for w in IX.get(p,{}).get(k,()):
                            if w[2]==r.o:
                                continue
                            if (w[0],w[1],w[2])>(d[2],s[1],r.o) and w[4]<=frozenset(r.cond) and may(w[5],r) and covers(bare(w[3],ALWAYS if osm and (lvl[r.file]=='' or lvl[r.file].startswith('not ')) else LOGGED),s[0],rooty):hit=w;break
                        if hit:break
                    if hit:break
                if not hit:allok=False;break
                first=first or hit
            if allok:d[5]=True;dead+=1;per[r.file]+=1;why.append((r,d,first))
    total=sum(len(r.decls) for r in R);print('declarations',total,'always overridden',dead)
    for f,c in per.most_common():print('  ',f,c)
    if '--show' in sys.argv:
        import random;random.seed(4)
        for r,d,w in random.sample(why,min(25,len(why))):print('\n',r.file,r.cond,'\n  LOSES',r.sel[:150],'{',d[0],':',d[1],'!' if d[2] else '','}\n  WINS ',w[5].file,w[5].sel[:150],[x[:2]+[x[2]] for x in w[5].decls if x[0]==d[0] or x[0] in OVER.get(d[0],())][:2])
    if write:
        for f in files:
            s=src[f];cut=[]
            for r in R:
                if r.file!=f or not any(d[5] for d in r.decls):continue
                if all(d[5] for d in r.decls) and len(r.decls)==len([1 for a,b in top_split(mask(s)[r.b+1:r.end],';') if mask(s)[r.b+1+a:r.b+1+b].strip()]):
                    a=r.a
                    while a<r.b and s[a].isspace():a+=1
                    m=mask(s);a=r.a+len(m[r.a:r.b])-len(m[r.a:r.b].lstrip());cut.append((a,r.end+1))
                else:
                    for d in r.decls:
                        if d[5]:cut.append((d[3],min(d[4]+1,r.end)))
            if not cut:continue
            o='';p=0
            for a,b in sorted(cut):o+=s[p:a];p=b
            o+=s[p:]
            o=re.sub(r'(@(?:media|supports)[^{}]*)\{\s*\}','',o) if re.search(r'@(?:media|supports)[^{}]*\{\s*\}',mask(o)) else o
            o=re.sub(r'\n\s*\n(\s*\n)+','\n\n',o)
            open(app+'/assets/'+f,'w',encoding='utf-8').write(o);print(f,len(s),'->',len(o))
if __name__=="__main__":main()
