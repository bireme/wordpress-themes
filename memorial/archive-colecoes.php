<?php
/**
* Template: Archive Coleções
* CPT: colecoes
*/

if (!defined('ABSPATH')) {
    exit;
}

get_header("interno");


// Monta uma query custom para ordenar:
$paged = (get_query_var('paged')) ? (int) get_query_var('paged') : 1;

// Ordenação:
// - Destaques primeiro (_memorial_destaque_home = 1)
// - Ordem do destaque crescente (_memorial_ordem_destaque)
// - Data desc
$args = [
    'post_type'      => 'colecoes',
    'post_status'    => 'publish',
    'posts_per_page' => -1,
    'paged'          => $paged,
    'orderby'        => [
    'meta_value_num' => 'DESC', // 1 vem antes de 0
    'meta_value'     => 'DESC',
    'date'           => 'DESC',
],
];

$query = new WP_Query($args);

?>
<?php $lang = pll_current_language(); ?>
<main class="container">
    <div class="breadcrumb mt-3 ">
        <span property="itemListElement" typeof="ListItem" data-fontsize="16">
            <a property="item" typeof="WebPage" title="Go to COVID-19 Pandemic Digital Memorial." href="<?php bloginfo('siteurl'); ?>" class="home" data-fontsize="16">
                <span property="name" data-fontsize="16">Home</span>
            </a>
            <meta property="position" content="1">
        </span> &gt;
        <span property="itemListElement" typeof="ListItem" data-fontsize="16">
            <span property="name" class="archive post-colecoes-archive current-item" data-fontsize="16"><?php pll_e('Coleções'); ?></span>
        </span>
    </div>

    <header class="mb-3 mt-5">
        <h1 class="title"><?php pll_e('Coleções'); ?></h1>
        
        <form id="buscaForm" class="row form-colecoes" method="get" action="https://memorialdigitalcovid19.org.br/tainacan/colecoes">
            <div class="col-md-10">
                <input type="text" class="form-control" id="fieldSearch" name="s" placeholder="">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><?php pll_e('Pesquisar'); ?></button>
            </div>
            <div class="mt-2">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="inlineRadioOptions" id="inlineRadio1" value="colecao" checked>
                    <label class="form-check-label" for="inlineRadio1"><?php pll_e('Coleções'); ?></label>
                </div>

                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="inlineRadioOptions" id="inlineRadio2" value="documento">
                    <label class="form-check-label" for="inlineRadio2"><?php pll_e('Publicações'); ?></label>
                </div>
            </div>
        </form>
    </header>

    <?php if ($query->have_posts()) : ?>
        <div class="row g-4" id="colecoes">

            <?php while ($query->have_posts()) : $query->the_post();

                $post_id = get_the_ID();

                $is_featured = get_post_meta($post_id, '_memorial_destaque_home', true) === '1';
                $order_featured = get_post_meta($post_id, '_memorial_ordem_destaque', true);

                $thumb = get_the_post_thumbnail_url($post_id, 'large');
                $link  = get_permalink($post_id);

                $excerpt = get_the_excerpt();
                if (empty($excerpt)) {
                    $excerpt = wp_trim_words(wp_strip_all_tags(get_the_content()), 20, '…');
                }

                ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <article class="card h-100 shadow-sm">
                        <?php if (!empty($thumb)) : ?>
                            <a href="<?php echo esc_url($link); ?>" class="text-decoration-none">
                                <img
                                src="<?php echo esc_url($thumb); ?>"
                                class="card-img-top"
                                alt="<?php echo esc_attr(get_the_title()); ?>"
                                loading="lazy"
                                />
                            </a>
                        <?php else : ?>
                            <div class="card-img-top memorial-item-placeholder">
                                <i class="bi bi-image" aria-hidden="true"></i>
                                <span><?php pll_e('Imagem indisponível'); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h2 class="h5 card-title">
                                <a href="<?php echo esc_url($link); ?>" class="text-decoration-none">
                                    <?php the_title(); ?>
                                </a>
                            </h2>
                            <?php if (!empty($excerpt)) : ?>
                                <p class="card-text text-muted">
                                    <?php echo esc_html($excerpt); ?>
                                </p>
                            <?php endif; ?>
                            <div class="mt-auto">
                                <a href="<?php echo esc_url($link); ?>">
                                    <img src="<?php bloginfo('template_directory'); ?>/img/icon-right.svg" class="btn-more"  >
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endwhile; ?>
        </div>
        <!-- Paginação -->
        <div class="mt-5">
            <?php
            $pagination = paginate_links([
                'total'   => $query->max_num_pages,
                'current' => $paged,
                'type'    => 'list',
            ]);

            if ($pagination) {
                // Adaptação leve para Bootstrap
                echo '<nav class="d-flex justify-content-center">' . $pagination . '</nav>';
            }
            ?>
        </div>
    <?php else : ?>
        <div class="alert alert-info">
            Nenhuma coleção cadastrada ainda.
        </div>
    <?php endif; ?>
</main>
<?php wp_reset_postdata();
get_footer();
?>