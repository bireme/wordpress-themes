<?php
// Template: Single Coleções
if (!defined('ABSPATH')) { exit; }
get_header("interno");
if (have_posts()) :
	while (have_posts()) : the_post();
		$post_id = get_the_ID();
// Metabox
		$tainacan_url  = get_post_meta($post_id, '_memorial_tainacan_collection_url', true);
		$tainacan_slug = get_post_meta($post_id, '_memorial_tainacan_collection_slug', true);
		$has_tainacan = trim($tainacan_slug) !== '';
		$collection_url = esc_url($tainacan_url);
		$show_collection_link = $has_tainacan && $collection_url !== '';
		$perpage       = (int) get_post_meta($post_id, '_memorial_itens_por_pagina', true);

		if ($perpage <= 0) {
			$perpage = 6;
		}
// Banner
		$banner_url = get_the_post_thumbnail_url($post_id, 'full');

// Página (opcional via querystring)
		$page = isset($_GET['pg']) ? (int) $_GET['pg'] : 1;
		if ($page < 1) { $page = 1; }

// Consumir itens via integração
		$items = [];
		$error = null;

		if ($has_tainacan && function_exists('memorial_tainacan_get_collection_items')) {
			$resp  = memorial_tainacan_get_collection_items($tainacan_slug, $page, $perpage);
			$items = $resp['items'] ?? [];
			$error = $resp['error'] ?? null;
		} elseif ($has_tainacan) {
			$error = 'Função memorial_tainacan_get_collection_items não encontrada. Verifique se o arquivo de integração foi incluído no functions.php (require_once).';
		}
		?>
		<?php $lang = pll_current_language(); ?>

		<main id="main_container" class="container">

			<div class="breadcrumb mt-3">
				<a href="<?php echo get_option('siteurl'); ?>/<?php echo $lang=='pt'?'':$lang; ?>">Home</a>
				&nbsp > <?php the_title(); ?>
			</div>
			<header class="mb-4">
				<div class="row">
					<h1 class="title"><?php the_title(); ?></h1>
					<div class="col-md-8">
						<?php if (!empty($banner_url)) : ?>
							<img
							src="<?php echo esc_url($banner_url); ?>"
							alt="<?php echo esc_attr(get_the_title()); ?>"
							class="img-fluid rounded d-block d-md-none mb-5"
							loading="lazy"
							/>
						<?php endif; ?>
						<?php
						$sobre_a_colecao = function_exists('get_field') ? get_field('sobre_a_colecao', $post_id) : '';
						$sobre_o_projeto = function_exists('get_field') ? get_field('sobre_o_projeto', $post_id) : '';
						?>
						<?php if (!empty($sobre_a_colecao)) : ?>
							<h2 class=""><?php pll_e('Sobre a coleção'); ?></h2>
							<div class="mb-4">
								<?php echo wp_kses_post($sobre_a_colecao); ?>
							</div>
						<?php endif; ?>

						<?php if (!empty($sobre_o_projeto)) : ?>
							<h2 class=""><?php pll_e('Sobre o projeto'); ?></h2>
							<div class="mb-4">
								<?php echo wp_kses_post($sobre_o_projeto); ?>
							</div>
							
						<?php endif; ?>

						<?php the_content(); ?>
						<?php if ($show_collection_link) : ?>
							<a href="<?php echo $collection_url; ?>" class="btn btn-colecoes btn-sm mb-3 p-3 mt-5">
								<img src="<?php bloginfo('template_directory'); ?>/img/folder.svg" alt="Folder" class="btn-folder d-none d-md-block"><?php pll_e('Ver coleção completa'); ?>
							</a>
						<?php endif; ?>
					</div>
					<div class="col-md-4">
						<div class="mb-4 sticky-top">
							<?php if ($show_collection_link) : ?>
								<div class="d-none d-md-block">
									<a href="<?php echo $collection_url; ?>" class="btn btn-outline-success btn-sm btn-colecoes mb-3 p-3 w-100">
										<img src="<?php bloginfo('template_directory'); ?>/img/folder.svg" alt="Folder" class="btn-folder"><?php pll_e('Ver coleção completa'); ?>
									</a>
								</div>
							<?php endif; ?>
							<?php if (!empty($banner_url)) : ?>
								<img
								src="<?php echo esc_url($banner_url); ?>"
								alt="<?php echo esc_attr(get_the_title()); ?>"
								class="img-fluid rounded d-none d-md-block"
								loading="lazy"
								/>
							<?php endif; ?>

							<?php if( have_rows('citacoes') ): ?>
								<?php while( have_rows('citacoes') ): the_row(); 
									$frase = get_sub_field('frase');
									$autor = get_sub_field('autor');
									?>
									<blockquote class="">
										<p><?php echo esc_html($frase); ?></p>
										<footer><?php echo esc_html($autor); ?></footer>
									</blockquote>
								<?php endwhile; ?>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</header>
			<?php if ($has_tainacan) : ?>
			<hr><br>
			<section class="mb-5">
				<div class="d-flex align-items-center justify-content-between mb-3">
					<h2 class="h4 mb-0"><?php pll_e('Itens da coleção'); ?></h2>
				</div>
				<?php if (!empty($error)) : ?>
					<div class="alert alert-warning">
						<?php echo esc_html($error); ?>
					</div>
				<?php endif; ?>
				<?php if (!empty($items) && is_array($items)) : ?>
				<div class="row g-4" id="colecoes">
					<?php foreach ($items as $item) :
						if (!function_exists('memorial_tainacan_normalize_item_to_card')) {
							continue;
						}
						$card = memorial_tainacan_normalize_item_to_card($item);
						$card_title = $card['title'] ?? '';
						$card_desc  = $card['description'] ?? '';
						$card_thumb = $card['thumb'] ?? '';
						$card_url   = $card['url'] ?? '';
						if (empty($card_url)) {
							continue;
						}
						?>
						<div class="col-12 col-md-6 col-lg-4">
							<article class="card h-100 shadow-sm">

								<?php if (!empty($card_thumb)) : ?>
									<a href="<?php echo esc_url($card_url); ?>" class="text-decoration-none">
										<img
										src="<?php echo esc_url($card_thumb); ?>"
										class="card-img-top"
										alt="<?php echo esc_attr($card_title); ?>"
										loading="lazy"
										/>
									</a>
								<?php else : ?>
									<div class="card-img-top memorial-item-placeholder" role="img" aria-label="<?php echo esc_attr(pll__('Sem imagem')); ?>">
										<i class="bi bi-image" aria-hidden="true"></i>
									</div>
								<?php endif; ?>
								<div class="card-body d-flex flex-column">
									<h3 class="h6 card-title">
										<a href="<?php echo esc_url($card_url); ?>" class="text-decoration-none">
											<?php echo esc_html($card_title); ?>
										</a>
									</h3>
									<?php if (!empty($card_desc)) : ?>
										<p class="card-text text-muted small">
											<?php echo esc_html(wp_trim_words($card_desc, 18, '…')); ?>
										</p>
									<?php endif; ?>
									<div class="mt-auto">
										<a href="<?php echo esc_url($card_url); ?>">
											<img src="<?php bloginfo('template_directory'); ?>/img/icon-right.svg" class="btn-more"  >
										</a>
									</div>
								</div>
							</article>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="text-muted">
					Nenhum item disponível para exibição no momento.
				</p>
			<?php endif; ?>
		</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;
endif;
get_footer();
?>