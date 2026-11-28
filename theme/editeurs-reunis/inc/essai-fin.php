<?php
/**
 * L'essai des mises en valeur à la fin de la page type (28 nov. 2026, à l'essai ; « ?fin=b ») : inclus par
 * patterns/page-type.php, à la place du journal en lignes (a). b : un livre et un article à la une ; c : trois grands
 * livres et le journal en trois colonnes ; d : « Pour continuer ». Un seul dessin se voit à la fois
 * (34-mises-en-avant.css).
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-une-module er-pt-filet er-pt-fin-b","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-une-module er-pt-filet er-pt-fin-b">
<!-- wp:shortcode -->
[er_pt_livre_une livre="cahiers-de-voronej"]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"er-pt er-pt-une-module er-pt-filet er-pt-fin-b","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-une-module er-pt-filet er-pt-fin-b">
<!-- wp:shortcode -->
[er_pt_article_une]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<?php
$er_pt_classe       = ' er-pt-livres-grands er-pt-fin-c';
$er_pt_livres_titre = 'Les livres';
$er_pt_livres_choix = 'nombre="3" rayon="litterature"';
include dirname( __DIR__ ) . '/patterns/pt-livres.php';
unset( $er_pt_livres_titre, $er_pt_livres_choix );
$er_pt_classe = ' er-pt-journal-colonnes er-pt-fin-c';
include dirname( __DIR__ ) . '/patterns/pt-journal.php';
?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-suites-module er-pt-filet er-pt-fin-d","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-suites-module er-pt-filet er-pt-fin-d">
<!-- wp:heading {"className":"er-pt-module-titre"} -->
<h2 class="wp-block-heading er-pt-module-titre">Pour continuer</h2>
<!-- /wp:heading -->
<!-- wp:shortcode -->
[er_pt_pour_continuer livre="le-troisieme-livre"]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
