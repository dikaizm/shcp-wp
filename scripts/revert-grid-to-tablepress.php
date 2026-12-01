<?php
/**
 * One-off: undo migrate-tablepress.php. Matches each filled inline grid back to the TablePress
 * table with identical cells and restores the dropdown. Run: scripts/wp eval-file "$PWD/scripts/revert-grid-to-tablepress.php" --user=admin
 */
$flat = fn( $rows ) => implode( '|', array_merge( ...array_map( fn( $r ) => array_map( fn( $c ) => trim( is_array( $c ) ? $c['c'] : $c ), $r ), $rows ) ) );
$tp   = array();
foreach ( TablePress::$model_table->load_all( false ) as $id ) {
	$tp[ $id ] = $flat( TablePress::$model_table->load( $id, true, false )['data'] );
}
foreach ( get_posts( array( 'post_type' => 'application', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'lang' => '' ) ) as $post_id ) {
	$sections = get_field( 'spec_sections', $post_id );
	$changed  = false;
	foreach ( $sections ?: array() as $si => $section ) {
		foreach ( $section['tabs'] ?: array() as $ti => $tab ) {
			$g = $tab['grid'] ?? null;
			if ( empty( $g['body'] ) ) {
				continue;
			}
			$id = array_search( $flat( array_merge( array( $g['header'] ), $g['body'] ) ), $tp, true );
			if ( false === $id ) {
				WP_CLI::warning( "no match, post $post_id section $si tab $ti" );
				continue;
			}
			$sections[ $si ]['tabs'][ $ti ]['table'] = (string) $id;
			unset( $sections[ $si ]['tabs'][ $ti ]['grid'] );
			$changed = true;
			WP_CLI::log( "restored #$id (post $post_id)" );
		}
	}
	if ( $changed ) {
		update_field( 'spec_sections', $sections, $post_id );
	}
}
