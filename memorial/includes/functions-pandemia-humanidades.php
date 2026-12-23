<?php
/**
 * Memorial - Página "Pandemia e humanidades"
 *
 * A página é montada por seções (ACF Flexible Content "ph_secoes"). Cada seção é
 * um layout registrado em memorial_ph_layouts() e um arquivo em
 * template-parts/pandemia-humanidades/secao-{layout}.php.
 *
 * Para criar uma seção nova:
 *   1. adicione o layout (campos) em memorial_ph_layouts();
 *   2. crie template-parts/pandemia-humanidades/secao-{nome}.php;
 *   3. estilos em css/pandemia-humanidades.css com prefixo .ph-.
 * Só layouts registrados aqui são renderizados (lista branca).
 */

define('MEMORIAL_PH_TEMPLATE', 'template-pandemia-humanidades.php');

/**
 * Carrega o CSS (e JS, quando houver) só nas páginas com este template.
 */
add_action('wp_enqueue_scripts', 'memorial_ph_assets', 20);
function memorial_ph_assets(): void
{
    if (!is_page_template(MEMORIAL_PH_TEMPLATE)) {
        return;
    }
    $css = '/css/pandemia-humanidades.css';
    wp_enqueue_style(
        'memorial-pandemia-humanidades',
        get_stylesheet_directory_uri() . $css,
        ['style'],
        filemtime(get_stylesheet_directory() . $css)
    );

    $js = '/js/pandemia-humanidades.js';
    if (file_exists(get_stylesheet_directory() . $js)) {
        wp_enqueue_script(
            'memorial-pandemia-humanidades',
            get_stylesheet_directory_uri() . $js,
            [],
            filemtime(get_stylesheet_directory() . $js),
            true
        );
        // Textos traduzidos usados pelo JS (contagem, busca sem resultado).
        $txt = [];
        foreach (['uma', 'varias', 'um-resultado', 'resultados', 'nenhuma'] as $chave) {
            $txt[$chave] = memorial_ph_tp($chave);
        }
        wp_localize_script('memorial-pandemia-humanidades', 'memorialPH', ['txt' => $txt]);
    }
}

/**
 * Nesta página o conteúdo vem só das seções ACF: usa a tela clássica (sem Gutenberg),
 * assim o editor vê as seções como conteúdo principal e não um editor de blocos vazio.
 */
add_filter('use_block_editor_for_post', 'memorial_ph_disable_block_editor', 10, 2);
function memorial_ph_disable_block_editor($use, $post)
{
    if ($post && $post->post_type === 'page' && get_page_template_slug($post) === MEMORIAL_PH_TEMPLATE) {
        return false;
    }
    return $use;
}

/**
 * Textos fixos traduzíveis (Polylang > Traduções de strings, grupo "Pandemia e humanidades").
 */
add_action('init', function () {
    if (!function_exists('pll_register_string')) {
        return;
    }
    pll_register_string('ph-nova-aba', '(abre em nova aba)', 'Pandemia e humanidades');
    pll_register_string('ph-mosaico-alt', 'Coleção: %s', 'Pandemia e humanidades');
    pll_register_string('ph-mosaico-legenda', 'Capas das coleções do Memorial. As pesquisas desta página dialogam com esses acervos.', 'Pandemia e humanidades');
    foreach (memorial_ph_strings_pesquisas() as $chave => $texto) {
        pll_register_string('ph-pesq-' . $chave, $texto, 'Pandemia e humanidades');
    }
});

/**
 * Textos fixos da seção "Pesquisas reunidas" (originais em pt; traduções no Polylang).
 * %d = número, %s = termo buscado ou nome do tipo.
 */
function memorial_ph_strings_pesquisas(): array
{
    return [
        'busca'         => 'Buscar por autor, título ou palavra-chave',
        'ordenar'       => 'Ordenar por',
        'ordem-autor'   => 'Autor (A–Z)',
        'ordem-recente' => 'Mais recentes',
        'filtrar'       => 'Filtrar por tipo de publicação',
        'todas'         => 'Todas',
        'acessar'       => 'Acessar texto integral',
        'sd'            => 's.d.',
        'uma'           => '%d pesquisa',
        'varias'        => '%d pesquisas',
        'um-resultado'  => '%d resultado para “%s”',
        'resultados'    => '%d resultados para “%s”',
        'nenhuma'       => 'Nenhuma pesquisa encontrada para “%s”.',
        'tente'         => 'Tente outro termo, ou',
        'limpe'         => 'limpe a busca',
        'vazio'         => 'Ainda não há %s nesta seleção.',
        'conhece'       => 'Conhece %s sobre a pandemia em acesso aberto?',
        'indique'       => 'Indique para o Memorial',
    ];
}

/**
 * Texto da seção de pesquisas já traduzido, pela chave de memorial_ph_strings_pesquisas().
 */
function memorial_ph_tp(string $chave): string
{
    $s = memorial_ph_strings_pesquisas();
    return isset($s[$chave]) ? memorial_ph_t($s[$chave]) : '';
}

/**
 * Coleções do mosaico da Abertura.
 *
 * - $ids preenchido (escolha manual no painel): respeita a ordem escolhida.
 * - vazio: automático, coleções do idioma padrão com imagem destacada (mais recentes primeiro).
 * Em cada item usa a tradução do idioma atual quando existe (publicada e com imagem);
 * senão mantém a coleção original, para o mosaico não ficar vazio em EN/ES.
 * Retorna 5, 8 ou 12 itens (quantidades que fecham as linhas do desenho) ou todos se < 5.
 */
function memorial_ph_mosaico_items($ids = []): array
{
    $ids = array_filter(array_map('intval', (array) $ids));
    if (!$ids) {
        $args = [
            'post_type'      => 'colecoes',
            'post_status'    => 'publish',
            'posts_per_page' => 12,
            'fields'         => 'ids',
            'orderby'        => ['menu_order' => 'ASC', 'date' => 'DESC'],
            'meta_query'     => [['key' => '_thumbnail_id', 'compare' => 'EXISTS']],
            'no_found_rows'  => true,
        ];
        if (function_exists('pll_default_language')) {
            $args['lang'] = pll_default_language();
        }
        $ids = get_posts($args);
    }

    $lang  = function_exists('pll_current_language') ? pll_current_language() : '';
    $items = [];
    foreach ($ids as $id) {
        if ($lang && function_exists('pll_get_post')) {
            $tr = pll_get_post($id, $lang);
            if ($tr && get_post_status($tr) === 'publish' && has_post_thumbnail($tr)) {
                $id = $tr;
            }
        }
        if (get_post_status($id) !== 'publish' || !has_post_thumbnail($id) || isset($items[$id])) {
            continue;
        }
        $items[$id] = [
            'title'    => get_the_title($id),
            'link'     => get_permalink($id),
            'thumb_id' => (int) get_post_thumbnail_id($id),
        ];
        if (count($items) === 12) {
            break;
        }
    }
    $items = array_values($items);

    $n = count($items);
    foreach ([12, 8, 5] as $fecha) {
        if ($n >= $fecha) {
            return array_slice($items, 0, $fecha);
        }
    }
    return $items;
}

/**
 * Texto traduzido pelo Polylang (com fallback quando o plugin não estiver ativo).
 */
function memorial_ph_t(string $text): string
{
    return function_exists('pll__') ? pll__($text) : $text;
}

/**
 * HTML permitido em textos curtos (itens de lista): só ênfase.
 */
function memorial_ph_kses_inline(string $html): string
{
    return wp_kses($html, [
        'strong' => [],
        'b'      => [],
        'em'     => [],
        'i'      => [],
    ]);
}

/**
 * Converte um textarea "um item por linha" em array limpo.
 */
function memorial_ph_lines($text): array
{
    $lines = preg_split('/\r\n|\r|\n/', (string) $text);
    return array_values(array_filter(array_map('trim', $lines), 'strlen'));
}

/**
 * Âncora (id do HTML) da seção, sempre segura.
 */
function memorial_ph_anchor($value, string $fallback): string
{
    $anchor = sanitize_title((string) $value);
    return $anchor !== '' ? $anchor : $fallback;
}

/**
 * Imprime um botão a partir de um campo ACF "link".
 * Links externos em nova aba recebem rel="noopener noreferrer" e aviso para leitor de tela.
 */
function memorial_ph_button($link, string $classes, string $icon_before = ''): void
{
    if (empty($link['url'])) {
        return;
    }
    $url    = $link['url'];
    // Âncora interna (#secao) só aparece se a seção existir na página.
    if (strpos($url, '#') === 0 && !in_array(substr($url, 1), memorial_ph_page_anchors(), true)) {
        return;
    }
    $title  = $link['title'] !== '' ? $link['title'] : $url;
    $blank  = ($link['target'] ?? '') === '_blank';
    ?>
    <a class="<?php echo esc_attr($classes); ?>" href="<?php echo esc_url($url); ?>"<?php if ($blank) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
        <?php if ($icon_before) : ?><i class="bi <?php echo esc_attr($icon_before); ?>" aria-hidden="true"></i><?php endif; ?>
        <?php echo esc_html($title); ?>
        <?php if ($blank) : ?>
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
            <span class="visually-hidden"><?php echo esc_html(memorial_ph_t('(abre em nova aba)')); ?></span>
        <?php endif; ?>
    </a>
    <?php
}

/**
 * Linhas cruas de ph_secoes da página atual (sem formatação), com cache por requisição.
 */
function memorial_ph_rows(): array
{
    static $cache = [];
    $id = get_queried_object_id();
    if (!isset($cache[$id])) {
        $rows = function_exists('get_field') ? get_field('ph_secoes', $id, false) : [];
        $cache[$id] = is_array($rows) ? $rows : [];
    }
    return $cache[$id];
}

/**
 * A página tem uma seção deste layout?
 */
function memorial_ph_has_layout(string $layout): bool
{
    foreach (memorial_ph_rows() as $row) {
        if (($row['acf_fc_layout'] ?? '') === $layout) {
            return true;
        }
    }
    return false;
}

/**
 * Âncoras (ids) das seções presentes na página.
 */
function memorial_ph_page_anchors(): array
{
    static $anchors = null;
    if ($anchors !== null) {
        return $anchors;
    }
    $anchors = [];
    foreach (memorial_ph_rows() as $row) {
        $layout = $row['acf_fc_layout'] ?? '';
        $value  = $row["field_ph_{$layout}_ancora"] ?? '';
        $anchors[] = memorial_ph_anchor($value, $layout);
    }
    return $anchors;
}

/**
 * Renderiza as seções da página atual na ordem definida no painel.
 */
function memorial_ph_render_sections(): void
{
    if (!function_exists('have_rows') || !have_rows('ph_secoes')) {
        return;
    }
    $allowed = array_keys(memorial_ph_layouts());
    while (have_rows('ph_secoes')) {
        the_row();
        $layout = get_row_layout();
        if (in_array($layout, $allowed, true)) {
            get_template_part('template-parts/pandemia-humanidades/secao', $layout);
        }
    }
}

/**
 * Layouts (seções) disponíveis. Chave = nome do layout = sufixo do arquivo da seção.
 */
function memorial_ph_layouts(): array
{
    $anchor_field = function (string $layout, string $default) {
        return [
            'key'           => "field_ph_{$layout}_ancora",
            'label'         => 'Âncora',
            'name'          => 'ancora',
            'type'          => 'text',
            'instructions'  => 'Identificador usado em links internos (ex.: #' . $default . '). Só letras minúsculas, números e hífen.',
            'default_value' => $default,
            'wrapper'       => ['width' => '30'],
        ];
    };

    // Campo "link" do ACF (nome padrão 'botao' dentro do layout).
    $link_field = function (string $key, string $label, string $instructions = '', string $name = 'botao') {
        return [
            'key'           => $key,
            'label'         => $label,
            'name'          => $name,
            'type'          => 'link',
            'return_format' => 'array',
            'instructions'  => $instructions,
        ];
    };

    return [
        // ------------------------------------------------------------- Abertura
        // Com esta seção, a página deixa de usar a faixa com foto do tema:
        // o título (h1) e o subtítulo passam a ficar aqui, como no protótipo.
        'abertura' => [
            'key'        => 'layout_ph_abertura',
            'name'       => 'abertura',
            'label'      => 'Abertura (título, números e mosaico)',
            'display'    => 'block',
            'sub_fields' => [
                [
                    'key'          => 'field_ph_abertura_titulo',
                    'label'        => 'Título',
                    'name'         => 'titulo',
                    'type'         => 'text',
                    'instructions' => 'Vazio = título da página.',
                    'wrapper'      => ['width' => '70'],
                ],
                $anchor_field('abertura', 'abertura'),
                [
                    'key'          => 'field_ph_abertura_subtitulo',
                    'label'        => 'Subtítulo',
                    'name'         => 'subtitulo',
                    'type'         => 'textarea',
                    'rows'         => 2,
                    'new_lines'    => '',
                    'instructions' => 'Vazio = resumo da página.',
                ],
                [
                    'key'   => 'field_ph_abertura_tab_numeros',
                    'label' => 'Números',
                    'name'  => '',
                    'type'  => 'tab',
                ],
                [
                    'key'          => 'field_ph_abertura_numeros',
                    'label'        => 'Mostrar números',
                    'name'         => 'numeros',
                    'type'         => 'true_false',
                    'ui'           => 1,
                    'default_value'=> 1,
                    'instructions' => 'Total de pesquisas e de tipos de publicação são calculados automaticamente a partir de Pesquisas.',
                ],
                [
                    'key'           => 'field_ph_abertura_rotulo_pesquisas',
                    'label'         => 'Rótulo do total de pesquisas',
                    'name'          => 'rotulo_pesquisas',
                    'type'          => 'text',
                    'default_value' => 'pesquisas',
                    'wrapper'       => ['width' => '50'],
                ],
                [
                    'key'           => 'field_ph_abertura_rotulo_tipos',
                    'label'         => 'Rótulo dos tipos de publicação',
                    'name'          => 'rotulo_tipos',
                    'type'          => 'text',
                    'default_value' => 'tipos de publicação',
                    'wrapper'       => ['width' => '50'],
                ],
                [
                    'key'           => 'field_ph_abertura_extra_valor',
                    'label'         => 'Terceiro número (valor fixo)',
                    'name'          => 'extra_valor',
                    'type'          => 'text',
                    'default_value' => '100%',
                    'wrapper'       => ['width' => '30'],
                ],
                [
                    'key'           => 'field_ph_abertura_extra_rotulo',
                    'label'         => 'Rótulo do terceiro número',
                    'name'          => 'extra_rotulo',
                    'type'          => 'text',
                    'default_value' => 'em acesso aberto',
                    'wrapper'       => ['width' => '70'],
                ],
                [
                    'key'   => 'field_ph_abertura_tab_botoes',
                    'label' => 'Botões',
                    'name'  => '',
                    'type'  => 'tab',
                ],
                $link_field('field_ph_abertura_botao_primario', 'Botão principal', 'Ex.: "Explorar as pesquisas" -> #pesquisas. Links para seções que ainda não existem na página ficam ocultos.', 'botao_primario'),
                $link_field('field_ph_abertura_botao_secundario', 'Botão secundário', 'Ex.: "Indicar uma pesquisa" -> formulário (abrir em nova aba).', 'botao_secundario'),
                [
                    'key'   => 'field_ph_abertura_tab_mosaico',
                    'label' => 'Mosaico',
                    'name'  => '',
                    'type'  => 'tab',
                ],
                [
                    'key'           => 'field_ph_abertura_mosaico_colecoes',
                    'label'         => 'Coleções do mosaico',
                    'name'          => 'mosaico_colecoes',
                    'type'          => 'relationship',
                    'post_type'     => ['colecoes'],
                    'post_status'   => ['publish'],
                    'filters'       => ['search'],
                    'return_format' => 'id',
                    'max'           => 12,
                    'instructions'  => 'Opcional. Vazio = automático (coleções publicadas com imagem destacada, até 12). Só entram coleções com imagem. O mosaico usa 5, 8 ou 12 capas para fechar as linhas.',
                ],
                [
                    'key'          => 'field_ph_abertura_mosaico_legenda',
                    'label'        => 'Legenda do mosaico',
                    'name'         => 'mosaico_legenda',
                    'type'         => 'text',
                    'instructions' => 'Vazio = texto padrão traduzido (Idiomas > Traduções de strings).',
                ],
            ],
        ],

        // ---------------------------------------------------------------- Sobre
        'sobre' => [
            'key'        => 'layout_ph_sobre',
            'name'       => 'sobre',
            'label'      => 'Sobre esta página',
            'display'    => 'block',
            'sub_fields' => [
                [
                    'key'           => 'field_ph_sobre_titulo',
                    'label'         => 'Título',
                    'name'          => 'titulo',
                    'type'          => 'text',
                    'required'      => 1,
                    'wrapper'       => ['width' => '70'],
                ],
                $anchor_field('sobre', 'sobre'),
                [
                    'key'          => 'field_ph_sobre_destaque',
                    'label'        => 'Texto em destaque',
                    'name'         => 'destaque',
                    'type'         => 'textarea',
                    'rows'         => 4,
                    'new_lines'    => '',
                    'instructions' => 'Pergunta ou frase de abertura, exibida em destaque antes do texto.',
                ],
                [
                    'key'          => 'field_ph_sobre_texto',
                    'label'        => 'Texto',
                    'name'         => 'texto',
                    'type'         => 'wysiwyg',
                    'tabs'         => 'all',
                    'toolbar'      => 'basic',
                    'media_upload' => 0,
                ],
                [
                    'key'   => 'field_ph_sobre_tab_cartao',
                    'label' => 'Cartão lateral',
                    'name'  => '',
                    'type'  => 'tab',
                ],
                [
                    'key'   => 'field_ph_sobre_criterios_titulo',
                    'label' => 'Título do cartão',
                    'name'  => 'criterios_titulo',
                    'type'  => 'text',
                ],
                [
                    'key'          => 'field_ph_sobre_criterios',
                    'label'        => 'Critérios',
                    'name'         => 'criterios',
                    'type'         => 'repeater',
                    'layout'       => 'table',
                    'button_label' => 'Adicionar critério',
                    'instructions' => 'Para negrito, use <strong>texto</strong>.',
                    'sub_fields'   => [
                        [
                            'key'   => 'field_ph_sobre_criterio_texto',
                            'label' => 'Critério',
                            'name'  => 'texto',
                            'type'  => 'text',
                        ],
                    ],
                ],
                [
                    'key'   => 'field_ph_sobre_temas_titulo',
                    'label' => 'Título dos temas',
                    'name'  => 'temas_titulo',
                    'type'  => 'text',
                ],
                [
                    'key'          => 'field_ph_sobre_temas',
                    'label'        => 'Campos e temas',
                    'name'         => 'temas',
                    'type'         => 'textarea',
                    'rows'         => 6,
                    'new_lines'    => '',
                    'instructions' => 'Um tema por linha.',
                ],
                $link_field('field_ph_sobre_botao', 'Botão do cartão', 'Ex.: "Indicar uma pesquisa" apontando para #indicar.'),
            ],
        ],

        // ------------------------------------------------------------ Pesquisas
        // Lista do CPT "pesquisas" agrupada por tipo de publicação, com busca,
        // ordenação e filtros (js/pandemia-humanidades.js). Sem JS a lista completa aparece.
        'pesquisas' => [
            'key'        => 'layout_ph_pesquisas',
            'name'       => 'pesquisas',
            'label'      => 'Pesquisas reunidas (lista com busca e filtros)',
            'display'    => 'block',
            'sub_fields' => [
                [
                    'key'      => 'field_ph_pesquisas_titulo',
                    'label'    => 'Título',
                    'name'     => 'titulo',
                    'type'     => 'text',
                    'required' => 1,
                    'wrapper'  => ['width' => '70'],
                ],
                $anchor_field('pesquisas', 'pesquisas'),
                [
                    'key'       => 'field_ph_pesquisas_intro',
                    'label'     => 'Texto de introdução',
                    'name'      => 'intro',
                    'type'      => 'textarea',
                    'rows'      => 2,
                    'new_lines' => '',
                ],
                [
                    'key'           => 'field_ph_pesquisas_limite',
                    'label'         => 'Pesquisas por categoria',
                    'name'          => 'limite',
                    'type'          => 'number',
                    'min'           => 1,
                    'max'           => 50,
                    'step'          => 1,
                    'default_value' => 5,
                    'instructions'  => 'Quantas aparecem em cada bloco quando o filtro está em "Todas". O botão "Ver todas" do bloco mostra o restante.',
                ],
                [
                    'key'           => 'field_ph_pesquisas_vazios',
                    'label'         => 'Mostrar tipos sem pesquisas',
                    'name'          => 'mostrar_vazios',
                    'type'          => 'true_false',
                    'ui'            => 1,
                    'default_value' => 1,
                    'instructions'  => 'Exibe o grupo com o convite "Ainda não há … nesta seleção. Indique para o Memorial". As pesquisas são cadastradas em Pesquisas, no menu do painel.',
                ],
            ],
        ],

        // -------------------------------------------------------------- Indicar
        'indicar' => [
            'key'        => 'layout_ph_indicar',
            'name'       => 'indicar',
            'label'      => 'Indicar pesquisa (formulário)',
            'display'    => 'block',
            'sub_fields' => [
                [
                    'key'     => 'field_ph_indicar_sobretitulo',
                    'label'   => 'Sobretítulo',
                    'name'    => 'sobretitulo',
                    'type'    => 'text',
                    'wrapper' => ['width' => '70'],
                ],
                $anchor_field('indicar', 'indicar'),
                [
                    'key'      => 'field_ph_indicar_titulo',
                    'label'    => 'Título',
                    'name'     => 'titulo',
                    'type'     => 'text',
                    'required' => 1,
                ],
                [
                    'key'       => 'field_ph_indicar_texto',
                    'label'     => 'Texto',
                    'name'      => 'texto',
                    'type'      => 'textarea',
                    'rows'      => 3,
                    'new_lines' => '',
                ],
                [
                    'key'          => 'field_ph_indicar_passos',
                    'label'        => 'Passos',
                    'name'         => 'passos',
                    'type'         => 'repeater',
                    'layout'       => 'table',
                    'button_label' => 'Adicionar passo',
                    'sub_fields'   => [
                        [
                            'key'   => 'field_ph_indicar_passo_texto',
                            'label' => 'Passo',
                            'name'  => 'texto',
                            'type'  => 'text',
                        ],
                    ],
                ],
                $link_field('field_ph_indicar_botao', 'Botão do formulário', 'Link do formulário (Google Forms). Marque "abrir em nova aba".'),
                [
                    'key'   => 'field_ph_indicar_nota',
                    'label' => 'Nota abaixo do botão',
                    'name'  => 'nota',
                    'type'  => 'text',
                ],
            ],
        ],
    ];
}

/**
 * Grupo de campos ACF da página (versionado em código, como o restante do tema).
 */
add_action('acf/init', 'memorial_ph_register_fields');
function memorial_ph_register_fields(): void
{
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }
    acf_add_local_field_group([
        'key'      => 'group_ph_pagina',
        'title'    => 'Pandemia e humanidades - Seções',
        'fields'   => [
            [
                'key'          => 'field_ph_secoes',
                'label'        => 'Seções da página',
                'name'         => 'ph_secoes',
                'type'         => 'flexible_content',
                'instructions' => 'Adicione, reordene ou remova as seções. Elas aparecem na página nesta ordem.',
                'button_label' => 'Adicionar seção',
                'layouts'      => memorial_ph_layouts(),
            ],
        ],
        'location' => [
            [
                [
                    'param'    => 'page_template',
                    'operator' => '==',
                    'value'    => MEMORIAL_PH_TEMPLATE,
                ],
            ],
        ],
        'position'       => 'normal',
        'style'          => 'default',
        'hide_on_screen' => ['the_content'],
    ]);
}
