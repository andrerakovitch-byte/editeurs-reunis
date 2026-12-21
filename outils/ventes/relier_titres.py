"""La table des titres des ventes Wix : chaque nom de l'export des commandes relié à la fiche de la librairie.

    python3 outils/ventes/relier_titres.py Commandes.csv catalog_products.csv wc-product-export.csv

Complète outils/ventes/titres.tsv (nom Wix → référence WIX-…), sans toucher aux lignes déjà là, et écrit à côté de
l'export des commandes titres-a-revoir.md : les rapprochements douteux, à confirmer avant de les ajouter, et les titres
restés sans fiche, qui deviendront des lignes libres. Ce relevé compte des ventes : il ne va pas dans le dépôt.

Dans l'ordre, et seulement quand un seul livre convient :
1. le nom exact du produit dans le catalogue Wix (catalog_products.csv), dont l'identifiant donne la référence ;
2. le même nom ramené à sa clé (accents, translittération, tirets courts ou longs, ponctuation) ;
3. le nom de la page Wix gardé dans la fiche (er_wix_slug, dans l'export de la boutique avec ses métadonnées) ;
4. le titre et les auteurs de la fiche, ramenés à la même clé, puis les mêmes mots dans un autre ordre ;
5. sinon, le plus proche au-delà d'un seuil, mis de côté à trancher.
Quand plusieurs éditions portent le même nom (« Le Maître et Marguerite »), chaque vente va à celle de son prix (le plus
proche, à défaut) : la table a alors une ligne par prix, « nom<TAB>référence<TAB>prix ».
Une fiche fondue dans une autre (inc/doublons.php) mène à celle qu'on a gardée.
"""
import argparse
import collections
import csv
import difflib
import re
import unicodedata
from pathlib import Path

TABLE = Path(__file__).with_name('titres.tsv')
# Les fiches fondues dans une autre (plugin/er-librairie/inc/doublons.php) : la fondue → la gardée.
FONDUES = {'WIX-22EADC63': 'WIX-8B22F871', 'WIX-BED1DC08': 'WIX-09B0F62B'}
SEUIL_DOUTEUX = 0.86

CYR = {'щ': 'shch', 'ж': 'zh', 'х': 'kh', 'ц': 'ts', 'ч': 'ch', 'ш': 'sh', 'ю': 'yu', 'я': 'ya', 'ё': 'e', 'й': 'i',
       'ы': 'y', 'э': 'e', 'ь': '', 'ъ': '', 'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'е': 'e', 'з': 'z',
       'и': 'i', 'к': 'k', 'л': 'l', 'м': 'm', 'н': 'n', 'о': 'o', 'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'у': 'u',
       'ф': 'f', 'і': 'i', 'ї': 'i', 'є': 'e', 'ґ': 'g'}


def cle(t):
    """La clé de comparaison, comme er_cle_recherche() de l'extension (et outils/catalogue/convertir.py)."""
    t = (t or '').lower()
    t = ''.join(CYR.get(c, c) for c in t)
    t = unicodedata.normalize('NFKD', t).encode('ascii', 'ignore').decode()
    t = re.sub(r'[^a-z0-9]+', ' ', t)
    for a, b in (('shch', 'ch'), ('chtch', 'ch'), ('tch', 'ch'), ('sch', 'ch'), ('sh', 'ch'), ('zh', 'j'), ('kh', 'h'),
                 ('ph', 'f'), ('x', 'ks'), ('w', 'v'), ('qu', 'k'), ('ou', 'u'), ('y', 'i')):
        t = t.replace(a, b)
    t = re.sub(r'gu(?=[ei])', 'g', t).replace('ie', 'e').replace('ii', 'i')
    t = re.sub(r'([a-z])\1+', r'\1', t)
    t = re.sub(r'e\b', '', t)
    return re.sub(r'\s+', ' ', t).strip()


def lire(chemin):
    with open(chemin, encoding='utf-8-sig', newline='') as f:
        return list(csv.DictReader(f))


def reference_wix(handle):
    """La référence d'un produit Wix, comme outils/catalogue/convertir.py : WIX- et le début de son identifiant."""
    return 'WIX-' + handle.replace('Product_', '')[:8].upper()


def prix(v):
    """Un prix de l'un ou l'autre export (« 22,9 », « 22.90 ») ; None s'il manque."""
    v = (v or '').strip().replace(',', '.')
    return round(float(v), 2) if v else None


def mots(t):
    """Les mots de la clé, dans n'importe quel ordre (« Николай Гумилев » et « Гумилев Николай »)."""
    return ' '.join(sorted(cle(t).split()))


def unique(index, k):
    refs = index.get(k, set())
    return next(iter(refs)) if len(refs) == 1 else None


def relier(noms, wix, boutique):
    """Les noms des ventes → (référence, comment) ; référence vide quand rien de sûr."""
    sur_le_site = {r['UGS'].strip() for r in boutique if r['UGS'].strip()}

    def vivante(ref):
        ref = FONDUES.get(ref, ref)
        return ref if ref in sur_le_site else None

    exact, par_cle = collections.defaultdict(set), collections.defaultdict(set)
    for p in wix:
        if p['fieldType'] != 'PRODUCT':
            continue
        ref = vivante(reference_wix(p['handle']))
        if ref:
            exact[p['name'].strip()].add(ref)
            par_cle[cle(p['name'])].add(ref)
    par_page, par_fiche, par_mots = (collections.defaultdict(set) for _ in range(3))
    for r in boutique:
        ref = r['UGS'].strip()
        if not ref:
            continue
        if r.get('Méta : er_wix_slug', '').strip():
            par_page[cle(r['Méta : er_wix_slug'].replace('-', ' '))].add(ref)
        auteurs = [a.strip() for a in re.split(r'[,|]', r.get('Auteurs', '')) if a.strip()]
        par_fiche[cle(r['Nom'] + ' ' + ' '.join(auteurs))].add(ref)
        par_mots[mots(r['Nom'] + ' ' + ' '.join(auteurs))].add(ref)
        if not auteurs:
            par_fiche[cle(r['Nom'])].add(ref)

    toutes = {**{k: v for k, v in par_cle.items()}, **{k: v for k, v in par_fiche.items()}}
    resultats = {}
    for nom in noms:
        k = cle(nom)
        etapes = (('nom exact', exact, nom), ('clé du nom', par_cle, k), ('page Wix', par_page, k),
                  ('titre et auteurs', par_fiche, k), ('mêmes mots', par_mots, mots(nom)))
        plusieurs = set()
        for comment, index, cherche in etapes:
            trouve = unique(index, cherche)
            if trouve:
                resultats[nom] = (trouve, comment)
                break
            plusieurs |= index.get(cherche, set()) if len(index.get(cherche, set())) > 1 else set()
        else:
            proches = difflib.get_close_matches(k, toutes.keys(), n=1, cutoff=SEUIL_DOUTEUX)
            if plusieurs:
                resultats[nom] = ('', 'plusieurs : ' + ', '.join(sorted(plusieurs)))
            elif proches and len(toutes[proches[0]]) == 1:
                resultats[nom] = ('', 'douteux : ' + next(iter(toutes[proches[0]])))
            else:
                resultats[nom] = ('', '')
    return resultats


def principal(argv=None):
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument('commandes')
    p.add_argument('catalogue_wix')
    p.add_argument('boutique')
    p.add_argument('--table', default=str(TABLE))
    a = p.parse_args(argv)
    ventes = lire(a.commandes)
    exemplaires, derniere = collections.Counter(), {}
    for v in ventes:
        nom = re.sub(r'\s+', ' ', v['Élément']).strip()
        exemplaires[nom] += int(v['Qté'] or 0)
        derniere[nom] = max(derniere.get(nom, ''), v['Date de création'][-4:])
    boutique = lire(a.boutique)
    noms_fiches = {r['UGS'].strip(): (r['Nom'], r.get('Auteurs', '')) for r in boutique}
    prix_fiches = {r['UGS'].strip(): prix(r.get('Prix normal')) for r in boutique}
    resultats = relier(sorted(exemplaires), lire(a.catalogue_wix), boutique)
    # Plusieurs éditions sous le même nom : chaque vente va à l'édition de son prix (le plus proche, à défaut).
    par_prix = {}
    for nom, (_, comment) in list(resultats.items()):
        if not comment.startswith('plusieurs'):
            continue
        candidates = [r for r in comment.split(': ')[1].split(', ') if prix_fiches.get(r) is not None]
        if not candidates:
            continue
        for vendu in sorted({prix(v['Prix']) for v in ventes if re.sub(r'\s+', ' ', v['Élément']).strip() == nom}):
            par_prix[(nom, vendu)] = min(candidates, key=lambda r: (abs(prix_fiches[r] - vendu), r))
        resultats[nom] = ('', 'par le prix')

    table = Path(a.table)
    texte = table.read_text(encoding='utf-8') if table.exists() else ''
    deja = {l.split('\t')[0] for l in texte.splitlines() if l and not l.startswith('#')}
    ajouts = [f'{nom}\t{ref}' for nom, (ref, _) in sorted(resultats.items()) if ref and nom not in deja]
    ajouts += [f'{nom}\t{ref}\t{vendu:.2f}' for (nom, vendu), ref in sorted(par_prix.items()) if nom not in deja]
    if ajouts:
        table.write_text(texte.rstrip('\n') + '\n' + '\n'.join(ajouts) + '\n', encoding='utf-8')

    douteux = [(nom, c.split(': ')[1]) for nom, (ref, c) in resultats.items() if c.startswith(('douteux', 'plusieurs')) and nom not in deja]
    sans = [nom for nom, (ref, c) in resultats.items() if not ref and not c and nom not in deja]
    revoir = ['# Les titres des ventes Wix à revoir', '', 'Hors du dépôt : ce relevé compte des ventes.', '',
              f'## À trancher ({len(douteux)}) : la fiche la plus proche, à confirmer', '',
              '| Ex. | Dernière vente | Nom Wix | Fiche proposée |', '|---:|---:|---|---|']
    for nom, refs in sorted(douteux, key=lambda x: -exemplaires[x[0]]):
        fiches = ' ; '.join(f'{ref} — {noms_fiches.get(ref, ("", ""))[0]} ({noms_fiches.get(ref, ("", ""))[1]})' for ref in refs.split(', '))
        revoir.append(f'| {exemplaires[nom]} | {derniere[nom]} | {nom} | {fiches} |')
    revoir += ['', f'## Sans fiche ({len(sans)}) : des lignes libres', '', '| Ex. | Dernière vente | Nom Wix |', '|---:|---:|---|']
    for nom in sorted(sans, key=lambda n: -exemplaires[n]):
        revoir.append(f'| {exemplaires[nom]} | {derniere[nom]} | {nom} |')
    Path(a.commandes).with_name('titres-a-revoir.md').write_text('\n'.join(revoir) + '\n', encoding='utf-8')

    par_comment = collections.Counter(c.split(' :')[0] if c else 'sans fiche' for _, c in resultats.values())
    print(f'titres : {len(resultats)}')
    for comment, n in par_comment.most_common():
        print(f'  {comment} : {n}')
    relies = {nom for nom, (ref, _) in resultats.items() if ref} | deja | {nom for nom, _ in par_prix}
    print(f'exemplaires reliés : {sum(n for nom, n in exemplaires.items() if nom in relies)} sur {sum(exemplaires.values())}')
    print(f'ajoutés à la table : {len(ajouts)}')


if __name__ == '__main__':
    principal()
