<?php
/**
 * Plugin Name: Painel de Eventos
 * Description: Exibe conteúdos de um evento em TV (horizontal, automática) e totem (vertical, interativo). Não depende de ACF: os campos ficam em post meta nativo. Compatível com Polylang.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: BIREME
 * Text Domain: painel-eventos
 *
 * Rotas públicas (permalinks amigáveis):
 *   /display/tv/
 *   /display/totem/
 * Sem permalinks amigáveis:
 *   /?pe_screen=tv
 *   /?pe_screen=totem
 *
 * @package PainelEventos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PE_VERSION', '1.0.0' );
define( 'PE_FILE', __FILE__ );
define( 'PE_DIR', plugin_dir_path( __FILE__ ) );
define( 'PE_URL', plugin_dir_url( __FILE__ ) );

require_once PE_DIR . 'includes/class-options.php';
require_once PE_DIR . 'includes/class-languages.php';
require_once PE_DIR . 'includes/class-post-type.php';
require_once PE_DIR . 'includes/class-meta.php';
require_once PE_DIR . 'includes/class-settings.php';
require_once PE_DIR . 'includes/class-frontend.php';
require_once PE_DIR . 'includes/class-plugin.php';

register_activation_hook( PE_FILE, array( 'PainelEventos\Plugin', 'activate' ) );
register_deactivation_hook( PE_FILE, array( 'PainelEventos\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'PainelEventos\Plugin', 'boot' ) );
