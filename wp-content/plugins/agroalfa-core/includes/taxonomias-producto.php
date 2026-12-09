<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function agroalfa_core_registrar_taxonomias_producto() {
	register_taxonomy(
		'familia',
		'producto',
		array(
			'label'             => 'Familias',
			'labels'            => array(
				'name'          => 'Familias',
				'singular_name' => 'Familia',
				'parent_item'   => 'Familia',
				'search_items'  => 'Buscar familia',
				'all_items'     => 'Todas las familias',
				'edit_item'     => 'Editar familia',
				'add_new_item'  => 'Agregar familia',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'familia' ),
			'show_in_rest'      => false,
		)
	);

	register_taxonomy(
		'cultivo',
		'producto',
		array(
			'label'             => 'Cultivos',
			'labels'            => array(
				'name'          => 'Cultivos',
				'singular_name' => 'Cultivo',
				'search_items'  => 'Buscar cultivo',
				'all_items'     => 'Todos los cultivos',
				'edit_item'     => 'Editar cultivo',
				'add_new_item'  => 'Agregar cultivo',
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'cultivo' ),
			'show_in_rest'      => false,
		)
	);

	register_taxonomy(
		'marca',
		'producto',
		array(
			'label'             => 'Marcas',
			'labels'            => array(
				'name'          => 'Marcas',
				'singular_name' => 'Marca',
				'search_items'  => 'Buscar marca',
				'all_items'     => 'Todas las marcas',
				'edit_item'     => 'Editar marca',
				'add_new_item'  => 'Agregar marca',
			),
			'hierarchical'      => false,
			'public'            => true,
			'show_admin_column' => true,
			'rewrite'           => array( 'slug' => 'marca' ),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'init', 'agroalfa_core_registrar_taxonomias_producto' );
