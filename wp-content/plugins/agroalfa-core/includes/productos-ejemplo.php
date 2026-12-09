<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Productos de ejemplo para probar el diseño. Se marcan con el prefijo
 * "EJEMPLO:" en el titulo para que se distingan a simple vista y sean
 * faciles de borrar despues. No son datos reales del cliente.
 */
function agroalfa_core_productos_ejemplo() {
	return array(
		array(
			'titulo'   => 'EJEMPLO: Fungicida de ejemplo',
			'familia'  => 'Fungicidas',
			'cultivo'  => 'Café',
			'campos'   => array(
				'presentaciones'       => '1 L, 5 L, 20 L',
				'descripcion_corta'    => 'Producto de ejemplo para probar la ficha de producto.',
				'beneficios'           => "Control preventivo\nFácil aplicación",
				'composicion'          => 'Dato de ejemplo, sin confirmar.',
				'destacado'            => true,
			),
		),
		array(
			'titulo'   => 'EJEMPLO: Fertilizante foliar de ejemplo',
			'familia'  => 'Fertilizantes foliares',
			'cultivo'  => 'Maíz',
			'campos'   => array(
				'presentaciones'       => '1 kg, 25 kg',
				'descripcion_corta'    => 'Producto de ejemplo para probar el filtro por familia y cultivo.',
				'beneficios'           => "Aporta nutrientes de rápida absorción\nUso foliar",
				'composicion'          => 'Dato de ejemplo, sin confirmar.',
				'destacado'            => false,
			),
		),
		array(
			'titulo'   => 'EJEMPLO: Coadyuvante de ejemplo',
			'familia'  => 'Coadyuvantes',
			'cultivo'  => 'Arroz',
			'campos'   => array(
				'presentaciones'       => '1 L',
				'descripcion_corta'    => 'Producto de ejemplo para probar la taxonomía de familia sin subfamilia jerárquica profunda.',
				'beneficios'           => "Mejora la cobertura de la mezcla",
				'composicion'          => 'Dato de ejemplo, sin confirmar.',
				'destacado'            => false,
			),
		),
	);
}

/**
 * Crea los productos de ejemplo si todavia no existen (busca por titulo).
 */
function agroalfa_core_cargar_productos_ejemplo() {
	foreach ( agroalfa_core_productos_ejemplo() as $ejemplo ) {
		$existentes = get_posts(
			array(
				'post_type'      => 'producto',
				'title'          => $ejemplo['titulo'],
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $existentes ) ) {
			continue;
		}

		$id_producto = wp_insert_post(
			array(
				'post_type'   => 'producto',
				'post_title'  => $ejemplo['titulo'],
				'post_status' => 'publish',
			)
		);

		if ( is_wp_error( $id_producto ) || ! $id_producto ) {
			continue;
		}

		wp_set_object_terms( $id_producto, $ejemplo['familia'], 'familia' );
		wp_set_object_terms( $id_producto, $ejemplo['cultivo'], 'cultivo' );

		if ( function_exists( 'update_field' ) ) {
			foreach ( $ejemplo['campos'] as $campo => $valor ) {
				update_field( $campo, $valor, $id_producto );
			}
		}
	}
}

/**
 * Los productos de ejemplo dependen del CPT, las taxonomias, sus terminos
 * y los campos ACF, asi que se cargan al final de la activacion.
 */
function agroalfa_core_activar_productos_ejemplo() {
	require_once AGROALFA_CORE_DIR . 'includes/cpt-producto.php';
	agroalfa_core_registrar_cpt_producto();
	agroalfa_core_cargar_productos_ejemplo();
}
