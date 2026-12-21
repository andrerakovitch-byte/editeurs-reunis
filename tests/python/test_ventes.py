"""L'historique des ventes Wix converti pour WooCommerce (outils/ventes/commandes_wix.py), sur des commandes inventées."""
import collections
import datetime
from decimal import Decimal

import pytest
from commandes_wix import (
    comptes, convertir, departement, livraison, paiement, pays, prenom_nom, region, repartir,
)

COLONNES = (
    'Numéro de commande', 'Date de création', 'Heure', 'E-mail de contact', 'Note du client', 'ID de commande',
    'Élément', 'Variante', 'Qté', 'Quantité remboursée', 'Prix', "Code de coupon de l'article",
    "Montant de réduction de l'article", 'Mode de livraison', 'Nom du destinataire', 'Téléphone du destinataire',
    "Nom de l'entreprise destinataire", 'Pays de livraison', 'État/région de livraison', 'Ville de livraison',
    'Adresse de livraison', 'Code postal de livraison', 'Nom de facturation', 'Téléphone de facturation',
    "Nom d'entreprise de facturation", 'Pays de facturation', 'État de facturation', 'Ville de facturation',
    'Adresse de facturation', 'Code postal de facturation', 'Statut du paiement', 'Moyen de paiement',
    'Code du coupon global', 'Montant global de réduction', "Frais d'expédition", 'Total des taxes', 'Total',
    'Montant remboursé',
)


def ligne(**champs):
    base = dict.fromkeys(COLONNES, '')
    base.update({
        'Numéro de commande': '10500', 'Date de création': 'Mar 4, 2025', 'Heure': '3:05:00 PM',
        'E-mail de contact': 'lecteur@example.invalid', 'ID de commande': 'aaaa-0001',
        'Élément': 'Les Douze - Alexandre Blok', 'Qté': '1', 'Quantité remboursée': '0', 'Prix': '15.00',
        'Mode de livraison': 'Livraison colissimo', 'Nom du destinataire': 'Anne  Martin',
        'Téléphone du destinataire': '"+33600000000"', 'Pays de livraison': 'FRA', 'Ville de livraison': 'Quimper',
        'Adresse de livraison': '1 rue des Essais', 'Code postal de livraison': '"29000"',
        'Nom de facturation': 'Anne  Martin', 'Pays de facturation': 'FRA', 'Code postal de facturation': '"29000"',
        'Statut du paiement': 'Payé', 'Moyen de paiement': 'Stripe', 'Montant global de réduction': '0.00',
        "Frais d'expédition": '4.27', 'Total des taxes': '0.78', 'Total': '19.50', 'Montant remboursé': '0.00',
    })
    base.update(champs)
    return base


def commandes(*lignes):
    c = collections.OrderedDict()
    for l in lignes:
        c.setdefault(l['Numéro de commande'], []).append(l)
    return c


def une(*lignes, table=None, le='2026-12-21'):
    sorties, _ = convertir(commandes(*lignes), table or {}, datetime.date.fromisoformat(le))
    assert len(sorties) == 1
    return sorties[0]


def somme(*valeurs):
    return sum(Decimal(v) for v in valeurs)


def test_le_port_se_calcule_par_difference_et_la_tva_suit_wix():
    c = une(ligne())
    l, p = c['lignes'][0], c['port']
    # 15 € de livre, 4,50 € de port TTC (4,27 HT dans la colonne de Wix), 0,78 € de TVA sur le livre seul.
    assert (l['total'], l['taxe']) == ('14.22', '0.78')
    assert (p['total'], p['taxe'], p['titre'], p['methode']) == ('4.50', '0.00', 'Colissimo', 'flat_rate')
    assert somme(l['total'], l['taxe'], p['total'], p['taxe']) == Decimal(c['total'])


def test_la_tva_du_port_quand_wix_l_a_comptee():
    c = une(ligne(**{'Total des taxes': '1.02'}))
    assert (c['port']['total'], c['port']['taxe']) == ('4.27', '0.23')
    assert c['lignes'][0]['taxe'] == '0.79'
    assert somme(c['lignes'][0]['total'], c['lignes'][0]['taxe'], c['port']['total'], c['port']['taxe']) == Decimal('19.50')


def test_la_reduction_globale_se_retranche_mais_pas_celle_de_l_article():
    globale = une(ligne(**{'Prix': '39.00', 'Montant global de réduction': '7.80', 'Code du coupon global': 'AMIS',
                           'Total': '35.70', 'Total des taxes': '1.63'}))
    assert globale['port']['total'] == '4.50'
    assert globale['coupons'] == [{'code': 'AMIS', 'montant': '7.80'}]
    l = globale['lignes'][0]
    assert somme(l['sous_total'], l['taxe_sous_total']) == Decimal('39.00')
    assert somme(l['total'], l['taxe']) == Decimal('31.20')
    # « Prix » est déjà remisé : 21,85 € × 2 avec 2,30 € de réduction, 18 € de port, 61,70 € en tout.
    article = une(ligne(**{'Prix': '21.85', 'Qté': '2', "Montant de réduction de l'article": '2.30',
                           "Code de coupon de l'article": 'XYZ', 'Total': '61.70', "Frais d'expédition": '18.00',
                           'Total des taxes': '0.00', 'Pays de livraison': 'CHE', 'Mode de livraison': 'Colissimo international'}))
    assert article['port']['total'] == '18.00'
    assert somme(article['lignes'][0]['sous_total']) == Decimal('46.00')
    assert article['coupons'] == [{'code': 'XYZ', 'montant': '2.30'}]


def test_remboursee_en_entier():
    c = une(ligne(**{'Statut du paiement': 'Remboursé', 'Montant remboursé': '19.50', 'Quantité remboursée': '1'}))
    assert c['statut'] == 'refunded'
    r = c['remboursement']
    assert r['montant'] == '19.50' and len(r['lignes']) == 1 and r['port'] == {'total': '4.50', 'taxe': '0.00'}


def test_remboursee_en_partie_les_livres_le_port_ou_un_montant_libre():
    def deux(rembourse):
        commun = {'Total': '34.50', 'Total des taxes': '1.56', 'Statut du paiement': 'Partiellement remboursée',
                  'Montant remboursé': rembourse}
        return ligne(**commun, **{'Élément': 'Zoo - Victor Chklovski', 'Quantité remboursée': '1'}), ligne(**commun)

    livres = une(*deux('15.00'))
    assert livres['statut'] == 'completed'
    assert [x['ligne'] for x in livres['remboursement']['lignes']] == [0] and livres['remboursement']['port'] is None
    avec_port = une(*deux('19.50'))
    assert avec_port['remboursement']['port'] == {'total': '4.50', 'taxe': '0.00'}
    port_seul = une(ligne(**{'Statut du paiement': 'Partiellement remboursée', 'Montant remboursé': '4.50'}))
    assert port_seul['remboursement']['lignes'] == [] and port_seul['remboursement']['port']
    libre = une(ligne(**{'Statut du paiement': 'Partiellement remboursée', 'Montant remboursé': '10.00'}))
    assert libre['remboursement'] == {'montant': '10.00', 'lignes': [], 'port': None}


def test_les_clients_anciens_sont_anonymises_les_autres_gardes():
    ancien = ligne()
    sorties, _ = convertir(commandes(
        ancien,
        ligne(**{'Numéro de commande': '11100', 'ID de commande': 'b', 'Date de création': 'Jan 5, 2026',
                 'E-mail de contact': 'Fidele@Example.invalid'}),
        ligne(**{'Numéro de commande': '10400', 'ID de commande': 'c', 'Date de création': 'Jan 5, 2022',
                 'E-mail de contact': 'fidele@example.invalid'}),
    ), {}, datetime.date(2026, 12, 21))
    par_numero = {c['numero']: c['client'] for c in sorties}
    assert par_numero[10500]['anonyme'] is False  # mars 2025 : moins de trois ans
    assert par_numero[10400]['anonyme'] is False and par_numero[11100]['anonyme'] is False  # un achat récent garde tout
    vieux, _ = convertir(commandes(ancien), {}, datetime.date(2028, 6, 1))
    assert vieux[0]['client'] == {'anonyme': True, 'pays': 'FR', 'departement': '29'}


def test_les_coordonnees_gardees_sont_nettoyees():
    c = une(ligne())['client']
    assert c['facturation']['email'] == 'lecteur@example.invalid'
    assert c['livraison']['first_name'] == 'Anne' and c['livraison']['last_name'] == 'Martin'
    assert c['livraison']['phone'] == '+33600000000' and c['livraison']['postcode'] == '29000'


def test_la_commande_a_zero_euro_est_ecartee_et_les_titres_relies():
    sorties, ecartees = convertir(commandes(
        ligne(**{'Numéro de commande': '10046', 'ID de commande': 'z', 'Total': '0.00', 'Code du coupon global': 'TEST GRATUIT'}),
        ligne(),
    ), {'Les Douze - Alexandre Blok': 'WIX-12345678'}, datetime.date(2026, 12, 21))
    assert ecartees == 1 and sorties[0]['lignes'][0]['ref'] == 'WIX-12345678'
    n = comptes(sorties, ecartees)
    assert n['lignes reliées à une fiche'] == 1 and n['titres sans fiche'] == 0


def test_la_date_est_a_l_heure_de_paris():
    assert une(ligne())['date'] == '2025-03-04T15:05:00+01:00'
    assert une(ligne(**{'Date de création': 'Jul 4, 2025', 'Heure': '12:30:00 AM'}))['date'] == '2025-07-04T00:30:00+02:00'


def test_les_petites_fonctions():
    assert departement('97400', 'FR') == '974' and departement('20137', 'FR') == '2A' and departement('20200', 'FR') == '2B'
    assert departement('1000', 'BE') == ''
    assert region('US-NY') == 'NY' and region('FR-IDF') == '' and region('undefined') == ''
    assert pays('che') == 'CH' and pays('') == ''
    with pytest.raises(ValueError):
        pays('XXX')
    assert prenom_nom('  Jean  de La Fontaine ') == ('Jean', 'de La Fontaine')
    assert livraison('Забрать в магазине, нажать и забрать') == ('Retrait à la librairie', 'local_pickup')
    assert livraison('Parcel relay - сбор в реле') == ('Point relais', 'flat_rate')
    assert livraison('Colissimo Outre-mer')[0] == 'Colissimo international'
    assert livraison('Post Livres brochures')[0] == 'La Poste'
    assert livraison('Digital Product') is None
    with pytest.raises(ValueError):
        livraison('Pigeon voyageur')
    assert paiement('Кредитные и дебетовые карты') == 'Carte bancaire (Wix)' and paiement('PayPal') == 'PayPal (Wix)'
    assert paiement('N/A') == ''
    assert repartir(Decimal('1.00'), [Decimal('1'), Decimal('1'), Decimal('1')]) == [Decimal('0.33'), Decimal('0.33'), Decimal('0.34')]
    assert repartir(Decimal('0.50'), [Decimal('0'), Decimal('0')]) == [Decimal('0'), Decimal('0.50')]


def test_la_table_des_titres_relie_au_nom_puis_au_prix(tmp_path):
    from commandes_wix import titres
    from relier_titres import cle, mots, relier
    table = tmp_path / 'titres.tsv'
    table.write_text('# commentaire\nZoo - Victor Chklovski\tWIX-AAAA0001\n'
                     'Les Douze - Alexandre Blok\tWIX-BBBB0001\t10.00\nLes Douze - Alexandre Blok\tWIX-BBBB0002\t20.00\n',
                     encoding='utf-8')
    t = titres(table)
    une_douze = une(ligne(**{'Prix': '20.00', 'Total': '24.50', 'Total des taxes': '1.04'}), table=t)
    assert une_douze['lignes'][0]['ref'] == 'WIX-BBBB0002'
    assert une(ligne(**{'Élément': 'Zoo - Victor Chklovski'}), table=t)['lignes'][0]['ref'] == 'WIX-AAAA0001'
    assert cle('Récits de la Kolyma – Varlam Chalamov') == cle('Recits de la Kolyma - Varlam Chalamov')
    assert mots('Мик - Николай Гумилев') == mots('Мик Гумилев Николай')
    wix = [{'fieldType': 'PRODUCT', 'handle': 'Product_aaaa0001-xx', 'name': 'Zoo - Victor Chklovski'}]
    boutique = [{'UGS': 'WIX-AAAA0001', 'Nom': 'Zoo', 'Auteurs': 'Victor Chklovski'},
                {'UGS': 'WIX-CCCC0001', 'Nom': 'Мик', 'Auteurs': 'Гумилев Николай'},
                {'UGS': 'WIX-DDDD0001', 'Nom': 'Les Douze', 'Auteurs': 'Alexandre Blok'},
                {'UGS': 'WIX-DDDD0002', 'Nom': 'Les Douze', 'Auteurs': 'Alexandre Blok'}]
    r = relier(['Zoo - Victor Chklovski', 'Zoo – Victor Chklovski', 'Мик - Николай Гумилев', 'Les Douze - Alexandre Blok',
                'Inconnu au bataillon'], wix, boutique)
    assert r['Zoo - Victor Chklovski'] == ('WIX-AAAA0001', 'nom exact')
    assert r['Zoo – Victor Chklovski'] == ('WIX-AAAA0001', 'clé du nom')
    assert r['Мик - Николай Гумилев'] == ('WIX-CCCC0001', 'mêmes mots')
    assert r['Les Douze - Alexandre Blok'] == ('', 'plusieurs : WIX-DDDD0001, WIX-DDDD0002')
    assert r['Inconnu au bataillon'] == ('', '')
