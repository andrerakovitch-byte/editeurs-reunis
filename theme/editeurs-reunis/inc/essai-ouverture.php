<?php
/**
 * L'essai de l'ouverture de la page d'un livre (1er déc. 2026 ; canevas, « La page d'un livre : ce qu'on voit en
 * l'ouvrant »). En version C, on n'y voit à l'ouverture que la couverture : le titre, le prix et le bouton passent sous
 * le bas de l'écran. Quatre façons de les faire monter, essayées sur le site : « ?ouverture=a » (ou b, c, d) pose la
 * version (html[data-er-ouverture]) et ouvre le sélecteur en bas à gauche (er_pt_essai(), page-type.php) ; le
 * navigateur la retient, « × » revient à la version en ligne. Rien ne change pour les autres visiteurs.
 *
 * - A : la couverture à la hauteur de l'écran ;
 * - B : tout sur la bande, le titre et l'achat à droite de la couverture ;
 * - C : le titre d'abord, le prix et le bouton sur une ligne, la couverture dessous ;
 * - D : la page telle qu'elle est, et un bandeau d'achat en bas de l'écran tant que le vrai bouton n'y est pas.
 *
 * Le dessin : assets/css/40-essai-ouverture.css.
 *
 * @package editeurs-reunis
 */

add_action(
	'wp_head',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'er_pt_essai' ) ) {
			return;
		}
		er_pt_essai(
			'ouverture',
			'L’ouverture de la page d’un livre',
			array(
				'a' => 'La couverture à l’écran',
				'b' => 'Tout sur la bande',
				'c' => 'Le titre d’abord',
				'd' => 'Le bandeau d’achat',
			)
		);
	},
	1
);

// D : le bandeau d'achat, posé sur toutes les pages d'un livre mais montré seulement dans l'essai D, tant que le vrai
// bouton est encore sous le bas de l'écran.
add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$p = wc_get_product( get_queried_object_id() );
		if ( ! $p ) {
			return;
		}
		$auteurs = wp_get_post_terms( $p->get_id(), 'auteur', array( 'fields' => 'names' ) );
		$auteurs = is_array( $auteurs ) ? implode( ', ', array_slice( $auteurs, 0, 2 ) ) : '';
		$titre   = html_entity_decode( $p->get_name(), ENT_QUOTES, 'UTF-8' );
		if ( function_exists( 'er_couverture_a_remplacer' ) && er_couverture_a_remplacer( $p ) && function_exists( 'er_couverture_typo' ) ) {
			$image = er_couverture_typo( $p );
		} else {
			$image = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'medium', false, array( 'alt' => '' ) ) : '';
		}
		$prix   = function_exists( 'er_reco_prix' ) ? er_reco_prix( $p ) : '';
		$bouton = function_exists( 'er_carte_bouton' ) ? er_carte_bouton( $p, __( 'Ajouter au panier', 'er-librairie' ) ) : '';
		echo '<div class="er-fiche-bandeau" role="region" aria-label="' . esc_attr__( 'Acheter ce livre', 'editeurs-reunis' ) . '">'
			. '<span class="er-fiche-bandeau__couv">' . $image . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput -- images et couverture échappées par leurs fonctions.
			. '<span class="er-fiche-bandeau__mots"><span class="er-fiche-bandeau__titre"' . ( preg_match( '/\p{Cyrillic}/u', $titre ) ? ' lang="ru"' : '' ) . '>' . esc_html( $titre ) . '</span>'
			. ( '' !== $auteurs ? '<span class="er-fiche-bandeau__auteur">' . esc_html( $auteurs ) . '</span>' : '' ) . '</span>'
			. '<span class="er-fiche-bandeau__achat">' . $prix . $bouton . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- er_reco_prix() et er_carte_bouton() échappent.
		?>
<script>
(function () {
	var b = document.querySelector('.er-fiche-bandeau'), f = document.querySelector('.er-fiche-panier');
	if (!b || !f || !('IntersectionObserver' in window)) { return; }
	new IntersectionObserver(function (e) {
		b.classList.toggle('est-vu', !e[0].isIntersecting && e[0].boundingClientRect.top > 0);
	}).observe(f);
})();
</script>
		<?php
	},
	20
);
