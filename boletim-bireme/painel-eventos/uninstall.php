<?php
/**
 * Remove dados do plugin quando ele é apagado pelo painel.
 * Desativar não dispara este arquivo: os conteúdos permanecem.
 *
 * @package PainelEventos
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Apaga conteúdos e opções de um site.
 */
function painel_eventos_uninstall_site() {
	$ids = get_posts(
		array(
			'post_type'      => 'painel_item',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $ids as $id ) {
		wp_delete_post( (int) $id, true );
	}

	delete_option( 'painel_eventos_settings' );
	delete_option( 'painel_eventos_rewrite_version' );
	delete_option( 'painel_eventos_caps' );
}

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		painel_eventos_uninstall_site();
		restore_current_blog();
	}
} else {
	painel_eventos_uninstall_site();
}

foreach ( array( 'administrator', 'editor' ) as $role_name ) {
	$role = get_role( $role_name );
	if ( $role ) {
		$role->remove_cap( 'manage_painel_eventos' );
	}
}
