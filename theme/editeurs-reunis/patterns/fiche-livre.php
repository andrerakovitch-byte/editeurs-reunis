<?php
/**
 * Title: La fiche d'un livre
 * Slug: editeurs-reunis/fiche-livre
 * Categories: editeurs-reunis
 * Inserter: no
 *
 * Version C (canevas « La page d'un livre », retenue le 30 nov. 2026) : en haut, le fil d'Ariane (inc/fil.php) ; le livre au centre, sur une bande beige de
 * marge à marge, avec « Feuilleter » dessous quand le livre a des pages à montrer (er/fiche-feuilleter,
 * inc/extraits.php) ; dessous, centrés, les mentions, le titre en Garamond italique, l'auteur en capitales, le prix,
 * puis « Ajouter au panier », et sous le bouton les autres éditions du même livre (er/fiche-editions, 17 déc. 2026,
 * inc/editions.php de l'extension) ; après un filet, le triptyque des pages types : le mot du libraire à gauche
 * (er/fiche-libraire), la présentation au milieu, en Garamond comme le texte des pages types, la fiche à droite
 * (rayon, langue, auteur, référence…) ; « Du même auteur » sous la présentation (er/fiche-auteur). Dessous, de marge
 * à marge, « Pour aller plus loin » : les modules choisis pour ce livre (er/fiche-continuer, inc/continuer.php de
 * l'extension). Le dessin : assets/css/38-fiche-c.css.
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"tagName":"main","className":"er-fiche er-fiche-c","style":{"spacing":{"padding":{"bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<main class="wp-block-group er-fiche er-fiche-c" style="padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:group {"align":"full","className":"er-fiche-ariane","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull er-fiche-ariane">
		<!-- wp:editeurs-reunis/fil {"bande":false} /-->

		<!-- wp:woocommerce/store-notices /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"er-fiche-bande","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull er-fiche-bande">
		<!-- wp:woocommerce/product-image-gallery /-->

		<!-- wp:er/fiche-feuilleter /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"er-fiche-tete","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull er-fiche-tete">
		<!-- wp:post-terms {"term":"product_tag","className":"er-mentions"} /-->

		<!-- wp:post-title {"level":1,"className":"er-fiche-titre","__woocommerceNamespace":"woocommerce/product-query/product-title"} /-->

		<!-- wp:post-terms {"term":"auteur","className":"er-fiche-auteur"} /-->

		<!-- wp:woocommerce/product-price {"className":"er-fiche-prix"} /-->

		<!-- wp:woocommerce/product-stock-indicator {"className":"er-fiche-stock"} /-->

		<!-- wp:woocommerce/add-to-cart-form {"className":"er-fiche-panier"} /-->

		<!-- wp:er/fiche-editions /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:group {"align":"full","className":"er-fiche-triptyque","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull er-fiche-triptyque">
		<!-- wp:group {"className":"er-fiche-gauche","layout":{"type":"default"}} -->
		<div class="wp-block-group er-fiche-gauche">
			<!-- wp:er/fiche-libraire /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"er-fiche-milieu","layout":{"type":"default"}} -->
		<div class="wp-block-group er-fiche-milieu">
			<!-- wp:post-content {"className":"er-fiche-resume","layout":{"type":"default"}} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"er-fiche-droite","layout":{"type":"default"}} -->
		<div class="wp-block-group er-fiche-droite">
			<!-- wp:group {"className":"er-fiche-infos","layout":{"type":"default"}} -->
			<div class="wp-block-group er-fiche-infos">
				<!-- wp:post-terms {"term":"product_cat","prefix":"<?php echo er_attr( _x( 'Rayon', 'fiche d’un livre', 'editeurs-reunis' ) ); ?>"} /-->

				<!-- wp:post-terms {"term":"langue","prefix":"<?php echo er_attr( _x( 'Langue', 'fiche d’un livre', 'editeurs-reunis' ) ); ?>"} /-->

				<!-- wp:post-terms {"term":"auteur","prefix":"<?php echo er_attr( _x( 'Auteur', 'fiche d’un livre', 'editeurs-reunis' ) ); ?>"} /-->

				<!-- wp:er/fiche-champs /-->

				<!-- wp:woocommerce/product-sku {"prefix":"<?php echo er_attr( _x( 'Référence', 'fiche d’un livre', 'editeurs-reunis' ) ); ?>"} /-->
			</div>
			<!-- /wp:group -->

			<!-- wp:paragraph {"className":"er-fiche-retrait","fontSize":"small"} -->
			<p class="er-fiche-retrait has-small-font-size"><?php esc_html_e( 'Vous pouvez aussi le demander à la librairie, 11, rue de la Montagne-Sainte-Geneviève, du mardi au samedi.', 'editeurs-reunis' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"er-fiche-meme-auteur","layout":{"type":"default"}} -->
		<div class="wp-block-group er-fiche-meme-auteur">
			<!-- wp:er/fiche-auteur /-->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:er/fiche-continuer /-->
</main>
<!-- /wp:group -->
