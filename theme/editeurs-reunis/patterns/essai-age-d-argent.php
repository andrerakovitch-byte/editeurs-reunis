<?php
/**
 * Title: Essai : L'Âge d'argent (l'article de l'encyclopédie, dessin B2)
 * Slug: editeurs-reunis/essai-age-d-argent
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: Le chapitre 6 de l'histoire de la littérature russe, dans le dessin B2 de l'article de l'encyclopédie.
 *
 * Écrit sur la page « L'Âge d'argent » de l'encyclopédie à la place de sa maquette (inc/encyclopedie.php). Le texte est
 * celui de la maquette ; l'auteur du chapitre, sa relecture et sa date restent entre crochets.
 *
 * @package editeurs-reunis
 */

$er_en_em = static fn( $t ) => '<em>' . $t . '</em>';
?>
<!-- wp:group {"className":"er-en-tete","layout":{"type":"default"}} -->
<div class="wp-block-group er-en-tete">
<?php
echo er_en_p( 'Chapitre six · 1890&nbsp;–&nbsp;1921', 'er-en-sur' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- écrit dans le thème.
?>
<!-- wp:heading {"level":1,"className":"er-en-titre"} -->
<h1 class="wp-block-heading er-en-titre">L’Âge d’argent</h1>
<!-- /wp:heading -->
<?php
echo er_en_p( '<span lang="ru">Серебряный век</span>', 'er-en-ru' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo er_en_p( 'Entre les années 1890 et 1921, la poésie russe connaît une floraison sans équivalent depuis Pouchkine. <span class="er-en-chapo-suite">Trois écoles se succèdent et se querellent, Saint-Pétersbourg et Moscou vivent au rythme des revues, des cabarets et des salons, jusqu’à ce que la révolution disperse ce monde.</span>', 'er-en-chapo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
echo er_en_p( 'Par [l’auteur du chapitre] · relu par [—] · mis à jour le [date] · [25]&nbsp;minutes de lecture', 'er-en-sig' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>
</div>
<!-- /wp:group -->

<!-- wp:list {"className":"er-en-sommaire"} -->
<ul class="wp-block-list er-en-sommaire"><!-- wp:list-item -->
<li><a href="#un-age-nomme-apres-coup">Un âge nommé après coup</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#le-symbolisme">Le symbolisme</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#l-acmeisme">L’acméisme</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#le-futurisme">Le futurisme</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#hors-des-ecoles">Hors des écoles</a></li>
<!-- /wp:list-item -->
<!-- wp:list-item -->
<li><a href="#la-fin-d-un-monde">La fin d’un monde</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<?php
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- tout est écrit dans le thème.
echo er_en_partie(
	1,
	'un-age-nomme-apres-coup',
	'Un âge nommé après coup',
	array(
		'L’expression n’est pas de l’époque. Elle s’impose plus tard, dans l’émigration, pour nommer ce qui s’est perdu&nbsp;: après l’«&nbsp;Âge d’or&nbsp;» de Pouchkine et de Lermontov, un second âge, plus bref et plus inquiet, qui court des années 1890 à 1921<sup>1</sup>. Ses limites se discutent&nbsp;: certains y font entrer la prose, le théâtre et la peinture, d’autres la réservent à la poésie.',
		'Ce qui frappe, c’est la densité. En trente ans, la Russie voit naître trois écoles poétiques, des dizaines de revues et de maisons d’édition, des cercles où se croisent poètes, philosophes, peintres et musiciens. Au même moment, le groupe du Monde de l’art, autour de Diaghilev, de Benois et de Dobujinski, renouvelle le livre illustré et le décor de théâtre.',
	)
);
echo er_en_notion( 'Autour', 'Le Monde de l’art', 'Мир искусства', 'La revue et le groupe fondés en 1898 par Serge Diaghilev et Alexandre Benois&nbsp;: la peinture, le livre, la scène, et plus tard les Ballets russes.' );
echo er_en_bande(
	'Les symbolistes',
	array(
		array( 'М', 'Dmitri Merejkovski', '1865 – 1941', 'Romancier et essayiste, l’un des pères du symbolisme&nbsp;; il finira sa vie à Paris.', 'symbolisme' ),
		array( 'Б', 'Alexandre Blok', '1880 – 1921', 'Le plus grand poète du symbolisme russe, de la Belle Dame aux <em>Douze</em>.', 'symbolisme' ),
		array( 'Б', 'Andreï Biély', '1880 – 1934', 'Poète et romancier symboliste, l’auteur de <em>Pétersbourg</em>.', 'symbolisme' ),
	)
);
echo er_en_partie(
	2,
	'le-symbolisme',
	'Le symbolisme&nbsp;: le monde comme signe',
	array(
		'Tout commence par une conférence. En 1892, Dmitri Merejkovski dénonce le déclin de la littérature russe et appelle à un art nouveau, mystique et symbolique&nbsp;; le texte paraît l’année suivante<sup>2</sup>. Avec Zinaïda Hippius, Valéri Brioussov, Constantin Balmont et Fiodor Sologoub, une première génération rompt avec le réalisme&nbsp;: le poème ne décrit plus, il suggère un autre monde derrière celui-ci.',
		'La seconde génération, au tournant du siècle, fait du symbolisme une quête presque religieuse. Nourris du philosophe Vladimir Soloviev, Alexandre Blok, Andreï Biély et Viatcheslav Ivanov attendent une révélation. Les ' . $er_en_em( 'Vers de la Belle Dame' ) . ' de Blok, en 1904, chantent une figure à la fois aimée et divine&nbsp;; Biély écrit avec ' . $er_en_em( 'Pétersbourg' ) . ', en 1913-1914, le grand roman du mouvement.',
		'À partir de 1905, chez Ivanov, les mercredis de la «&nbsp;Tour&nbsp;», un appartement au dernier étage d’un immeuble de Saint-Pétersbourg, réunissent jusqu’au matin tout ce qui écrit et pense dans la ville.',
	)
);
?>
<!-- wp:html -->
<figure class="er-en-poeme"><p lang="ru">Ночь, улица, фонарь, аптека,<br>Бессмысленный и тусклый свет.<br>Живи ещё хоть четверть века —<br>Всё будет так. Исхода нет.<br><br>Умрёшь — начнёшь опять сначала<br>И повторится всё, как встарь:<br>Ночь, ледяная рябь канала,<br>Аптека, улица, фонарь.</p><p class="er-en-poeme-fr">Nuit, rue, réverbère, pharmacie,<br>Une lumière absurde et terne.<br>Vis encore un quart de siècle&nbsp;:<br>Tout sera pareil. Pas d’issue.<br><br>Tu meurs, tu recommences au début,<br>Et tout se répète comme autrefois&nbsp;:<br>La nuit, la ride glacée du canal,<br>La pharmacie, la rue, le réverbère.</p><figcaption>Alexandre Blok, 10 octobre 1912. Traduction de la librairie<sup>4</sup>.</figcaption></figure>
<!-- /wp:html -->

<?php
echo er_en_partie(
	3,
	'l-acmeisme',
	'L’acméisme&nbsp;: le retour aux choses',
	array(
		'Vers 1910, une génération plus jeune se lasse des brumes. En 1911, Nikolaï Goumilev et Sergueï Gorodetski fondent l’«&nbsp;Atelier des poètes&nbsp;»&nbsp;; en 1913, leurs manifestes, dans la revue ' . $er_en_em( 'Apollon' ) . ', opposent au symbolisme une poésie de la clarté&nbsp;: le mot exact, l’objet concret, le monde tel qu’il est<sup>3</sup>.',
		'Anna Akhmatova, qui a épousé Goumilev en 1910, y trouve sa voix&nbsp;: ses premiers recueils, ' . $er_en_em( 'Le Soir' ) . ' (1912) et ' . $er_en_em( 'Le Rosaire' ) . ' (1914), disent l’amour en quelques gestes et quelques objets, et la rendent aussitôt célèbre. Ossip Mandelstam publie ' . $er_en_em( 'La Pierre' ) . ' en 1913&nbsp;: une poésie de l’architecture et de la culture.',
	)
);
echo er_en_notion( 'Notion', 'Acméisme', 'акмеизм', 'Du grec <em>akmê</em>, le sommet&nbsp;: contre le flou symboliste, la clarté, le mot exact, le monde concret.' );
echo "<!-- wp:shortcode -->\n[er_en_livre slug=\"poesies-choisies-goumilev\"]\n<!-- /wp:shortcode -->\n\n";
echo er_en_bande(
	'Les acméistes',
	array(
		array( 'Г', 'Nikolaï Goumilev', '1886 – 1921', 'Poète voyageur, fondateur de l’acméisme&nbsp;; fusillé en 1921.', 'acméisme' ),
		array( 'А', 'Anna Akhmatova', '1889 – 1966', 'La voix de l’acméisme, puis du <em>Requiem</em>.', 'acméisme' ),
		array( 'М', 'Ossip Mandelstam', '1891 – 1938', 'Le poète de <em>La Pierre</em>&nbsp;; mort dans un camp de transit.', 'acméisme' ),
	)
);
echo er_en_partie(
	4,
	'le-futurisme',
	'Le futurisme&nbsp;: réinventer la langue',
	array(
		'En décembre 1912, un manifeste au titre de provocation, ' . $er_en_em( 'Une gifle au goût du public' ) . ', demande de «&nbsp;<em>jeter Pouchkine, Dostoïevski, Tolstoï, etc., du paquebot de la modernité</em>&nbsp;». Il est signé de David Bourliouk, Alexeï Kroutchonykh, Vladimir Maïakovski et Velimir Khlebnikov.',
		'Les futuristes veulent une langue neuve. Khlebnikov invente des mots à partir des racines slaves, Kroutchonykh va jusqu’au zaoum, une langue «&nbsp;<em>au-delà de la raison</em>&nbsp;». Maïakovski, lui, écrit pour la rue&nbsp;: ses vers en escalier sont faits pour être dits devant une foule. Les peintres sont de la partie&nbsp;: en 1913, Malevitch dessine les décors et les costumes de l’opéra ' . $er_en_em( 'Victoire sur le soleil' ) . '.',
	)
);
echo er_en_notion( 'Le saviez-vous&nbsp;?', 'Victoire sur le soleil', 'Победа над солнцем', 'Livret de Kroutchonykh, prologue de Khlebnikov, musique de Matiouchine, décors de Malevitch&nbsp;: un opéra futuriste, joué à Saint-Pétersbourg en décembre 1913.' );
echo er_en_bande(
	'Les futuristes',
	array(
		array( 'М', 'Vladimir Maïakovski', '1893 – 1930', 'Le poète futuriste de la rue, puis de la révolution.', 'futurisme' ),
		array( 'Х', 'Velimir Khlebnikov', '1885 – 1922', 'L’inventeur de mots, le plus radical des futuristes.', 'futurisme' ),
	)
);
echo er_en_partie(
	5,
	'hors-des-ecoles',
	'Hors des écoles',
	array(
		'Beaucoup ne s’enrôlent nulle part. Marina Tsvetaïeva publie très jeune, en 1910, son ' . $er_en_em( 'Album du soir' ) . '&nbsp;; Mikhaïl Kouzmine et Vladislav Khodassevitch suivent leur propre chemin. En prose et au théâtre, Léonid Andréïev est l’un des écrivains les plus lus de son temps, et ses pièces, d’' . $er_en_em( 'Ekatérina Ivanovna' ) . ' (1912) aux drames symboliques, divisent la critique.',
		'Les lieux comptent autant que les écoles. Au cabaret du Chien errant, ouvert à Saint-Pétersbourg pour la nuit du Nouvel An 1912, poètes, acteurs et peintres se retrouvent jusqu’à l’aube&nbsp;; Akhmatova y lit, Maïakovski y provoque. La police le ferme en 1915.',
	)
);
echo "<!-- wp:shortcode -->\n[er_en_livre slug=\"ekaterina-ivanovna\"]\n<!-- /wp:shortcode -->\n\n";
echo er_en_bande(
	'Hors des écoles',
	array(
		array( 'Ц', 'Marina Tsvetaïeva', '1892 – 1941', 'Une voix à part, ni symboliste ni acméiste&nbsp;; l’exil à partir de 1922.', 'hors des écoles' ),
		array( 'А', 'Léonid Andréïev', '1871 – 1919', 'Récits et théâtre&nbsp;; l’écrivain à la mode des années 1900.', 'hors des écoles' ),
	)
);
echo er_en_partie(
	6,
	'la-fin-d-un-monde',
	'La fin d’un monde',
	array(
		'La guerre de 1914, puis la révolution, brisent cette communauté. Blok salue Octobre dans ' . $er_en_em( 'Les Douze' ) . ', en janvier 1918&nbsp;: douze gardes rouges marchent dans la tempête de neige, et le Christ marche devant eux. Le poème scandalise ses amis et laisse les bolcheviks perplexes.',
		'En août 1921, Blok meurt à Petrograd, épuisé&nbsp;; quelques semaines plus tard, Goumilev est fusillé, accusé d’avoir pris part à un complot<sup>5</sup>. On date souvent de ce mois la fin de l’Âge d’argent. Merejkovski et Hippius sont déjà partis&nbsp;; Khodassevitch et Tsvetaïeva partent en 1922&nbsp;; Biély va à Berlin, puis revient. Ceux qui restent le paieront&nbsp;: Mandelstam mourra dans un camp de transit en 1938, Akhmatova sera longtemps empêchée de publier.',
		'L’Âge d’argent continue pourtant ailleurs&nbsp;: à Berlin, à Prague et à Paris, dans les revues et les maisons d’édition de l’émigration. C’est l’objet du chapitre huit, et une part de notre histoire.',
	)
);
echo "<!-- wp:shortcode -->\n[er_en_livre slug=\"les-douze\"]\n<!-- /wp:shortcode -->\n\n";
echo er_r_module(
	'pt-livres',
	array(
		'er_pt_classe'        => ' er-en-livres',
		'er_pt_livres_titre'  => 'Les livres de ce chapitre',
		'er_pt_livres_choix'  => 'rayon="age-d-argent" nombre="5"',
		'er_pt_livres_lien'   => array( home_url( '/rayon/age-d-argent/' ), 'Tous les livres de l’Âge d’argent' ),
	)
);
?>
<!-- wp:html -->
<section class="er-en-notes"><div><p class="er-en-notes-titre">Bibliographie</p><p>Etkind, Efim, Nivat, Georges, Serman, Ilya, et Strada, Vittorio (dir.), <em>Histoire de la littérature russe. Le XX<sup>e</sup> siècle. L’Âge d’argent</em>, Paris, Fayard, 1987.</p><p>[Une anthologie bilingue de la poésie de l’Âge d’argent&nbsp;: éditeur, année.]</p><p>[Une étude sur l’acméisme&nbsp;: auteur, titre, éditeur, année.]</p></div><div><p class="er-en-notes-titre">Notes</p><ol><li>Le mot se répand dans l’émigration, dans les années 1930&nbsp;; ses limites, surtout la date de départ, varient selon les historiens.</li><li>«&nbsp;De la cause du déclin et des nouveaux courants de la littérature russe contemporaine&nbsp;», conférence de 1892, publiée en 1893.</li><li>Nikolaï Goumilev, «&nbsp;L’héritage du symbolisme et l’acméisme&nbsp;», <em>Apollon</em>, 1913.</li><li>Traduction de la librairie.</li><li>L’«&nbsp;affaire Tagantsev&nbsp;»&nbsp;; Goumilev est réhabilité en 1992.</li></ol></div></section>
<!-- /wp:html -->

<?php
echo er_en_suite( 6, array( 'cinq', 'La fin du siècle', '' ), array( 'sept', 'La révolution', '' ) );
// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
