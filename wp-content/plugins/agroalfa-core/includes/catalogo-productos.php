<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Catalogo de productos (issue #9).
 * Shortcode: [agroalfa_productos]  (opcional: por_pagina="12" orden="recientes|nombre")
 *
 * - Filtro por familia (categoria) y cultivo, con contadores y "Limpiar filtros".
 * - Funciona sin JavaScript (GET con la URL compartible) y mejora con AJAX.
 * - Los textos y valores por defecto salen de agroalfa_core_catalogo_ajustes(),
 *   listos para conectarse al futuro panel "Agroalfa".
 */

/**
 * Ajustes del catalogo. Opcion: agroalfa_catalogo (la llenara el panel Agroalfa).
 */
function agroalfa_core_catalogo_ajustes_defecto() {
	return array(
		'por_pagina'       => 12,
		'orden'            => 'recientes', // recientes | nombre
		'titulo_familia'   => 'Categoría',
		'titulo_cultivo'   => 'Cultivo',
		'texto_limpiar'    => 'Limpiar filtros',
		'texto_boton'      => 'Ver detalles',
		'texto_filtros'    => 'Filtros',
		'texto_vacio'      => 'No encontramos productos con esos filtros',
		'texto_asesoria'   => 'Pedir asesoría',
		'url_asesoria'     => '/contacto/',
	);
}

function agroalfa_core_catalogo_ajustes() {
	$a = wp_parse_args( (array) get_option( 'agroalfa_catalogo', array() ), agroalfa_core_catalogo_ajustes_defecto() );
	$a['por_pagina'] = max( 1, min( 48, (int) $a['por_pagina'] ) );
	if ( ! in_array( $a['orden'], array( 'recientes', 'nombre' ), true ) ) {
		$a['orden'] = 'recientes';
	}
	return $a;
}

function agroalfa_core_catalogo_assets() {
	$base = AGROALFA_CORE_URL . 'assets/';
	wp_register_style( 'agroalfa-catalogo', $base . 'catalogo-productos.css', array(), filemtime( AGROALFA_CORE_DIR . 'assets/catalogo-productos.css' ) );
	wp_register_script( 'agroalfa-catalogo', $base . 'catalogo-productos.js', array(), filemtime( AGROALFA_CORE_DIR . 'assets/catalogo-productos.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'agroalfa_core_catalogo_assets' );

/**
 * Lee y limpia los filtros. Los parametros de la URL (fam, cul, pag) son propios:
 * "familia" y "cultivo" son query_var de las taxonomias y WordPress filtraria
 * la consulta principal del archivo, perdiendo la plantilla de Divi.
 */
/** Lee y limpia los filtros (de GET o POST) contra los terminos que existen. */
function agroalfa_core_catalogo_filtros( $src, $ajustes ) {
	$lista = function ( $clave ) use ( $src ) {
		$v = isset( $src[ $clave ] ) ? wp_unslash( $src[ $clave ] ) : '';
		if ( is_array( $v ) ) {
			$v = implode( ',', $v );
		}
		return array_values( array_unique( array_filter( array_map( 'sanitize_title', explode( ',', (string) $v ) ) ) ) );
	};
	$orden = isset( $src['orden'] ) ? sanitize_key( wp_unslash( $src['orden'] ) ) : $ajustes['orden'];
	return array(
		'familia' => $lista( 'fam' ),
		'cultivo' => $lista( 'cul' ),
		'orden'   => in_array( $orden, array( 'recientes', 'nombre' ), true ) ? $orden : $ajustes['orden'],
		'pagina'  => isset( $src['pag'] ) ? max( 1, (int) $src['pag'] ) : 1,
		'base'    => '',
		'base_cul' => '',
	);
}

function agroalfa_core_catalogo_args( $f, $por_pagina, $paginar = true ) {
	$tax = array();
	foreach ( array( 'familia', 'cultivo' ) as $t ) {
		if ( ! empty( $f[ $t ] ) ) {
			$tax[] = array( 'taxonomy' => $t, 'field' => 'slug', 'terms' => $f[ $t ] );
		}
	}
	if ( ! empty( $f['base'] ) ) {
		// Categoria fija del archivo (incluye sus subfamilias).
		$tax[] = array( 'taxonomy' => 'familia', 'field' => 'slug', 'terms' => $f['base'], 'include_children' => true );
	}
	if ( ! empty( $f['base_cul'] ) ) {
		// Cultivo fijo del archivo de cultivo.
		$tax[] = array( 'taxonomy' => 'cultivo', 'field' => 'slug', 'terms' => $f['base_cul'] );
	}
	$args = array(
		'post_type'      => 'producto',
		'post_status'    => 'publish',
		'posts_per_page' => $paginar ? $por_pagina : -1,
		'paged'          => $paginar ? $f['pagina'] : 1,
		'orderby'        => 'nombre' === $f['orden'] ? 'title' : 'date',
		'order'          => 'nombre' === $f['orden'] ? 'ASC' : 'DESC',
		'no_found_rows'  => ! $paginar,
	);
	if ( $tax ) {
		$tax['relation']  = 'AND';
		$args['tax_query'] = $tax;
	}
	return $args;
}

/** Cultivo fijo (archivo de cultivo o atributo cultivo=""), o null. */
function agroalfa_core_catalogo_base_cultivo( $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug ) {
		return null;
	}
	$t = get_term_by( 'slug', $slug, 'cultivo' );
	return ( $t && ! is_wp_error( $t ) ) ? $t : null;
}

/** Familia fija (archivo de familia o atributo familia=""), o null. */
function agroalfa_core_catalogo_base_term( $slug ) {
	$slug = sanitize_title( (string) $slug );
	if ( '' === $slug ) {
		return null;
	}
	$t = get_term_by( 'slug', $slug, 'familia' );
	return ( $t && ! is_wp_error( $t ) ) ? $t : null;
}

/**
 * Sin base: familias padre. Con base padre: sus subfamilias. Con base subfamilia: ninguna
 * (se oculta el bloque de categoria y queda solo cultivo).
 */
function agroalfa_core_catalogo_terminos( $base = null ) {
	$padre = 0;
	if ( $base ) {
		$padre = $base->parent ? -1 : $base->term_id;
	}
	if ( -1 === $padre ) {
		$f = array();
	} else {
		$f = get_terms( array( 'taxonomy' => 'familia', 'parent' => $padre, 'hide_empty' => false, 'orderby' => 'term_id' ) );
	}
	$c = get_terms( array( 'taxonomy' => 'cultivo', 'hide_empty' => true, 'orderby' => 'term_id' ) );
	return array(
		'familia' => is_wp_error( $f ) ? array() : $f,
		'cultivo' => is_wp_error( $c ) ? array() : $c,
	);
}

/**
 * Contadores: cada grupo cuenta segun el OTRO filtro activo
 * (asi el numero coincide con lo que veria la persona al marcarlo).
 */
function agroalfa_core_catalogo_contadores( $f ) {
	$salida = array( 'familia' => array(), 'cultivo' => array() );
	foreach ( array( 'familia' => 'cultivo', 'cultivo' => 'familia' ) as $tax => $otro ) {
		$g = array( 'familia' => array(), 'cultivo' => array() );
		$g[ $otro ] = $f[ $otro ];
		$g['base']  = $f['base'];
		$g['base_cul'] = $f['base_cul'];
		$ids = get_posts( array_merge( agroalfa_core_catalogo_args( array_merge( $g, array( 'orden' => 'recientes', 'pagina' => 1 ) ), 0, false ), array( 'fields' => 'ids' ) ) );
		if ( ! $ids ) {
			continue;
		}
		$rel = wp_get_object_terms( $ids, $tax, array( 'fields' => 'all_with_object_id' ) );
		if ( is_wp_error( $rel ) ) {
			continue;
		}
		$sets = array();
		$bt   = ( 'familia' === $tax && ! empty( $f['base'] ) ) ? agroalfa_core_catalogo_base_term( $f['base'] ) : null;
		foreach ( $rel as $t ) {
			if ( $bt ) {
				// Con familia base, las subfamilias cuentan por si mismas.
				if ( (int) $t->parent === (int) $bt->term_id ) {
					$sets[ $t->slug ][ $t->object_id ] = true;
				}
				continue;
			}
			// Las subfamilias suman a su familia padre.
			$slug = $t->parent ? get_term( $t->parent, $tax ) : $t;
			if ( $slug && ! is_wp_error( $slug ) ) {
				$sets[ $slug->slug ][ $t->object_id ] = true;
			}
		}
		foreach ( $sets as $slug => $s ) {
			$salida[ $tax ][ $slug ] = count( $s );
		}
	}
	return $salida;
}

function agroalfa_core_catalogo_tarjeta( $id, $ajustes ) {
	// Etiqueta: la subfamilia si existe; si no, la familia.
	$familia = '';
	$enlace  = '';
	$ts      = get_the_terms( $id, 'familia' );
	if ( $ts && ! is_wp_error( $ts ) ) {
		// Una sola etiqueta: el termino mas profundo (subfamilia); a igual nivel, el primero.
		$elegido = $ts[0];
		$mejor   = -1;
		foreach ( $ts as $t ) {
			$nivel = count( get_ancestors( $t->term_id, 'familia', 'taxonomy' ) );
			if ( $nivel > $mejor ) {
				$mejor   = $nivel;
				$elegido = $t;
			}
		}
		$familia = $elegido->name;
		$enlace  = get_term_link( $elegido );
		if ( is_wp_error( $enlace ) ) {
			$enlace = '';
		}
	}
	$marca = '';
	$ms    = get_the_terms( $id, 'marca' );
	if ( $ms && ! is_wp_error( $ms ) ) {
		$marca = $ms[0]->name;
	}
	$present = trim( (string) get_post_meta( $id, 'presentaciones', true ) );
	$img     = get_the_post_thumbnail( $id, 'medium', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title( $id ) ) );

	ob_start();
	?>
	<li class="apr__tarjeta">
		<a class="apr__media" href="<?php echo esc_url( get_permalink( $id ) ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $img ? $img : '<span class="apr__sin-imagen"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</a>
		<div class="apr__cuerpo">
			<?php if ( $familia ) : ?>
				<?php if ( $enlace ) : ?>
					<a class="apr__etiqueta" href="<?php echo esc_url( $enlace ); ?>" title="<?php echo esc_attr( $familia ); ?>"><?php echo esc_html( $familia ); ?></a>
				<?php else : ?>
					<span class="apr__etiqueta"><?php echo esc_html( $familia ); ?></span>
				<?php endif; ?>
			<?php endif; ?>
			<h3 class="apr__nombre"><?php echo esc_html( get_the_title( $id ) ); ?></h3>
			<?php if ( $present ) : ?><span class="apr__present"><?php echo esc_html( $present ); ?></span><?php endif; ?>
			<a class="apr__btn" href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( $ajustes['texto_boton'] ); ?></a>
		</div>
	</li>
	<?php
	return ob_get_clean();
}

function agroalfa_core_catalogo_url( $base, $f, $pagina ) {
	$q = array();
	if ( $f['familia'] ) {
		$q['fam'] = implode( ',', $f['familia'] );
	}
	if ( $f['cultivo'] ) {
		$q['cul'] = implode( ',', $f['cultivo'] );
	}
	$q['orden'] = $f['orden'];
	if ( $pagina > 1 ) {
		$q['pag'] = $pagina;
	}
	return add_query_arg( $q, $base );
}

function agroalfa_core_catalogo_paginacion( $total_paginas, $f, $base ) {
	if ( $total_paginas < 2 ) {
		return '';
	}
	$act  = min( $f['pagina'], $total_paginas );
	$html = '<ul class="apr__paginas">';
	$flecha = function ( $n, $etq, $path ) use ( $f, $base ) {
		return '<li><a class="apr__pag" data-pagina="' . (int) $n . '" href="' . esc_url( agroalfa_core_catalogo_url( $base, $f, $n ) ) . '" aria-label="' . esc_attr( $etq ) . '"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="' . $path . '" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></a></li>';
	};
	if ( $act > 1 ) {
		$html .= $flecha( $act - 1, 'Página anterior', 'M15 5l-7 7 7 7' );
	}
	for ( $i = 1; $i <= $total_paginas; $i++ ) {
		if ( $i === $act ) {
			$html .= '<li><span class="apr__pag is-actual" aria-current="page">' . $i . '</span></li>';
		} else {
			$html .= '<li><a class="apr__pag" data-pagina="' . $i . '" href="' . esc_url( agroalfa_core_catalogo_url( $base, $f, $i ) ) . '">' . $i . '</a></li>';
		}
	}
	if ( $act < $total_paginas ) {
		$html .= $flecha( $act + 1, 'Página siguiente', 'M9 5l7 7-7 7' );
	}
	return $html . '</ul>';
}

/** Estado vacio: icono, titulo y boton para limpiar filtros. */
function agroalfa_core_catalogo_vacio( $f, $ajustes ) {
	$hay_filtros = ! empty( $f['familia'] ) || ! empty( $f['cultivo'] );
	ob_start();
	?>
	<li class="apr__vacio">
		<span class="apr__vacio-icono" aria-hidden="true">
			<svg viewBox="0 0 24 24" width="34" height="34"><circle cx="11" cy="11" r="6.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M16 16l4.5 4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M8.5 11h5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
		</span>
		<h3 class="apr__vacio-titulo"><?php echo esc_html( $ajustes['texto_vacio'] ); ?></h3>
		<div class="apr__vacio-acciones">
			<?php if ( $hay_filtros ) : ?>
				<button type="button" class="apr__btn apr__btn--vacio" data-apr-limpiar-vacio><?php echo esc_html( $ajustes['texto_limpiar'] ); ?></button>
			<?php endif; ?>
		</div>
	</li>
	<?php
	return ob_get_clean();
}

/** Genera tarjetas, paginacion, resumen y contadores para un conjunto de filtros. */
function agroalfa_core_catalogo_resultado( $f, $por_pagina, $ajustes, $base ) {
	$q = new WP_Query( agroalfa_core_catalogo_args( $f, $por_pagina ) );
	$total_paginas = (int) $q->max_num_pages;
	if ( $total_paginas && $f['pagina'] > $total_paginas ) {
		$f['pagina'] = $total_paginas;
		$q = new WP_Query( agroalfa_core_catalogo_args( $f, $por_pagina ) );
	}
	$tarjetas = '';
	foreach ( $q->posts as $p ) {
		$tarjetas .= agroalfa_core_catalogo_tarjeta( $p->ID, $ajustes );
	}
	if ( '' === $tarjetas ) {
		$tarjetas = agroalfa_core_catalogo_vacio( $f, $ajustes );
	}
	$n = (int) $q->found_posts;
	return array(
		'tarjetas'   => $tarjetas,
		'paginacion' => agroalfa_core_catalogo_paginacion( $total_paginas, $f, $base ),
		'total'      => $n,
		'resumen'    => sprintf( _n( 'Mostrando %s producto', 'Mostrando %s productos', $n, 'agroalfa-core' ), '<strong>' . number_format_i18n( $n ) . '</strong>' ),
		'contadores' => agroalfa_core_catalogo_contadores( $f ),
		'pagina'     => $f['pagina'],
	);
}

function agroalfa_core_catalogo_shortcode( $atts ) {
	$ajustes = agroalfa_core_catalogo_ajustes();
	$atts    = shortcode_atts( array( 'por_pagina' => $ajustes['por_pagina'], 'orden' => $ajustes['orden'], 'familia' => '', 'cultivo' => '' ), $atts, 'agroalfa_productos' );
	$ajustes['orden'] = $atts['orden'];
	$pp      = max( 1, min( 48, (int) $atts['por_pagina'] ) );
	$f       = agroalfa_core_catalogo_filtros( $_GET, $ajustes ); // phpcs:ignore WordPress.Security.NonceVerification
	$base    = get_permalink() ? get_permalink() : get_post_type_archive_link( 'producto' );
	if ( is_post_type_archive( 'producto' ) ) {
		$base = get_post_type_archive_link( 'producto' );
	}
	// Categoria fija: atributo familia="slug" o, en un archivo de familia, la del archivo.
	$base_term = agroalfa_core_catalogo_base_term( $atts['familia'] );
	if ( ! $base_term && is_tax( 'familia' ) ) {
		$qo        = get_queried_object();
		$base_term = ( $qo && ! empty( $qo->slug ) ) ? agroalfa_core_catalogo_base_term( $qo->slug ) : null;
	}
	if ( $base_term ) {
		$f['base'] = $base_term->slug;
		if ( is_tax( 'familia' ) ) {
			$url = get_term_link( $base_term );
			$base = is_wp_error( $url ) ? $base : $url;
		}
	}
	// Cultivo fijo: atributo cultivo="slug" o el del archivo de cultivo.
	$cul_term = agroalfa_core_catalogo_base_cultivo( $atts['cultivo'] );
	if ( ! $cul_term && is_tax( 'cultivo' ) ) {
		$qo       = get_queried_object();
		$cul_term = ( $qo && ! empty( $qo->slug ) ) ? agroalfa_core_catalogo_base_cultivo( $qo->slug ) : null;
	}
	if ( $cul_term ) {
		$f['base_cul'] = $cul_term->slug;
		if ( is_tax( 'cultivo' ) ) {
			$url  = get_term_link( $cul_term );
			$base = is_wp_error( $url ) ? $base : $url;
		}
	}
	$terminos = agroalfa_core_catalogo_terminos( $base_term );
	if ( $cul_term ) {
		$terminos['cultivo'] = array(); // Con cultivo fijo no se muestra el filtro de cultivo.
	}
	$res      = agroalfa_core_catalogo_resultado( $f, $pp, $ajustes, $base );

	wp_enqueue_style( 'agroalfa-catalogo' );
	wp_enqueue_script( 'agroalfa-catalogo' );

	$hay_filtros = $f['familia'] || $f['cultivo'];
	ob_start();
	?>
	<div class="apr" data-apr data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-pp="<?php echo (int) $pp; ?>" data-base-fam="<?php echo esc_attr( $f['base'] ); ?>" data-base-cul="<?php echo esc_attr( $f['base_cul'] ); ?>" data-base="<?php echo esc_url( $base ); ?>" data-orden-defecto="<?php echo esc_attr( $ajustes['orden'] ); ?>">
		<div class="apr__overlay" data-apr-overlay></div>

		<form class="apr__filtros" id="apr-filtros" method="get" action="<?php echo esc_url( $base ); ?>" data-apr-form>
			<div class="apr__cab">
				<span class="apr__cab-titulo"><?php echo esc_html( $ajustes['texto_filtros'] ); ?></span>
				<button type="button" class="apr__cerrar" data-apr-cerrar aria-label="Cerrar filtros"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button>
			</div>
			<div class="apr__scroll">
			<?php if ( $terminos['familia'] ) : ?>
				<div class="apr__grupo" role="group" aria-label="<?php echo esc_attr( $ajustes['titulo_familia'] ); ?>">
					<span class="apr__titulo"><?php echo esc_html( $ajustes['titulo_familia'] ); ?></span>
					<?php foreach ( $terminos['familia'] as $t ) : ?>
						<?php
						$cuenta  = (int) ( $res['contadores']['familia'][ $t->slug ] ?? 0 );
						$marcada = in_array( $t->slug, $f['familia'], true );
						$vacia   = ! $cuenta && ! $marcada;
						?>
						<label class="apr__check<?php echo $vacia ? ' is-vacia' : ''; ?>">
							<input type="checkbox" name="fam[]" value="<?php echo esc_attr( $t->slug ); ?>" <?php checked( $marcada ); ?><?php echo $vacia ? ' disabled aria-disabled="true"' : ''; ?>>
							<span class="apr__caja" aria-hidden="true"></span>
							<span class="apr__texto"><?php echo esc_html( $t->name ); ?></span>
							<span class="apr__cuenta" data-cuenta="familia:<?php echo esc_attr( $t->slug ); ?>"><?php echo $cuenta; ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( $terminos['cultivo'] ) : // Sin relacion cultivo-producto no se muestra el filtro. ?>
				<div class="apr__grupo apr__grupo--cultivo" role="group" aria-label="<?php echo esc_attr( $ajustes['titulo_cultivo'] ); ?>">
					<span class="apr__titulo"><?php echo esc_html( $ajustes['titulo_cultivo'] ); ?></span>
					<div class="apr__chips">
						<?php foreach ( $terminos['cultivo'] as $t ) : ?>
							<label class="apr__chip">
								<input type="checkbox" name="cul[]" value="<?php echo esc_attr( $t->slug ); ?>" <?php checked( in_array( $t->slug, $f['cultivo'], true ) ); ?>>
								<span><?php echo esc_html( $t->name ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<a class="apr__limpiar<?php echo $hay_filtros ? '' : ' is-oculto'; ?>" data-apr-limpiar href="<?php echo esc_url( $base ); ?>"><?php echo esc_html( $ajustes['texto_limpiar'] ); ?></a>
			<noscript><button type="submit" class="apr__btn apr__btn--aplicar">Aplicar</button></noscript>
			</div>
			<div class="apr__pie">
				<button type="button" class="apr__btn apr__btn--pie" data-apr-aplicar>Ver <span data-apr-total><?php echo (int) $res['total']; ?></span> <span data-apr-total-txt><?php echo 1 === (int) $res['total'] ? 'producto' : 'productos'; ?></span></button>
			</div>
		</form>

		<div class="apr__resultados">
			<div class="apr__barra">
				<button type="button" class="apr__abrir" data-apr-abrir aria-expanded="false" aria-controls="apr-filtros">
					<svg class="apr__i-filtro" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
					<svg class="apr__i-cerrar" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
					<span data-apr-abrir-txt data-txt-abrir="<?php echo esc_attr( $ajustes['texto_filtros'] ); ?>"><?php echo esc_html( $ajustes['texto_filtros'] ); ?></span>
				</button>
				<p class="apr__resumen" data-apr-resumen aria-live="polite"><?php echo wp_kses( $res['resumen'], array( 'strong' => array() ) ); ?></p>
				<label class="apr__orden">
					<span class="screen-reader-text">Ordenar por</span>
					<select name="orden" form="apr-filtros" data-apr-orden>
						<option value="recientes" <?php selected( $f['orden'], 'recientes' ); ?>>Ordenar: Más recientes</option>
						<option value="nombre" <?php selected( $f['orden'], 'nombre' ); ?>>Ordenar: Nombre (A–Z)</option>
					</select>
				</label>
			</div>
			<ul class="apr__grid" data-apr-grid><?php echo $res['tarjetas']; // phpcs:ignore WordPress.Security.EscapeOutput ?></ul>
			<nav class="apr__paginacion" data-apr-pag aria-label="Paginación"><?php echo $res['paginacion']; // phpcs:ignore WordPress.Security.EscapeOutput ?></nav>
		</div>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'agroalfa_productos', 'agroalfa_core_catalogo_shortcode' );

/** Respuesta AJAX (publica, solo lectura). */
function agroalfa_core_catalogo_ajax() {
	$ajustes = agroalfa_core_catalogo_ajustes();
	$f       = agroalfa_core_catalogo_filtros( $_GET, $ajustes ); // phpcs:ignore WordPress.Security.NonceVerification
	$pp      = isset( $_GET['pp'] ) ? max( 1, min( 48, (int) $_GET['pp'] ) ) : $ajustes['por_pagina']; // phpcs:ignore WordPress.Security.NonceVerification
	$base    = isset( $_GET['base'] ) ? esc_url_raw( wp_unslash( $_GET['base'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification
	// Solo se aceptan enlaces del propio sitio.
	if ( 0 !== strpos( $base, home_url( '/' ) ) ) {
		$base = home_url( '/' );
	}
	$bf = isset( $_GET['bf'] ) ? agroalfa_core_catalogo_base_term( wp_unslash( $_GET['bf'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $bf ) {
		$f['base'] = $bf->slug;
	}
	$bc = isset( $_GET['bc'] ) ? agroalfa_core_catalogo_base_cultivo( wp_unslash( $_GET['bc'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $bc ) {
		$f['base_cul'] = $bc->slug;
	}
	$res = agroalfa_core_catalogo_resultado( $f, $pp, $ajustes, $base );
	wp_send_json( $res );
}
add_action( 'wp_ajax_agroalfa_productos', 'agroalfa_core_catalogo_ajax' );
add_action( 'wp_ajax_nopriv_agroalfa_productos', 'agroalfa_core_catalogo_ajax' );
