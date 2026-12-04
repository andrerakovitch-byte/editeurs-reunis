/**
 * La page du panier (inc/achat.php, PA2) : les trois lignes qui rassurent (le paiement, les quatorze jours, le prix
 * unique) passent sous le récapitulatif, que le bloc de WooCommerce dessine après coup ; elles y reviennent s'il le
 * redessine. Panier vide : elles restent cachées.
 */
( function () {
	'use strict';

	var lignes = document.querySelector( '.er-achat-rassurer' );
	if ( ! lignes || ! window.MutationObserver ) {
		return;
	}
	function ranger() {
		var recap = document.querySelector( '.wc-block-cart__sidebar' );
		if ( recap && lignes.parentNode !== recap ) {
			recap.appendChild( lignes );
		}
		lignes.classList.toggle( 'est-range', !! recap );
	}
	ranger();
	new window.MutationObserver( ranger ).observe( document.querySelector( 'main' ) || document.body, { childList: true, subtree: true } );
}() );
