<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Productos relacionados como carrusel.
 * Shortcode: [agroalfa_productos_relacionados]  (opcional: post_id="123" max="8")
 * Orden de la regla: 1) los elegidos a mano en el campo "relacionados",
 * 2) otros de la misma subfamilia, 3) otros de la misma familia. Nunca el producto actual.
 * Sin titulo (se pone con un modulo de Divi). Si no hay relacionados, no muestra nada.
 * Usa la misma tarjeta del catalogo.
 */

function agroalfa_core_relacionados_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-relacionados', $base . 'relacionados.css', array( 'agroalfa-catalogo' ), filemtime( AGROALFA_CORE_DIR . 'assets/relacionados.css' ) );
	wp_register_script( 'agroalfa-relacionados', $base . 'relacionados.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/relacionados.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_relacionados_assets' );

/** IDs relacionados (con cache corta). */
function agroalfa_core_relacionados_ids( $id, $max ) {
	$clave = 'agroalfa_rel_' . $id . '_' . $max;
	$ids   = get_transient( $clave );
	if ( is_array( $ids ) ) {
		return $ids;
	}

	$ids    = array();
	$manual = get_post_meta( $id, 'relacionados', true );
	if ( is_array( $manual ) ) {
		foreach ( $manual as $m ) {
			$m = (int) $m;
			if ( $m && $m !== $id && 'producto' === get_post_type( $m ) && 'publish' === get_post_status( $m ) ) {
				$ids[] = $m;
			}
		}
	}
	$ids = array_values( array_unique( $ids ) );

	// Completar con la misma subfamilia y luego la misma familia.
	if ( count( $ids ) < $max ) {
		$terminos = get_the_terms( $id, 'familia' );
		$grupos   = array();
		if ( $terminos && ! is_wp_error( $terminos ) ) {
			foreach ( $terminos as $t ) {
				if ( $t->parent ) {
					$grupos['sub'][] = $t->term_id;
					$grupos['fam'][] = $t->parent;
				} else {
					$grupos['fam'][] = $t->term_id;
				}
			}
		}
		foreach ( array( 'sub', 'fam' ) as $nivel ) {
			if ( empty( $grupos[ $nivel ] ) || count( $ids ) >= $max ) {
				continue;
			}
			$mas = get_posts(
				array(
					'post_type'      => 'producto',
					'post_status'    => 'publish',
					'posts_per_page' => $max,
					'post__not_in'   => array_merge( array( $id ), $ids ),
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'tax_query'      => array( array( 'taxonomy' => 'familia', 'field' => 'term_id', 'terms' => array_unique( $grupos[ $nivel ] ), 'include_children' => 'fam' === $nivel ) ),
				)
			);
			$ids = array_merge( $ids, $mas );
		}
	}
	$ids = array_slice( array_values( array_unique( array_map( 'intval', $ids ) ) ), 0, $max );
	set_transient( $clave, $ids, 10 * MINUTE_IN_SECONDS );
	return $ids;
}

/** Carrusel de tarjetas (lo usan relacionados y destacados). */
function agroalfa_core_riel_html( $ids, $etiqueta = 'Productos' ) {
	if ( ! $ids || ! function_exists( 'agroalfa_core_catalogo_tarjeta' ) ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-catalogo' );
	wp_enqueue_style( 'agroalfa-relacionados' );
	wp_enqueue_script( 'agroalfa-relacionados' );

	$ajustes  = agroalfa_core_catalogo_ajustes();
	$tarjetas = '';
	foreach ( $ids as $rid ) {
		$tarjetas .= agroalfa_core_catalogo_tarjeta( $rid, $ajustes );
	}
	$chevron = function ( $d ) {
		return '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	};

	ob_start();
	?>
	<div class="apr apr--rel" data-apr-rel role="region" aria-roledescription="carrusel" aria-label="<?php echo esc_attr( $etiqueta ); ?>">
		<button type="button" class="apr__flecha apr__flecha--prev" data-rel-prev aria-label="Anterior" hidden><?php echo $chevron( 'M15 5l-7 7 7 7' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<ul class="apr__grid apr__riel" data-rel-pista><?php echo $tarjetas; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
		<button type="button" class="apr__flecha apr__flecha--next" data-rel-next aria-label="Siguiente" hidden><?php echo $chevron( 'M9 5l7 7-7 7' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<div class="apr__puntos" data-rel-puntos></div>
	</div>
	<?php
	return ob_get_clean();
}

function agroalfa_core_relacionados_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'post_id' => 0, 'max' => 8 ), $atts, 'agroalfa_productos_relacionados' );
	$id   = (int) $atts['post_id'] ? (int) $atts['post_id'] : (int) get_the_ID();
	if ( ! $id ) {
		return '';
	}
	return agroalfa_core_riel_html( agroalfa_core_relacionados_ids( $id, max( 1, min( 12, (int) $atts['max'] ) ) ), 'Productos relacionados' );
}
add_shortcode( 'agroalfa_productos_relacionados', 'agroalfa_core_relacionados_shortcode' );

/**
 * Productos destacados (Inicio): los marcados con "Destacado" en la ficha, mas recientes primero.
 * Shortcode: [agroalfa_productos_destacados]  (opcional: max="8")
 * Misma tarjeta y mismo carrusel que relacionados; sin titulo. Sin destacados, no muestra nada.
 */
function agroalfa_core_destacados_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'max' => 8 ), $atts, 'agroalfa_productos_destacados' );
	$max  = max( 1, min( 12, (int) $atts['max'] ) );
	$ids  = get_posts(
		array(
			'post_type'      => 'producto',
			'post_status'    => 'publish',
			'posts_per_page' => $max,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_query'     => array( array( 'key' => 'destacado', 'value' => '1' ) ),
		)
	);
	return agroalfa_core_riel_html( $ids, 'Productos destacados' );
}
add_shortcode( 'agroalfa_productos_destacados', 'agroalfa_core_destacados_shortcode' );
