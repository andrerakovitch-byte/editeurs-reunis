<?php
/**
 * Le bandeau d'achat de la page d'un livre (version D de l'essai de l'ouverture, retenue le 1er déc. 2026 ; canevas,
 * « La page d'un livre : ce qu'on voit en l'ouvrant ») : en version C, la couverture occupe l'écran à l'ouverture et le
 * titre, le prix et le bouton passent sous le bas. Un bandeau monte donc en bas de l'écran, avec la couverture en
 * petit, le titre, l'auteur, le prix et « Ajouter au panier », tant que le vrai bouton n'est pas encore à l'écran ; il
 * redescend dès qu'il y arrive. Plus bas dans la page (piste A, 24 déc. 2026), il revient dès qu'on remonte, et
 * redescend quand on repart vers le bas. Seulement pour un livre qu'on peut acheter. Le dessin :
 * assets/css/40-bandeau-achat.css.
 *
 * @package editeurs-reunis
 */

add_action(
	'wp_footer',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$p = wc_get_product( get_queried_object_id() );
		if ( ! $p || ! $p->is_purchasable() || ! $p->is_in_stock() ) {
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
	if (!b || !f) { return; }
	// Où est le vrai bouton (encore dessous, à l'écran, ou dépassé), et va-t-on vers le haut ? Lu à chaque défilement :
	// un saut (une ancre, un geste rapide) passe par-dessus le bouton sans qu'un observateur le voie.
	var y = window.pageYOffset, remonte = false, attente = 0;
	function poser() {
		attente = 0;
		var r = f.getBoundingClientRect(), n = window.pageYOffset;
		if (Math.abs(n - y) >= 8) { remonte = n < y; y = n; }
		b.classList.toggle('est-vu', r.top > window.innerHeight || (r.bottom < 0 && remonte));
	}
	function plusTard() { if (!attente) { attente = window.requestAnimationFrame(poser); } }
	window.addEventListener('scroll', plusTard, { passive: true });
	window.addEventListener('resize', plusTard);
	poser();
})();
</script>
		<?php
	},
	20
);
