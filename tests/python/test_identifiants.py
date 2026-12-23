"""Les identifiants proposés par Wikidata (outils/catalogue/identifiants.py) : les jugements, sans réseau."""
from identifiants import annee, annee_unique, champs_oeuvre, champs_personne, juger_oeuvre, juger_personne, memes_noms, regrouper


def candidat_personne(qid, nom, naissance='', mort='', bnf=()):
    return {'qid': qid, 'itemLabel': nom, 'itemDescription': '', 'naissance': naissance, 'mort': mort,
            'bnf': list(bnf), 'viaf': [], 'idref': [], 'isni': []}


def test_annee():
    assert annee('Kislovodsk, 11 décembre 1918') == 1918
    assert annee('1918-12-11T00:00:00Z') == 1918
    assert annee('-0400-01-01T00:00:00Z') == 0
    assert annee('') == 0


def test_memes_noms_dans_les_deux_alphabets():
    assert memes_noms('Alexandre Soljenitsyne', 'Александр Солженицын')
    assert memes_noms('Struve, Nikita', 'Nikita Struve')
    assert not memes_noms('Nikita Struve', 'Pierre Struve')


def test_une_personne_sure_par_le_nom_et_les_dates():
    p = {'id': 86, 'nom': 'Alexandre Soljenitsyne', 'graphies': [], 'naissance': 1918, 'mort': 2008}
    prop = juger_personne(p, [candidat_personne('Q34474', 'Alexandre Soljenitsyne', '1918-12-11T00:00:00Z', '2008-08-03T00:00:00Z', ['119251102'])])
    assert prop['niveau'] == 'sur'
    assert prop['champs'] == {'er_wikidata': 'Q34474', 'er_naissance': '1918', 'er_deces': '2008', 'er_bnf': 'cb119251102'}


def test_une_date_qui_ne_concorde_pas_ecarte_le_candidat():
    p = {'id': 1, 'nom': 'Pierre Struve', 'graphies': [], 'naissance': 1870, 'mort': 1944}
    assert juger_personne(p, [candidat_personne('Q1', 'Pierre Struve', '1925-01-01T00:00:00Z')]) is None


def test_sans_dates_un_seul_homonyme_est_probable_deux_sont_a_voir():
    p = {'id': 2, 'nom': 'Natalia Soljénitsyne', 'graphies': [], 'naissance': 0, 'mort': 0}
    assert juger_personne(p, [candidat_personne('Q2', 'Natalia Soljenitsyne')])['niveau'] == 'probable'
    deux = juger_personne(p, [candidat_personne('Q2', 'Natalia Soljenitsyne'), candidat_personne('Q3', 'Natalia Soljenitsyne')])
    assert deux['niveau'] == 'a_voir'
    assert [a['qid'] for a in deux['autres']] == ['Q3']


def test_un_refus_ne_revient_pas():
    p = {'id': 2, 'nom': 'Natalia Soljénitsyne', 'graphies': [], 'naissance': 0, 'mort': 0, 'refus': ['Q2']}
    assert juger_personne(p, [candidat_personne('Q2', 'Natalia Soljenitsyne')]) is None


def oeuvre_wd(qid, titre, auteurs_qid, auteurs_noms, dates=(), langues=(), titres=()):
    return {'qid': qid, 'itemLabel': titre, 'itemDescription': '', 'auteur': list(auteurs_qid),
            'auteurLabel': list(auteurs_noms), 'date': list(dates), 'langue': list(langues), 'titre': list(titres), 'bnf': []}


def test_une_oeuvre_sure_par_sa_notice_bnf():
    o = {'id': 3918, 'titre': 'L’Archipel du Goulag', 'auteurs_noms': ['Alexandre Soljenitsyne']}
    bnf = [dict(oeuvre_wd('Q369944', "L'Archipel du Goulag", ['Q34474'], ['Alexandre Soljenitsyne'], ['1973-01-01T00:00:00Z'], ['Q7737']), bnf='120051289')]
    prop = juger_oeuvre(o, [], [], bnf)
    assert prop['niveau'] == 'sur'
    assert prop['champs']['er_premiere_parution'] == '1973'
    assert prop['champs']['er_bnf'] == 'cb120051289'
    assert prop['champs']['er_langue_originale'] == 'russe'


def test_une_oeuvre_par_l_auteur_et_le_titre():
    o = {'id': 5, 'titre': 'Le Maître et Marguerite', 'auteurs_noms': ['Mikhaïl Boulgakov']}
    c = oeuvre_wd('Q188538', 'Le Maître et Marguerite', ['Q835'], ['Mikhaïl Boulgakov'], ['1967-01-01T00:00:00Z', '1928-01-01T00:00:00Z'], ['Q7737'], ['Мастер и Маргарита'])
    assert juger_oeuvre(o, [c], ['Q835'])['niveau'] == 'sur'
    prop = juger_oeuvre(o, [c], [])
    assert prop['niveau'] == 'probable'
    assert 'er_premiere_parution' not in prop['champs'], 'deux années de parution : à trancher par un humain'
    assert prop['champs']['er_titre_ru'] == 'Мастер и Маргарита'


def test_un_autre_auteur_n_est_pas_la_meme_oeuvre():
    o = {'id': 5, 'titre': 'Crime et Châtiment', 'auteurs_noms': ['Fiodor Dostoïevski']}
    c = oeuvre_wd('Q9', 'Crime et Châtiment', ['Q10'], ['Variety Artworks'])
    assert juger_oeuvre(o, [c], []) is None


def test_le_titre_original_garde_sa_langue():
    o = {'id': 6, 'titre': 'Zoo', 'titre_original': ''}
    champs = champs_oeuvre(oeuvre_wd('Q1', 'Zoo', [], [], langues=['Q188'], titres=['Zoo oder Briefe nicht über die Liebe']), o)
    assert champs['er_langue_originale'] == 'allemand'
    assert champs['er_titre_original'] == 'Zoo oder Briefe nicht über die Liebe'


def test_regrouper_les_lignes_de_sparql():
    lignes = [
        {'item': {'value': 'http://www.wikidata.org/entity/Q1'}, 'itemLabel': {'value': 'A'}, 'bnf': {'value': '1'}},
        {'item': {'value': 'http://www.wikidata.org/entity/Q1'}, 'itemLabel': {'value': 'A'}, 'bnf': {'value': '2'}},
    ]
    assert regrouper(lignes, ('bnf',)) == [{'qid': 'Q1', 'itemLabel': 'A', 'bnf': ['1', '2']}]


def test_les_annees_de_naissance_et_de_mort_seulement_si_wikidata_n_en_donne_qu_une():
    assert annee_unique(['1918-12-11T00:00:00Z', '1918-01-01T00:00:00Z']) == '1918'
    assert annee_unique(['1967-01-01T00:00:00Z', '1928-01-01T00:00:00Z']) == ''
    assert annee_unique(['']) == ''
    lignes = [
        {'item': {'value': 'http://www.wikidata.org/entity/Q1'}, 'naissance': {'value': '1890-01-01T00:00:00Z'}},
        {'item': {'value': 'http://www.wikidata.org/entity/Q1'}, 'naissance': {'value': '1891-01-01T00:00:00Z'}, 'mort': {'value': '1960-05-30T00:00:00Z'}},
    ]
    c = regrouper(lignes, ('bnf', 'viaf', 'idref', 'isni'))[0]
    assert c['naissance'] == '1890-01-01T00:00:00Z'
    assert champs_personne(c) == {'er_wikidata': 'Q1', 'er_deces': '1960'}
