<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Consultas: CPT interno donde queda guardado cada envio de los formularios,
 * con columnas, filtros, estado (Nueva / Atendida) y exportacion a CSV.
 */

function agroalfa_core_registrar_cpt_consulta() {
	register_post_type(
		'consulta',
		array(
			'label'               => 'Consultas',
			'labels'              => array(
				'name'          => 'Consultas',
				'singular_name' => 'Consulta',
				'all_items'     => 'Todas las consultas',
				'edit_item'     => 'Ver consulta',
				'search_items'  => 'Buscar consultas',
				'not_found'     => 'Aún no hay consultas',
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_icon'           => 'dashicons-email-alt',
			'menu_position'       => 26,
			'supports'            => array( 'title' ),
			'capability_type'     => 'post',
			'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'        => true,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
		)
	);
}
add_action( 'init', 'agroalfa_core_registrar_cpt_consulta' );

function agroalfa_core_consulta_estados() {
	return array(
		'nueva'    => 'Nueva',
		'atendida' => 'Atendida',
	);
}

function agroalfa_core_consulta_tipos() {
	return array( 'contacto' => 'Contacto', 'cotizacion' => 'Cotización', 'representacion' => 'Representación' );
}

function agroalfa_core_consulta_tipo_nombre( $f ) {
	return agroalfa_core_consulta_tipos()[ $f ] ?? 'Contacto';
}

/** Crea la consulta a partir de datos ya validados. Devuelve el ID. */
function agroalfa_core_consulta_crear( array $d ) {
	$id = wp_insert_post(
		array(
			'post_type'    => 'consulta',
			'post_status'  => 'publish',
			'post_title'   => $d['nombre'],
			'post_content' => $d['mensaje'],
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	foreach ( array( 'telefono', 'correo', 'departamento', 'formulario', 'producto' ) as $k ) {
		update_post_meta( $id, $k, $d[ $k ] );
	}
	foreach ( array( 'cargo', 'empresa', 'pais', 'sitio', 'tipo_producto', 'registrado' ) as $k ) {
		if ( ! empty( $d[ $k ] ) ) {
			update_post_meta( $id, $k, $d[ $k ] );
		}
	}
	update_post_meta( $id, 'estado', 'nueva' );
	return (int) $id;
}

/* ---------- Columnas ---------- */

function agroalfa_core_consulta_columnas( $cols ) {
	return array(
		'cb'           => $cols['cb'],
		'title'        => 'Nombre',
		'telefono'     => 'Teléfono',
		'correo'       => 'Correo',
		'departamento' => 'Departamento',
		'formulario'   => 'Formulario',
		'estado'       => 'Estado',
		'date'         => 'Fecha',
	);
}
add_filter( 'manage_consulta_posts_columns', 'agroalfa_core_consulta_columnas' );

function agroalfa_core_consulta_columna( $col, $id ) {
	switch ( $col ) {
		case 'telefono':
		case 'correo':
		case 'departamento':
			echo esc_html( get_post_meta( $id, $col, true ) );
			break;
		case 'formulario':
			$f = get_post_meta( $id, 'formulario', true );
			$p = get_post_meta( $id, 'producto', true );
			echo esc_html( agroalfa_core_consulta_tipo_nombre( $f ) );
			if ( 'representacion' === $f ) {
				$p = get_post_meta( $id, 'empresa', true );
			}
			if ( $p ) {
				echo '<br><small>' . esc_html( $p ) . '</small>';
			}
			break;
		case 'estado':
			$e = get_post_meta( $id, 'estado', true ) ?: 'nueva';
			$s = agroalfa_core_consulta_estados();
			$c = 'nueva' === $e ? '#b45309;background:#fef3c7' : '#047857;background:#d1fae5';
			echo '<span style="padding:2px 10px;border-radius:999px;font-weight:600;color:' . $c . '">' . esc_html( $s[ $e ] ?? $e ) . '</span>';
			break;
	}
}
add_action( 'manage_consulta_posts_custom_column', 'agroalfa_core_consulta_columna', 10, 2 );

function agroalfa_core_consulta_columnas_orden( $cols ) {
	$cols['departamento'] = 'departamento';
	return $cols;
}
add_filter( 'manage_edit-consulta_sortable_columns', 'agroalfa_core_consulta_columnas_orden' );

/* ---------- Filtros del listado ---------- */

function agroalfa_core_consulta_filtros_ui( $post_type ) {
	if ( 'consulta' !== $post_type ) {
		return;
	}
	$est = sanitize_key( $_GET['estado_c'] ?? '' );
	$frm = sanitize_key( $_GET['formulario_c'] ?? '' );
	$del = sanitize_text_field( $_GET['desde'] ?? '' );
	$al  = sanitize_text_field( $_GET['hasta'] ?? '' );
	echo '<select name="estado_c"><option value="">Todos los estados</option>';
	foreach ( agroalfa_core_consulta_estados() as $k => $v ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $est, $k, false ), esc_html( $v ) );
	}
	echo '</select><select name="formulario_c"><option value="">Todos los formularios</option>';
	foreach ( agroalfa_core_consulta_tipos() as $k => $v ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $frm, $k, false ), esc_html( $v ) );
	}
	echo '</select>';
	printf( ' <label>Desde <input type="date" name="desde" value="%s"></label> <label>Hasta <input type="date" name="hasta" value="%s"></label>', esc_attr( $del ), esc_attr( $al ) );
}
add_action( 'restrict_manage_posts', 'agroalfa_core_consulta_filtros_ui' );

function agroalfa_core_consulta_filtros_query( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'consulta' !== $q->get( 'post_type' ) ) {
		return;
	}
	$meta = array();
	if ( ! empty( $_GET['estado_c'] ) ) {
		$meta[] = array( 'key' => 'estado', 'value' => sanitize_key( $_GET['estado_c'] ) );
	}
	if ( ! empty( $_GET['formulario_c'] ) ) {
		$meta[] = array( 'key' => 'formulario', 'value' => sanitize_key( $_GET['formulario_c'] ) );
	}
	if ( $meta ) {
		$q->set( 'meta_query', $meta );
	}
	$fecha = agroalfa_core_consulta_rango( $_GET );
	if ( $fecha ) {
		$q->set( 'date_query', array( $fecha ) );
	}
	if ( 'departamento' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', 'departamento' );
		$q->set( 'orderby', 'meta_value' );
	}
}
add_action( 'pre_get_posts', 'agroalfa_core_consulta_filtros_query' );

function agroalfa_core_consulta_rango( $src ) {
	$r  = array( 'inclusive' => true );
	$ok = false;
	foreach ( array( 'desde' => 'after', 'hasta' => 'before' ) as $k => $op ) {
		$v = sanitize_text_field( $src[ $k ] ?? '' );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) {
			$r[ $op ] = $v;
			$ok       = true;
		}
	}
	return $ok ? $r : null;
}

/* ---------- Ficha de la consulta (solo lectura + estado) ---------- */

function agroalfa_core_consulta_metabox() {
	add_meta_box( 'consulta_datos', 'Datos de la consulta', 'agroalfa_core_consulta_metabox_html', 'consulta', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'agroalfa_core_consulta_metabox' );

function agroalfa_core_consulta_metabox_html( $post ) {
	wp_nonce_field( 'agroalfa_consulta_estado', 'agroalfa_consulta_nonce' );
	$m = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $k, true );
	};
	$estado = $m( 'estado' ) ?: 'nueva';
	echo '<table class="form-table"><tbody>';
	$filas = array(
		'Nombre'       => $post->post_title,
		'Teléfono'     => $m( 'telefono' ),
		'Correo'       => $m( 'correo' ),
		'Departamento' => 'representacion' === $m( 'formulario' ) ? '' : $m( 'departamento' ),
		'Formulario'   => agroalfa_core_consulta_tipo_nombre( $m( 'formulario' ) ),
		'Producto'     => $m( 'producto' ),
		'Empresa'      => $m( 'empresa' ),
		'Cargo'        => $m( 'cargo' ),
		'País'         => $m( 'pais' ),
		'Sitio web'    => $m( 'sitio' ),
		'Tipo de producto' => $m( 'tipo_producto' ),
		'Registrado en Nicaragua' => ( agroalfa_core_registro_opciones()[ $m( 'registrado' ) ] ?? '' ),
		'Mensaje'      => $post->post_content,
		'Recibida'     => get_the_date( 'd/m/Y H:i', $post ),
	);
	foreach ( $filas as $et => $val ) {
		if ( '' === $val ) {
			continue;
		}
		echo '<tr><th>' . esc_html( $et ) . '</th><td>' . nl2br( esc_html( $val ) ) . '</td></tr>';
	}
	echo '<tr><th><label for="estado_consulta">Estado</label></th><td><select name="estado_consulta" id="estado_consulta">';
	foreach ( agroalfa_core_consulta_estados() as $k => $v ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $estado, $k, false ), esc_html( $v ) );
	}
	echo '</select></td></tr></tbody></table>';
}

function agroalfa_core_consulta_guardar( $id ) {
	if ( ! isset( $_POST['agroalfa_consulta_nonce'] ) || ! wp_verify_nonce( $_POST['agroalfa_consulta_nonce'], 'agroalfa_consulta_estado' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$e = sanitize_key( $_POST['estado_consulta'] ?? 'nueva' );
	if ( isset( agroalfa_core_consulta_estados()[ $e ] ) ) {
		update_post_meta( $id, 'estado', $e );
	}
}
add_action( 'save_post_consulta', 'agroalfa_core_consulta_guardar' );

/* ---------- Acciones en lote: marcar atendida / nueva ---------- */

function agroalfa_core_consulta_acciones_lote( $a ) {
	$a['marcar_atendida'] = 'Marcar como atendida';
	$a['marcar_nueva']    = 'Marcar como nueva';
	return $a;
}
add_filter( 'bulk_actions-edit-consulta', 'agroalfa_core_consulta_acciones_lote' );

function agroalfa_core_consulta_acciones_lote_run( $url, $accion, $ids ) {
	if ( in_array( $accion, array( 'marcar_atendida', 'marcar_nueva' ), true ) ) {
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				update_post_meta( $id, 'estado', 'marcar_atendida' === $accion ? 'atendida' : 'nueva' );
			}
		}
	}
	return $url;
}
add_filter( 'handle_bulk_actions-edit-consulta', 'agroalfa_core_consulta_acciones_lote_run', 10, 3 );

/* ---------- Exportar CSV (con filtro por fechas) ---------- */

function agroalfa_core_consulta_export_ui( $which ) {
	global $typenow;
	if ( 'consulta' !== $typenow || 'top' !== $which ) {
		return;
	}
	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action'       => 'agroalfa_exportar_consultas',
				'desde'        => $_GET['desde'] ?? '',
				'hasta'        => $_GET['hasta'] ?? '',
				'estado_c'     => $_GET['estado_c'] ?? '',
				'formulario_c' => $_GET['formulario_c'] ?? '',
			),
			admin_url( 'admin-post.php' )
		),
		'agroalfa_exportar'
	);
	echo '<a class="button button-primary" href="' . esc_url( $url ) . '">Exportar CSV (según filtros)</a>';
}
add_action( 'manage_posts_extra_tablenav', 'agroalfa_core_consulta_export_ui' );

function agroalfa_core_consulta_exportar() {
	if ( ! current_user_can( 'edit_posts' ) || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'agroalfa_exportar' ) ) {
		wp_die( 'No autorizado.' );
	}
	$args = array(
		'post_type'      => 'consulta',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	$meta = array();
	if ( ! empty( $_GET['estado_c'] ) ) {
		$meta[] = array( 'key' => 'estado', 'value' => sanitize_key( $_GET['estado_c'] ) );
	}
	if ( ! empty( $_GET['formulario_c'] ) ) {
		$meta[] = array( 'key' => 'formulario', 'value' => sanitize_key( $_GET['formulario_c'] ) );
	}
	if ( $meta ) {
		$args['meta_query'] = $meta;
	}
	if ( $f = agroalfa_core_consulta_rango( $_GET ) ) {
		$args['date_query'] = array( $f );
	}

	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="consultas-agroalfa-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // BOM para que Excel lea las tildes.
	fputcsv( $out, array( 'Fecha', 'Nombre', 'Teléfono', 'Correo', 'Departamento / País', 'Formulario', 'Producto', 'Empresa', 'Cargo', 'Sitio web', 'Tipo de producto', 'Registrado en Nicaragua', 'Mensaje', 'Estado' ) );
	$estados = agroalfa_core_consulta_estados();
	foreach ( get_posts( $args ) as $p ) {
		$m = function ( $k ) use ( $p ) {
			return agroalfa_core_csv_seguro( (string) get_post_meta( $p->ID, $k, true ) );
		};
		fputcsv(
			$out,
			array(
				get_the_date( 'd/m/Y H:i', $p ),
				agroalfa_core_csv_seguro( $p->post_title ),
				$m( 'telefono' ),
				$m( 'correo' ),
				$m( 'departamento' ),
				agroalfa_core_consulta_tipo_nombre( get_post_meta( $p->ID, 'formulario', true ) ),
				$m( 'producto' ),
				$m( 'empresa' ),
				$m( 'cargo' ),
				$m( 'sitio' ),
				$m( 'tipo_producto' ),
				agroalfa_core_registro_opciones()[ get_post_meta( $p->ID, 'registrado', true ) ] ?? '',
				agroalfa_core_csv_seguro( $p->post_content ),
				$estados[ get_post_meta( $p->ID, 'estado', true ) ?: 'nueva' ] ?? '',
			)
		);
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_agroalfa_exportar_consultas', 'agroalfa_core_consulta_exportar' );

/** Evita inyeccion de formulas al abrir el CSV en Excel. */
function agroalfa_core_csv_seguro( $v ) {
	return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
}

/* ---------- Globito con las consultas nuevas en el menu ---------- */

function agroalfa_core_consultas_nuevas() {
	$q = new WP_Query(
		array(
			'post_type'      => 'consulta',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'estado',
			'meta_value'     => 'nueva',
		)
	);
	return (int) $q->found_posts;
}

function agroalfa_core_consultas_globito() {
	global $menu;
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$n = agroalfa_core_consultas_nuevas();
	if ( ! $n ) {
		return;
	}
	foreach ( $menu as $i => $item ) {
		if ( 'edit.php?post_type=consulta' === $item[2] ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count" aria-hidden="true">' . number_format_i18n( $n ) . '</span><span class="screen-reader-text">' . sprintf( '%d consultas nuevas', $n ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			break;
		}
	}
}
add_action( 'admin_menu', 'agroalfa_core_consultas_globito', 99 );
