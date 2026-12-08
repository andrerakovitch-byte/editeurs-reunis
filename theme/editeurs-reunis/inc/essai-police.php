<?php
/**
 * L'essai de l'Inter à la place de la Montserrat (André, 9 déc. 2026 : « tu peux montrer ce que donne le site avec
 * l'inter à la place de la montserrat stp »). Sur la bêta seulement : ?police=inter passe tout le site en Inter, et le
 * choix suit la visite d'une page à l'autre (il est gardé dans le navigateur) ; ?police=montserrat revient à la police
 * du site. Rien ne change pour qui n'a pas demandé l'essai.
 *
 * Comment : un petit script lit le choix, charge l'Inter chez Google Fonts et l'annonce sous le nom « Montserrat ».
 * Déclarées après celles du thème, avec les mêmes graisses, ces faces passent devant : chaque texte en Montserrat
 * s'affiche en Inter, sans toucher à une seule règle de la feuille de style. Le script est côté navigateur, donc le
 * cache des pages de Kinsta ne le gêne pas. Si l'Inter est retenue, elle sera servie par le thème, comme la Montserrat.
 *
 * @package editeurs-reunis
 */

defined( 'ABSPATH' ) || exit;

/**
 * Le script, tout en bas de l'en-tête, après les @font-face du thème.
 */
function er_essai_police_script() {
	if ( ! function_exists( 'er_beta' ) || ! er_beta() ) {
		return;
	}
	$css = 'https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,300..700;1,14..32,300..700&display=swap';
	?>
<script id="er-essai-police">
(function () {
	try {
		var q = new URLSearchParams(location.search).get('police');
		if (q === 'inter') { localStorage.setItem('er-police', 'inter'); }
		else if (q === 'montserrat') { localStorage.removeItem('er-police'); }
		if (localStorage.getItem('er-police') !== 'inter') { return; }
		document.documentElement.classList.add('er-police-inter');
		fetch(<?php echo wp_json_encode( $css ); ?>)
			.then(function (r) { return r.text(); })
			.then(function (css) {
				var s = document.createElement('style');
				s.id = 'er-police-inter';
				s.textContent = css.replace(/font-family:\s*'Inter'/g, "font-family: 'Montserrat'");
				document.head.appendChild(s);
			});
		document.addEventListener('DOMContentLoaded', function () {
			var a = document.createElement('a');
			a.className = 'er-essai-police';
			a.href = location.pathname + '?police=montserrat';
			a.innerHTML = 'Essai : l’Inter <span>Revenir à la Montserrat</span>';
			document.body.appendChild(a);
		});
	} catch (e) {}
})();
</script>
<style>
.er-essai-police { position: fixed; left: 16px; bottom: 16px; z-index: 99999; display: flex; gap: 12px; align-items: center; padding: 10px 14px; background: #1C1C1C; color: #FEFCF8; font: 600 11px/1.2 Montserrat, sans-serif; letter-spacing: 0.08em; text-transform: uppercase; text-decoration: none; }
.er-essai-police span { font-weight: 400; text-decoration: underline; text-underline-offset: 3px; }
</style>
	<?php
}
add_action( 'wp_head', 'er_essai_police_script', 99 );
