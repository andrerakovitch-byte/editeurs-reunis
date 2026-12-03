"""Rapatrie les affiches des rencontres de la bêta (l'image de chaque fiche Événement), pour les canevas de travail.

Tourne dans un workflow GitHub (`.github/workflows/affiches.yml`) : la bêta n'est pas joignable depuis l'espace de travail
de Claude. Lit l'API publique de WordPress (/wp-json/wp/v2/er_evenement), garde les rencontres qui commencent à partir
d'une date, et enregistre pour chacune son affiche (la taille « large », dans son format) et ses données dans
sortie/affiches.json. Pour une rencontre filmée, l'image de chacune de ses vidéos YouTube (celle que YouTube montre avant
la lecture) va dans sortie/videos. Le résultat va sur la branche à part « affiches », jamais sur main. Ce ne sont que des
images publiques.

    python3 outils/affiches_beta.py 2026-01-01
"""
import json
import os
import re
import sys
import time
import urllib.error
import urllib.request

BETA = 'https://editeursreunis.kinsta.cloud'
SORTIE = 'sortie'
AGENT = 'Mozilla/5.0 (compatible; editeurs-reunis-affiches/1.0; +https://github.com/andrerakovitch-byte/editeurs-reunis)'


def lire(url):
    time.sleep(0.5)
    req = urllib.request.Request(url, headers={'User-Agent': AGENT})
    with urllib.request.urlopen(req, timeout=60) as r:
        return r.read()


def rencontres():
    """Toutes les rencontres, cent par page, avec leur image (_embed)."""
    toutes, page = [], 1
    while True:
        url = (f'{BETA}/wp-json/wp/v2/er_evenement?per_page=100&page={page}&_embed=wp:featuredmedia,wp:term'
               '&_fields=id,slug,link,title,excerpt,content,meta,featured_media,_links,_embedded')
        try:
            lot = json.loads(lire(url))
        except urllib.error.HTTPError as erreur:
            if erreur.code == 400:  # au-delà de la dernière page
                break
            raise
        if not lot:
            break
        toutes += lot
        page += 1
    return toutes


YOUTUBE = re.compile(r'(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|live/|shorts/))([A-Za-z0-9_-]{11})')


def images_videos(slug, liens):
    """Les images des vidéos YouTube d'une rencontre (la plus grande que YouTube ait), dans sortie/videos."""
    images = []
    for rang, ligne in enumerate(l for l in str(liens or '').splitlines() if l.strip()):
        trouve = YOUTUBE.search(ligne)
        if not trouve:
            continue
        for taille in ('maxresdefault', 'sddefault', 'hqdefault'):
            try:
                octets = lire(f'https://i.ytimg.com/vi/{trouve.group(1)}/{taille}.jpg')
            except Exception:  # pas d'image de cette taille : la suivante
                continue
            fichier = f'{slug[:80]}-{rang + 1}.jpg'
            open(os.path.join(SORTIE, 'videos', fichier), 'wb').write(octets)
            images.append({'fichier': fichier, 'youtube': trouve.group(1), 'taille': taille})
            break
    return images


def termes(e):
    """Les classements d'une rencontre (intervenants, cycle, sujets…), par taxinomie : {'er_intervenant': ['…']}."""
    par_taxinomie = {}
    for groupe in (e.get('_embedded') or {}).get('wp:term') or []:
        for terme in groupe:
            par_taxinomie.setdefault(terme.get('taxonomy'), []).append(terme.get('name'))
    return par_taxinomie


def main(depuis):
    os.makedirs(os.path.join(SORTIE, 'affiches'), exist_ok=True)
    os.makedirs(os.path.join(SORTIE, 'videos'), exist_ok=True)
    resultat = []
    for e in rencontres():
        meta = e.get('meta') or {}
        debut = meta.get('er_debut') or ''
        if debut and debut[:10] < depuis:
            continue
        media = ((e.get('_embedded') or {}).get('wp:featuredmedia') or [None])[0] or {}
        image = None
        if media.get('source_url'):
            details = media.get('media_details') or {}
            tailles = details.get('sizes') or {}
            choix = tailles.get('large') or tailles.get('medium_large') or {
                'source_url': media['source_url'], 'width': details.get('width'), 'height': details.get('height')}
            extension = os.path.splitext(choix['source_url'].split('?')[0])[1].lower() or '.jpg'
            fichier = e['slug'][:90] + extension
            try:
                open(os.path.join(SORTIE, 'affiches', fichier), 'wb').write(lire(choix['source_url']))
                image = {'fichier': fichier, 'largeur': choix.get('width'), 'hauteur': choix.get('height')}
            except Exception as erreur:  # une image manquante n'arrête pas les autres
                image = {'erreur': str(erreur)}
        resultat.append({'id': e['id'], 'slug': e['slug'], 'titre': (e.get('title') or {}).get('rendered', ''),
                         'lien': e.get('link'), 'debut': debut, 'image': image,
                         'videos': images_videos(e['slug'], meta.get('er_videos')),
                         # Le texte de la fiche, ses métadonnées et ses classements (intervenants, cycle, sujets) : les
                         # canevas montrent les vrais textes, pas des résumés.
                         'chapo': (e.get('excerpt') or {}).get('rendered', ''), 'texte': (e.get('content') or {}).get('rendered', ''),
                         'meta': {k: v for k, v in meta.items() if k.startswith('er_')},
                         'termes': termes(e)})
    resultat.sort(key=lambda x: x['debut'] or '', reverse=True)
    json.dump(resultat, open(os.path.join(SORTIE, 'affiches.json'), 'w'), ensure_ascii=False, indent=1)
    print(len(resultat), 'rencontres depuis', depuis, ';', sum(1 for x in resultat if x['image'] and 'fichier' in x['image']), 'affiches', ';', sum(len(x['videos']) for x in resultat), 'images de vidéos')


if __name__ == '__main__':
    main(sys.argv[1] if len(sys.argv) > 1 else '2026-01-01')
