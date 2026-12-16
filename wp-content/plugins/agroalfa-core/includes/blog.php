<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const AGROALFA_BLOG_AUTOR = 'Equipo técnico Agroalfa';

function agroalfa_core_blog_assets() {
	wp_register_style( 'agroalfa-blog', AGROALFA_CORE_URL . 'assets/blog.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/blog.css' ) );
	if ( is_singular( 'post' ) ) {
		wp_enqueue_style( 'agroalfa-blog' );
	}
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_blog_assets' );

function agroalfa_core_blog_id() {
	$id = is_singular( 'post' ) ? (int) get_queried_object_id() : (int) get_the_ID();
	return $id && 'post' === get_post_type( $id ) ? $id : 0;
}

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
	$i_fecha = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4.5" width="18" height="17" rx="3"/><path d="M8 2.5v4M16 2.5v4M3 10h18"/></svg>';
	$i_autor = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg>';
	return '<div class="agb-meta"><span class="agb-meta__item">' . $i_fecha . '<time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( agroalfa_core_blog_fecha( $id ) ) . '</time></span>'
		. '<span class="agb-meta__item">' . $i_autor . '<span>' . esc_html( AGROALFA_BLOG_AUTOR ) . '</span></span></div>';
}
add_shortcode( 'agroalfa_entrada_meta', 'agroalfa_core_entrada_meta_shortcode' );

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
	if ( count( $posts ) < 3 ) {
		$posts = array_merge(
			$posts,
			get_posts(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => 3 - count( $posts ),
					'post__not_in'        => array_merge( array( $id ), wp_list_pluck( $posts, 'ID' ) ),
					'has_password'        => false,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			)
		);
	}
	if ( ! $posts ) {
		return '';
	}
	wp_enqueue_style( 'agroalfa-blog' );
	$html = '';
	foreach ( $posts as $p ) {
		$pcat  = has_category( (int) $cat->term_id, $p ) ? $cat : agroalfa_core_blog_categoria( $p->ID );
		$img   = get_the_post_thumbnail( $p, 'thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) );
		$html .= '<li>'
			. '<span class="agb-rel__img">' . $img . '</span>'
			. '<span class="agb-rel__info">' . ( $pcat ? '<a class="agb-rel__cat" href="' . esc_url( get_category_link( $pcat ) ) . '">' . esc_html( $pcat->name ) . '</a>' : '' )
			. '<span class="agb-rel__titulo"><a class="agb-rel__enlace" href="' . esc_url( get_permalink( $p ) ) . '">' . wp_kses( get_the_title( $p ), array() ) . '</a></span>'
			. '<span class="agb-rel__meta">' . esc_html( agroalfa_core_blog_fecha( $p->ID ) ) . '</span>'
			. '</span></li>';
	}
	$titulo = '' !== $atts['titulo'] ? '<h3 class="agb-rel__encabezado">' . esc_html( $atts['titulo'] ) . '</h3>' : '';
	return '<aside class="agb-rel">' . $titulo . '<ul>' . $html . '</ul></aside>';
}
add_shortcode( 'agroalfa_relacionados', 'agroalfa_core_blog_relacionados_shortcode' );

function agroalfa_core_blog_estilo_lista() {
	register_block_style( 'core/list', array( 'name' => 'agroalfa-checks', 'label' => 'Checks verdes' ) );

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

function agroalfa_core_blog_sin_constructor( $tipos ) {
	return is_admin() ? array_values( array_diff( $tipos, array( 'post' ) ) ) : $tipos;
}
add_filter( 'et_builder_post_types', 'agroalfa_core_blog_sin_constructor' );
