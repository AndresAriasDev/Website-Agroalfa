<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Seccion "Sobre este producto" de la ficha del producto.
 *  [agroalfa_producto_tabs]  Pestanas: Descripcion (contenido del editor), Beneficios, Composicion.
 *  [agroalfa_producto_ficha] Tabla de datos: Marca, Categoria, Presentacion, Cultivos.
 * Ambos aceptan post_id="123". Solo muestran datos que existen (nunca "por confirmar").
 */

function agroalfa_core_producto_info_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-producto-info', $base . 'producto-info.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/producto-info.css' ) );
	wp_register_script( 'agroalfa-producto-info', $base . 'producto-info.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/producto-info.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_producto_info_assets' );

function agroalfa_core_producto_info_id( $atts, $nombre ) {
	$atts = shortcode_atts( array( 'post_id' => 0 ), $atts, $nombre );
	return (int) $atts['post_id'] ? (int) $atts['post_id'] : (int) get_the_ID();
}

/** Lineas no vacias de un campo de texto (una por linea). */
function agroalfa_core_producto_lineas( $id, $campo ) {
	$lineas = preg_split( '/\r\n|\r|\n/', (string) get_post_meta( $id, $campo, true ) );
	return array_values( array_filter( array_map( 'trim', $lineas ), 'strlen' ) );
}

function agroalfa_core_producto_tabs_shortcode( $atts ) {
	static $en_curso = false;
	$id = agroalfa_core_producto_info_id( $atts, 'agroalfa_producto_tabs' );
	if ( ! $id || $en_curso ) {
		return '';
	}

	$paneles = array();

	// Descripcion: contenido del editor del producto. El guard evita recursion si el shortcode estuviera dentro del propio contenido.
	$en_curso = true;
	$contenido = trim( (string) apply_filters( 'the_content', (string) get_post_field( 'post_content', $id ) ) );
	$en_curso = false;
	if ( '' !== wp_strip_all_tags( $contenido ) ) {
		$paneles['descripcion'] = array( 'Descripción', '<div class="aa-pi__texto">' . $contenido . '</div>' );
	}

	$beneficios = agroalfa_core_producto_lineas( $id, 'beneficios' );
	if ( $beneficios ) {
		$li = '';
		foreach ( $beneficios as $b ) {
			$li .= '<li>' . esc_html( $b ) . '</li>';
		}
		$paneles['beneficios'] = array( 'Beneficios', '<ul class="aa-pi__checks">' . $li . '</ul>' );
	}

	$comp = agroalfa_core_producto_lineas( $id, 'composicion' );
	if ( $comp ) {
		$li = '';
		foreach ( $comp as $linea ) {
			$pos = strpos( $linea, ':' );
			if ( false !== $pos && $pos > 0 && $pos < strlen( $linea ) - 1 ) {
				$li .= '<li class="aa-pi__fila"><span class="aa-pi__k">' . esc_html( trim( substr( $linea, 0, $pos ) ) ) . '</span><span class="aa-pi__v">' . esc_html( trim( substr( $linea, $pos + 1 ) ) ) . '</span></li>';
			} else {
				$li .= '<li class="aa-pi__fila"><span class="aa-pi__k">' . esc_html( $linea ) . '</span></li>';
			}
		}
		$paneles['composicion'] = array( 'Composición', '<ul class="aa-pi__comp">' . $li . '</ul>' );
	}

	if ( ! $paneles ) {
		return '';
	}

	wp_enqueue_style( 'agroalfa-producto-info' );
	$uid = 'aa-pi-' . $id;

	// Una sola pestana: se muestra sin barra.
	if ( 1 === count( $paneles ) ) {
		$p = reset( $paneles );
		return '<div class="aa-pi aa-pi--simple">' . $p[1] . '</div>';
	}

	wp_enqueue_script( 'agroalfa-producto-info' );
	$tabs  = '';
	$cuerpo = '';
	$i     = 0;
	foreach ( $paneles as $clave => $p ) {
		$act     = 0 === $i;
		$tabs   .= '<button type="button" role="tab" class="aa-pi__tab' . ( $act ? ' is-activa' : '' ) . '" id="' . esc_attr( $uid . '-t-' . $clave ) . '" aria-controls="' . esc_attr( $uid . '-p-' . $clave ) . '" aria-selected="' . ( $act ? 'true' : 'false' ) . '" tabindex="' . ( $act ? '0' : '-1' ) . '">' . esc_html( $p[0] ) . '</button>';
		$cuerpo .= '<div role="tabpanel" class="aa-pi__panel' . ( $act ? ' is-activa' : '' ) . '" id="' . esc_attr( $uid . '-p-' . $clave ) . '" aria-labelledby="' . esc_attr( $uid . '-t-' . $clave ) . '">' . $p[1] . '</div>';
		$i++;
	}
	return '<div class="aa-pi" data-aa-pi><div class="aa-pi__lista" role="tablist">' . $tabs . '</div>' . $cuerpo . '</div>';
}
add_shortcode( 'agroalfa_producto_tabs', 'agroalfa_core_producto_tabs_shortcode' );

function agroalfa_core_producto_ficha_shortcode( $atts ) {
	$id = agroalfa_core_producto_info_id( $atts, 'agroalfa_producto_ficha' );
	if ( ! $id ) {
		return '';
	}
	$filas = array();

	$marcas = get_the_terms( $id, 'marca' );
	if ( $marcas && ! is_wp_error( $marcas ) ) {
		$filas['Marca'] = esc_html( $marcas[0]->name );
	}

	// Categoria: el termino mas profundo (subfamilia) o la familia, con enlace.
	$ts = get_the_terms( $id, 'familia' );
	if ( $ts && ! is_wp_error( $ts ) ) {
		$el   = $ts[0];
		$best = -1;
		foreach ( $ts as $t ) {
			$n = count( get_ancestors( $t->term_id, 'familia', 'taxonomy' ) );
			if ( $n > $best ) {
				$best = $n;
				$el   = $t;
			}
		}
		$link = get_term_link( $el );
		$filas['Categoría'] = is_wp_error( $link ) ? esc_html( $el->name ) : '<a href="' . esc_url( $link ) . '">' . esc_html( $el->name ) . '</a>';
	}

	$pres = trim( (string) get_post_meta( $id, 'presentaciones', true ) );
	if ( '' !== $pres ) {
		$filas['Presentación'] = esc_html( preg_replace( '/\s*[\r\n]+\s*/', ', ', $pres ) );
	}

	$cult = get_the_terms( $id, 'cultivo' );
	if ( $cult && ! is_wp_error( $cult ) ) {
		$filas['Cultivos'] = esc_html( implode( ', ', wp_list_pluck( $cult, 'name' ) ) );
	}

	if ( ! $filas ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-producto-info' );
	$html = '<dl class="aa-pf">';
	foreach ( $filas as $k => $v ) {
		$html .= '<div class="aa-pf__fila"><dt>' . esc_html( $k ) . '</dt><dd>' . $v . '</dd></div>'; // $v ya viene escapado.
	}
	return $html . '</dl>';
}
add_shortcode( 'agroalfa_producto_ficha', 'agroalfa_core_producto_ficha_shortcode' );
