"""Les polices de l'image de partage (theme/editeurs-reunis/inc/image-partage.php).

GD dessine avec des fichiers TrueType, pas avec les woff2 du site : ce script les en tire, une fois, dans
theme/editeurs-reunis/assets/fonts/partage/ (EB Garamond romain et italique, par sous-ensemble : latin, latin étendu,
cyrillique ; l'Inter au poids 500 et au corps optique 22, tirée de la police variable, par sous-ensemble), avec glyphes.json : pour chaque caractère, le fichier
qui le porte et sa chasse (en em). L'image place ses lettres une à une avec ces chasses (GD ne sait ni l'interlettrage,
ni la chasse d'un caractère seul).

    python3 outils/polices_partage.py
"""
import json
import pathlib

from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

RACINE = pathlib.Path(__file__).resolve().parent.parent
POLICES = RACINE / 'theme/editeurs-reunis/assets/fonts'
SORTIE = POLICES / 'partage'

FAMILLES = {
    'garamond': ['eb-garamond-latin-400-normal', 'eb-garamond-latin-ext-400-normal', 'eb-garamond-cyrillic-400-normal', 'eb-garamond-cyrillic-ext-400-normal'],
    'garamond-italique': ['eb-garamond-latin-400-italic', 'eb-garamond-latin-ext-400-italic', 'eb-garamond-cyrillic-400-italic'],
    'inter': ['inter-latin', 'inter-latin-ext', 'inter-cyrillic', 'inter-cyrillic-ext'],
}


def main():
    SORTIE.mkdir(exist_ok=True)
    table = {}
    for famille, sources in FAMILLES.items():
        fichiers, glyphes, metriques = [], {}, None
        for i, source in enumerate(sources):
            f = TTFont(POLICES / f'{source}.woff2')
            if 'fvar' in f:
                f = instancer.instantiateVariableFont(f, {'wght': 500, 'opsz': 22} if famille == 'inter' else {'wght': 400})
            f.flavor = None
            nom = source.replace('eb-garamond-', 'garamond-').replace('-400-normal', '').replace('-400-italic', '-italique')
            if famille == 'inter':
                nom = source.replace('inter-', 'inter-500-', 1)
            f.save(SORTIE / f'{nom}.ttf')
            fichiers.append(f'{nom}.ttf')
            upem = f['head'].unitsPerEm
            if metriques is None:
                os2 = f['OS/2']
                metriques = {'ascent': round(os2.sTypoAscender / upem, 4), 'descent': round(-os2.sTypoDescender / upem, 4), 'gap': round(os2.sTypoLineGap / upem, 4)}
            hmtx = f['hmtx']
            for cp, glyphe in f.getBestCmap().items():
                if str(cp) not in glyphes:  # le premier fichier qui porte le caractère
                    glyphes[str(cp)] = [i, round(hmtx[glyphe][0] / upem, 4)]
        table[famille] = {**metriques, 'fichiers': fichiers, 'glyphes': glyphes}
    (SORTIE / 'glyphes.json').write_text(json.dumps(table, separators=(',', ':'), ensure_ascii=False))
    for famille, t in table.items():
        print(famille, len(t['glyphes']), 'caractères', t['fichiers'])


if __name__ == '__main__':
    main()
