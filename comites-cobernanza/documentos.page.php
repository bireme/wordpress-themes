<?php /* Template Name: Documentos de Referência */ defined('ABSPATH') || exit; ?>
<?php get_header(); ?>
<?php get_template_part('includes/nav') ?>
<?php
// Os documentos vêm do campo da página inicial do idioma atual (o mesmo da home),
// para não manter a lista em dois lugares.
$home_id = function_exists('pll_get_post') ? pll_get_post(get_option('page_on_front')) : get_option('page_on_front');
$documentos = [];
if (preg_match_all('#<a\s[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', (string) get_field('documentos_de_referencia', $home_id), $m, PREG_SET_ORDER)) {
	foreach ($m as $a) {
		$documentos[] = ['url' => $a[1], 'title' => trim(wp_strip_all_tags($a[2]))];
	}
}
$img = get_template_directory_uri() . '/img/home';
?>
<main id="main_container" class="home-nova">
	<div class="container">
		<section class="hn-card hn-docs hn-docs-page">
			<div class="hn-docs-title">
				<span class="hn-icon-box hn-icon-box--docs"><img src="<?php echo esc_url($img . '/doc.svg'); ?>" alt=""></span>
				<h1><?php the_title(); ?></h1>
			</div>
			<?php while (have_posts()) : the_post(); ?>
				<?php if (trim(get_the_content())) : ?><div class="hn-docs-intro"><?php the_content(); ?></div><?php endif; ?>
			<?php endwhile; ?>
			<ul class="hn-docs-extras list-unstyled">
				<?php foreach ($documentos as $d) : ?>
					<li><img src="<?php echo esc_url($img . '/doc.svg'); ?>" alt="" width="17" height="24"><a href="<?php echo esc_url($d['url']); ?>" target="_blank"><?php echo esc_html($d['title']); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</section>
	</div>
</main>
<?php get_footer(); ?>
