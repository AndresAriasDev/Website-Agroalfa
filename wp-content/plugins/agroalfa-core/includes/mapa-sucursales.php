<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mapa dinámico de sucursales (OpenStreetMap + Leaflet, sin claves).
 * Shortcode: [agroalfa_mapa_sucursales]
 * Leaflet se carga desde assets/vendor solo cuando la sección entra en pantalla.
 */

function agroalfa_core_mapa_datos() {
	$posts = get_posts(
		array(
			'post_type'      => 'sucursal',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => 'orden',
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
		)
	);

	$datos = array();
	foreach ( $posts as $p ) {
		$lat = get_post_meta( $p->ID, 'latitud', true );
		$lng = get_post_meta( $p->ID, 'longitud', true );
		if ( '' === $lat || '' === $lng ) {
			continue;
		}
		$tel = (string) get_post_meta( $p->ID, 'telefono', true );
		$datos[] = array(
			'id'        => $p->ID,
			'nombre'    => $p->post_title,
			'direccion' => wp_strip_all_tags( (string) get_post_meta( $p->ID, 'direccion', true ) ),
			'telefono'  => $tel,
			'tel'       => preg_replace( '/\D+/', '', $tel ),
			'tipo'      => (string) get_post_meta( $p->ID, 'tipo', true ),
			'matriz'    => false !== stripos( $p->post_title, 'matriz' ),
			'lat'       => (float) $lat,
			'lng'       => (float) $lng,
		);
	}
	return $datos;
}

/**
 * Proveedor de mosaicos del mapa. Por defecto OpenStreetMap; se puede cambiar
 * con el filtro 'agroalfa_core_mapa_tiles' (por ejemplo a CARTO) sin tocar el JS.
 */
function agroalfa_core_mapa_tiles() {
	return apply_filters(
		'agroalfa_core_mapa_tiles',
		array(
			'url'         => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
			'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
			'maxZoom'     => 18,
		)
	);
}

function agroalfa_core_mapa_registrar_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-mapa', $base . 'mapa-sucursales.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/mapa-sucursales.css' ) );
	wp_register_script( 'agroalfa-mapa-comun', $base . 'mapa-comun.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/mapa-comun.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_register_script( 'agroalfa-mapa', $base . 'mapa-sucursales.js', array( 'agroalfa-mapa-comun' ), filemtime( AGROALFA_CORE_DIR . 'assets/mapa-sucursales.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_mapa_registrar_assets' );

function agroalfa_core_mapa_shortcode( $atts = array(), $content = "", $tag = "" ) {
	$simple = "agroalfa_mapa_simple" === $tag;
	$datos = agroalfa_core_mapa_datos();
	if ( empty( $datos ) ) {
		return '';
	}

	wp_enqueue_style( 'agroalfa-mapa' );
	wp_enqueue_script( 'agroalfa-mapa' );

	$vendor   = AGROALFA_CORE_URL . 'assets/vendor/leaflet/';
	$inicial  = $datos[0];
	foreach ( $datos as $d ) {
		if ( $simple && $d["matriz"] ) {
			$inicial = $d;
			break;
		}
	}

	ob_start();
	?>
	<div class="agm<?php echo $simple ? " agm--simple" : ""; ?>" data-agm<?php echo $simple ? " data-agm-simple" : ""; ?> data-leaflet-js="<?php echo esc_url( $vendor . 'leaflet.js' ); ?>" data-leaflet-css="<?php echo esc_url( $vendor . 'leaflet.css' ); ?>" data-tiles="<?php echo esc_attr( wp_json_encode( agroalfa_core_mapa_tiles() ) ); ?>" data-sucursales="<?php echo esc_attr( wp_json_encode( $datos ) ); ?>">
		<div class="agm__cuerpo">
			<div class="agm__mapa" data-agm-mapa role="region" aria-label="Mapa de sucursales">
				<span class="agm__skeleton" aria-hidden="true"></span>
			</div>
			<?php if ( ! $simple ) : ?>
			<div class="agm__lista-caja">
				<ul class="agm__lista" data-agm-lista>
					<?php foreach ( $datos as $i => $s ) : ?>
						<li>
							<button type="button" class="agm__item<?php echo 0 === $i ? ' is-activo' : ''; ?><?php echo $s['matriz'] ? ' agm__item--matriz' : ''; ?>" data-id="<?php echo (int) $s['id']; ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>">
								<span class="agm__punto" aria-hidden="true"></span>
								<span class="agm__item-nombre"><?php echo esc_html( $s['nombre'] ); ?></span>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>
		</div>
		<div class="agm__barra" data-agm-barra aria-live="polite">
			<strong class="agm__barra-nombre" data-agm-nombre><?php echo esc_html( $inicial['nombre'] ); ?></strong>
			<span class="agm__barra-dir" data-agm-dir><?php echo esc_html( $inicial['direccion'] ); ?></span>
			<a class="agm__barra-tel" data-agm-tel href="tel:+505<?php echo esc_attr( $inicial['tel'] ); ?>"><svg class="agm__tel-ico" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25c1.1.37 2.3.57 3.6.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.6 21 3 13.4 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg><span data-agm-telnum><?php echo esc_html( $inicial['telefono'] ); ?></span></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'agroalfa_mapa_sucursales', 'agroalfa_core_mapa_shortcode' );
/* Variante para Contacto: solo mapa con pines; la ficha aparece al tocar un pin. */
add_shortcode( 'agroalfa_mapa_simple', 'agroalfa_core_mapa_shortcode' );
