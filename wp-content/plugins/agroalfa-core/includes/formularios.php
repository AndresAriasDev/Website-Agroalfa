<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Formularios de Contacto, Cotizacion y Representacion (fabricantes).
 * Shortcodes: [agroalfa_contacto], [agroalfa_cotizacion producto="..."] y [agroalfa_representacion]
 * El mapa va aparte: [agroalfa_mapa_simple].
 * Envio por AJAX; antispam: honeypot, tiempo minimo, nonce y limite por IP.
 */

const AGROALFA_FORM_MIN_SEGUNDOS = 3;
const AGROALFA_FORM_MAX_POR_HORA = 5;

function agroalfa_core_form_registrar_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-form', $base . 'formularios.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/formularios.css' ) );
	wp_register_script( 'agroalfa-form', $base . 'formularios.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/formularios.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_form_registrar_assets' );

function agroalfa_core_form_firma( $ts ) {
	return hash_hmac( 'sha256', (string) $ts, wp_salt( 'nonce' ) );
}

function agroalfa_core_tipos_producto() {
	return array( 'Insecticidas', 'Herbicidas', 'Fungicidas', 'Nematicidas', 'Bioestimulantes y reguladores', 'Biológicos', 'Coadyuvantes', 'Fertilizantes', 'Otro' );
}

function agroalfa_core_registro_opciones() {
	return array( 'si' => 'Sí', 'no' => 'No', 'no_se' => 'No lo sé' );
}

/** Lista de paises para el formulario de representaciones. */
function agroalfa_core_paises() {
	return array(
		'Alemania', 'Argentina', 'Australia', 'Bélgica', 'Bolivia', 'Brasil', 'Canadá', 'Chile', 'China', 'Colombia', 'Costa Rica', 'Dinamarca',
		'Ecuador', 'El Salvador', 'España', 'Estados Unidos', 'Francia', 'Guatemala', 'Holanda (Países Bajos)', 'Honduras', 'India', 'Israel', 'Italia',
		'Japón', 'México', 'Nicaragua', 'Panamá', 'Paraguay', 'Perú', 'Reino Unido', 'República Dominicana', 'Suiza', 'Turquía', 'Uruguay', 'Venezuela', 'Otro país',
	);
}

function agroalfa_core_form_campo_select( $uid, $nombre, $etiqueta, $placeholder, $opciones ) {
	?>
	<div class="afm__campo">
		<label for="<?php echo esc_attr( $uid . '-' . $nombre ); ?>"><?php echo esc_html( $etiqueta ); ?> <span aria-hidden="true">*</span></label>
		<select id="<?php echo esc_attr( $uid . '-' . $nombre ); ?>" name="<?php echo esc_attr( $nombre ); ?>" required>
			<option value=""><?php echo esc_html( $placeholder ); ?></option>
			<?php foreach ( $opciones as $v => $t ) : ?>
				<option value="<?php echo esc_attr( $v ); ?>"><?php echo esc_html( $t ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<?php
}

function agroalfa_core_form_html( $tipo, $producto = '' ) {
	wp_enqueue_style( 'agroalfa-form' );
	wp_enqueue_script( 'agroalfa-form' );
	wp_localize_script( 'agroalfa-form', 'agroalfaForm', array( 'url' => admin_url( 'admin-ajax.php' ) ) );

	$ts  = time();
	$uid = 'af-' . $tipo . '-' . wp_rand( 100, 999 );
	ob_start();
	?>
	<form class="afm" data-afm novalidate method="post" action="">
		<input type="hidden" name="action" value="agroalfa_enviar_formulario">
		<input type="hidden" name="formulario" value="<?php echo esc_attr( $tipo ); ?>">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'agroalfa_form' ) ); ?>">
		<input type="hidden" name="ts" value="<?php echo (int) $ts; ?>">
		<input type="hidden" name="firma" value="<?php echo esc_attr( agroalfa_core_form_firma( $ts ) ); ?>">
		<?php if ( 'cotizacion' === $tipo ) : ?>
			<input type="hidden" name="producto" value="<?php echo esc_attr( $producto ); ?>">
		<?php endif; ?>
		<div class="afm__trampa" aria-hidden="true"><label>No llenar este campo<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

		<h2 class="afm__titulo"><?php echo 'representacion' === $tipo ? '¿Busca un distribuidor en Nicaragua?' : ( 'cotizacion' === $tipo ? 'Solicitar cotización' : 'Contáctanos' ); ?></h2>
		<?php if ( 'representacion' === $tipo ) : ?>
			<p class="afm__producto">Complete el formulario y nuestro equipo se pondrá en contacto con usted.</p>
		<?php endif; ?>
		<?php if ( 'cotizacion' === $tipo && $producto ) : ?>
			<p class="afm__producto">Producto: <strong><?php echo esc_html( $producto ); ?></strong></p>
		<?php endif; ?>

		<?php if ( 'representacion' === $tipo ) : ?>
		<div class="afm__fila">
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-nombre">Nombre y apellido <span aria-hidden="true">*</span></label>
				<input type="text" id="<?php echo esc_attr( $uid ); ?>-nombre" name="nombre" required maxlength="100" autocomplete="name">
			</div>
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-cargo">Cargo</label>
				<input type="text" id="<?php echo esc_attr( $uid ); ?>-cargo" name="cargo" maxlength="100" autocomplete="organization-title">
			</div>
		</div>
		<div class="afm__fila">
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-empresa">Empresa <span aria-hidden="true">*</span></label>
				<input type="text" id="<?php echo esc_attr( $uid ); ?>-empresa" name="empresa" required maxlength="120" autocomplete="organization">
			</div>
			<?php agroalfa_core_form_campo_select( $uid, 'pais', 'País', 'Seleccione el país', array_combine( agroalfa_core_paises(), agroalfa_core_paises() ) ); ?>
		</div>
		<div class="afm__campo">
			<label for="<?php echo esc_attr( $uid ); ?>-web">Sitio web de la empresa</label>
			<input type="text" id="<?php echo esc_attr( $uid ); ?>-web" name="sitio" maxlength="150" inputmode="url" autocomplete="url" placeholder="www.ejemplo.com">
		</div>
		<div class="afm__fila">
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-correo">Correo electrónico <span aria-hidden="true">*</span></label>
				<input type="email" id="<?php echo esc_attr( $uid ); ?>-correo" name="correo" required maxlength="100" autocomplete="email">
			</div>
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-tel">Teléfono con código de país <span aria-hidden="true">*</span></label>
				<input type="tel" id="<?php echo esc_attr( $uid ); ?>-tel" name="telefono" required maxlength="30" inputmode="tel" autocomplete="tel" placeholder="+1 555 000 0000">
			</div>
		</div>
		<?php
		agroalfa_core_form_campo_select( $uid, 'tipo_producto', 'Tipo de producto', 'Seleccione el tipo', array_combine( agroalfa_core_tipos_producto(), agroalfa_core_tipos_producto() ) );
		agroalfa_core_form_campo_select( $uid, 'registrado', '¿El producto ya está registrado en Nicaragua?', 'Seleccione una opción', agroalfa_core_registro_opciones() );
		?>
		<div class="afm__campo">
			<label for="<?php echo esc_attr( $uid ); ?>-msj">Cuéntenos sobre su línea de productos y lo que busca <span aria-hidden="true">*</span></label>
			<textarea id="<?php echo esc_attr( $uid ); ?>-msj" name="mensaje" rows="4" required maxlength="1500"></textarea>
		</div>
		<div class="afm__campo afm__campo--check">
			<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>-priv" name="privacidad" value="1" required>
			<label for="<?php echo esc_attr( $uid ); ?>-priv">Acepto la <a href="<?php echo esc_url( home_url( '/politica-de-privacidad/' ) ); ?>" target="_blank" rel="noopener">política de privacidad</a> <span aria-hidden="true">*</span></label>
		</div>
		<?php else : ?>
		<div class="afm__campo">
			<label for="<?php echo esc_attr( $uid ); ?>-nombre">Nombre completo <span aria-hidden="true">*</span></label>
			<input type="text" id="<?php echo esc_attr( $uid ); ?>-nombre" name="nombre" required maxlength="100" autocomplete="name">
		</div>
		<div class="afm__fila">
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-tel">Teléfono <span aria-hidden="true">*</span></label>
				<input type="tel" id="<?php echo esc_attr( $uid ); ?>-tel" name="telefono" required maxlength="30" inputmode="tel" autocomplete="tel">
			</div>
			<div class="afm__campo">
				<label for="<?php echo esc_attr( $uid ); ?>-correo">Correo electrónico <span aria-hidden="true">*</span></label>
				<input type="email" id="<?php echo esc_attr( $uid ); ?>-correo" name="correo" required maxlength="100" autocomplete="email">
			</div>
		</div>
		<div class="afm__campo">
			<label for="<?php echo esc_attr( $uid ); ?>-dep">Departamento <span aria-hidden="true">*</span></label>
			<select id="<?php echo esc_attr( $uid ); ?>-dep" name="departamento" required>
				<option value="">Selecciona tu departamento</option>
				<?php foreach ( agroalfa_core_departamentos() as $d ) : ?>
					<option value="<?php echo esc_attr( $d ); ?>"><?php echo esc_html( $d ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="afm__campo">
			<label for="<?php echo esc_attr( $uid ); ?>-msj">Mensaje <span aria-hidden="true">*</span></label>
			<textarea id="<?php echo esc_attr( $uid ); ?>-msj" name="mensaje" rows="4" required maxlength="1500"></textarea>
		</div>
		<?php endif; ?>
		<button type="submit" class="afm__boton"><span class="afm__boton-txt">Enviar</span><span class="afm__spinner" aria-hidden="true"></span></button>
		<p class="afm__estado" role="status" aria-live="polite" data-afm-estado></p>
	</form>
	<?php
	return ob_get_clean();
}

function agroalfa_core_form_con_mapa( $tipo, $atts ) {
	return '<div class="afm-caja">' . agroalfa_core_form_html( $tipo, $atts['producto'] ) . '</div>';
}

function agroalfa_core_contacto_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'producto' => '' ), $atts );
	return agroalfa_core_form_con_mapa( 'contacto', $atts );
}
add_shortcode( 'agroalfa_contacto', 'agroalfa_core_contacto_shortcode' );

function agroalfa_core_cotizacion_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'producto' => '' ), $atts );
	if ( '' === $atts['producto'] && is_singular( 'producto' ) ) {
		$atts['producto'] = get_the_title();
	}
	return agroalfa_core_form_con_mapa( 'cotizacion', $atts );
}
add_shortcode( 'agroalfa_cotizacion', 'agroalfa_core_cotizacion_shortcode' );

function agroalfa_core_representacion_shortcode() {
	return '<div class="afm-caja">' . agroalfa_core_form_html( 'representacion' ) . '</div>';
}
add_shortcode( 'agroalfa_representacion', 'agroalfa_core_representacion_shortcode' );

/* ---------- Recepcion ---------- */

function agroalfa_core_form_error( $msj, $code = 400 ) {
	wp_send_json_error( array( 'mensaje' => $msj ), $code );
}

function agroalfa_core_form_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
}

function agroalfa_core_form_enviar() {
	$ok_generico = array( 'mensaje' => agroalfa_core_ajustes()['exito'] );

	// Honeypot: se responde "exito" para no darle pistas al bot.
	if ( ! empty( $_POST['sitio_web'] ) ) {
		wp_send_json_success( $ok_generico );
	}
	if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'agroalfa_form' ) ) {
		agroalfa_core_form_error( 'La página estuvo abierta mucho tiempo. Recárgala e inténtalo de nuevo.', 403 );
	}
	$ts = (int) ( $_POST['ts'] ?? 0 );
	if ( ! hash_equals( agroalfa_core_form_firma( $ts ), (string) ( $_POST['firma'] ?? '' ) ) ) {
		agroalfa_core_form_error( 'No pudimos validar el envío. Recarga la página.', 403 );
	}
	if ( time() - $ts < AGROALFA_FORM_MIN_SEGUNDOS ) {
		agroalfa_core_form_error( 'Enviaste muy rápido. Espera unos segundos e inténtalo otra vez.', 429 );
	}

	$clave = 'agroalfa_form_' . md5( agroalfa_core_form_ip() );
	$veces = (int) get_transient( $clave );
	if ( $veces >= AGROALFA_FORM_MAX_POR_HORA ) {
		agroalfa_core_form_error( 'Has enviado varias consultas seguidas. Inténtalo de nuevo en un rato.', 429 );
	}

	$tipo = sanitize_key( $_POST['formulario'] ?? '' );
	$tipo = in_array( $tipo, array( 'cotizacion', 'representacion' ), true ) ? $tipo : 'contacto';
	$rep  = 'representacion' === $tipo;
	$d    = array(
		'nombre'       => sanitize_text_field( wp_unslash( $_POST['nombre'] ?? '' ) ),
		'telefono'     => sanitize_text_field( wp_unslash( $_POST['telefono'] ?? '' ) ),
		'correo'       => sanitize_email( wp_unslash( $_POST['correo'] ?? '' ) ),
		'departamento' => sanitize_text_field( wp_unslash( $_POST['departamento'] ?? '' ) ),
		'mensaje'      => sanitize_textarea_field( wp_unslash( $_POST['mensaje'] ?? '' ) ),
		'formulario'   => $tipo,
		'producto'     => 'cotizacion' === $tipo ? sanitize_text_field( wp_unslash( $_POST['producto'] ?? '' ) ) : '',
	);
	if ( $rep ) {
		$d['cargo']         = sanitize_text_field( wp_unslash( $_POST['cargo'] ?? '' ) );
		$d['empresa']       = sanitize_text_field( wp_unslash( $_POST['empresa'] ?? '' ) );
		$d['pais']          = sanitize_text_field( wp_unslash( $_POST['pais'] ?? '' ) );
		$d['sitio']         = esc_url_raw( wp_unslash( $_POST['sitio'] ?? '' ), array( 'http', 'https' ) );
		$d['tipo_producto'] = sanitize_text_field( wp_unslash( $_POST['tipo_producto'] ?? '' ) );
		$d['registrado']    = sanitize_key( $_POST['registrado'] ?? '' );
		$d['departamento']  = $d['pais'];
		if ( '' === $d['sitio'] && ! empty( $_POST['sitio'] ) ) {
			$d['sitio'] = esc_url_raw( 'https://' . ltrim( sanitize_text_field( wp_unslash( $_POST['sitio'] ) ), '/' ), array( 'http', 'https' ) );
		}
	}

	$errores = array();
	if ( mb_strlen( $d['nombre'] ) < 3 ) {
		$errores['nombre'] = 'Escribe tu nombre completo.';
	}
	if ( strlen( preg_replace( '/\D+/', '', $d['telefono'] ) ) < 8 ) {
		$errores['telefono'] = 'Escribe un teléfono válido.';
	}
	if ( ! is_email( $d['correo'] ) ) {
		$errores['correo'] = 'Escribe un correo válido.';
	}
	if ( $rep ) {
		if ( mb_strlen( $d['empresa'] ) < 2 ) {
			$errores['empresa'] = 'Escriba el nombre de la empresa.';
		}
		if ( ! in_array( $d['pais'], agroalfa_core_paises(), true ) ) {
			$errores['pais'] = 'Seleccione un país.';
		}
		if ( ! in_array( $d['tipo_producto'], agroalfa_core_tipos_producto(), true ) ) {
			$errores['tipo_producto'] = 'Seleccione el tipo de producto.';
		}
		if ( ! isset( agroalfa_core_registro_opciones()[ $d['registrado'] ] ) ) {
			$errores['registrado'] = 'Seleccione una opción.';
		}
		if ( empty( $_POST['privacidad'] ) ) {
			$errores['privacidad'] = 'Debe aceptar la política de privacidad para continuar.';
		}
		if ( mb_strlen( $d['mensaje'] ) < 5 ) {
			$errores['mensaje'] = 'Cuéntenos sobre su línea de productos.';
		}
	} else {
		if ( ! in_array( $d['departamento'], agroalfa_core_departamentos(), true ) ) {
			$errores['departamento'] = 'Selecciona un departamento.';
		}
		if ( mb_strlen( $d['mensaje'] ) < 5 ) {
			$errores['mensaje'] = 'Cuéntanos en qué podemos ayudarte.';
		}
	}
	if ( $errores ) {
		wp_send_json_error( array( 'mensaje' => 'Revisa los campos marcados.', 'campos' => $errores ), 422 );
	}

	$id = agroalfa_core_consulta_crear( $d );
	if ( ! $id ) {
		agroalfa_core_form_error( 'No pudimos guardar tu consulta. Inténtalo de nuevo.', 500 );
	}
	set_transient( $clave, $veces + 1, HOUR_IN_SECONDS );

	if ( $rep ) {
		$asunto = 'Nueva solicitud de representación: ' . $d['empresa'] . ' - ' . $d['nombre'];
		$cuerpo = "Nombre: {$d['nombre']}\nCargo: {$d['cargo']}\nEmpresa: {$d['empresa']}\nPaís: {$d['pais']}\nSitio web: {$d['sitio']}\nTeléfono: {$d['telefono']}\nCorreo: {$d['correo']}\nTipo de producto: {$d['tipo_producto']}\nRegistrado en Nicaragua: " . agroalfa_core_registro_opciones()[ $d['registrado'] ] . "\n";
	} else {
		$asunto = ( 'cotizacion' === $tipo ? 'Nueva cotización: ' . $d['producto'] : 'Nueva consulta de contacto' ) . ' - ' . $d['nombre'];
		$cuerpo = "Nombre: {$d['nombre']}\nTeléfono: {$d['telefono']}\nCorreo: {$d['correo']}\nDepartamento: {$d['departamento']}\n";
	}
	if ( $d['producto'] ) {
		$cuerpo .= "Producto: {$d['producto']}\n";
	}
	$cuerpo .= "\nMensaje:\n{$d['mensaje']}\n\nVer en el sitio: " . admin_url( 'post.php?post=' . $id . '&action=edit' );
	wp_mail( agroalfa_core_correo_destino(), $asunto, $cuerpo, array( 'Reply-To: ' . $d['nombre'] . ' <' . $d['correo'] . '>' ) );

	wp_send_json_success( $ok_generico );
}
add_action( 'wp_ajax_agroalfa_enviar_formulario', 'agroalfa_core_form_enviar' );
add_action( 'wp_ajax_nopriv_agroalfa_enviar_formulario', 'agroalfa_core_form_enviar' );
