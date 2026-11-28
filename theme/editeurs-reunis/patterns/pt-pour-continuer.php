<?php
/**
 * Title: Pour continuer
 * Slug: editeurs-reunis/pt-pour-continuer
 * Categories: er-modules
 * Description: À la fin d'une page : un livre, un article du journal et la prochaine rencontre, un par colonne du triptyque ; [er_pt_pour_continuer livre="slug-du-livre" article="…"].
 *
 * Une mise en valeur à la fin d'une page (inc/mises-en-avant.php, assets/css/34-mises-en-avant.css) : trois suites de
 * nature différente, sur le dessin du triptyque d'ouverture. Dans la page type, $er_pt_livre_slug choisit le livre.
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-suites-module er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-suites-module er-pt-filet">
<!-- wp:heading {"className":"er-pt-module-titre"} -->
<h2 class="wp-block-heading er-pt-module-titre">Pour continuer</h2>
<!-- /wp:heading -->
<!-- wp:shortcode -->
[er_pt_pour_continuer<?php echo isset( $er_pt_livre_slug ) ? ' livre="' . esc_attr( $er_pt_livre_slug ) . '"' : ''; ?>]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
