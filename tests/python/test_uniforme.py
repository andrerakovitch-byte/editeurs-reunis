"""Le titre uniforme dans les notices UNIMARC (outils/catalogue/notices.py) : la zone 500, l'œuvre que publie un livre."""
import xml.etree.ElementTree as ET

from notices import titre_uniforme, unimarc_champs, unimarc_sujets, unimarc_titre, unimarc_uniforme

NOTICE = """<mxc:record xmlns:mxc="info:lc/xmlns/marcxchange-v2" format="UNIMARC" id="ark:/12148/cb438707657">
<mxc:controlfield tag="003">http://catalogue.bnf.fr/ark:/12148/cb438707657</mxc:controlfield>
<mxc:datafield tag="200" ind1="1" ind2=" "><mxc:subfield code="a">Arhipelag Gulag,  1918-1956</mxc:subfield>
<mxc:subfield code="e">opyt hudožestvennogo issledovaniâ</mxc:subfield><mxc:subfield code="h">2</mxc:subfield>
<mxc:subfield code="i">Časti III-IV</mxc:subfield></mxc:datafield>
<mxc:datafield tag="500" ind1="1" ind2="0"><mxc:subfield code="3">12005128</mxc:subfield>
<mxc:subfield code="a">Arhipelag GULAG</mxc:subfield><mxc:subfield code="m">russe</mxc:subfield>
<mxc:subfield code="l">Extrait</mxc:subfield></mxc:datafield>
<mxc:datafield tag="606" ind1=" " ind2=" "><mxc:subfield code="a">Camps de concentration</mxc:subfield>
<mxc:subfield code="y">URSS</mxc:subfield><mxc:subfield code="z">1900-1945</mxc:subfield></mxc:datafield>
</mxc:record>"""


def test_les_zones_d_une_notice():
    champs, controle = unimarc_champs(ET.fromstring(NOTICE))
    assert controle['003'].endswith('cb438707657')
    assert unimarc_titre(champs) == 'Arhipelag Gulag, 1918-1956 : opyt hudožestvennogo issledovaniâ. 2, Časti III-IV'
    assert unimarc_sujets(champs) == ['Camps de concentration -- URSS -- 1900-1945']


def test_le_titre_uniforme():
    champs, _ = unimarc_champs(ET.fromstring(NOTICE))
    assert unimarc_uniforme(champs) == {'uniforme': 'Arhipelag GULAG', 'uniforme_id': '12005128', 'extrait': True}
    assert unimarc_uniforme({}) == {'uniforme': '', 'uniforme_id': '', 'extrait': False}


def test_le_titre_uniforme_le_plus_porte():
    notices = [{'uniforme': 'Arhipelag GULAG', 'uniforme_id': '12005128'},
               {'uniforme': 'Arhipelag GULAG', 'uniforme_id': '12005128'},
               {'uniforme': 'Odin den\' Ivana Denisoviča', 'uniforme_id': '12005999'},
               {'uniforme': ''}]
    assert titre_uniforme(notices, 'bnf') == {'uniforme': 'Arhipelag GULAG', 'uniforme_id': 'bnf:12005128'}
    assert titre_uniforme([{'uniforme': ''}], 'sudoc') == {}
