<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mapa de la Planta a ancho completo: Nicaragua con el pin de la planta y una
 * tarjeta flotante a la izquierda (debajo del mapa en móvil).
 * Shortcode: [agroalfa_mapa_planta]
 * Atributos: etiqueta, titulo, texto, contacto_url, alto (px en escritorio).
 * Reutiliza Leaflet, los mosaicos y mapa-comun.js del mapa de sucursales.
 */

function agroalfa_core_mapa_planta_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-mapa-planta', $base . 'mapa-planta.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/mapa-planta.css' ) );
	wp_register_script( 'agroalfa-mapa-planta', $base . 'mapa-planta.js', array( 'agroalfa-mapa-comun' ), filemtime( AGROALFA_CORE_DIR . 'assets/mapa-planta.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_mapa_planta_assets' );

/** Datos de la planta tomados de la sucursal con tipo "planta"; null si no existe. */
function agroalfa_core_mapa_planta_datos() {
	if ( function_exists( 'agroalfa_core_mapa_datos' ) ) {
		foreach ( agroalfa_core_mapa_datos() as $d ) {
			if ( 'planta' === $d['tipo'] ) {
				return array(
					'nombre'    => $d['nombre'],
					'direccion' => $d['direccion'],
					'lat'       => $d['lat'],
					'lng'       => $d['lng'],
				);
			}
		}
	}
	return null;
}

/** Demás sucursales (puntos grises con nombre); la planta se excluye. */
function agroalfa_core_mapa_planta_otras() {
	$otras = array();
	if ( function_exists( 'agroalfa_core_mapa_datos' ) ) {
		foreach ( agroalfa_core_mapa_datos() as $d ) {
			if ( 'planta' !== $d['tipo'] ) {
				$otras[] = array( 'nombre' => $d['nombre'], 'lat' => $d['lat'], 'lng' => $d['lng'] );
			}
		}
	}
	return $otras;
}

function agroalfa_core_mapa_planta_shortcode( $atts = array() ) {
	$a = shortcode_atts(
		array(
			'etiqueta'     => 'Planta de Fertilizante Agroalfa',
			'titulo'       => 'Formulamos en Nicaragua, para Nicaragua',
			'texto'        => '',
			'contacto_url' => '/contacto/',
			'alto'         => '560',
		),
		$atts,
		'agroalfa_mapa_planta'
	);

	$p = agroalfa_core_mapa_planta_datos();
	if ( null === $p ) {
		return '';
	}
	if ( '' === $a['texto'] ) {
		$lugar      = '' !== $p['direccion'] ? ' en ' . $p['direccion'] . ',' : '';
		$a['texto'] = 'Desde nuestra planta' . $lugar . ' formulamos los fertilizantes que llegan a nuestras sucursales en todo el país. Su ubicación nos conecta con la zona agrícola del occidente y con el puerto de Corinto para el manejo de materias primas.';
	}

	wp_enqueue_style( 'agroalfa-mapa-planta' );
	wp_enqueue_script( 'agroalfa-mapa-planta' );

	$vendor = AGROALFA_CORE_URL . 'assets/vendor/leaflet/';
	$alto   = max( 380, min( 800, (int) $a['alto'] ) );

	ob_start();
	?>
	<div class="amp" data-amp style="--amp-alto:<?php echo (int) $alto; ?>px" data-leaflet-js="<?php echo esc_url( $vendor . 'leaflet.js' ); ?>" data-leaflet-css="<?php echo esc_url( $vendor . 'leaflet.css' ); ?>" data-tiles="<?php echo esc_attr( wp_json_encode( agroalfa_core_mapa_tiles() ) ); ?>" data-planta="<?php echo esc_attr( wp_json_encode( $p ) ); ?>" data-otras="<?php echo esc_attr( wp_json_encode( agroalfa_core_mapa_planta_otras() ) ); ?>">
		<div class="amp__mapa" data-amp-mapa role="region" aria-label="Mapa de ubicación de la planta">
			<span class="amp__skeleton" aria-hidden="true"></span>
		</div>
		<div class="amp__tarjeta">
			<?php if ( '' !== $a['etiqueta'] ) : ?>
				<span class="amp__etiqueta"><?php echo esc_html( $a['etiqueta'] ); ?></span>
			<?php endif; ?>
			<h3 class="amp__titulo"><?php echo esc_html( $a['titulo'] ); ?></h3>
			<p class="amp__texto"><?php echo esc_html( $a['texto'] ); ?></p>
			<div class="amp__botones">
				<a class="amp__btn amp__btn--lleno" data-amp-ruta target="_blank" rel="noopener" href="<?php echo esc_url( 'https://www.google.com/maps/dir/?api=1&destination=' . $p['lat'] . ',' . $p['lng'] ); ?>">Cómo llegar</a>
				<a class="amp__btn" href="<?php echo esc_url( $a['contacto_url'] ); ?>">Contactar</a>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'agroalfa_mapa_planta', 'agroalfa_core_mapa_planta_shortcode' );
