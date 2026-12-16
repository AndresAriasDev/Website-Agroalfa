<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blog con entradas nativas de WordPress.
 * Shortcodes para la plantilla de la entrada (sin titulo de pagina ni imagen, eso lo pone Divi):
 *   [agroalfa_migas]         Inicio > Blog > Categoria > titulo
 *   [agroalfa_entrada_meta]  fecha, autor fijo y minutos de lectura
 *   [agroalfa_compartir]     Facebook, WhatsApp y copiar enlace
 *   [agroalfa_relacionados]  3 entradas de la misma categoria
 */

const AGROALFA_BLOG_AUTOR = 'Equipo técnico Agroalfa';

function agroalfa_core_blog_assets() {
	wp_register_style( 'agroalfa-blog', AGROALFA_CORE_URL . 'assets/blog.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/blog.css' ) );
	wp_register_script( 'agroalfa-blog', AGROALFA_CORE_URL . 'assets/blog.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/blog.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( is_singular( 'post' ) ) {
		wp_enqueue_style( 'agroalfa-blog' );
	}
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_blog_assets' );

/** ID de la entrada actual, o 0 si no se esta viendo una entrada. */
function agroalfa_core_blog_id() {
	$id = is_singular( 'post' ) ? (int) get_queried_object_id() : (int) get_the_ID();
	return $id && 'post' === get_post_type( $id ) ? $id : 0;
}

/** Categoria principal: la primera que no sea la categoria por defecto. */
function agroalfa_core_blog_categoria( $id ) {
	$cats = get_the_category( $id );
	if ( ! $cats ) {
		return null;
	}
	$defecto = (int) get_option( 'default_category' );
	foreach ( $cats as $c ) {
		if ( (int) $c->term_id !== $defecto ) {
			return $c;
		}
	}
	return $cats[0];
}

function agroalfa_core_blog_minutos( $id ) {
	$texto    = wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $id ) ) );
	$palabras = preg_match_all( '/[\p{L}\p{N}]+/u', $texto );
	return max( 1, (int) ceil( $palabras / 200 ) );
}

function agroalfa_core_blog_fecha( $id ) {
	return get_the_date( 'j \d\e F \d\e Y', $id );
}

function agroalfa_core_migas_shortcode() {
	$id = agroalfa_core_blog_id();
	if ( ! $id ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-blog' );
	$blog  = (int) get_option( 'page_for_posts' );
	$items = array(
		array( home_url( '/' ), 'Inicio' ),
		array( $blog ? get_permalink( $blog ) : home_url( '/blog/' ), 'Blog' ),
	);
	$cat = agroalfa_core_blog_categoria( $id );
	if ( $cat ) {
		$items[] = array( get_category_link( $cat ), $cat->name );
	}
	$html = '';
	foreach ( $items as $i ) {
		$html .= '<li><a href="' . esc_url( $i[0] ) . '">' . esc_html( $i[1] ) . '</a></li>';
	}
	$html .= '<li aria-current="page">' . wp_kses( get_the_title( $id ), array() ) . '</li>';
	return '<nav class="agb-migas" aria-label="Migas de pan"><ol>' . $html . '</ol></nav>';
}
add_shortcode( 'agroalfa_migas', 'agroalfa_core_migas_shortcode' );

function agroalfa_core_entrada_meta_shortcode() {
	$id = agroalfa_core_blog_id();
	if ( ! $id ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-blog' );
	return '<div class="agb-meta"><time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( agroalfa_core_blog_fecha( $id ) ) . '</time>'
		. '<span>' . esc_html( AGROALFA_BLOG_AUTOR ) . '</span>'
		. '<span>' . (int) agroalfa_core_blog_minutos( $id ) . ' min de lectura</span></div>';
}
add_shortcode( 'agroalfa_entrada_meta', 'agroalfa_core_entrada_meta_shortcode' );

function agroalfa_core_compartir_shortcode() {
	$id = agroalfa_core_blog_id();
	if ( ! $id ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-blog' );
	wp_enqueue_script( 'agroalfa-blog' );
	$url    = get_permalink( $id );
	$titulo = html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' );
	$fb     = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $url );
	$wa     = 'https://wa.me/?text=' . rawurlencode( $titulo . ' ' . $url );

	$i_fb   = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="currentColor"><path d="M14 8.5V6.8c0-.8.2-1.3 1.4-1.3H17V2.6c-.3 0-1.3-.1-2.4-.1-2.4 0-4.1 1.5-4.1 4.2v1.8H8v3.3h2.5V21H14v-9.2h2.6l.4-3.3h-3z"/></svg>';
	$i_wa   = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.6-4.7A8.5 8.5 0 1 1 8 19.6L3 21z"/><path d="M9 8.8c0 3.400 2.800 6.200 6.200 6.200l.3-1.700-2-.9-.9 1a5 5 0 0 1-2.200-2.200l1-.9-.9-2z"/></svg>';
	$i_link = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.500.5l3-3a5 5 0 0 0-7-7l-1.700 1.700"/><path d="M14 11a5 5 0 0 0-7.500-.5l-3 3a5 5 0 0 0 7 7l1.700-1.700"/></svg>';

	return '<div class="agb-compartir"><span class="agb-compartir__texto">Compartir</span>'
		. '<a href="' . esc_url( $fb ) . '" target="_blank" rel="noopener nofollow">' . $i_fb . '<span>Facebook</span></a>'
		. '<a href="' . esc_url( $wa ) . '" target="_blank" rel="noopener nofollow">' . $i_wa . '<span>WhatsApp</span></a>'
		. '<button type="button" data-agb-copiar="' . esc_url( $url ) . '">' . $i_link . '<span aria-live="polite">Copiar enlace</span></button></div>';
}
add_shortcode( 'agroalfa_compartir', 'agroalfa_core_compartir_shortcode' );

function agroalfa_core_blog_relacionados_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'titulo' => 'Artículos relacionados' ), $atts, 'agroalfa_relacionados' );
	$id   = agroalfa_core_blog_id();
	$cat  = $id ? agroalfa_core_blog_categoria( $id ) : null;
	if ( ! $cat ) {
		return '';
	}
	$posts = get_posts(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 3,
			'post__not_in'        => array( $id ),
			'cat'                 => (int) $cat->term_id,
			'has_password'        => false,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $posts ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-blog' );
	$html = '';
	foreach ( $posts as $p ) {
		$img   = get_the_post_thumbnail( $p, 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) );
		$html .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">'
			. '<span class="agb-rel__img">' . $img . '</span>'
			. '<span class="agb-rel__info"><span class="agb-rel__cat">' . esc_html( $cat->name ) . '</span>'
			. '<span class="agb-rel__titulo">' . wp_kses( get_the_title( $p ), array() ) . '</span>'
			. '<span class="agb-rel__meta">' . esc_html( agroalfa_core_blog_fecha( $p->ID ) ) . ' · ' . (int) agroalfa_core_blog_minutos( $p->ID ) . ' min de lectura</span>'
			. '</span></a></li>';
	}
	$titulo = '' !== $atts['titulo'] ? '<h3 class="agb-rel__encabezado">' . esc_html( $atts['titulo'] ) . '</h3>' : '';
	return '<aside class="agb-rel">' . $titulo . '<ul>' . $html . '</ul></aside>';
}
add_shortcode( 'agroalfa_relacionados', 'agroalfa_core_blog_relacionados_shortcode' );

/** Estilo "Checks verdes" para el bloque Lista del editor. */
function agroalfa_core_blog_estilo_lista() {
	register_block_style( 'core/list', array( 'name' => 'agroalfa-checks', 'label' => 'Checks verdes' ) );

	// Plantilla precargada al crear una entrada nueva.
	$tipo = get_post_type_object( 'post' );
	if ( $tipo ) {
		$tipo->template = array(
			array( 'core/paragraph', array( 'placeholder' => 'Introducción: de qué trata el artículo y por qué le sirve al productor.' ) ),
			array( 'core/heading', array( 'level' => 2, 'placeholder' => 'Primer subtítulo' ) ),
			array( 'core/paragraph', array( 'placeholder' => 'Desarrollo del primer punto.' ) ),
			array( 'core/heading', array( 'level' => 2, 'placeholder' => 'Recomendaciones' ) ),
			array(
				'core/list',
				array( 'className' => 'is-style-agroalfa-checks' ),
				array( array( 'core/list-item', array( 'placeholder' => 'Una recomendación por línea' ) ) ),
			),
			array( 'core/heading', array( 'level' => 2, 'placeholder' => 'Conclusión' ) ),
			array( 'core/paragraph', array( 'placeholder' => 'Cierre del artículo.' ) ),
		);
	}
}
add_action( 'init', 'agroalfa_core_blog_estilo_lista' );

/**
 * Rol "Editor de blog": solo Entradas y Medios.
 * Se crea una vez (no depende de reactivar el plugin).
 */
function agroalfa_core_blog_rol() {
	if ( '1' === get_option( 'agroalfa_rol_blog' ) ) {
		return;
	}
	remove_role( 'editor_blog' );
	add_role(
		'editor_blog',
		'Editor de blog',
		array_fill_keys(
			array(
				'read',
				'upload_files',
				'edit_posts',
				'edit_others_posts',
				'edit_published_posts',
				'edit_private_posts',
				'read_private_posts',
				'publish_posts',
				'delete_posts',
				'delete_others_posts',
				'delete_published_posts',
				'delete_private_posts',
			),
			true
		)
	);
	update_option( 'agroalfa_rol_blog', '1' );
}
add_action( 'init', 'agroalfa_core_blog_rol', 1 );

function agroalfa_core_es_editor_blog() {
	$u = wp_get_current_user();
	return $u && in_array( 'editor_blog', (array) $u->roles, true ) && ! $u->has_cap( 'manage_options' );
}

/**
 * Productos, sucursales y consultas usan los permisos de "post": sin esto el
 * Editor de blog podria verlos y editarlos. Se les cambia el permiso solo para ese rol.
 */
function agroalfa_core_blog_bloquear_tipos( $args, $tipo ) {
	if ( ! empty( $args['_builtin'] ) || in_array( $tipo, array( 'post', 'attachment' ), true ) || ! agroalfa_core_es_editor_blog() ) {
		return $args;
	}
	$args['capability_type'] = array( 'agroalfa_bloqueado', 'agroalfa_bloqueados' );
	$args['map_meta_cap']    = true;
	$args['capabilities']    = array();
	return $args;
}
add_filter( 'register_post_type_args', 'agroalfa_core_blog_bloquear_tipos', 99, 2 );

function agroalfa_core_blog_menu() {
	if ( agroalfa_core_es_editor_blog() ) {
		remove_menu_page( 'tools.php' );
		remove_menu_page( 'edit-comments.php' );
	}
}
add_action( 'admin_menu', 'agroalfa_core_blog_menu', 999 );
