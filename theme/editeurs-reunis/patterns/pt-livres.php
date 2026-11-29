<?php
/**
 * Title: Les livres : six cadres
 * Slug: editeurs-reunis/pt-livres
 * Categories: er-modules
 * Description: Six livres dans le dessin de la recherche, deux par colonne du triptyque ; [er_pt_livres auteur="…"] ou ids="…" pour choisir.
 *
 * Un module de la page type d'une page de texte qui informe (inc/page-type.php, assets/css/32-page-type.css). Deux
 * autres dessins : le titre à gauche (pt-livres-gauche.php) et en liste (pt-livres-liste.php). Dans la page type,
 * $er_pt_livres_titre et $er_pt_livres_choix (les attributs du code court) changent le titre et les livres,
 * $er_pt_livres_lien (son adresse, son texte) le lien du module.
 *
 * @package editeurs-reunis
 */

$er_pt_classe = $er_pt_classe ?? '';
$er_pt_lien   = $er_pt_livres_lien ?? array( home_url( '/librairie/' ), 'Toute la librairie' ); // Le lien du module : son adresse, son texte.
?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-livres<?php echo esc_attr( $er_pt_classe ); ?> er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-livres<?php echo esc_attr( $er_pt_classe ); ?> er-pt-filet">
<!-- wp:heading {"className":"er-pt-module-titre"} -->
<h2 class="wp-block-heading er-pt-module-titre"><?php echo esc_html( $er_pt_livres_titre ?? 'Les livres' ); ?></h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"er-pt-lien-fleche"} -->
<p class="er-pt-lien-fleche"><a href="<?php echo esc_url( $er_pt_lien[0] ); ?>"><?php echo esc_html( $er_pt_lien[1] ); ?>&nbsp;→</a></p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[er_pt_livres<?php echo isset( $er_pt_livres_choix ) ? ' ' . wp_strip_all_tags( $er_pt_livres_choix ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- les attributs du code court, écrits dans la page type ; leurs guillemets doivent rester. ?>]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<?php
unset( $er_pt_classe, $er_pt_lien );
