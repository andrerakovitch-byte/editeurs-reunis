<?php
/**
 * Title: Essai : l'encyclopédie (son accueil, en article de l'encyclopédie)
 * Slug: editeurs-reunis/essai-encyclopedie
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: L'accueil de l'encyclopédie, dans le dessin B2 : les douze chapitres, l'article du jour, les portails, les notions, l'index, une bibliographie.
 *
 * Écrit sur la page « L'encyclopédie » (/librairie/encyclopedie/) à la place de sa maquette (inc/encyclopedie.php),
 * d'après la planche « Ebauche-Encyclopedie » et les retouches d'André (1er déc. 2026) : « L'encyclopédie » en
 * surtitre, « Petite histoire de la littérature russe » en titre, plus d'air entre eux ; plus de petit titre au-dessus
 * des chapitres ni de note dessous ; plus d'air dans l'article du jour. Les textes sont ceux de la maquette ; les
 * chapitres qui ne sont pas encore écrits restent en gris, sans lien ; seules les portes qui mènent quelque part ont
 * un lien.
 *
 * @package editeurs-reunis
 */

// L'adresse d'un rayon de la librairie, s'il existe ici ; '' sinon.
$er_e_rayon = static function ( $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	$l = $t ? get_term_link( $t ) : '';
	return is_string( $l ) ? $l : '';
};
// La page d'un auteur, d'après « Nom, Prénom » ; '' si on ne la trouve pas.
$er_e_auteur = static function ( $nom ) {
	$parts = array_map( 'trim', explode( ',', $nom, 2 ) );
	$t     = get_term_by( 'name', isset( $parts[1] ) ? $parts[1] . ' ' . $parts[0] : $parts[0], 'auteur' );
	$l     = $t ? get_term_link( $t ) : '';
	return is_string( $l ) ? $l : '';
};
$er_e_lien  = static fn( $texte, $url ) => '' !== $url ? '<a href="' . esc_url( $url ) . '">' . $texte . '</a>' : $texte;
$er_e_age   = $er_e_rayon( 'age-d-argent' );
$er_e_age   = '' !== $er_e_age ? $er_e_age : home_url( '/librairie/encyclopedie/age-d-argent/' );
$er_e_chapitres = array( 'La Rus’ ancienne', 'Le XVIII<sup>e</sup> siècle', 'L’Âge d’or', 'Le grand roman', 'La fin du siècle', 'L’Âge d’argent', 'La révolution', 'L’émigration', 'Le stalinisme', 'Le Dégel', 'La perestroïka', 'Aujourd’hui' );
$er_e_portails  = array(
	array( 'Серебряный век', 'L’Âge d’argent', '1890 – 1921', $er_e_age ),
	array( 'Эмиграция', 'L’émigration russe', 'Berlin, Prague, Paris', '' ),
	array( 'ГУЛАГ', 'Le Goulag', 'Les camps et leurs témoins', '' ),
	array( 'Вера', 'La pensée religieuse', 'Berdiaev, Boulgakov, Florensky', $er_e_rayon( 'pensee-et-religion' ) ),
	array( 'Советская', 'La littérature soviétique', 'Officielle et interdite', '' ),
	array( 'Сегодня', 'Les contemporains', 'Depuis 1991', '' ),
	array( 'Кино', 'Le cinéma russe', 'Films, scénarios, essais', '' ),
	array( 'Азбука', 'Apprendre le russe', 'Manuels, dictionnaires', $er_e_rayon( 'apprendre-le-russe' ) ),
);
$er_e_saviez = array(
	'… que <em>Le Docteur Jivago</em> de Pasternak a paru pour la première fois en italien, à Milan, en 1957, avant toute édition en russe&nbsp;?',
	'… que <em>Tchevengour</em>, écrit par Platonov à la fin des années 1920, n’a paru en entier en URSS qu’en 1988&nbsp;?',
	'… que <em>L’Archipel du Goulag</em> a paru d’abord en russe, à Paris, chez YMCA-Press, le 28 décembre 1973&nbsp;?',
	'… que les <em>Notes d’un médecin</em> de Veressaïev, sur les débuts d’un jeune médecin, firent scandale à leur parution, en 1901&nbsp;?',
);
$er_e_decembre = array(
	'11 décembre 1918' => 'Naissance d’Alexandre Soljenitsyne, à Kislovodsk.',
	'25 décembre 1991' => 'Mikhaïl Gorbatchev démissionne&nbsp;: l’URSS a vécu.',
	'26 décembre 1825' => 'L’insurrection des décembristes, à Saint-Pétersbourg (le 14 dans le calendrier julien).',
	'27 décembre 1938' => 'Mort d’Ossip Mandelstam, dans un camp de transit près de Vladivostok.',
	'28 décembre 1925' => 'Mort de Sergueï Essénine, à Léningrad.',
	'28 décembre 1973' => '<em>L’Archipel du Goulag</em> paraît à Paris, chez YMCA-Press.',
);
$er_e_notions = array(
	array( 'Samizdat', 'самиздат', '«&nbsp;Auto-édition&nbsp;»&nbsp;: en URSS, les textes interdits recopiés à la main ou à la machine et passés de main en main.' ),
	array( 'Tamizdat', 'тамиздат', '«&nbsp;Édité là-bas&nbsp;»&nbsp;: les textes interdits publiés à l’étranger, puis rapportés en cachette en URSS.' ),
	array( 'Acméisme', 'акмеизм', 'Courant poétique né vers 1912 autour de Goumilev, Akhmatova et Mandelstam&nbsp;: contre le flou symboliste, le mot exact.' ),
);
$er_e_index = array( 'Akhmatova, Anna' => '1889 – 1966', 'Aldanov, Marc' => '1886 – 1957', 'Andréïev, Léonid' => '1871 – 1919', 'Berdiaev, Nicolas' => '1874 – 1948', 'Blok, Alexandre' => '1880 – 1921', 'Boulgakov, Mikhaïl' => '1891 – 1940', 'Boulgakov, Serge' => '1871 – 1944', 'Bounine, Ivan' => '1870 – 1953' );
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème ; les adresses sont échappées par $er_e_lien.
?>
<!-- wp:group {"className":"er-en-tete er-en-tete-aere","layout":{"type":"default"}} -->
<div class="wp-block-group er-en-tete er-en-tete-aere">
<?php echo er_en_p( 'L’encyclopédie', 'er-en-sur' ); ?>
<!-- wp:heading {"level":1,"className":"er-en-titre er-en-titre-moyen"} -->
<h1 class="wp-block-heading er-en-titre er-en-titre-moyen">Petite histoire <br>de la littérature russe</h1>
<!-- /wp:heading -->
<?php
echo er_en_p( '<span lang="ru">Библиотека</span>', 'er-en-ru' );
echo er_en_p( 'Des auteurs, des époques, des notions, <span class="er-en-chapo-suite">et pour chacun les livres qu’on trouve ici, en français et en russe, neufs et d’occasion.</span>', 'er-en-chapo' );
?>
</div>
<!-- /wp:group -->

<!-- wp:html -->
<ul class="er-en-sommaire er-en-sommaire-chapitres">
<?php
foreach ( $er_e_chapitres as $er_e_c ) {
	echo 'L’Âge d’argent' === $er_e_c ? '<li><a href="' . esc_url( $er_e_age ) . '">' . $er_e_c . '</a></li>' : '<li class="est-a-venir">' . $er_e_c . '</li>';
}
?>
</ul>
<!-- /wp:html -->

<!-- wp:html -->
<section class="er-en-une"><p class="er-en-une-sur">L’article du jour</p><p class="er-en-une-titre"><?php echo $er_e_lien( 'L’Âge d’argent', $er_e_age ); ?></p><p class="er-en-une-ru" lang="ru">Серебряный век</p>
<p class="er-en-une-texte">On appelle Âge d’argent la période de la poésie russe qui va des années 1890 à 1921, par opposition à l’«&nbsp;Âge d’or&nbsp;» de Pouchkine. <span>Trois courants s’y succèdent et s’y opposent.</span></p>
<p class="er-en-une-lien"><a href="<?php echo esc_url( $er_e_age ); ?>">Lire le chapitre&nbsp;→</a></p></section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="er-en-portails alignfull"><p class="er-en-bande-titre">Entrer par une époque, un thème</p><div class="er-en-portails-grille">
<?php
foreach ( $er_e_portails as list( $er_e_ru, $er_e_fr, $er_e_sous, $er_e_url ) ) {
	echo '<div class="er-en-portail"><p class="er-en-portail-nom">' . $er_e_lien( $er_e_fr, $er_e_url ) . '</p><p class="er-en-portail-ru" lang="ru">' . $er_e_ru . '</p><p class="er-en-portail-sous">' . $er_e_sous . '</p></div>';
}
?>
</div></section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="er-en-deux"><div class="er-en-saviez"><p class="er-en-petit-titre">Le saviez-vous&nbsp;?</p>
<?php
foreach ( $er_e_saviez as $er_e_s ) {
	echo '<p class="er-en-saviez-ligne">' . $er_e_s . '</p>';
}
?>
</div><div class="er-en-mois"><p class="er-en-petit-titre">En décembre</p>
<?php
foreach ( $er_e_decembre as $er_e_d => $er_e_x ) {
	echo '<div class="er-en-mois-ligne"><span class="er-en-mois-date">' . $er_e_d . '</span><span>' . $er_e_x . '</span></div>';
}
?>
</div></section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="er-en-notions"><p class="er-en-petit-titre">Notions</p>
<?php
foreach ( $er_e_notions as list( $er_e_n, $er_e_r, $er_e_t ) ) {
	echo '<div class="er-en-notions-item"><p class="er-en-notion-titre">' . $er_e_n . ' <span lang="ru">' . $er_e_r . '</span></p><p class="er-en-notion-texte">' . $er_e_t . '</p></div>';
}
?>
</section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="er-en-index"><h2 class="er-en-index-titre">Les auteurs, de A à Z</h2><p class="er-en-index-lettres">
<?php
foreach ( str_split( 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' ) as $er_e_l ) {
	echo '<span' . ( in_array( $er_e_l, array( 'A', 'B' ), true ) ? ' class="est-pleine"' : '' ) . '>' . $er_e_l . '</span> ';
}
?>
</p><div class="er-en-index-noms">
<?php
foreach ( $er_e_index as $er_e_n => $er_e_d ) {
	echo '<p>' . $er_e_lien( $er_e_n, $er_e_auteur( $er_e_n ) ) . ' <span>' . str_replace( ' – ', '&nbsp;–&nbsp;', $er_e_d ) . '</span></p>';
}
?>
</div><p class="er-en-index-note">Un extrait&nbsp;: l’index complet compte [180] auteurs.</p></section>
<!-- /wp:html -->

<!-- wp:html -->
<section class="er-en-biblio"><p class="er-en-petit-titre">Bibliographie raisonnée</p><p class="er-en-biblio-titre">Lire le Goulag</p>
<p class="er-en-biblio-chapo">Une liste établie et commentée par la librairie, comme dans un manuel&nbsp;: par où commencer, puis les témoignages, puis les études. Chaque référence dit si le livre est ici.</p>
<div class="er-en-biblio-ligne"><span class="er-en-biblio-num">1</span><div><p>Soljenitsyne, Alexandre, et Nivat, Georges (dir.), <em>L’Archipel du Goulag, cinquante ans après. Morceaux choisis, 1973-2023</em>, Paris, Fayard, [2023].</p><p class="er-en-biblio-note">Une anthologie commentée&nbsp;: la meilleure entrée dans un livre de près de deux mille pages.</p></div><span class="er-en-biblio-etat">Disponible</span></div>
<div class="er-en-biblio-ligne"><span class="er-en-biblio-num">2</span><div><p><em>Voix et visages du Goulag</em>, [éditeur, année].</p><p class="er-en-biblio-note">[Une ligne&nbsp;: ce que le livre apporte.]</p></div><span class="er-en-biblio-etat">Disponible</span></div>
<div class="er-en-biblio-ligne"><span class="er-en-biblio-num">3</span><div><p>Chalamov, Varlam, <em>Récits de la Kolyma</em>, [éditeur, année].</p><p class="er-en-biblio-note">Le témoignage le plus dur, en récits brefs&nbsp;: l’autre grand livre des camps.</p></div><span class="er-en-biblio-etat">Sur commande</span></div>
</section>
<!-- /wp:html -->
<?php
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
