<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Imagen de fondo de cada cultivo (campo ACF "imagen_fondo" en la taxonomia Cultivo).
 * Shortcode: [agroalfa_cultivo_fondo selector=".aa-hero-cultivo" respaldo="https://..." tamano="full"]
 * Emite un <style> que pone la imagen del cultivo actual como fondo del elemento indicado
 * (la clase se le pone a la Seccion de la cabecera en Divi). Si el cultivo no tiene imagen
 * usa "respaldo" o, si no, la imagen definida en la opcion agroalfa_cultivo_respaldo (ID de adjunto).
 * Tambien: [agroalfa_cultivo_imagen] devuelve solo la URL.
 */

function agroalfa_core_cultivo_imagen_url( $term_id, $tamano = 'full', $respaldo = '' ) {
	$id  = (int) get_term_meta( $term_id, 'imagen_fondo', true );
	$url = $id ? wp_get_attachment_image_url( $id, $tamano ) : '';
	if ( ! $url && $respaldo ) {
		$url = $respaldo;
	}
	if ( ! $url ) {
		$rid = (int) get_option( 'agroalfa_cultivo_respaldo', 0 );
		$url = $rid ? wp_get_attachment_image_url( $rid, $tamano ) : '';
	}
	return $url ? $url : '';
}

function agroalfa_core_cultivo_termino_actual() {
	if ( is_tax( 'cultivo' ) ) {
		$t = get_queried_object();
		return ( $t && ! empty( $t->term_id ) ) ? $t : null;
	}
	return null;
}

function agroalfa_core_cultivo_imagen_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'tamano' => 'full', 'respaldo' => '' ), $atts, 'agroalfa_cultivo_imagen' );
	$t    = agroalfa_core_cultivo_termino_actual();
	return $t ? esc_url( agroalfa_core_cultivo_imagen_url( $t->term_id, sanitize_key( $atts['tamano'] ), esc_url_raw( $atts['respaldo'] ) ) ) : '';
}
add_shortcode( 'agroalfa_cultivo_imagen', 'agroalfa_core_cultivo_imagen_shortcode' );

function agroalfa_core_cultivo_fondo_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'selector' => '.aa-hero-cultivo', 'tamano' => 'full', 'respaldo' => '' ), $atts, 'agroalfa_cultivo_fondo' );
	$t    = agroalfa_core_cultivo_termino_actual();
	if ( ! $t ) {
		return '';
	}
	$url = agroalfa_core_cultivo_imagen_url( $t->term_id, sanitize_key( $atts['tamano'] ), esc_url_raw( $atts['respaldo'] ) );
	if ( ! $url ) {
		return '';
	}
	$selector = preg_replace( '/[^a-zA-Z0-9_\-\.\# >,]/', '', $atts['selector'] );
	if ( '' === trim( $selector ) ) {
		return '';
	}
	$url = str_replace( array( '"', '\\', ')', '(' ), '', esc_url( $url ) );
	return '<style>' . $selector . '{background-image:url("' . $url . '") !important;background-size:cover !important;background-position:center !important}</style>';
}
add_shortcode( 'agroalfa_cultivo_fondo', 'agroalfa_core_cultivo_fondo_shortcode' );
