"""Construit netlify_deploy (version statique, sans PHP ni boutique) depuis la copie maîtresse."""
import os, re, shutil, sys
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'netlify_deploy')
TMP = OUT + '_new'
SKIP_DIRS = {'ena_img', 'api', 'espace', 'sql', 'netlify_deploy', 'netlify_deploy_new', '_tools', '.claude', '.git', '_deploy'}
SKIP_EXT = {'.php', '.md', '.txt', '.pdf', '.zip', '.sql', '.bak'}
SKIP_FILES = {'ena.css', 'ena.js', 'style.css', 'app.js', 'data.js', 'gpe-override.css', 'online-school.css', 'translations.js', 'rapport-securite-servicepublic.html', 'carte-ppc.html', 'paiement-test.html'}
PATTERNS = [
    re.compile(r'<li><a href="(?:\.\./)?catalogue\.php">Cours en ligne</a></li>'),
    re.compile(r'<a href="(?:\.\./)?catalogue\.php">Cours en ligne</a>'),
    re.compile(r'<a class="sw-link" href="(?:\.\./)?catalogue\.php">.*?</a>', re.S),
    re.compile(r'<a class="sw-drawer-link" href="(?:\.\./)?catalogue\.php">.*?</a>', re.S),
    re.compile(r'<a class="sw-cart" href="(?:\.\./)?panier\.php".*?</a>', re.S),
    re.compile(r'<script src="(?:\.\./)?js/boutique\.js[^"]*"></script>\n?'),
]
if os.path.exists(TMP): shutil.rmtree(TMP)
n_html = 0
for dp, dns, fns in os.walk(ROOT):
    rel = os.path.relpath(dp, ROOT)
    dns[:] = [d for d in dns if not (d in SKIP_DIRS or d.startswith('backup_') or d.startswith('_reference') or d.startswith('.'))]
    for fn in fns:
        if os.path.splitext(fn)[1].lower() in SKIP_EXT or fn in SKIP_FILES: continue
        src = os.path.join(dp, fn); dst = os.path.join(TMP, rel, fn)
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        if fn.endswith('.html'):
            s = open(src, encoding='utf-8').read()
            for p in PATTERNS: s = p.sub('', s)
            open(dst, 'w', encoding='utf-8', newline='').write(s); n_html += 1
        else:
            shutil.copy2(src, dst)
left = []
for dp, _, fns in os.walk(TMP):
    for fn in fns:
        if fn.endswith('.html'):
            t = open(os.path.join(dp, fn), encoding='utf-8').read()
            for m in re.findall(r'(?:href|src|action)="([^"]*\.php[^"]*)"', t): left.append((os.path.relpath(os.path.join(dp, fn), TMP), m))
print('pages html:', n_html)
print('liens .php restants:', sorted(set(left)))
