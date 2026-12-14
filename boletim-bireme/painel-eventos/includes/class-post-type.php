<?php
/**
 * Tipo de conteúdo dos itens do painel.
 *
 * @package PainelEventos
 */

namespace PainelEventos;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra o CPT e as colunas da listagem.
 */
class Post_Type {

	const SLUG = 'painel_item';

	/**
	 * Registra o tipo. Pode ser chamado na ativação, antes do init.
	 */
	public static function register() {
		if ( post_type_exists( self::SLUG ) ) {
			return;
		}

		register_post_type(
			self::SLUG,
			array(
				'labels'              => array(
					'name'               => __( 'Conteúdos do painel', 'painel-eventos' ),
					'singular_name'      => __( 'Conteúdo do painel', 'painel-eventos' ),
					'add_new'            => __( 'Adicionar', 'painel-eventos' ),
					'add_new_item'       => __( 'Adicionar conteúdo', 'painel-eventos' ),
					'edit_item'          => __( 'Editar conteúdo', 'painel-eventos' ),
					'new_item'           => __( 'Novo conteúdo', 'painel-eventos' ),
					'view_item'          => __( 'Ver conteúdo', 'painel-eventos' ),
					'search_items'       => __( 'Pesquisar conteúdos', 'painel-eventos' ),
					'not_found'          => __( 'Nenhum conteúdo encontrado', 'painel-eventos' ),
					'not_found_in_trash' => __( 'Nenhum conteúdo na lixeira', 'painel-eventos' ),
					'all_items'          => __( 'Conteúdos', 'painel-eventos' ),
					'menu_name'          => __( 'Painel de eventos', 'painel-eventos' ),
				),
				'public'              => true,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_rest'        => true,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'menu_icon'           => 'dashicons-desktop',
				'menu_position'       => 21,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => array( 'title', 'editor', 'revisions', 'author' ),
			)
		);
	}

	/**
	 * Inclui o tipo nos conteúdos traduzíveis do Polylang.
	 *
	 * @param array<string, string>|mixed $types       Tipos já traduzíveis.
	 * @param bool                        $is_settings Contexto da tela de ajustes.
	 * @return array<string, string>
	 */
	public static function polylang_types( $types, $is_settings = false ) {
		unset( $is_settings );
		if ( ! is_array( $types ) ) {
			$types = array();
		}
		$types[ self::SLUG ] = self::SLUG;
		return $types;
	}

	/**
	 * Colunas da listagem.
	 *
	 * @param array<string, string> $columns Colunas atuais.
	 * @return array<string, string>
	 */
	public static function columns( $columns ) {
		$next = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$next['pe_target']   = __( 'Exibir em', 'painel-eventos' );
				$next['pe_order']    = __( 'Ordem', 'painel-eventos' );
				$next['pe_schedule'] = __( 'Vigência', 'painel-eventos' );
			}
			$next[ $key ] = $label;
		}
		return $next;
	}

	/**
	 * Conteúdo das colunas próprias.
	 *
	 * @param string $column  Nome da coluna.
	 * @param int    $post_id ID do item.
	 */
	public static function column_content( $column, $post_id ) {
		if ( 'pe_target' === $column ) {
			$target = (string) get_post_meta( $post_id, Meta::TARGET, true );
			$labels = array(
				'tv'     => __( 'TV', 'painel-eventos' ),
				'totem'  => __( 'Totem', 'painel-eventos' ),
				'both'   => __( 'TV e totem', 'painel-eventos' ),
			);
			echo esc_html( isset( $labels[ $target ] ) ? $labels[ $target ] : __( 'TV e totem', 'painel-eventos' ) );
			return;
		}

		if ( 'pe_order' === $column ) {
			$post = get_post( $post_id );
			echo esc_html( (string) ( $post ? (int) $post->menu_order : 0 ) );
			return;
		}

		if ( 'pe_schedule' === $column ) {
			echo esc_html( Meta::schedule_label( $post_id ) );
		}
	}

	/**
	 * Esconde o permalink: o item não tem página própria.
	 *
	 * @param string   $html HTML do permalink.
	 * @param int      $post_id ID.
	 * @param string   $new_title Título novo.
	 * @param string   $new_slug Slug novo.
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function hide_permalink( $html, $post_id, $new_title, $new_slug, $post ) {
		unset( $post_id, $new_title, $new_slug );
		if ( $post instanceof \WP_Post && self::SLUG === $post->post_type ) {
			return '';
		}
		return $html;
	}

	/**
	 * Placeholder do título.
	 *
	 * @param string   $text Texto padrão.
	 * @param \WP_Post $post Post em edição.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		if ( $post instanceof \WP_Post && self::SLUG === $post->post_type ) {
			return __( 'Título na tela', 'painel-eventos' );
		}
		return $text;
	}
}
