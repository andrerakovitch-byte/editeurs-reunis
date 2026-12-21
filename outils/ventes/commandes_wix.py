"""L'historique des ventes de la boutique Wix (export « Commandes.csv ») converti pour l'import dans WooCommerce.

    python3 outils/ventes/commandes_wix.py Commandes.csv ventes-wix.json [--titres outils/ventes/titres.tsv] [--le AAAA-MM-JJ]

Écrit le fichier à déposer sur Kinsta (private/ventes-wix.json), que lit « wp er ventes importer », et, à côté, un
relevé pour soi (ventes-a-revoir.md : les titres sans fiche, avec leurs ventes). Ni l'un ni l'autre ne va dans le dépôt,
qui est public (.gitignore : *ventes*). Ce que la commande affiche, ce sont des comptes, rien d'autre.

Les décisions du 21 déc. 2026 (André) :
- une commande par commande Wix, son numéro gardé ; sans compte client ;
- les clients qui n'ont rien acheté depuis trois ans (la CNIL) : seuls le pays et le département restent ;
- payée → terminée ; remboursée en entier → remboursée, avec un remboursement du total (livres et port) ; remboursée
  en partie → terminée, avec le remboursement des livres concernés (ou du port, ou d'un montant libre) ; la date du
  remboursement, que Wix ne donne pas, est celle de la commande ;
- une commande à 0 € (la commande d'essai 10046, « TEST GRATUIT ») est laissée de côté ;
- un titre relié à une fiche par la table des titres (titres.tsv, « nom Wix → référence WIX-… ») ; sinon, une ligne
  libre, qui garde le nom, le prix et la quantité.

Les pièges de l'export : la colonne « Frais d'expédition » est tantôt hors taxe, tantôt TTC, le port se calcule donc par
différence avec le total ; « Prix » est déjà remisé de la réduction de l'article, seule la réduction globale se
retranche ; « Montant payé » est faux par endroits et ne sert pas ; la TVA est gardée telle que Wix l'a facturée.
"""
import argparse
import collections
import csv
import datetime
import hashlib
import json
import re
import sys
from decimal import ROUND_HALF_UP, Decimal
from pathlib import Path
from zoneinfo import ZoneInfo

PARIS = ZoneInfo('Europe/Paris')
TVA_LIVRE = Decimal('0.055')
CENT = Decimal('0.01')
ANS_ANONYMAT = 3

# Les codes de pays de Wix (ISO 3166 à trois lettres) → ceux de WooCommerce (deux lettres).
PAYS = dict(p.split(':') for p in """
ABW:AW AFG:AF AGO:AO AIA:AI ALA:AX ALB:AL AND:AD ARE:AE ARG:AR ARM:AM ASM:AS ATA:AQ ATF:TF ATG:AG AUS:AU AUT:AT
AZE:AZ BDI:BI BEL:BE BEN:BJ BES:BQ BFA:BF BGD:BD BGR:BG BHR:BH BHS:BS BIH:BA BLM:BL BLR:BY BLZ:BZ BMU:BM BOL:BO
BRA:BR BRB:BB BRN:BN BTN:BT BVT:BV BWA:BW CAF:CF CAN:CA CCK:CC CHE:CH CHL:CL CHN:CN CIV:CI CMR:CM COD:CD COG:CG
COK:CK COL:CO COM:KM CPV:CV CRI:CR CUB:CU CUW:CW CXR:CX CYM:KY CYP:CY CZE:CZ DEU:DE DJI:DJ DMA:DM DNK:DK DOM:DO
DZA:DZ ECU:EC EGY:EG ERI:ER ESH:EH ESP:ES EST:EE ETH:ET FIN:FI FJI:FJ FLK:FK FRA:FR FRO:FO FSM:FM GAB:GA GBR:GB
GEO:GE GGY:GG GHA:GH GIB:GI GIN:GN GLP:GP GMB:GM GNB:GW GNQ:GQ GRC:GR GRD:GD GRL:GL GTM:GT GUF:GF GUM:GU GUY:GY
HKG:HK HMD:HM HND:HN HRV:HR HTI:HT HUN:HU IDN:ID IMN:IM IND:IN IOT:IO IRL:IE IRN:IR IRQ:IQ ISL:IS ISR:IL ITA:IT
JAM:JM JEY:JE JOR:JO JPN:JP KAZ:KZ KEN:KE KGZ:KG KHM:KH KIR:KI KNA:KN KOR:KR KWT:KW LAO:LA LBN:LB LBR:LR LBY:LY
LCA:LC LIE:LI LKA:LK LSO:LS LTU:LT LUX:LU LVA:LV MAC:MO MAF:MF MAR:MA MCO:MC MDA:MD MDG:MG MDV:MV MEX:MX MHL:MH
MKD:MK MLI:ML MLT:MT MMR:MM MNE:ME MNG:MN MNP:MP MOZ:MZ MRT:MR MSR:MS MTQ:MQ MUS:MU MWI:MW MYS:MY MYT:YT NAM:NA
NCL:NC NER:NE NFK:NF NGA:NG NIC:NI NIU:NU NLD:NL NOR:NO NPL:NP NRU:NR NZL:NZ OMN:OM PAK:PK PAN:PA PCN:PN PER:PE
PHL:PH PLW:PW PNG:PG POL:PL PRI:PR PRK:KP PRT:PT PRY:PY PSE:PS PYF:PF QAT:QA REU:RE ROU:RO RUS:RU RWA:RW SAU:SA
SDN:SD SEN:SN SGP:SG SGS:GS SHN:SH SJM:SJ SLB:SB SLE:SL SLV:SV SMR:SM SOM:SO SPM:PM SRB:RS SSD:SS STP:ST SUR:SR
SVK:SK SVN:SI SWE:SE SWZ:SZ SXM:SX SYC:SC SYR:SY TCA:TC TCD:TD TGO:TG THA:TH TJK:TJ TKL:TK TKM:TM TLS:TL TON:TO
TTO:TT TUN:TN TUR:TR TUV:TV TWN:TW TZA:TZ UGA:UG UKR:UA UMI:UM URY:UY USA:US UZB:UZ VAT:VA VCT:VC VEN:VE VGB:VG
VIR:VI VNM:VN VUT:VU WLF:WF WSM:WS YEM:YE ZAF:ZA ZMB:ZM ZWE:ZW
""".split())

# Les modes de livraison de Wix, en français et en russe, ramenés à ceux du site : (motif, titre, méthode WooCommerce).
# Le premier motif qui convient l'emporte ; le libellé de Wix reste sur la ligne de port.
LIVRAISONS = (
    (r'retrait en magasin|click and collect|забрать', 'Retrait à la librairie', 'local_pickup'),
    (r'relais|реле', 'Point relais', 'flat_rate'),
    (r'international|outre-mer', 'Colissimo international', 'flat_rate'),
    (r'colissimo|колиссимо', 'Colissimo', 'flat_rate'),
    (r'livres brochures|lettres|par la poste|почтой', 'La Poste', 'flat_rate'),
    (r'offerte', 'Livraison offerte', 'flat_rate'),
    (r'standard', 'Livraison standard', 'flat_rate'),
)
NUMERIQUE = 'Digital Product'


def montant(v):
    """Un montant de l'export (« 19.50 », « 0.0 », vide) en Decimal."""
    v = (v or '').strip()
    return Decimal(v) if v else Decimal('0')


def centimes(d):
    return Decimal(d).quantize(CENT, rounding=ROUND_HALF_UP)


def texte_montant(d):
    return format(centimes(d), 'f')


def nettoyer(v):
    """Wix entoure de guillemets les téléphones et les codes postaux (« "29900" ») et laisse des espaces."""
    return re.sub(r'\s+', ' ', (v or '').replace('"', '')).strip()


def date_paris(jour, heure):
    """« Dec 19, 2026 » et « 11:40:26 AM », à l'heure de Paris, en ISO 8601 avec son décalage."""
    d = datetime.datetime.strptime(f'{jour} {heure}', '%b %d, %Y %I:%M:%S %p')
    return d.replace(tzinfo=PARIS)


def pays(code):
    code = nettoyer(code).upper()
    if not code:
        return ''
    if code not in PAYS:
        raise ValueError(f'code de pays inconnu : {code}')
    return PAYS[code]


def region(code):
    """« US-NY » → « NY » ; la France n'a pas de région dans WooCommerce, ni « FR-IDF » ni « undefined »."""
    code = nettoyer(code)
    if not code or code.startswith('FR-') or '-' not in code:
        return ''
    return code.split('-', 1)[1]


def departement(code_postal, code_pays):
    """Le département d'un code postal français (« 29900 » → « 29 », « 97400 » → « 974 », la Corse en 2A ou 2B)."""
    cp = re.sub(r'\D', '', code_postal or '')
    if code_pays != 'FR' or len(cp) != 5:
        return ''
    if cp.startswith(('97', '98')):
        return cp[:3]
    if cp.startswith('20'):
        return '2A' if int(cp) < 20200 else '2B'
    return cp[:2]


def prenom_nom(complet):
    mots = nettoyer(complet).split(' ')
    return (mots[0], ' '.join(mots[1:])) if mots and mots[0] else ('', '')


def livraison(libelle):
    if libelle == NUMERIQUE:
        return None
    bas = libelle.lower()
    for motif, titre, methode in LIVRAISONS:
        if re.search(motif, bas):
            return titre, methode
    raise ValueError(f'mode de livraison inconnu : {libelle}')


def paiement(moyen):
    bas = (moyen or '').lower()
    if bas == 'stripe':
        return 'Stripe (Wix)'
    if bas == 'paypal':
        return 'PayPal (Wix)'
    if re.search(r'carte|card|карт|karty|cartão', bas):
        return 'Carte bancaire (Wix)'
    return ''


def repartir(total, poids):
    """Répartit un montant au prorata des poids, au centime, le reste sur la dernière part non nulle."""
    total = centimes(total)
    somme = sum(poids)
    if not poids:
        return []
    if somme == 0:
        parts = [Decimal('0')] * len(poids)
        parts[-1] = total
        return parts
    parts = [centimes(total * p / somme) for p in poids]
    dernier = max(i for i, p in enumerate(poids) if p != 0)
    parts[dernier] += total - sum(parts)
    return parts


def titres(chemin):
    """La table « nom Wix → référence » (outils/ventes/relier_titres.py) : le nom et la référence séparés d'une
    tabulation ; quand plusieurs éditions portent le même nom, une ligne par prix vendu, le prix en troisième colonne,
    rangée sous (nom, prix)."""
    table = {}
    if not chemin or not Path(chemin).exists():
        return table
    for ligne in Path(chemin).read_text(encoding='utf-8').splitlines():
        if not ligne.strip() or ligne.startswith('#'):
            continue
        nom, ref, prix_vendu = (ligne.split('\t') + ['', ''])[:3]
        if ref.strip():
            table[(nom.strip(), centimes(Decimal(prix_vendu))) if prix_vendu.strip() else nom.strip()] = ref.strip()
    return table


def reference(table, nom, prix_vendu):
    """La fiche d'une vente : celle du nom, ou celle du nom à ce prix."""
    return table.get(nom) or table.get((nom, centimes(prix_vendu)), '')


def lire(chemin):
    with open(chemin, encoding='utf-8-sig', newline='') as f:
        lignes = list(csv.DictReader(f))
    commandes = collections.OrderedDict()
    for l in lignes:
        commandes.setdefault(l['Numéro de commande'], []).append(l)
    return commandes


def convertir_commande(lignes, table):
    """Une commande Wix (ses lignes de l'export) → la commande à importer, coordonnées du client comprises."""
    t = lignes[0]
    total = montant(t['Total'])
    reduction = montant(t['Montant global de réduction'])
    taxe = montant(t['Total des taxes'])
    statut_wix = t['Statut du paiement']
    rembourse = montant(t['Montant remboursé'])

    # Les livres : « Prix » est déjà remisé de la réduction de l'article ; la réduction globale se répartit.
    bruts = [montant(l['Prix']) * int(l['Qté']) for l in lignes]
    reductions_article = [montant(l["Montant de réduction de l'article"]) for l in lignes]
    parts_reduction = repartir(reduction, bruts)
    ttc = [b - r for b, r in zip(bruts, parts_reduction)]
    port_ttc = centimes(total - sum(bruts) + reduction)
    if port_ttc < 0:
        raise ValueError(f'commande {t["Numéro de commande"]} : le port serait négatif ({port_ttc})')

    # La TVA telle que Wix l'a facturée : sur le port aussi quand le compte tombe juste, sinon sur les livres seuls.
    taxe_port = Decimal('0')
    if port_ttc and abs(taxe - centimes((sum(ttc) + port_ttc) * TVA_LIVRE / (1 + TVA_LIVRE))) <= CENT * 2:
        taxe_port = centimes(port_ttc * TVA_LIVRE / (1 + TVA_LIVRE))
    taxes = repartir(taxe - taxe_port, ttc)

    sorties = []
    for i, l in enumerate(lignes):
        sous_total_ttc = bruts[i] + reductions_article[i]
        taux = taxes[i] / ttc[i] if ttc[i] else Decimal('0')
        taxe_sous_total = centimes(sous_total_ttc * taux)
        sortie = {
            'nom': nettoyer(l['Élément']),
            'ref': reference(table, nettoyer(l['Élément']), montant(l['Prix'])),
            'qte': int(l['Qté']),
            'sous_total': texte_montant(sous_total_ttc - taxe_sous_total),
            'taxe_sous_total': texte_montant(taxe_sous_total),
            'total': texte_montant(ttc[i] - taxes[i]),
            'taxe': texte_montant(taxes[i]),
            'remboursees': int(l['Quantité remboursée'] or 0),
        }
        if nettoyer(l['Variante']):
            sortie['variante'] = nettoyer(l['Variante'])
        sorties.append(sortie)

    coupons = []
    if reduction:
        coupons.append({'code': nettoyer(t['Code du coupon global']) or 'Réduction Wix', 'montant': texte_montant(reduction)})
    for l, r in zip(lignes, reductions_article):
        if r:
            coupons.append({'code': nettoyer(l["Code de coupon de l'article"]) or 'Réduction Wix', 'montant': texte_montant(r)})

    mode = livraison(nettoyer(t['Mode de livraison']))
    port = None
    if mode:
        port = {'titre': mode[0], 'methode': mode[1], 'wix': nettoyer(t['Mode de livraison']),
                'total': texte_montant(port_ttc - taxe_port), 'taxe': texte_montant(taxe_port)}

    commande = {
        'wix': t['ID de commande'],
        'numero': int(t['Numéro de commande']),
        'date': date_paris(t['Date de création'], t['Heure']).isoformat(),
        'statut': 'refunded' if statut_wix == 'Remboursé' else 'completed',
        'paiement': paiement(t['Moyen de paiement']),
        'total': texte_montant(total),
        'taxe': texte_montant(taxe),
        'lignes': sorties,
        'port': port,
        'coupons': coupons,
        'remboursement': remboursement(statut_wix, rembourse, total, sorties, port, port_ttc),
    }
    commande['client'] = client(t)
    return commande


def remboursement(statut_wix, rembourse, total, lignes, port, port_ttc):
    """Ce qu'on rend, et sur quoi. En entier : tout. En partie : les livres marqués remboursés, ou avec le port, ou le
    port seul, quand le compte tombe juste ; sinon, un montant libre, sans ligne."""
    if statut_wix == 'Payé' or not rembourse:
        return None
    rembourse = centimes(rembourse)
    rendu_port = {'total': port['total'], 'taxe': port['taxe']} if port else None
    if statut_wix == 'Remboursé':
        return {'montant': texte_montant(rembourse),
                'lignes': [{'ligne': i, 'qte': l['qte'], 'total': l['total'], 'taxe': l['taxe']} for i, l in enumerate(lignes)],
                'port': rendu_port if port_ttc else None}
    rendues = []
    for i, l in enumerate(lignes):
        q = min(l['remboursees'], l['qte'])
        if q:
            rendues.append({'ligne': i, 'qte': q,
                            'total': texte_montant(Decimal(l['total']) * q / l['qte']),
                            'taxe': texte_montant(Decimal(l['taxe']) * q / l['qte'])})
    livres = sum(Decimal(r['total']) + Decimal(r['taxe']) for r in rendues)
    proche = lambda a, b: abs(a - b) <= CENT * 2  # noqa: E731
    if rendues and proche(livres, rembourse):
        return {'montant': texte_montant(rembourse), 'lignes': rendues, 'port': None}
    if port_ttc and rendues and proche(livres + port_ttc, rembourse):
        return {'montant': texte_montant(rembourse), 'lignes': rendues, 'port': rendu_port}
    if port_ttc and not rendues and proche(port_ttc, rembourse):
        return {'montant': texte_montant(rembourse), 'lignes': [], 'port': rendu_port}
    return {'montant': texte_montant(rembourse), 'lignes': [], 'port': None}


def client(t):
    """Les coordonnées du client, telles que Wix les donne (l'anonymisation vient ensuite)."""
    prenom, nom = prenom_nom(t['Nom de facturation'] or t['Nom du destinataire'])
    facturation = {
        'first_name': prenom, 'last_name': nom,
        'company': nettoyer(t["Nom d'entreprise de facturation"]),
        'address_1': nettoyer(t['Adresse de facturation']),
        'city': nettoyer(t['Ville de facturation']),
        'postcode': nettoyer(t['Code postal de facturation']),
        'country': pays(t['Pays de facturation'] or t['Pays de livraison']),
        'state': region(t['État de facturation']),
        'phone': nettoyer(t['Téléphone de facturation']),
        'email': nettoyer(t['E-mail de contact']).lower(),
    }
    livraison_ = None
    if nettoyer(t['Nom du destinataire']) or nettoyer(t['Adresse de livraison']):
        p, n = prenom_nom(t['Nom du destinataire'])
        livraison_ = {
            'first_name': p, 'last_name': n,
            'company': nettoyer(t["Nom de l'entreprise destinataire"]),
            'address_1': nettoyer(t['Adresse de livraison']),
            'city': nettoyer(t['Ville de livraison']),
            'postcode': nettoyer(t['Code postal de livraison']),
            'country': pays(t['Pays de livraison']),
            'state': region(t['État/région de livraison']),
            'phone': nettoyer(t['Téléphone du destinataire']),
        }
    return {'anonyme': False, 'facturation': facturation, 'livraison': livraison_,
            'note': nettoyer(t['Note du client'])}


def anonymiser(c):
    """Ce qui reste d'un client ancien : le pays et le département de la livraison (à défaut, de la facturation)."""
    adresse = c['livraison'] or c['facturation']
    code_pays = adresse['country'] or c['facturation']['country']
    return {'anonyme': True, 'pays': code_pays, 'departement': departement(adresse['postcode'], code_pays)}


def convertir(commandes, table, le):
    """Toutes les commandes : les commandes à 0 € écartées, les clients anciens anonymisés."""
    seuil = le.replace(year=le.year - ANS_ANONYMAT)
    sorties, ecartees = [], 0
    for lignes in commandes.values():
        if not montant(lignes[0]['Total']):
            ecartees += 1
            continue
        sorties.append(convertir_commande(lignes, table))
    dernier_achat = {}
    for c in sorties:
        courriel = c['client']['facturation']['email']
        jour = datetime.date.fromisoformat(c['date'][:10])
        dernier_achat[courriel] = max(dernier_achat.get(courriel, jour), jour)
    for c in sorties:
        courriel = c['client']['facturation']['email']
        if not courriel or dernier_achat[courriel] < seuil:
            c['client'] = anonymiser(c['client'])
    sorties.sort(key=lambda c: c['numero'])
    return sorties, ecartees


def comptes(sorties, ecartees):
    """Ce que la commande affiche : des comptes, jamais un titre, un nom ou un montant de vente."""
    lignes = [l for c in sorties for l in c['lignes']]
    return {
        'commandes': len(sorties),
        'écartées (0 €)': ecartees,
        'terminées': sum(1 for c in sorties if c['statut'] == 'completed'),
        'remboursées en entier': sum(1 for c in sorties if c['statut'] == 'refunded'),
        'remboursées en partie': sum(1 for c in sorties if c['statut'] == 'completed' and c['remboursement']),
        'remboursements libres (sans ligne)': sum(1 for c in sorties if c['remboursement'] and not c['remboursement']['lignes'] and not c['remboursement']['port']),
        'clients anonymisés (commandes)': sum(1 for c in sorties if c['client']['anonyme']),
        'lignes': len(lignes),
        'lignes reliées à une fiche': sum(1 for l in lignes if l['ref']),
        'lignes libres': sum(1 for l in lignes if not l['ref']),
        'titres sans fiche': len({l['nom'] for l in lignes if not l['ref']}),
    }


def a_revoir(sorties):
    """Le relevé pour soi : les titres sans fiche, du plus vendu au moins vendu, avec l'année de la dernière vente."""
    exemplaires, derniere = collections.Counter(), {}
    for c in sorties:
        for l in c['lignes']:
            if not l['ref']:
                exemplaires[l['nom']] += l['qte']
                derniere[l['nom']] = max(derniere.get(l['nom'], ''), c['date'][:4])
    lignes = ['# Les titres des ventes Wix sans fiche', '',
              'Hors du dépôt (des chiffres de ventes). Ajouter « nom<TAB>WIX-… » à outils/ventes/titres.tsv pour relier.', '',
              '| Exemplaires | Dernière vente | Nom Wix |', '|---:|---:|---|']
    for nom, n in exemplaires.most_common():
        lignes.append(f'| {n} | {derniere[nom]} | {nom} |')
    return '\n'.join(lignes) + '\n'


def principal(argv=None):
    p = argparse.ArgumentParser(description=__doc__.splitlines()[0])
    p.add_argument('export', help='Commandes.csv, l’export des commandes de Wix')
    p.add_argument('sortie', help='le fichier à déposer sur Kinsta (ventes-wix.json)')
    p.add_argument('--titres', default=str(Path(__file__).with_name('titres.tsv')))
    p.add_argument('--le', help='la date du jour (AAAA-MM-JJ), pour le seuil de l’anonymisation')
    a = p.parse_args(argv)
    le = datetime.date.fromisoformat(a.le) if a.le else datetime.date.today()
    # L'empreinte de l'export et de la table des titres : un même fichier ne s'importe qu'une fois, mais une table
    # complétée refait les commandes qu'elle relie.
    table = Path(a.titres).read_bytes() if Path(a.titres).exists() else b''
    empreinte = hashlib.sha256(Path(a.export).read_bytes() + table).hexdigest()
    sorties, ecartees = convertir(lire(a.export), titres(a.titres), le)
    donnees = {'source': {'empreinte': empreinte, 'converti_le': le.isoformat(),
                          'anonymat_avant': le.replace(year=le.year - ANS_ANONYMAT).isoformat()},
               'commandes': sorties}
    Path(a.sortie).write_text(json.dumps(donnees, ensure_ascii=False, indent=1), encoding='utf-8')
    Path(a.sortie).with_name('ventes-a-revoir.md').write_text(a_revoir(sorties), encoding='utf-8')
    for cle, n in comptes(sorties, ecartees).items():
        print(f'{cle} : {n}')


if __name__ == '__main__':
    sys.exit(principal())
