<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function agroalfa_core_registrar_cpt_producto() {
	register_post_type(
		'producto',
		array(
			'label'        => 'Productos',
			'labels'       => array(
				'name'               => 'Productos',
				'singular_name'      => 'Producto',
				'add_new_item'       => 'Agregar producto',
				'edit_item'          => 'Editar producto',
				'all_items'          => 'Todos los productos',
				'search_items'       => 'Buscar productos',
				'not_found'          => 'No se encontraron productos',
			),
			'public'       => true,
			'has_archive'  => 'productos',
			'rewrite'      => array( 'slug' => 'producto' ),
			'menu_icon'    => 'dashicons-carrot',
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest' => false,
		)
	);
}
add_action( 'init', 'agroalfa_core_registrar_cpt_producto' );
