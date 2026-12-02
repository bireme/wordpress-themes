<?php /* Template Name: Home Page */ defined('ABSPATH') || exit; ?>
<?php get_header(); ?>
<?php get_template_part('includes/nav') ?>
<?php
$language = pll_current_language();
$img = get_template_directory_uri() . '/img/home';

// Campos ACF lidos antes dos loops (the_post() troca o post global).
$comites = [
	[
		'post_type' => 'acessor',
		'title'     => pll__('Advisory Committee'),
		'icon'      => 'avatar.svg',
		'link'      => get_field('link_comite_assessor'),
	],
	[
		'post_type' => 'cientifico',
		'title'     => pll__('Scientific Comittee'),
		'icon'      => 'cientifico.svg',
		'link'      => get_field('link_comite_cientifico'),
	],
	[
		'post_type' => 'coordenacao',
		'title'     => pll__('National Coordination Committee'),
		'icon'      => 'flag.svg',
		'link'      => get_field('link_comite_coordenacao'),
	],
];

$noticias = comites_home_news($language, 3);
$link_boletin = 'https://boletin.bireme.org' . ($language == 'es' ? '/' : '/' . $language . '/');

$btn_arrow = '<img src="' . esc_url($img . '/btnArrow.svg') . '" alt="" width="14" height="11">';
?>
<main id="main_container" class="home-nova">
	<div class="container">

		<?php while (have_posts()) : the_post(); ?>
			<?php // Banner = imagem destacada da página (caixa "Imagem destacada" no editor); sem ela, a Home fica sem banner. ?>
			<?php if (has_post_thumbnail()) : ?>
				<section class="hn-banner">
					<figure class="wp-block-image size-full"><?php the_post_thumbnail('full'); ?></figure>
				</section>
			<?php endif; ?>
		<?php endwhile; ?>

		<section class="row g-4 hn-comites">
			<?php foreach ($comites as $c) : ?>
				<div class="col-lg-4">
					<article class="hn-card hn-comite">
						<header class="hn-comite-header">
							<span class="hn-icon-box"><img src="<?php echo esc_url($img . '/' . $c['icon']); ?>" alt=""></span>
							<h2><?php echo esc_html($c['title']); ?></h2>
						</header>
						<ul class="hn-sessoes list-unstyled">
							<?php
							$sessoes = new WP_Query([
								'post_type'      => $c['post_type'],
								'posts_per_page' => 3,
							]);
							if ($sessoes->have_posts()) :
								while ($sessoes->have_posts()) : $sessoes->the_post(); ?>
									<li>
										<img src="<?php echo esc_url($img . '/session.svg'); ?>" alt="" width="19" height="20">
										<div>
											<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
											<span><?php echo esc_html(wp_trim_words(get_the_excerpt(), 12)); ?></span>
										</div>
									</li>
								<?php endwhile;
								wp_reset_postdata();
							else : ?>
								<li class="hn-vazio"><?php pll_e('No sessions published yet'); ?></li>
							<?php endif; ?>
						</ul>
						<?php if ($c['link']) : ?>
							<a class="hn-btn" href="<?php echo esc_url($c['link']); ?>"><?php pll_e('View more'); ?> <?php echo $btn_arrow; ?></a>
						<?php endif; ?>
					</article>
				</div>
			<?php endforeach; ?>
		</section>

		<section class="hn-noticias">
			<h2 class="hn-section-title"><?php pll_e('News'); ?></h2>
			<?php if ($noticias) : ?>
				<div class="row g-4">
					<?php foreach ($noticias as $n) : ?>
						<div class="col-lg-4">
							<article class="hn-card hn-noticia">
								<a class="hn-noticia-img" href="<?php echo esc_url($n['link']); ?>" target="_blank" tabindex="-1" aria-hidden="true">
									<?php if ($n['image']) : ?>
										<img src="<?php echo esc_url($n['image']); ?>" alt="" loading="lazy">
									<?php else : ?>
										<img class="hn-noticia-logo" src="<?php echo esc_url(get_template_directory_uri() . '/img/logoBireme.png'); ?>" alt="">
									<?php endif; ?>
								</a>
								<div class="hn-noticia-body">
									<span class="hn-data"><img src="<?php echo esc_url($img . '/calendar.svg'); ?>" alt="" width="18" height="18"><?php echo esc_html($n['date']); ?></span>
									<h3><a href="<?php echo esc_url($n['link']); ?>" target="_blank"><?php echo esc_html($n['title']); ?></a></h3>
									<a class="hn-noticia-seta" href="<?php echo esc_url($n['link']); ?>" target="_blank" aria-label="<?php echo esc_attr($n['title']); ?>">
											<?php // SVG inline (mesmo desenho de img/home/arrowCircle.svg) para o hover inverter as cores via CSS. ?>
											<svg width="32" height="31" viewBox="0 0 32.6724 31.5" fill="none" aria-hidden="true" focusable="false">
												<path class="hn-seta-circulo" d="M16.3362 30.75C24.9442 30.75 31.9224 24.0343 31.9224 15.75C31.9224 7.46573 24.9442 0.75 16.3362 0.75C7.72818 0.75 0.75 7.46573 0.75 15.75C0.75 24.0343 7.72818 30.75 16.3362 30.75Z" stroke-width="1.5"/>
												<path class="hn-seta-flecha" d="M10.9122 15.75H21.7602M17.5416 19.8101L21.7602 15.75L17.5416 11.6899" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
											</svg>
										</a>
								</div>
							</article>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="hn-vazio"><?php pll_e('News could not be loaded right now.'); ?> <a href="<?php echo esc_url($link_boletin); ?>" target="_blank"><?php pll_e('View more'); ?></a></p>
			<?php endif; ?>
		</section>

	</div>
</main>
<?php get_footer(); ?>
