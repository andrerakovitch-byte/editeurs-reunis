"""Relève des pages de la bêta telles qu'elles sont en ligne : pour chaque page, une image du haut de la page, son
squelette (chaque élément visible : sa boîte, sa typographie, ses couleurs, son texte) et sa copie figée (le HTML de la
page, chaque élément avec ses styles calculés écrits sur lui, sans feuille ni script), à une largeur d'écran. Lancé
par le workflow « Relever les pages » (.github/workflows/releve.yml) ; le résultat va dans un artefact du workflow,
gardé un jour, jamais dans le dépôt : les pages montrent des photos de la médiathèque.

    python3 outils/releve.py [--site https://…] [--largeur 1440] [--hauteur 6000] [--sortie releve] [chemin …]

Sert à redessiner les pages sur le canevas d'après ce que montre la bêta, sans navigateur de ce côté-ci.
"""
import argparse
import io
import re
import json
import os
import time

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


# La copie figée : le corps de la page, chaque élément avec les styles que le navigateur lui calcule (seulement ceux qui
# diffèrent de son défaut, ou de son parent pour les propriétés héritées), ses ::before et ::after devenus de vrais
# éléments, les images à leur adresse sur la bêta. Coupée à la hauteur relevée.
FIGER = r"""(H) => {
    const t0 = performance.now();
    const SAUTER = /^(transition|animation|will-change|cursor|pointer-events|user-select|touch-action|scroll-|overscroll|content-visibility|contain|view-transition|caret-color|outline|resize|speak|math-|ruby-|perspective-origin|transform-origin|inset-|block-size|inline-size|min-block|min-inline|max-block|max-inline|margin-block|margin-inline|padding-block|padding-inline|border-block|border-inline|border-start|border-end|overflow-block|overflow-inline|x$|y$|r$|rx$|ry$|cx$|cy$|d$|fill|stroke|marker|stop-|flood-|lighting-color|color-interpolation|shape-rendering|vector-effect|paint-order|buffered-rendering|dominant-baseline|alignment-baseline|baseline-shift|text-anchor|clip-rule|mask-type|-webkit-(?!line-clamp|box-orient|mask))/;
    const HERITEES = new Set(['color', 'font-family', 'font-size', 'font-style', 'font-weight', 'font-stretch', 'line-height',
        'letter-spacing', 'word-spacing', 'text-align', 'text-transform', 'text-indent', 'white-space', 'white-space-collapse',
        'text-wrap', 'text-wrap-mode', 'text-wrap-style', 'visibility', 'font-feature-settings', 'font-variant',
        'font-variant-ligatures', 'font-variant-numeric', 'font-variant-caps', 'font-variant-east-asian',
        'font-variant-alternates', 'font-variant-position', 'font-kerning', 'font-optical-sizing', 'font-size-adjust',
        'font-synthesis', 'font-synthesis-weight', 'font-synthesis-style', 'font-synthesis-small-caps', 'font-palette',
        'font-variation-settings', 'list-style-type', 'list-style-position', 'list-style-image', 'hyphens',
        'overflow-wrap', 'word-break', 'line-break', 'text-rendering', 'quotes', 'orphans', 'widows', 'tab-size',
        'direction', 'writing-mode', 'text-orientation', 'text-underline-position', 'text-underline-offset',
        'text-decoration-skip-ink', 'text-emphasis-style', 'text-emphasis-position', 'text-shadow', 'border-collapse',
        'border-spacing', 'empty-cells', 'caption-side', 'image-rendering', 'color-scheme', 'forced-color-adjust',
        'hanging-punctuation', 'text-align-last', 'text-justify', 'text-size-adjust', 'accent-color', 'print-color-adjust',
        'dynamic-range-limit', 'interpolate-size', 'text-autospace', 'text-spacing-trim', 'text-box-trim', 'text-box-edge',
        'font-language-override', 'hyphenate-character', 'hyphenate-limit-chars', 'word-boundary-detection',
        'paint-order', 'pointer-events', 'cursor', 'speak', 'user-select']);
    const ifr = document.createElement('iframe');
    ifr.style.cssText = 'position:absolute;width:0;height:0;border:0;left:-9999px';
    document.body.appendChild(ifr);
    const idoc = ifr.contentDocument;
    idoc.open(); idoc.write('<!doctype html><html><head></head><body></body></html>'); idoc.close();
    const defauts = {};
    const carte = (cs) => { const o = {}; for (let i = 0; i < cs.length; i++) { const p = cs[i]; o[p] = cs.getPropertyValue(p); } return o; };
    const defaut = (tag) => {
        if (!defauts[tag]) {
            const e = idoc.createElement(tag);
            if (tag === 'a') e.setAttribute('href', '#');
            idoc.body.appendChild(e);
            defauts[tag] = carte(ifr.contentWindow.getComputedStyle(e)); e.remove();
        }
        return defauts[tag];
    };
    // Les ::before et ::after deviennent des éléments : leurs styles calculés posés sur un <span>.
    const masque = document.createElement('style');
    masque.textContent = '[data-er-av]::before{content:none!important}[data-er-ap]::after{content:none!important}';
    // Le texte d'un ::before ou d'un ::after : ses chaînes, ses attr(), et ses compteurs, numérotés dans l'ordre de la
    // page pour chaque nom (le sommaire d'un article, ses parties), en chiffres arabes ou romains.
    const compteurs = {};
    const romain = (n) => { let r = ''; for (const [v, l] of [[1000, 'M'], [900, 'CM'], [500, 'D'], [400, 'CD'], [100, 'C'], [90, 'XC'], [50, 'L'], [40, 'XL'], [10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']]) while (n >= v) { r += l; n -= v; } return r; };
    const contenu = (c, el) => {
        let out = '';
        const re = /"((?:[^"\\]|\\.)*)"|counters?\(\s*([\w-]+)\s*(?:,\s*(?:"[^"]*"\s*,\s*)?([\w-]+))?\s*\)|attr\(\s*([\w-]+)\s*\)/g;
        let m;
        while ((m = re.exec(c))) {
            if (m[1] !== undefined) out += m[1].replace(/\\([0-9a-f]{1,6}) ?/gi, (_, h) => String.fromCodePoint(parseInt(h, 16))).replace(/\\(.)/g, '$1');
            else if (m[2]) {
                const n = compteurs[m[2]] = (compteurs[m[2]] || 0) + 1;
                const st = m[3] || 'decimal';
                out += st === 'upper-roman' ? romain(n) : st === 'lower-roman' ? romain(n).toLowerCase() : st === 'decimal-leading-zero' ? String(n).padStart(2, '0') : String(n);
            } else if (m[4]) out += el.getAttribute(m[4]) || '';
        }
        return out;
    };
    const pseudos = [];
    for (const el of document.querySelectorAll('body *')) {
        if (el.closest('svg') || ['SCRIPT', 'STYLE', 'IFRAME', 'SELECT', 'INPUT', 'TEXTAREA', 'IMG', 'BR'].includes(el.tagName)) continue;
        // Seulement dans la hauteur relevée : une longue page (l'Âge d'argent, 19 000 px) y passait des minutes.
        if (el.getBoundingClientRect().top + window.scrollY > H + 40) continue;
        for (const [qui, attr] of [['::before', 'data-er-av'], ['::after', 'data-er-ap']]) {
            const cs = getComputedStyle(el, qui);
            const c = cs.getPropertyValue('content');
            if (!c || c === 'none' || c === 'normal' || cs.display === 'none') continue;
            const span = document.createElement('span');
            let decl = '';
            for (let i = 0; i < cs.length; i++) { const p = cs[i]; if (p !== 'content') decl += p + ':' + cs.getPropertyValue(p) + ';'; }
            span.style.cssText = decl;
            span.textContent = contenu(c, el);
            pseudos.push([el, qui, span, attr]);
        }
    }
    for (const [el, qui, span, attr] of pseudos) {
        el.setAttribute(attr, '');
        if (qui === '::before') el.prepend(span); else el.append(span);
    }
    document.head.appendChild(masque);
    void document.body.offsetHeight;
    const abs = (u) => { try { return new URL(u, location.href).href; } catch (e) { return u; } };
    const esc = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const escA = (t) => esc(t).replace(/"/g, '&quot;');
    const aDuTexte = (el) => [...el.childNodes].some(n => (n.nodeType === 3 && n.textContent.trim()) || (n.nodeType === 1 && n.textContent.trim()));
    const styles = (el, cs, parent, tag) => {
        const d = defaut(tag), dDiv = defaut('div');
        const serre = cs.getPropertyValue('-webkit-line-clamp');
        const texteDirect = [...el.childNodes].some(n => n.nodeType === 3 && n.textContent.trim());
        const fluxParent = el.parentElement && /flex|grid/.test(getComputedStyle(el.parentElement).display);
        const remplace = ['IMG', 'VIDEO', 'CANVAS', 'IFRAME', 'INPUT', 'SELECT', 'TEXTAREA', 'BUTTON'].includes(el.tagName);
        const inline = cs.display === 'inline';
        let out = '';
        for (let i = 0; i < cs.length; i++) {
            const p = cs[i];
            if (SAUTER.test(p)) continue;
            let v = cs.getPropertyValue(p);
            // Une propriété héritée s'écrit si elle change de celle du parent, ou si le navigateur la donne à cette balise
            // (la couleur d'un lien, la graisse d'un titre, l'italique d'un <em>).
            if (HERITEES.has(p)) { if (v === parent[p] && d[p] === dDiv[p]) continue; }
            else if (v === d[p]) continue;
            const bord = p.match(/^border-(top|right|bottom|left)-(style|color)$/);
            if (bord && cs.getPropertyValue('border-' + bord[1] + '-width') === '0px') continue;
            if (p.startsWith('column-rule') && cs.getPropertyValue('column-rule-width') === '0px') continue;
            if (p.startsWith('text-decoration') && p !== 'text-decoration-line' && cs.getPropertyValue('text-decoration-line') === 'none') continue;
            if (p === 'text-decoration') continue;
            // Les lignes comptées (« … ») : Chrome calcule display: flow-root, il faut redire -webkit-box.
            if (serre !== 'none' && (p === 'display' || p === '-webkit-line-clamp' || p === '-webkit-box-orient')) continue;
            if (inline && (p === 'width' || p === 'height')) continue;
            // Un texte dans une rangée flex ou une grille garde sa largeur naturelle, sa largeur relevée devenant un
            // minimum : arrondie au pixel, elle le faisait passer à la ligne (« Le poète et le / conteur », sommaire).
            if (p === 'width' && texteDirect && fluxParent && !/absolute|fixed/.test(cs.position)) { out += 'min-width:' + v + ';'; continue; }
            if (p === 'min-width' && v === 'auto' && texteDirect && fluxParent) continue;
            if (p === 'position' && (v === 'fixed')) v = 'absolute';
            if (p === 'height' && !remplace && aDuTexte(el) && !/hidden|clip/.test(cs.overflow)) { out += 'min-height:' + v + ';'; continue; }
            out += p + ':' + v + ';';
        }
        if (serre !== 'none') out += 'display:-webkit-box;-webkit-box-orient:vertical;-webkit-line-clamp:' + serre + ';';
        return out;
    };
    let coupe = false;
    const figer = (node, parent) => {
        // Au-delà de deux minutes, la copie s'arrête là où elle en est (et le dit) plutôt que de bloquer la tâche.
        if (performance.now() - t0 > 120000) { coupe = true; return ''; }
        if (node.nodeType === 3) return esc(node.textContent);
        if (node.nodeType !== 1) return '';
        const el = node, tag = el.tagName.toLowerCase();
        if (['script', 'style', 'noscript', 'template', 'link', 'meta', 'head'].includes(tag) || el === ifr || el === masque) return '';
        const cs = getComputedStyle(el);
        if (cs.display === 'none') return '';
        const r = el.getBoundingClientRect();
        const haut = r.top + window.scrollY;
        if (haut > H + 40) return '';
        if (el instanceof SVGElement) {
            if (tag !== 'svg') return '';
            const c = el.cloneNode(true);
            c.setAttribute('width', Math.round(r.width)); c.setAttribute('height', Math.round(r.height));
            c.setAttribute('style', 'color:' + cs.color + ';display:' + cs.display + ';vertical-align:' + cs.verticalAlign + ';flex:none;' + (cs.position === 'absolute' ? 'position:absolute;top:' + cs.top + ';left:' + cs.left + ';' : '') + (cs.margin !== '0px' ? 'margin:' + cs.margin + ';' : ''));
            c.removeAttribute('class');
            return c.outerHTML;
        }
        const st = styles(el, cs, parent, ['video', 'iframe', 'canvas', 'picture', 'source'].includes(tag) ? 'div' : tag);
        if (tag === 'img') {
            return '<img src="' + escA(abs(el.currentSrc || el.getAttribute('src') || '')) + '" alt="' + escA(el.alt || '') + '" style="' + escA(st) + 'width:' + r.width + 'px;height:' + r.height + 'px;">';
        }
        if (['video', 'iframe', 'canvas'].includes(tag)) {
            const affiche = tag === 'video' && el.poster ? '<img src="' + escA(abs(el.poster)) + '" alt="" style="width:100%;height:100%;object-fit:cover;display:block">' : '';
            return '<div style="' + escA(st) + 'width:' + r.width + 'px;height:' + r.height + 'px;background:#1C1C1C;">' + affiche + '</div>';
        }
        const carteCs = carte(cs);
        let attrs = '';
        for (const a of ['href', 'lang', 'type', 'value', 'placeholder', 'colspan', 'rowspan', 'alt', 'selected', 'checked', 'disabled', 'open']) {
            if (el.hasAttribute(a)) attrs += ' ' + a + '="' + escA(a === 'href' ? abs(el.getAttribute(a)) : el.getAttribute(a)) + '"';
        }
        const vide = ['br', 'hr', 'input', 'wbr'].includes(tag);
        const balise = ['html', 'body', 'main', 'header', 'footer', 'nav', 'section', 'article', 'aside', 'figure'].includes(tag) ? 'div' : (tag === 'picture' ? 'span' : tag);
        let dedans = '';
        if (!vide) for (const n of el.childNodes) dedans += figer(n, carteCs);
        return '<' + balise + attrs + (st ? ' style="' + escA(st) + '"' : '') + '>' + (vide ? '' : dedans + '</' + balise + '>');
    };
    const corps = getComputedStyle(document.body);
    const racine = carte(corps);
    let html = '';
    for (const n of document.body.childNodes) html += figer(n, racine);
    const fond = corps.backgroundColor;
    return {html, fond, coupe, duree: Math.round(performance.now() - t0), couleur: corps.color, police: corps.fontFamily, taille: corps.fontSize, interligne: corps.lineHeight};
}"""


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('chemins', nargs='*')
    ap.add_argument('--site', default='https://editeursreunis.kinsta.cloud')
    ap.add_argument('--largeur', type=int, default=1440)
    ap.add_argument('--hauteur', type=int, default=6000)
    ap.add_argument('--sortie', default='releve')
    ap.add_argument('--defile', default='', help='des hauteurs, séparées par des virgules : la page défilée jusque-là, '
                    'en une image de l’écran (ce qui reste accroché en haut)')
    ap.add_argument('--geste', default='', help='des gestes, séparés par « ; » : « clic:sélecteur » ou « survol:sélecteur » ; '
                    'après eux, une image de l’écran et le HTML de la page tel qu’il est alors')
    args = ap.parse_args()
    os.makedirs(args.sortie, exist_ok=True)
    chemins = args.chemins or PAGES
    with sync_playwright() as p:
        nav = p.chromium.launch()
        page = nav.new_page(device_scale_factor=1, viewport={'width': args.largeur, 'height': 900})
        for chemin in chemins:
            # Un nom de fichier sûr : ni « / » ni « ? », « = », « & » (l'adresse d'un aperçu, « wp-login.php?fond=photos »).
            nom = (re.sub(r'[^\w.-]+', '_', chemin.strip('/')).strip('_') or 'accueil')[:80]
            debut = time.time()
            try:
                page.goto(args.site + chemin, wait_until='load', timeout=90000)
                page.evaluate("document.querySelectorAll('img').forEach(i => { i.loading = 'eager'; i.decoding = 'sync'; })")
                page.add_style_tag(content=CALME)
                try:
                    page.wait_for_function('[...document.images].every(i => i.complete)', timeout=30000)
                except Exception:  # une image qui ne vient pas : la page se relève quand même
                    pass
                page.evaluate('document.fonts.ready.then(() => true)')
                # Les blocs qui apparaissent au défilement : la page parcourue jusqu'à la hauteur relevée, puis remontée.
                for y in range(0, args.hauteur, 700):
                    page.evaluate(f'window.scrollTo(0, {y})')
                    page.wait_for_timeout(120)
                page.evaluate('window.scrollTo(0, 0)')
                page.wait_for_timeout(800)
                total = page.evaluate('document.documentElement.scrollHeight')
                hauteur = min(args.hauteur, total)
                png = page.screenshot(full_page=True, clip={'x': 0, 'y': 0, 'width': args.largeur, 'height': hauteur})
                Image.open(io.BytesIO(png)).convert('RGB').save(os.path.join(args.sortie, f'{nom}.jpg'), quality=82)
                print(f'{chemin} : image prise en {time.time() - debut:.0f} s', flush=True)
                squelette = page.evaluate(SQUELETTE, hauteur)
                print(f'{chemin} : squelette en {time.time() - debut:.0f} s', flush=True)
                with open(os.path.join(args.sortie, f'{nom}.json'), 'w', encoding='utf-8') as f:
                    json.dump({'chemin': chemin, 'largeur': args.largeur, 'hauteur_totale': total, 'elements': squelette},
                              f, ensure_ascii=False)
                fige = page.evaluate(FIGER, hauteur)
                with open(os.path.join(args.sortie, f'{nom}.html'), 'w', encoding='utf-8') as f:
                    f.write(f'<!-- {chemin}, {args.largeur} px, {hauteur} px sur {total} -->\n')
                    f.write(f'<div style="position:relative;width:{args.largeur}px;height:{hauteur}px;overflow:hidden;'
                            f'background:{fige["fond"]};color:{fige["couleur"]};font-family:{fige["police"].replace(chr(34), chr(39))};'
                            f'font-size:{fige["taille"]};line-height:{fige["interligne"]}">{fige["html"]}</div>\n')
                # Le HTML brut de la page, ce qu'elle cache compris (un menu fermé, un panneau).
                with open(os.path.join(args.sortie, f'{nom}-brut.html'), 'w', encoding='utf-8') as f:
                    f.write(page.content())
                gestes = [g.strip() for g in args.geste.split(';') if g.strip()]
                for i, geste in enumerate(gestes, 1):
                    quoi, _, cible = geste.partition(':')
                    try:
                        element = page.locator(cible.strip()).first
                        element.click(timeout=5000) if quoi.strip() == 'clic' else element.hover(timeout=5000)
                        page.wait_for_timeout(700)
                        Image.open(io.BytesIO(page.screenshot())).convert('RGB').save(
                            os.path.join(args.sortie, f'{nom}-geste-{i}.jpg'), quality=82)
                        print(f'{chemin} : geste {i} ({geste}) fait', flush=True)
                    except Exception as raté:  # un geste manqué n'arrête pas les suivants
                        print(f'{chemin} : geste {i} ({geste}) manqué, {str(raté).splitlines()[0][:160]}', flush=True)
                if gestes:
                    with open(os.path.join(args.sortie, f'{nom}-apres-gestes.html'), 'w', encoding='utf-8') as f:
                        f.write(page.content())
                for y in [int(v) for v in args.defile.split(',') if v.strip()]:
                    page.evaluate(f'window.scrollTo(0, {y})')
                    page.wait_for_timeout(600)
                    ecran = page.screenshot()
                    Image.open(io.BytesIO(ecran)).convert('RGB').save(os.path.join(args.sortie, f'{nom}-defile-{y}.jpg'), quality=82)
                print(f'{chemin} : {total} px de haut, {len(squelette)} éléments, copie figée de {len(fige["html"]) // 1024} Ko, '
                      f'en {time.time() - debut:.0f} s (copie {fige["duree"] / 1000:.0f} s{", coupée" if fige["coupe"] else ""})', flush=True)
            except Exception as erreur:  # une page qui ne répond pas n'arrête pas les autres
                print(f'{chemin} : erreur, {str(erreur).splitlines()[0][:160]}', flush=True)
        nav.close()


if __name__ == '__main__':
    main()
