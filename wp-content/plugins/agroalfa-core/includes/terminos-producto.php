<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Clasificacion oficial del cliente (ver docs/productos.md). Esta lista manda.
 */
function agroalfa_core_familias_producto() {
	return array(
		'Protección de cultivos'              => array(
			'Insecticidas',
			'Herbicidas',
			'Fungicidas',
			'Bactericidas',
			'Nematicidas',
			'Rodenticidas',
			'Molusquicidas',
		),
		'Nutrición vegetal'                   => array(
			'Fertilizantes edáficos',
			'Fertilizantes foliares',
			'Fertilizantes hidrosolubles',
			'Fertilizantes nitrogenados',
			'Fertilizantes fosfatados',
			'Fertilizantes potásicos',
			'Nutricionales',
			'Orgánicos',
			'Enmiendas',
		),
		'Bioestimulación y regulación vegetal' => array(
			'Fitohormonas',
			'Hormonales',
			'Reguladores de crecimiento',
		),
		'Productos biológicos'                => array(
			'Biológicos',
		),
		'Coadyuvantes y especialidades'       => array(
			'Coadyuvantes',
			'Reguladores de pH',
			'Aditivos',
			'Protectores solares',
		),
		'Maquinaria y equipos'                => array(
			'Equipos de preparación de suelos',
			'Equipos de pulverización',
			'Equipos de siembra',
			'Equipos de cosecha',
			'Repuestos agrícolas',
		),
	);
}

/**
 * Cultivos del diseño aprobado (ver docs/productos.md).
 */
function agroalfa_core_cultivos_producto() {
	return array(
		'Café',
		'Maíz',
		'Arroz',
		'Maní',
		'Tabaco',
		'Hortalizas',
	);
}

/**
 * Crea las familias, subfamilias y cultivos si todavia no existen.
 * No duplica: revisa por nombre antes de insertar.
 */
function agroalfa_core_cargar_terminos_producto() {
	foreach ( agroalfa_core_familias_producto() as $familia => $subfamilias ) {
		$termino_familia = term_exists( $familia, 'familia' );
		if ( ! $termino_familia ) {
			$termino_familia = wp_insert_term( $familia, 'familia' );
		}

		if ( is_wp_error( $termino_familia ) ) {
			continue;
		}

		$id_familia = is_array( $termino_familia ) ? $termino_familia['term_id'] : $termino_familia;

		foreach ( $subfamilias as $subfamilia ) {
			if ( ! term_exists( $subfamilia, 'familia' ) ) {
				wp_insert_term( $subfamilia, 'familia', array( 'parent' => $id_familia ) );
			}
		}
	}

	foreach ( agroalfa_core_cultivos_producto() as $cultivo ) {
		if ( ! term_exists( $cultivo, 'cultivo' ) ) {
			wp_insert_term( $cultivo, 'cultivo' );
		}
	}
}

/**
 * Al activar el plugin hay que registrar las taxonomias antes de poder
 * insertar terminos, porque 'init' todavia no corrio en ese momento.
 */
function agroalfa_core_activar_terminos_producto() {
	require_once AGROALFA_CORE_DIR . 'includes/taxonomias-producto.php';
	agroalfa_core_registrar_taxonomias_producto();
	agroalfa_core_cargar_terminos_producto();
	flush_rewrite_rules();
}
