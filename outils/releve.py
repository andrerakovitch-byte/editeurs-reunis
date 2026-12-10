"""Relève des pages de la bêta telles qu'elles sont en ligne : pour chaque page, une image du haut de la page et son
squelette (chaque élément visible : sa boîte, sa typographie, ses couleurs, son texte), à une largeur d'écran. Lancé
par le workflow « Relever les pages » (.github/workflows/releve.yml) ; le résultat va dans un artefact du workflow,
gardé un jour, jamais dans le dépôt : les pages montrent des photos de la médiathèque.

    python3 outils/releve.py [--site https://…] [--largeur 1440] [--hauteur 6000] [--sortie releve] [chemin …]

Sert à redessiner les pages sur le canevas d'après ce que montre la bêta, sans navigateur de ce côté-ci.
"""
import argparse
import io
import json
import os

from PIL import Image
from playwright.sync_api import sync_playwright

PAGES = [
    '/',
    '/librairie/',
    '/rayon/litterature/',
    '/livre/dieu-et-letat/',
    '/auteur/ivan-bounine/',
    '/auteur/leon-tolstoi/',
    '/librairie/encyclopedie/age-d-argent/',
    '/journal/',
    '/xenia-kirillova-nostalgie-russe/',
    '/centre-culturel/',
    '/centre-culturel/evenements/rencontre-avec-lhistorien-nicolas-werth/',
    '/ymca-press/histoire/',
]
CALME = '*, *::before, *::after { animation: none !important; transition: none !important; caret-color: transparent !important; }'

# Le squelette : les éléments visibles qui portent du texte, une image, un fond ou un filet, dans le haut de la page.
SQUELETTE = """(hauteur) => {
    const sortie = [];
    const garder = ['font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'letter-spacing',
        'text-transform', 'text-align', 'color', 'background-color', 'border-top', 'border-bottom', 'border-left',
        'border-right', 'padding', 'margin', 'gap', 'display', 'grid-template-columns', 'opacity', 'font-size-adjust'];
    for (const el of document.querySelectorAll('body *')) {
        if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEMPLATE', 'LINK', 'META'].includes(el.tagName)) continue;
        const r = el.getBoundingClientRect();
        const y = r.top + window.scrollY;
        if (r.width < 1 || r.height < 1 || y > hauteur) continue;
        const cs = getComputedStyle(el);
        if (cs.visibility === 'hidden' || cs.display === 'none' || +cs.opacity === 0) continue;
        const texte = [...el.childNodes].filter(n => n.nodeType === 3).map(n => n.textContent).join(' ').replace(/\\s+/g, ' ').trim();
        const fond = cs.backgroundColor !== 'rgba(0, 0, 0, 0)' || cs.backgroundImage !== 'none';
        const filet = ['Top', 'Bottom', 'Left', 'Right'].some(c => parseFloat(cs['border' + c + 'Width']) > 0);
        const image = ['IMG', 'SVG', 'VIDEO', 'PICTURE', 'IFRAME'].includes(el.tagName.toUpperCase());
        if (!texte && !fond && !filet && !image) continue;
        const style = {};
        for (const p of garder) style[p] = cs.getPropertyValue(p);
        sortie.push({
            balise: el.tagName.toLowerCase(),
            classes: typeof el.className === 'string' ? el.className : '',
            x: Math.round(r.left), y: Math.round(y), l: Math.round(r.width), h: Math.round(r.height),
            texte: texte.slice(0, 160),
            image: image ? (el.currentSrc || el.getAttribute('src') || '').split('/').pop().slice(0, 80) : undefined,
            style,
        });
    }
    return sortie;
}"""


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('chemins', nargs='*')
    ap.add_argument('--site', default='https://editeursreunis.kinsta.cloud')
    ap.add_argument('--largeur', type=int, default=1440)
    ap.add_argument('--hauteur', type=int, default=6000)
    ap.add_argument('--sortie', default='releve')
    args = ap.parse_args()
    os.makedirs(args.sortie, exist_ok=True)
    chemins = args.chemins or PAGES
    with sync_playwright() as p:
        nav = p.chromium.launch()
        page = nav.new_page(device_scale_factor=1, viewport={'width': args.largeur, 'height': 900})
        for chemin in chemins:
            nom = (chemin.strip('/').replace('/', '_') or 'accueil')[:80]
            try:
                page.goto(args.site + chemin, wait_until='load', timeout=90000)
                page.evaluate("document.querySelectorAll('img').forEach(i => { i.loading = 'eager'; i.decoding = 'sync'; })")
                page.add_style_tag(content=CALME)
                try:
                    page.wait_for_function('[...document.images].every(i => i.complete)', timeout=30000)
                except Exception:  # une image qui ne vient pas : la page se relève quand même
                    pass
                page.evaluate('document.fonts.ready.then(() => true)')
                page.wait_for_timeout(800)
                total = page.evaluate('document.documentElement.scrollHeight')
                hauteur = min(args.hauteur, total)
                png = page.screenshot(full_page=True, clip={'x': 0, 'y': 0, 'width': args.largeur, 'height': hauteur})
                Image.open(io.BytesIO(png)).convert('RGB').save(os.path.join(args.sortie, f'{nom}.jpg'), quality=82)
                squelette = page.evaluate(SQUELETTE, hauteur)
                with open(os.path.join(args.sortie, f'{nom}.json'), 'w', encoding='utf-8') as f:
                    json.dump({'chemin': chemin, 'largeur': args.largeur, 'hauteur_totale': total, 'elements': squelette},
                              f, ensure_ascii=False)
                print(f'{chemin} : {total} px de haut, {len(squelette)} éléments')
            except Exception as erreur:  # une page qui ne répond pas n'arrête pas les autres
                print(f'{chemin} : erreur, {str(erreur).splitlines()[0][:160]}')
        nav.close()


if __name__ == '__main__':
    main()
