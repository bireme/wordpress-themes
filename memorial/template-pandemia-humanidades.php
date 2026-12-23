<?php /* Template Name: Pandemia e humanidades */ ?>
<?php get_header('interno'); ?>
<?php
$lang  = function_exists('pll_current_language') ? pll_current_language() : 'pt';
$home  = function_exists('pll_home_url') ? pll_home_url() : home_url('/');
$thumb = get_the_post_thumbnail_url(get_the_ID(), 'full');
$bg    = $thumb ? $thumb : get_template_directory_uri() . '/img/header-memorial.jpg';
// Com a seção "Abertura", o título fica nela (como no protótipo) e a faixa com foto sai.
$com_abertura = memorial_ph_has_layout('abertura');
?>
<?php if (!$com_abertura) : ?>
<section id="header-title" class="pt-5 pb-5" style="background: linear-gradient(45deg, rgba(0,0,0,0.6), rgba(0,0,0,0.2)), url('<?php echo esc_url($bg); ?>') center bottom no-repeat fixed; background-size: cover;">
	<div class="container">
		<h1 class="mb-3"><?php the_title(); ?></h1>
		<?php if (has_excerpt()) : ?>
			<div class="row">
				<div class="col-md-8">
					<?php the_excerpt(); ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>
<main id="main_container" class="ph-page<?php echo $com_abertura ? ' ph-page--abertura' : ''; ?>">
	<div class="container">
		<div class="breadcrumb mt-3">
			<a href="<?php echo esc_url($home); ?>">Home</a>
			<?php if (function_exists('bcn_display')) {
				bcn_display();
			} ?>
		</div>
	</div>
	<?php memorial_ph_render_sections(); ?>
</main>
<?php get_footer(); ?>
