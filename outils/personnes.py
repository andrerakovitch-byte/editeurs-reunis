"""L'état des biographies : pour chaque personne du site, si elle a sa biographie, et combien de fois elle revient.

Lancé par le workflow « Recenser les personnes » (.github/workflows/personnes.yml), depuis les machines de GitHub :
il ne lit que ce que tout le monde voit, l'API publique de WordPress et les pages des personnes. Le résultat va dans un
artefact du workflow, gardé un jour, jamais dans le dépôt.

Pour chaque personne (la taxonomie « auteur ») :
- son nom, son adresse, sa présentation courte (le champ « Description ») ;
- sa biographie : la page s'ouvre comme un article (#biographie), ou seulement sa tête ;
- ses livres à la librairie (le compte de WordPress, ses livres seulement) ;
- sur sa page, le nombre de cartes de chaque partie : ses traductions, préfaces, contributions…, et ce qui l'entoure
  (« Autour de… », « Au centre », « Écouter, regarder », « Dans le journal », « À lire sur le site »). Ces parties
  sont plafonnées par le site (12 livres autour, 24 rencontres, 24 vidéos, 12 articles) : un plafond atteint se lit
  « 12 et plus » ;
- ses livres chez YMCA-Press, si l'API des livres le dit.

    python3 outils/personnes.py --site https://editeursreunis.kinsta.cloud --sortie personnes
"""

import argparse
import concurrent.futures
import json
import re
import sys
import time
import urllib.error
import urllib.request

from bs4 import BeautifulSoup

AGENT = 'Mozilla/5.0 (recensement des personnes, editeurs-reunis)'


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


def tout(site, chemin, champs):
    """Toutes les pages d'une route de l'API, 100 par 100."""
    elements, page = [], 1
    while True:
        texte, entetes = lire(f'{site}/wp-json/wp/v2/{chemin}?per_page=100&page={page}&_fields={champs}')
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


def nombre_de_cartes(tag):
    """Les cartes d'une partie : les éléments de sa première liste."""
    liste = tag.find(['ul', 'ol']) if tag else None
    return len(liste.find_all('li', recursive=False)) if liste else 0


def lire_page(personne):
    texte, _ = lire(personne['link'])
    res = {'page_lue': texte is not None}
    if texte is None:
        return res
    soupe = BeautifulSoup(texte, 'html.parser')
    res['biographie'] = soupe.select_one('#biographie') is not None
    chapo = soupe.select_one('.er-pb2 .er-en-chapo, .er-pb2 .er-pb2-chapo, .er-en-chapo')
    res['chapo_affiche'] = bool(chapo and chapo.get_text(strip=True))
    # Les rôles : chaque titre « Ses traductions »…, et la première liste qui le suit.
    roles = {}
    for h2 in soupe.select('h2.er-auteur-livres-role'):
        suite = h2.find_next(['ul', 'ol'])
        roles[h2.get_text(strip=True)] = len(suite.find_all('li', recursive=False)) if suite else 0
    res['roles'] = roles
    autour = {}
    for section in soupe.select('section.er-autour-section'):
        cle = (section.get('id') or '').replace('er-autour-', '')
        autour[cle] = nombre_de_cartes(section)
    res['autour'] = autour
    return res


def main():
    p = argparse.ArgumentParser()
    p.add_argument('--site', default='https://editeursreunis.kinsta.cloud')
    p.add_argument('--sortie', default='personnes')
    p.add_argument('--fils', type=int, default=6)
    a = p.parse_args()
    site = a.site.rstrip('/')

    personnes = tout(site, 'auteur', 'id,name,slug,count,description,link')
    print(f'{len(personnes)} personnes dans la taxonomie « auteur »', flush=True)

    # Les livres et leur éditeur, si l'API les montre : pour compter les livres d'YMCA-Press de chacun.
    ymca = {}
    editeurs = tout(site, 'er_editeur', 'id,name,slug')
    ids_ymca = {e['id'] for e in editeurs if re.search(r'ymca|имка', e['name'], re.I)}
    livres = tout(site, 'product', 'id,auteur,er_editeur') if ids_ymca else []
    for livre in livres:
        if ids_ymca & set(livre.get('er_editeur') or []):
            for aid in livre.get('auteur') or []:
                ymca[aid] = ymca.get(aid, 0) + 1
    print(f'{len(livres)} livres lus par l’API, éditeurs YMCA-Press : {sorted(ids_ymca)}', flush=True)

    resultats = []
    with concurrent.futures.ThreadPoolExecutor(a.fils) as pool:
        for n, (personne, page) in enumerate(zip(personnes, pool.map(lire_page, personnes)), 1):
            resultats.append({
                'id': personne['id'],
                'nom': personne['name'],
                'slug': personne['slug'],
                'adresse': personne['link'],
                'livres': personne.get('count', 0),
                'livres_ymca_site': ymca.get(personne['id'], 0),
                'presentation': bool(re.sub(r'<[^>]+>', '', personne.get('description') or '').strip()),
                **page,
            })
            if n % 100 == 0:
                print(f'{n} pages lues', flush=True)

    with open(f'{a.sortie}.json', 'w', encoding='utf-8') as f:
        json.dump(resultats, f, ensure_ascii=False, indent=1)
    bios = sum(1 for r in resultats if r.get('biographie'))
    print(f'{len(resultats)} personnes, {bios} avec leur biographie, {sum(1 for r in resultats if r["presentation"])} avec une présentation')
    return 0


if __name__ == '__main__':
    sys.exit(main())
