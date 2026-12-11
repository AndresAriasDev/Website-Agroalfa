<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Presentaciones del producto como pildoras.
 * Shortcode: [agroalfa_presentaciones]  (opcional: post_id="123")
 * Lee el campo "presentaciones" ("1 L, 5 L, 20 L"); separa por coma o salto de linea.
 * Si el campo esta vacio no muestra nada.
 */

function agroalfa_core_presentaciones_assets() {
	wp_register_style( 'agroalfa-presentaciones', AGROALFA_CORE_URL . 'assets/presentaciones.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/presentaciones.css' ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_presentaciones_assets' );

function agroalfa_core_presentaciones_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'post_id' => 0 ), $atts, 'agroalfa_presentaciones' );
	$id   = (int) $atts['post_id'] ? (int) $atts['post_id'] : (int) get_the_ID();
	if ( ! $id ) {
		return '';
	}
	$valores = preg_split( '/[,\r\n]+/', (string) get_post_meta( $id, 'presentaciones', true ) );
	$valores = array_values( array_filter( array_map( 'trim', $valores ), 'strlen' ) );
	if ( ! $valores ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-presentaciones' );
	$html = '<ul class="aa-presentaciones">';
	foreach ( $valores as $v ) {
		$html .= '<li class="aa-presentaciones__item">' . esc_html( $v ) . '</li>';
	}
	return $html . '</ul>';
}
add_shortcode( 'agroalfa_presentaciones', 'agroalfa_core_presentaciones_shortcode' );
