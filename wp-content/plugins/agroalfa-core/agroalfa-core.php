<?php
/**
 * Plugin Name:       Agroalfa Core
 * Description:       Codigo a medida del sitio de Agroalfa: tipos de contenido, campos, filtro y formulario de cotizacion.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Creamos Soluciones
 * Text Domain:       agroalfa-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGROALFA_CORE_VERSION', '1.0.0' );
define( 'AGROALFA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGROALFA_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Guarda los grupos de campos de ACF en la carpeta acf-json del plugin,
 * en vez de la carpeta por defecto del tema, para que viajen con el plugin.
 */
function agroalfa_core_acf_json_save_point( $path ) {
	return AGROALFA_CORE_DIR . 'acf-json';
}
add_filter( 'acf/settings/save_json', 'agroalfa_core_acf_json_save_point' );

function agroalfa_core_acf_json_load_point( $paths ) {
	unset( $paths[0] );
	$paths[] = AGROALFA_CORE_DIR . 'acf-json';
	return $paths;
}
add_filter( 'acf/settings/load_json', 'agroalfa_core_acf_json_load_point' );

/**
 * Punto unico de carga de los modulos propios (includes/).
 * Cada issue agrega aqui su archivo cuando corresponda.
 */
function agroalfa_core_load_includes() {
	require_once AGROALFA_CORE_DIR . 'includes/cpt-producto.php';
	require_once AGROALFA_CORE_DIR . 'includes/taxonomias-producto.php';
	require_once AGROALFA_CORE_DIR . 'includes/terminos-producto.php';
	require_once AGROALFA_CORE_DIR . 'includes/productos-ejemplo.php';
	require_once AGROALFA_CORE_DIR . 'includes/cpt-sucursal.php';
	require_once AGROALFA_CORE_DIR . 'includes/sucursales-contenido.php';
	require_once AGROALFA_CORE_DIR . 'includes/mapa-sucursales.php';
	require_once AGROALFA_CORE_DIR . 'includes/sucursales-pagina.php';
	require_once AGROALFA_CORE_DIR . 'includes/mapa-planta.php';
	require_once AGROALFA_CORE_DIR . 'includes/marcas-logos.php';
	require_once AGROALFA_CORE_DIR . 'includes/catalogo-productos.php';
	require_once AGROALFA_CORE_DIR . 'includes/presentaciones.php';
	require_once AGROALFA_CORE_DIR . 'includes/producto-botones.php';
	require_once AGROALFA_CORE_DIR . 'includes/producto-info.php';
	require_once AGROALFA_CORE_DIR . 'includes/productos-relacionados.php';
	require_once AGROALFA_CORE_DIR . 'includes/cultivo-imagen.php';
	require_once AGROALFA_CORE_DIR . 'includes/consultas.php';
	require_once AGROALFA_CORE_DIR . 'includes/formularios-ajustes.php';
	require_once AGROALFA_CORE_DIR . 'includes/formularios.php';
	require_once AGROALFA_CORE_DIR . 'includes/pantalla-carga.php';
	require_once AGROALFA_CORE_DIR . 'includes/blog.php';
}
add_action( 'plugins_loaded', 'agroalfa_core_load_includes' );

/**
 * Al activar el plugin: registra CPT y taxonomias, carga familias,
 * subfamilias y cultivos, crea los productos de ejemplo y las sucursales.
 */
function agroalfa_core_activar() {
	require_once AGROALFA_CORE_DIR . 'includes/taxonomias-producto.php';
	require_once AGROALFA_CORE_DIR . 'includes/terminos-producto.php';
	require_once AGROALFA_CORE_DIR . 'includes/cpt-producto.php';
	require_once AGROALFA_CORE_DIR . 'includes/productos-ejemplo.php';
	require_once AGROALFA_CORE_DIR . 'includes/cpt-sucursal.php';
	require_once AGROALFA_CORE_DIR . 'includes/sucursales-contenido.php';

	agroalfa_core_activar_terminos_producto();
	agroalfa_core_activar_productos_ejemplo();
	agroalfa_core_activar_sucursales();
}
register_activation_hook( __FILE__, 'agroalfa_core_activar' );
