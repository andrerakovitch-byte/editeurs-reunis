<?php
/**
 * Title: Le journal : en lignes
 * Slug: editeurs-reunis/pt-journal
 * Categories: er-modules
 * Description: Les trois derniers articles du journal, en lignes : la date, le genre, le titre ; [er_pt_journal nombre="…" categorie="…"] pour choisir.
 *
 * Un module de la page type d'une page de texte qui informe (inc/page-type.php, assets/css/32-page-type.css) : le
 * renvoi discret d'une page de texte. L'autre dessin, en trois colonnes avec les images (pt-journal-colonnes.php), sert
 * là où le journal doit se voir. Dans la page type, $er_pt_journal_choix donne les attributs du code court.
 *
 * @package editeurs-reunis
 */

$er_pt_classe = $er_pt_classe ?? '';
?>
<!-- wp:group {"align":"full","className":"er-pt er-pt-journal<?php echo esc_attr( $er_pt_classe ); ?> er-pt-filet","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull er-pt er-pt-journal<?php echo esc_attr( $er_pt_classe ); ?> er-pt-filet">
<!-- wp:heading {"className":"er-pt-module-titre"} -->
<h2 class="wp-block-heading er-pt-module-titre">Dans le journal du centre</h2>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"er-pt-lien-fleche"} -->
<p class="er-pt-lien-fleche"><a href="<?php echo esc_url( home_url( '/journal/' ) ); ?>">Tout le journal&nbsp;→</a></p>
<!-- /wp:paragraph -->
<!-- wp:shortcode -->
[er_pt_journal<?php echo isset( $er_pt_journal_choix ) ? ' ' . wp_strip_all_tags( $er_pt_journal_choix ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- les attributs du code court, écrits dans la page type ; leurs guillemets doivent rester. ?>]
<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<?php
unset( $er_pt_classe );
