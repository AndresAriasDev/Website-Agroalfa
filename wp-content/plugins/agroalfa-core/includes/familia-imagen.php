<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function agroalfa_core_familia_meta_propia( $term_id, $clave ) {
	$meta = update_meta_cache( 'term', array( $term_id ) );
	return isset( $meta[ $term_id ][ $clave ][0] ) ? $meta[ $term_id ][ $clave ][0] : '';
}

function agroalfa_core_familia_imagen_heredada( $valor, $term_id, $clave ) {
	if ( null !== $valor || ( 'imagen_fondo' !== $clave && '_imagen_fondo' !== $clave ) ) {
		return $valor;
	}
	if ( is_admin() && ! wp_doing_ajax() ) {
		return $valor;
	}
	$t = get_term( $term_id );
	if ( ! $t instanceof WP_Term || 'familia' !== $t->taxonomy || ! $t->parent || agroalfa_core_familia_meta_propia( $t->term_id, 'imagen_fondo' ) ) {
		return $valor;
	}
	foreach ( get_ancestors( $t->term_id, 'familia', 'taxonomy' ) as $padre ) {
		if ( agroalfa_core_familia_meta_propia( $padre, 'imagen_fondo' ) ) {
			return array( agroalfa_core_familia_meta_propia( $padre, $clave ) );
		}
	}
	return $valor;
}
add_filter( 'get_term_metadata', 'agroalfa_core_familia_imagen_heredada', 10, 3 );

function agroalfa_core_familia_imagen_url($term_id, $tamano = 'full', $respaldo = '' ) {
	$id  = (int) get_term_meta( $term_id, 'imagen_fondo', true );
	$url = $id ? wp_get_attachment_image_url( $id, $tamano ) : '';
	if ( ! $url && $respaldo ) {
		$url = $respaldo;
	}
	if ( ! $url ) {
		$rid = (int) get_option( 'agroalfa_familia_respaldo', 0 );
		$url = $rid ? wp_get_attachment_image_url( $rid, $tamano ) : '';
	}
	return $url ? $url : '';
}

function agroalfa_core_familia_termino_actual() {
	if ( is_tax( 'familia' ) ) {
		$t = get_queried_object();
		return ( $t && ! empty( $t->term_id ) ) ? $t : null;
	}
	return null;
}

function agroalfa_core_familia_imagen_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'tamano' => 'full', 'respaldo' => '' ), $atts, 'agroalfa_familia_imagen' );
	$t    = agroalfa_core_familia_termino_actual();
	return $t ? esc_url( agroalfa_core_familia_imagen_url( $t->term_id, sanitize_key( $atts['tamano'] ), esc_url_raw( $atts['respaldo'] ) ) ) : '';
}
add_shortcode( 'agroalfa_familia_imagen', 'agroalfa_core_familia_imagen_shortcode' );

function agroalfa_core_familia_fondo_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'selector' => '.aa-hero-familia', 'tamano' => 'full', 'respaldo' => '' ), $atts, 'agroalfa_familia_fondo' );
	$t    = agroalfa_core_familia_termino_actual();
	if ( ! $t ) {
		return '';
	}
	$url = agroalfa_core_familia_imagen_url( $t->term_id, sanitize_key( $atts['tamano'] ), esc_url_raw( $atts['respaldo'] ) );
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
add_shortcode( 'agroalfa_familia_fondo', 'agroalfa_core_familia_fondo_shortcode' );

function agroalfa_core_borrar_css_archivos() {
	$base = function_exists( 'et_core_cache_dir' ) ? et_core_cache_dir()->path : WP_CONTENT_DIR . '/et-cache';
	foreach ( array( 'familia', 'cultivo' ) as $taxonomia ) {
		foreach ( (array) glob( $base . '/taxonomy/' . $taxonomia . '/*/et-*' ) as $archivo ) {
			if ( is_file( $archivo ) ) {
				wp_delete_file( $archivo );
			}
		}
	}
}

function agroalfa_core_programar_borrado_css() {
	if ( ! has_action( 'shutdown', 'agroalfa_core_borrar_css_archivos' ) ) {
		add_action( 'shutdown', 'agroalfa_core_borrar_css_archivos' );
	}
}
add_action( 'saved_familia', 'agroalfa_core_programar_borrado_css' );
add_action( 'delete_familia', 'agroalfa_core_programar_borrado_css' );
add_action( 'saved_cultivo', 'agroalfa_core_programar_borrado_css' );
add_action( 'delete_cultivo', 'agroalfa_core_programar_borrado_css' );

function agroalfa_core_borrar_css_por_imagen( $meta_id, $term_id, $clave ) {
	if ( 'imagen_fondo' === $clave ) {
		agroalfa_core_programar_borrado_css();
	}
}
add_action( 'added_term_meta', 'agroalfa_core_borrar_css_por_imagen', 10, 3 );
add_action( 'updated_term_meta', 'agroalfa_core_borrar_css_por_imagen', 10, 3 );
add_action( 'deleted_term_meta', 'agroalfa_core_borrar_css_por_imagen', 10, 3 );

function agroalfa_core_borrar_css_al_actualizar() {
	if ( '1' !== get_option( 'agroalfa_css_archivos_version' ) ) {
		update_option( 'agroalfa_css_archivos_version', '1' );
		agroalfa_core_programar_borrado_css();
	}
}
add_action( 'init', 'agroalfa_core_borrar_css_al_actualizar' );
