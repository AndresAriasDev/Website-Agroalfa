<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ajustes de los formularios (Consultas > Ajustes): correo de aviso,
 * mensaje de exito y lista de departamentos.
 */

function agroalfa_core_departamentos_defecto() {
	return array(
		'Boaco', 'Carazo', 'Chinandega', 'Chontales', 'Estelí', 'Granada', 'Jinotega', 'León',
		'Madriz', 'Managua', 'Masaya', 'Matagalpa', 'Nueva Segovia', 'Rivas', 'Río San Juan',
		'Costa Caribe Norte (RACCN)', 'Costa Caribe Sur (RACCS)',
	);
}

function agroalfa_core_ajustes_defecto() {
	return array(
		'correo'        => '',
		'exito'         => '¡Gracias! Recibimos tu consulta y te contactaremos pronto.',
		'departamentos' => implode( "\n", agroalfa_core_departamentos_defecto() ),
	);
}

function agroalfa_core_ajustes() {
	return wp_parse_args( (array) get_option( 'agroalfa_formularios', array() ), agroalfa_core_ajustes_defecto() );
}

function agroalfa_core_departamentos() {
	$lista = array_filter( array_map( 'trim', preg_split( '/\R/', agroalfa_core_ajustes()['departamentos'] ) ) );
	return $lista ? array_values( $lista ) : agroalfa_core_departamentos_defecto();
}

/** Correo de destino: el de Ajustes del plugin o, si esta vacio, el de administracion de WordPress. */
function agroalfa_core_correo_destino() {
	$c = agroalfa_core_ajustes()['correo'];
	return is_email( $c ) ? $c : get_option( 'admin_email' );
}

function agroalfa_core_ajustes_menu() {
	add_submenu_page( 'edit.php?post_type=consulta', 'Ajustes de formularios', 'Ajustes', 'manage_options', 'agroalfa-formularios', 'agroalfa_core_ajustes_pagina' );
}
add_action( 'admin_menu', 'agroalfa_core_ajustes_menu' );

function agroalfa_core_ajustes_registrar() {
	register_setting(
		'agroalfa_formularios_grupo',
		'agroalfa_formularios',
		array(
			'sanitize_callback' => function ( $in ) {
				$in = (array) $in;
				$d  = agroalfa_core_ajustes_defecto();
				$deps = array_filter( array_map( 'sanitize_text_field', preg_split( '/\R/', (string) ( $in['departamentos'] ?? '' ) ) ) );
				return array(
					'correo'        => is_email( $in['correo'] ?? '' ) ? sanitize_email( $in['correo'] ) : '',
					'exito'         => sanitize_text_field( $in['exito'] ?? '' ) ?: $d['exito'],
					'departamentos' => $deps ? implode( "\n", $deps ) : $d['departamentos'],
				);
			},
		)
	);
}
add_action( 'admin_init', 'agroalfa_core_ajustes_registrar' );

function agroalfa_core_ajustes_pagina() {
	$a = agroalfa_core_ajustes();
	?>
	<div class="wrap">
		<h1>Ajustes de formularios</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'agroalfa_formularios_grupo' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th><label for="af_correo">Correo que recibe las consultas</label></th>
					<td>
						<input type="email" id="af_correo" name="agroalfa_formularios[correo]" value="<?php echo esc_attr( $a['correo'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<p class="description">Si lo dejas vacío se usa el correo de administración de WordPress (<?php echo esc_html( get_option( 'admin_email' ) ); ?>). Todas las consultas también quedan guardadas en la lista de Consultas.</p>
					</td>
				</tr>
				<tr>
					<th><label for="af_exito">Mensaje al enviar</label></th>
					<td><input type="text" id="af_exito" name="agroalfa_formularios[exito]" value="<?php echo esc_attr( $a['exito'] ); ?>" class="large-text"></td>
				</tr>
				<tr>
					<th><label for="af_deps">Departamentos</label></th>
					<td>
						<textarea id="af_deps" name="agroalfa_formularios[departamentos]" rows="10" class="regular-text"><?php echo esc_textarea( $a['departamentos'] ); ?></textarea>
						<p class="description">Uno por línea. Es la lista del selector “Departamento”.</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr>
		<h2>Cómo usar los formularios</h2>
		<p><code>[agroalfa_contacto]</code> muestra solo el formulario de contacto. <code>[agroalfa_mapa_simple]</code> muestra solo el mapa de sucursales. <code>[agroalfa_cotizacion producto="Nombre"]</code> muestra solo el formulario de cotización (en la ficha de producto toma el nombre automáticamente). Pégalos en un módulo de Código o de Texto de Divi.</p>
	</div>
	<?php
}
