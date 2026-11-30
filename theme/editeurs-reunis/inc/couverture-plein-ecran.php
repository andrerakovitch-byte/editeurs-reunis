<?php
/**
 * La couverture en plein écran, sur la page d'un livre (retenue le 1er déc. 2026, d'après la version C de l'essai de la
 * couverture ; canevas, « La couverture : l'agrandir, voir la 4e »). Un clic sur la couverture de la bande ouvre tout
 * l'écran sur le beige : la couverture et la 4e côte à côte, à la même taille ; celle qu'on regarde est pleine, l'autre
 * pâlit ; on passe de l'une à l'autre d'un clic, aux flèches, au clavier ou par les deux mots du bas ; « Fermer », Échap
 * ou un clic à côté referme. Au téléphone, les deux faces glissent l'une après l'autre. Le zoom de WooCommerce au
 * survol s'efface : on agrandit en cliquant.
 *
 * La 4e est la première image de la galerie du livre. Un livre sans photo (la couverture typographique) n'a pas de
 * plein écran. Le dessin : assets/css/41-couverture-plein-ecran.css.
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
		if ( ! $p || ! $p->get_image_id() || ( function_exists( 'er_couverture_a_remplacer' ) && er_couverture_a_remplacer( $p ) ) ) {
			return;
		}
		$titre   = html_entity_decode( wp_strip_all_tags( $p->get_name() ), ENT_QUOTES, 'UTF-8' );
		$galerie = $p->get_gallery_image_ids();
		$faces   = array();
		foreach ( array_filter( array( $p->get_image_id(), $galerie ? $galerie[0] : 0 ) ) as $k => $id ) {
			$url = wp_get_attachment_image_url( $id, 'full' );
			if ( $url ) {
				$faces[] = array(
					'image' => $url,
					'nom'   => 0 === $k ? __( 'Couverture', 'editeurs-reunis' ) : __( '4e de couverture', 'editeurs-reunis' ),
					/* translators: %s: le titre du livre. */
					'alt'   => sprintf( 0 === $k ? __( 'Couverture de « %s »', 'editeurs-reunis' ) : __( '4e de couverture de « %s »', 'editeurs-reunis' ), $titre ),
				);
			}
		}
		if ( ! $faces ) {
			return;
		}
		?>
<script>
(function () {
	var F = <?php echo wp_json_encode( $faces ); ?>, bande = document.querySelector('.er-fiche-c .er-fiche-bande');
	if (!bande || !F.length) { return; }
	var deux = F.length > 1, n = 0;
	function bouton(t, c) { var b = document.createElement('button'); b.type = 'button'; b.className = c; b.innerHTML = t; return b; }

	var plein = document.createElement('dialog'); plein.className = 'er-plein' + (deux ? ' a-deux-faces' : ''); plein.setAttribute('aria-label', F[0].alt);
	var fermer = bouton(<?php echo wp_json_encode( esc_html__( 'Fermer', 'editeurs-reunis' ) . '&nbsp;×' ); ?>, 'er-plein__fermer');
	var prec = bouton('←', 'er-plein__fleche er-plein__prec'), suiv = bouton('→', 'er-plein__fleche er-plein__suiv');
	prec.setAttribute('aria-label', <?php echo wp_json_encode( __( 'Couverture', 'editeurs-reunis' ) ); ?>); suiv.setAttribute('aria-label', <?php echo wp_json_encode( __( '4e de couverture', 'editeurs-reunis' ) ); ?>);
	var scene = document.createElement('div'); scene.className = 'er-plein__scene';
	var images = F.map(function (f, k) {
		var i = document.createElement('img'); i.src = f.image; i.alt = f.alt; i.className = 'er-plein__face'; i.loading = 'lazy'; i.decoding = 'async';
		i.addEventListener('click', function () { aller(k); });
		scene.appendChild(i); return i;
	});
	var mots = document.createElement('div'); mots.className = 'er-plein__mots';
	var onglets = F.map(function (f, k) { var b = bouton(f.nom, 'er-plein__mot'); b.addEventListener('click', function () { aller(k); }); mots.appendChild(b); return b; });
	plein.appendChild(fermer); plein.appendChild(scene);
	if (deux) { plein.appendChild(prec); plein.appendChild(suiv); plein.appendChild(mots); }
	document.body.appendChild(plein);

	function aller(k, defiler) {
		n = Math.max(0, Math.min(F.length - 1, k));
		images.forEach(function (i, j) { i.classList.toggle('est-active', j === n); });
		onglets.forEach(function (b, j) { b.classList.toggle('est-actif', j === n); b.setAttribute('aria-pressed', j === n ? 'true' : 'false'); });
		prec.disabled = 0 === n; suiv.disabled = F.length - 1 === n;
		// Au téléphone, les faces glissent : on amène celle qu'on regarde.
		if (false !== defiler && scene.scrollWidth > scene.clientWidth) { images[n].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' }); }
	}
	function ouvrir(k) { aller(k, false); if (plein.showModal) { plein.showModal(); } if (scene.scrollWidth > scene.clientWidth) { images[n].scrollIntoView({ block: 'nearest', inline: 'center' }); } }
	fermer.addEventListener('click', function () { plein.close(); });
	prec.addEventListener('click', function () { aller(n - 1); }); suiv.addEventListener('click', function () { aller(n + 1); });
	plein.addEventListener('keydown', function (e) { if ('ArrowLeft' === e.key) { aller(n - 1); } if ('ArrowRight' === e.key) { aller(n + 1); } });
	plein.addEventListener('click', function (e) { if (e.target === plein || e.target === scene) { plein.close(); } });
	// Au téléphone : la face au centre de l'écran devient celle qu'on regarde.
	var minuteur;
	scene.addEventListener('scroll', function () {
		clearTimeout(minuteur);
		minuteur = setTimeout(function () {
			var c = scene.getBoundingClientRect().left + scene.clientWidth / 2, k = 0, d = Infinity;
			images.forEach(function (i, j) { var b = i.getBoundingClientRect(), e = Math.abs(b.left + b.width / 2 - c); if (e < d) { d = e; k = j; } });
			if (k !== n) { aller(k, false); }
		}, 80);
	});

	// Un clic sur la couverture de la bande (ou sur la 4e, dans la galerie) ouvre le plein écran, à cette face-là ; il
	// passe avant la visionneuse et le lien de WooCommerce.
	bande.addEventListener('click', function (e) {
		var cadre = e.target.closest('.woocommerce-product-gallery__image');
		if (!cadre) { return; }
		e.preventDefault(); e.stopPropagation();
		var tous = Array.prototype.slice.call(bande.querySelectorAll('.woocommerce-product-gallery__image'));
		ouvrir(Math.min(F.length - 1, Math.max(0, tous.indexOf(cadre))));
	}, true);
	bande.classList.add('a-plein-ecran');
})();
</script>
		<?php
	},
	21
);
