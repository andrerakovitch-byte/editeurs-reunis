"""Les identifiants des œuvres et des personnes : ce que Wikidata sait d'elles, proposé à la validation dans Berdiaev.

    python3 outils/catalogue/identifiants.py <fiches.json> <propositions.json> [--rapport rapport.md] [--limite N]

<fiches.json> vient de `wp er identifiants exporter` (le workflow « Déployer chez Kinsta », « identifiants ») ; il ne
va jamais dans le dépôt. Rien n'est posé ici : chaque proposition part dans Berdiaev (Livres › Identifiants), où un
humain la valide ou la refuse ; un refus est retenu, la même proposition ne revient pas.

Une seule source, Wikidata, par son point d'accès SPARQL (la recherche par nom y passe par le service EntitySearch) :
il donne d'un coup l'identifiant Wikidata et ceux qui en découlent (BnF, VIAF, IdRef, ISNI ; pour une œuvre, sa
première parution, son titre et sa langue originale).

- Une personne : les humains qui portent son nom ou l'une de ses graphies (en français, puis en russe). Sûre quand
  le nom concorde et qu'une année (naissance ou mort) concorde aussi, sans autre candidat ; probable quand le nom
  concorde, qu'elle est seule et que la fiche n'a pas de dates ; à voir sinon (trois candidats au plus). Une année
  qui ne concorde pas écarte le candidat.
- Une œuvre : d'abord sa notice d'œuvre de la BnF, quand une de ses éditions porte un titre uniforme (bnf:12005128) :
  l'œuvre de Wikidata qui a ce numéro est sûre. Sinon, les œuvres qui portent son titre (français, russe, original)
  et dont l'auteur est le sien : sûre si l'auteur est la même personne (son identifiant, déjà connu ou proposé ici
  comme sûr), probable si seul son nom concorde.
"""
import argparse
import concurrent.futures
import json
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

from notices import cle, ressemblance

AGENT = 'EditeursReunis-Identifiants/1.0 (https://editeursreunis.kinsta.cloud ; librairie des Editeurs reunis, Paris)'
SPARQL = 'https://query.wikidata.org/sparql'

# Les langues de Wikidata, dans les mots de la fiche (« Langue originale »).
LANGUES_QID = {
    'Q7737': 'russe', 'Q150': 'français', 'Q1860': 'anglais', 'Q188': 'allemand', 'Q652': 'italien',
    'Q8798': 'ukrainien', 'Q35499': 'slavon', 'Q9056': 'tchèque', 'Q809': 'polonais', 'Q1321': 'espagnol',
    'Q9027': 'suédois', 'Q9035': 'danois', 'Q9043': 'norvégien', 'Q35497': 'grec ancien', 'Q9129': 'grec',
    'Q397': 'latin', 'Q5146': 'portugais', 'Q8785': 'arménien', 'Q8108': 'géorgien', 'Q9083': 'biélorusse',
}
# Les lettres qui peuvent clore un identifiant de la BnF (la clé de contrôle NOID).
CLES_BNF = '0123456789bcdfghjkmnpqrstvwxz'


# --- les dates et les noms -----------------------------------------------------------------------------------------


def annee(texte):
    """L'année d'une date : celle d'une date ISO de Wikidata (« 1918-12-11T00:00:00Z »), la dernière d'une date écrite
    (« Kislovodsk, 11 décembre 1918 ») ; 0 sinon (ni avant l'an 1000, ni avant notre ère)."""
    texte = texte or ''
    iso = re.match(r'^\s*(-?)(\d{4})-\d\d-\d\d', texte)
    if iso:
        return 0 if iso.group(1) or int(iso.group(2)) < 1000 else int(iso.group(2))
    m = re.findall(r'(?<!\d)(1\d\d\d|20\d\d)(?!\d)', texte)
    return int(m[-1]) if m else 0


def memes_noms(a, b):
    """Deux noms qui se disent pareil : les mêmes mots, dans n'importe quel ordre (« Struve, Nikita » = « Nikita
    Struve »), aux graphies près (cle())."""
    ma, mb = sorted(cle_nom(a).split()), sorted(cle_nom(b).split())
    return bool(ma) and ma == mb


def cle_nom(t):
    """La clé d'un nom : celle des notices, le « x » français dit comme le « кс » russe (Alexandre, Александр)."""
    return cle(t).replace('x', 'ks')


def nom_concorde(noms, libelle):
    return any(memes_noms(n, libelle) for n in noms if n)


# --- Wikidata --------------------------------------------------------------------------------------------------------


def sparql(requete, essais=4):
    """Les lignes d'une requête SPARQL ; [] après des refus répétés."""
    corps = urllib.parse.urlencode({'query': requete}).encode()
    for essai in range(essais):
        try:
            req = urllib.request.Request(SPARQL, data=corps, headers={
                'User-Agent': AGENT, 'Accept': 'application/sparql-results+json',
                'Content-Type': 'application/x-www-form-urlencoded'})
            with urllib.request.urlopen(req, timeout=60) as r:
                return json.load(r)['results']['bindings']
        except urllib.error.HTTPError as e:
            attente = int(e.headers.get('Retry-After') or 0) if e.code == 429 else 0
            time.sleep(max(attente, 3 + 5 * essai))
        except Exception:  # noqa: BLE001 — un réseau qui hoquette : on réessaie
            time.sleep(3 + 5 * essai)
    return []


def litteral(texte):
    return '"' + (texte or '').replace('\\', '\\\\').replace('"', '\\"') + '"'


def valeur(ligne, cle_):
    v = ligne.get(cle_, {}).get('value', '')
    return v.rsplit('/', 1)[-1] if v.startswith('http://www.wikidata.org/entity/') else v


def regrouper(lignes, multiples):
    """Les lignes de SPARQL, une par élément : les champs à plusieurs valeurs en listes."""
    elements = {}
    for ligne in lignes:
        qid = valeur(ligne, 'item')
        e = elements.setdefault(qid, {'qid': qid})
        for k in ligne:
            if k == 'item':
                continue
            v = valeur(ligne, k)
            if k in multiples:
                if v and v not in e.setdefault(k, []):
                    e[k].append(v)
            elif v:
                # La première date fait foi pour juger ; toutes sont gardées, pour voir si elles se contredisent.
                if k in ('naissance', 'mort'):
                    toutes = e.setdefault('_toutes', {}).setdefault(k, [])
                    if v not in toutes:
                        toutes.append(v)
                e.setdefault(k, v)
    for e in elements.values():
        for k in multiples:
            e.setdefault(k, [])
    return list(elements.values())


REQ_PERSONNE = """SELECT ?item ?itemLabel ?itemDescription ?naissance ?mort ?bnf ?viaf ?idref ?isni WHERE {
  SERVICE wikibase:mwapi { bd:serviceParam wikibase:api "EntitySearch"; wikibase:endpoint "www.wikidata.org";
    mwapi:search %s; mwapi:language "%s"; mwapi:limit "10". ?item wikibase:apiOutputItem mwapi:item. }
  ?item wdt:P31 wd:Q5 .
  OPTIONAL { ?item wdt:P569 ?naissance } OPTIONAL { ?item wdt:P570 ?mort }
  OPTIONAL { ?item wdt:P268 ?bnf } OPTIONAL { ?item wdt:P214 ?viaf } OPTIONAL { ?item wdt:P269 ?idref }
  OPTIONAL { ?item wdt:P213 ?isni }
  SERVICE wikibase:label { bd:serviceParam wikibase:language "fr,en,ru". }
}"""

REQ_OEUVRE = """SELECT ?item ?itemLabel ?itemDescription ?auteur ?auteurLabel ?date ?bnf ?titre ?langue WHERE {
  SERVICE wikibase:mwapi { bd:serviceParam wikibase:api "EntitySearch"; wikibase:endpoint "www.wikidata.org";
    mwapi:search %s; mwapi:language "%s"; mwapi:limit "15". ?item wikibase:apiOutputItem mwapi:item. }
  ?item wdt:P50 ?auteur .
  FILTER NOT EXISTS { ?item wdt:P629 ?w }
  OPTIONAL { ?item wdt:P577 ?date } OPTIONAL { ?item wdt:P268 ?bnf }
  OPTIONAL { ?item wdt:P1476 ?titre } OPTIONAL { ?item wdt:P407 ?langue }
  SERVICE wikibase:label { bd:serviceParam wikibase:language "fr,en,ru". }
}"""

REQ_BNF = """SELECT ?item ?itemLabel ?itemDescription ?auteur ?auteurLabel ?date ?bnf ?titre ?langue WHERE {
  VALUES ?bnf { %s }
  ?item wdt:P268 ?bnf .
  OPTIONAL { ?item wdt:P50 ?auteur } OPTIONAL { ?item wdt:P577 ?date }
  OPTIONAL { ?item wdt:P1476 ?titre } OPTIONAL { ?item wdt:P407 ?langue }
  SERVICE wikibase:label { bd:serviceParam wikibase:language "fr,en,ru". }
}"""


def candidats_personne(p):
    noms = [p['nom']] + [g for g in p.get('graphies', []) if g]
    vus, tous = set(), []
    for nom in noms[:4]:
        langue = 'ru' if re.search('[\u0400-\u04FF]', nom) else 'fr'
        for e in regrouper(sparql(REQ_PERSONNE % (litteral(nom), langue)), ('bnf', 'viaf', 'idref', 'isni')):
            if e['qid'] not in vus:
                vus.add(e['qid'])
                tous.append(e)
        if tous and langue == 'fr':
            break
    return tous


def candidats_oeuvre(o):
    titres = [o['titre'], o.get('titre_ru'), o.get('titre_original'), o.get('titre_en')]
    vus, tous = set(), []
    for t in [t for t in titres if t][:3]:
        langue = 'ru' if re.search('[\u0400-\u04FF]', t) else 'fr'
        for e in regrouper(sparql(REQ_OEUVRE % (litteral(t), langue)), ('auteur', 'auteurLabel', 'date', 'titre', 'langue')):
            if e['qid'] not in vus:
                vus.add(e['qid'])
                tous.append(e)
    return tous


def oeuvres_par_bnf(numeros):
    """Les œuvres de Wikidata dont la notice BnF a l'un de ces numéros (huit chiffres, sans la clé : on essaie les
    vingt-neuf clés possibles, une recherche exacte plutôt qu'un balayage)."""
    valeurs = ' '.join(litteral(n + c) for n in numeros for c in CLES_BNF)
    return regrouper(sparql(REQ_BNF % valeurs), ('auteur', 'auteurLabel', 'date', 'titre', 'langue')) if valeurs else []


# --- les jugements (sans réseau : testés) ----------------------------------------------------------------------------


def juger_personne(p, candidats):
    """La proposition pour une personne, ou None : niveau (sur, probable, a_voir), le candidat, les raisons."""
    noms = [p['nom']] + p.get('graphies', [])
    nes, morts = int(p.get('naissance') or 0), int(p.get('mort') or 0)
    retenus = []
    for c in candidats:
        if c['qid'] in p.get('refus', []):
            continue
        cn, cm = annee(c.get('naissance', '')), annee(c.get('mort', ''))
        if (nes and cn and nes != cn) or (morts and cm and morts != cm):
            continue
        raisons, points = [], 0
        if nom_concorde(noms, c.get('itemLabel', '')):
            raisons.append('nom')
            points += 2
        if nes and cn == nes:
            raisons.append('naissance')
            points += 3
        if morts and cm == morts:
            raisons.append('mort')
            points += 3
        retenus.append((points, raisons, c))
    retenus.sort(key=lambda r: -r[0])
    if not retenus:
        return None
    points, raisons, c = retenus[0]
    datees = [r for r in retenus if {'naissance', 'mort'} & set(r[1])]
    if 'nom' in raisons and points >= 5 and len(datees) == 1:
        niveau = 'sur'
    elif 'nom' in raisons and len(retenus) == 1 and not (nes or morts):
        niveau = 'probable'
    elif 'nom' in raisons or points >= 3:
        niveau = 'a_voir'
    else:
        return None
    return proposition('personne', p['id'], niveau, raisons, c, champs_personne(c), [r[2] for r in retenus[1:3]])


def juger_oeuvre(o, candidats, qids_auteurs, par_bnf=()):
    """La proposition pour une œuvre, ou None."""
    noms_auteurs = o.get('auteurs_noms', [])
    titres = [t for t in (o['titre'], o.get('titre_ru'), o.get('titre_original'), o.get('titre_en')) if t]
    refus = o.get('refus', [])
    sures = [c for c in par_bnf if c['qid'] not in refus]
    if len(sures) == 1:
        c = sures[0]
        return proposition('oeuvre', o['id'], 'sur', ['notice d’œuvre de la BnF'], c, champs_oeuvre(c, o), [])
    retenus = []
    for c in candidats:
        if c['qid'] in refus:
            continue
        par_qid = bool(set(c.get('auteur', [])) & set(qids_auteurs))
        par_nom = any(nom_concorde(noms_auteurs, a) for a in c.get('auteurLabel', []))
        if not (par_qid or par_nom):
            continue
        libelles = [c.get('itemLabel', '')] + c.get('titre', [])
        exact = any(cle(t) == cle(l) for t in titres for l in libelles if t and l)
        proche = max((ressemblance(t, l) for t in titres for l in libelles if t and l), default=0)
        if not exact and proche < 0.6:
            continue
        raisons = (['auteur (même personne)'] if par_qid else ['auteur (même nom)']) + (['titre'] if exact else ['titre proche'])
        points = (3 if par_qid else 2) + (2 if exact else 1)
        retenus.append((points, raisons, c))
    retenus.sort(key=lambda r: -r[0])
    if not retenus:
        return None
    points, raisons, c = retenus[0]
    egaux = [r for r in retenus if r[0] == points]
    if points >= 5 and len(egaux) == 1:
        niveau = 'sur'
    elif points >= 4 and len(egaux) == 1:
        niveau = 'probable'
    else:
        niveau = 'a_voir'
    return proposition('oeuvre', o['id'], niveau, raisons, c, champs_oeuvre(c, o), [r[2] for r in retenus[1:3]])


def annee_unique(dates):
    """L'année que donnent des dates, si elles n'en donnent qu'une ; '' si elles se contredisent ou n'en ont pas."""
    annees = {annee(d) for d in dates if annee(d)}
    return str(annees.pop()) if len(annees) == 1 else ''


def champs_personne(c):
    champs = {'er_wikidata': c['qid']}
    # Les années seulement : le jour et le lieu restent à saisir sur la fiche (23 déc. 2026).
    for cle_, prop in (('er_naissance', 'naissance'), ('er_deces', 'mort')):
        a = annee_unique(c.get('_toutes', {}).get(prop) or [c.get(prop, '')])
        if a:
            champs[cle_] = a
    for cle_, prop in (('er_bnf', 'bnf'), ('er_viaf', 'viaf'), ('er_idref', 'idref'), ('er_isni', 'isni')):
        if c.get(prop):
            champs[cle_] = c[prop][0].replace(' ', '')
    if champs.get('er_bnf'):
        champs['er_bnf'] = 'cb' + champs['er_bnf']
    return champs


def champs_oeuvre(c, o):
    champs = {'er_wikidata': c['qid']}
    if c.get('bnf'):
        b = c['bnf'] if isinstance(c['bnf'], str) else c['bnf'][0]
        champs['er_bnf'] = 'cb' + b
    # Une seule année de parution, ou aucune : deux dates différentes (Le Maître et Marguerite : 1967 et 1928, la date
    # de l'écriture), c'est à un humain de trancher, pas à une proposition.
    annees = sorted({annee(d) for d in (c.get('date') if isinstance(c.get('date'), list) else [c.get('date', '')]) if annee(d)})
    if len(annees) == 1:
        champs['er_premiere_parution'] = str(annees[0])
    langues = c.get('langue') if isinstance(c.get('langue'), list) else [c.get('langue', '')]
    langue = next((LANGUES_QID[q] for q in langues if q in LANGUES_QID), '')
    if langue:
        champs['er_langue_originale'] = langue
    titres = c.get('titre') if isinstance(c.get('titre'), list) else [c.get('titre', '')]
    for t in titres:
        if t and re.search('[\u0400-\u04FF]', t) and not o.get('titre_ru'):
            champs['er_titre_ru'] = t
        elif t and langue and langue not in ('français', 'russe', 'anglais') and not o.get('titre_original'):
            champs['er_titre_original'] = t
    return champs


def resume(c):
    """Ce qu'on montre d'un candidat : son libellé, sa description, ses dates."""
    dates = '–'.join(str(annee(c.get(k, ''))) for k in ('naissance', 'mort') if annee(c.get(k, '')))
    if not dates and c.get('date'):
        d = c['date'] if isinstance(c['date'], list) else [c['date']]
        dates = str(min(annee(x) for x in d if annee(x))) if any(annee(x) for x in d) else ''
    return {
        'qid': c['qid'],
        'libelle': c.get('itemLabel', c['qid']),
        'description': c.get('itemDescription', ''),
        'dates': dates,
        'auteurs': c.get('auteurLabel', []),
    }


def proposition(genre, ident, niveau, raisons, c, champs, autres):
    return {
        'type': genre,
        'id': ident,
        'niveau': niveau,
        'raisons': raisons,
        'candidat': resume(c),
        'champs': champs,
        'autres': [dict(resume(a), champs=champs_personne(a) if genre == 'personne' else {'er_wikidata': a['qid']}) for a in autres],
    }


# --- le passage ------------------------------------------------------------------------------------------------------


def main():
    a = argparse.ArgumentParser()
    a.add_argument('fiches')
    a.add_argument('sortie')
    a.add_argument('--rapport')
    a.add_argument('--limite', type=int, default=0)
    a.add_argument('--pause', type=float, default=0.2)
    a.add_argument('--ensemble', type=int, default=1)
    args = a.parse_args()
    fiches = json.load(open(args.fiches, encoding='utf-8'))
    personnes = [p for p in fiches.get('personnes', []) if not p.get('wikidata')]
    oeuvres = [o for o in fiches.get('oeuvres', []) if not o.get('wikidata')]
    if args.limite:
        personnes, oeuvres = personnes[:args.limite], oeuvres[:args.limite]
    connus = {p['id']: p['wikidata'] for p in fiches.get('personnes', []) if p.get('wikidata')}
    propositions, comptes = [], {}

    # Une requête après l'autre (« garde la version lente et sûre », André, 22 déc. 2026) ; --ensemble 3 irait trois
    # fois plus vite (Wikidata en admet cinq à la fois). Les personnes d'abord : une œuvre se reconnaît mieux quand on
    # connaît déjà son auteur.
    def une_personne(p):
        time.sleep(args.pause)
        return juger_personne(p, candidats_personne(p))

    def une_oeuvre(o):
        time.sleep(args.pause)
        qids = [connus[a] for a in o.get('auteurs', []) if a in connus]
        numeros = [u.split(':', 1)[1] for u in o.get('uniformes', []) if u.startswith('bnf:') and re.fullmatch(r'\d{8}', u.split(':', 1)[1])]
        par_bnf = oeuvres_par_bnf(numeros) if numeros else []
        return juger_oeuvre(o, [] if len(par_bnf) == 1 else candidats_oeuvre(o), qids, par_bnf)

    for genre, fiches_, faire in (('personne', personnes, une_personne), ('oeuvre', oeuvres, une_oeuvre)):
        with concurrent.futures.ThreadPoolExecutor(max_workers=args.ensemble) as pool:
            for i, (fiche, prop) in enumerate(zip(fiches_, pool.map(faire, fiches_)), 1):
                if prop:
                    propositions.append(prop)
                    comptes[(genre, prop['niveau'])] = comptes.get((genre, prop['niveau']), 0) + 1
                    if genre == 'personne' and prop['niveau'] == 'sur':
                        connus[fiche['id']] = prop['champs']['er_wikidata']
                if i % 100 == 0:
                    print(f'{i}/{len(fiches_)} {genre}s', file=sys.stderr, flush=True)

    json.dump(propositions, open(args.sortie, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    lignes = ['## Les identifiants proposés (Wikidata)', '',
              f'{len(personnes)} personnes et {len(oeuvres)} œuvres sans identifiant interrogées.', '',
              '| | sûres | probables | à voir |', '|---|---|---|---|']
    for genre, nom in (('personne', 'Personnes'), ('oeuvre', 'Œuvres')):
        lignes.append(f'| {nom} | ' + ' | '.join(str(comptes.get((genre, n), 0)) for n in ('sur', 'probable', 'a_voir')) + ' |')
    lignes += ['', 'Rien n’est posé : tout attend la validation dans Berdiaev (Livres › Identifiants).']
    texte = '\n'.join(lignes) + '\n'
    if args.rapport:
        open(args.rapport, 'w', encoding='utf-8').write(texte)
    print(texte)


if __name__ == '__main__':
    main()
