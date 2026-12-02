"""Les déclarations des feuilles du thème qu'une autre bat toujours sur la bêta : elle s'applique, mais une règle plus
forte du thème (plus spécifique, ou au même poids plus loin) fixe la même propriété sur chacun de ses éléments, à toutes
les largeurs d'écran, sur toutes les pages mesurées. Lancé par le workflow « Mesurer les styles battus »
(.github/workflows/styles.yml).

    python3 outils/styles_battus.py <révision> [--site https://…] [--sortie styles]

Les feuilles de la révision (assets/css/*.css) sont glissées dans chaque page à la place de celles du site, une
balise <style> par feuille. Pour chaque page et chaque largeur (une par intervalle entre les seuils des @media), et
pour chaque élément (et ses ::before, ::after…) : les règles du thème qui le visent, leur poids, et pour chaque
propriété (développée : « margin » donne ses quatre côtés) celle qui l'emporte.

Prudent par construction : ne compte comme gagnante qu'une règle qui gagne quel que soit l'état de la page (sans
:hover, :focus…, sans attribut ni classe que le JavaScript change, hors @supports, @container et des @media autres que
la largeur), dont la valeur n'est refusée par aucun navigateur courant ; et ne compte comme battue qu'une règle sans
rien de tout cela. Une règle qui ne vise rien sur les pages mesurées n'est jamais comptée battue.

Écrit dans <sortie>/ : battus.json (par feuille : chaque déclaration battue partout où elle s’applique, avec sa ligne ;
chaque règle qui ne vise rien sur les pages mesurées)
et rapport.md.
"""
import argparse
import difflib
import json
import os
import re
import subprocess
import sys
from urllib.parse import urljoin, urlparse

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import feuilles as F  # noqa: E402

PAGES = [
    '/', '/librairie/', '/rayon/litterature/', '/livre/dieu-et-letat/', '/auteur/alexandre-soljenitsyne/',
    '/centre-culturel/', '/centre-culturel/evenements/', '/centre-culturel/expositions/', '/journal/',
    '/ymca-press/histoire/', '/librairie/encyclopedie/age-d-argent/', '/sujet/poesie/', '/nous-trouver/',
    '/panier/', '/mon-compte/', '/?s=pouchkine', '/page-qui-n-existe-pas/', '/faq/', '/xenia-kirillova-nostalgie-russe/',
    '/hommage-a-alexandre-soljenitsyne/', '/anne-marie-pelletier-resister-avec-vassily-grossman/',
    '/centre-culturel/podcasts/', '/centre-culturel/videos/', '/ymca-press/', '/ymca-press/catalogue/',
    '/ymca-press/amis-ymca-press/', '/mention/nouveaute/', '/promos/', '/librairie/encyclopedie/',
]
EN_PLUS = 70    # pages trouvées en suivant les liens
PAR_SORTE = 4   # au plus, de chaque sorte d'adresse (sorte())
ETATS = (r':(hover|focus|focus-visible|focus-within|active|checked|target|visited|indeterminate|placeholder-shown|'
         r'invalid|valid|user-invalid|open|popover-open|playing|paused|disabled|enabled|empty|fullscreen|modal)\b')
MOTIFS_ETAT = (r'(^|[-_])(is|has)-|(^|[-_])(ouverte?|fermee?|actif|active|visible|cachee?|masquee?|selected|choisie?|'
               r'expanded|current|courante?|focus|survol|survolee?|open|opened|closed|show|shown|hidden|hover|sticky|'
               r'repliee?|depliee?|en-cours|chargee?|js)($|[-_])')
ATTRIBUTS_STABLES = ('lang', 'dir', 'type', 'href', 'src', 'class', 'rel', 'target', 'role', 'aria-current', 'id',
                     'name', 'for', 'colspan', 'start', 'reversed', 'width', 'height', 'alt', 'title')

MESURER = r"""
([feuilles, classesEtat, motifEtat, etats, attributsStables, fragiles]) => {
  const reEtat = new RegExp(etats, 'i');
  const reMotif = new RegExp(motifEtat, 'i');
  const estClasseEtat = c => classesEtat.includes(c) || reMotif.test(c);

  function finIdent(s, i) {
    while (i < s.length && (/[\w-]/.test(s[i]) || s.charCodeAt(i) > 127 || s[i] === '\\')) i += s[i] === '\\' ? 2 : 1;
    return i;
  }
  function finGroupe(s, i, ouvre, ferme) {
    let p = 0, q = '';
    for (; i < s.length; i++) {
      const c = s[i];
      if (q) { if (c === q) q = ''; continue; }
      if (c === '"' || c === "'") q = c;
      else if (c === ouvre) p++;
      else if (c === ferme && --p === 0) return i + 1;
    }
    return s.length;
  }
  function couper(s) {
    const r = []; let p = 0, q = '', cur = '';
    for (const c of s) {
      if (q) { if (c === q) q = ''; cur += c; continue; }
      if (c === '"' || c === "'") q = c;
      if (c === '(' || c === '[') p++;
      if (c === ')' || c === ']') p--;
      if (c === ',' && p === 0) { r.push(cur.trim()); cur = ''; continue; }
      cur += c;
    }
    if (cur.trim()) r.push(cur.trim());
    return r;
  }
  const ELEMENTS_PSEUDO = ['before', 'after', 'first-line', 'first-letter'];
  function poids(sel) {
    let a = 0, b = 0, c = 0, i = 0;
    const plus = m => { a += m[0]; b += m[1]; c += m[2]; };
    while (i < sel.length) {
      const ch = sel[i];
      if (ch === '#') { a++; i = finIdent(sel, i + 1); }
      else if (ch === '.') { b++; i = finIdent(sel, i + 1); }
      else if (ch === '[') { b++; i = finGroupe(sel, i, '[', ']'); }
      else if (ch === ':') {
        if (sel[i + 1] === ':') { c++; i = finIdent(sel, i + 2); if (sel[i] === '(') i = finGroupe(sel, i, '(', ')'); continue; }
        const j = finIdent(sel, i + 1), nom = sel.slice(i + 1, j).toLowerCase();
        if (sel[j] === '(') {
          const k = finGroupe(sel, j, '(', ')'), arg = sel.slice(j + 1, k - 1);
          if (nom === 'where') {}
          else if (['is', 'not', 'has', 'matches', '-webkit-any'].includes(nom)) plus(maxPoids(couper(arg)));
          else if (nom === 'nth-child' || nom === 'nth-last-child') {
            b++; const de = arg.match(/\sof\s+(.+)$/); if (de) plus(maxPoids(couper(de[1])));
          } else b++;
          i = k;
        } else { if (ELEMENTS_PSEUDO.includes(nom)) c++; else b++; i = j; }
      }
      else if (ch === '*') i++;
      else if (/[a-zA-Z_]/.test(ch) || sel.charCodeAt(i) > 127) { c++; i = finIdent(sel, i); }
      else if (ch === '"' || ch === "'") { i = finGroupe(sel, i, ch, ch); }
      else i++;
    }
    return [a, b, c];
  }
  function maxPoids(liste) {
    let m = [0, 0, 0];
    for (const s of liste) { const p = poids(s); if (p[0] > m[0] || (p[0] === m[0] && (p[1] > m[1] || (p[1] === m[1] && p[2] > m[2])))) m = p; }
    return m;
  }
  // L'hôte (sans l'élément pseudo final) et le nom de cet élément pseudo.
  function hote(sel) {
    const m = sel.match(/::?(before|after|first-line|first-letter|marker|placeholder|selection|backdrop|file-selector-button|-webkit-[\w-]+|-moz-[\w-]+)(\([^)]*\))?$/i);
    if (!m) return [sel, ''];
    return [sel.slice(0, m.index) || '*', m[1].toLowerCase()];
  }
  function selecteurEtat(sel) {
    if (reEtat.test(sel)) return true;
    for (const m of sel.matchAll(/\.((?:[\w-]|\\.)+)/g)) if (estClasseEtat(m[1])) return true;
    for (const m of sel.matchAll(/\[\s*([\w-]+)/g)) if (!attributsStables.includes(m[1].toLowerCase())) return true;
    return false;
  }
  // Les conditions qui entourent la règle : « largeur » (un @media de largeur seulement), sinon « autre ».
  function conditions(regle) {
    let ok = true, autre = false;
    for (let p = regle.parentRule; p; p = p.parentRule) {
      if (p instanceof CSSMediaRule) {
        const t = p.media.mediaText.toLowerCase();
        const reste = t.replace(/\((min-|max-)?width\s*:[^)]*\)/g, '').replace(/\b(screen|all|only|and)\b/g, '').replace(/[\s,]/g, '');
        if (reste || t.includes(',')) autre = true;
        if (!matchMedia(p.media.mediaText).matches) ok = false;
      } else autre = true;
    }
    return { ok, autre };
  }
  const regles = [];
  feuilles.forEach((nom, f) => {
    const style = document.querySelector('style[data-feuille="' + nom + '"]');
    let n = 0;
    (function parcourir(liste) {
      for (const r of liste) {
        if (r instanceof CSSStyleRule) {
          regles.push({ f, i: n++, regle: r });
        } else if (r.cssRules && !(r instanceof CSSKeyframesRule)) parcourir(r.cssRules);
      }
    })(style.sheet.cssRules);
  });
  const parCle = new Map();   // élément → { pseudo → [entrées] }
  const infos = [];
  regles.forEach((x, k) => {
    const r = x.regle, cond = conditions(r);
    const longues = new Map();
    for (let j = 0; j < r.style.length; j++) {
      const nom = r.style[j], valeur = r.style.getPropertyValue(nom).toLowerCase();
      longues.set(nom, { imp: r.style.getPropertyPriority(nom) === 'important', fragile: fragiles.some(t => valeur.includes(t)) });
    }
    const selecteurs = couper(r.selectorText);
    const etat = selecteurs.map(selecteurEtat);
    const info = { f: x.f, i: x.i, sel: r.selectorText, cond, longues, victime: cond.ok && !cond.autre && !etat.some(Boolean) };
    infos.push(info);
    if (!cond.ok) return;
    selecteurs.forEach((s, j) => {
      const [h, pseudo] = hote(s);
      let noeuds;
      try { noeuds = document.querySelectorAll(h); } catch (e) { return; }
      const p = poids(s), gagnante = !cond.autre && !etat[j];
      for (const el of noeuds) {
        let m = parCle.get(el); if (!m) { m = new Map(); parCle.set(el, m); }
        let liste = m.get(pseudo); if (!liste) { liste = []; m.set(pseudo, liste); }
        // p : le poids du sélecteur le plus fort qui vise l'élément ; pg : celui des sélecteurs sans état seulement.
        let e = liste.find(x => x.k === k);
        if (!e) { e = { k, p, pg: null }; liste.push(e); }
        else if (plusFort(p, e.p)) e.p = p;
        if (gagnante && (!e.pg || plusFort(p, e.pg))) e.pg = p;
      }
    });
  });
  function plusFort(p, q) { return p[0] !== q[0] ? p[0] > q[0] : p[1] !== q[1] ? p[1] > q[1] : p[2] > q[2]; }
  function bat(w, v, nom) {
    const lw = infos[w.k].longues.get(nom), lv = infos[v.k].longues.get(nom);
    if (lw.imp !== lv.imp) return lw.imp;
    if (w.pg.join() !== v.p.join()) return plusFort(w.pg, v.p);
    return w.k > v.k;
  }
  // Pour chaque règle victime et chaque propriété : « u » si elle l'emporte quelque part, « b » si battue partout.
  const resultat = {};
  for (const [, m] of parCle) for (const [, liste] of m) {
    for (const v of liste) {
      const iv = infos[v.k];
      if (!iv.victime) continue;
      const cle = iv.f + ':' + iv.i;
      const r = resultat[cle] || (resultat[cle] = {});
      for (const [nom] of iv.longues) {
        if (r[nom] === 'u') continue;
        const battue = liste.some(w => w.k !== v.k && w.pg && infos[w.k].longues.has(nom) && !infos[w.k].longues.get(nom).fragile && bat(w, v, nom));
        r[nom] = battue ? 'b' : 'u';
      }
    }
  }
  const selecteurs = {}, visees = [];
  infos.forEach((x, k) => { selecteurs[x.f + ':' + x.i] = x.sel; });
  for (const [, m] of parCle) for (const [, liste] of m) for (const e of liste) visees.push(infos[e.k].f + ':' + infos[e.k].i);
  return { resultat, selecteurs, visees: [...new Set(visees)] };
}
"""

LONGUES = r"""
(decls) => decls.map(d => { const s = document.createElement('div').style; s.cssText = d; return Array.from(s); })
"""


def feuilles_revision(revision):
    noms = subprocess.run(['git', 'ls-tree', '--name-only', f'{revision}:theme/editeurs-reunis/assets/css/'],
                          capture_output=True, text=True, check=True).stdout.split()
    return {n: subprocess.run(['git', 'show', f'{revision}:theme/editeurs-reunis/assets/css/{n}'], capture_output=True,
                              text=True, check=True).stdout for n in sorted(n for n in noms if n.endswith('.css'))}


def largeurs(feuilles):
    """Une largeur par intervalle entre les seuils de largeur des @media, de 360 à 1680 px."""
    seuils = {360}
    for texte in feuilles.values():
        for m in re.finditer(r'\((min|max)-width\s*:\s*([\d.]+)(px|em|rem)\)', texte):
            v = float(m.group(2)) * (1 if m.group(3) == 'px' else 16)
            seuils.add(int(-(-v // 1)) if m.group(1) == 'min' else int(v // 1) + 1)
    return sorted(s for s in seuils if 360 <= s <= 1680)


def classes_etat(revision):
    """Les classes que le JavaScript pose ou retire, à cette révision : celui des fichiers, et celui écrit dans le PHP
    (les choix gardés par le navigateur, comme ?logo=capitales)."""
    sortie = subprocess.run(['git', 'grep', '-h', '-o', '-E', r'classList\.(add|remove|toggle|replace)\([^)]*\)', revision,
                             '--', 'theme', 'plugin'], capture_output=True, text=True).stdout
    return sorted({c for appel in sortie.splitlines() for c in re.findall(r'[\'"]([\w-]+)[\'"]', appel)})


def injecter(page, feuilles):
    page.evaluate("""(feuilles) => {
        const liens = [...document.querySelectorAll('link[rel="stylesheet"]')].filter(l => l.href.includes('/themes/editeurs-reunis/'));
        let avant = liens[0];
        for (const [nom, css] of feuilles) {
            const s = document.createElement('style');
            s.dataset.feuille = nom;
            s.textContent = css;
            if (avant) { avant.after(s); } else { document.head.append(s); }
            avant = s;
        }
        liens.forEach(l => { l.disabled = true; });
    }""", list(feuilles.items()))


def sorte(chemin):
    """La sorte d'une adresse : son premier segment (sauf pour une page à la racine), le deuxième quand il y en a un
    troisième, et la profondeur. /livre/x/ et /livre/y/ sont de la même sorte ; /centre-culturel/evenements/x/ aussi
    que les autres rencontres ; un article à la racine, comme une page de texte."""
    p = urlparse(chemin).path.strip('/').split('/')
    return (p[0] if len(p) > 1 else '', p[1] if len(p) > 2 else '', len(p))


def trouver_pages(page, site):
    """Les pages fixes, puis jusqu'à PAR_SORTE pages de chaque sorte d'adresse, trouvées en suivant les liens."""
    file, compte = list(PAGES), {}
    departs = PAGES[:13] + ['/centre-culturel/podcasts/', '/centre-culturel/videos/', '/ymca-press/catalogue/',
                            '/ymca-press/', '/mention/nouveaute/', '/journal/genre/chronique/']
    for depart in departs:
        try:
            page.goto(site + depart, wait_until='domcontentloaded', timeout=60000)
            liens = page.eval_on_selector_all('a[href]', 'as => as.map(a => a.href)')
        except Exception:  # une page qui ne répond pas n'arrête pas les autres
            continue
        for lien in liens:
            u = urlparse(urljoin(site, lien))
            if u.netloc != urlparse(site).netloc or u.query or '/wp-' in u.path or u.path.endswith(('.pdf', '.jpg')):
                continue
            s = sorte(u.path)
            if u.path not in file and compte.get(s, 0) < PAR_SORTE and len(file) < len(PAGES) + EN_PLUS:
                compte[s] = compte.get(s, 0) + 1
                file.append(u.path)
    return file


def aligner(regles_source, selecteurs_page):
    """Les règles du navigateur (dans l'ordre, sélecteurs réécrits) face à celles de la source : {index: Bloc}."""
    def norme(s):
        s = s.lower().replace("'", '"').replace('::', ':')
        return re.sub(r'\*(?=[.#\[:])', '', re.sub(r'\s+', '', s))
    a = [norme(r.entete) for r in regles_source]
    b = [norme(s) for s in selecteurs_page]
    paires = {}
    for bloc in difflib.SequenceMatcher(None, a, b, autojunk=False).get_matching_blocks():
        for k in range(bloc.size):
            paires[bloc.b + k] = regles_source[bloc.a + k]
    return paires


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('revision')
    ap.add_argument('--site', default='https://editeursreunis.kinsta.cloud')
    ap.add_argument('--sortie', default='styles')
    args = ap.parse_args()
    from playwright.sync_api import sync_playwright

    os.makedirs(args.sortie, exist_ok=True)
    feuilles = feuilles_revision(args.revision)
    noms = list(feuilles)
    tailles = largeurs(feuilles)
    params = [noms, classes_etat(args.revision), ETATS, MOTIFS_ETAT, list(ATTRIBUTS_STABLES), list(F.VALEURS_FRAGILES)]
    total, selecteurs, mesures, visees = {}, {}, [], set()
    with sync_playwright() as p:
        nav = p.chromium.launch()
        page = nav.new_page()
        pages = trouver_pages(page, args.site)
        print(f'{len(pages)} pages, {len(tailles)} largeurs : {tailles}', flush=True)
        for chemin in pages:
            try:
                page.set_viewport_size({'width': tailles[-1], 'height': 900})
                page.goto(args.site + chemin, wait_until='load', timeout=90000)
                page.wait_for_timeout(800)
                injecter(page, feuilles)
            except Exception as erreur:  # une page qui ne répond pas n'arrête pas les autres
                mesures.append(f'| {chemin} | erreur : {str(erreur).splitlines()[0][:100]} |')
                continue
            for largeur in tailles:
                page.set_viewport_size({'width': largeur, 'height': 900})
                page.wait_for_timeout(150)
                r = page.evaluate(MESURER, params)
                selecteurs.update(r['selecteurs'])
                visees.update(r['visees'])
                for cle, props in r['resultat'].items():
                    t = total.setdefault(cle, {})
                    for nom, etat in props.items():
                        if t.get(nom) != 'u':
                            t[nom] = etat
            mesures.append(f'| {chemin} | mesurée |')
            print(chemin, flush=True)
        # Les propriétés développées de chaque déclaration de la source, telles que le navigateur les lit.
        arbres = {n: F.analyser(feuilles[n]) for n in noms}
        decls = sorted({f'{d.propriete}: {d.valeur}' for n in noms for r in F.regles(arbres[n]) for d in r.declarations})
        longues = dict(zip(decls, page.evaluate(LONGUES, decls)))
        nav.close()

    battus, jamais, compte = {}, {}, 0
    for f, nom in enumerate(noms):
        source = list(F.regles(arbres[nom]))
        page_sel = []
        k = 0
        while f'{f}:{k}' in selecteurs:
            page_sel.append(selecteurs[f'{f}:{k}'])
            k += 1
        paires = aligner(source, page_sel)
        for i, regle in paires.items():
            if f'{f}:{i}' not in visees:
                ligne = feuilles[nom].count('\n', 0, regle.ouverture) + 1
                jamais.setdefault(nom, []).append({'ligne': ligne, 'debut': regle.debut, 'regle': regle.entete,
                                                   'contexte': list(regle.contexte()),
                                                   'declarations': len(regle.declarations)})
            etat = total.get(f'{f}:{i}')
            if not etat:
                continue
            for d in regle.declarations:
                props = longues.get(f'{d.propriete}: {d.valeur}') or []
                if props and all(etat.get(x) == 'b' for x in props):
                    ligne = feuilles[nom].count('\n', 0, d.debut) + 1
                    battus.setdefault(nom, []).append({'ligne': ligne, 'debut': d.debut, 'regle': regle.entete,
                                                       'declaration': f'{d.propriete}: {d.valeur}'})
                    compte += 1
    with open(os.path.join(args.sortie, 'battus.json'), 'w', encoding='utf-8') as sortie:
        json.dump({'revision': args.revision, 'pages': pages, 'largeurs': tailles, 'battus': battus,
                   'jamais': jamais}, sortie,
                  ensure_ascii=False, indent=1)
    with open(os.path.join(args.sortie, 'rapport.md'), 'w', encoding='utf-8') as sortie:
        sortie.write(f'# Styles battus : {args.revision}\n\n{len(pages)} pages, {len(tailles)} largeurs '
                     f'({", ".join(map(str, tailles))}) : {compte} déclarations battues partout où elles '
                     's’appliquent.\n\n| Feuille | Battues |\n| --- | --- |\n')
        for nom in noms:
            if battus.get(nom):
                sortie.write(f'| {nom} | {len(battus[nom])} |\n')
        sortie.write('\nRègles qui ne visent rien sur les pages mesurées, à aucune largeur (un état, une page '
                     'non mesurée, ou du code mort) :\n\n| Feuille | Règles | Déclarations |\n| --- | --- | --- |\n')
        for nom in noms:
            if jamais.get(nom):
                sortie.write(f'| {nom} | {len(jamais[nom])} | {sum(j["declarations"] for j in jamais[nom])} |\n')
        sortie.write('\n| Page | |\n| --- | --- |\n' + '\n'.join(mesures) + '\n')
    print(open(os.path.join(args.sortie, 'rapport.md'), encoding='utf-8').read())


if __name__ == '__main__':
    main()
