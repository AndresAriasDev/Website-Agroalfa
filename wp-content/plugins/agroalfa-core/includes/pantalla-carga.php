<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pantalla de carga: fondo blanco, logo con hojas que se mecen y barra naranja.
 * - Sin JS no se muestra nunca (queda oculta por CSS), asi bots y lectores ven el contenido.
 * - Aparece solo si la carga pasa de ~300 ms, una vez por visita (sessionStorage).
 * - Se quita con fade en DOMContentLoaded, con tope de 2,5 s.
 * - Modo de prueba: agregar ?loader=1 a la URL la muestra siempre, sin esperar 300 ms ni mirar sessionStorage.
 * - El logo sale de assets/loader-logo.svg (SVG inline). Las hojas llevan las clases
 *   agl-h1 y agl-h2 para animarlas.
 */

define( 'AGROALFA_LOADER_OPCION', 'agroalfa_loader_activo' );

/** Ajuste en Ajustes > Generales para activar o desactivar la pantalla de carga. */
function agroalfa_loader_registrar_ajuste() {
	register_setting(
		'general',
		AGROALFA_LOADER_OPCION,
		array(
			'type'              => 'string',
			'default'           => '1',
			'sanitize_callback' => function ( $v ) {
				return $v ? '1' : '0';
			},
		)
	);
	add_settings_field(
		AGROALFA_LOADER_OPCION,
		'Pantalla de carga',
		function () {
			printf(
				'<label><input type="checkbox" name="%1$s" value="1" %2$s> Mostrar la pantalla de carga al abrir el sitio (una vez por visita)</label>',
				esc_attr( AGROALFA_LOADER_OPCION ),
				checked( get_option( AGROALFA_LOADER_OPCION, '1' ), '1', false )
			);
		},
		'general'
	);
}
add_action( 'admin_init', 'agroalfa_loader_registrar_ajuste' );

/** True si hay que imprimir la pantalla de carga en esta peticion. */
function agroalfa_loader_debe_mostrarse() {
	if ( is_admin() || is_customize_preview() || is_feed() || is_embed() ) {
		return false;
	}
	if ( '1' !== get_option( AGROALFA_LOADER_OPCION, '1' ) ) {
		return false;
	}
	// Editor visual de Divi y sus vistas previas.
	if ( isset( $_GET['et_fb'] ) || isset( $_GET['et_pb_preview'] ) || isset( $_GET['PageSpeed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return false;
	}
	if ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() ) {
		return false;
	}
	return true;
}

function agroalfa_loader_logo() {
	static $svg = null;
	if ( null === $svg ) {
		$ruta = AGROALFA_CORE_DIR . 'assets/loader-logo.svg';
		$svg  = is_readable( $ruta ) ? trim( (string) file_get_contents( $ruta ) ) : '';
	}
	return $svg;
}

function agroalfa_loader_imprimir() {
	if ( ! agroalfa_loader_debe_mostrarse() ) {
		return;
	}
	?>
<style id="agl-css">#agl{display:none;position:fixed;inset:0;z-index:2147483647;background:#fff;flex-direction:column;align-items:center;justify-content:center;gap:28px;opacity:1;transition:opacity .4s ease}#agl.on{display:flex}#agl.out{opacity:0;pointer-events:none}#agl .agl-logo{width:min(220px,56vw);line-height:0}#agl .agl-logo svg{width:100%;height:auto;display:block}#agl .agl-h1,#agl .agl-h2{transform-box:fill-box;transform-origin:50% 100%;animation:agl-mece 1.8s ease-in-out infinite}#agl .agl-h2{animation-delay:.25s}#agl .agl-barra{width:min(160px,42vw);height:3px;background:#f2f2f2;border-radius:3px;overflow:hidden}#agl .agl-barra i{display:block;height:100%;width:40%;background:#F98E2B;border-radius:3px;animation:agl-barra 1.3s ease-in-out infinite}@keyframes agl-mece{0%,100%{transform:rotate(-3deg)}50%{transform:rotate(3deg)}}@keyframes agl-barra{0%{transform:translateX(-100%)}100%{transform:translateX(350%)}}@media (prefers-reduced-motion:reduce){#agl,#agl *{animation:none!important;transition:none!important}#agl .agl-barra i{width:100%}}</style>
<div id="agl" role="status" aria-label="Cargando"><div class="agl-logo"><?php echo agroalfa_loader_logo(); // phpcs:ignore WordPress.Security.EscapeOutput ?></div><div class="agl-barra"><i></i></div></div>
<script>(function(){var d=document,e=d.getElementById('agl'),F=<?php echo isset( $_GET['loader'] ) ? 'true' : 'false'; // phpcs:ignore ?>;if(!e)return;if(!F){try{if(sessionStorage.getItem('agl')){e.remove();return}}catch(x){e.remove();return}}var t=setTimeout(function(){e.classList.add('on');try{sessionStorage.setItem('agl','1')}catch(x){}},F?0:300),m=setTimeout(f,F?1800:2500),n=Date.now();function f(){clearTimeout(t);clearTimeout(m);d.removeEventListener('DOMContentLoaded',g);if(!e.classList.contains('on')){e.remove();return}e.classList.add('out');setTimeout(function(){e.remove()},450)}function g(){if(F&&Date.now()-n<1200)setTimeout(f,1200-(Date.now()-n));else f()}if(d.readyState!=='loading')g();else d.addEventListener('DOMContentLoaded',g)})();</script>
	<?php
}
add_action( 'wp_body_open', 'agroalfa_loader_imprimir', 1 );
