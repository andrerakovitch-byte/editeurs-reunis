<?php
/**
 * Title: Essai : Un siècle d'histoire (l'histoire d'YMCA-Press, en article de l'encyclopédie)
 * Slug: editeurs-reunis/essai-histoire
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: L'histoire d'YMCA-Press en dix chapitres, dans le dessin B2 de l'article de l'encyclopédie.
 *
 * Écrit sur la page « Un siècle d'histoire » (/ymca-press/histoire/) à la place de sa maquette (inc/encyclopedie.php),
 * d'après la planche « Ebauche-Histoire » et les retouches d'André (1er déc. 2026) : la tête sans « YMCA-Press »
 * (« 1921 – aujourd'hui »), et plus d'air entre elle et le titre ; chaque chapitre ouvert par son numéro en chiffres
 * romains et ses années dessous, en petites capitales ; les repères sur une seule colonne ; la date en très grand
 * coupée en trois lignes. Le texte est celui de la maquette ; les photos sont celles de la maquette, avec leurs
 * légendes ; les crédits qui manquent restent entre crochets.
 *
 * @package editeurs-reunis
 */

$er_h_em  = static fn( $t ) => '<em>' . $t . '</em>';
// Le numéro du chapitre en chiffres romains, ses années dessous, en petites capitales (la retouche d'André sur VI).
$er_h_num = static fn( $romain, $annees ) => $romain . '<br><span class="er-en-num-annees">' . str_replace( ' – ', '&nbsp;–&nbsp;', $annees ) . '</span>';
$er_h_chapitres = array(
	array( 'I', '1921 – 1925', 'la-naissance', 'La naissance' ),
	array( 'II', '1925 – 1940', 'l-essor', 'L’essor' ),
	array( 'III', '1940 – 1945', 'la-resistance', 'La résistance' ),
	array( 'IV', '1955 – 1970', 'le-renouveau', 'Le renouveau' ),
	array( 'V', '1971 – 1973', 'la-dissidence', 'La dissidence' ),
	array( 'VI', '1973 – 1974', 'l-archipel', 'L’Archipel' ),
	array( 'VII', '1975 – 1991', 'l-association', 'L’association' ),
	array( 'VIII', '1991 – 1995', 'le-retour-en-russie', 'Le retour en Russie' ),
	array( 'IX', 'depuis 1995', 'l-avenir', 'L’avenir' ),
	array( 'X', 'aujourd’hui', 'l-heritage', 'L’héritage' ),
);
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème ; les morceaux échappent ce qui vient d'ailleurs.
?>
<!-- wp:group {"className":"er-en-tete er-en-tete-aere er-en-tete-ample","layout":{"type":"default"}} -->
<div class="wp-block-group er-en-tete er-en-tete-aere er-en-tete-ample">
<?php echo er_en_p( '1921&nbsp;–&nbsp;aujourd’hui', 'er-en-sur' ); ?>
<!-- wp:heading {"level":1,"className":"er-en-titre"} -->
<h1 class="wp-block-heading er-en-titre">Un siècle d’histoire</h1>
<!-- /wp:heading -->
<?php
echo er_en_p( '<span lang="ru">ИМКА-Пресс</span>', 'er-en-ru' );
echo er_en_p( 'Un siècle d’édition russe, de Prague à Paris,<br class="er-en-br"> puis de Paris à Moscou. <span class="er-en-chapo-suite">La philosophie de l’émigration, les écrivains interdits en URSS, ' . $er_h_em( 'L’Archipel du Goulag' ) . '&nbsp;: l’histoire d’une maison<br class="er-en-br"> qui a publié ce que la Russie<br class="er-en-br"> ne pouvait pas lire.</span>', 'er-en-chapo' );
?>
</div>
<!-- /wp:group -->

<!-- wp:list {"className":"er-en-sommaire er-en-sommaire-romain"} -->
<ul class="wp-block-list er-en-sommaire er-en-sommaire-romain">
<?php
foreach ( $er_h_chapitres as $er_h_c ) {
	echo '<!-- wp:list-item --><li><a href="#' . esc_attr( $er_h_c[2] ) . '">' . $er_h_c[3] . ' <span class="er-en-sommaire-dates">' . str_replace( ' – ', '&nbsp;–&nbsp;', $er_h_c[1] ) . '</span></a></li><!-- /wp:list-item -->' . "\n";
}
?>
</ul>
<!-- /wp:list -->

<?php
// I. La naissance.
echo er_en_partie(
	$er_h_num( 'I', '1921 – 1925' ),
	'la-naissance',
	'La naissance',
	array(
		'Après la révolution, une partie de la Russie pense et écrit en exil. Il lui faut des livres&nbsp;: les éditions YMCA-Press naissent pour les publier.',
		'Des centaines de milliers de Russes ont quitté leur pays après 1917. Parmi eux, des philosophes et des théologiens expulsés de Russie soviétique en 1922, sur ordre de Lénine. Ils arrivent à Berlin, à Prague, à Paris, avec ce qu’ils ont écrit et ce qu’ils veulent encore écrire.',
		'Les éditions voient le jour à Prague en 1921, avec le soutien de l’YMCA, l’Union chrétienne de jeunes gens, que dirige l’Américain John Mott, futur prix Nobel de la paix. En 1925, elles s’installent à Paris, boulevard du Montparnasse.',
		'Nicolas Berdiaev les dirige, avec Paul Anderson et Boris Vycheslavtsev. La même année, il lance la revue ' . $er_h_em( 'Put’' ) . ' (' . $er_h_em( 'La Voie' ) . '), qui paraîtra jusqu’en 1940.',
		'Autour de lui, la maison donne une voix à la pensée religieuse et philosophique de l’exil. Le père Serge Boulgakov, économiste devenu théologien, y publie ses livres de théologie&nbsp;; Simon Frank et Nicolas Lossky, philosophes chassés de Russie en 1922, y poursuivent leur œuvre.',
		'Vassili Zenkovsky, historien de la philosophie russe, Constantin Motchoulski, critique, Georges Fedotov, historien, Ivan Iline, Lev Karsavine, Nicolas Arseniev&nbsp;: toute une génération y publie.',
	)
);
echo er_en_reperes(
	array(
		'1917' => 'La révolution&nbsp;; l’exil commence.',
		'1921' => 'À Prague, les éditions naissent avec l’YMCA.',
		'1922' => 'Des philosophes et des théologiens sont expulsés de Russie soviétique.',
		'1925' => 'Les éditions s’installent à Paris&nbsp;; Berdiaev lance la revue ' . $er_h_em( 'Put’' ) . '.',
		'1940' => 'Dernier numéro de ' . $er_h_em( 'Put’' ) . '.',
	)
);
echo er_en_photo( 'photo-congres.jpg', 'Congrès de l’Action chrétienne des étudiants russes, à la fin des années 1920&nbsp;: Berdiaev au centre. [Crédit]', 'colonne', 'Un congrès d’étudiants russes, à la fin des années 1920' );
echo "<!-- wp:shortcode -->\n[er_en_rangee titre=\"Les penseurs de l’exil\" auteurs=\"Berdiaev|Serge Boulgakov/Sergueï Boulgakov|Simon Frank/Semion Frank|Lossky\"]\n<!-- /wp:shortcode -->\n\n";

// II. L'essor.
echo er_en_partie(
	$er_h_num( 'II', '1925 – 1940' ),
	'l-essor',
	'L’essor',
	array(
		'En quinze ans, deux cent cinquante titres&nbsp;: la philosophie, la littérature de l’exil, et tout ce dont une communauté sans pays a besoin.',
		'La maison publie aussi des manuels scolaires, des ouvrages techniques et des livres pour enfants. Mstislav Dobujinski et Dmitri Steletski dessinent des couvertures.',
		'Aux philosophes s’ajoutent les écrivains de l’émigration. Ivan Bounine, installé en France, recevra en 1933 le prix Nobel de littérature&nbsp;; avec lui, Boris Zaïtsev, Alexeï Remizov, Vladislav Khodassevitch, Nina Berberova, Marc Aldanov, Dmitri Merejkovski, Mikhaïl Ossorguine.',
		'Les enfants de l’exil ont besoin de livres aussi&nbsp;: en 1932, la maison publie ' . $er_h_em( 'Baba-Yaga' ) . ' de Teffi, illustré par Nathalie Parrain.',
		'Autour des éditions vit tout un monde&nbsp;: l’Action chrétienne des étudiants russes et ses congrès, les paroisses, et le foyer de la rue de Lourmel, où mère Marie Skobtsova accueille les plus pauvres.',
	)
);
echo er_en_reperes(
	array(
		'1932' => $er_h_em( 'Baba-Yaga' ) . ' de Teffi, illustré par Nathalie Parrain.',
		'1933' => 'Bounine reçoit le prix Nobel de littérature.',
		'1940' => 'La guerre interrompt les éditions.',
	)
);
echo er_en_photo( 'photo-lourmel.jpg', 'Sainte Marie de Paris, deuxième à gauche, au foyer de la rue de Lourmel. [Crédit]', 'large', 'Mère Marie Skobtsova et d’autres personnes au foyer de la rue de Lourmel' );
echo "<!-- wp:shortcode -->\n[er_en_rangee titre=\"Les écrivains de l’exil\" auteurs=\"Bounine|Teffi|Zaïtsev|Berberova|Khodassevitch\"]\n<!-- /wp:shortcode -->\n\n";

// III. La résistance.
echo er_en_partie(
	$er_h_num( 'III', '1940 – 1945' ),
	'la-resistance',
	'La résistance',
	array(
		'Sous l’Occupation, les éditions se taisent. Des proches de la maison entrent en résistance&nbsp;; plusieurs le paient de leur vie.',
		'En France, YMCA-Press cesse de publier. L’YMCA américaine, elle, imprime des classiques russes pour les prisonniers de guerre, et le fera jusque dans les années 1950.',
		'Boris Vildé, émigré russe, linguiste au musée de l’Homme, y fonde avec Anatole Lewitsky l’un des premiers réseaux de la Résistance. Arrêtés, ils sont fusillés au mont Valérien en février 1942.',
		'Rue de Lourmel, mère Marie Skobtsova et le père Dimitri Klepinine cachent des Juifs et leur procurent de faux papiers&nbsp;; mère Marie sauve trois enfants de la rafle du Vél’ d’Hiv.',
		'Arrêtée en février 1943 avec son fils Youri, elle meurt à Ravensbrück le 31 mars 1945. Reconnue Juste parmi les nations, elle est canonisée en 2004.',
	)
);
echo er_en_photo( 'photo-goutko.jpg', 'Gravure de Jacques Goutko, faite au stalag de Compiègne en 1942, retrouvée par Alexandre Eltchaninoff.', 'colonne', 'Une gravure de Jacques Goutko, 1942' );
echo er_en_reperes(
	array(
		'Février 1942'  => 'Vildé et Lewitsky fusillés.',
		'Juillet 1942'  => 'La rafle du Vél’ d’Hiv.',
		'Février 1943'  => 'Arrestations rue de Lourmel.',
		'31 mars 1945'  => 'Mère Marie meurt à Ravensbrück.',
		'2004'          => 'Elle est canonisée.',
	)
);

// IV. Le renouveau.
echo er_en_partie(
	$er_h_num( 'IV', '1955 – 1970' ),
	'le-renouveau',
	'Le renouveau',
	array(
		'Après Staline, les manuscrits interdits passent la frontière. Paris les publie&nbsp;: c’est le ' . $er_h_em( 'tamizdat' ) . ', l’édition «&nbsp;' . $er_h_em( 'là-bas' ) . '&nbsp;».',
		'Les éditions publient ce que l’URSS interdit&nbsp;: Anna Akhmatova, Varlam Chalamov, Nadejda Mandelstam, Iouri Dombrovski, Lydia Tchoukovskaïa, et le ' . $er_h_em( 'Tchevengour' ) . ' d’Andreï Platonov.',
		'En 1967 paraît ' . $er_h_em( 'Le Maître et Marguerite' ) . ' de Mikhaïl Boulgakov&nbsp;; en 1969, son ' . $er_h_em( 'Cœur de chien' ) . ', sous une couverture de Youri Annenkov. Les livres repartent vers l’URSS en cachette, dans les valises des voyageurs&nbsp;: lus, recopiés, passés de main en main.',
	)
);
echo er_en_reperes(
	array(
		'1967' => $er_h_em( 'Le Maître et Marguerite' ) . '.',
		'1969' => $er_h_em( 'Cœur de chien' ) . ', couverture de Youri Annenkov.',
	)
);
echo er_en_photo( 'photo-akhmatova.jpg', 'Anna Akhmatova par Natan Altman, 1914.', 'large', 'Le portrait d’Anna Akhmatova par Natan Altman' );
echo "<!-- wp:shortcode -->\n[er_en_rangee titre=\"Le tamizdat\" auteurs=\"Akhmatova|Chalamov|Platonov|Nadejda Mandelstam|Tchoukovska\"]\n<!-- /wp:shortcode -->\n\n";

// V. La dissidence.
echo er_en_partie(
	$er_h_num( 'V', '1971 – 1973' ),
	'la-dissidence',
	'La dissidence',
	array(
		'Soljenitsyne choisit YMCA-Press. Pendant deux ans, un livre se prépare en secret à Paris.',
		'En 1971, Alexandre Soljenitsyne confie aux éditions ' . $er_h_em( 'Août 14' ) . ', le premier nœud de ' . $er_h_em( 'La Roue rouge' ) . '. Le manuscrit a quitté l’URSS grâce à Assia Dourova, employée de l’ambassade de France à Moscou.',
		'Content du travail, il leur confie ' . $er_h_em( 'L’Archipel du Goulag' ) . ', son enquête sur le système des camps soviétiques. À Paris, Léonide Lifar compose le livre en secret, à l’imprimerie Béresniak&nbsp;; Nikita Struve et Marie Eltchaninoff relisent les épreuves. Au Seuil, Claude Durand prépare la traduction française.',
	)
);
echo er_en_photo( 'photo-imprimerie.jpg', 'Soljenitsyne, Nikita Struve, Léonide Lifar et Serge Béresniak. Photo Hélène Lifar.', 'large', 'Alexandre Soljenitsyne et trois hommes autour d’une presse, à l’imprimerie Béresniak' );
echo er_en_reperes(
	array(
		'1971'         => $er_h_em( 'Août 14' ) . '.',
		'1973'         => $er_h_em( 'L’Archipel' ) . ' est composé en secret.',
		'28 déc. 1973' => 'Il paraît.',
	)
);

// VI. L'Archipel : la date, en grand, puis le chapitre.
echo er_en_date( '1973 – 1974', '28 décembre 1973', $er_h_em( 'L’Archipel du Goulag' ) . ' paraît en russe,<br class="er-en-br"> rue de la Montagne-Sainte-Geneviève.<br class="er-en-br"> <span>La file d’attente descend jusqu’à la place Maubert.</span>' );
echo er_en_partie(
	$er_h_num( 'VI', '1973 – 1974' ),
	'l-archipel',
	'L’Archipel',
	array(
		'Le 12 février 1974, Soljenitsyne est arrêté à Moscou&nbsp;; le lendemain, il est expulsé d’URSS. Accueilli par la Suisse, il s’installe à Zurich, où il écrit les chapitres de ' . $er_h_em( 'La Roue rouge' ) . ' consacrés à Lénine.',
		'La traduction française paraît au Seuil la même année.',
	)
);
echo er_en_reperes(
	array(
		'28 déc. 1973' => 'Parution, à Paris.',
		'12 fév. 1974' => 'Arrestation à Moscou.',
		'13 fév. 1974' => 'Expulsion d’URSS.',
		'1974'         => 'Zurich&nbsp;; la traduction au Seuil.',
	)
);
echo er_en_photo( 'photo-zurich.jpg', 'Retrouvailles à Zurich avec Nikita Struve. [Crédit]', 'petite', 'Alexandre Soljenitsyne et Nikita Struve, à Zurich' );
echo "<!-- wp:shortcode -->\n[er_en_livre id=\"1306\"]\n<!-- /wp:shortcode -->\n\n";

// VII. L'association.
echo er_en_partie(
	$er_h_num( 'VII', '1975 – 1991' ),
	'l-association',
	'L’association',
	array(
		'De l’autre côté de l’Atlantique, Soljenitsyne continue d’écrire, et de publier avec Paris.',
		'En 1976, Soljenitsyne s’installe à Cavendish, dans le Vermont, aux États-Unis&nbsp;; il y vivra dix-huit ans. Il travaille de près avec YMCA-Press, où paraissent ses œuvres complètes en russe.',
		'Il y dirige aussi deux collections, qui rassemblent ce que l’histoire officielle soviétique taisait&nbsp;: des recherches inédites, et les souvenirs de ceux qui ont vécu la révolution.',
	)
);

// VIII. Le retour en Russie.
echo er_en_partie(
	$er_h_num( 'VIII', '1991 – 1995' ),
	'le-retour-en-russie',
	'Le retour en Russie',
	array(
		'Le rideau de fer tombe&nbsp;: les livres de l’émigration peuvent enfin rentrer.',
		'Les éditions publient moins et rendent à la Russie le patrimoine de l’émigration. En 1990, une première exposition s’ouvre à Moscou, à la Bibliothèque de littérature étrangère, puis à Kiev et à Saint-Pétersbourg.',
		'Pendant dix ans, avec l’aide de l’ambassade de France, une centaine de villes reçoivent la collection complète des éditions, avec des conférences et des rencontres. En 1994, Soljenitsyne rentre en Russie.',
	)
);
echo er_en_reperes(
	array(
		'1990' => 'Première exposition, à Moscou.',
		'1994' => 'Soljenitsyne rentre en Russie.',
	)
);

// IX. L'avenir.
echo er_en_partie(
	$er_h_num( 'IX', 'depuis 1995' ),
	'l-avenir',
	'L’avenir',
	array(
		'À Moscou, une maison garde la mémoire de l’émigration.',
		'En Russie, les éditions Russkij Put’, fondées en 1991 avec Victor Moskvine, prennent le relais.',
		'En 1995 naît, dans le quartier de la Taganka, la Maison de l’émigration russe&nbsp;: une bibliothèque, des archives, des conférences et des expositions. En mai 2019, elle ouvre un musée de l’émigration russe, avec des objets personnels et des archives.',
	)
);
echo er_en_photo( 'photo-inauguration.jpg', 'Inauguration de la Maison de l’émigration russe, avec Alexandre et Natalia Soljenitsyne et Nikita Struve. [Crédit]', 'large', 'L’inauguration de la Maison de l’émigration russe, à Moscou' );

// X. L'héritage.
echo er_en_partie(
	$er_h_num( 'X', 'aujourd’hui' ),
	'l-heritage',
	'L’héritage',
	array(
		'À Paris, la maison reste un pont entre la culture russe et la culture française, dans l’esprit de l’émigration.',
		'Sa librairie du Quartier latin, rue de la Montagne-Sainte-Geneviève depuis le début des années 1960, vend des livres neufs et d’occasion, en russe et en français&nbsp;: littérature, histoire, philosophie, théologie orthodoxe, manuels et dictionnaires.',
		'La maison réunit aujourd’hui trois branches&nbsp;: la librairie des Éditeurs réunis, la maison d’édition YMCA-Press et le Centre culturel Alexandre Soljenitsyne, qui organise des rencontres et des expositions, et publie des podcasts et des vidéos.',
	)
);
echo er_en_photo( 'photo-librairie.jpg', 'La librairie, rue de la Montagne-Sainte-Geneviève.', 'colonne', 'La vitrine de la librairie, rue de la Montagne-Sainte-Geneviève' );
?>
<!-- wp:html -->
<section class="er-pb2-loin er-en-loin"><p class="er-pb2-fin-sur">Pour aller plus loin</p><p class="er-pb2-loin-liens"><a href="<?php echo esc_url( home_url( '/ymca-press/' ) ); ?>">La maison d’édition</a><span class="er-pb2-loin-point" aria-hidden="true"> · </span><a href="<?php echo esc_url( home_url( '/ymca-press/catalogue/' ) ); ?>">Le catalogue</a><span class="er-pb2-loin-point" aria-hidden="true"> · </span><a href="<?php echo esc_url( home_url( '/ymca-press/amis-ymca-press/' ) ); ?>">Les Amis d’YMCA-Press</a></p></section>
<!-- /wp:html -->
<?php
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
