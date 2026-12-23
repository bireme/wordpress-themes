<?php
/**
 * Memorial - Pesquisas (página "Pandemia e humanidades")
 *
 * CPT "pesquisas": cadastro feito pela equipe depois da curadoria das indicações.
 * Campos: título (do WordPress), categoria, ano, tema, autores e link externo.
 * Taxonomia "tipo_publicacao" (rótulo "Categorias"): uma por tipo de pesquisa (Livros, Capítulos de livros, Artigos,
 * Verbetes, Bases de dados, Teses, Dissertações, Monografias). A etiqueta do cartão vem dela.
 *
 * Os itens não têm página própria no site (o link leva ao texto integral externo):
 * o CPT é privado no front-end e só aparece no painel e na página "Pandemia e humanidades".
 * As pesquisas não são traduzidas (um cadastro vale para pt, en e es), por isso o CPT fica fora do Polylang.
 */

add_action('init', 'memorial_register_cpt_pesquisas');
function memorial_register_cpt_pesquisas(): void
{
    $labels = [
        'name'               => 'Pesquisas',
        'singular_name'      => 'Pesquisa',
        'menu_name'          => 'Pesquisas',
        'name_admin_bar'     => 'Pesquisa',
        'add_new'            => 'Adicionar nova',
        'add_new_item'       => 'Adicionar nova pesquisa',
        'new_item'           => 'Nova pesquisa',
        'edit_item'          => 'Editar pesquisa',
        'view_item'          => 'Ver pesquisa',
        'all_items'          => 'Todas as pesquisas',
        'search_items'       => 'Pesquisar pesquisas',
        'not_found'          => 'Nenhuma pesquisa encontrada.',
        'not_found_in_trash' => 'Nenhuma pesquisa encontrada na lixeira.',
        'items_list'         => 'Lista de pesquisas',
    ];

    register_post_type('pesquisas', [
        'labels'              => $labels,
        'description'         => 'Referências da página Pandemia e humanidades.',
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'show_in_nav_menus'   => false,
        'show_in_rest'        => false,
        'menu_position'       => 21,
        'menu_icon'           => 'dashicons-welcome-learn-more',
        'supports'            => ['title', 'revisions'],
        'has_archive'         => false,
        'rewrite'             => false,
        'query_var'           => false,
        'capability_type'     => 'post',
        'map_meta_cap'        => true,
    ]);

    register_taxonomy('tipo_publicacao', ['pesquisas'], [
        'labels'             => [
            'name'          => 'Categorias',
            'singular_name' => 'Categoria',
            'menu_name'     => 'Categorias',
            'all_items'     => 'Todas as categorias',
            'edit_item'     => 'Editar categoria',
            'add_new_item'  => 'Adicionar categoria',
            'search_items'  => 'Pesquisar categorias',
            'not_found'     => 'Nenhuma categoria encontrada.',
        ],
        'public'             => false,
        'publicly_queryable' => false,
        'show_ui'            => true,
        'show_in_nav_menus'  => false,
        'show_in_rest'       => false,
        'show_admin_column'  => true,
        'show_tagcloud'      => false,
        'hierarchical'       => true,
        'rewrite'            => false,
        'query_var'          => false,
        'meta_box_cb'        => false, // escolha feita pelo campo ACF (uma categoria por pesquisa)
    ]);
}

/**
 * Campos ACF: da pesquisa e do tipo de publicação.
 */
add_action('acf/init', 'memorial_pesquisas_register_fields');
function memorial_pesquisas_register_fields(): void
{
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key'      => 'group_pesquisa',
        'title'    => 'Dados da pesquisa',
        'fields'   => [
            [
                'key'           => 'field_pesquisa_tipo_publicacao',
                'label'         => 'Categoria',
                'name'          => 'tipo_publicacao',
                'type'          => 'taxonomy',
                'taxonomy'      => 'tipo_publicacao',
                'field_type'    => 'radio',
                'add_term'      => 0,
                'save_terms'    => 1,
                'load_terms'    => 1,
                'return_format' => 'object',
                'required'      => 1,
                'instructions'  => 'Grupo em que a pesquisa aparece na página e no filtro.',
                'wrapper'       => ['width' => '40'],
            ],
            [
                'key'          => 'field_pesquisa_ano',
                'label'        => 'Ano',
                'name'         => 'ano',
                'type'         => 'number',
                'min'          => 1900,
                'max'          => 2100,
                'step'         => 1,
                'instructions' => 'Ano de publicação. Vazio = "s.d."',
                'wrapper'      => ['width' => '20'],
            ],
            [
                'key'          => 'field_pesquisa_tema',
                'label'        => 'Tema',
                'name'         => 'tema',
                'type'         => 'text',
                'instructions' => 'Ex.: História, Educação, Luto. Aparece abaixo do ano.',
            ],
            [
                'key'          => 'field_pesquisa_autores',
                'label'        => 'Autores',
                'name'         => 'autores',
                'type'         => 'text',
                'required'     => 1,
                'instructions' => 'SOBRENOME, Nome; separe os autores com ponto e vírgula. A ordem alfabética da lista usa este campo.',
            ],
            [
                'key'          => 'field_pesquisa_url',
                'label'        => 'Link externo',
                'name'         => 'url',
                'type'         => 'url',
                'required'     => 1,
                'instructions' => 'Endereço do texto integral. Abre em nova aba.',
            ],
        ],
        'location' => [
            [
                ['param' => 'post_type', 'operator' => '==', 'value' => 'pesquisas'],
            ],
        ],
        'position'        => 'acf_after_title',
        'label_placement' => 'top',
    ]);

    acf_add_local_field_group([
        'key'      => 'group_tipo_publicacao',
        'title'    => 'Tipo de publicação',
        'fields'   => [
            [
                'key'          => 'field_tipo_publicacao_singular',
                'label'        => 'Singular com artigo (português)',
                'name'         => 'singular',
                'type'         => 'text',
                'instructions' => 'Ex.: "uma tese", "um artigo". Usado na mensagem de grupo vazio ("Conhece uma tese…") e, sem o artigo, na etiqueta do cartão ("Tese").',
            ],
            [
                'key'          => 'field_tipo_publicacao_nome_en',
                'label'        => 'Nome em inglês',
                'name'         => 'nome_en',
                'type'         => 'text',
                'instructions' => 'Ex.: Articles. Vazio = usa o nome em português.',
                'wrapper'      => ['width' => '50'],
            ],
            [
                'key'          => 'field_tipo_publicacao_singular_en',
                'label'        => 'Singular com artigo (inglês)',
                'name'         => 'singular_en',
                'type'         => 'text',
                'instructions' => 'Ex.: an article, a thesis.',
                'wrapper'      => ['width' => '50'],
            ],
            [
                'key'          => 'field_tipo_publicacao_nome_es',
                'label'        => 'Nome em espanhol',
                'name'         => 'nome_es',
                'type'         => 'text',
                'instructions' => 'Ex.: Artículos. Vazio = usa o nome em português.',
                'wrapper'      => ['width' => '50'],
            ],
            [
                'key'          => 'field_tipo_publicacao_singular_es',
                'label'        => 'Singular com artigo (espanhol)',
                'name'         => 'singular_es',
                'type'         => 'text',
                'instructions' => 'Ex.: un artículo, una tesis.',
                'wrapper'      => ['width' => '50'],
            ],
            [
                'key'           => 'field_tipo_publicacao_ordem',
                'label'         => 'Ordem',
                'name'          => 'ordem',
                'type'          => 'number',
                'default_value' => 10,
                'instructions'  => 'Ordem dos grupos e filtros (menor primeiro).',
            ],
        ],
        'location' => [
            [
                ['param' => 'taxonomy', 'operator' => '==', 'value' => 'tipo_publicacao'],
            ],
        ],
    ]);
}

/**
 * Nome do tipo de publicação no idioma atual (campos nome_en / nome_es; fallback = nome em pt).
 * $singular = true devolve o singular com artigo ("uma tese", "an article").
 */
function memorial_pesquisas_tipo_nome(WP_Term $term, bool $singular = false): string
{
    $lang   = function_exists('pll_current_language') ? pll_current_language() : 'pt';
    $suffix = in_array($lang, ['en', 'es'], true) ? '_' . $lang : '';
    $base   = $singular ? 'singular' : 'nome';
    $valor  = '';
    if ($suffix && function_exists('get_field')) {
        $valor = (string) get_field($base . $suffix, $term);
    }
    if ($valor === '') {
        $valor = $singular
            ? (function_exists('get_field') ? (string) get_field('singular', $term) : '')
            : $term->name;
    }
    return $valor;
}

/**
 * Etiqueta do cartão: singular da categoria sem o artigo ("um artigo" -> "Artigo"), no idioma atual.
 */
function memorial_pesquisas_etiqueta(WP_Term $term): string
{
    $singular = preg_replace('/^(uma|um|una|un|an|a)\s+/iu', '', trim(memorial_pesquisas_tipo_nome($term, true)));
    if ($singular === '') {
        return memorial_pesquisas_tipo_nome($term);
    }
    return mb_strtoupper(mb_substr($singular, 0, 1)) . mb_substr($singular, 1);
}

/**
 * Texto normalizado para busca/ordenação: sem tags, sem acentos, minúsculo.
 */
function memorial_pesquisas_normal(string $texto): string
{
    return strtolower(remove_accents(wp_strip_all_tags($texto)));
}

/**
 * Grupos da seção "Pesquisas reunidas": tipos na ordem do campo "ordem", cada um com as
 * pesquisas publicadas (ordenadas por autor A-Z, como o padrão do protótipo).
 */
function memorial_pesquisas_grupos(): array
{
    $terms = get_terms([
        'taxonomy'   => 'tipo_publicacao',
        'hide_empty' => false,
    ]);
    if (is_wp_error($terms) || !$terms) {
        return [];
    }
    usort($terms, function ($a, $b) {
        $oa = (int) get_field('ordem', $a);
        $ob = (int) get_field('ordem', $b);
        return $oa <=> $ob ?: strcmp($a->name, $b->name);
    });

    $posts = get_posts([
        'post_type'      => 'pesquisas',
        'post_status'    => 'publish',
        'posts_per_page' => 500,
        'no_found_rows'  => true,
    ]);
    $por_tipo = [];
    foreach ($posts as $p) {
        $tipos = get_the_terms($p, 'tipo_publicacao');
        if (!$tipos || is_wp_error($tipos)) {
            continue;
        }
        $url = (string) get_field('url', $p->ID);
        if ($url === '') {
            continue;
        }
        $autores = (string) get_field('autores', $p->ID);
        $tema    = (string) get_field('tema', $p->ID);
        $selo    = memorial_pesquisas_etiqueta($tipos[0]);
        $por_tipo[$tipos[0]->term_id][] = [
            'id'      => $p->ID,
            'titulo'  => $p->post_title,
            'autores' => $autores,
            'tema'    => $tema,
            'selo'    => $selo,
            'ano'     => (int) get_field('ano', $p->ID),
            'url'     => $url,
            'pdf'     => (bool) preg_match('/\.pdf$/i', (string) wp_parse_url($url, PHP_URL_PATH)),
            'dominio' => preg_replace('/^www\./', '', (string) wp_parse_url($url, PHP_URL_HOST)),
            'ordem'   => memorial_pesquisas_normal($autores . ' ' . $p->post_title),
            'busca'   => memorial_pesquisas_normal($p->post_title . ' ' . $autores . ' ' . $tema . ' ' . $selo),
        ];
    }

    $grupos = [];
    foreach ($terms as $t) {
        $itens = $por_tipo[$t->term_id] ?? [];
        usort($itens, function ($a, $b) {
            return strcmp($a['ordem'], $b['ordem']);
        });
        $grupos[] = [
            'term'     => $t,
            'slug'     => $t->slug,
            'nome'     => memorial_pesquisas_tipo_nome($t),
            'singular' => memorial_pesquisas_tipo_nome($t, true),
            'itens'    => $itens,
        ];
    }
    return $grupos;
}

/**
 * Números exibidos na Abertura: total de pesquisas publicadas e quantos tipos têm conteúdo.
 * Cache em transient, limpo sempre que uma pesquisa ou um tipo muda.
 */
function memorial_pesquisas_stats(): array
{
    $stats = get_transient('memorial_pesquisas_stats');
    if (is_array($stats)) {
        return $stats;
    }
    $counts = wp_count_posts('pesquisas');
    $tipos  = get_terms([
        'taxonomy'   => 'tipo_publicacao',
        'hide_empty' => true,
        'fields'     => 'ids',
    ]);
    $stats = [
        'total' => isset($counts->publish) ? (int) $counts->publish : 0,
        'tipos' => is_wp_error($tipos) ? 0 : count($tipos),
    ];
    set_transient('memorial_pesquisas_stats', $stats, DAY_IN_SECONDS);
    return $stats;
}

function memorial_pesquisas_flush_stats(): void
{
    delete_transient('memorial_pesquisas_stats');
}
add_action('save_post_pesquisas', 'memorial_pesquisas_flush_stats');
add_action('deleted_post', 'memorial_pesquisas_flush_stats');
add_action('trashed_post', 'memorial_pesquisas_flush_stats');
add_action('untrashed_post', 'memorial_pesquisas_flush_stats');
add_action('transition_post_status', function ($new, $old, $post) {
    if ($post instanceof WP_Post && $post->post_type === 'pesquisas' && $new !== $old) {
        memorial_pesquisas_flush_stats();
    }
}, 10, 3);
add_action('created_tipo_publicacao', 'memorial_pesquisas_flush_stats');
add_action('edited_tipo_publicacao', 'memorial_pesquisas_flush_stats');
add_action('delete_tipo_publicacao', 'memorial_pesquisas_flush_stats');
add_action('set_object_terms', function ($object_id, $terms, $tt_ids, $taxonomy) {
    if ($taxonomy === 'tipo_publicacao') {
        memorial_pesquisas_flush_stats();
    }
}, 10, 4);
