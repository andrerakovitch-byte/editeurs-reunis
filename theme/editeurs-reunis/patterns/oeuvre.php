<?php
/**
 * Title: La page d'une œuvre
 * Slug: editeurs-reunis/oeuvre
 * Categories: editeurs-reunis
 * Inserter: no
 *
 * La page d'une œuvre (22 déc. 2026, maquette « L'œuvre — page publique » ; templates/taxonomy-er_oeuvre.html), sur
 * le dessin de la page d'un livre : le fil (Librairie / l'auteur), puis tout le reste, rendu par l'extension
 * (er/oeuvre, inc/oeuvre-page.php) : les couvertures de ses éditions sur la bande beige, le titre de l'œuvre et son
 * titre original, la présentation et les repères, « Choisir une édition » (un module par édition, comme « Le texte
 * russe » sur la page d'un livre) et les autres œuvres de l'auteur. Le dessin : assets/css/59-oeuvre.css.
 *
 * @package editeurs-reunis
 */

?>
<!-- wp:group {"tagName":"main","className":"er-fiche er-fiche-c er-oeuvre","style":{"spacing":{"padding":{"bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<main class="wp-block-group er-fiche er-fiche-c er-oeuvre" style="padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:group {"align":"full","className":"er-fiche-ariane","layout":{"type":"default"}} -->
	<div class="wp-block-group alignfull er-fiche-ariane">
		<!-- wp:editeurs-reunis/fil {"bande":false} /-->

		<!-- wp:woocommerce/store-notices /-->
	</div>
	<!-- /wp:group -->

	<!-- wp:er/oeuvre /-->
</main>
<!-- /wp:group -->
