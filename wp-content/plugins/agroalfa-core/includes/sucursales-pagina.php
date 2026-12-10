<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Página Sucursales: lista a la izquierda, mapa a la derecha y tarjeta
 * flotante de la sucursal seleccionada.
 * Shortcode: [agroalfa_sucursales]
 * Reutiliza los datos y Leaflet del mapa del Inicio (mapa-sucursales.php).
 */

function agroalfa_core_sucursales_pagina_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-sucursales', $base . 'sucursales-pagina.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/sucursales-pagina.css' ) );
	wp_register_script( 'agroalfa-sucursales', $base . 'sucursales-pagina.js', array( 'agroalfa-mapa-comun' ), filemtime( AGROALFA_CORE_DIR . 'assets/sucursales-pagina.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_sucursales_pagina_assets' );

function agroalfa_core_sucursales_pagina_shortcode() {
	if ( ! function_exists( 'agroalfa_core_mapa_datos' ) ) {
		return '';
	}
	$datos = agroalfa_core_mapa_datos();
	if ( empty( $datos ) ) {
		return '';
	}

	wp_enqueue_style( 'agroalfa-sucursales' );
	wp_enqueue_script( 'agroalfa-sucursales' );

	$vendor  = AGROALFA_CORE_URL . 'assets/vendor/leaflet/';
	$inicial = $datos[0];

	ob_start();
	?>
	<div class="asp" data-asp data-leaflet-js="<?php echo esc_url( $vendor . 'leaflet.js' ); ?>" data-leaflet-css="<?php echo esc_url( $vendor . 'leaflet.css' ); ?>" data-tiles="<?php echo esc_attr( wp_json_encode( agroalfa_core_mapa_tiles() ) ); ?>" data-sucursales="<?php echo esc_attr( wp_json_encode( $datos ) ); ?>">
		<ul class="asp__lista">
			<?php foreach ( $datos as $i => $s ) : ?>
				<li>
					<button type="button" class="asp__item<?php echo 0 === $i ? ' is-activo' : ''; ?>" data-id="<?php echo (int) $s['id']; ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>">
						<span class="asp__item-nombre"><?php echo esc_html( $s['nombre'] ); ?></span>
						<svg class="asp__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
					</button>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="asp__mapa-caja">
			<div class="asp__mapa" data-asp-mapa role="region" aria-label="Mapa de sucursales">
				<span class="asp__skeleton" aria-hidden="true"></span>
			</div>
			<div class="asp__tarjeta" aria-live="polite">
				<span class="asp__etiqueta">Sucursal seleccionada</span>
				<strong class="asp__nombre" data-asp-nombre><?php echo esc_html( $inicial['nombre'] ); ?></strong>
				<span class="asp__dir" data-asp-dir><?php echo esc_html( $inicial['direccion'] ); ?></span>
				<span class="asp__tel" data-asp-telnum><?php echo esc_html( $inicial['telefono'] ); ?></span>
				<div class="asp__botones">
					<a class="asp__btn asp__btn--lleno" data-asp-ruta target="_blank" rel="noopener" href="<?php echo esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . $inicial['lat'] . ',' . $inicial['lng'] ); ?>">Cómo llegar</a>
					<a class="asp__btn" data-asp-llamar href="tel:+505<?php echo esc_attr( $inicial['tel'] ); ?>">Llamar</a>
				</div>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'agroalfa_sucursales', 'agroalfa_core_sucursales_pagina_shortcode' );
