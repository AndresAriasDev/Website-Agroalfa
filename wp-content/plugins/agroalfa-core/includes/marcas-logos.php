<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logos de marcas (issue #13).
 * Shortcodes:
 *  [agroalfa_marcas]         Todas las marcas con productos (pagina de marcas).
 *  [agroalfa_marcas_inicio]  Solo marcas "Destacada" (max. 4), con enlace "ver todas".
 * Solo salen marcas con logo. La pagina de marcas exige productos (hide_empty); la fila del Inicio no.
 */

function agroalfa_core_marcas_html( $solo_destacadas, $url_todas = '' ) {
	$args = array(
		'taxonomy'   => 'marca',
		// En el Inicio se muestran las destacadas aunque aun no tengan productos.
		'hide_empty' => ! $solo_destacadas,
		'orderby'    => 'name',
		'order'      => 'ASC',
		'meta_query' => array(
			array(
				'key'     => 'logo',
				'value'   => '',
				'compare' => '!=',
			),
		),
	);
	if ( $solo_destacadas ) {
		$args['meta_query'][] = array(
			'key'   => 'destacada',
			'value' => '1',
		);
		$args['number'] = 4; // La fila del Inicio muestra maximo 4 logos.
	}

	$terminos = get_terms( $args );
	if ( is_wp_error( $terminos ) || empty( $terminos ) ) {
		return '';
	}

	$items = '';
	foreach ( $terminos as $t ) {
		$id_logo = (int) get_term_meta( $t->term_id, 'logo', true );
		if ( ! $id_logo ) {
			continue;
		}
		$img = wp_get_attachment_image(
			$id_logo,
			'full',
			false,
			array(
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
		if ( ! $img ) {
			continue;
		}
		if ( $t->count > 0 ) {
			$items .= '<li class="agroalfa-marca"><a href="' . esc_url( get_term_link( $t ) ) . '" aria-label="' . esc_attr( $t->name ) . '">' . $img . '</a></li>';
		} else {
			// Sin productos aun: el logo se muestra sin enlace.
			$items .= '<li class="agroalfa-marca"><span class="agroalfa-marca__logo">' . $img . '</span></li>';
		}
	}
	if ( '' === $items ) {
		return '';
	}

	$html  = '<div class="agroalfa-marcas' . ( $solo_destacadas ? ' agroalfa-marcas--inicio' : '' ) . '"><ul class="agroalfa-marcas__lista">' . $items . '</ul>';
	if ( $solo_destacadas && $url_todas ) {
		$html .= '<p class="agroalfa-marcas__todas"><a href="' . esc_url( $url_todas ) . '">Ver todas</a></p>';
	}
	return $html . '</div>';
}

function agroalfa_core_shortcode_marcas() {
	return agroalfa_core_marcas_html( false );
}
add_shortcode( 'agroalfa_marcas', 'agroalfa_core_shortcode_marcas' );

function agroalfa_core_shortcode_marcas_inicio( $atts ) {
	$atts = shortcode_atts( array( 'url' => '/marcas/' ), $atts, 'agroalfa_marcas_inicio' );
	return agroalfa_core_marcas_html( true, home_url( $atts['url'] ) );
}
add_shortcode( 'agroalfa_marcas_inicio', 'agroalfa_core_shortcode_marcas_inicio' );

/**
 * CSS minimo, solo si la pagina usa alguno de los shortcodes.
 * Cada celda reserva su alto (aspect-ratio) para evitar saltos de diseño.
 */
function agroalfa_core_marcas_css() {
	global $post;
	if ( ! $post || ( ! has_shortcode( $post->post_content, 'agroalfa_marcas' ) && ! has_shortcode( $post->post_content, 'agroalfa_marcas_inicio' ) ) ) {
		return;
	}
	echo '<style id="agroalfa-marcas-css">'
		. '.agroalfa-marcas__lista{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:24px;align-items:center}'
		. '.agroalfa-marca a,.agroalfa-marca__logo{display:flex;align-items:center;justify-content:center;aspect-ratio:3/2;padding:12px}'
		. '.agroalfa-marca img{max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain}'
		. '.agroalfa-marcas__todas{text-align:center;margin-top:16px}'
		. '</style>';
}
add_action( 'wp_head', 'agroalfa_core_marcas_css' );
