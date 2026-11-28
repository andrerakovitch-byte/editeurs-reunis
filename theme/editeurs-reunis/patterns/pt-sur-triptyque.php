<?php
/**
 * Title: Une, deux ou trois photos sur le triptyque
 * Slug: editeurs-reunis/pt-sur-triptyque
 * Categories: er-modules
 * Description: Des photos sur les colonnes du triptyque qu'on veut ; les légendes dans la colonne libre.
 *
 * Un module de la page type d'une page de texte qui informe (inc/photos-triptyque.php, assets/css/32-page-type.css) :
 * chaque photo prend sa colonne dans le panneau Styles du bloc Image (« Colonne 1 du triptyque », 2 ou 3) ; on en
 * retire une, on en ajoute une troisième. Les légendes vont d'elles-mêmes dans la colonne libre, ou sous les photos
 * quand il y en a trois.
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-sur-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-sur-triptyque">
<?php echo er_pt_photo( 'orange', '[Légende : qui, où, quand] · Photo [crédit]', 1 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
<?php echo er_pt_photo( 'ciel-pale', '[Légende : qui, où, quand] · Photo [crédit]', 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe. ?>
</div>
<!-- /wp:group -->
