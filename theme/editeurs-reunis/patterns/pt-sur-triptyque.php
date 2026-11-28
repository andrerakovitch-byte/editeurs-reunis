<?php
/**
 * Title: Une, deux ou trois photos sur le triptyque
 * Slug: editeurs-reunis/pt-sur-triptyque
 * Categories: er-modules
 * Description: Des photos sur les colonnes du triptyque qu'on veut ; les légendes dans la colonne libre.
 *
 * Un module de la page type d'une page de texte qui informe (inc/photos-triptyque.php, assets/css/32-page-type.css) :
 * chaque photo prend ses colonnes dans le panneau Styles du bloc Image (« Colonne 1 du triptyque », 2 ou 3 pour une
 * verticale ; « Colonnes 1 et 2 », « Colonnes 2 et 3 » ou « Toute la largeur » pour une horizontale) ; on en retire
 * une, on en ajoute une. Les légendes vont d'elles-mêmes dans la colonne libre, ou sous les photos s'il n'y en a pas.
 *
 * Dans la page type, $er_pt_photos peut donner d'autres photos : array( array( nom, colonnes ), … ).
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-photos er-pt-sur-triptyque","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-photos er-pt-sur-triptyque">
<?php
foreach ( $er_pt_photos ?? array( array( 'orange', '1' ), array( 'ciel-pale', '2' ) ) as list( $er_pt_nom, $er_pt_cols ) ) {
	echo er_pt_photo( $er_pt_nom, '[Légende : qui, où, quand] · Photo [crédit]', $er_pt_cols ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- er_pt_photo() échappe.
}
?>
</div>
<!-- /wp:group -->
