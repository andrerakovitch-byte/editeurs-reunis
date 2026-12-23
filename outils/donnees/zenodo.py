"""Les données ouvertes du site, en versions datées (23 déc. 2026).

Le script télécharge les fichiers de /donnees/ (CSV, JSON, UNIMARC, ONIX, QuickStatements), écrit un LISEZMOI qui
les décrit (en français et en anglais), et les met dans une archive datée. Avec --deposer et un jeton Zenodo
(variable d'environnement ZENODO_JETON, posé par André dans les secrets de GitHub), il dépose l'archive sur Zenodo :
la première fois un nouveau dépôt, ensuite une nouvelle version du même (--depot <numéro>), chacune avec son DOI, que
les chercheurs peuvent citer.

    python3 outils/donnees/zenodo.py --site https://… --licence etalab-2.0 --sortie donnees-ouvertes
    python3 outils/donnees/zenodo.py … --deposer [--depot 1234567] [--essai]

--essai dépose sur le bac à sable de Zenodo (sandbox.zenodo.org) : rien n'y est définitif.
"""

import argparse
import datetime
import hashlib
import json
import os
import sys
import urllib.error
import urllib.request
import zipfile

LICENCES = {
    'etalab-2.0': ('Licence Ouverte / Open Licence 2.0 (Etalab)', 'https://www.etalab.gouv.fr/licence-ouverte-open-licence/'),
    'odbl-1.0': ('Open Database License (ODbL) 1.0', 'https://opendatacommons.org/licenses/odbl/1-0/'),
}

AGENT = 'EditeursReunis-donnees/1.0 (+https://github.com/andrerakovitch-byte/editeurs-reunis)'


def lire(url, donnees=None, methode='GET', entetes=None):
    req = urllib.request.Request(url, data=donnees, method=methode, headers=dict({'User-Agent': AGENT}, **(entetes or {})))
    with urllib.request.urlopen(req, timeout=300) as r:
        return r.read()


def lisezmoi(index, licence, version, sommes):
    nom, lien = LICENCES[licence]
    site = index.get('site', '').rstrip('/')
    lignes = [
        '# Les Éditeurs réunis, YMCA-Press : les données du catalogue',
        '',
        f'Version du {version}. Licence : {nom} ({lien}).',
        '',
        'Le catalogue de la librairie Les Éditeurs réunis (Paris) et de la maison d’édition YMCA-Press, tel que le',
        f'site {site} le publie : les livres (éditions), les œuvres qu’ils publient et leurs traductions, les personnes',
        '(auteurs, traducteurs, intervenants), avec leurs identifiants dans les référentiels (Wikidata, BnF, VIAF, IdRef,',
        'ISNI, ISBN), et la source de chaque donnée (colonne « sources » des fichiers JSON).',
        '',
        f'Chaque fiche a un identifiant pérenne, qui ne change jamais : {site}/id/personne/<numéro>, /id/oeuvre/<numéro>,',
        '/id/traduction/<numéro>, /id/livre/<numéro> (colonne « uri »). Une fiche fondue dans une autre garde son identifiant, qui mène à la fiche',
        'gardée ; une fiche supprimée répond « 410 ». Ajouter « .json » à un identifiant donne ses données en JSON-LD.',
        '',
        f'Rapprocher une liste de noms ou de titres de ces fiches (OpenRefine) : {site}/wp-json/er/v1/rapprocher',
        '',
        '## Fichiers',
        '',
    ]
    for f in index.get('fichiers', []):
        lignes.append(f"- {f['nom']} : {f.get('description', '')} (SHA-256 {sommes.get(f['nom'], '?')})")
    lignes += [
        '',
        '---',
        '',
        '# Les Éditeurs réunis, YMCA-Press: catalogue data',
        '',
        f'Release of {version}. Licence: {nom} ({lien}).',
        '',
        'The catalogue of the Les Éditeurs réunis bookshop (Paris) and of the YMCA-Press publishing house: books',
        '(editions), the works they publish and their translations (IFLA LRM expressions), people (authors,',
        'translators, speakers), with their identifiers in',
        'Wikidata, the BnF, VIAF, IdRef, ISNI and ISBN. Every record has a persistent identifier (column “uri”):',
        f'{site}/id/<type>/<number>; append “.json” for JSON-LD. Reconciliation service (OpenRefine):',
        f'{site}/wp-json/er/v1/rapprocher',
        '',
    ]
    return '\n'.join(lignes)


def construire(site, licence, sortie):
    site = site.rstrip('/')
    index = json.loads(lire(site + '/donnees/'))
    version = datetime.date.today().isoformat()
    os.makedirs(sortie, exist_ok=True)
    archive = os.path.join(sortie, f'editeurs-reunis-donnees-{version}.zip')
    sommes = {}
    contenus = {}
    for f in index.get('fichiers', []):
        corps = lire(f['url'])
        contenus[f['nom']] = corps
        sommes[f['nom']] = hashlib.sha256(corps).hexdigest()
    with zipfile.ZipFile(archive, 'w', zipfile.ZIP_DEFLATED) as z:
        for nom, corps in contenus.items():
            z.writestr(nom, corps)
        z.writestr('LISEZMOI.md', lisezmoi(index, licence, version, sommes))
    print(f'{archive} : {len(contenus)} fichiers')
    return archive, version, index


def deposer(archive, version, licence, index, jeton, depot, essai):
    base = 'https://sandbox.zenodo.org/api' if essai else 'https://zenodo.org/api'
    auth = {'Authorization': 'Bearer ' + jeton}
    json_entetes = dict(auth, **{'Content-Type': 'application/json'})
    if depot:
        # Une nouvelle version du dépôt existant : un brouillon qui reprend les fichiers d'avant, qu'on remplace.
        r = json.loads(lire(f'{base}/deposit/depositions/{depot}/actions/newversion', b'', 'POST', auth))
        brouillon = json.loads(lire(r['links']['latest_draft'], entetes=auth))
        for f in brouillon.get('files', []):
            lire(f"{base}/deposit/depositions/{brouillon['id']}/files/{f['id']}", methode='DELETE', entetes=auth)
    else:
        brouillon = json.loads(lire(f'{base}/deposit/depositions', b'{}', 'POST', json_entetes))
    with open(archive, 'rb') as fh:
        lire(brouillon['links']['bucket'] + '/' + os.path.basename(archive), fh.read(), 'PUT', dict(auth, **{'Content-Type': 'application/octet-stream'}))
    site = index.get('site', '').rstrip('/')
    meta = {'metadata': {
        'title': 'Les Éditeurs réunis, YMCA-Press : catalogue (livres, œuvres, personnes)',
        'upload_type': 'dataset',
        'description': (
            '<p>Le catalogue de la librairie Les Éditeurs réunis (Paris) et de la maison d’édition YMCA-Press : livres, '
            'œuvres, personnes, avec leurs identifiants (Wikidata, BnF, VIAF, IdRef, ISNI, ISBN) et un identifiant '
            f'pérenne par fiche ({site}/id/…).</p><p>The catalogue of the Les Éditeurs réunis bookshop and of '
            'YMCA-Press: books, works and people, with their identifiers.</p>'
        ),
        'creators': [{'name': 'Les Éditeurs réunis'}],
        'license': licence,
        'version': version,
        'language': 'fre',
        'keywords': ['YMCA-Press', 'émigration russe', 'Russian emigration', 'bibliographie', 'catalogue', 'Soljenitsyne'],
        'related_identifiers': [{'identifier': site + '/', 'relation': 'isSupplementTo', 'resource_type': 'dataset'}],
        'access_right': 'open',
    }}
    lire(f"{base}/deposit/depositions/{brouillon['id']}", json.dumps(meta).encode(), 'PUT', json_entetes)
    publie = json.loads(lire(f"{base}/deposit/depositions/{brouillon['id']}/actions/publish", b'', 'POST', auth))
    print(f"Déposé : {publie.get('doi_url') or publie.get('links', {}).get('html')} (dépôt {publie.get('id')})")
    return publie


def main():
    a = argparse.ArgumentParser()
    a.add_argument('--site', required=True)
    a.add_argument('--licence', choices=sorted(LICENCES), required=True)
    a.add_argument('--sortie', default='donnees-ouvertes')
    a.add_argument('--deposer', action='store_true')
    a.add_argument('--depot', default='')
    a.add_argument('--essai', action='store_true')
    args = a.parse_args()
    archive, version, index = construire(args.site, args.licence, args.sortie)
    if not args.deposer:
        print('Archive prête ; rien de déposé (--deposer pour le faire).')
        return 0
    jeton = os.environ.get('ZENODO_JETON', '')
    if not jeton:
        print('Pas de jeton Zenodo (ZENODO_JETON) : archive prête, rien de déposé.')
        return 0
    try:
        deposer(archive, version, args.licence, index, jeton, args.depot, args.essai)
    except urllib.error.HTTPError as e:
        print(f'Zenodo refuse : {e.code} {e.read().decode(errors="replace")[:500]}')
        return 1
    return 0


if __name__ == '__main__':
    sys.exit(main())
