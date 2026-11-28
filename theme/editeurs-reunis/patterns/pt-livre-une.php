<?php
/**
 * Title: Un livre à la une
 * Slug: editeurs-reunis/pt-livre-une
 * Categories: er-modules
 * Description: À la fin d'une page : la couverture en grand sur la première colonne du triptyque, le titre, l'auteur et le résumé sur les deux autres ; [er_pt_livre_une livre="slug-du-livre"].
 *
 * Une mise en valeur à la fin d'une page (inc/mises-en-avant.php, assets/css/34-mises-en-avant.css). Dans la page
 * type, $er_pt_livre_slug choisit le livre.
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-une-module er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-une-module er-pt-filet">
<!-- wp:shortcode -->
[er_pt_livre_une<?php echo isset( $er_pt_livre_slug ) ? ' livre="' . esc_attr( $er_pt_livre_slug ) . '"' : ''; ?>]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
