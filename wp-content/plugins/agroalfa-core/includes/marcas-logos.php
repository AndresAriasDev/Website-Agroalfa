<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logos de marcas (issue #13).
 * Shortcodes:
 *  [agroalfa_marcas]         Todas las marcas con productos (pagina de marcas).
 *  [agroalfa_marcas_inicio]  Carrusel con TODAS las marcas con logo (flechas, puntos en movil, deslizable y autoplay),
 *                            sin boton: el boton "Ver todas" se arma en Divi.
 * Solo salen marcas con logo. La pagina de marcas exige productos (hide_empty); el carrusel del Inicio no.
 */

function agroalfa_core_marcas_html( $solo_destacadas, $url_todas = '' ) {
	$args = array(
		'taxonomy'   => 'marca',
		// En el carrusel del Inicio salen todas las marcas con logo, aunque aun no tengan productos.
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

	if ( $solo_destacadas ) {
		return agroalfa_core_marcas_carrusel( $items );
	}

	$html  = '<div class="agroalfa-marcas' . ( $solo_destacadas ? ' agroalfa-marcas--inicio' : '' ) . '"><ul class="agroalfa-marcas__lista">' . $items . '</ul>';
	return $html . '</div>';
}

/** Carrusel de marcas del Inicio. */
function agroalfa_core_marcas_carrusel( $items ) {
	wp_enqueue_style( 'agroalfa-marcas-carrusel', AGROALFA_CORE_URL . 'assets/marcas-carrusel.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/marcas-carrusel.css' ) );
	wp_enqueue_script( 'agroalfa-marcas-carrusel', AGROALFA_CORE_URL . 'assets/marcas-carrusel.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/marcas-carrusel.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	$chevron = function ( $d ) {
		return '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	};
	return '<div class="aa-mc" data-aa-mc role="region" aria-roledescription="carrusel" aria-label="Marcas">'
		. '<button type="button" class="aa-mc__flecha aa-mc__flecha--prev" data-mc-prev aria-label="Anterior" hidden>' . $chevron( 'M15 5l-7 7 7 7' ) . '</button>'
		. '<ul class="aa-mc__pista agroalfa-marcas__lista" data-mc-pista>' . $items . '</ul>'
		. '<button type="button" class="aa-mc__flecha aa-mc__flecha--next" data-mc-next aria-label="Siguiente" hidden>' . $chevron( 'M9 5l7 7-7 7' ) . '</button>'
		. '<div class="aa-mc__puntos" data-mc-puntos></div>'
		. '</div>';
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
		. '.agroalfa-marcas .agroalfa-marcas__lista{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:24px}'
		. '.agroalfa-marcas--inicio .agroalfa-marcas__lista{grid-template-columns:repeat(2,1fr);gap:16px}'
		. '@media(min-width:768px){.agroalfa-marcas--inicio .agroalfa-marcas__lista{grid-template-columns:repeat(3,1fr);gap:24px}}'
		. '.agroalfa-marcas .agroalfa-marca{list-style:none;margin:0;padding:0}'
		. '.agroalfa-marcas .agroalfa-marca::marker{content:none}'
		. '.agroalfa-marca a,.agroalfa-marca__logo{display:flex;align-items:center;justify-content:center;aspect-ratio:3/2;padding:12px;box-sizing:border-box}'
		. '.agroalfa-marca img{max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain}'
		. '.agroalfa-marcas--inicio .agroalfa-marca a,.agroalfa-marcas--inicio .agroalfa-marca__logo{background:#fff;border:1px solid #e3e8e5;border-radius:16px;padding:20px;transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease}'
		. '.agroalfa-marcas--inicio .agroalfa-marca img{width:auto;height:52px;max-width:100%;object-fit:contain}'
		. '@media(min-width:768px){.agroalfa-marcas--inicio .agroalfa-marca img{height:60px}}'
		. '@media(hover:hover){.agroalfa-marcas--inicio .agroalfa-marca a:hover{border-color:#00AD69;box-shadow:0 6px 18px rgba(16,40,28,.08);transform:translateY(-2px)}}'
		. '.agroalfa-marcas--inicio .agroalfa-marca a:focus-visible{outline:2px solid #00AD69;outline-offset:2px}'
		. '@media(prefers-reduced-motion:reduce){.agroalfa-marcas--inicio .agroalfa-marca a{transition:none}.agroalfa-marcas--inicio .agroalfa-marca a:hover{transform:none}}'
		. '</style>';
}
add_action( 'wp_head', 'agroalfa_core_marcas_css' );
