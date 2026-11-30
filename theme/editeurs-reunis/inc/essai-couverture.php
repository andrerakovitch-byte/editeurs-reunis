<?php
/**
 * L'essai de la couverture sur la page d'un livre (1er déc. 2026 ; canevas, « La couverture : l'agrandir, voir la
 * 4e »). Aujourd'hui, la galerie de WooCommerce : le zoom au survol, de petites vignettes pour passer à la 4e. Quatre
 * façons plus élégantes, essayées sur le site : « ?couverture=a » (ou b, c, d) pose la version
 * (html[data-er-couverture]) et ouvre le sélecteur en bas à gauche (er_pt_essai(), page-type.php) ; le navigateur la
 * retient, « × » revient à la galerie. Rien ne change pour les autres visiteurs.
 *
 * - A : « Retourner le livre » : le livre pivote sur sa tranche et montre sa 4e ;
 * - B : les deux faces : la 4e dépasse derrière la couverture, passe devant au clic ;
 * - C : le plein écran sur le beige : la couverture en grand, la 4e à côté, aux flèches ;
 * - D : une loupe ronde au survol, et « Couverture · 4e de couverture » sous le livre.
 *
 * La 4e est la première image de la galerie du livre. Un livre sans photo (la couverture typographique) garde la
 * galerie. Le dessin : assets/css/41-essai-couverture.css.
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
			'couverture',
			'La couverture de la page d’un livre',
			array(
				'a' => 'Retourner le livre',
				'b' => 'Les deux faces',
				'c' => 'Le plein écran',
				'd' => 'La loupe',
			)
		);
	},
	2
);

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
		$faces   = array();
		$galerie = $p->get_gallery_image_ids();
		foreach ( array_filter( array( $p->get_image_id(), $galerie ? $galerie[0] : 0 ) ) as $k => $id ) {
			$faces[] = array(
				'image' => wp_get_attachment_image_url( $id, 'large' ),
				'grand' => wp_get_attachment_image_url( $id, 'full' ),
				/* translators: %s: le titre du livre. */
				'alt'   => sprintf( 0 === $k ? __( 'Couverture de « %s »', 'editeurs-reunis' ) : __( '4e de couverture de « %s »', 'editeurs-reunis' ), $titre ),
			);
		}
		$faces = array_values( array_filter( $faces, fn( $f ) => $f['image'] ) );
		if ( ! $faces ) {
			return;
		}
		?>
<script>
(function () {
	var F = <?php echo wp_json_encode( $faces ); ?>, bande = document.querySelector('.er-fiche-c .er-fiche-bande');
	if (!bande || !F.length) { return; }
	var r = document.documentElement, deux = F.length > 1;
	function img(f, c) { var i = document.createElement('img'); i.src = f.image; i.alt = f.alt; i.className = c; i.decoding = 'async'; return i; }
	function bouton(t, c) { var b = document.createElement('button'); b.type = 'button'; b.className = c; b.innerHTML = t; return b; }

	// Le livre : la couverture, et la 4e derrière elle (A, B, D) ; la loupe (D).
	var bloc = document.createElement('div'); bloc.className = 'er-couv' + (deux ? ' a-deux-faces' : '');
	var scene = document.createElement('div'); scene.className = 'er-couv__scene';
	var livre = document.createElement('div'); livre.className = 'er-couv__livre';
	var recto = img(F[0], 'er-couv__face er-couv__recto'), verso = deux ? img(F[1], 'er-couv__face er-couv__verso') : null;
	livre.appendChild(recto); if (verso) { livre.appendChild(verso); }
	var loupe = document.createElement('span'); loupe.className = 'er-couv__loupe'; loupe.setAttribute('aria-hidden', 'true');
	livre.appendChild(loupe); scene.appendChild(livre); bloc.appendChild(scene);

	// Les liens sous le livre : « Retourner le livre » (A), « Agrandir » (C), les deux onglets (D).
	var liens = document.createElement('div'); liens.className = 'er-couv__liens';
	var retourner = bouton('Retourner le livre&nbsp;↻', 'er-couv__lien er-couv__retourner'), agrandir = bouton('Agrandir&nbsp;+', 'er-couv__lien er-couv__agrandir');
	var onglets = document.createElement('span'); onglets.className = 'er-couv__onglets';
	var o1 = bouton('Couverture', 'er-couv__onglet est-actif'), o2 = bouton('4e de couverture', 'er-couv__onglet');
	onglets.appendChild(o1); onglets.appendChild(o2);
	if (deux) { liens.appendChild(retourner); liens.appendChild(onglets); }
	liens.appendChild(agrandir); bloc.appendChild(liens);
	bande.insertBefore(bloc, bande.firstChild);

	function v() { return r.getAttribute('data-er-couverture'); }
	function montrer(face) {
		var dos = 'verso' === face && deux;
		bloc.classList.toggle('est-verso', dos);
		o1.classList.toggle('est-actif', !dos); o2.classList.toggle('est-actif', dos);
		retourner.innerHTML = dos ? 'Revoir la couverture&nbsp;↻' : 'Retourner le livre&nbsp;↻';
	}
	retourner.addEventListener('click', function () { montrer(bloc.classList.contains('est-verso') ? 'recto' : 'verso'); });
	o1.addEventListener('click', function () { montrer('recto'); });
	o2.addEventListener('click', function () { montrer('verso'); });
	// B : un clic sur la face de derrière la fait passer devant.
	livre.addEventListener('click', function (e) {
		if ('b' === v() && deux) { montrer(e.target === verso ? 'verso' : (e.target === recto && bloc.classList.contains('est-verso') ? 'recto' : (bloc.classList.contains('est-verso') ? 'verso' : 'recto'))); }
		if ('c' === v()) { ouvrir(bloc.classList.contains('est-verso') ? 1 : 0); }
	});

	// C : le plein écran sur le beige.
	var plein = document.createElement('dialog'); plein.className = 'er-couv__plein'; plein.setAttribute('aria-label', F[0].alt);
	var fermer = bouton('Fermer&nbsp;×', 'er-couv__fermer'), prec = bouton('←', 'er-couv__fleche er-couv__prec'), suiv = bouton('→', 'er-couv__fleche er-couv__suiv');
	prec.setAttribute('aria-label', 'Image précédente'); suiv.setAttribute('aria-label', 'Image suivante');
	var grands = F.map(function (f, k) { var i = img({ image: f.grand, alt: f.alt }, 'er-couv__grand'); i.loading = 'lazy'; i.addEventListener('click', function () { aller(k); }); return i; });
	var scene2 = document.createElement('div'); scene2.className = 'er-couv__plein-scene'; grands.forEach(function (i) { scene2.appendChild(i); });
	var tabs = document.createElement('div'); tabs.className = 'er-couv__onglets er-couv__plein-onglets';
	var t = F.map(function (f, k) { var b = bouton(0 === k ? 'Couverture' : '4e de couverture', 'er-couv__onglet'); b.addEventListener('click', function () { aller(k); }); tabs.appendChild(b); return b; });
	plein.appendChild(fermer); if (deux) { plein.appendChild(prec); plein.appendChild(suiv); }
	plein.appendChild(scene2); if (deux) { plein.appendChild(tabs); }
	document.body.appendChild(plein);
	var n = 0;
	function aller(k) { n = (k + F.length) % F.length; grands.forEach(function (i, j) { i.classList.toggle('est-actif', j === n); }); t.forEach(function (b, j) { b.classList.toggle('est-actif', j === n); }); }
	function ouvrir(k) { aller(k); if (plein.showModal) { plein.showModal(); } }
	agrandir.addEventListener('click', function () { ouvrir(bloc.classList.contains('est-verso') ? 1 : 0); });
	fermer.addEventListener('click', function () { plein.close(); });
	prec.addEventListener('click', function () { aller(n - 1); }); suiv.addEventListener('click', function () { aller(n + 1); });
	plein.addEventListener('keydown', function (e) { if ('ArrowLeft' === e.key) { aller(n - 1); } if ('ArrowRight' === e.key) { aller(n + 1); } });
	plein.addEventListener('click', function (e) { if (e.target === plein) { plein.close(); } });

	// D : la loupe, avec une souris seulement : elle suit le curseur et grossit deux fois et demie l'image entière.
	if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
		livre.addEventListener('mousemove', function (e) {
			if ('d' !== v()) { return; }
			var face = bloc.classList.contains('est-verso') && deux ? verso : recto, b = face.getBoundingClientRect(), Z = 2.5, x = e.clientX - b.left, y = e.clientY - b.top;
			if (x < 0 || y < 0 || x > b.width || y > b.height) { loupe.classList.remove('est-vue'); return; }
			loupe.style.backgroundImage = 'url("' + (deux && face === verso ? F[1].grand : F[0].grand) + '")';
			loupe.style.backgroundSize = (b.width * Z) + 'px ' + (b.height * Z) + 'px';
			loupe.style.backgroundPosition = (75 - x * Z) + 'px ' + (75 - y * Z) + 'px';
			loupe.style.left = (x - 75 + (b.left - livre.getBoundingClientRect().left)) + 'px';
			loupe.style.top = (y - 75 + (b.top - livre.getBoundingClientRect().top)) + 'px';
			loupe.classList.add('est-vue');
		});
		livre.addEventListener('mouseleave', function () { loupe.classList.remove('est-vue'); });
	}
})();
</script>
		<?php
	},
	21
);
