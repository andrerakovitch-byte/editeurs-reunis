"""Les feuilles de style du thème (theme/editeurs-reunis/assets/css/) : les assembler pour le site, et les élaguer.

    python3 outils/feuilles.py assembler <dossier> <sortie.css>
    python3 outils/feuilles.py elaguer <dossier> [--ecrire]
    python3 outils/feuilles.py retirer <dossier> <battus.json> [--ecrire]
    python3 outils/feuilles.py orphelines <dossier> <battus.json> [--ecrire]

assembler : les feuilles du dossier, dans l'ordre de leur nom (l'ordre où le site les charge), réunies en un seul fichier,
sans les commentaires ni les lignes vides. C'est ce fichier que le site sert (functions.php) ; les feuilles numérotées
restent les sources, commentées, et l'éditeur de WordPress les lit encore une par une. Lancé au déploiement
(.github/workflows/kinsta.yml) : le fichier assemblé n'est jamais dans le dépôt. Il doit être à la même profondeur
que les sources (assets/site/feuille.css) : leurs adresses relatives (../fonts/) n'y sont pas réécrites.

elaguer : les déclarations qu'une autre, plus loin, remplace toujours : même sélecteur, même propriété, dans le même
contexte (ou un contexte plus large : hors de tout @media), au moins aussi importante (!important). À sélecteur
identique, la spécificité est la même et la dernière l'emporte : la première ne se voit jamais. Une règle vidée part
avec le commentaire collé au-dessus d'elle ; un @media vidé aussi. Sans --ecrire, la liste seulement.

Ne compte pas comme remplaçante : une déclaration de la même règle (souvent un repli voulu, « width: 100%; width:
100cqi »), une valeur qu'un navigateur encore courant pourrait refuser (dvh, cqi, color-mix…, alors la première sert de
repli), ni une règle dont un sélecteur pourrait être refusé (:has, préfixes) : un sélecteur refusé fait tomber la règle.

retirer : les déclarations que la mesure sur la bêta a trouvées battues partout (outils/styles_battus.py, son
battus.json), sur des feuilles restées telles qu'elle les a mesurées ; chacune est reconnue par sa place, sa propriété
et sa valeur, sinon laissée.

orphelines : les règles qui ne visent rien sur les pages mesurées (le « jamais » de battus.json) et dont chaque
sélecteur demande une classe du thème (er-…) que plus aucun fichier n'écrit : ni le PHP, ni les gabarits, ni le
JavaScript, ni le contenu de l'ébauche (theme/, plugin/, hors feuilles de style). Une classe composée dans le code
(« 'er-maison-' . $maison ») compte comme écrite dès que son début l'est.
"""
import argparse
import json
import pathlib
import re
import sys

# Des valeurs qu'un navigateur encore courant peut ignorer : la déclaration d'avant reste alors en service.
VALEURS_FRAGILES = ('dvh', 'svh', 'lvh', 'dvw', 'svw', 'lvw', 'cqi', 'cqw', 'cqh', 'cqb', 'cqmin', 'cqmax',
                    'color-mix(', 'oklch(', 'oklab(', 'lch(', 'lab(', 'light-dark(', 'pretty', 'round(', 'anchor',
                    '-webkit-', '-moz-', 'stretch', 'contain-intrinsic', 'interpolate-size')
SELECTEURS_FRAGILES = (':has(', '-webkit-', '-moz-', '::part', ':popover-open', ':open', '::details-content',
                       '::picker', ':user-invalid', ':user-valid', ':state(', '::backdrop', ':focus-visible')
OPAQUES = ('@keyframes', '@font-face', '@-webkit-keyframes', '@property', '@counter-style', '@page')


def reduire(texte):
    """Le texte sans commentaires, les espaces réduits."""
    return ' '.join(re.sub(r'/\*.*?\*/', ' ', texte, flags=re.S).split())


class Bloc:
    """Une règle de style ou une @règle à bloc (@media, @supports…)."""

    def __init__(self, entete, debut, ouverture, parent):
        self.entete = entete        # l'en-tête, sans commentaires, espaces réduits
        self.debut = debut          # juste après la frontière précédente (« ; », « { » ou « } »)
        self.ouverture = ouverture  # la position de « { »
        self.fin = None             # la position de « } »
        self.parent = parent
        self.enfants = []
        self.declarations = []

    def est_regle(self):
        return bool(self.entete) and not self.entete.startswith('@') and not self.dans_opaque()

    def dans_opaque(self):
        b = self.parent
        while b is not None:
            if b.entete.lower().startswith(OPAQUES):
                return True
            b = b.parent
        return False

    def contexte(self):
        """Les en-têtes des @règles qui l'entourent, de l'extérieur vers l'intérieur."""
        c, b = [], self.parent
        while b is not None and b.entete:
            c.append(b.entete.lower())
            b = b.parent
        return tuple(reversed(c))

    def selecteurs(self):
        return [normaliser(s) for s in couper(self.entete, ',')]


class Declaration:
    def __init__(self, regle, debut, fin, propriete, valeur):
        self.regle = regle
        self.debut = debut   # le premier caractère de la propriété
        self.fin = fin       # après le « ; » (ou la fin de la valeur, avant « } »)
        self.propriete = propriete
        self.valeur = valeur
        self.important = bool(re.search(r'!\s*important\s*$', valeur, flags=re.I))


def couper(texte, sep):
    """Coupe sur sep hors des parenthèses, crochets et chaînes."""
    morceaux, profondeur, chaine, courant = [], 0, '', ''
    for c in texte:
        if chaine:
            chaine = '' if c == chaine else chaine
        elif c in '"\'':
            chaine = c
        elif c in '([':
            profondeur += 1
        elif c in ')]':
            profondeur -= 1
        elif c == sep and profondeur == 0:
            morceaux.append(courant)
            courant = ''
            continue
        courant += c
    morceaux.append(courant)
    return [m.strip() for m in morceaux if m.strip()]


def normaliser(selecteur):
    return re.sub(r'\s*([>+~])\s*', r'\1', ' '.join(selecteur.split()))


def sauter(texte, i):
    """La position du premier caractère qui n'est ni un blanc ni dans un commentaire."""
    while i < len(texte):
        if texte[i].isspace():
            i += 1
        elif texte.startswith('/*', i):
            i = texte.index('*/', i + 2) + 2
        else:
            break
    return i


def analyser(texte):
    """L'arbre de la feuille : la racine, ses @règles et ses règles, chaque déclaration avec sa place."""
    racine = Bloc('', 0, -1, None)
    racine.fin = len(texte)
    pile, debut, parens, i, n = [racine], 0, 0, 0, len(texte)
    while i < n:
        c = texte[i]
        if texte.startswith('/*', i):
            i = texte.index('*/', i + 2) + 2
            continue
        if c in '"\'':
            j = i + 1
            while j < n and texte[j] != c:
                j += 2 if texte[j] == '\\' else 1
            i = j + 1
            continue
        if c == '(':
            parens += 1
        elif c == ')':
            parens -= 1
        elif parens == 0:
            courant = pile[-1]
            if c == '{':
                bloc = Bloc(reduire(texte[debut:i]), debut, i, courant)
                courant.enfants.append(bloc)
                pile.append(bloc)
                debut = i + 1
            elif c in ';}':
                if courant.est_regle() and reduire(texte[debut:i]):
                    ajouter(texte, courant, debut, i + 1 if c == ';' else i)
                if c == '}':
                    courant.fin = i
                    pile.pop()
                debut = i + 1
        i += 1
    return racine


def ajouter(texte, regle, debut, fin):
    a = sauter(texte, debut)
    brut = reduire(texte[a:fin].rstrip(';'))
    if ':' not in brut:
        return
    propriete, valeur = brut.split(':', 1)
    regle.declarations.append(Declaration(regle, a, fin, propriete.strip().lower(), valeur.strip()))


def regles(bloc):
    for b in bloc.enfants:
        if b.est_regle():
            yield b
        yield from regles(b)


def remplacees(feuilles):
    """Les déclarations qu'une autre remplace toujours, par feuille : {nom: [Declaration…]}."""
    arbres = {nom: analyser(texte) for nom, texte in feuilles.items()}
    toutes, index = [], {}
    for rang, nom in enumerate(sorted(feuilles)):
        for regle in regles(arbres[nom]):
            fragile = any(f in regle.entete for f in SELECTEURS_FRAGILES)
            for d in regle.declarations:
                ordre = (rang, d.debut)
                toutes.append((nom, ordre, d))
                if fragile or any(f in d.valeur.lower() for f in VALEURS_FRAGILES):
                    continue
                for s in regle.selecteurs():
                    index.setdefault((s, d.propriete), []).append((ordre, regle.contexte(), d.important, id(regle)))
    mortes = {}
    for nom, ordre, d in toutes:
        if all(couverte(index, s, d, ordre) for s in d.regle.selecteurs()):
            mortes.setdefault(nom, []).append(d)
    return mortes


def couverte(index, selecteur, d, ordre):
    """Une déclaration plus loin, pour ce sélecteur et cette propriété, qui l'emporte toujours sur d."""
    contexte = d.regle.contexte()
    for o, c, important, regle in index.get((selecteur, d.propriete), ()):
        if o > ordre and regle != id(d.regle) and contexte[:len(c)] == c and important >= d.important:
            return True
    return False


def effacer_declaration(texte, d):
    """Le morceau à retirer : la ligne entière quand la déclaration est seule dessus, sinon la déclaration seule."""
    debut_ligne = texte.rfind('\n', 0, d.debut) + 1
    j = d.fin
    while j < len(texte) and texte[j] in ' \t':
        j += 1
    if texte.startswith('/*', j) and '\n' not in texte[j:texte.index('*/', j) + 2]:
        j = texte.index('*/', j) + 2
        while j < len(texte) and texte[j] in ' \t':
            j += 1
    if not texte[debut_ligne:d.debut].strip() and (j >= len(texte) or texte[j] == '\n'):
        return debut_ligne, min(j + 1, len(texte))
    k = d.fin
    while k < len(texte) and texte[k] in ' \t':
        k += 1
    return d.debut, k


def effacer_bloc(texte, b):
    """Une règle (ou une @règle) vide, avec les commentaires collés au-dessus d'elle : depuis la dernière ligne blanche
    qui la précède, ou depuis la ligne qui suit la frontière précédente."""
    avant = texte[b.debut:sauter(texte, b.debut)]
    blancs = [m.end() for m in re.finditer(r'\n[ \t]*\n', avant)]
    if blancs:
        debut = b.debut + blancs[-1]
    elif '\n' in avant:
        debut = b.debut + avant.index('\n') + 1
    else:
        debut = b.debut
    fin = b.fin + 1
    if fin < len(texte) and texte[fin] == '\n':
        fin += 1
    return debut, fin


def vides(bloc, texte):
    """Les blocs sans plus rien dedans (que des blancs et des commentaires)."""
    for b in bloc.enfants:
        if b.dans_opaque() or b.entete.lower().startswith(OPAQUES):
            continue
        if not reduire(texte[b.ouverture + 1:b.fin]):
            yield b
        else:
            yield from vides(b, texte)


def appliquer(texte, morceaux):
    for a, b in sorted(set(morceaux), reverse=True):
        texte = texte[:a] + texte[b:]
    return texte


def elaguer_texte(texte, mortes):
    """La feuille sans ses déclarations mortes, puis sans les blocs vidés (jusqu'à ce qu'il n'y en ait plus)."""
    texte = appliquer(texte, [effacer_declaration(texte, d) for d in mortes])
    while True:
        blocs = list(vides(analyser(texte), texte))
        if not blocs:
            break
        texte = appliquer(texte, [effacer_bloc(texte, b) for b in blocs])
    return re.sub(r'\n{3,}', '\n\n', texte)


def sans_commentaires(texte):
    """Le texte sans commentaires (les chaînes respectées), sans blancs en bout de ligne ni lignes vides."""
    sortie, i, n = [], 0, len(texte)
    while i < n:
        if texte.startswith('/*', i):
            i = texte.index('*/', i + 2) + 2
            continue
        c = texte[i]
        if c in '"\'':
            j = i + 1
            while j < n and texte[j] != c:
                j += 2 if texte[j] == '\\' else 1
            sortie.append(texte[i:j + 1])
            i = j + 1
            continue
        sortie.append(c)
        i += 1
    return '\n'.join(ligne.strip() for ligne in ''.join(sortie).splitlines() if ligne.strip()) + '\n'


def lire(dossier):
    return {p.name: p.read_text(encoding='utf-8') for p in sorted(pathlib.Path(dossier).glob('*.css'))}


def retirer(args, feuilles):
    battus = json.loads(pathlib.Path(args.battus).read_text(encoding='utf-8'))['battus']
    total, laisses = 0, 0
    for nom, liste in sorted(battus.items()):
        if nom not in feuilles:
            laisses += len(liste)
            continue
        par_place = {d.debut: d for r in regles(analyser(feuilles[nom])) for d in r.declarations}
        mortes = []
        for b in liste:
            d = par_place.get(b['debut'])
            if d is not None and f'{d.propriete}: {d.valeur}' == b['declaration']:
                mortes.append(d)
            else:
                laisses += 1
        total += len(mortes)
        print(f'{nom} : {len(mortes)}')
        if args.ecrire and mortes:
            (pathlib.Path(args.dossier) / nom).write_text(elaguer_texte(feuilles[nom], mortes), encoding='utf-8')
    print(f'{total} déclarations battues' + (', retirées' if args.ecrire else '') + (f' ; {laisses} non retrouvées, laissées'
                                                                                         if laisses else ''))


def corpus(racine):
    """Le texte de tout ce qui peut écrire une classe : PHP, gabarits, JavaScript, JSON, hors feuilles de style."""
    textes = []
    for dossier in ('theme', 'plugin'):
        for p in sorted((racine / dossier).rglob('*')):
            if p.is_file() and p.suffix in ('.php', '.html', '.js', '.json') and '/languages/' not in str(p):
                textes.append(p.read_text(encoding='utf-8', errors='replace'))
    return '\n'.join(textes)


def classe_ecrite(classe, texte):
    if re.search(r'(?<![\w-])' + re.escape(classe) + r'(?![\w-])', texte):
        return True
    # Composée : un début qui finit sur - ou _, suivi d'une fin de chaîne ou d'une interpolation.
    for m in re.finditer(r'[-_]+', classe):
        debut = classe[:m.end()]
        if len(debut) > 4 and re.search(re.escape(debut) + r'(?=[\'"`]|\$\{|\{\$)', texte):
            return True
    return False


def orphelines(args, feuilles):
    jamais = json.loads(pathlib.Path(args.battus).read_text(encoding='utf-8')).get('jamais', {})
    texte = corpus(pathlib.Path(__file__).resolve().parents[1])
    connues = {}

    def absente(c):
        if c not in connues:
            connues[c] = not classe_ecrite(c, texte)
        return connues[c]

    total_r, total_d = 0, 0
    for nom, liste in sorted(jamais.items()):
        if nom not in feuilles:
            continue
        blocs = {b.debut: b for b in regles(analyser(feuilles[nom]))}
        mortes = []
        for j in liste:
            b = blocs.get(j['debut'])
            if b is None or b.entete != j['regle']:
                continue
            if all(any(absente(c) for c in re.findall(r'\.((?:er|est)-[\w-]+)', s)) for s in b.selecteurs()):
                mortes.append(b)
        if not mortes:
            continue
        total_r += len(mortes)
        total_d += sum(len(b.declarations) for b in mortes)
        print(f'{nom} : {len(mortes)} règles, {sum(len(b.declarations) for b in mortes)} déclarations')
        if args.ecrire:
            t = feuilles[nom]
            t = appliquer(t, [effacer_declaration(t, d) for b in mortes for d in b.declarations])
            (pathlib.Path(args.dossier) / nom).write_text(elaguer_texte(t, []), encoding='utf-8')
    absentes = sorted(c for c, a in connues.items() if a)
    print(f'{total_r} règles orphelines, {total_d} déclarations' + (', retirées' if args.ecrire else '')
          + f' ; classes que rien n’écrit : {" ".join(absentes)}')


def main():
    ap = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    sous = ap.add_subparsers(dest='action', required=True)
    a = sous.add_parser('assembler')
    a.add_argument('dossier')
    a.add_argument('sortie')
    e = sous.add_parser('elaguer')
    e.add_argument('dossier')
    e.add_argument('--ecrire', action='store_true')
    r = sous.add_parser('retirer')
    r.add_argument('dossier')
    r.add_argument('battus')
    r.add_argument('--ecrire', action='store_true')
    o = sous.add_parser('orphelines')
    o.add_argument('dossier')
    o.add_argument('battus')
    o.add_argument('--ecrire', action='store_true')
    args = ap.parse_args()
    feuilles = lire(args.dossier)
    if args.action == 'retirer':
        return retirer(args, feuilles)
    if args.action == 'orphelines':
        return orphelines(args, feuilles)
    if args.action == 'assembler':
        css = ''.join(sans_commentaires(texte) for texte in feuilles.values())
        pathlib.Path(args.sortie).write_text(css, encoding='utf-8')
        avant = sum(len(t.encode()) for t in feuilles.values())
        print(f'{len(feuilles)} feuilles, {avant} octets → {args.sortie}, {len(css.encode())} octets')
        return
    mortes = remplacees(feuilles)
    total = 0
    for nom in sorted(mortes):
        total += len(mortes[nom])
        print(f'{nom} : {len(mortes[nom])}')
        if args.ecrire:
            chemin = pathlib.Path(args.dossier) / nom
            chemin.write_text(elaguer_texte(feuilles[nom], mortes[nom]), encoding='utf-8')
    print(f'{total} déclarations remplacées plus loin' + (', retirées' if args.ecrire else ''))


if __name__ == '__main__':
    sys.exit(main())
