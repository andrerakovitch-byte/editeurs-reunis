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
<?php echo er_pt_photo( 'orange' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'or-brun' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'triptyques/vermont-portrait.jpg', '', '', 'Nikita Struve et Alexandre Soljenitsyne, dans le Vermont' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<!-- wp:paragraph {"className":"er-pt-legende"} -->
<p class="er-pt-legende">À droite : Nikita Struve et Alexandre Soljenitsyne, dans le Vermont. Photo [crédit]</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-intro","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-intro">
<!-- wp:paragraph {"className":"er-pt-chapo"} -->
<p class="er-pt-chapo">YMCA-Press est la maison d’édition de la pensée russe libre : depuis un siècle, elle publie à Paris ce que Moscou interdisait, des philosophes chassés par Lénine aux écrivains de la dissidence. <span class="er-pt-chapo-suite">Éditer, ici, a toujours été un acte de liberté.</span></p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">La pensée russe en exil</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-corps","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-corps">
<!-- wp:paragraph {"className":"er-pt-amorce"} -->
<p class="er-pt-amorce">À l’automne 1922, le pouvoir soviétique expulse de Russie ses philosophes. Nicolas Berdiaev, Simon Frank, Nicolas Lossky et des dizaines d’autres embarquent avec leur famille sur des bateaux qui les mènent en Allemagne. YMCA-Press, née l’année précédente à Prague grâce à l’YMCA américaine, devient leur maison.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Installée à Paris en 1925, elle publie ce que la Russie soviétique a voulu faire taire : une philosophie de la personne et de la liberté, la théologie orthodoxe, la réflexion sur la révolution et ce qui l’a rendue possible. Berdiaev y dirige la revue <em lang="ru">Путь</em> (<em>La Voie</em>) de 1925 à 1940 ; Boulgakov, Frank, Lossky, Fedotov y publient leurs grands livres. <em lang="ru">Вестник</em>, le Messager des étudiants chrétiens russes, né la même année, deviendra l’une de ses tribunes.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Ce que l’exil a pensé là, à l’écart de toute censure, la Russie ne le découvrira qu’à la fin des années 1980, quand ces livres pourront enfin y rentrer.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-sur-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-sur-triptyque">
<?php echo er_pt_photo( 'une-imprimerie.jpg', 'Alexandre Soljenitsyne, Nikita Struve, Léonide Lifar et Serge Béresniak, à l’imprimerie Béresniak, où L’Archipel du Goulag fut composé en secret. Photo Hélène Lifar', '23', 'Alexandre Soljenitsyne et trois hommes autour d’une presse, à l’imprimerie Béresniak' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">L’éditrice de la dissidence</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-corps","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-corps">
<!-- wp:paragraph -->
<p>Après la guerre, le chemin s’inverse. Ce ne sont plus les auteurs qui partent, mais leurs manuscrits : recopiés à la machine, ils passent les frontières par des voies détournées et arrivent à Paris, où la maison les imprime en russe. Les livres repartent ensuite vers l’URSS, au fond des valises de voyageurs, de diplomates, d’étudiants. On appelle cela le tamizdat, «&nbsp;<em>publié là-bas</em>&nbsp;».</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>C’est ainsi que paraissent chez YMCA-Press, souvent pour la première fois, <em>Le Maître et Marguerite</em> de Boulgakov en 1967, son <em>Cœur de chien</em> en 1969, <em>Tchevengour</em> de Platonov, les souvenirs de Nadejda Mandelstam et de Lydia Tchoukovskaïa, les récits de Chalamov. En 1974, <a href="<?php echo $er_ey_lien( 1517 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut. ?>"><em lang="ru">Из-под глыб</em></a> réunit autour de Soljenitsyne des textes écrits en URSS par des auteurs qui y vivaient encore.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Le 28 décembre 1973 paraît <a href="<?php echo $er_ey_lien( 1306 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- échappé plus haut. ?>"><em>L’Archipel du Goulag</em></a>, composé en secret à Paris. Le livre fait connaître au monde entier le système des camps soviétiques ; six semaines plus tard, Soljenitsyne est arrêté à Moscou, puis expulsé d’URSS.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>La maison s’est toujours tenue à une règle : publier avec l’accord des auteurs ou de leurs héritiers, même quand il fallait l’obtenir à travers le rideau de fer.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<?php
$er_pt_livres_titre = 'Quelques livres de la maison';
$er_pt_livres_choix = 'ids="1205,1621,1586,547,545,1517"';
$er_pt_livres_lien  = array( home_url( '/editeur/ymca-press/' ), 'Tous les livres de la maison' );
include __DIR__ . '/pt-livres.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix, $er_pt_livres_lien );
?>

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">Publier, un acte politique</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-corps","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-corps">
<!-- wp:paragraph -->
<p>En URSS, lire ces livres pouvait mener en prison. Les tribunaux condamnaient pour «&nbsp;<em>agitation et propagande antisoviétiques</em>&nbsp;» ceux chez qui on les trouvait, ceux qui les prêtaient, ceux qui les recopiaient. Chaque volume arrivé à Moscou était un risque que quelqu’un avait pris.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>La maison n’a pas défendu un parti. Elle a défendu un principe : qu’un écrivain puisse écrire ce qu’il voit, un philosophe penser ce qu’il croit, un lecteur lire sans demander la permission. Ce principe s’appelle la liberté de création, et il n’est jamais acquis.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Il ne l’est toujours pas. Depuis 2022, des écrivains russes publient de nouveau hors de Russie ce qu’ils ne peuvent plus publier chez eux, et la question que la maison se posait il y a cinquante ans se pose à nouveau. C’est le sens du Centre culturel Alexandre Soljenitsyne, ouvert en 2016 à côté de la librairie : défendre la liberté de création littéraire et garder la mémoire de la dissidence.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-sur-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-sur-triptyque">
<?php echo er_pt_photo( 'couv-maitre-marguerite.jpg', 'Мастер и Маргарита, de Mikhaïl Boulgakov, Paris, YMCA-Press, 1967 : le premier texte intégral du roman', '1', 'La couverture de Мастер и Маргарита, YMCA-Press, 1967' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'livre:1621', 'В круге первом, d’Alexandre Soljenitsyne, Paris, YMCA-Press', '2', 'La couverture de В круге первом, YMCA-Press' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'triptyques/photographe.jpg', 'Le Panthéon, à deux pas de la librairie. Photo [crédit]', '3', 'Une photographe dans la rue, le Panthéon derrière elle' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
</div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"er-pt er-pt-texte er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-texte er-pt-filet">
<!-- wp:heading {"className":"er-pt-intertitre"} -->
<h2 class="wp-block-heading er-pt-intertitre">La maison aujourd’hui</h2>
<!-- /wp:heading -->
<!-- wp:group {"className":"er-pt-corps","layout":{"type":"default"}} -->
<div class="wp-block-group er-pt-corps">
<!-- wp:paragraph -->
<p>YMCA-Press publie moins qu’aux grandes heures, et autrement : elle réédite les livres qui ont fait son nom, fait vivre sa revue et ses anthologies bilingues de la poésie russe, et publie quelques livres neufs, en russe et en français.</p>
<!-- /wp:paragraph -->
<!-- wp:paragraph -->
<p>Elle garde aussi ce qu’elle a sauvé : ses archives, que deux archivistes inventorient aujourd’hui. En Russie, depuis 1991, les éditions Russkij Put’ et la Maison de l’émigration russe ont pris le relais. À Paris, elle partage son adresse avec la librairie des Éditeurs réunis, qui vend ses livres, et le Centre culturel, qui les fait vivre.</p>
<!-- /wp:paragraph -->
<!-- wp:buttons {"className":"er-pt-boutons"} -->
<div class="wp-block-buttons er-pt-boutons"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/ymca-press/histoire/' ) ); ?>">Notre histoire</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
</div>
<!-- /wp:group -->

<?php
$er_pt_livre_slug = '1306';
include __DIR__ . '/pt-livre-une.php';
unset( $er_pt_livre_slug, $er_ey_lien );
?>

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
