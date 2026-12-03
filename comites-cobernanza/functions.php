<?php
//Register Custom Navigation Walker 
require_once get_template_directory().'/class-wp-bootstrap-navwalker.php';
//Comitê de Coordenação Nacional: campos do ACF e tradução no Polylang registrados em código
require_once get_template_directory().'/includes/coordenacao-config.php';
//Editor de blocos: carrega o lodash do WordPress antes dos plugins. O script do editor do
//MonsterInsights (google-analytics-for-wordpress 8.x) usa o lodash global sem declarar a
//dependência; nas versões novas do WordPress ele não vem mais carregado e a tela de edição quebra.
add_action('enqueue_block_editor_assets', function () {
	wp_enqueue_script('lodash');
}, 1);
//thumb, title
add_theme_support( 'post-thumbnails' );
add_theme_support( 'title-tag' );
add_theme_support( 'align-wide' );
add_action('wp_enqueue_scripts','style_top');
function style_top(){
//Add Styles Top
	wp_enqueue_style('bootstrap',get_stylesheet_directory_uri().'/css/bootstrap.min.css');
	wp_enqueue_style('style',get_stylesheet_directory_uri().'/css/style.css', array(), filemtime(get_stylesheet_directory().'/css/style.css'));
	wp_enqueue_style('fontawesome',get_stylesheet_directory_uri().'/css/fontawesome/css/all.css');
	// Fonte do menu (Figma: Roboto Regular 22px)
	wp_enqueue_style('roboto', 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap', array(), null);
	if (is_page_template('home.page.php') || is_page_template('documentos.page.php')) {
		wp_enqueue_style('home-nova', get_stylesheet_directory_uri().'/css/home.css', array('style'), filemtime(get_stylesheet_directory().'/css/home.css'));
	}
}
//Notícias do Boletim BIREME para a Home Nova (cache: 6h com sucesso, 30min com falha)
function comites_home_news($lang, $limit = 3){
	$key = 'comites_home_news_'.$lang;
	$cached = get_transient($key);
	if ($cached !== false) {
		return $cached ?: array();
	}
	$url = 'https://boletin.bireme.org'.($lang == 'es' ? '' : '/'.$lang).'/feed/?post_type=post';
	$url = apply_filters('comites_home_news_feed_url', $url, $lang);
	$timeout = function($feed){ $feed->set_timeout(5); };
	add_action('wp_feed_options', $timeout);
	$feed = fetch_feed($url);
	remove_action('wp_feed_options', $timeout);
	$items = array();
	if (!is_wp_error($feed)) {
		foreach ($feed->get_items(0, $limit) as $item) {
			$image = '';
			$enclosure = $item->get_enclosure();
			if ($enclosure) {
				$image = $enclosure->get_thumbnail() ?: (preg_match('#^image/#', (string) $enclosure->get_type()) ? $enclosure->get_link() : '');
			}
			if (!$image && preg_match('#<img[^>]+src=["\']([^"\']+)#i', (string) $item->get_content(), $m)) {
				$image = $m[1];
			}
			$items[] = array(
				'title' => html_entity_decode(wp_strip_all_tags($item->get_title()), ENT_QUOTES, 'UTF-8'),
				'link'  => $item->get_permalink(),
				'date'  => date_i18n('j M Y', $item->get_date('U')),
				'image' => $image,
			);
		}
	}
	set_transient($key, $items ?: 0, $items ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS);
	return $items;
}
//Add Scripts Footer
add_action('wp_footer','scripts_footer');
function scripts_footer(){
	wp_enqueue_script('jquery', get_stylesheet_directory_uri().'/js/jquery-3.6.0.min.js');
	wp_enqueue_script('bootstrap', get_stylesheet_directory_uri().'/js/bootstrap.min.js', array('jquery'));
	wp_enqueue_script('main',get_stylesheet_directory_uri().'/js/main.js');
}
//menu
add_action('init', 'action_init');
function action_init()
{
	register_nav_menu('Primary Menu', 'primary');
	register_nav_menu('Language', 'Language');
}
//widgets - Home
register_sidebar(array(
	'name'			=> 'Notícias Home',
	'id'			=> 'home_widget',
	'description'	=> 'Widgets Home',
	'class'			=> 'list-unstyled',
	'before_title'	=> '<h5>',
	'after_title'	=> '</h5>'
));
//Polylang
add_action('init', function() {
//Default
	pll_register_string('Terms and conditions of use', 'Terms and conditions of use','Default');
	pll_register_string('Privacy policy', 'Privacy policy', 'Default');
	pll_register_string('View more', 'View more', 'Default');
	pll_register_string('Scientific Comittee', 'Scientific Comittee', 'Default');
	pll_register_string('Advisory Committee', 'Advisory Committee', 'Default');
	pll_register_string('Reference Documents', 'Reference Documents', 'Default');
	pll_register_string('News', 'News', 'Default');
	pll_register_string('National Coordination Committee', 'National Coordination Committee', 'Default');
	pll_register_string('No sessions published yet', 'No sessions published yet', 'Default');
	pll_register_string('View less', 'View less', 'Default');
	pll_register_string('News could not be loaded right now.', 'News could not be loaded right now.', 'Default');
});
//Custom Post Type
add_action('init', 'custon_posts');
function custon_posts(){
	registrar_custom_post_type();
}
function registrar_custom_post_type() {
// Comité Científico
	$descritivosCientifico = array(
		'name' 				=> 'Cientifico',
		'singular_name' 	=> 'Cientifico',
		'add_new' 			=> 'Add New Cientifico',
		'add_new_item' 		=> 'Add Cientifico',
		'edit_item' 		=> 'Edit Cientifico',
		'new_item' 			=> 'New Cientifico',
		'view_item' 		=> 'View Cientifico',
		'search_items' 		=> 'Search Cientifico',
		'not_found' 		=>  'No Cientifico Found',
		'not_found_in_trash'=> 'No Cientifico in Trash',
		'parent_item_colon' => '',
		'menu_name' 		=> 'Comite Cientifico'
	);
	$argsCientifico = array(
		'labels' 			=> $descritivosCientifico,
		'public' 			=> true,
		'hierarchical' 		=> false,
		'menu_position' 	=> 11,
		'supports' 			=> array('title','editor','excerpt'),
		'menu_icon'         => 'dashicons-media-spreadsheet'
	);
	register_post_type( 'cientifico' , $argsCientifico );
	// Comité Acessor
	$descritivosAcessor = array(
		'name' 				=> 'Acessor',
		'singular_name' 	=> 'Acessor',
		'add_new' 			=> 'Add New Acessor',
		'add_new_item' 		=> 'Add Acessor',
		'edit_item' 		=> 'Edit Acessor',
		'new_item' 			=> 'New Acessor',
		'view_item' 		=> 'View Acessor',
		'search_items' 		=> 'Search Acessor',
		'not_found' 		=>  'No Acessor Found',
		'not_found_in_trash'=> 'No Acessor in Trash',
		'parent_item_colon' => '',
		'menu_name' 		=> 'Comite Acessor'
	);
	$argsAcessor = array(
		'labels' 			=> $descritivosAcessor,
		'public' 			=> true,
		'hierarchical' 		=> false,
		'menu_position' 	=> 11,
		'supports' 			=> array('title','editor','excerpt'),
		'menu_icon'         => 'dashicons-media-spreadsheet'
	);
	register_post_type( 'acessor' , $argsAcessor );
	// Comitê de Coordenação Nacional
	$descritivosCoordenacao = array(
		'name' 				=> 'Coordenacao',
		'singular_name' 	=> 'Coordenacao',
		'add_new' 			=> 'Add New Coordenacao',
		'add_new_item' 		=> 'Add Coordenacao',
		'edit_item' 		=> 'Edit Coordenacao',
		'new_item' 			=> 'New Coordenacao',
		'view_item' 		=> 'View Coordenacao',
		'search_items' 		=> 'Search Coordenacao',
		'not_found' 		=>  'No Coordenacao Found',
		'not_found_in_trash'=> 'No Coordenacao in Trash',
		'parent_item_colon' => '',
		'menu_name' 		=> 'Comite Coordenacao Nacional'
	);
	$argsCoordenacao = array(
		'labels' 			=> $descritivosCoordenacao,
		'public' 			=> true,
		'hierarchical' 		=> false,
		'menu_position' 	=> 11,
		'supports' 			=> array('title','editor','excerpt'),
		'menu_icon'         => 'dashicons-media-spreadsheet'
	);
	register_post_type( 'coordenacao' , $argsCoordenacao );
}
// Prefixos de idioma (/pt/, /en/) nas regras de URL.
// Esta versão do Polylang só registra os filtros que adicionam os prefixos no gancho
// pre_option_rewrite_rules, que o WP atual não dispara ao regravar as regras. Qualquer
// flush (deste tema, de outro plugin ou do wp-cli) gravava as regras sem os prefixos e
// as subpáginas em PT/EN davam 404. Aqui os filtros são preparados antes de qualquer
// flush da requisição (os flushes são adiados pelo WP para wp_loaded, prioridade 10) e,
// se as regras salvas estiverem sem prefixo, elas são regravadas.
add_action('wp_loaded', function(){
	if (!function_exists('PLL') || !PLL() || empty(PLL()->links_model) || !method_exists(PLL()->links_model, 'prepare_rewrite_rules')) {
		return;
	}
	PLL()->links_model->prepare_rewrite_rules(false);
	$regras = get_option('rewrite_rules');
	if (is_array($regras) && $regras) {
		foreach ($regras as $regra) {
			if (strpos($regra, 'lang=$matches[1]&pagename=') !== false) {
				return; // regras com prefixo: tudo certo
			}
		}
	}
	// No máximo uma regravação a cada 5 minutos: se a verificação falhar sempre (por exemplo,
	// sem páginas traduzidas), visitantes anônimos não podem forçar uma escrita no banco por visita.
	if (get_transient('comites_rewrite_heal')) {
		return;
	}
	set_transient('comites_rewrite_heal', 1, 5 * MINUTE_IN_SECONDS);
	flush_rewrite_rules(false);
}, 0);
// Correção RSS: o Boletim BIREME pode resolver para um IP interno na rede da BIREME, e o
// WordPress recusa URLs "inseguras". A exceção vale só para esse host. Antes valia para
// qualquer URL com "xml", "rss" ou "feed", o que deixava qualquer requisição
// wp_safe_remote_* (pingback anônimo, descoberta de oEmbed, widget RSS) alcançar
// endereços internos (SSRF).
function http_request_local( $args, $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	if ( in_array( $host, array( 'boletin.bireme.org' ), true ) && in_array( $scheme, array( 'http', 'https' ), true ) ) {
		$args['reject_unsafe_urls'] = false;
	}
	return $args;
}
add_filter( 'http_request_args', 'http_request_local', 5, 2 );



//////////////////////////////////////////// Menu boostrap 5 ////////////////////////////////////////////////////////
class bootstrap_5_wp_nav_menu_walker extends Walker_Nav_menu
{
	private $current_item;
	private $dropdown_menu_alignment_values = [
		'dropdown-menu-start',
		'dropdown-menu-end',
		'dropdown-menu-sm-start',
		'dropdown-menu-sm-end',
		'dropdown-menu-md-start',
		'dropdown-menu-md-end',
		'dropdown-menu-lg-start',
		'dropdown-menu-lg-end',
		'dropdown-menu-xl-start',
		'dropdown-menu-xl-end',
		'dropdown-menu-xxl-start',
		'dropdown-menu-xxl-end'
	];

	function start_lvl(&$output, $depth = 0, $args = array())
	{
		$dropdown_menu_class[] = '';
		foreach($this->current_item->classes as $class) {
			if(in_array($class, $this->dropdown_menu_alignment_values)) {
				$dropdown_menu_class[] = $class;
			}
		}
		$indent = str_repeat("\t", $depth);
		$submenu = ($depth > 0) ? ' sub-menu' : '';
		$output .= "\n$indent<ul class=\"dropdown-menu$submenu " . esc_attr(implode(" ",$dropdown_menu_class)) . " depth_$depth\">\n";
	}

	function start_el(&$output, $item, $depth = 0, $args = array(), $id = 0)
	{
		$this->current_item = $item;
		$indent = ($depth) ? str_repeat("\t", $depth) : '';
		$li_attributes = '';
		$class_names = $value = '';
		$classes = empty($item->classes) ? array() : (array) $item->classes;
		$classes[] = ($args->walker->has_children) ? 'dropdown' : '';
		$classes[] = 'nav-item';
		$classes[] = 'nav-item-' . $item->ID;
		if ($depth && $args->walker->has_children) {
			$classes[] = 'dropdown-menu dropdown-menu-end';
		}
		$class_names =  join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args));
		$class_names = ' class="' . esc_attr($class_names) . '"';
		$id = apply_filters('nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args);
		$id = strlen($id) ? ' id="' . esc_attr($id) . '"' : '';
		$output .= $indent . '<li ' . $id . $value . $class_names . $li_attributes . '>';
		$attributes = !empty($item->attr_title) ? ' title="' . esc_attr($item->attr_title) . '"' : '';
		$attributes .= !empty($item->target) ? ' target="' . esc_attr($item->target) . '"' : '';
		$attributes .= !empty($item->xfn) ? ' rel="' . esc_attr($item->xfn) . '"' : '';
		$attributes .= !empty($item->url) ? ' href="' . esc_attr($item->url) . '"' : '';
		$active_class = ($item->current || $item->current_item_ancestor) ? 'active' : '';
		$attributes .= ($args->walker->has_children) ? ' class="nav-link ' . $active_class . ' dropdown-toggle" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"' : ' class="nav-link ' . $active_class . '"';
		$item_output = $args->before;
		$item_output .= ($depth > 0) ? '<a class="dropdown-item"' . $attributes . '>' : '<a' . $attributes . '>';
		$item_output .= $args->link_before . apply_filters('the_title', $item->title, $item->ID) . $args->link_after;
		$item_output .= '</a>';
		$item_output .= $args->after;
		$output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
	}
}
?>