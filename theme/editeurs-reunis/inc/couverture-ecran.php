<?php
/**
 * Le livre à toute la hauteur de l'écran, sur la page d'un livre (17 déc. 2026 : « fais en sorte que le livre soit en
 * grand écran sur tous les écrans », André). La bande beige va du fil d'Ariane jusqu'au bas de l'écran (jusqu'au
 * bandeau d'achat quand il est là), sur un portable, un grand écran ou un téléphone ; la couverture y prend toute la
 * hauteur qui reste, sans dépasser la largeur de l'écran ni grandir au-delà de ce que sa photo permet (elle serait
 * floue).
 *
 * Un petit script, posé juste après la bande, mesure où elle commence (l'en-tête et le fil d'Ariane n'ont pas la même
 * hauteur d'un écran à l'autre), ce qui tient sous la couverture (les vignettes, « Feuilleter »), la hauteur du bandeau
 * d'achat et la forme de la photo ; la feuille 38-fiche-c.css fait le reste, en 100svh. Sans JavaScript, la bande
 * garde sa hauteur d'avant.
 *
 * @package editeurs-reunis
 */

add_filter(
	'render_block',
	function ( $html, $bloc ) {
		if ( 'core/group' !== ( $bloc['blockName'] ?? '' ) || false === strpos( (string) ( $bloc['attrs']['className'] ?? '' ), 'er-fiche-bande' ) ) {
			return $html;
		}
		$p = function_exists( 'is_product' ) && is_product() ? wc_get_product( get_queried_object_id() ) : null;
		// Le bandeau d'achat (inc/bandeau-achat.php) : seulement pour un livre qu'on peut acheter.
		$bandeau = $p && $p->is_purchasable() && $p->is_in_stock() ? 1 : 0;
		ob_start();
		?>
<script>
(function () {
	var s = document.currentScript, b = s && s.previousElementSibling;
	if (!b || !b.classList.contains('er-fiche-bande')) { return; }
	var avecBandeau = <?php echo (int) $bandeau; ?>, largeur = window.innerWidth;
	function marges(e) { var c = getComputedStyle(e); return (parseFloat(c.marginTop) || 0) + (parseFloat(c.marginBottom) || 0); }
	function regler() {
		var haut = b.getBoundingClientRect().top + window.scrollY, extra = 0, bandeau = document.querySelector('.er-fiche-bandeau');
		Array.prototype.forEach.call(b.children, function (c) {
			if (!c.querySelector('.woocommerce-product-gallery__image, .er-couverture-typo') && 'SCRIPT' !== c.tagName) { extra += c.offsetHeight + marges(c); }
		});
		var vignettes = b.querySelector('.flex-control-thumbs');
		if (vignettes) { extra += vignettes.offsetHeight + marges(vignettes); }
		b.style.setProperty('--er-bande-haut', Math.round(haut) + 'px');
		b.style.setProperty('--er-bande-extra', Math.round(extra) + 'px');
		b.style.setProperty('--er-bande-bas', (bandeau ? bandeau.offsetHeight : (avecBandeau ? 76 : 0)) + 'px');
		var img = b.querySelector('.woocommerce-product-gallery__image img');
		if (img) {
			var w = +img.getAttribute('data-large_image_width') || +img.getAttribute('width'), h = +img.getAttribute('data-large_image_height') || +img.getAttribute('height');
			if (w && h) {
				b.style.setProperty('--er-couv-ratio', (w / h).toFixed(4));
				b.style.setProperty('--er-couv-max', Math.round(h * 1.15) + 'px');
			}
		}
		b.classList.add('a-l-ecran');
	}
	regler();
	document.addEventListener('DOMContentLoaded', regler);
	window.addEventListener('load', regler);
	if (document.fonts && document.fonts.ready) { document.fonts.ready.then(regler); }
	// Au téléphone, la barre d'adresse qui se replie change la hauteur à chaque défilement : on ne suit que la largeur.
	window.addEventListener('resize', function () { if (window.innerWidth !== largeur) { largeur = window.innerWidth; regler(); } });
})();
</script>
		<?php
		return $html . ob_get_clean();
	},
	10,
	2
);
