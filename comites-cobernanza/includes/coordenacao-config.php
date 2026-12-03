<?php
/**
 * Configuração do "Comitê de Coordenação Nacional" registrada em código (vai junto com o tema):
 * - campos do ACF (antes criados pelo painel, ficavam só no banco de dados);
 * - tipo de conteúdo "coordenacao" traduzível no Polylang.
 *
 * As chaves dos campos são as mesmas usadas antes, então os valores já salvos continuam valendo.
 */
defined('ABSPATH') || exit;

add_action('acf/init', function () {
	if (!function_exists('acf_add_local_field_group')) {
		return;
	}

	// Campo "Detalhes" das sessões do Comitê de Coordenação (mesmo padrão dos comitês Assessor e Científico).
	acf_add_local_field_group(array(
		'key'      => 'group_coordenacao_detalhes',
		'title'    => 'Campo Comitê Coordenação Nacional',
		'fields'   => array(
			array(
				'key'          => 'field_coordenacao_detalhes',
				'label'        => 'Detalhes',
				'name'         => 'detalhes',
				'type'         => 'wysiwyg',
				'tabs'         => 'all',
				'toolbar'      => 'full',
				'media_upload' => 1,
				'delay'        => 0,
			),
		),
		'location' => array(
			array(
				array('param' => 'post_type', 'operator' => '==', 'value' => 'coordenacao'),
			),
		),
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'active'                => true,
	));

	// Link do card do Comitê de Coordenação na Home (o grupo "Home links" já existe no banco
	// com os links dos outros dois comitês; este campo fica num grupo próprio na mesma tela).
	acf_add_local_field_group(array(
		'key'      => 'group_home_link_coordenacao',
		'title'    => 'Home – Comitê de Coordenação Nacional',
		'fields'   => array(
			array(
				'key'          => 'field_link_comite_coordenacao',
				'label'        => 'Link Comitê de Coordenação Nacional',
				'name'         => 'link_comite_coordenacao',
				'type'         => 'text',
				'instructions' => 'Endereço da página de listagem do Comitê de Coordenação Nacional neste idioma.',
			),
		),
		'location' => array(
			array(
				array('param' => 'post_template', 'operator' => '==', 'value' => 'home.page.php'),
			),
		),
		'menu_order'            => 1,
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'active'                => true,
	));
});

// Sessões do Comitê de Coordenação traduzíveis no Polylang (como "acessor" e "cientifico").
add_filter('pll_get_post_types', function ($post_types, $is_settings) {
	$post_types['coordenacao'] = 'coordenacao';
	return $post_types;
}, 10, 2);
