<?php
/**
 * Title: Essai : la présentation d'YMCA-Press
 * Slug: editeurs-reunis/essai-ymca-press
 * Categories: editeurs-reunis
 * Inserter: no
 * Post Types: page
 * Description: La page type essayée sur un vrai sujet : la maison d'édition YMCA-Press, d'après un script d'essai.
 *
 * Le contenu de la page « Essai : YMCA-Press » (/essai-ymca-press/, inc/page-type.php) : les modules de la page type
 * avec un vrai texte, celui du script « YMCA-Press : script de la page de présentation (essai) ». Ce n'est pas le
 * texte définitif, qui sera écrit par la maison. Les livres et les articles sont désignés par leur identifiant sur la
 * bêta ; ailleurs, les modules qui ne les trouvent pas restent vides.
 *
 * @package editeurs-reunis
 */

// L'adresse d'une fiche (un livre, un article), ou celle de la librairie si elle n'existe pas ici.
$er_ey_lien = static function ( $id ) {
	$lien = get_permalink( $id );
	return esc_url( $lien ? $lien : home_url( '/librairie/' ) );
};
?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-triptyque">
<?php echo er_pt_photo( 'triptyques/deux-lecteurs.jpg', '', '', 'Une lectrice entre les rayons de la librairie' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'triptyques/peintre.jpg', '', '', 'La devanture verte de la librairie, qu’on repeint' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'triptyques/lecteur.jpg', '', '', 'Un lecteur à la librairie' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<!-- wp:paragraph {"className":"er-pt-legende"} -->
<p class="er-pt-legende">À la librairie des Éditeurs réunis, rue de la Montagne-Sainte-Geneviève : une lectrice, la devanture qu’on repeint, un lecteur. Photos [crédits]</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-intro","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-intro">
<!-- wp:paragraph {"className":"er-pt-chapo"} -->
<p class="er-pt-chapo">YMCA-Press est la maison d’édition historique de l’émigration russe : depuis un siècle, elle publie à Paris ce qui ne pouvait pas paraître en Russie. <span class="er-pt-chapo-suite">Elle édite toujours, en russe et en français, et garde vivant le patrimoine qu’elle a sauvé.</span></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-filet">
<!-- wp:group {"className":"er-pt-corps","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-corps">
<!-- wp:paragraph {"className":"er-pt-amorce"} -->
<p class="er-pt-amorce">En 1921, l’YMCA américaine fonde à Prague une petite maison d’édition pour donner des livres aux Russes que la révolution a jetés sur les routes de l’Europe : des manuels, des livres pratiques, des livres pour enfants. Installée à Paris en 1925, YMCA-Press devient vite autre chose : la maison des philosophes et des théologiens de l’exil, Nicolas Berdiaev en tête, puis celle des écrivains de l’émigration.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Pendant la guerre froide, elle fait le chemin inverse. Les manuscrits arrivent d’URSS par des voies détournées, les livres y repartent en russe, au fond des valises. C’est chez YMCA-Press que paraissent <em>Le Maître et Marguerite</em> en 1967, les livres de Nadejda Mandelstam, les récits de Chalamov et, le 28 décembre 1973, <a href="<?php echo $er_ey_lien( 1306 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut. ?>"><em>L’Archipel du Goulag</em></a> d’Alexandre Soljenitsyne. Cinq prix Nobel de littérature figurent à son catalogue.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[er_pt_encart type="article" id="2262"]
<!-- /wp:shortcode -->
<!-- wp:paragraph -->
<p>Aujourd’hui, c’est une maison familiale, la plus ancienne des trois qui partagent l’adresse de la rue de la Montagne-Sainte-Geneviève : la librairie des Éditeurs réunis vend ses livres, le Centre culturel Alexandre Soljenitsyne les fait vivre en rencontres et en expositions. YMCA-Press, elle, publie, réédite, et garde la mémoire de ce qu’elle a publié.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"className":"er-pt-marge","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-marge">
<!-- wp:shortcode -->
[er_pt_lien lien="/ymca-press/histoire/" sur="Notre histoire" titre="Un siècle d’édition russe en exil"]
<!-- /wp:shortcode -->
<!-- wp:shortcode -->
[er_pt_lien lien="/editeur/ymca-press/" sur="Le catalogue" titre="Tous les livres de la maison"]
<!-- /wp:shortcode -->
<!-- wp:shortcode -->
[er_pt_lien lien="/ymca-press/amis-ymca-press/" sur="Les Amis" titre="Soutenir la maison"]
<!-- /wp:shortcode -->
<!-- wp:shortcode -->
[er_pt_lien type="livre" id="547"]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<?php
$er_pt_livres_titre = 'Les livres de la maison';
$er_pt_livres_choix = 'ids="1621,547,786,1205,737,1170"';
$er_pt_livres_lien  = array( home_url( '/editeur/ymca-press/' ), 'Tous les livres de la maison' );
include __DIR__ . '/pt-livres.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix );
?>

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-deux-colonnes er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-deux-colonnes er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">Quatre familles de livres</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-colonnes","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-colonnes">
<!-- wp:paragraph -->
<p><strong>La pensée religieuse.</strong> C’est par elle que tout a commencé : Berdiaev, Boulgakov, Frank, Lossky, et la revue <em>La Voie</em>, qu’ils firent vivre de 1925 à 1940. La maison publie toujours la théologie orthodoxe et la philosophie russe, des travaux de l’Institut Saint-Serge aux livres sur Berdiaev.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>La littérature interdite.</strong> Les écrivains que l’URSS ne publiait pas, de Boulgakov à Platonov, d’Akhmatova à Chalamov, et l’œuvre d’Alexandre Soljenitsyne, dont la maison a édité les œuvres complètes en russe, de <em>L’Archipel du Goulag</em> à <em>La Roue rouge</em>.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>Les témoins.</strong> Souvenirs, journaux, correspondances : la maison a donné la parole à ceux qui ont vécu la révolution, l’exil et les camps, des carnets de Lydia Tchoukovskaïa sur Akhmatova aux deux collections que dirigeait Soljenitsyne pour recueillir ce que l’histoire officielle taisait.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>La poésie, et le français.</strong> Des anthologies bilingues de la poésie russe, du XVIII<sup>e</sup> siècle à nos jours, et des livres en français pour ceux qui découvrent la Russie : Pouchkine, Gogol, Chaliapine, l’émigration en images.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-sur-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-sur-triptyque">
<?php echo er_pt_photo( 'triptyques/khokhloma.jpg', 'Dans la vitrine de la librairie, Баба-Яга, le conte de Teffi que la maison avait publié en 1932 avec les images de Nathalie Parrain, entre des bols de Khokhloma. Photo [crédit]', '23', 'La vitrine de la librairie : des livres et des bols peints' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre"><em lang="ru">Вестник</em>, la revue</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-corps","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-corps">
<!-- wp:paragraph -->
<p><em lang="ru">Вестник</em>, le Messager du Mouvement chrétien russe, paraît depuis 1925. Né à Paris comme le bulletin des étudiants chrétiens de l’émigration, il est devenu une revue de pensée religieuse, de littérature et d’histoire, où ont écrit Nicolas Zernov, Georges Fedotov, Basile Zenkovsky.</p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[er_pt_encart type="livre" id="1852" dessin="encadre"]
<!-- /wp:shortcode -->
<!-- wp:paragraph -->
<p>Nikita Struve l’a dirigé de 1970 à sa mort, en 2016. La revue paraît aujourd’hui entre Paris et Moscou, avec les éditions Russkij Put’. La librairie tient tous les numéros récents, et une bonne partie des anciens.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<?php
$er_pt_livres_titre = 'Les derniers numéros';
$er_pt_livres_choix = 'ids="1852,1801,1766,1699,1695,1004"';
$er_pt_livres_lien  = array( $er_ey_lien( 1852 ), 'Le dernier numéro' );
include __DIR__ . '/pt-livres-liste.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix );
?>

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-section er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-section er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">Les anthologies de la poésie russe</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Quatre volumes, du XVIII<sup>e</sup> siècle au début du XXI<sup>e</sup> : la poésie russe en regard de sa traduction française, présentée et annotée. C’est l’une des grandes entreprises de la maison aujourd’hui, et une porte d’entrée pour qui apprend le russe en lisant.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<?php
$er_pt_livres_titre = 'Les quatre volumes';
$er_pt_livres_choix = 'ids="1601,751,748,92"';
$er_pt_livres_lien  = array( home_url( '/editeur/ymca-press/' ), 'Tous les livres de la maison' );
include __DIR__ . '/pt-livres-gauche.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix );

include __DIR__ . '/pt-rendez-vous.php';
?>

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-section er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-section er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">Un siècle, en quelques repères</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p><strong>1921</strong> · À Prague, l’YMCA américaine crée une maison d’édition pour les réfugiés russes.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>1925</strong> · Les éditions s’installent à Paris ; Berdiaev y lance la revue <em>La Voie</em>.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>1932</strong> · <a href="<?php echo $er_ey_lien( 786 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut. ?>"><em lang="ru">Баба-Яга</em></a>, de Teffi, avec les images de Nathalie Parrain.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>1967</strong> · <em>Le Maître et Marguerite</em>, de Mikhaïl Boulgakov.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>1973</strong> · <em>L’Archipel du Goulag</em>, le 28 décembre : la file d’attente descend jusqu’à la place Maubert.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>1978</strong> · Nikita Struve prend la tête de la maison ; il la dirigera près de quarante ans.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>1990</strong> · Les livres rentrent en Russie : une centaine de villes reçoivent la collection complète.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p><strong>2016</strong> · Ouverture du Centre culturel Alexandre Soljenitsyne.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"er-pt-boutons"} -->
<div class="wp-block-buttons er-pt-boutons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/ymca-press/histoire/' ) ); ?>">Notre histoire</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-sur-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-sur-triptyque">
<?php echo er_pt_photo( 'couv-maitre-marguerite.jpg', 'Мастер и Маргарита, de Mikhaïl Boulgakov, Paris, YMCA-Press, 1967', '1', 'La couverture de Мастер и Маргарита, YMCA-Press, 1967' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'triptyques/photographe.jpg', 'Le Panthéon, à deux pas de la librairie. Photo [crédit]', '3', 'Une photographe dans la rue, le Panthéon derrière elle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-deux-colonnes er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-deux-colonnes er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">Éditer, rééditer, transmettre</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-colonnes","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-colonnes">
<!-- wp:paragraph -->
<p>Elle publie moins qu’aux grandes heures, et autrement : des rééditions des livres qui ont fait son nom, ses anthologies, sa revue, et quelques livres neufs, en russe et en français.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>En Russie, le relais est pris depuis 1991 par les éditions Russkij Put’, fondées à Moscou avec Victor Moskvine, et par la Maison de l’émigration russe Alexandre Soljenitsyne, qui garde, dans le quartier de la Taganka, une bibliothèque, des archives et, depuis 2019, un musée.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>À Paris, la maison garde ses propres archives, que deux archivistes inventorient aujourd’hui. On y trouve aussi des trésors inattendus : des numéros du quotidien émigré <em lang="ru">Возрождение</em>, des toiles du peintre Ivan Kuleff.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Ses livres se vendent d’abord à la librairie des Éditeurs réunis, rue de la Montagne-Sainte-Geneviève, et dans la librairie en ligne ; le Centre culturel Alexandre Soljenitsyne les fait connaître, en rencontres, en podcasts et en vidéos.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:buttons {"className":"er-pt-boutons"} -->
<div class="wp-block-buttons er-pt-boutons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/librairie/' ) ); ?>">La librairie en ligne</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->

<?php
$er_pt_journal_choix = 'ids="2256,2252,2277"';
include __DIR__ . '/pt-journal-colonnes.php';
unset( $er_pt_journal_choix );

$er_pt_livre_slug = '1306';
include __DIR__ . '/pt-livre-une.php';
unset( $er_pt_livre_slug, $er_pt_livres_lien, $er_ey_lien );
?>

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-section er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-section er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">Les Amis d’YMCA-Press</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>Une maison centenaire tient aussi par ses lecteurs. Les Amis d’YMCA-Press soutiennent ses rééditions, l’inventaire de ses archives et la venue de ses auteurs à Paris. Ils reçoivent en retour [à préciser : la revue, les invitations aux rencontres, une remise à la librairie].</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"er-pt-boutons"} -->
<div class="wp-block-buttons er-pt-boutons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/ymca-press/amis-ymca-press/' ) ); ?>">Devenir ami d’YMCA-Press</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-suites-module er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-suites-module er-pt-filet">
<!-- wp:heading {"className":"er-pt-module-titre"} -->
<h2 class="wp-block-heading er-pt-module-titre">Pour continuer</h2>
<!-- /wp:heading -->
<!-- wp:shortcode -->
[er_pt_pour_continuer livre="761" article="2296"]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-plus-loin er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-plus-loin er-pt-filet">
<!-- wp:paragraph {"className":"er-pt-plus-loin-titre"} -->
<p class="er-pt-plus-loin-titre">Pour aller plus loin</p>
<!-- /wp:paragraph -->
<!-- wp:list {"className":"er-pt-liens"} -->
<ul class="wp-block-list er-pt-liens"><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( '/ymca-press/histoire/' ) ); ?>">Notre histoire</a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( '/editeur/ymca-press/' ) ); ?>">Tous les livres de la maison</a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( '/ymca-press/amis-ymca-press/' ) ); ?>">Les Amis d’YMCA-Press</a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( '/librairie/' ) ); ?>">La librairie</a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( '/centre-culturel/' ) ); ?>">Le centre culturel</a></li>
<!-- /wp:list-item --><!-- wp:list-item -->
<li><a href="<?php echo esc_url( home_url( '/nous-trouver/' ) ); ?>">Nous trouver</a></li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->
</div>
<!-- /wp:group -->
