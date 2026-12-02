"""outils/feuilles.py : la feuille assemblée dit la même chose que les sources ; l'élagage ne retire que des
déclarations qu'une autre remplace toujours."""
import pathlib
import re

import feuilles as F

CSS = pathlib.Path(__file__).resolve().parents[2] / 'theme/editeurs-reunis/assets/css'


def contenu(texte):
    """Chaque déclaration avec sa règle et son contexte, dans l'ordre."""
    return [(r.contexte(), r.entete, d.propriete, d.valeur) for r in F.regles(F.analyser(texte)) for d in r.declarations]


def elaguer(texte):
    mortes = F.remplacees({'a.css': texte}).get('a.css', [])
    return F.elaguer_texte(texte, mortes)


def test_assemblee_comme_les_sources():
    sources = F.lire(CSS)
    assemblee = ''.join(F.sans_commentaires(t) for t in sources.values())
    assert contenu(assemblee) == contenu(''.join(sources.values()))
    assert '/*' not in assemblee.replace('"/*', '')


def test_chaines_et_adresses_respectees():
    texte = '.a { content: "/* pas un commentaire */"; background: url(data:image/svg+xml;utf8,<svg/>); }\n'
    assert F.sans_commentaires(texte).strip() == texte.strip()
    assert [d.propriete for r in F.regles(F.analyser(texte)) for d in r.declarations] == ['content', 'background']


def test_remplacee_plus_loin():
    texte = '.a {\n\tcolor: red;\n\tmargin: 0;\n}\n\n.a {\n\tcolor: blue;\n}\n'
    assert elaguer(texte) == '.a {\n\tmargin: 0;\n}\n\n.a {\n\tcolor: blue;\n}\n'


def test_regle_videe_avec_son_commentaire():
    texte = '.b { margin: 0; }\n\n/* La couleur. */\n.a {\n\tcolor: red;\n}\n\n.a { color: blue; }\n'
    assert elaguer(texte) == '.b { margin: 0; }\n\n.a { color: blue; }\n'


def test_gardees():
    gardees = [
        '.a { color: red; color: blue; }',                                     # un repli dans la même règle
        '.a { color: red; }\n@media (min-width: 50em) { .a { color: blue; } }',  # un contexte plus étroit
        '.a { color: red !important; }\n.a { color: blue; }',                  # moins importante
        '.a { height: 100vh; }\n.a { height: 100dvh; }',                       # une valeur qu'on peut refuser
        '.a { color: red; }\n.a:has(b), .a { color: blue; }',                  # un sélecteur qu'on peut refuser
        '.a, .b { color: red; }\n.a { color: blue; }',                         # .b la garde
        '@keyframes x { from { opacity: 0; } }\n@keyframes x { from { opacity: 1; } }',
    ]
    for texte in gardees:
        assert elaguer(texte) == texte, texte


def test_contexte_plus_large():
    texte = '@media (min-width: 50em) {\n\t.a { color: red; }\n}\n.a { color: blue; }\n'
    assert elaguer(texte) == '.a { color: blue; }\n'


def test_adresses_relatives_depuis_la_feuille_du_site():
    """La feuille assemblée (le chemin du workflow) trouve les polices que les sources désignent par ../fonts/."""
    racine = CSS.parents[3]
    flux = (racine / '.github/workflows/kinsta.yml').read_text(encoding='utf-8')
    sortie = racine / re.search(r'feuilles\.py assembler \S+ (\S+)', flux).group(1)
    for texte in F.lire(CSS).values():
        for adresse in re.findall(r'url\(["\']?(\.\./[^"\')]+)', texte):
            assert (sortie.parent / adresse).resolve().is_file(), adresse
