"""Les doublons du catalogue : les livres qui ont plusieurs fiches (17 déc. 2026, « vérifie les doublons », André).

Lancé par le workflow « Chercher les doublons » (.github/workflows/doublons.yml), depuis les machines de GitHub : il ne
lit que ce que tout le monde voit, l'API publique de WordPress et de WooCommerce et les fiches des livres. Le résultat
va dans un artefact du workflow, gardé un jour, jamais dans le dépôt (il contient le catalogue).

Pour chaque livre en vente : le titre, les auteurs, la langue, le rayon, le prix, le stock, la couverture, et sur sa
fiche l'ISBN, l'éditeur, la collection, la parution et le nombre de pages. Puis quatre recoupements :
- le même ISBN sur plusieurs fiches ;
- le même titre et les mêmes auteurs (à l'écriture près : accents, ё, ponctuation) ;
- le même titre avec des auteurs différents ou absents ;
- la même image de couverture.
Un groupe de même titre et mêmes auteurs est « identique » quand rien ne distingue les fiches (ISBN, éditeur, année,
langue, pages, neuf ou d'occasion : égaux ou absents), sinon ce sont peut-être d'autres éditions, à regarder.

    python3 outils/doublons.py --site https://editeursreunis.kinsta.cloud --sortie doublons
"""

import argparse
import concurrent.futures
import html
import json
import re
import time
import unicodedata
import urllib.error
import urllib.request
from collections import defaultdict

from bs4 import BeautifulSoup

AGENT = 'Mozilla/5.0 (recherche des doublons, editeurs-reunis)'
CHAMPS_FICHE = {
    'ISBN': 'isbn',
    'Éditeur': 'editeur',
    'Collection': 'collection',
    'Parution': 'parution',
    'Pages': 'pages',
    'Format': 'format',
    'Traduction': 'traduction',
}


def lire(url, essais=3):
    for n in range(essais):
        try:
            req = urllib.request.Request(url, headers={'User-Agent': AGENT})
            with urllib.request.urlopen(req, timeout=60) as r:
                return r.read().decode('utf-8', 'replace'), dict(r.headers)
        except urllib.error.HTTPError as e:
            if e.code in (400, 404):
                return None, {}
            time.sleep(2 + 3 * n)
        except Exception:  # noqa: BLE001 — un réseau qui hoquette : on réessaie
            time.sleep(2 + 3 * n)
    return None, {}


def pages_api(url_de):
    """Toutes les pages d'une route, 100 par 100 (le total vient de l'en-tête X-WP-TotalPages)."""
    elements, page = [], 1
    while True:
        texte, entetes = lire(url_de(page))
        if texte is None:
            break
        lot = json.loads(texte)
        if not lot:
            break
        elements += lot
        total = int(entetes.get('X-WP-TotalPages') or entetes.get('x-wp-totalpages') or page)
        if page >= total:
            break
        page += 1
    return elements


def cle(texte):
    """Un texte ramené à sa forme de comparaison : minuscules, sans accents, ё = е, sans ponctuation."""
    t = html.unescape(texte or '').lower().replace('ё', 'е')
    t = ''.join(c for c in unicodedata.normalize('NFKD', t) if not unicodedata.combining(c))
    t = re.sub(r'[^\w]+', ' ', t)
    return ' '.join(t.split())


def chiffres_isbn(texte):
    return re.sub(r'[^0-9Xx]', '', texte or '').upper()


def nom_image(src):
    """Le nom du fichier de la couverture, sans la taille ni les suffixes que WordPress ajoute."""
    if not src:
        return ''
    nom = src.split('?')[0].rsplit('/', 1)[-1].lower()
    nom = re.sub(r'-\d+x\d+(?=\.\w+$)', '', nom)
    nom = re.sub(r'-(scaled|e\d+)(?=\.\w+$)', '', nom)
    nom = re.sub(r'-\d(?=\.\w+$)', '', nom)
    return nom


def lire_fiche(livre):
    texte, _ = lire(livre['lien'])
    if texte is None:
        return {'fiche_lue': False}
    soupe = BeautifulSoup(texte, 'html.parser')
    res = {'fiche_lue': True}
    for p in soupe.select('p.er-fiche-champ'):
        libelle = p.select_one('.er-fiche-champ__libelle')
        if not libelle:
            continue
        nom = libelle.get_text(strip=True)
        libelle.extract()
        if nom in CHAMPS_FICHE:
            res[CHAMPS_FICHE[nom]] = ' '.join(p.get_text(' ', strip=True).split())
    return res


def distinct(livres, champ, f=lambda v: v):
    """Les valeurs non vides d'un champ dans un groupe, ramenées à leur forme de comparaison."""
    return {f(str(livre.get(champ) or '')) for livre in livres if str(livre.get(champ) or '').strip()}


def main():
    p = argparse.ArgumentParser()
    p.add_argument('--site', default='https://editeursreunis.kinsta.cloud')
    p.add_argument('--sortie', default='doublons')
    p.add_argument('--fils', type=int, default=6)
    a = p.parse_args()
    site = a.site.rstrip('/')

    # Les livres en vente (le catalogue visible : les billets des rencontres, cachés, n'y sont pas).
    vitrine = pages_api(lambda n: f'{site}/wp-json/wc/store/v1/products?per_page=100&page={n}')
    print(f'{len(vitrine)} livres dans le catalogue', flush=True)
    # Leurs classements (auteurs, langue, éditeur, rayons), par l'API de WordPress.
    classes = {
        x['id']: x
        for x in pages_api(
            lambda n: f'{site}/wp-json/wp/v2/product?per_page=100&page={n}'
            '&_fields=id,auteur,langue,er_editeur,product_cat,lang'
        )
    }
    noms = {}
    for tax in ('auteur', 'langue', 'er_editeur', 'product_cat'):
        for t in pages_api(lambda n, tax=tax: f'{site}/wp-json/wp/v2/{tax}?per_page=100&page={n}&_fields=id,name'):
            noms[(tax, t['id'])] = html.unescape(t['name'])

    livres = []
    for v in vitrine:
        c = classes.get(v['id'], {})
        prix = v.get('prices') or {}
        unite = int(prix.get('currency_minor_unit') or 2)
        livres.append(
            {
                'id': v['id'],
                'titre': html.unescape(v.get('name') or ''),
                'lien': v.get('permalink'),
                'sku': v.get('sku') or '',
                'prix': int(prix['price']) / 10**unite if prix.get('price') else None,
                'en_stock': v.get('is_in_stock'),
                'image': (v.get('images') or [{}])[0].get('src', ''),
                'mentions': sorted(html.unescape(t.get('name') or '') for t in v.get('tags') or []),
                'auteurs': sorted(noms.get(('auteur', i), str(i)) for i in c.get('auteur') or []),
                'auteurs_ids': sorted(c.get('auteur') or []),
                'langues': sorted(noms.get(('langue', i), str(i)) for i in c.get('langue') or []),
                'editeurs': sorted(noms.get(('er_editeur', i), str(i)) for i in c.get('er_editeur') or []),
                'rayons': sorted(noms.get(('product_cat', i), str(i)) for i in c.get('product_cat') or []),
                'lang_site': c.get('lang') or '',
            }
        )

    with concurrent.futures.ThreadPoolExecutor(a.fils) as pool:
        for n, (livre, fiche) in enumerate(zip(livres, pool.map(lire_fiche, livres)), 1):
            livre.update(fiche)
            if n % 100 == 0:
                print(f'  {n} fiches lues', flush=True)

    deja = set()  # les paires déjà rangées dans un groupe plus sûr

    def groupes(cle_de, min_taille=2):
        par = defaultdict(list)
        for livre in livres:
            k = cle_de(livre)
            if k:
                par[k].append(livre)
        return [g for g in par.values() if len(g) >= min_taille]

    def ranger(g):
        ids = tuple(sorted(x['id'] for x in g))
        nouveau = ids not in deja
        deja.add(ids)
        return nouveau

    def resume(g):
        return [
            {
                k: x.get(k)
                for k in (
                    'id', 'titre', 'auteurs', 'langues', 'editeurs', 'parution', 'isbn', 'sku', 'pages', 'prix', 'mentions',
                    'en_stock', 'image', 'lien',
                )
            }
            for x in sorted(g, key=lambda x: x['id'])
        ]

    resultat = {'livres': len(livres), 'meme_isbn': [], 'identiques': [], 'autres_editions': [], 'meme_titre': [],
                'meme_couverture': []}

    for g in groupes(lambda x: chiffres_isbn(x.get('isbn')) if len(chiffres_isbn(x.get('isbn'))) >= 10 else ''):
        ranger(g)
        resultat['meme_isbn'].append(resume(g))

    for g in groupes(lambda x: cle(x['titre']) + '|' + ','.join(map(str, x['auteurs_ids'])) if cle(x['titre']) else ''):
        if not ranger(g):
            continue
        differences = [
            champ
            for champ, valeurs in (
                ('isbn', distinct(g, 'isbn', chiffres_isbn)),
                ('éditeur', distinct(g, 'editeur', cle) | {cle(e) for x in g for e in x['editeurs']}),
                ('parution', distinct(g, 'parution', cle)),
                ('pages', distinct(g, 'pages', cle)),
                ('langue', {','.join(x['langues']) for x in g if x['langues']}),
                ('état', {'occasion' if any(cle(m) == 'occasion' for m in x['mentions']) else 'neuf' for x in g}),
            )
            if len(valeurs) > 1
        ]
        (resultat['autres_editions'] if differences else resultat['identiques']).append(
            {'differences': differences, 'fiches': resume(g)}
        )

    for g in groupes(lambda x: cle(x['titre'])):
        if len({tuple(x['auteurs_ids']) for x in g}) > 1 and ranger(g):
            resultat['meme_titre'].append(resume(g))

    for g in groupes(lambda x: nom_image(x['image'])):
        if ranger(g):
            resultat['meme_couverture'].append(resume(g))

    with open(f'{a.sortie}.json', 'w', encoding='utf-8') as f:
        json.dump(resultat, f, ensure_ascii=False, indent=1)

    lues = sum(1 for x in livres if x.get('fiche_lue'))
    print(f'\n{len(livres)} livres, {lues} fiches lues.')
    for nom, titre in (
        ('meme_isbn', 'Même ISBN'),
        ('identiques', 'Même titre, mêmes auteurs, rien ne les distingue'),
        ('autres_editions', 'Même titre, mêmes auteurs, mais une différence (autres éditions ?)'),
        ('meme_titre', 'Même titre, auteurs différents ou absents'),
        ('meme_couverture', 'Même couverture'),
    ):
        print(f'- {titre} : {len(resultat[nom])} groupes')


if __name__ == '__main__':
    main()
