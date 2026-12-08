<?php
/**
 * Tema hijo de Divi 5 para Agroalfa.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Cargar el estilo del tema padre (Divi) y, después, el del tema hijo.
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'divi-style', get_template_directory_uri() . '/style.css' );
	wp_enqueue_style(
		'agroalfa-style',
		get_stylesheet_uri(),
		array( 'divi-style' ),
		wp_get_theme()->get( 'Version' )
	);
} );

// Desactivar XML-RPC por completo: no responde a ninguna petición.
add_action( 'init', function () {
	if ( basename( $_SERVER['SCRIPT_NAME'] ?? '' ) === 'xmlrpc.php' ) {
		status_header( 403 );
		exit;
	}
}, 0 );

add_filter( 'xmlrpc_enabled', '__return_false' );

add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

// Quitar los scripts y estilos de emojis de WordPress.
add_action( 'init', function () {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
} );

add_filter( 'tiny_mce_plugins', function ( $plugins ) {
	return array_diff( $plugins, array( 'wpemoji' ) );
} );

add_filter( 'wp_resource_hints', function ( $urls, $relation_type ) {
	if ( 'dns-prefetch' === $relation_type ) {
		$urls = array_diff( wp_list_pluck( $urls, 'href' ), array( 'https://s.w.org' ) );
	}
	return $urls;
}, 10, 2 );
