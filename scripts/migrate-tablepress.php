<?php
/**
 * Copy legacy TablePress tables used by applications into the inline "Table" grid of each tab.
 * Tables with merged cells (#colspan#/#rowspan#) are skipped: the grid cannot express them.
 * Idempotent. Run: scripts/wp eval-file "$PWD/scripts/migrate-tablepress.php" --user=admin
 */
$cell = fn( $v ) => array( 'c' => $v );
foreach ( get_posts( array( 'post_type' => 'application', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'lang' => '' ) ) as $post_id ) {
	$sections = get_field( 'spec_sections', $post_id );
	$changed  = false;
	foreach ( $sections ?: array() as $si => $section ) {
		foreach ( $section['tabs'] ?: array() as $ti => $tab ) {
			$tid = $tab['table'] ?? '';
			if ( ! $tid || ! empty( $tab['grid'] ) ) {
				continue;
			}
			$data = TablePress::$model_table->load( $tid, true, false )['data'] ?? array();
			if ( ! $data || preg_grep( '/#(col|row)span#/', array_merge( ...$data ) ) ) {
				WP_CLI::log( "skip #$tid (post $post_id): merged cells" );
				continue;
			}
			$head = array_shift( $data );
			$sections[ $si ]['tabs'][ $ti ]['grid']  = array(
				'use_header' => true,
				'header'     => array_map( $cell, $head ),
				'body'       => array_map( fn( $r ) => array_map( $cell, $r ), $data ),
			);
			$sections[ $si ]['tabs'][ $ti ]['table'] = '';
			$changed = true;
			WP_CLI::log( "migrated #$tid (post $post_id)" );
		}
	}
	if ( $changed ) {
		update_field( 'spec_sections', $sections, $post_id );
	}
}
