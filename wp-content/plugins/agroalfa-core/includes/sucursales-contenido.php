<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Las sucursales reales (8 sucursales + planta) no van al repo: viven en
 * includes/sucursales-datos.php, solo en el sitio local (ver .gitignore
 * y docs/contacto-sucursales.md). Sin ese archivo no se carga nada.
 */
function agroalfa_core_sucursales() {
	$ruta_datos = AGROALFA_CORE_DIR . 'includes/sucursales-datos.php';
	if ( ! file_exists( $ruta_datos ) ) {
		return array();
	}
	require_once $ruta_datos;
	return function_exists( 'agroalfa_core_sucursales_datos' ) ? agroalfa_core_sucursales_datos() : array();
}

/**
 * Crea las sucursales si todavía no existen (busca por título).
 * Horario y enlace de mapa quedan vacíos hasta que el cliente los entregue.
 */
function agroalfa_core_cargar_sucursales() {
	foreach ( agroalfa_core_sucursales() as $sucursal ) {
		$existentes = get_posts(
			array(
				'post_type'      => 'sucursal',
				'title'          => $sucursal['nombre'],
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( ! empty( $existentes ) ) {
			continue;
		}

		$id_sucursal = wp_insert_post(
			array(
				'post_type'   => 'sucursal',
				'post_title'  => $sucursal['nombre'],
				'post_status' => 'publish',
			)
		);

		if ( is_wp_error( $id_sucursal ) || ! $id_sucursal ) {
			continue;
		}

		if ( function_exists( 'update_field' ) ) {
			update_field( 'telefono', $sucursal['telefono'], $id_sucursal );
			update_field( 'direccion', $sucursal['direccion'], $id_sucursal );
			update_field( 'tipo', $sucursal['tipo'], $id_sucursal );
			update_field( 'orden', $sucursal['orden'], $id_sucursal );
			update_field( 'enlace_mapa', '', $id_sucursal );
			update_field( 'horario', '', $id_sucursal );
		}
	}
	agroalfa_core_cargar_coordenadas();
}

/**
 * Guarda latitud y longitud en las sucursales que ya existen, si los datos
 * locales las traen (no sobrescribe lo que se haya editado a mano).
 */
function agroalfa_core_cargar_coordenadas() {
	if ( ! function_exists( 'update_field' ) ) {
		return;
	}
	foreach ( agroalfa_core_sucursales() as $sucursal ) {
		if ( ! isset( $sucursal['lat'], $sucursal['lng'] ) ) {
			continue;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'sucursal',
				'title'          => $sucursal['nombre'],
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( empty( $ids ) || get_post_meta( $ids[0], 'latitud', true ) !== '' ) {
			continue;
		}
		update_field( 'latitud', $sucursal['lat'], $ids[0] );
		update_field( 'longitud', $sucursal['lng'], $ids[0] );
	}
}

/**
 * Las sucursales dependen del CPT y de los campos ACF, así que se
 * cargan al final de la activación.
 */
function agroalfa_core_activar_sucursales() {
	require_once AGROALFA_CORE_DIR . 'includes/cpt-sucursal.php';
	agroalfa_core_registrar_cpt_sucursal();
	agroalfa_core_cargar_sucursales();
}
