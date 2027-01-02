# 21.1.10: long lists of Robinsoni OS stand in two columns on a computer. Source check: the rules and the markup they hang on. Runs without the server.
import os,re
A=os.path.dirname(os.path.abspath(__file__));P=os.path.join(A,'..','..','app','peetripizza')
rd=lambda f:open(os.path.join(P,f),encoding='utf-8').read()
res=[]
def check(name,cond,info=''):
    res.append(bool(cond));print(('PASS ' if cond else 'FAIL ')+name+('' if cond else '  -> '+str(info)[:300]))
css=rd('assets/os-telefon-v206500.css');two='grid-template-columns:repeat(2,minmax(0,1fr))'
php=''.join(rd('auth/'+f) for f in sorted(os.listdir(P+'/auth')) if f.startswith('os-') and f.endswith('.php'))+rd('omanik.php')
for cls,name in(('kb47l','Kaebused'),('fr280-list','Lepingud, Tarnijad, Koolitus'),('av95','Partnerid'),('al96','Arved'),('l72','Kes toob')):
    rules=[m for m in re.findall(r'[^{}]*\{[^{}]*\}',css) if re.search(r'\.'+cls+r'(?![\w-])',m.split('{')[0]) and two in m]
    check(name+': two columns rule',rules)
    check(name+': large text keeps one column',rules and all(':not(.tx2)' in r for r in rules),rules)
    check(name+': the page still uses the class',re.search(r'class="[^"]*\b'+cls+r'(?![\w-])',php))
check('a year heading keeps the whole row',re.search(r'\.yr94\{grid-column:1/-1\}',css) and 'yr94' in php)
check('no two columns on a phone',not re.search(r'@media\(max-width:\d+px\)\{[^@]*(kb47l|al96|\.l72):?[^{]*\{[^}]*repeat\(2',css))
check('Köögile: «Kustuta» at the end of the task',re.search(r'\.tasks81 \.tt81>form\{grid-column:2',css) and 'tt81' in php)
check('tablet: two columns from 721 px, Kaebused from 1020 px',re.search(r'@media\(min-width:721px\)\{[^@]*\.fr280-list',css) and re.search(r'@media\(min-width:1020px\)\{[^@]*ul\.kb47l',css))
check('tablet: a group of Seaded stays whole',re.search(r'@media\(min-width:721px\) and \(max-width:899px\)\{[^@]*columns:2[^@]*nth-of-type\(3\)\{break-before:column',css))
check('the page asks for the new styles',re.search(r'os-telefon-v206500\.css\?v=21\.(1\.[89]|1\.\d\d|[2-9])',rd('omanik.php')))
print('ALL OK' if all(res) else 'FAILED');raise SystemExit(0 if all(res) else 1)
