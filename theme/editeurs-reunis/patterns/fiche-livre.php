<?php
/**
 * Title: La fiche d'un livre
 * Slug: editeurs-reunis/fiche-livre
 * Categories: editeurs-reunis
 * Inserter: no
 *
 * Version C (canevas « La page d'un livre », retenue le 30 nov. 2026), puis piste A, l'index (Figma, « La page d'un
 * livre — L'Archipel (24 décembre) », retenue le 24 déc. 2026). En haut, le fil d'Ariane (inc/fil.php) ; le livre au
 * centre, sur une bande beige de marge à marge, avec « Feuilleter » dessous (er/fiche-feuilleter) ; la tête, centrée :
 * les mentions (Nouveauté…, puis l'éditeur, l'année, la langue, les pages : er/fiche-mentions), le titre en Garamond
 * italique, sous un titre russe son titre français (er/fiche-glose), l'auteur, le prix et « Ajouter au panier » côte à
 * côte, le stock et le retrait à la librairie (er/fiche-retrait), puis les éditions du livre en cartes
 * (er/fiche-editions). Après un filet, le triptyque : le mot du libraire, la présentation (ses règles :
 * er-librairie/inc/fiche-tete.php), la fiche. Dessous, de marge à marge : la scène, un seul moment fort
 * (er/fiche-scene) ; « Autour de… », l'index des articles, rencontres, vidéos et podcasts (er/fiche-autour) ; « D'un
 * livre à l'autre », la rangée qui défile (er/fiche-rangee). Les règles : er-librairie/inc/fiche-autour.php et
 * fiche-rangee.php ; le dessin : assets/css/38-fiche-c.css, puis 60-fiche-a.css ; le jeu : assets/js/fiche-livre.js.
 * Quelques titres ont un dossier (er/fiche-dossier, 29 déc. 2026) : des questions en diapos, à la place de la scène et
 * de l'index ; er-librairie/inc/fiche-dossier.php, assets/css/61-fiche-dossier.css, assets/js/fiche-dossier.js.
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
		<!-- wp:er/fiche-mentions /-->

		<!-- wp:post-title {"level":1,"className":"er-fiche-titre","__woocommerceNamespace":"woocommerce/product-query/product-title"} /-->

		<!-- wp:er/fiche-glose /-->

		<!-- wp:post-terms {"term":"auteur","className":"er-fiche-auteur"} /-->

		<!-- wp:group {"className":"er-fiche-achat","layout":{"type":"default"}} -->
		<div class="wp-block-group er-fiche-achat">
			<!-- wp:woocommerce/product-price {"className":"er-fiche-prix"} /-->

			<!-- wp:woocommerce/add-to-cart-form {"className":"er-fiche-panier"} /-->
		</div>
		<!-- /wp:group -->

		<!-- wp:er/fiche-retrait /-->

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
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:er/fiche-dossier /-->

	<!-- wp:er/fiche-scene /-->

	<!-- wp:er/fiche-autour /-->

	<!-- wp:er/fiche-rangee /-->
</main>
<!-- /wp:group -->
