# Les Éditeurs réunis — le site

L'ébauche du site de la librairie des Éditeurs réunis, de la maison d'édition YMCA-Press et du Centre culturel
Alexandre Soljenitsyne : un WordPress avec WooCommerce, pour vendre les livres en ligne.

## Voir l'ébauche

[Ouvrir l'aperçu dans WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/andrerakovitch-byte/editeurs-reunis/main/blueprint.json)

L'aperçu tourne entièrement dans le navigateur : WordPress, WooCommerce, le thème, l'extension et le contenu
s'installent à l'ouverture (une minute environ). On y est connecté en administrateur, on peut tout modifier ; rien
n'est gardé quand on ferme l'onglet.

## Ce qu'il y a dedans

- `theme/editeurs-reunis/` : le thème, un thème « blocs » qu'on modifie dans l'éditeur de site de WordPress
  (Apparence → Éditeur).
  - `theme.json` : la direction artistique, toute entière (les couleurs, la police Montserrat, les tailles, les
    espacements, les boutons en pilule).
  - `assets/css/` : le reste du dessin, un fichier par composant, numérotés dans l'ordre où ils se chargent
    (`style.css` ne garde que l'en-tête du thème). Trois tailles d'écran pour le contenu : 600 px (téléphone),
    781 px (tablette, comme les colonnes de WordPress), 1100 px (petit écran) ; le plein écran à partir de 1280 px,
    puis 1680 px. L'en-tête garde ses seuils à lui (1180, 1440 px) : sa barre doit tenir en russe.
  - `patterns/` : les modules de l'accueil (`une-*.php`), l'en-tête, le pied, la librairie et la fiche d'un livre.
  - `templates/` et `parts/` : les gabarits, qui ne font qu'appeler les sections.
- `plugin/er-librairie/` : l'extension de la librairie, séparée du thème pour que les livres survivent à un
  changement de dessin : les auteurs et les langues des livres, et des traductions de secours pour WooCommerce.
- `plugin/er-bascule/` : l'extension de la bascule, ce qui ne sert qu'à passer de Wix au nouveau site, à supprimer
  après le 15 décembre : les imports de Wix (`inc/import-wix.php`) et le contenu de l'ébauche.
  - `donnees/semer.php` : remplit un site vide avec le contenu de l'ébauche (les réglages, les pages, les rayons,
    les quinze livres et leurs couvertures, le communiqué). Relancé, il ne crée rien en double.
- `blueprint.json` : le plan de l'aperçu Playground.
- `apercu/` : les trois archives que l'aperçu installe. `outils/construire.sh` les refait.
- `tests/`, `outils/verifier.sh`, `phpcs.xml.dist`, `ruff.toml` : le contrôle qui précède chaque déploiement
  (« Vérifier le code »).

## La direction artistique est provisoire

Elle reprend la maquette Wix : Montserrat, la pervenche `#9DB5F5`, la barre noire, les boutons en pilule. Pour la
changer, on touche à `theme.json` et à `style.css`, et seulement à eux : les sections et les gabarits n'ont aucune
couleur ni taille écrite en dur.

## Le plein écran

Retenu le 24 novembre 2026 (« code tout sauf garde le vieux logo », André). Le site occupe toute la largeur de
l'écran : `theme.json` donne aux blocs larges (`alignwide`) 100 % de la page, et à la page des marges de
`clamp(1.25rem, 6vw, 5rem)` (80 px sur un grand écran). Les grilles de livres passent à six colonnes à partir de
1 280 px et à huit à partir de 1 600 px ; le texte courant garde sa largeur de lecture (`contentSize`). Tous les
gabarits en profitent sans rien y changer.

## L'en-tête : trois maisons, trois couleurs

Retenu le 21 novembre 2026, aéré le 24 (le « réglage 2 » du canevas « Les Éditeurs réunis — plein écran »). Trois
étages, du haut vers le bas :

1. **La barre d'informations** (40 px, noire, en petit gris) : si la librairie est ouverte en ce moment et jusqu'à
   quelle heure, sinon le jour et l'heure de sa réouverture ; l'exposition en cours ; la prochaine rencontre de la
   semaine (« Ce soir au centre », « Demain au centre »…) ; l'adresse et « Nous trouver ». Les horaires se règlent
   dans Réglages → Général, champ « Horaires de la librairie », un jour par ligne (`mardi 10:00-19:00`) ; l'exposition
   et les rencontres sont lues dans les contenus du centre. L'heure se calcule dans le navigateur, à l'heure de Paris
   (`assets/js/entete.js`), parce que Kinsta garde les pages en cache. En dessous de 1 100 px, l'adresse s'en va. Au
   téléphone, les informations passent l'une après l'autre en **relais** (24 nov., la façon 4 de la page « Les
   informations au téléphone » du canevas) : la suivante arrive par la droite et pousse l'autre, comme les sujets de
   la une, et un trait gris, au pied de la barre, avance en quatre secondes. Un titre trop long finit en points de
   suspension ; dans l'adresse, c'est le nom de la rue qui se raccourcit, « Nous trouver → » reste entier. Si le
   système demande moins d'animations, la barre garde l'ouverture seule.
2. **La barre noire** (88 px, 64 au téléphone), la même partout : le nom dans l'espacement du logo d'origine (0,95 em),
   les trois maisons (Librairie, Maison d'édition YMCA-Press, Le centre culturel), chacune précédée d'un point de sa
   couleur, puis le coin droit en pictos (disposition A′, retenue le 21 nov.) : la loupe, le compte, le panier, chacun
   dans un rond de 36 px (au survol, le rond grisé ; sélectionné, le rond blanc et le picto noir), le nombre de livres
   dans une pastille pervenche quand le panier n'est pas vide, et les trois langues dans un interrupteur. Entre 1 280
   et 1 440 px, « Maison d'édition YMCA-Press » devient « YMCA-Press » ; au téléphone, la barre garde la loupe et le
   panier, le compte et la langue vont au bas du menu (≡).
3. **La ligne de la maison** (48 px), sur sa couleur : vert rayonnage pour la librairie (ses rayons, avec leurs
   tiroirs), brun reliure pour YMCA-Press, bleu nuit pour le centre culturel. La page où l'on est s'écrit en blanc et
   en demi-gras ; l'accueil du site montre la ligne de la librairie, « Accueil » en blanc.

**Un clic sur une maison n'ouvre pas sa page d'accueil** (règle du 24 nov.) : il montre sa ligne à la place de celle
de la page, et l'onglet passe en blanc. L'accueil d'une maison est la première entrée de sa ligne. Le menu (≡) du
téléphone garde ses liens. Les trois lignes sont dans la page (`[er_lignes]`, `inc/entete.php`) ; celles des autres
maisons attendent, cachées.

**En défilant** (la manière 2 du canevas, choisie le 24 nov.) : la barre d'informations et la barre noire s'en vont,
la ligne de la maison reste en haut de l'écran, et prend à son bout la loupe et le panier. La loupe ouvre la recherche
sur place, sous la ligne, sans faire remonter la page ; le panier ouvre le volet du panier de WooCommerce, avec la même
pastille que celui de la barre noire. La bande de page (le troisième niveau, ci-dessous) s'accroche juste dessous.

**La tête de page** (retenue le 24 nov. 2026 ; le canevas, page « La tête de page ») : la même partout, entre la
ligne de la maison et la bande de page, sur la même teinte que la bande, qui la ferme ; un filet les sépare. En
haut, le fil (le point de la maison, le chemin en petites capitales : « Librairie / Littérature ») et, en face, les
faits (« 169 rencontres depuis 2018 », « 378 livres », « Depuis 2020 · 68 textes ») ; puis le titre sur 7 colonnes et le
chapô sur 5, alignés par le bas (sans chapô, le titre prend la largeur) ; pour une personne, son portrait sur 2
colonnes, ses graphies et ses dates sous son nom. La page dit son nom en russe, en très grand, à 7 % de la couleur de
la maison, coupé par le bas : la méta `er_nom_russe` d'une page ou d'un terme, sinon sa traduction russe (Polylang),
sinon le nom de famille cyrillique d'une personne, sinon celui des pages et des rayons de la maquette ; rien s'il n'y
en a pas. Une page sans maison (un sujet, les pages communes) : le fond doux, les trois points. En défilant, la tête
s'en va et la bande s'accroche.

- Le composant : `er_tete_page()` et le bloc `editeurs-reunis/tete` (`inc/tete.php`, la section « La tête de page »
  de `style.css`), dans les gabarits Page, Page large, Promos, les archives et la recherche, la composition de la
  librairie (boutique, rayons, personnes, éditeurs, collections, langues, mentions) et celle d'un sujet ; le journal
  (`er_journal_tete()`) et Nos expositions (`er_expo_bloc_liste()`) l'appellent eux-mêmes.
- Le chapô d'une page est son résumé (le champ « Extrait » de l'éditeur, ouvert aux pages). `wp er tetes [appliquer]`
  y déplace le premier paragraphe d'une page qui n'en a pas (s'il est court et n'est pas celui d'une ébauche) ; fait
  le 24 nov. sur la bêta pour Nos événements, Le centre culturel, YMCA-Press et Les Amis d'YMCA-Press. Les faits d'une
  page passent par le filtre `er_tete_faits` (Nos événements les compte).
- Pas de tête sur l'accueil, la fiche d'un livre, un article, une rencontre, une exposition, une vidéo ni les pages
  d'exemple, qui ont leur ouverture à elles.

**La bande de page, le troisième niveau** (retenue le 24 nov. 2026 ; le canevas, page « Le troisième niveau ») : la
même sur toutes les pages qui ont au moins trois parties. Sous le titre de la page, une bande de 48 px dans la teinte
pâle de la maison (`theme.json`, « Teinte · ») : un ton plus bas à chaque niveau, le noir de la barre, la couleur de la
ligne, sa teinte, le papier. Les entrées en 14 px comme la ligne ; celle où l'on est à l'encre, soulignée d'un trait de
2 px dans la couleur de la maison ; un groupe, après un filet, sous son titre en petites capitales (« Passées ») ; un
groupe de trop replié en menu (« Par époque », « Les cycles », « Plus anciennes » : le seul menu déroulant du site) ;
à droite, une action facultative. En défilant, elle monte avec la page, se pose sous la ligne avec une ombre d'un
pixel, et le nom de la page s'y glisse à gauche quand il y a la place. Dans un sommaire, le trait suit la lecture. Au
téléphone, 44 px, sans le nom ni l'action ; elle défile de côté et garde l'entrée courante en vue. Une page sans maison
(un sujet) l'a sur le fond doux, avec les trois points, accrochée seule en haut.

- Le composant : `er_bande_page()` (`inc/bande.php`), `assets/js/bande.js`, la section « La bande de page » de
  `style.css`. Les années d'une liste : `er_bande_annees()` (les quatre dernières dépliées).
- Les pages : un rayon (`er_bande_rayon()` : tout le rayon, le premier groupe de sous-rayons déplié, les autres
  repliés), la page d'une personne (sa biographie, ses livres, ses traductions…, ce qui l'entoure :
  `er_autour_sommaire()`), un sujet, Nos événements (`er_evt_bande()`), Nos expositions, Nos vidéos et Nos podcasts
  (le bloc `er/medias`), le journal, et toute page de texte qui a trois intertitres (un sommaire automatique, ce qui
  précède les deux-points ; « Chapitre 03 · 1940 – 1945 » donne son année : Un siècle d'histoire).
- Pour que la bande s'accroche tout le long, elle doit être l'enfant direct d'un contenant qui va jusqu'au bout de la
  page (le `main` du gabarit, le contenu de la page, la liste) : sur la page d'une personne, la fiche est coupée en
  deux (`er/auteur-fiche`, `{"partie":"tete"}` puis `{"partie":"suite"}`) et « Autour » est passé dans le `main`.
- `wp er bande [<chemin>…]` (le workflow, champ « Une commande de l'extension » : `bande`) montre la bande des pages
  telle que le site la sert.

**Les interrupteurs** (24 nov. : « *les boutons fermer se trouvent au même endroit exact que ceux qui ouvrent, comme un
interrupteur on off* ») : la loupe, le panier et le menu du téléphone (≡) ouvrent leur panneau sous la barre (ou sous
la ligne accrochée) d'où on les a touchés ; eux restent à leur place, passent au rond blanc, et leur picto devient une
croix : on referme en touchant au même endroit (`entete.js`, `recherche.js`). Un clic à côté et Échap referment aussi.
Les boutons « Fermer » des panneaux (la croix du menu de WordPress, celle du volet de WooCommerce, celle de la
recherche) ne servent plus qu'au clavier : on ne les voit que lorsqu'ils ont la main. Tout est en CSS
(`position: sticky`) ; `entete.js` ne fait que mesurer les hauteurs et dire quand l'en-tête est accroché.

La maison d'une page se déduit d'elle-même (`er_maison()` dans `functions.php`) : la boutique, les rayons, les livres,
les auteurs et les promotions pour la librairie ; les pages sous `ymca-press/` pour YMCA-Press ; les pages sous
`centre-culturel/`, le journal et « Nous trouver » pour le centre. Les couleurs sont dans `theme.json` (« Maison · »
et « Point · »), les pages des menus dans `er_pages_des_maisons()`.

## La recherche

La loupe de la barre noire ouvre un panneau (`theme/…/inc/recherche.php`, `assets/js/recherche.js`). À gauche, les
filtres : où chercher (partout, la librairie, YMCA-Press, le centre culturel), puis, pour les livres, le rayon, la
langue et l'état. Ce sont des boutons qu'on presse, jamais des liens (décision du 21 nov. 2026) : ils filtrent ce
qu'on tape, et seuls, sans texte, montrent les livres qui y répondent ; au téléphone, ils se replient sous « Filtrer ».
À droite, avant de taper, des pistes (les dernières recherches, les recherches fréquentes, les derniers arrivés) ; en
tapant, les résultats rangés par genre (l'auteur, les livres, les rayons, YMCA-Press, le centre, le journal), chacun
avec le point de sa maison ; Entrée emporte le texte et les filtres. « Recherche détaillée » reprend les filtres et
déplie des champs qui se combinent (titre, auteur, traducteur, ISBN, rayon, langue, éditeur, collection, année
d'édition, prix, état, en stock) ; elle compte les livres à chaque choix.

L'extension tient l'index (`plugin/…/inc/recherche.php`, une table `er_index` refaite à chaque enregistrement) et
l'API que lit le panneau : `/wp-json/er/v1/chercher?q=` (avec `er_rayon[]`, `er_langue[]`, `er_etat[]`, les livres
seulement) et `/wp-json/er/v1/livres?er_auteur=…`. L'index connaît les
trois écritures : Dostoïevski, Достоевский, Dostoevsky et « dostoievski » ont la même clé ; pour un nom qui y
échappe, la fiche d'un auteur a un champ « Autres graphies ». La recherche des livres de WordPress
(`?s=…&post_type=product`) passe par le même index, et la librairie lit les critères de la recherche détaillée dans
son adresse (`/librairie/?er_auteur=iakhina&er_stock=1`). La fiche d'un livre a quatre champs de plus : traducteur,
éditeur, collection, année d'édition.

**Algolia** (`plugin/…/inc/algolia.php`, sans extension de plus) : chaque ligne écrite ou ôtée de `er_index` l'est
aussi chez Algolia, en un envoi à la fin de la requête ; la recherche interroge Algolia avec la clé de ce qu'on tape
(les trois écritures réunies), et Algolia y ajoute la tolérance aux fautes de frappe et ses statistiques (ce que les
visiteurs cherchent, ce qui ne donne rien). Si Algolia ne répond pas ou refuse (le quota gratuit de 10 000 recherches
par mois épuisé), la recherche repasse sur la table, et laisse Algolia en paix cinq minutes. Les réglages sont dans
Réglages → Recherche : l'identifiant de l'application, la clé de recherche (publique), la clé d'écriture (la « Write
API Key » de l'application Algolia, qui ne sert qu'au site ; une clé limitée devrait avoir `addObject`, `deleteObject`,
`deleteIndex` pour vider l'index, `settings` et `editSettings` ; jamais la clé d'administration), l'index (`er_site`),
et la case « Chercher chez Algolia », à cocher une fois l'index
envoyé (le bouton de la même page, ou le workflow, champ « boutique » : `algolia indexer`, qui refait d'abord l'index du
site). `algolia` seul dit où on en est. Le panneau et l'API ne changent pas : les contenus ajoutés par le centre à
l'index (les fonctions `er_index_*`) vont chez Algolia d'eux-mêmes.

## L'accueil, à la une

L'accueil du site (`templates/front-page.html`) est fait des modules de la maquette « L'accueil, à la une » du canevas,
chacun une composition en blocs de WordPress, qu'on modifie dans l'éditeur de site (21 nov. 2026 : « garde ces
modules stp sauf le dernier [l'index], regarde les modifications et ajoute-les au site », André).

Le premier module, depuis le 24 nov., est **la une écran par écran** (`une-ecrans`) : L'Archipel du Goulag, Le Docteur
Jivago et Tchevengour, chacun un écran coupé en deux, à gauche sur l'aplat de sa maison la rubrique, le titre, la phrase
et deux boutons, à droite la photo des archives ou le dessin. Les trois **défilent** sur un seul écran, qui tient la
fenêtre sous l'en-tête : un sujet toutes les sept secondes, qui arrive par la droite (`assets/js/une-ecrans.js`). Le
sommaire, au pied, reste en place : un trait avance sur le filet au-dessus du sujet en cours, un clic mène à un sujet,
« Pause » arrête le défilement ; au téléphone, on fait glisser du doigt. Le défilement attend pendant qu'on parcourt le
module au clavier, et ne part pas de lui-même si le système demande moins d'animations ; sans JavaScript, les trois
sujets se suivent l'un sous l'autre. Suivent le journal, le poème, les vidéos et l'encyclopédie. Les trois affiches longues d'avant restent dans `patterns/`, pour l'éditeur :

- `une-archipel`, `une-jivago`, `une-tchevengour` : des affiches pleine largeur sur l'aplat d'une maison (brun
  d'YMCA-Press, vert de la librairie, noir). À gauche la rubrique et le point de chaque maison, le titre, les faits en
  petit (le prix compris, en petit, pour informer plutôt que vendre), les boutons, et « Pour aller plus loin », où
  chaque lien dit ce qu'il est (En librairie, L'encyclopédie, Journal du centre, Vidéo, Podcast, Le fonds d'archives)
  et, en une phrase, pourquoi il est là. À droite la phrase en demi-gras, une photo des archives ou un dessin
  (`assets/images/une-*.svg`), et le texte sur deux colonnes ;
- `une-journal` : l'article du mois et sa photo ; à côté, les billets, chacun avec sa lettrine (une lettre russe sur
  un aplat) ;
- `une-poeme` : une page, le poème de Blok en entier, la rue dessinée, trois paragraphes et le livre à la librairie ;
- `une-videos` : une vidéo à voir et les six séries des bénévoles ;
- `une-encyclopedie` : l'article du jour, sa fiche, son portrait et les livres qu'il cite ; « Le saviez-vous ? » et
  les dates du mois.

Les prix et les boutons « Ajouter au panier » sont lus dans la librairie à chaque affichage (`er_prix()`,
`er_ajout_panier()`, `functions.php`) : « épuisé pour l'instant » quand un livre n'est plus en stock. Les grands mots
russes ton sur ton et les lettrines sont des blocs HTML, cachés aux lecteurs d'écran. Les textes entre crochets sont à
écrire ; ceux des compositions se traduisent comme le reste du thème (`outils/traductions.py`).

Au téléphone, chaque module garde l'essentiel : le titre sur son aplat, la photo ou le dessin, la phrase, le bouton
principal ; le texte, les faits et « Pour aller plus loin » se déplient sous « Voir plus » (`assets/js/une.js` ; sans
JavaScript, tout est montré). Les billets et les séries y deviennent une liste courte, la lettrine et le titre
(« sur mobile trouve un affichage adapté : soit tu utilises le Voir plus, garde l'essentiel, et plutôt photo et
titres avec aplat de couleurs », André, 21 nov.).

Les compositions sont écrites d'après la maquette par un script (`proposition/blocs_une.py`, hors du dépôt) ; on peut
aussi les modifier à la main. Les anciennes sections de l'accueil (le diaporama, les nouveautés, les branches…)
restent dans `patterns/`, pour l'éditeur.

## Une sélection, sous un titre

Deux compositions à insérer où l'on veut (Compositions → Les Éditeurs réunis), pour mettre en valeur plusieurs livres
sous un même titre éditorialisé, avec un texte qui explique quelque chose, comme un article, et « À voir, à écouter »
(une vidéo, un épisode du podcast, un article de l'encyclopédie) : `selection-table` (la table, sur un aplat : le
texte à gauche, les livres en liste à droite) et `selection-etagere` (l'étagère, sur le blanc : l'article sur trois
colonnes, les livres debout sur un filet, la vidéo sur une bande pervenche). « Je garde A et B, les deux comme bloc
WordPress que l'on peut charger » (André, 21 nov. 2026). Le contenu inséré est l'exemple du canevas, « Avant l'orage,
1901 – 1918 » : on le remplace dans l'éditeur ; le prix et « Ajouter au panier » de chaque livre se lisent dans la
librairie. L'image de la vidéo se remplace par une image de la vidéo. Au téléphone, la table montre les livres
d'abord et replie l'article sous « Voir plus » ; l'étagère se fait glisser de côté.

Pour une page faite de modules pleine largeur, le gabarit « Page en modules, pleine largeur » (`page-modules`). La
bêta en montre une : `/librairie/selections/`.

## Les pages d'exemple de la bêta

Pour voir la bêta en entier, les maquettes du canevas sont posées en pages, telles quelles (`semer.php`, avec le HTML
et les images de `plugin/er-bascule/donnees/exemples/`), sous un bandeau pervenche pâle « Page d'exemple » : elles seront
refaites en blocs. Deux gabarits les accueillent : `page-exemple`, et `page-exemple-librairie` (avec les rayons de la
librairie). Au-dessus de 1 100 px elles s'étirent ; au-dessous, la maquette entière est réduite à l'écran
(`assets/js/exemple.js`).

- `/librairie/encyclopedie/`, et dessous `age-d-argent/` : l'encyclopédie et un chapitre, depuis refaits en
  articles de l'encyclopédie (`theme/…/inc/encyclopedie.php`, `patterns/essai-*.php`). Les deux pages d'auteur
  (`soljenitsyne/`, `platonov/`) ont laissé la place, le 10 déc. 2026, à la page de l'auteur, faite de sa fiche
  (« Les fiches des personnes », plus bas) : leur adresse y mène (`inc/pages-remplacees.php`) ;
- `/ymca-press/histoire/` : Un siècle d'histoire, dans la version retenue : « en pages » (dix chapitres en quatorze
  pages de même hauteur), dans la variante chaude, celle du patrimoine (décidé le 21 nov.). La barre noire de chaque
  page reste en bas de l'écran pendant qu'on la lit, ses flèches mènent à la page d'avant et à celle d'après, et la
  fiche d'un auteur souligné s'ouvre au survol ou au clavier (`style.css`, « Notre histoire, en pages ») ;
- `/centre-culturel/videos/` (depuis remplacée par les vraies vidéos ; `une-video/` y mène, depuis le 10 déc.) ;
  `/centre-culturel/paris-emigration/`, refaite le 10 déc. en article de l'encyclopédie
  (`patterns/essai-paris-emigration.php`), sans ce que la maquette annonçait sans l'avoir (la carte, la série vidéo).

**Les fiches des personnes, en données** (10 déc. 2026, « les mettre en données », André) : la présentation, les
dates, la biographie d'une personne sont dans un fichier, `plugin/er-librairie/donnees/personnes/<identifiant>.txt`,
que le code lit et pose dans sa fiche (`inc/auteurs-essai.php`) — jamais à la place de ce que l'équipe y a saisi. Les
champs en tête (« qualité : », « naissance : », « mort : », « nom russe : », « biographie rédigée par : », « pour aller
plus loin : » et un lien par ligne) ; puis « == présentation == » et « == biographie == » : « ### » ouvre une partie,
*l'italique*, une citation en lignes « > » avec sa source en dernière ligne « > — … », les rangées en `[er_rangee …]`.
Un fichier qui change se pose au passage suivant.

## Le site de la direction artistique

Le guide de la maison, en site à part, sur la bêta : https://editeursreunis.kinsta.cloud/direction-artistique/ (24 déc.
2026, « code les trois sur un site test », André). D'abord « Le regard » : le PDF « Direction artistique photo »,
recomposé pour l'écran en 32 sections qui défilent ; puis la charte, en onze chapitres. Les trois pistes à comparer ont
chacune leur adresse : `#ecrin` (L'écrin), `#revue` (La revue), `#defile` (Le défilé) ; un chapitre de la charte se lit
à `#revue-logos`, une section du regard à `#defile-sasha-mongin`. L'écrin est la piste choisie : la barre des pistes et
l'interrupteur du logo sont retirés (29 déc.), les deux autres ne s'ouvrent que par leur adresse.

L'accueil : « Charte graphique » sur une ligne, noir sur blanc ; une photo plus haute que l'écran (`img/accueil.jpg`) tombe
dessus, se déroule derrière le titre, qui passe en blanc, puis repart (29 déc.). Sous chaque titre du regard, une photo suit la souris et les lettres qu'elle couvre passent en blanc, comme
sur l'accueil du nouveau site ; au téléphone, elle reste posée au bout du titre et suit le doigt.
Juste après l'accueil, « Inspirations » (l'ancienne section « Graphisme », `#ecrin-inspirations`) : un moodboard sur
fond blanc, très aéré, les références graphiques seules, sans photo sous le titre ; les
commentaires restent dans la charte. Au téléphone, les images se suivent une à une, et sur « Cinq mots » un balayage
mène au mot suivant (les mots défilent dans leur propre écran, `.a-mots.suite` ; ne jamais mettre `scroll-snap` sur la
page elle-même : Safari y ramène sans cesse). Les captures du
site, blanches, se posent sur une bande de papier. Chaque référence s'ouvre sur un triptyque de très longues
verticales qu'on défile (une seule photo pleine page pour Sarah Moon), le nom en travers, blanc sur les photos.
Les photos qui suivent la souris viennent toutes de la Comédie-Française, sauf « Artistique » (Sasha Mongin). Le regard finit
sur une outro qu'on déroule sur trois écrans et demi : la photo de nuit (`img/outro.jpg`, grain à part dans `img/grain.png`)
défile derrière le logo ymca-press, qui passe du filé au net ; elle tient lieu de pied de page et
« Décembre 2026 » y mène au diaporama. Le diaporama (`#ecrin-diaporama`) suit le regard ; ses
textes modifiés gardent leur clé quand une diapositive change de place (champ `o` de `diaporama.json`).

Un site statique dans `direction-artistique/` (la page, ses images, ses polices et la vidéo de l'accueil), sans
WordPress ni base : nginx le sert tel quel. Il est fait hors de ce dépôt, puis copié ici tel quel ;
`direction-artistique.yml` l'envoie chez Kinsta à chaque poussée sur main qui le touche, vide le cache et vérifie
l'adresse. La page est fermée aux moteurs (`noindex`). Les photos des références (la Comédie-Française, Sasha Mongin,
Sarah Moon, Vincent Bousserez) y sont pour la manière : elles n'iront pas sur le site.

Le logotype d'YMCA-Press est un tracé, `direction-artistique/img/ymca-press.svg` (la version jointive retenue le
4 déc. 2026, confirmée le 29 ; canevas « Le logotype ymca-press », planche LY6, graisse 400), et non du texte en EB
Garamond resserré : dans la page, `logoY()` pose ce même tracé. L'en-tête du site porte ce logotype (29 déc.) ;
le pied garde le Centre Soljenitsyne. À reprendre dans la source, hors de ce dépôt, avant de refaire la page.

## Les livres

La fiche d'un livre est coupée en deux moitiés (la version C du canevas, retenue le 24 nov. 2026) : à gauche, sur le
papier, la couverture, qui reste à l'écran pendant qu'on lit ; à droite, le fil d'Ariane, les mentions, le titre en
grand, l'auteur, le prix, le panier, la présentation et les renseignements. Au téléphone, la couverture passe au-dessus.

Elle montre, sous le rayon, la langue et l'auteur, ce que l'extension garde du livre : traduction,
éditeur, collection, parution, pages, format et ISBN (le champ « GTIN, UPC, EAN ou ISBN » de WooCommerce) ; une ligne
vide ne paraît pas (le bloc `er/fiche-champs`, `plugin/…/inc/fiche.php`). La référence `WIX-…` d'un livre venu de Wix
ne paraît pas.

Les couvertures : une image d'au moins 800 px de haut est bonne ; de 450 à 800 px, passable (montrée à sa taille sur
la fiche, jamais agrandie) ; en dessous, ou sans image, le thème montre une couverture typographique, l'auteur, le
titre et l'éditeur sur le papier du système (sur l'aplat brun pour YMCA-Press), dans les grilles et sur la fiche
(`er_couverture_typo()`, dans `functions.php`). Le relevé est dans Produits → Couvertures (les livres en stock d'abord,
avec un lien pour changer l'image), et en ligne de commande, `wp er couvertures` (le workflow « Déployer chez Kinsta »,
case « Relevé des couvertures », en donne les comptes).

Sous la fiche, trois rangées tirées des données du site (la piste B, retenue le 23 nov. 2026 ; les blocs `er/fiche-*`,
`plugin/…/inc/recommandations.php`, et leur section de `style.css`) : « Du même auteur » dans la colonne de la fiche
(l'auteur, son portrait ou l'initiale de son nom en cyrillique sur le vert de la librairie, quatre de ses livres) ;
« Autour de ce livre », une bande pervenche pâle (les personnes et les sujets en pilules, la page de l'encyclopédie,
les livres sur l'auteur, ceux des personnes dont parle le livre et ceux qui partagent ses sujets, une rencontre, un
article ou une vidéo qui les portent) ; « Du même rayon, de la même époque », l'étagère (le genre et l'époque
ensemble, à défaut l'un ou l'autre). Un livre ne paraît qu'une fois, les livres en stock d'abord ; un bloc vide ne
paraît pas. « Autour de ce livre » dépend des étiquettes : il se remplit à mesure qu'on pose les sujets et « Autour
de » sur les livres. `wp er voisins <slug>` (le workflow, champ « boutique ») montre les trois rangées d'un livre.

Les vignettes des auteurs (la recherche, la fiche d'un livre, la lettrine d'un article dans « Autour de ce livre »)
montrent toujours une initiale en cyrillique (décision du 23 nov. 2026) : celle du nom écrit en cyrillique s'il est
connu (le nom ou ses « Autres graphies »), sinon le début du nom latin transcrit à la française — Б pour Brodsky,
Ш pour Chalamov, Ч pour Tchekhov, Ж pour Jivago. Une seule fonction pour tout le site, `er_initiale_cyrillique()`
(`plugin/…/inc/recherche.php`) : toute nouvelle vignette d'initiale s'en sert (les initiales des signatures du journal,
côté centre, aussi).

**Le dossier d'un livre, en diapos** (29 déc. 2026 ; la maquette du 28 déc., « La page d'un livre — le dossier en
questions », acceptée par André « sauf pour la présentation du livre en lui-même », qui reste celle de tous les livres).
Réservé à quelques titres, *L'Archipel du Goulag* d'abord : un livre a un dossier quand
`plugin/er-librairie/donnees/dossiers/<son adresse>.php` existe ; il prend alors la place de la scène et de l'index
« Autour de… », et l'index ne garde que les contenus reliés après coup, que le dossier ne montre pas. Sur une page en
russe ou en anglais, la scène et l'index reviennent : les textes du dossier sont en français.

- **Le contenu** : des questions de lecteur (« Que raconte *L'Archipel du Goulag* ? », « Quelle sorte de livre
  est-ce ? »…) et, pour chacune, des diapos : un panneau (une phrase en grand, un chiffre, une photo, un document, le
  plan, des noms, une vidéo), un texte, de quoi écouter le passage, des liens ; dessous, les autres contenus en lignes.
  Aucun texte n'est écrit pour la page : tout est pris mot pour mot dans ce que la maison a déjà publié, la provenance
  notée au-dessus de chaque diapo, « […] » pour une coupe. Une phrase du livre lui-même : moins de quinze mots.
- **Les renvois** (`media:…`, `article:…`, `rencontre:…`, `livre:…`) se lisent dans les fiches : ce qui n'est pas en
  ligne ne se montre pas. `wp er fiche dossier <livre>` liste ce qui manque (le workflow, champ « boutique » :
  `fiche dossier larchipel-du-goulag`).
- **Les blancs** : quatre mesures en tête de la feuille de style (`--er-do-air` autour d'une question, `--er-do-pas`
  entre ses étages, `--er-do-entre` entre deux colonnes ou deux diapos, `--er-do-bord` dans un panneau) règlent tout le
  dossier. De la diapo suivante, on ne voit qu'une bande de panneau, sans mots coupés.
- **Où** : `inc/fiche-dossier.php` (le bloc `er/fiche-dossier`), `assets/css/61-fiche-dossier.css`,
  `assets/js/fiche-dossier.js`, `tests/php/fiche-dossier-test.php`.

**Les titres liés** (décision du 24 nov. 2026, pour tout le site) : dans chaque texte, le titre d'un livre de la
librairie devient un lien vers sa fiche, et sa vignette paraît au survol (la couverture, la mention, le titre,
l'auteur, le prix ; au clavier aussi ; au toucher, le lien suffit). `plugin/…/inc/liens-livres.php`,
`assets/js/vignettes.js`, et leur section de `style.css`.

- Le sommier : les titres des livres en vente (ni les billets, ni les livres cachés), plus leur champ « Titres liés »
  (`er_titres_lies`, un par ligne : « Docteur Jivago », « Доктор Живаго ») ; `er_sans_lien` retire un livre de la
  règle. Un titre qui commence par un article se reconnaît aussi sans lui (« l'auteur du Docteur Jivago »).
- Un titre distinctif (trois mots pleins, ou deux mots à majuscule) se reconnaît partout ; les autres (« Tchevengour »,
  « Les Douze », « Tout passe ») seulement cités, seuls en italique ou entre « ». Le premier mot garde sa majuscule.
- Une fois par page, à la première mention ; jamais dans un lien, un titre h1 à h6, un bouton, du code, une légende,
  ni sur la fiche du livre lui-même. Deux livres au même titre : celui qui est en stock, sinon le plus récent.
- Les blocs de texte y passent d'eux-mêmes (paragraphe, élément de liste, vers, citation en exergue, tableau, extrait,
  contenu classique), dans les pages, les articles, les modèles et les compositions. **Un texte rendu hors des blocs
  y passe par le filtre** `apply_filters( 'er_lier_titres', $html )` : côté centre, la biographie d'une personne, une
  présentation, un chapô. Un endroit à laisser tel quel porte la classe `er-sans-liens`. Les encadrés de
  l'encyclopédie écrits en HTML (repères, notion, bande de portraits, date) y passent aussi.

**Les noms liés** (10 déc. 2026 : « des livres qui ne renvoient à rien etc alors que ça devrait être automatique ») :
dans les mêmes textes, juste après les titres, le nom d'une personne qui a sa page devient un lien vers elle, à sa
première mention (`plugin/…/inc/liens-personnes.php`, souligné d'un filet gris : `.er-lien-nom`). Le nom entier, sous
toutes les graphies de la fiche, sans « Père », « Mère »… devant ; le nom de famille seul quand une seule personne le
porte, qu'on la connaît bien ici (deux livres au moins, ou une biographie), que le nom n'est pas très répandu
(« Ivanov ») et qu'aucun autre mot à majuscule ne le touche (« Nikita Struve » n'est pas Pierre). Jamais dans le nom
d'une institution (« Centre culturel Alexandre Soljenitsyne », « prix Bounine »), ni sur la page de la personne.
- `wp er liens` (le sommier, les titres qui se disputent) et `wp er liens <slug>` (les titres liés d'une page).

**Les traducteurs, les directeurs d'ouvrage et les éditeurs ont leur page** (décision du 24 nov. 2026 ;
`plugin/…/inc/traducteurs-editeurs.php`) :

- Un traducteur, un directeur d'ouvrage, un préfacier, celui qui établit une édition, un illustrateur est une
  personne : un auteur, avec la page d'une personne. Un livre le porte dans un classement caché tenu avec les noms des
  auteurs, comme « Autour de » : `er_traduction` (Traduction), `er_direction` (Sous la direction de), `er_preface`
  (Préface), `er_edition` (Édition établie par), `er_illustration` (Illustrations) ; une boîte chacun dans la fiche du
  produit. La fiche du livre en fait des liens. La liste des rôles est dans `er_roles_personnes()` : un rôle de plus
  s'y ajoute en une ligne.
- Les livres d'une personne sont ceux qu'elle a écrits ou auxquels elle a pris part : `er_personne_livres( $terme )`
  les donne rôle par rôle (`auteur`, `traduction`, `direction`, `preface`, `edition`, `illustration`, `autour`, et
  `tous`, qui laisse « Autour de » de côté). La recherche les compte : « 3 livres en rayon : 2 sous sa direction et une
  traduction » (Georges Nivat n'est l'auteur d'aucun livre du catalogue). **La page d'une personne**
  (`patterns/librairie.php`) montre, sous « Ses livres », « Ses traductions », « Sous sa direction », « Ses préfaces »,
  « Éditions établies » et « Ses illustrations », avec la même fonction ; qui n'a rien écrit qui soit en vente n'a pas
  de « Ses livres » vide (corrigé le 24 nov. : la page ne montrait que les livres écrits). Le compte d'un auteur, lui,
  reste son nombre de livres écrits.
- Un éditeur est un classement public, `er_editeur`, avec sa page, `/editeur/<slug>/` (sa présentation, ses livres ;
  le gabarit `taxonomy-er_editeur`). Les métas `er_traducteur` et `er_editeur` reprises de Wix ne servent plus que de
  secours.
- Une collection aussi : `er_collection`, à l'adresse `/collection/<slug>/` (le gabarit `taxonomy-er_collection` ;
  `plugin/…/inc/collections.php`). La fiche en fait un lien. `wp er collections` relève les collections du texte de
  Wix, nettoyées (sans numéro, sans parenthèses, sans la phrase qui suit) et regroupées par éditeur ;
  `wp er collections appliquer` les pose.
- Sous les renseignements, « Autres éditions » et « Les autres volumes » (`er_autres_editions()`) : les fiches du même
  auteur au même titre — même titre entier, une autre édition (la langue si elle diffère, l'éditeur, l'année) ; même
  titre avant le sous-titre, un autre volume.
- « Autour de ce livre » compte aussi les personnes des rôles, et les contenus qui citent le livre (un article, une
  rencontre, une page qui le porte dans ses livres, `er_reco_citants()`), qui passent devant.

**Retrouver une personne** (`er_personne_trouver()`, le 24 nov. 2026) : tout ce qui rattache un nom à une personne
(les rôles, les signatures du journal, les intervenants d'une rencontre, les expositions, l'import du catalogue, les
« Autour de ») passe par une seule fonction, qui essaie dans l'ordre le nom exact, le slug, les anciens slugs d'une
fiche fondue (`er_anciens`), puis la clé de recherche (sans accents, la transcription du russe ramenée à une forme,
« Autres graphies » comprises) quand elle ne désigne qu'une personne. Une adresse `/auteur/<ancien-slug>/` qui ne mène plus
nulle part renvoie (301) vers la personne qu'elle désigne.

- `wp er personnes fusionner` montre les doublons à fondre (la liste est dans `er_personnes_fusions()`,
  `plugin/…/inc/personnes.php` : Soljenitsyne et « А. Солженицын », Fiodor et Fedor Dostoïevski…) et les fiches qui
  mêlaient deux personnes (`er_personnes_separations()` : Tchekhov et Mizinova) ; `wp er personnes fusionner
  appliquer` les fond : les livres, les rôles, les étiquettes et les intervenants passent à la fiche gardée, l'autre
  graphie va dans ses « Autres graphies », l'ancien slug dans `er_anciens`. Un cas douteux ne s'ajoute à la liste
  qu'une fois tranché.
- `wp er personnes rattacher` relève les personnes nommées dans le titre ou le chapô d'un contenu, ou deux fois dans
  son texte, sans y être rattachées ; `appliquer` les rattache (« Autour de »). Les étiquettes relues à la main
  (`er_etiquettes_relues`) ne sont pas touchées ; une mention isolée est seulement listée, à trancher à la main.
- `wp er audit` (24 nov. 2026), en lecture seule : ce qui devrait se répondre et ne se répond pas, compté dans les
  données — personnes en double ou probablement en double, signatures et intervenants sous une autre graphie, personnes
  nommées dans un texte sans y être rattachées, rôles que la fiche ignore, collections sans page, même livre en
  plusieurs fiches, citations à sens unique, vidéos des rencontres absentes de la médiathèque, contenus isolés. Le
  lancer par le déploiement (champ « Une commande de l'extension » : `audit`) ; le rapport va sur la branche
  `wix-pages` (`commande.txt`). À relancer après chaque import.
- `wp er roles` relève dans le catalogue les traducteurs (la méta, « traduit du russe par … » dans le titre ou la
  présentation), les directeurs (« sous la direction de … » dans le titre), les préfaciers, les éditions établies, les
  illustrateurs et les éditeurs ; ce qui n'est pas un nom (un titre, une collection, un mot collé au nom par la perte
  des retours à la ligne de Wix) est écarté. `wp er roles appliquer` les pose (un nom inconnu devient un auteur).
- `wp er editeurs fusionner` montre les éditeurs écrits de plusieurs façons (« Noir sur Blanc », « Les Éditions Noir
  sur blanc ») ; avec `appliquer`, le plus fourni reprend les livres des autres, et un livre qui n'a qu'un éditeur
  écrit à la main reçoit l'éditeur du classement de même nom.

Un livre est un produit WooCommerce (Produits → Ajouter) :

- son **rayon** est une catégorie de produit (Littérature russe, Poésie, Histoire, Essais et biographies, Cinéma) ;
- ses **mentions** sont des étiquettes (Nouveauté, Nouvelle édition, Nouvelle traduction, Très rare), montrées en
  pastilles sur la couverture ;
- son **auteur** et sa **langue** sont deux classements de l'extension, chacun avec sa page (« Tous les livres de
  Gouzel Iakhina ») ;
- un livre sans prix n'affiche rien et ne se commande pas ; un livre épuisé affiche « Rupture de stock ».

Les couvertures de l'ébauche sont reprises de la maquette (en petite définition) ou dessinées « couverture à
venir » ; les présentations sont des brouillons d'une phrase.

## Les rencontres du centre

Une rencontre (conférence, présentation, lecture, exposition…) est un contenu à part, « Événements » dans
l'administration (`plugin/…/inc/evenements.php`), à l'adresse `/centre-culturel/evenements/<slug>/`. On y saisit, dans
la boîte « La rencontre » : le début (et la fin, pour ce qui dure plusieurs jours), le lieu (vide : au centre), la
forme, la langue, l'entrée (libre, gratuite sur inscription, payante), le prix et le nombre de places, l'état (prévue,
complète, annulée), les **vidéos et enregistrements** (un lien par ligne : YouTube, Vimeo, SoundCloud, Dailymotion,
Spotify, Facebook ou un fichier de la médiathèque ; « Titre | lien » pour leur donner un titre) et les livres liés
(leurs références). Le cycle (Les Mercredis des Éditeurs, Поэт и время…) et les intervenants sont deux classements ;
un intervenant qui est aussi un auteur de la librairie renvoie à sa page, et ses livres en stock s'ajoutent à « À la
librairie ». L'affiche est l'image mise en avant ; le chapô, l'extrait.

- **La page d'une rencontre** (le gabarit `single-er_evenement` du thème) : l'affiche à gauche ; à droite la forme et
  le cycle, le titre, le chapô, les lignes Quand, Où, Entrée, Avec, Langue, puis « Réserver » (ou « S'inscrire »,
  « Complet », « Annulée », « Cette rencontre a eu lieu le… ») ; le texte ; « Revoir, réécouter », les vidéos en
  lecteur (YouTube sans témoins tant qu'on ne lance pas la vidéo ; un lien quand le site ne se lit pas, Facebook par
  exemple) ; les livres.
- **La liste**, sur la page « Nos événements » (le bloc `er/evenements`, dans le gabarit « Page large ») : à venir,
  en lignes (cette semaine, la semaine prochaine, plus tard), puis les rencontres passées en affiches, par année, avec
  une vidéo ou par cycle, choisis dans la bande de page ; une vidéo, une annulation sont marquées sur l'affiche.
- **La billetterie** est dans WooCommerce : une rencontre payante (avec un prix) ou sur inscription a son billet, un
  produit virtuel caché de la librairie, tenu à jour à chaque enregistrement (le nom, le prix, les places : changer
  le nombre de places décale le stock d'autant). On le prend depuis la page de la rencontre ; sa page à lui y
  renvoie. Une rencontre passée, annulée ou complète ne se réserve plus. Les commandes sont dans WooCommerce →
  Commandes, comme les livres.
- **La recherche** trouve les rencontres (le groupe du centre), par leur titre, leur chapô, leurs intervenants et leur
  cycle.
- **Les anciennes adresses** de Wix (`/events-1/<slug>`) mènent à la rencontre, une fois la bascule faite.

Les rencontres de l'ancien site s'importent par le workflow « Déployer chez Kinsta », case « ancien_site » (avec le
journal, les vidéos et les podcasts) : il lit
les pages des événements de Wix et la chaîne YouTube du centre (`outils/wix/pages.py`), les convertit
(`outils/wix/evenements.py` : le texte riche de Wix en HTML, la typographie française, les doublons de Wix réunis,
les fins fausses ôtées) et les importe (`wp er evenements importer`). Les vidéos sont rattachées à leur rencontre
d'après leur titre (les noms, les œuvres, les dates en commun, et le programme d'un cycle pour ses séances) : seules
les correspondances sûres le sont, les autres vont au rapport (`rapport.md`, sur la branche `wix-pages`) pour être
rattachées à la main. Relancé, l'import met à jour sans doublon, sans toucher à une rencontre modifiée à la main
depuis, et ajoute les vidéos sans en retirer : on le relance avant la bascule pour les dernières rencontres. Les
chiffres de vente de Wix ne sont jamais lus.

## Les étiquettes : les personnes et les sujets

Tout le site s'étiquette de la même façon : les livres, les articles du journal, les rencontres, les vidéos et les
podcasts, les pages (`plugin/…/inc/sujets.php`).

- **Les personnes** n'ont qu'une étiquette, leur nom d'auteur (le classement des auteurs des livres), et une seule
  page, `/auteur/<slug>/`. Sur un livre, c'est celui qui l'a écrit ; sur un article, une rencontre, une vidéo, une
  page, ce sont les personnes qui y sont liées (on en parle, elles l'ont écrit ou y interviennent). Un livre qui
  parle de quelqu'un le porte dans « Autour de » (une boîte de la fiche du livre, où l'on choisit des auteurs). Le
  compte d'un auteur reste son nombre de livres.
- **Les sujets** (l'émigration, la poésie, le Goulag…) ont leur page, `/sujet/<slug>/`. Un sujet n'est jamais une
  personne : celui qui porterait le nom d'un auteur est refusé (« choisissez-le dans Auteurs »). Les étiquettes
  WordPress des articles laissent la place aux sujets.
- **La page d'une personne** se lit comme une page d'encyclopédie (`inc/auteurs.php`) : le portrait, le nom et ses
  autres graphies, les dates (naissance, mort), la présentation (le champ « Description »), la biographie (un éditeur
  de texte, avec ses intertitres et ses images ; la suite se déplie), des photos avec leur légende, « Pour aller plus
  loin » (des liens, et la page de l'encyclopédie qui lui est liée, qui mène à son tour vers elle). Tout se saisit
  dans Produits → Auteurs → Modifier. Dessous : ses livres, les livres autour de lui, les rencontres (à venir, puis
  passées), les vidéos et les podcasts, les articles du journal, les pages qui le concernent. La page de Soljenitsyne
  donne ainsi ses livres, les podcasts sur L'Archipel, les billets, les rencontres.
- **La page d'un sujet** donne tout ce qui le porte, de la même façon.
- **Sous un article, une rencontre, une vidéo** : ses auteurs et ses sujets en pilules, puis « À lire, à revoir »,
  les contenus qui partagent le plus d'étiquettes (un auteur en commun compte plus qu'un sujet). La fiche d'un livre
  a les lignes « Autour de » et « Sujets ».
- **La recherche** trouve les sujets, et les contenus par leurs étiquettes.

Les imports posent des étiquettes d'eux-mêmes, sans jamais en ôter : les auteurs de la librairie que nomme un titre
(« avec Georges Nivat » : un intervenant ; « le Docteur Jivago de Boris Pasternak » : un auteur lié ; les noms russes
se reconnaissent déclinés, « с Андреем Звягинцевым »), et des sujets de départ reconnus par des mots du titre et du
chapô (Poésie, Émigration, Goulag et dissidence, Orthodoxie, Histoire, Musique, Cinéma, Arts, Traduction,
Philosophie, Ukraine, Théâtre) : une liste à reprendre à la main (Articles → Sujets). `wp er sujets deviner` (ou le
workflow, case « er » : `sujets deviner`) les repose sur ce qui est déjà en place ; `--simulation` dit ce qu'il
poserait.

### Les livres : sujets, époques, langues, presse

L'audit de la librairie (24 novembre 2026) a relu les 859 fiches une à une ; ce qui en sort est dans
`plugin/er-bascule/donnees/` et se pose d'une commande (case « er » du workflow) qui dit d'abord ce qu'elle changerait :

- `etiquettes.tsv`, une ligne par livre (l'identifiant et des codes) : la langue, les sous-rayons (la liste entière,
  les rayons parents s'ajoutent), les sujets (un vocabulaire fermé de trente, `inc/etiquettes.php`), l'époque
  d'écriture et les époques traitées, « Autour de », l'auteur qui manque. `etiquettes poser`, puis
  `etiquettes poser appliquer`.
- `presse.tsv` : les articles et les prix, livre par livre. `presse poser appliquer` ; la fiche montre « Prix » et
  « Ils en parlent ».
- Les époques sont deux classements, `er_ecriture` (/ecrit/…) et `er_periode` (/epoque/…), sur les mêmes quatorze
  périodes (`er-librairie/inc/epoques.php`) ; les langues des livres y sont aussi (bilingue russe-français, slavon
  d'Église…). Une édition bilingue porte « Bilingue russe-français », pas « français » et « russe » à la fois.
- Les notices des bibliothèques (BnF, Open Library ; Google Books refuse les machines de GitHub) : case « notices »
  du workflow, « chercher » puis `notices importer appliquer`, qui reprend le fichier déposé hors du site.

### « Filtrer par » : la colonne de filtres de la librairie

Toutes les pages de la librairie (un rayon, un auteur, une langue, une maison, une collection, une mention, la
recherche) ont à gauche des livres la colonne « Filtrer par » (`er-librairie/inc/facettes.php`, blocs `er/facettes`
et `er/facettes` `{"partie":"puces"}` posés par `patterns/librairie.php`), dans cet ordre : le rayon (hors d'un
rayon), la langue, le genre (les sous-rayons de genre d'un rayon), l'auteur, la maison d'édition (les graphies d'un
même éditeur réunies, `er_editeur_cle`), l'année de publication par décennie, la disponibilité, puis l'époque
(« Parle de » ou « Écrit durant », sur la frise des quatorze périodes) et le sujet. Chaque option dit combien
de livres resteraient si on la cochait ; dans une facette les options s'additionnent, d'une facette à l'autre elles
se cumulent. Une facette qui ne partage pas la page n'y est pas (pas d'« Auteur » sur la page d'un auteur) ; moins de
six livres, pas de colonne.

Le filtre est dans l'adresse (`?langues=francais&epoques=annees-1920-et-1930&sans-date=non`, au pluriel : « langue » et « auteur » sont déjà ceux des classements de WordPress) ; le calcul se fait en PHP
sur les livres de la page, et la requête principale reçoit la liste des livres retenus. `assets/js/facettes.js`
remplace la colonne et les livres sans recharger la page ; au téléphone, la colonne s'ouvre en panneau plein écran.
Sans JavaScript, le formulaire s'envoie par son bouton. `wp er facettes essayer litterature langues=francais` l'essaie
sur un rayon (case « er » du workflow). La maquette : le canevas « Librairie — le module « Filtrer par » ».

### La grille des livres : la table, le fil du libraire, par époque, la liste

Toutes les grilles de livres (la librairie, l'accueil) montrent la carte d'un livre, le bloc `er/carte-livre`
(`er-librairie/inc/rayonnage.php`, que `er_fiche_livre()` place dans le modèle de produit) : la couverture entière,
posée sur la même ligne que ses voisines ; les mentions en pastilles et « Épuisé » ; le titre et, sous un titre
russe, sa traduction (le champ « Le titre en français » de la fiche, méta `er_titre_fr`, aussi cherchée par la
recherche) ; l'auteur et, sous un nom en cyrillique, sa transcription (ses autres graphies) ; la langue, l'année, la
maison (le point brun d'YMCA-Press) ; « Ils en parlent » ; le prix et « Ajouter », qui met au panier sans quitter la
page (`assets/js/rayonnage.js`), ou « Me prévenir ». Le style : `assets/css/20-rayonnage.css`.

Sur les pages de la librairie :

- **Couvertures ou liste** : deux boutons à côté du tri. La liste aligne une ligne par livre (titre, auteur, maison,
  année, pages, langue, prix) ; elle est la vue par défaut sur la page d'une maison et sur « Très rare ». Le choix se
  garde dans le navigateur et dans l'adresse (`?vue=liste`).
- **Par époque** : deux tris de plus, « L'époque dont parle le livre » et « L'époque d'écriture » ; la grille se range
  dans l'ordre du temps, en chapitres.
- **Le fil du libraire** : sur la page d'un rayon, à sa première page, sans filtre ni tri, des modules s'intercalent
  entre les livres : le livre du moment (choisi dans la fiche du rayon : Produits → Catégories, « Le livre du moment »
  et « Le mot du libraire » ; ou `wp er moment <rayon> <numéro>`), une époque du rayon, la bande d'YMCA-Press, le même
  livre en français et en russe (reconnu par la traduction du titre russe), un auteur. Ils changent chaque semaine.
- **Voir 24 livres de plus** remplace les numéros de page (sans JavaScript, la pagination reste).

Les traductions des titres russes : `wp er titres lister` (les titres sans traduction), puis
`er-bascule/donnees/titres-fr.tsv` et `wp er titres poser appliquer`. La maquette : le canevas « Librairie — la
grille des livres ».

## Les vidéos et les podcasts

Un contenu à part, « Vidéos et podcasts » dans l'administration (`inc/medias.php`), à l'adresse
`/centre-culturel/videos-et-podcasts/<slug>/` : le lien (YouTube, SoundCloud, un fichier audio… ; le premier est
le principal), le genre (vidéo ou podcast), la durée, la série (Les podcasts à livre ouvert, Les Secrets de
l'Archipel du Goulag…), les étiquettes. Sa page : le titre, le lecteur, le texte, les étiquettes, « À lire, à
revoir ». Le bloc `er/medias` donne la liste, par série (les épisodes dans l'ordre) : à poser sur « Nos vidéos »
(`{"genre":"video"}`) ou « Nos podcasts » (`{"genre":"podcast"}`), qui sont encore les maquettes. L'enregistrement
d'une rencontre reste sur la page de la rencontre, et la liste le reprend aussi, à la fin, sous « Les rencontres, à
revoir » (`er_media_rencontres()` : les rencontres dont un lien est une vidéo, ou un podcast pour « Nos podcasts ») ;
ainsi la médiathèque n'oublie plus les vidéos que Wix ne rangeait que sur la page de l'événement.

Une vidéo sous-titrée a une version par langue (les sous-titres dans l'image) : la page montre celle de la langue du
site. Les Reels sont debout et ont leur page à eux (`inc/reels.php` du thème). Une vidéo couchée qui a des versions
sous-titrées garde la page ordinaire : le lecteur sur toute la colonne, puis son texte, tiré de ses sous-titres
(`donnees/reels/<ident>.json`), dans la langue du site, les questions en gras.

**Les vidéos longues** (planche « H4 · Les sous-titres dans l'image », 4 déc. 2026, après la planche H2 des surtitres
sous l'image ; les premières : les entretiens avec Sergueï Gouriev et André Markowicz) n'ont qu'une vidéo, sans
sous-titres incrustés, quelle que soit la langue (`inc/surtitres.php`, `assets/js/surtitres.js`, `52-surtitres.css`).
La page écrit sur l'image la phrase qu'on entend, en sous-titre, dans la langue du site, dans le cartouche bleu nuit des
Reels ; un bouton les masque (le choix est gardé pour la visite suivante). Les commandes : lire, reculer de 10 s, passer
à la question suivante, la frise, le son et son volume, les sous-titres, le plein écran. La frise a un segment par
question ; au survol, comme les chapitres de YouTube, elle montre la question posée à ce moment et le minutage. Le
plein écran prend l'image et ses commandes, qui s'effacent quand la souris ne bouge plus ; sur l'iPhone, c'est celui du
téléphone, avec les sous-titres en piste de texte. En dessous, la série, le titre, le chapô, le sommaire (les
questions) et le texte, les chapitres en intertitres, la phrase en cours soulignée ; un clic sur une phrase ou une
question y mène la vidéo. Les questions sont les suites de répliques de l'intervieweuse qui ouvrent un paragraphe ; on
en garde ce qu'elles demandent, leurs phrases à point d'interrogation (`er_surtitres_questions()`). Les cartons de la
vidéo (le titre, le remerciement) sont écrits par la page sur des aplats laissés vides. Le texte minuté donne les
répliques (`a`, `b`, `fr`, `en`, `ru`, `q` pour une question), les paragraphes, les encarts, les `chapitres`, les
`cartons`, et le `titre` et le `chapo` en anglais et en russe. Sans vidéo seule ou sans texte minuté, la vidéo garde la
page ordinaire.

Une vidéo n'a qu'une adresse : en anglais ou en russe, on la regarde par « ?langue=en » ou « ?langue=ru » (le
sélecteur de langue). Quand son texte minuté existe dans cette langue, la page n'a pas la mention « pas encore
traduite » (le filtre `er_texte_dans_la_langue`, que lit `inc/entete.php`), et le titre de l'onglet, les balises de
partage (`inc/image-partage.php`) et le lien de la fiche de partage suivent la langue (`er_media_en_langue()`,
`er_media_adresse()`).

Les vidéos à surtitres sont les entretiens. Sur « Nos vidéos », chaque série qui en a un a sa section, juste après les
Reels, deux vidéos par rangée avec leur chapô (`er_pv_series_entretiens()`) ; sans série, ils vont dans
« Entretiens ». Sur l'accueil, ils suivent les Reels dans la ligne des vidéos, couchés (`er_videos_defile_entretiens()`).

Toutes arrivent par un paquet `videos-…` (une publication du dépôt, `wp er videos importer`). Dans le manifeste,
`"format": "horizontal"` marque une vidéo couchée, `"versions"` donne les versions sous-titrées et `"video"` la vidéo
seule d'une vidéo longue. `wp er videos retirer <slug>` met une vidéo à la corbeille (une ancienne, remplacée).

**Les épisodes de podcast** se jouent dans la barre d'écoute et ont leur page en gros plan dès que leur lien est un
fichier son (mp3, m4a…) ; un lien SoundCloud garde le lecteur de SoundCloud. Les dix épisodes des « Podcasts à livre
ouvert », venus de SoundCloud, ont leur fichier dans la médiathèque depuis le 24 décembre 2026. Ils arrivent par le même
paquet : une entrée `"genre": "podcast"`, avec `"son"` (le fichier), `"nom"` (son nom dans la médiathèque), `"titre"`
(« Épisode 1 : … »), `"texte"`, `"date"` (la parution, à l'heure de Paris), `"duree"` (en secondes), `"serie"` et
`"ident"`. Si la fiche existe (le même `er_ident`), elle est complétée : le titre et l'adresse changent, l'ancienne
adresse mène à la nouvelle, un texte ou une date déjà saisis restent. Une fiche qui a son fichier n'est plus touchée.
**Le texte d'un épisode, calé sur la voix.** Un paquet complète la fiche d'un épisode qui a déjà son fichier (il n'en
touche ni le titre, ni la date, ni la présentation) : l'entrée ne porte alors que `"genre"`, `"ident"` et ce qu'elle
apporte. `"transcription"` : le fichier du texte, un WebVTT dont la première ligne est `WEBVTT - répliques` (chaque
sous-titre reste une réplique, `NOTE paragraphe` ouvre un paragraphe ; sans cette mention, les sous-titres se recousent
en phrases) ; `"relu": true` le montre sur la page (la phrase qu'on entend, en grand, et « Lire tout le texte »). Une
réplique tient en une centaine de signes : au-delà, elle déborde sous les ondes. Les espaces insécables du fichier
restent : un « ? » ou un guillemet fermant ne commence pas une ligne. Un nouveau paquet remplace le texte du
précédent, jamais un texte corrigé depuis dans la fiche. `"generique"` : une ligne ajoutée au bas de la présentation, si
elle n'y est pas. `"remplacer": true`, avec `"son"` : un montage refait prend la place de l'ancien, à la même adresse.

Le paquet peut aussi être une branche temporaire `videos-…`, le manifeste et les fichiers à sa racine : lancer alors
« Déployer chez Kinsta » avec son nom dans « videos » ; la branche est effacée à la fin.

Pour YouTube et les réseaux, hors du site : les versions sous-titrées dans l'image (le cartouche nuit, en Garamond) et
les vignettes. Une vignette, comme le carton de présentation au début d'une vidéo, porte toujours le logo
« Centre Soljenitsyne » en grand, en Garamond, sous le titre, qui reste l'information principale (André, 3 déc. 2026).

## Le journal

Un article garde sa signature (« Par Yves Hamant », qui mène à sa page d'auteur s'il en a une), ses rubriques (les
catégories : Les Billets d'Yves Hamant…), ses auteurs et ses sujets. Les articles du blog de Wix s'importent avec le
reste de l'ancien site (`outils/wix/journal.py`, `wp er journal importer`) : le texte tel que la page de Wix
l'affiche, remis en blocs de WordPress (paragraphes, intertitres, listes, citations, images et légendes, vidéos), les
images dans la médiathèque, la date et la signature. Les anciennes adresses `/post/<slug>` mènent à l'article.

Les mots-clés de Wix étaient trop bruyants (« Les Éditeurs Réunis » ou « Union Soviétique » pris pour des personnes,
la signature au nom du compte) : chaque article a été relu d'après son texte, dans
`outils/wix/journal-etiquettes.json` (une entrée par slug de Wix). On y trouve la vraie signature, les personnes dont
il parle (des auteurs du site, créés s'il le faut), ses sujets (le vocabulaire commun aux rencontres et aux livres),
les livres du catalogue qu'il évoque (par leur référence) et des mots-clés pour la recherche (graphies, noms propres,
termes en russe : « raskol », « vieux-croyants », « старообрядчество »). Ces mots ne s'affichent pas : ils sont dans
le champ `er_mots` et la recherche du site les lit, avec la signature. Un article relu porte `er_etiquettes_relues` :
ni l'import ni `wp er sujets deviner` n'y ajoutent d'étiquette devinée. Sous l'article, « À la librairie » montre les
livres qu'il cite, puis ceux des auteurs dont il parle (en stock, six au plus, ceux de la signature mis à part).

**Les notes** (29 déc. 2026) : seize articles repris de Wix ont des notes dont les liens menaient au tableau de bord de
Wix. À l'affichage, l'appel mène à sa note, la note ramène à l'appel, chaque note a sa ligne ; le texte enregistré ne
change pas, puisqu'une dernière reprise de l'export de Wix le remplacerait (`inc/journal-notes.php`,
`assets/css/62-journal-notes.css`). `wp er journal relier <article>… <livre>` ajoute un livre à ceux d'un article ; la
reprise de l'export garde ce lien.

### La page du journal

Le journal se lit comme un journal en ligne (la piste D du canevas « Le journal du centre », d'après le système
« Les Éditeurs réunis — le système »). Chaque article a un **genre** (`er_genre` : chronique, critique, essai, récit,
entretien, hommage, archive, document), relu avec ses étiquettes (`genre` dans `journal-etiquettes.json`) ; le genre
et le sujet principal (le premier relu) font son surtitre, « Critique · Goulag et dissidence ».

- **L'en-tête du journal** (`er/journal-tete`) : la tête de page du site (le 24 nov., le bandeau bleu nuit du 23 a
  laissé la place à la teinte du centre), le nombre de textes, le titre et sa phrase, *Журнал* en grand et presque
  effacé, puis les genres dans la bande de page (et « En russe », les textes en russe ou bilingues, d'après `er_langues`), qui
  s'accroche sous la ligne du centre en défilant, comme sur toute page qui a ses parties.
- **La ligne de repères**, sous le bandeau, sur une seule ligne (ce qui dépasse défile de côté), selon l'onglet : à
  la une, le prochain rendez-vous au centre et le dernier épisode du podcast ; les plumes des chroniques, les
  témoins des récits, les auteurs des archives (avec leur nombre de textes) ; les livres des critiques, à la
  librairie ; les personnes dont parlent les essais, les entretiens et les hommages ; les sujets des documents ;
  pour un sujet, le sujet ailleurs sur le site et ses voisins ; en russe, le nombre de textes et le journal russe
  (avec Polylang) ; dans le fil, les années (`/journal/?annee=2023`).
- **La une** (`er/journal-corps`, à la première page) : le texte à la une, le dernier **épinglé** (« Mettre en
  avant » dans l'éditeur), sinon le plus récent qui a une image ; deux autres dessous ; à droite, le fil des six
  derniers, et sous le fil tous les sujets, avec leur nombre de textes. Puis, sur le fond doux, les chroniques (ceux qui signent au moins deux chroniques, leur portrait de
  fiche d'auteur ou leurs initiales, leur dernier texte) et le grand format (le plus récent des textes de vingt
  minutes ou plus) ; enfin les trois sujets les plus fournis, un texte mis en avant et trois titres chacun.
- **Les listes** : un genre (`/journal/genre/critique/`), un sujet (`/journal/?sujet=poesie`), les textes en russe
  (`/journal/?en=russe`), tout le fil (`/journal/?fil`), vingt par page.
- **Le titre** d'un article ne redit pas sa signature (« « Langue maternelle » par Georges Nivat » devient
  « « Langue maternelle » ») : elle est dessous, « Par Georges Nivat · 1er mai 2020 · 4 min ».

## Les expositions du centre

Un contenu à part, « Expositions » dans l'administration (`inc/expositions.php`), à l'adresse
`/centre-culturel/expositions/<slug>/`, d'après le canevas « Nos expositions » (24 nov. 2026). Une exposition a ses
dates (les mêmes champs que les rencontres, `er_debut` et `er_fin`), la ligne de ses artistes (« Madeleine Melot »,
« D’après leur correspondance » ; vide, ce sont ses auteurs), ses techniques (`er_technique` : peinture, gravure,
archives…), son lieu et son entrée, son image, son chapô, son texte, ses étiquettes (auteurs et sujets, comme le
reste), et ses **œuvres** : des images de la médiathèque, dont la légende fait le cartel (« Portrait n° 1, huile sur
toile, 2019 »).

**Les rattachements.** On y rattache des livres, des articles du journal, des vidéos et des podcasts, des rencontres
(le vernissage, la soirée de clôture) et des pages : depuis l'exposition (la boîte « Ce qui s'y rattache », qui
cherche dans tout le site), ou depuis le livre, l'article, la rencontre ou la vidéo (la boîte « Expositions », à
cocher). Les deux disent la même chose : une ligne `er_rattache` de l'exposition par contenu. Le lien se voit des
deux côtés : la fiche de l'exposition montre ce qui s'y rattache, chaque contenu montre l'exposition (sous l'article,
dans la page de la rencontre ou de la vidéo, dans la bande « Autour de ce livre » de la fiche d'un livre). Une
exposition paraît aussi sur la page de ses auteurs et de ses sujets, et dans la recherche (avec le centre).

- **La page « Nos expositions »** (`er/expositions`, posé sur la page par l'import, gabarit en modules) : la tête de
  page (le titre, sa phrase, combien d'expositions depuis quand) ; la bande de page (en ce moment, à venir, les expositions passées par année, les techniques repliées :
  `?annee=2023`, `?technique=peinture` ; à droite, les horaires) ; ce qui est accroché, ou annoncé, sur l'aplat du centre, *Выставка* en décor ; les
  expositions passées, une par une, comme des cartels (l'année, la technique, le titre, les artistes, les dates, ce
  qui s'y rattache en pastilles) ; trois entrées pour finir (la prochaine rencontre, le journal, venir).
- **La fiche** (`single-er_exposition.html`) : l'image et le cartel (les dates, le vernissage et la clôture, le lieu,
  l'entrée, le nombre d'œuvres), le texte et sa marge (le journal d'abord, puis le centre, la librairie, écouter et
  regarder), l'accrochage (six œuvres par rangée), les autres expositions.
- **Les titres** des expositions sont des titres d'œuvres : en italique.

L'ancien site n'avait que des événements : les huit expositions sont relues dans `plugin/er-bascule/donnees/expositions.json` (le
titre, les artistes et les personnes dont il est question, les techniques, les dates, les rencontres de l'ancien site
par leur identifiant de Wix, les articles par leur slug, les livres par leur référence). `wp er expositions importer`
les crée ou les complète (ce qu'on a saisi à la main l'emporte ; les rattachements s'ajoutent) : le texte, le chapô
et l'image viennent de la première rencontre. Une rencontre de l'ancien site qui dure des semaines, c'est l'exposition
telle qu'il l'annonçait : elle reste rattachée, mais la fiche ne la redit pas.

## Trois langues

Le site est en français, en russe et en anglais. Le français est la langue de référence : tout le texte du code est
en français.

- **L'interface** (l'en-tête, le pied, les menus, les boutons, les étiquettes, et pour l'instant les textes de
  l'accueil) passe par les fonctions de traduction de WordPress. Les traductions sont dans
  `theme/editeurs-reunis/languages/` et `plugin/er-librairie/languages/`, tirées de `outils/traductions.py` :
  l'anglais est prêt, le russe est un premier jet à faire relire par un russophone de la maison.
- **Le contenu** (les pages, les articles, les livres, les rayons, les auteurs) se traduit dans WordPress avec
  Polylang Pro et son extension pour WooCommerce (le Business Pack) : les adresses `/ru/` et `/en/`, une page par
  langue, le stock d'un livre partagé entre ses trois versions, l'anglais tiré par DeepL. `wpml-config.xml` dit à
  Polylang que les auteurs et les langues des livres se traduisent (Солженицын, Soljenitsyne, Solzhenitsyn).
- **Le sélecteur** « FR · RU · EN » est au bout gauche de la barre noire. Sans Polylang (en local, dans l'aperçu),
  il ajoute `?lang=ru` ou `?lang=en` à l'adresse : la langue de l'interface change pour toute la visite, le contenu
  reste en français.
- Les compositions désignent les pages, les livres, les rayons et les mentions par leur chemin ou leur slug
  français (`er_lien( 'ymca-press/histoire/' )`, `er_livre(…)`, `er_rayon(…)`, `er_mention(…)`) : avec Polylang,
  ces fonctions rendent l'adresse de la traduction dans la langue de la page.

**Mettre Polylang en place** (la bêta, puis l'hébergement définitif) :

1. Extensions → Ajouter → Téléverser : Polylang Pro, puis Polylang for WooCommerce (les archives achetées chez WP
   Syntex ; payantes, elles ne vont jamais dans ce dépôt public). Ignorer l'assistant de Polylang. Le workflow
   « Déployer chez Kinsta » les active à chaque passage s'ils sont installés.
2. Le workflow, champ « boutique » : `langues installer` (`wp er langues installer`, `inc/langues.php`). Il crée le
   français (fr_FR, par défaut), le russe (ru_RU) et l'anglais (en_GB) ; met la langue dans le chemin, le français
   sans préfixe, l'accueil de chaque langue à `/ru/` et `/en/`, sans redirection d'après le navigateur ; recopie d'une
   traduction à l'autre les classements, les champs, l'image mise en avant, la date, l'ordre, la page parente et le
   gabarit ; passe en français tout le contenu qui n'a pas de langue. Il se relance sans dommage ; `langues` seul dit
   où on en est.
3. Langues → Réglages : la licence, et la clé DeepL (Traduction automatique). Tout le reste s'y modifie aussi.

Ce qui se traduit : les pages, les articles, les livres, les rayons et les mentions (Polylang pour WooCommerce), et ce
que dit `wpml-config.xml` (les rencontres, les auteurs, les langues des livres, les cycles, les intervenants, les
sujets). Les vidéos et les podcasts n'y sont pas : ils paraissent dans les trois langues. Les images non plus : une
couverture sert aux trois.

Après un changement de texte dans le thème ou l'extension : refaire les deux `.pot` (la commande est en tête de
`outils/traductions.py`), ajouter les traductions au script, le relancer.

## Le catalogue de la boutique Wix

`outils/catalogue/convertir.py` convertit l'export des produits de Wix (Catalogue → Produits → Exporter,
`catalog_products.csv`) en un fichier pour l'importateur de WooCommerce (Produits → Importer) : le titre et les
auteurs tirés du nom (« Titre - Auteur »), le traducteur, l'éditeur, la collection et l'année tirés des premières
lignes de la description quand elles sont nettes, les rayons, la langue et les mentions tirés des catégories et des
rubans, les couvertures par leur adresse chez Wix, le poids en grammes ; jamais le prix d'achat. Chaque livre a pour
référence `WIX-` et le début de son identifiant Wix : réimporter avec « Mettre à jour les produits existants » met à
jour le prix et le stock sans doublon. Les pages et le format, tirés aussi des descriptions, sont repris à part dans
`complement-pages-format.csv` (la référence et ces deux champs), à importer en « mettant à jour » un catalogue déjà
en place. Les colonnes Auteurs, Langues, Rayons, Mentions et Slug sont lues par
l'extension (`inc/import.php`) ; un livre d'exemple de `semer.php` est remplacé par son équivalent Wix. La conversion
écrit aussi `a-revoir.md` (titres douteux, livres sans rayon, graphies réunies) et `echantillon.md`.

Le fichier de Wix et le fichier converti ne vont jamais dans ce dépôt, qui est public.

L'export de la boutique (Produits → Exporter) a les mêmes colonnes Auteurs, Langues, Rayons et Mentions que l'import :
un fichier exporté, corrigé puis réimporté en « mettant à jour » ne perd rien. Les billets des rencontres n'y sont pas.

**Les ISBN** manquent dans l'export de Wix. `outils/catalogue/isbn.py` les fait entrer par la référence `WIX-…` :

1. `python3 outils/catalogue/isbn.py modele import-woocommerce.csv` (ou un export de la boutique, avec au moins les
   colonnes UGS et Nom) écrit `isbn-a-remplir.xlsx` : Référence, Titre, Auteurs, Éditeur, Année, En stock, et la
   colonne ISBN à remplir, en texte (le tableur ne change pas 9782070368228 en 9,78207E+12). Les livres en stock
   d'abord.
2. Une fois rempli : `python3 outils/catalogue/isbn.py preparer isbn-a-remplir.xlsx --catalogue
   import-woocommerce.csv` écrit `complement-isbn.csv` et `isbn-a-revoir.md`. Chaque ISBN est contrôlé (la clé),
   écrit sans tirets ; un ISBN à 10 chiffres devient un ISBN-13. Un tableau sans référence se rapproche du catalogue
   par le titre et l'auteur (à vérifier dans le rapport).
3. Produits → Importer, `complement-isbn.csv`, « Mettre à jour les produits existants » coché : l'ISBN va dans le
   champ « GTIN, UPC, EAN ou ISBN » de WooCommerce, que la fiche et la recherche lisent. WooCommerce refuse qu'un même
   numéro serve à deux produits : quand la librairie a deux fiches pour un même livre (neuf et d'occasion), la seconde
   le garde dans la méta `er_isbn`, que la fiche lit aussi (`er_isbn()`, `inc/fiche.php`). Une ligne refusée à
   l'import (« GTIN en double ») a un numéro déjà pris par une autre fiche.

**Le point sur le catalogue** : `wp er catalogue` (le workflow « Déployer chez Kinsta », champ « boutique » :
`catalogue`) compte les livres (hors billets des rencontres), ceux qui ont un prix, du stock, un poids, un ISBN, un
rayon, et leurs couvertures ; des comptes seulement, jamais une liste ni une quantité en stock, jamais les ventes. Le
rapport va sur la branche `boutique` (`catalogue.md`). `wp er extensions` (champ « boutique » : `extensions`) fait le
relevé des extensions installées et des réglages du paiement, de la livraison et des langues, sans jamais montrer une
clé ni un secret (« posée » ou « vide »).

## La bascule depuis Wix

Les anciennes adresses mènent aux nouvelles (301), pour les liens qui circulent et pour les moteurs de recherche :
les rencontres (`/events-1/…`), le journal (`/post/…`), les livres (`/product-page/…`) et les pages (`/expo`,
`/notre-histoire`…, la table de `plugin/er-librairie/inc/bascule.php`). Un livre de Wix est retrouvé par le nom de sa
page, que `wp er bascule livres appliquer` a lu dans le plan du site de Wix et retenu dans la fiche (831 sur 847) ;
une adresse sans livre mène à la recherche de la librairie. `wp er bascule pages` montre où mène chaque page.
Les 17 redirections que la maison avait réglées dans Wix (`er_bascule_redirections_wix()`, relevées le 21 déc. 2026)
sont suivies jusqu'au bout : l'ancienne adresse va là où Wix l'envoyait, puis là où cette adresse mène désormais.
Les visites de Wix depuis 2020 (exportées le même jour) ont donné les autres anciennes adresses encore fréquentées :
d'anciens noms de pages (`/magasin`, `/galerie`, `/cotiser`…), des familles (`/schedule/…`, `/journal/page/…`,
`/amis-ymca/payment/…`, `er_bascule_familles()`), les étiquettes du blog et les articles du site d'avant Wix. Les
anciens domaines, une fois reliés au site chez Kinsta, mènent au même chemin dans la bonne langue
(`er_bascule_ancien_domaine()`) : `ru.` et `en.editeurs-reunis.fr`, `editeursreunis.com` et ses sous-domaines.

Les données structurées (`inc/donnees-structurees.php`) disent aux moteurs de recherche ce qu'est chaque page : un
livre (son prix, sa disponibilité, son ISBN, ses auteurs et traducteurs), une rencontre ou une exposition (sa date,
son lieu, son entrée), une personne (ses dates, son nom russe), la librairie à l'accueil, et le fil d'Ariane de chaque
tête de page. `wp er ld` les relève sur quelques pages et essaie les anciennes adresses.

## L'historique des ventes de Wix

Les 1 233 commandes de la boutique Wix (avril 2020 – décembre 2026) entrent dans WooCommerce, pour que les statistiques
de WooCommerce et celles de Berdiaev partent de 2020 (décisions du 21 déc. 2026). **Ni l'export de Wix, ni le fichier
converti, ni aucun relevé de ventes ne vont dans ce dépôt**, qui est public, ni dans GitHub : le journal du déploiement
et la branche `wix-pages` sont publics eux aussi, et l'import n'y écrit que des comptes.

- **Une commande Wix = une commande WooCommerce, sans compte client**, avec son numéro de Wix (10001…). Les commandes du
  site continuent la même suite sans trou : une commande reçoit le numéro suivant quand elle devient réelle (payée, en
  attente d'un virement ou terminée), pas un panier abandonné (`plugin/…/inc/ventes.php`). La recherche des commandes
  trouve une commande par ce numéro.
- **Les clients** : les coordonnées sont gardées pour ceux qui ont acheté depuis trois ans ; pour les autres (la
  recommandation de la CNIL), seuls restent le pays et le département, et la commande est marquée anonymisée.
- **Les statuts** : payée → terminée ; remboursée en entier → remboursée, avec un remboursement WooCommerce du total
  (livres et port) ; remboursée en partie → terminée, avec le remboursement des livres concernés (ou du port, ou d'un
  montant libre quand rien ne tombe juste). Wix ne donne pas la date d'un remboursement : c'est celle de la commande. La
  commande d'essai à 0 € (10046) est laissée de côté.
- **Les montants** : le port se calcule par différence avec le total (la colonne de Wix est tantôt HT, tantôt TTC) ;
  « Prix » est déjà remisé de la réduction de l'article ; la TVA est celle que Wix a facturée, sans recalcul.
- **Les titres** : `outils/ventes/titres.tsv` relie chaque nom vendu sur Wix à sa fiche (`WIX-…`) ; quand plusieurs
  éditions portent le même nom, chaque vente va à l'édition de son prix. Un titre sans fiche devient une **ligne libre**
  (le nom, le prix, la quantité), comptée dans le chiffre d'affaires mais pas dans les classements par livre ; quand une
  fiche de même titre et de même auteur est publiée, elle reprend ses lignes d'elle-même.
- **Les meilleures ventes** : le compteur de ventes de chaque livre (`total_sales`, que lit le tri « Les meilleures
  ventes ») compte les douze derniers mois, recomptés chaque nuit ; les billets gardent le leur (les places prises).
- **Ce que l'import ne fait jamais** : envoyer un courriel (tout envoi est coupé pendant l'import, et compté), toucher au
  stock (relevé avant et après : l'import s'arrête s'il a bougé), appeler Stripe (le moyen de paiement est « wix »).

Le mode d'emploi, à refaire juste avant la bascule avec des exports frais :

1. Exporter, dans Wix, **toutes** les commandes (Commandes → Exporter, `Commandes.csv`) et le catalogue (`catalog_products.csv`) ;
   sur la bêta, les produits avec leurs métadonnées (Produits → Exporter, « toutes les métadonnées personnalisées »).
   Fermer le paiement sur Wix au moment de l'export, pour qu'aucune commande ne tombe entre l'export et la bascule.
2. `python3 outils/ventes/relier_titres.py Commandes.csv catalog_products.csv wc-product-export.csv` complète la table
   des titres (à pousser) et écrit à côté `titres-a-revoir.md` : les rapprochements à trancher, les titres sans fiche.
3. `python3 outils/ventes/commandes_wix.py Commandes.csv ventes-wix.json` écrit le fichier à importer (et
   `ventes-a-revoir.md`), avec des comptes à l'écran.
4. Déposer `ventes-wix.json` par SFTP dans `private/` sur Kinsta (à côté des sauvegardes, hors du site public).
5. Le déploiement, champ « Une commande de l'extension » : `ventes importer a-blanc` (rien n'est écrit), puis
   `ventes importer`. La base est sauvegardée avant ; le fichier est effacé du serveur après l'import. Chaque fichier ne
   passe qu'une fois ; un nouvel export repasse sur tout : une commande inchangée est laissée, une commande changée
   chez Wix (un statut, un remboursement tardif) est refaite, une nouvelle est ajoutée.

## Le paiement

Par l'extension WooCommerce Stripe Payment Gateway, reliée au compte Stripe de la maison par son bouton de connexion
(WooCommerce → Réglages → Paiements → Stripe) : aucune clé ne se copie à la main, aucune ne passe par ce dépôt ni par
Claude. Mode test sur la bêta. La carte, Apple Pay et Google Pay (qui s'activent ensemble) ; les boutons express sur
la fiche du livre, le panier et la page Commande. WooPayments, qui ferait doublon (Apple Pay et Google Pay deux fois),
est retiré par le workflow. Les billets des rencontres se paient comme les livres ; virtuels, ils n'ont jamais de
livraison.

## La mesure d'audience

Par Matomo pour WordPress (choix du 21 déc. 2026) : les visites, les pages vues et les provenances, dont les données
restent dans la base du site. Le workflow l'installe et l'active ; il ne mesure rien avant le clic « Activer le
suivi ». Avant ce clic, dans l'administration (Matomo) :

- exclure du suivi tous les rôles de l'équipe, pour ne compter que le public ;
- laisser éteints le suivi e-commerce et l'identifiant des personnes connectées : les ventes se lisent déjà dans
  WooCommerce, et l'exemption de consentement de la CNIL ne les couvre pas ;
- dans Confidentialité, lancer la vérification de conformité CNIL et appliquer ses réglages ; à défaut, à la main :
  les deux derniers octets de l'adresse IP masqués, des cookies de treize mois au plus, des données gardées vingt-cinq
  mois au plus ;
- poser le bloc « Matomo opt out » dans la politique de confidentialité, pour que chacun puisse refuser la mesure.

Ainsi réglé, Matomo se passe de bandeau de cookies. Les visites de Wix (mars 2020 à décembre 2026) n'y entrent pas :
elles iront dans les statistiques de Berdiaev comme une table fixe, sans donnée personnelle.

## Les règles du livre

La boutique applique elle-même les lois du livre (`plugin/er-librairie/inc/prix-du-livre.php`, qui les cite) :

- **Le prix unique.** Un livre neuf expédié se vend au prix de l'éditeur : une remise saisie est ignorée (la fiche du
  livre dit pourquoi, sous les prix), un code promo ne le touche pas. Les 5 % de la loi Lang ne valent qu'au retrait
  en librairie, que la boutique en ligne ne remise pas.
- **Les soldes.** Permises sur un livre édité depuis plus de deux ans (l'année d'édition à trois ans d'écart, faute de
  mois) et dont le dernier approvisionnement remonte à plus de six mois. Ce dernier approvisionnement se note tout seul
  quand on augmente le stock dans la fiche (onglet Inventaire), et se corrige à la main.
- **Les titres de la maison.** Jamais soldés (loi Darcos, 2021). Si YMCA-Press veut vendre un titre moins cher, elle
  baisse son prix d'éditeur : `wp er prix maison appliquer` fait du prix remisé le nouveau prix.
- **L'occasion** (la mention « Occasion ») garde un prix libre.
- **La livraison** d'une commande qui contient des livres neufs coûte au moins 3 € TTC sous 35 € de livres neufs,
  0,01 € au-delà ; le retrait à la librairie reste gratuit.
- **La TVA** à 5,5 %, livraison comprise, prix saisis TTC : `wp er tva appliquer`.

`wp er prix` relève les remises : permises, ignorées, et pourquoi.

## Le back-office

Dessiné sur le canevas « Le site au propre », page « Le back-office » (17 déc. 2026), et codé dans
`plugin/er-librairie/inc/back-office/` :

- **Les profils** (`profils.php`) : *Libraire* (les commandes, les livres, les médias ; ni les pages, ni le journal, ni
  les réglages), *Rédaction* (les rencontres, les expositions, le journal, les vidéos, les pages ; ni les commandes ni
  les livres), et l'administrateur, qui a tout. On donne un profil à un compte dans Utilisateurs. Les classements des
  livres (auteurs, éditeurs, sujets…) demandent `er_classer` et `er_gerer_classements`, que l'on a dès qu'on peut écrire
  un livre ou un article : rien n'a changé pour les autres comptes.
- **Le menu** (`menus.php`) : Livres, Commandes, Journal ; en trois parties séparées d'un filet (la librairie, la
  rédaction, le reste).
- **Le menu par espaces** (`espaces.php`, `assets/css/nav.css`, 19 déc. 2026), sur ordinateur : l'accueil, la
  boutique, les éditions (le catalogue d'YMCA-Press), le journal, les événements, les vidéos, le site, les statistiques
  (le tableau de bord et les ventes en détail de WooCommerce, en bleu canard), les réglages,
  chacun de sa couleur (les aquarelles profondes). Le rail (R2), retenu après l'essai de l'accordéon : une colonne de
  carrés à pictos pour changer d'espace, les pages de l'espace à côté, le carré choisi rattaché à la colonne comme un
  onglet. La page où l'on est prend la couleur profonde de son espace, comme la barre du haut ; le chemin commence par
  l'espace (« La boutique › Livres »). Ce qu'une extension ajouterait au menu va dans les réglages. Le menu de
  WordPress reste calculé, mais caché. En tête de chaque colonne, le bouton de l'espace (« + Ajouter un produit »,
  « + Annoncer une rencontre »…) ; sous les réglages, le « + » ouvre tout ce qu'on peut ajouter. Dans la case de la
  barre qui coiffe le rail, la flèche du retour (R1) ramène à la page du back-office d'avant
  (`assets/js/back-office-retour.js` : une pile par onglet, avec le nom des pages) ; le logo prend la largeur de la
  colonne.
- **La barre du haut** 6, « le chemin et le comptoir » (`barre.php`, `assets/js/back-office-barre.js`) : 46 px ; le
  logo au-dessus de la colonne du menu, un filet sur le bord du menu, puis l'endroit où l'on est, à l'aplomb du titre
  de la page (« Livres › *Le Maître et Marguerite* ») ; à droite, une seule recherche (livres, auteurs, commandes ; pour
  la rédaction, ses articles, événements et pages), où mène la touche « / », ce qui attend (les commandes à préparer,
  ou les brouillons), qui mène au tableau de bord, et le prénom. La même sur le site (`assets/css/barre.css`, chargée
  des deux côtés), où « Back-office » et « Modifier ce livre » (cette page, cet article, cette fiche…) prennent la place
  du chemin.
  Le logo mène au tableau de bord ; « Voir le site » est le gros bouton du bas du menu.
- **Le téléphone**, navigation G (20 déc. 2026, Figma « Berdiaev mobile — refonte du 20 décembre » ;
  `telephone.php`, `assets/css/telephone.css`, `assets/js/telephone.js`) : sous 782 px, en haut, le menu (≡) à
  gauche, le logo au centre, la loupe à droite (la recherche de la barre se déroule dessous). En bas, cinq entrées, les
  mêmes pour tous : l'accueil, l'agenda, l'objectif au centre (une photo, que BerdIAev lit), « Ajouter » (une feuille de
  ce qu'on a le droit de créer ; le bouton « Ajouter » des tableaux de bord s'efface), BerdIAev (son panneau s'arrête
  au-dessus de la barre ; plus de bulle). Le menu s'ouvre depuis la gauche : le prénom et le profil, les espaces par
  maison (la librairie, YMCA-Press, le centre, en commun) avec ce qui y attend, celui où l'on est déplié sur ses pages ;
  au pied, « Voir le site » et le compte. Pas de barre du bas dans l'éditeur de blocs.
- **Le journal**, la liste et le chemin de fer (20 déc. 2026, Figma « Le journal — la rédaction », J1 et J2 ;
  `journal-liste.php`, `assets/css/journal.css`, `assets/js/journal.js`) : « Articles » remplace la liste de
  WordPress (gardée derrière « Tous les articles parus »). Des onglets par état : les idées (des brouillons marqués
  `er_idee`, qu'on note d'une ligne), en cours, à relire (en attente de relecture), programmés, publiés. La liste, un
  article par groupe de traductions (« FR · RU »), et à côté celui qu'on a choisi : ce qui manque avant de le publier
  (le chapô, le genre, l'image de une et son crédit, la version russe), ses gestes, la relecture ou la traduction par
  BerdIAev. Le chemin de fer : ce qui n'a pas de date, puis quatre semaines ; les jours de parution (option
  `er_journal_jours`, « 2,5 » : le mardi et le vendredi) et ceux où quelque chose est prévu. On y glisse un article :
  un brouillon prend une date prévue (`er_prevu`), un article programmé change de jour. Le « + » d'un jour écrit un
  article prévu ce jour-là. Le crédit d'une photo (`er_credit`) se saisit avec sa légende et s'affiche après elle.
- **Le journal, dans l'éditeur** (J3, puis la proposition E et les marges F1 à F6 ; `journal-editeur.php`,
  `journal-marge.php`, `assets/css/journal-editeur.css`, `assets/js/journal-editeur.js`) : la page qu'on écrit comme
  sur le site, le titre et le texte en Garamond, le texte justifié et coupé, sur 662 px. « Fiche » : le genre, les
  sujets, la signature, le jour prévu ; l'image de une et son crédit ; les livres du catalogue (cherchés par titre ou
  ISBN, gardés dans `er_livres`) et les personnes ; les langues. Quand la page a la place (960 px), la fiche se pose
  à gauche du texte et ne défile pas : le texte (la signature), « Paraîtra » (qui ouvre la marge « Publication »), les
  livres avec leur couverture, les personnes, les sujets ; dans la page, le genre au-dessus du titre, le chapô sous le
  titre, la photo de une avec sa légende et son crédit ; sous le texte, « L'auteur », la présentation de qui
  signe (`er_bio`, *un titre* entre astérisques en italique), que le site montre dans sa section « L'auteur » à la
  place de la fin du texte détachée (les articles de Wix) : on peut reprendre celle d'un autre article à la même
  signature (`er/v1/journal/bio`), ou prendre la fin du texte (après le dernier filet) d'un geste. « Marge », à droite du texte, avec un rail d'onglets :
  **Relecture** (les fautes et les remarques de BerdIAev dans un seul fil, dans l'ordre du texte, avec un
  sous-menu tout, fautes, BerdIAev, style), **Notes** (le mot de qui propose, le renvoi avec ses notes, les versions), **Autour** (les livres du catalogue
  et les personnes que le site liera dans le texte, lus par les mêmes règles que le site, à ajouter à la fiche d'un
  geste ; leur stock ; les rencontres à venir qui s'y rattachent : `er/v1/journal/autour`),
  **Langues**, **Diffusion** (la lettre `er_lettre`, les réseaux `er_reseaux`), **Publication** (l'état, les créneaux
  de parution des trois semaines qui viennent avec ce qui y est déjà prévu, le jour et l'heure `er_prevu`
  `er_heure`, les versions traduites qui paraissent en même temps, la une, ce qui manque ; « Programmer pour… »,
  « Publier maintenant », « Proposer à la relecture » pour qui ne publie pas). En haut, « Enregistrer » remplace
  « Publier » (les boutons de WordPress rebaptisés, celui qui publie effacé tant que l'article n'est pas programmé).
  Dans le texte, un clic sur un mot souligné par la relecture ouvre sa bulle.
- **Relire un article** (J4 ; `journal-relire.php`, marges « Relecture » et « Notes » de
  `assets/js/journal-editeur.js`) : le bénévole qui propose un article à relire y joint un mot (`er_mot`), que voient
  la liste et le relecteur. La marge s'ouvre sur « Notes » quand un relecteur ouvre un article à relire : qui l'a
  proposé et son mot. La relecture par BerdIAev est dans « Relecture », qui signale sans corriger : les faits douteux (vérifiés sur le web, sources à
  l'appui, sur fond ocre dans le texte), les tournures venues de l'anglais (soulignées en bleu, avec une autre façon
  de le dire : « Remplacer » ou « Garder »). Ses remarques restent sur l'article (`er_ia_relecture`). « Renvoyer avec
  mes notes » remet l'article en brouillon, avec un mot (`er_renvoi`), et prévient son auteur par courriel. Les
  notes de l'équipe sur un passage sont celles de WordPress (« Notes »).
- **La relecture des fautes** (20 déc. 2026 ; `relecture.php`, `assets/js/relecture.js`, `assets/css/relecture.css`) :
  dans l'éditeur de blocs, un panneau « Relecture » relit l'orthographe, la grammaire, la typographie et le style,
  souligne les fautes dans le texte (une couleur par genre) et propose ses corrections. Le français est relu par
  Grammalecte 2.3.0 (GPL 3), dans le navigateur, par un worker (`assets/grammalecte/`, construit depuis ses sources :
  voir son `LISEZ-MOI.md` ; `assets/js/grammalecte-travail.js`) : le texte ne sort pas de l'ordinateur. Le russe,
  l'anglais, et le français si Grammalecte ne se charge pas, passent par LanguageTool (route `er/v1/relecture`, par le
  serveur ; la version payante si `ER_LANGUAGETOOL_UTILISATEUR` et `ER_LANGUAGETOOL_CLE` sont définies chez Kinsta).
  Un dictionnaire de la maison, partagé (option `er_dictionnaire`), retient les noms propres et les mots russes.
- **L'habillage** B, « le papier » (`habillage.php`, `assets/css/back-office.css`) : le menu sur le beige, la page en
  cours marquée d'un trait d'encre, l'Inter et l'EB Garamond du thème, les boutons à l'encre, carrés.
- **La page de connexion** de Berdiaev, A « La scène » (`connexion.php`, `assets/css/connexion.css`,
  `assets/js/connexion.js`) : une bande de pervenche, une boîte blanche au milieu (les champs sans libellés à l'œil),
  BerdIAev debout derrière elle (berdiaev-en-pied, dans la médiathèque : la plus récente de ce nom, pour qu'une image
  corrigée remplace l'autre sans qu'on retire celle-ci) ; au-dessus, le nom ; dessous, « fr · ru » et « Aller sur le
  site → ». À l'arrivée, une lueur parcourt le nom et s'attarde en halo sur l'« IA », puis un souffle
  de halo de loin en loin. Un mot de passe faux : une phrase courte sous le champ, qui rougit ; rien ne tremble. En se
  connectant, le halo respire ; puis, là où le navigateur sait faire une transition entre deux pages, la bande devient
  la scène de l'accueil et la boîte sa grande boîte de recherche (`accueil.css` porte la même règle), et BerdIAev fait
  de nouveau son entrée.
- **Le tableau de bord** E, « les cartes » (`tableau.php`, les chiffres dans `tableau-chiffres.php`,
  `assets/css/tableau.css`, `assets/js/tableau.js`) : « Bonjour » et le jour, une phrase sur ce qu'il y a à faire, puis
  une grille de cartes. Les ventes du jour (heure par heure), de la semaine et du mois (avec l'écart sur le mois
  d'avant, à la même date), lues dans les commandes payées et recomptées toutes les dix minutes ; les commandes à
  préparer avec leurs livres et un bouton pour les terminer (« Marquer comme expédiée », ou « retirée » : la commande
  passe à « Terminée » et le client reçoit le courriel de WooCommerce) ; les meilleures ventes du mois ; les commandes
  en attente de paiement ; les épuisés depuis peu ; les fiches à compléter (chaque ligne ouvre la liste des livres
  concernés) ; les recherches sans résultat ; les prochaines rencontres et leurs places réservées ; l'exposition en
  cours ; l'éphéméride d'YMCA-Press (une date relevée dans ses pages, sinon un livre de la maison paru il y a
  cinquante, cent… ans) ; le journal et ses brouillons ; les vidéos ; l'équipe (qui a rejoint le back-office, qui a
  publié ou modifié quoi) ; les pays où partent les livres et leurs langues ; des raccourcis. Chacun voit les cartes de
  son travail, les range (« Ranger les cartes » : avancer, reculer, retirer, ou tirer une carte à sa place) et remet
  celles qu'il a retirées (« Ajouter une carte ») ; l'ordre se garde dans son compte. Il est seul dans le menu :
  les mises à jour de WordPress passent dans les réglages, et l'ancien tableau de bord reste à son adresse
  (`index.php?classique=1`), hors du menu.
- **La fiche d'un livre** C, « comme sur le site » (`fiche-admin.php`) : la page du livre, où l'on clique sur un texte
  pour le changer ; elle remplace le formulaire de WooCommerce pour ouvrir et créer un livre. Le formulaire reste à
  l'administrateur (« Formulaire complet »), et sert pour ajouter une traduction avec Polylang.
- **Ajouter un produit** (21 déc. 2026, Figma « Boutique — ajouter un produit », A, C et D ; `ajout.php`,
  `assets/js/ajout.js`, `assets/css/ajout.css`) : avant la fiche, un pré-module. Tout lien vers l'ajout d'un livre
  ouvre une fenêtre par-dessus la page (A) : on tape un ISBN ou un titre ; ce que la librairie a déjà s'affiche, avec
  « + exemplaires » (le stock monte d'autant) ; puis « Laisser faire BerdIAev » (il fait la fiche, qu'on relit en
  grand) ou « Remplir moi-même » (la fiche, l'ISBN ou le titre et les exemplaires déjà dedans). Dans la recherche de la
  barre (C), un ISBN valable qui n'est pas à la librairie propose de l'ajouter (Entrée : BerdIAev ; Maj Entrée : à la
  main). Au téléphone (D), la fenêtre est plein écran et l'appareil photo lit le code-barres : `BarcodeDetector` là
  où il existe, sinon ZXing (`assets/zxing`, licence Apache 2.0, chargé à la demande : l'iPhone).
- **Les événements** M1, « l'agenda et le mois à côté » (`evenements-liste.php`, `assets/css/evenements.css`) : les
  rencontres à venir en cartes (la date, la forme et le cycle, les intervenants, l'horaire, l'entrée et la jauge des
  places réservées ; modifier, voir sur le site, les inscrits, dupliquer), les brouillons sans date à part (« Fixer la
  date »), les dix dernières rencontres passées par mois ; à droite, le mois en cours et le suivant, les jours de
  rencontre en pervenche, un jour libre qui mène à l'ajout, la date remplie. Une recherche (titre, texte,
  intervenants) et un cycle. La liste de WordPress reste derrière « Toutes les rencontres passées ».
- **Annoncer une rencontre** C2, « pas à pas » (`evenements-annoncer.php`, `assets/js/evenements.js`) : l'essentiel
  (titre, date, heures, lieu, forme, langue), qui (les intervenants en étiquettes, qui anime, le cycle), l'entrée
  (libre, gratuite sur inscription, billetterie : prix et places ; l'état, une fois en ligne), le texte et l'image
  (chapô, texte, image de la médiathèque, livres liés), vérifier et publier ; à droite, ce qui est déjà rempli. Chaque
  pas enregistre : la rencontre est un brouillon dès qu'elle a un titre, et son billet suit. Le même pas à pas modifie
  une rencontre qui vient ; un texte avec des images ou des vidéos, les vidéos d'une rencontre passée et le texte relu
  restent à l'éditeur complet. « Ajouter » de WordPress y mène (l'éditeur reste à `post-new.php?…&classique=1`).
- **L'accueil** E3, « des mots » (`accueil.php`, `assets/css/accueil.css`) : une page à part, très épurée, où l'on
  arrive en se connectant. « Bonjour » et la phrase du jour, une grande recherche (celle de la barre du haut, qui
  s'efface sur cette page), les gestes courants selon les droits (ajouter un livre, préparer les commandes et leur
  nombre, annoncer une rencontre, ajouter une exposition, écrire dans le journal, ajouter une vidéo), en simples mots ;
  en bas, « Le tableau de bord → ». Le tableau de bord suit dans le menu et s'intitule désormais « Tableau de bord ».
- **L'assistant** (19 déc. 2026, `inc/assistant/`, `assets/js/assistant.js`, `assets/css/assistant.css`) : Claude
  (Opus 5.5 par défaut), par l'API d'Anthropic, côté serveur. Trois scènes : à l'accueil, la grande recherche devient
  une boîte où l'on cherche (Entrée) ou demande (« Demander », ⌘ Entrée, ou la première ligne des résultats), avec une
  photo ou un PDF joint, et ce que l'assistant peut prendre en charge d'après les vraies données (les fiches sans
  année, une recherche restée vide, la prochaine rencontre) ; la conversation sur sa page (`admin.php?page=er-assistant`),
  les dernières dans la colonne du menu de l'accueil ; partout ailleurs, le panneau à droite (le bouton en bas à
  droite, ou ⌘ J), qui sait sur quelle page on est et reste ouvert d'une page à l'autre ; l'horloge rouvre les
  conversations. Il lit avec les droits de la personne (la recherche du back-office, les fiches, les fiches
  incomplètes, les commandes, les ventes, les recherches sans résultat, les rencontres, le journal, un contenu), cherche
  et lit sur le web, montre des livres ou des commandes en cartes. Il ne change rien sans un clic : enregistrer un
  brouillon d'article ou de page, terminer une commande, compléter des fiches (année, ISBN, éditeur…, chaque valeur avec
  sa source), créer un livre, ajouter des exemplaires à un livre ou fixer son stock. Pour un livre, il fait la fiche
  entière (après avoir vérifié qu'il n'y est pas : titre, auteurs, éditeur, ISBN…, le prix de l'éditeur s'il a sa
  source, les exemplaires, une présentation dans ses mots, la couverture de l'éditeur) ; sa carte est courte, et
  « Relire la fiche » ouvre la fiche en grand par-dessus la page (D, 21 déc. 2026) : on corrige chaque valeur sur
  place, ses notes sont en marge (ce dont il doute, ce qu'il n'a pas trouvé, d'où viennent les valeurs), et l'on crée
  le livre en brouillon ou, si on coche « Mettre en vente tout de suite », en vente. Il ne supprime rien, ne change le
  prix d'aucun livre en vente et n'écrit à personne. Le serveur avance un pas
  à la fois (`moteur.php`, éprouvé sans réseau par `tests/php/assistant-test.php`) ; les conversations sont des
  contenus privés (`er_conversation`) que seule leur autrice voit. Réglages › L'assistant : la clé (ou
  `ER_ANTHROPIC_CLE` dans wp-config.php, ou `ANTHROPIC_API_KEY` dans l'environnement), le modèle, la réflexion, le
  plafond de dépense du mois (40 $ par défaut), le web ; la dépense du mois et le journal des gestes confirmés.
  Il s'appelle **BerdIAev** (19 déc., piste M3 « L'encre ») : le nom tout en Inter, « IA » à la pervenche ; la
  pervenche pour ce qui est à lui (le lanceur, remplacé au téléphone par son entrée dans la barre du bas, la tête du panneau, la scène de
  l'accueil au téléphone), l'encre pour ce qu'écrit la personne, la couleur de l'espace pour confirmer. Un nombre
  (`data-ia-badge`) dit combien de conversations attendent une réponse : sur le carré de l'accueil dans le rail
  (filtre `er_nav_rail_badge`), sur le lanceur, sur l'horloge du panneau, sur son entrée au téléphone ; une carte
  prévient quand une réponse arrive le panneau fermé. Le personnage vient de la médiathèque, reconnu à son nom de
  fichier (`berdiaev-portrait.png`, `berdiaev-en-pied.png`) : il ne va pas dans ce dépôt public ; sans lui, un picto.
  L'accueil devient sa maison, « la scène » (piste 2, retenue le 19 déc.) : l'espace Accueil passe à la pervenche
  (filtre `er_nav_espaces` : la barre, le carré, la colonne en pervenche pâle) ; en haut, sur la pervenche, le
  bonjour, la boîte et le personnage debout derrière ; dessous, trois colonnes : « Aller vite » (les gestes), « Ce
  qui attend » (les commandes à préparer, les conversations à confirmer, la recherche restée vide, avec de quoi agir)
  et ce que BerdIAev peut prendre en charge, avec « À venir » (les deux prochaines rencontres). Sans clé, l'accueil
  d'avant. Sur ordinateur, « BerdIAev parle » (C, 20 déc.) : il se tient à gauche, le doigt levé vers son bonjour,
  posé à 34 px de la boîte ; à l'arrivée, une fois par session (`sessionStorage`), il sort de derrière la boîte, son
  bonjour vient mot après mot, puis sa phrase, au ralenti (un peu moins de cinq secondes) ; la boîte ne bouge pas, et
  rien ne bouge pour qui a demandé moins d'animations.

## Déployer chez Kinsta

Le site est hébergé chez Kinsta (formule Single 20GB, centre de données de Paris). Chaque poussée sur `main` qui
touche `theme/` ou `plugin/` met le thème et l'extension en ligne par SSH (`.github/workflows/kinsta.yml`), puis vide
le cache. Chaque passage installe et active aussi les extensions dont le site a besoin : WooCommerce, Stripe
(WooCommerce Stripe Payment Gateway) et la nôtre ; une extension à ajouter au site s'ajoute dans le workflow. Polylang
Pro et Polylang for WooCommerce, payants, se téléversent à la main ; le workflow les active s'ils sont là. Le
contenu (pages, livres, réglages) se modifie dans l'administration de WordPress, jamais par ce dépôt.

Pour brancher le dépôt sur Kinsta, une fois :

1. Sur le Mac, créer une clé réservée au déploiement, sans phrase de passe :
   `ssh-keygen -t ed25519 -N "" -C "github-editeurs-reunis" -f ~/.ssh/kinsta-editeurs`
2. MyKinsta → Paramètres de l'utilisateur → Clés SSH : ajouter la clé publique (`pbcopy < ~/.ssh/kinsta-editeurs.pub`).
3. GitHub → le dépôt → Settings → Secrets and variables → Actions :
   - le secret `KINSTA_CLE` : la clé privée (`pbcopy < ~/.ssh/kinsta-editeurs`) ;
   - les variables `KINSTA_HOTE`, `KINSTA_PORT` et `KINSTA_UTILISATEUR` : dans MyKinsta → le site → Infos → Accès
     SFTP/SSH.
4. Actions → « Déployer chez Kinsta » → Run workflow, « installer » coché : active WooCommerce, l'extension et le
   thème, télécharge le français, le russe et l'anglais, ferme le site aux moteurs de recherche et sème le contenu
   de l'ébauche. Sur un site qui a déjà du contenu (plus de vingt livres, ou déjà semé), `semer.php` refuse de tourner :
   il réécrirait les pages, les livres et les réglages.

Tant que les variables ne sont pas posées, le déploiement ne fait rien. La bêta est fermée aux moteurs de recherche
(`blog_public` à 0) : le jour de la mise en ligne, Réglages → Lecture, décocher « Demander aux moteurs de recherche
de ne pas indexer ce site ».

## Vérifier le code

Rien ne part chez Kinsta sans être vérifié : le déploiement attend le contrôle (`.github/workflows/verifier.yml`), et
s'arrête s'il échoue. Le même contrôle se lance sur un poste avec `bash outils/verifier.sh` :

1. la syntaxe de chaque fichier PHP et JavaScript ;
2. les tests PHP (`tests/php`, `php tests/php/lancer.php`), sans WordPress ni rien à installer : les fonctions de
   WordPress dont le code a besoin sont doublées dans `tests/php/amorce.php` ;
3. les outils Python : ruff (`ruff.toml`) et les tests de `tests/python` (pytest) ;
4. PHPCS, avec les règles de sécurité de WordPress et une hygiène de base des fichiers, pas toute la mise en forme
   (`phpcs.xml.dist`) ; sur un poste, après `composer install`.

Un changement de CSS se vérifie à l'œil avec le workflow « Comparer les captures » (`outils/captures.py`) : les pages
de la bêta rendues avec les feuilles de deux révisions, à vingt largeurs d'écran, comparées pixel par pixel. Le rapport
et les images avant | après | différence vont sur une branche `captures-<avant>-<après>`. Une page qui bouge toute
seule (un carrousel, la fiche d'un livre) est signalée par son « bruit », mesuré sur deux images sans changement.

Pour redessiner les pages sur le canevas telles qu'elles sont en ligne, le workflow « Relever les pages »
(`outils/releve.py`) photographie le haut de chaque page à une largeur donnée, en tire le squelette (chaque élément
visible, sa boîte, sa typographie, ses couleurs, son texte) et une copie figée : le HTML de la page avec les styles
calculés écrits sur chaque élément, sans feuille ni script, prête à poser sur une planche. Une tâche par page, en
parallèle ; le tout va dans des artefacts du workflow, gardés un jour, et jamais dans le dépôt, puisque les pages
montrent des photos de la médiathèque.

Une règle : chaque bogue corrigé arrive avec le test qui l'aurait vu ; chaque mauvais nom trouvé dans le catalogue
devient un cas dans `tests/php/roles-test.php`. Une fonction qui rend du HTML ou une adresse déjà échappés se déclare
dans `phpcs.xml.dist` plutôt qu'avec un « phpcs:ignore » à chaque `echo`.

## Travailler à deux

Depuis le 23 nov. 2026, deux conversations de Claude développent le site en même temps, chacune dans son propre
espace de travail : elles ne se voient pas et se retrouvent sur `main`.

- **Le centre culturel** : les rencontres et leur billetterie, le journal, les vidéos et les podcasts, les fiches
  d'auteurs, les sujets et les étiquettes (`inc/evenements.php`, `medias.php`, `sujets.php`, `auteurs.php`,
  `journal.php`, leurs gabarits, `outils/wix/`, la branche `wix-pages`).
- **La boutique** : le catalogue et son import (`outils/catalogue/`, `inc/import.php`, `fiche.php`,
  `couvertures.php`, `catalogue.php`, `liens-livres.php`, `traducteurs-editeurs.php`, la branche `boutique`), le paiement (Stripe, Apple Pay, Google Pay), la livraison, Polylang, puis Algolia
  (`inc/recherche.php` passe alors de son côté : le centre lui signale ce qu'il ajoute à l'index).

Les fichiers communs, que presque chaque changement touche :

- **Toujours** `git pull --rebase` avant de pousser ; des commits petits et fréquents ; jamais de force-push sur
  `main`.
- **Les archives** `apercu/*.zip` ne se fusionnent pas : en cas de conflit, `sh outils/construire.sh` après le
  rebase, puis `git add apercu && git rebase --continue`. Les refaire à chaque changement du thème ou de
  l'extension.
- **Les traductions** : chacun ajoute ses textes dans `outils/traductions.py` (un conflit s'y règle ligne à ligne) ;
  les `.pot`, `.po` et `.l10n.php` ne se fusionnent pas non plus, on relance le script.
- **`style.css`** : chacun écrit dans ses propres sections ; pour le numéro de version, en cas de conflit, le plus
  grand des deux plus un. De même pour la version de l'extension (`er-librairie.php`), où chacun ajoute ses
  `require` sans retirer ceux de l'autre.
- **`functions.php`** et **ce README** : une section par sujet, sans réécrire celles de l'autre.
- **Kinsta** : les passages du workflow « Déployer chez Kinsta » se mettent en file (`concurrency: kinsta`), deux
  poussées rapprochées ne se gênent pas. Un passage à la main se lance par l'API REST de GitHub
  (`gh api -X POST repos/andrerakovitch-byte/editeurs-reunis/actions/workflows/kinsta.yml/dispatches -f ref=main
  -f "inputs[er]=…"`) : `gh workflow run` passe par GraphQL, qui n'est pas ouvert à ces conversations.

La copie locale de WordPress (avec SQLite) n'est pas dans le dépôt : chacune monte la sienne. La bêta, Kinsta et Wix
ne sont pas joignables depuis l'espace de travail de Claude : on y agit par le workflow, et on voit ce que sert le
site dans le rapport qu'il dépose.

## Installer sur l'hébergement définitif

1. Installer WordPress en français, puis WooCommerce ; ajouter le russe et l'anglais (Royaume-Uni) dans Réglages →
   Général, pour que WordPress et WooCommerce téléchargent leurs traductions.
2. Apparence → Thèmes → Ajouter → Téléverser `apercu/editeurs-reunis.zip`, puis l'activer.
3. Extensions → Ajouter → Téléverser `apercu/er-librairie.zip`, puis l'activer.
4. Pour partir du contenu de l'ébauche : téléverser et activer `apercu/er-bascule.zip`, puis
   `wp eval-file wp-content/plugins/er-bascule/donnees/semer.php`.
5. Réglages → Permaliens : « Titre de la publication ».
6. Polylang Pro et Polylang for WooCommerce : comme sur la bêta (« Trois langues », « Mettre Polylang en place »),
   puis `wp er langues installer`.
