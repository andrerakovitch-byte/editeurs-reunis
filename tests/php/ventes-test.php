<?php
/**
 * Les ventes reprises de Wix (plugin/er-librairie/inc/ventes.php) : le numéro affiché, et le tableau de bord devant une
 * ligne libre (un livre vendu sur Wix sans fiche ici).
 *
 * @package editeurs-reunis
 */

/**
 * Une commande de test : sa méta, ses lignes, ses modes de livraison.
 *
 * @param array $meta    Les métas.
 * @param array $lignes  Les lignes (chacune avec ou sans livre).
 * @param array $methodes Les identifiants des modes de livraison.
 */
function er_test_commande( $meta = array(), $lignes = array(), $methodes = array() ) {
	return new class( $meta, $lignes, $methodes ) {
		public function __construct( public $meta, public $lignes, public $methodes ) {}
		public function get_meta( $cle ) {
			return $this->meta[ $cle ] ?? '';
		}
		public function get_items() {
			return array_map(
				fn( $livre ) => new class( $livre ) {
					public function __construct( public $livre ) {}
					public function get_product() {
						return $this->livre;
					}
				},
				$this->lignes
			);
		}
		public function get_shipping_methods() {
			return array_map(
				fn( $id ) => new class( $id ) {
					public function __construct( public $id ) {}
					public function get_method_id() {
						return $this->id;
					}
				},
				$this->methodes
			);
		}
	};
}

function test_ventes_le_numero_de_wix_est_celui_qu_on_affiche() {
	egal( '10500', er_ventes_numero_affiche( '572', er_test_commande( array( '_er_numero' => '10500' ) ) ) );
	egal( '572', er_ventes_numero_affiche( '572', er_test_commande() ), 'sans numéro à elle, celui de WooCommerce' );
	egal( '572', er_ventes_numero_affiche( '572', null ), 'sans commande, rien ne change' );
}

function test_ventes_une_ligne_libre_part_par_la_poste() {
	egal( 'envoi', er_tableau_mode( er_test_commande( array(), array( null ), array( 'flat_rate' ) ) ), 'une ligne libre avec un port' );
	egal( 'retrait', er_tableau_mode( er_test_commande( array(), array( null ), array( 'local_pickup' ) ) ) );
	egal( 'billet', er_tableau_mode( er_test_commande( array(), array( null ), array() ) ), 'sans port (un PDF du Вестник)' );
}
