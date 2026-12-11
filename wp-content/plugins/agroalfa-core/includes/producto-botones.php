<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Botones de la ficha de producto.
 * Shortcode: [agroalfa_producto_botones]  (opcional: post_id="123")
 *  - Cotizar por WhatsApp: mensaje prellenado con el nombre y el enlace del producto.
 *  - Descargar ficha tecnica (PDF): solo si el producto tiene archivo.
 *
 * Numero de WhatsApp: valor por defecto en agroalfa_core_producto_botones_defecto(); se puede cambiar con:
 * la constante AGROALFA_WHATSAPP (wp-config.php), la opcion agroalfa_producto_botones['whatsapp']
 * (la llenara el panel Agroalfa) o el filtro agroalfa_whatsapp. Sin numero, no sale el boton.
 */

function agroalfa_core_producto_botones_defecto() {
	return array(
		'whatsapp'      => '50582529700',
		'mensaje'       => 'Hola Agroalfa, quiero cotizar *{producto}*. {enlace}',
		'texto_whats'   => 'Cotizar por WhatsApp',
		'texto_ficha'   => 'Descargar ficha técnica (PDF)',
	);
}

/** Ajustes de los botones. Opcion: agroalfa_producto_botones. */
function agroalfa_core_producto_botones_ajustes() {
	$a = wp_parse_args( (array) get_option( 'agroalfa_producto_botones', array() ), agroalfa_core_producto_botones_defecto() );
	if ( defined( 'AGROALFA_WHATSAPP' ) && AGROALFA_WHATSAPP ) {
		$a['whatsapp'] = AGROALFA_WHATSAPP;
	}
	$a['whatsapp'] = preg_replace( '/\D+/', '', (string) apply_filters( 'agroalfa_whatsapp', $a['whatsapp'] ) );
	return $a;
}

function agroalfa_core_producto_botones_assets() {
	wp_register_style( 'agroalfa-producto-botones', AGROALFA_CORE_URL . 'assets/producto-botones.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/producto-botones.css' ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_producto_botones_assets' );

function agroalfa_core_producto_botones_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'post_id' => 0 ), $atts, 'agroalfa_producto_botones' );
	$id   = (int) $atts['post_id'] ? (int) $atts['post_id'] : (int) get_the_ID();
	if ( ! $id ) {
		return '';
	}
	$aj      = agroalfa_core_producto_botones_ajustes();
	$botones = '';

	if ( $aj['whatsapp'] ) {
		$texto = strtr(
			$aj['mensaje'],
			array(
				'{producto}' => get_the_title( $id ),
				'{enlace}'   => get_permalink( $id ),
			)
		);
		$url = 'https://wa.me/' . $aj['whatsapp'] . '?text=' . rawurlencode( $texto );
		$botones .= '<a class="aa-pb__btn aa-pb__btn--whats" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">'
			. '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.700 6.700 0 0 1-3.300-2.900c-.2-.4.2-.4.7-1.300a.5.5 0 0 0 0-.5l-.8-1.800c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.300 3 3 0 0 0-.9 2.200 5.200 5.200 0 0 0 1.100 2.800 11.800 11.800 0 0 0 4.600 4.100c1.700.7 2.400.8 3.200.7a2.700 2.700 0 0 0 1.800-1.300 2.200 2.200 0 0 0 .2-1.300c-.1-.1-.3-.2-.6-.3z"/></svg>'
			. '<span>' . esc_html( $aj['texto_whats'] ) . '</span></a>';
	}

	$ficha = (int) get_post_meta( $id, 'ficha_tecnica', true );
	$pdf   = $ficha ? wp_get_attachment_url( $ficha ) : '';
	if ( $pdf ) {
		$botones .= '<a class="aa-pb__btn aa-pb__btn--ficha" href="' . esc_url( $pdf ) . '" target="_blank" rel="noopener">'
			. '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 4v11m0 0l-4-4m4 4l4-4M5 19h14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. '<span>' . esc_html( $aj['texto_ficha'] ) . '</span></a>';
	}

	if ( '' === $botones ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-producto-botones' );
	return '<div class="aa-pb">' . $botones . '</div>';
}
add_shortcode( 'agroalfa_producto_botones', 'agroalfa_core_producto_botones_shortcode' );
