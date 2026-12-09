<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function agroalfa_core_registrar_cpt_sucursal() {
	register_post_type(
		'sucursal',
		array(
			'label'        => 'Sucursales',
			'labels'       => array(
				'name'               => 'Sucursales',
				'singular_name'      => 'Sucursal',
				'add_new_item'       => 'Agregar sucursal',
				'edit_item'          => 'Editar sucursal',
				'all_items'          => 'Todas las sucursales',
				'search_items'       => 'Buscar sucursales',
				'not_found'          => 'No se encontraron sucursales',
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => true,
			'menu_icon'    => 'dashicons-location',
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => false,
		)
	);
}
add_action( 'init', 'agroalfa_core_registrar_cpt_sucursal' );

/**
 * El título de la sucursal es su nombre: se cambia el texto de ayuda
 * del campo para que quede claro en el escritorio.
 */
function agroalfa_core_titulo_sucursal( $titulo, $post ) {
	if ( 'sucursal' === $post->post_type ) {
		return 'Nombre de la sucursal';
	}
	return $titulo;
}
add_filter( 'enter_title_here', 'agroalfa_core_titulo_sucursal', 10, 2 );
