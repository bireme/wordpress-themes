<?php
/**
 * Template Name: LILACS Notícias
 * Listagem de notícias do portal + outros canais, com destaque, tema e ano.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$page_id = get_queried_object_id();
$list_url = get_permalink( $page_id );

$acf_text = static function ( $key, $default = '' ) {
	if ( ! function_exists( 'get_field' ) ) {
		return $default;
	}
	$value = get_field( $key );
	$value = is_string( $value ) ? trim( $value ) : '';
	return $value !== '' ? $value : $default;
};

$page_title = $acf_text( 'noticias_titulo', get_the_title() ?: __( 'Notícias LILACS', 'lilacs' ) );
$title_portal = $acf_text( 'noticias_titulo_portal', __( 'Publicações da LILACS', 'lilacs' ) );
$title_ex     = $acf_text( 'noticias_titulo_externas', __( 'LILACS em outros canais', 'lilacs' ) );
$per_page     = function_exists( 'get_field' ) ? (int) get_field( 'noticias_por_pagina' ) : 0;
$per_page     = $per_page > 0 ? $per_page : 5;

$default_images = array();
foreach ( array( 'noticias_imagem_padrao_1', 'noticias_imagem_padrao_2' ) as $img_key ) {
	$url = '';
	if ( function_exists( 'get_field' ) ) {
		$field = get_field( $img_key );
		if ( is_array( $field ) ) {
			$url = (string) ( $field['url'] ?? '' );
		} elseif ( is_string( $field ) ) {
			$url = $field;
		}
	}
	if ( $url !== '' ) {
		$default_images[] = $url;
	}
}
if ( ! $default_images ) {
	$default_images = array(
		get_template_directory_uri() . '/assets/images/noticias/destaque-1.svg',
		get_template_directory_uri() . '/assets/images/noticias/destaque-2.svg',
	);
}

$tema = isset( $_GET['tema'] ) ? sanitize_title( wp_unslash( $_GET['tema'] ) ) : '';
$ano  = isset( $_GET['ano'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_GET['ano'] ) ) : '';
$of_page = isset( $_GET['of_page'] ) ? max( 1, (int) wp_unslash( $_GET['of_page'] ) ) : 1;
$ex_page = isset( $_GET['ex_page'] ) ? max( 1, (int) wp_unslash( $_GET['ex_page'] ) ) : 1;

$filter_url = static function ( $extra = array() ) use ( $list_url, $tema, $ano, $of_page, $ex_page ) {
	$args = array_merge(
		array(
			'tema'    => $tema,
			'ano'     => $ano,
			'of_page' => $of_page > 1 ? $of_page : '',
			'ex_page' => $ex_page > 1 ? $ex_page : '',
		),
		$extra
	);
	$args = array_filter(
		$args,
		static function ( $value ) {
			return $value !== '' && $value !== null && $value !== 0 && $value !== '0';
		}
	);
	return add_query_arg( $args, $list_url );
};

$destaque_ids = array();
if ( function_exists( 'get_field' ) ) {
	$rel = get_field( 'noticias_destaques' );
	if ( is_array( $rel ) ) {
		foreach ( $rel as $item ) {
			$destaque_ids[] = is_object( $item ) ? (int) $item->ID : (int) $item;
		}
	}
}
if ( ! $destaque_ids ) {
	$sticky = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
	if ( $sticky ) {
		$destaque_ids = array_slice( $sticky, 0, 5 );
	}
}
if ( ! $destaque_ids && function_exists( 'bireme_lilacs_noticias_query' ) ) {
	$fallback = bireme_lilacs_noticias_query(
		'portal',
		array(
			'posts_per_page' => 3,
			'paged'          => 1,
			'lang'           => '',
		)
	);
	$destaque_ids = wp_list_pluck( $fallback->posts, 'ID' );
	wp_reset_postdata();
}

$portal_q = function_exists( 'bireme_lilacs_noticias_query' )
	? bireme_lilacs_noticias_query(
		'portal',
		array(
			'posts_per_page' => $per_page,
			'paged'          => $of_page,
			'ano'            => $ano,
			'tema'           => $tema,
			'lang'           => '',
		)
	)
	: new WP_Query();

$ex_q = function_exists( 'bireme_lilacs_noticias_query' )
	? bireme_lilacs_noticias_query(
		'externas',
		array(
			'posts_per_page' => $per_page,
			'paged'          => $ex_page,
			'ano'            => $ano,
			'tema'           => $tema,
			'lang'           => '',
		)
	)
	: new WP_Query();

$categories = get_categories(
	array(
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);

$years = array();
$year_posts = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'lang'           => '',
	)
);
foreach ( $year_posts as $ypid ) {
	$y = get_the_date( 'Y', $ypid );
	if ( $y ) {
		$years[ $y ] = true;
	}
}
krsort( $years );

$render_pager = static function ( $query, $param, $current, $filter_url ) {
	$total = (int) $query->max_num_pages;
	if ( $total <= 1 ) {
		return;
	}
	echo '<nav class="ln-pager" aria-label="' . esc_attr__( 'Paginação', 'lilacs' ) . '">';
	if ( $current > 1 ) {
		echo '<a href="' . esc_url( $filter_url( array( $param => $current - 1 ) ) ) . '">' . esc_html__( 'Anterior', 'lilacs' ) . '</a>';
	}
	for ( $i = 1; $i <= $total; $i++ ) {
		if ( $i === $current ) {
			echo '<span aria-current="page">' . esc_html( (string) $i ) . '</span>';
		} else {
			echo '<a href="' . esc_url( $filter_url( array( $param => $i ) ) ) . '">' . esc_html( (string) $i ) . '</a>';
		}
	}
	if ( $current < $total ) {
		echo '<a href="' . esc_url( $filter_url( array( $param => $current + 1 ) ) ) . '">' . esc_html__( 'Próxima', 'lilacs' ) . '</a>';
	}
	echo '</nav>';
};

$render_item = static function ( $post_id, $external_block, $default_images ) use ( $list_url ) {
	$meta  = function_exists( 'bireme_lilacs_noticia_link_meta' )
		? bireme_lilacs_noticia_link_meta( $post_id, $default_images )
		: array(
			'url'      => get_permalink( $post_id ),
			'external' => false,
			'fonte'    => '',
			'thumb'    => '',
		);
	$date  = get_the_date( 'd/m/Y', $post_id );
	$cats  = get_the_category( $post_id );
	$cat   = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0] : null;
	$title = get_the_title( $post_id );
	?>
	<article class="ln-item">
		<?php if ( $external_block && $meta['fonte'] !== '' ) : ?>
			<p class="ln-source"><?php echo esc_html( $meta['fonte'] ); ?></p>
		<?php endif; ?>
		<h3>
			<a href="<?php echo esc_url( $meta['url'] ); ?>"<?php echo $meta['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
				<?php echo esc_html( $title ); ?><?php echo $meta['external'] ? ' ↗' : ''; ?>
			</a>
		</h3>
		<p class="ln-meta">
			<?php
			$bits = array();
			if ( ! $external_block && $meta['fonte'] !== '' ) {
				$bits[] = $meta['fonte'];
			}
			if ( $date ) {
				$bits[] = $date;
			}
			echo esc_html( implode( ' · ', $bits ) );
			?>
		</p>
		<?php if ( $cat ) : ?>
			<a class="ln-tag" href="<?php echo esc_url( add_query_arg( array( 'tema' => $cat->slug ), $list_url ) ); ?>"><?php echo esc_html( $cat->name ); ?></a>
		<?php endif; ?>
	</article>
	<?php
};
?>

<main class="lilacs-noticias" id="lilacs-noticias">
	<style>
		.lilacs-noticias {
			--navy: #092d50;
			--blue: #075689;
			--ink: #17334a;
			--muted: #4a6274;
			--line: #d5e2ed;
			--pale: #edf5fc;
			--orange: #ffae68;
			color: var(--ink);
			background: #fff;
			padding: 0 0 64px;
			font-family: "Noto Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
		}
		.lilacs-noticias * { box-sizing: border-box; }
		.ln-wrap { width: min(1120px, calc(100% - 40px)); margin: 0 auto; }
		.ln-crumb { color: var(--muted); font-size: .82rem; margin: 22px 0 8px; }
		.ln-crumb a { color: var(--blue); text-decoration: none; }
		.lilacs-noticias h1 { margin: 0 0 22px; font-size: clamp(2.2rem, 5vw, 3.6rem); letter-spacing: -.05em; line-height: 1.08; color: var(--navy); }
		.ln-hero {
			position: relative; overflow: hidden; isolation: isolate;
			border-radius: 16px; min-height: 280px; color: #fff;
			background: linear-gradient(115deg, var(--navy) 36%, #105d8e);
			display: grid; grid-template-columns: 1.1fr .9fr; gap: 0;
		}
		.ln-hero__copy { padding: 32px 36px; display: flex; flex-direction: column; justify-content: center; }
		.ln-hero__copy small { color: #ffd4ae; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; font-size: .78rem; }
		.ln-hero__copy h2 { margin: 8px 0 10px; font-size: clamp(1.5rem, 3.4vw, 2.4rem); line-height: 1.12; letter-spacing: -.03em; }
		.ln-hero__copy p { margin: 0; max-width: 48ch; color: rgba(255,255,255,.9); }
		.ln-hero__copy a {
			display: inline-flex; align-items: center; margin-top: 14px; width: fit-content;
			background: var(--orange); color: #2d2117; padding: 9px 14px; border-radius: 8px;
			font-weight: 800; text-decoration: none;
		}
		.ln-hero__media { position: relative; min-height: 240px; }
		.ln-hero__media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: block; }
		.ln-hero__dots { position: absolute; left: 36px; bottom: 16px; display: flex; gap: 6px; z-index: 2; }
		.ln-hero__dots button {
			width: 9px; height: 9px; border-radius: 999px; border: 0; padding: 0;
			background: rgba(255,255,255,.45); cursor: pointer;
		}
		.ln-hero__dots button.is-on { background: #fff; }
		.ln-layout { display: grid; grid-template-columns: minmax(0,1fr) 240px; gap: 36px; align-items: start; margin: 32px 0 0; }
		.ln-feed h2 { margin: 0 0 12px; font-size: 1.45rem; letter-spacing: -.03em; color: var(--navy); }
		.ln-feed section + section { margin-top: 30px; }
		.ln-external { background: var(--pale); border: 1px solid var(--line); border-radius: 14px; padding: 18px 20px; }
		.ln-source { margin: 0 0 4px; font-size: .78rem; font-weight: 800; color: #244d6b; }
		.ln-item { padding: 12px 0; border-bottom: 1px solid var(--line); }
		.ln-item h3 { margin: 4px 0; font-size: 1.05rem; line-height: 1.3; }
		.ln-item h3 a { color: var(--ink); text-decoration: none; }
		.ln-item h3 a:hover { text-decoration: underline; color: var(--blue); }
		.ln-meta { margin: 0; color: var(--muted); font-size: .82rem; }
		.ln-tag {
			display: inline-block; margin-top: 8px; border-radius: 6px; background: #fff;
			border: 1px solid var(--line); color: #124b73; padding: 3px 8px;
			font-size: .74rem; font-weight: 700; text-decoration: none;
		}
		.ln-external .ln-tag { background: #fff; }
		.ln-pager { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 14px; }
		.ln-pager a, .ln-pager span {
			display: inline-flex; min-width: 36px; height: 36px; align-items: center; justify-content: center;
			padding: 0 10px; border-radius: 8px; border: 1px solid var(--line); background: #fff;
			color: var(--navy); text-decoration: none; font-size: .84rem; font-weight: 700;
		}
		.ln-pager span[aria-current="page"] { background: var(--navy); color: #fff; border-color: var(--navy); }
		.ln-aside { border-left: 1px solid var(--line); padding-left: 18px; }
		.ln-aside h2 { margin: 0 0 8px; font-size: 1.05rem; color: var(--navy); }
		.ln-aside label { display: block; font-weight: 700; font-size: .84rem; margin: 12px 0 4px; }
		.ln-aside select {
			width: 100%; background: #fff; border: 1px solid #adc2d2; border-radius: 8px; padding: 8px; font: inherit; font-size: .84rem;
		}
		.ln-aside .ln-clear {
			display: inline-block; margin-top: 10px; border: 0; background: none; padding: 0;
			color: var(--blue); text-decoration: underline; font: inherit; font-size: .84rem; cursor: pointer;
		}
		.ln-empty { padding: 12px 0; color: var(--muted); }
		.ln-note { margin-top: 28px; color: var(--muted); font-size: .82rem; }
		.ln-note a { color: var(--blue); }
		@media (max-width: 860px) {
			.ln-hero { grid-template-columns: 1fr; }
			.ln-hero__media { min-height: 200px; }
			.ln-layout { grid-template-columns: 1fr; gap: 20px; }
			.ln-aside { grid-row: 1; border-left: 0; border-bottom: 1px solid var(--line); padding: 0 0 14px; }
			.ln-hero__copy { padding: 24px; }
		}
	</style>

	<div class="ln-wrap">
		<p class="ln-crumb">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Portal LILACS', 'lilacs' ); ?></a>
			/ <?php esc_html_e( 'Notícias', 'lilacs' ); ?>
		</p>
		<h1><?php echo esc_html( $page_title ); ?></h1>

		<?php if ( $destaque_ids ) : ?>
			<section class="ln-hero" id="ln-hero" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Notícias em destaque', 'lilacs' ); ?>">
				<?php
				$slides = array();
				foreach ( $destaque_ids as $i => $did ) {
					$meta = function_exists( 'bireme_lilacs_noticia_link_meta' )
						? bireme_lilacs_noticia_link_meta( $did, $default_images )
						: array( 'url' => get_permalink( $did ), 'external' => false, 'fonte' => '', 'thumb' => '' );
					$thumb = $meta['thumb'] !== '' ? $meta['thumb'] : $default_images[ $i % count( $default_images ) ];
					$cats  = get_the_category( $did );
					$label = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : __( 'Em destaque', 'lilacs' );
					$excerpt = has_excerpt( $did ) ? get_the_excerpt( $did ) : wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $did ) ), 22 );
					$slides[] = array(
						'title'   => get_the_title( $did ),
						'url'     => $meta['url'],
						'ext'     => $meta['external'],
						'label'   => $label,
						'excerpt' => $excerpt,
						'thumb'   => $thumb,
					);
				}
				$first = $slides[0];
				?>
				<div class="ln-hero__copy">
					<small data-hero-label><?php echo esc_html( sprintf( __( 'Em destaque · %s', 'lilacs' ), $first['label'] ) ); ?></small>
					<h2 data-hero-title><?php echo esc_html( $first['title'] ); ?></h2>
					<p data-hero-excerpt><?php echo esc_html( $first['excerpt'] ); ?></p>
					<a data-hero-cta href="<?php echo esc_url( $first['url'] ); ?>"<?php echo ! empty( $first['ext'] ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
						<?php esc_html_e( 'Consultar', 'lilacs' ); ?> ↗
					</a>
				</div>
				<div class="ln-hero__media">
					<img data-hero-img src="<?php echo esc_url( $first['thumb'] ); ?>" alt="" />
				</div>
				<?php if ( count( $slides ) > 1 ) : ?>
					<div class="ln-hero__dots" role="tablist">
						<?php foreach ( $slides as $si => $_slide ) : ?>
							<button type="button" class="<?php echo $si === 0 ? 'is-on' : ''; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Destaque %d', 'lilacs' ), $si + 1 ) ); ?>" data-slide="<?php echo esc_attr( (string) $si ); ?>"></button>
						<?php endforeach; ?>
					</div>
					<script type="application/json" id="ln-hero-data"><?php echo wp_json_encode( $slides ); ?></script>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<div class="ln-layout">
			<div class="ln-feed">
				<section aria-labelledby="ln-of-title">
					<h2 id="ln-of-title"><?php echo esc_html( $title_portal ); ?></h2>
					<?php if ( $portal_q->have_posts() ) : ?>
						<?php
						while ( $portal_q->have_posts() ) :
							$portal_q->the_post();
							$render_item( get_the_ID(), false, $default_images );
						endwhile;
						wp_reset_postdata();
						$render_pager( $portal_q, 'of_page', $of_page, $filter_url );
						?>
					<?php else : ?>
						<p class="ln-empty"><?php esc_html_e( 'Nenhuma publicação do portal para este recorte.', 'lilacs' ); ?></p>
					<?php endif; ?>
				</section>

				<section class="ln-external" aria-labelledby="ln-ex-title">
					<h2 id="ln-ex-title"><?php echo esc_html( $title_ex ); ?></h2>
					<?php if ( $ex_q->have_posts() ) : ?>
						<?php
						while ( $ex_q->have_posts() ) :
							$ex_q->the_post();
							$render_item( get_the_ID(), true, $default_images );
						endwhile;
						wp_reset_postdata();
						$render_pager( $ex_q, 'ex_page', $ex_page, $filter_url );
						?>
					<?php else : ?>
						<p class="ln-empty"><?php esc_html_e( 'Nenhuma notícia de outros canais para este recorte.', 'lilacs' ); ?></p>
					<?php endif; ?>
				</section>
			</div>

			<aside class="ln-aside">
				<h2><?php esc_html_e( 'Explorar o arquivo', 'lilacs' ); ?></h2>
				<form method="get" action="<?php echo esc_url( $list_url ); ?>">
					<label for="ln-tema"><?php esc_html_e( 'Tema', 'lilacs' ); ?></label>
					<select id="ln-tema" name="tema" onchange="this.form.submit()">
						<option value=""><?php esc_html_e( 'Todos os temas', 'lilacs' ); ?></option>
						<?php foreach ( $categories as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $tema, $cat->slug ); ?>><?php echo esc_html( $cat->name ); ?></option>
						<?php endforeach; ?>
					</select>

					<label for="ln-ano"><?php esc_html_e( 'Ano de publicação', 'lilacs' ); ?></label>
					<select id="ln-ano" name="ano" onchange="this.form.submit()">
						<option value=""><?php esc_html_e( 'Todos os anos', 'lilacs' ); ?></option>
						<?php foreach ( array_keys( $years ) as $y ) : ?>
							<option value="<?php echo esc_attr( $y ); ?>" <?php selected( $ano, $y ); ?>><?php echo esc_html( $y ); ?></option>
						<?php endforeach; ?>
					</select>

					<?php if ( $tema !== '' || $ano !== '' ) : ?>
						<a class="ln-clear" href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'Limpar filtros', 'lilacs' ); ?></a>
					<?php endif; ?>
				</form>
				<p class="ln-note" style="margin-top:16px;">
					<?php esc_html_e( 'A taxonomia definitiva de temas ainda pode ser ajustada. Por enquanto usamos as categorias dos posts.', 'lilacs' ); ?>
				</p>
			</aside>
		</div>

		<p class="ln-note">
			<a href="https://red.bvsalud.org/categoria/lilacs/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Canal LILACS na Rede BVS', 'lilacs' ); ?> ↗</a>
		</p>
	</div>

	<script>
	(function () {
		var dataEl = document.getElementById('ln-hero-data');
		if (!dataEl) return;
		var slides = [];
		try { slides = JSON.parse(dataEl.textContent || '[]'); } catch (e) { return; }
		if (!slides.length) return;
		var i = 0;
		var root = document.getElementById('ln-hero');
		var label = root.querySelector('[data-hero-label]');
		var title = root.querySelector('[data-hero-title]');
		var excerpt = root.querySelector('[data-hero-excerpt]');
		var cta = root.querySelector('[data-hero-cta]');
		var img = root.querySelector('[data-hero-img]');
		var dots = root.querySelectorAll('[data-slide]');
		function show(n) {
			i = (n + slides.length) % slides.length;
			var s = slides[i];
			if (label) label.textContent = 'Em destaque · ' + (s.label || '');
			if (title) title.textContent = s.title || '';
			if (excerpt) excerpt.textContent = s.excerpt || '';
			if (cta) {
				cta.href = s.url || '#';
				if (s.ext) { cta.setAttribute('target', '_blank'); cta.setAttribute('rel', 'noopener noreferrer'); }
				else { cta.removeAttribute('target'); cta.removeAttribute('rel'); }
			}
			if (img) img.src = s.thumb || '';
			dots.forEach(function (d) { d.classList.toggle('is-on', Number(d.getAttribute('data-slide')) === i); });
		}
		dots.forEach(function (d) {
			d.addEventListener('click', function () { show(Number(d.getAttribute('data-slide'))); });
		});
		if (slides.length > 1) {
			setInterval(function () { show(i + 1); }, 7000);
		}
	})();
	</script>
</main>
<?php
get_footer();
