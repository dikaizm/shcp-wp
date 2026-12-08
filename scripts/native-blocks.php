<?php
/**
 * One-off: turn the motto, milestone and office HTML widgets into editable widgets (milestones: the theme's
 * SHCP Milestones widget). Text is read from the widgets in the database (keeps client edits).
 * Safe to run twice. A previous version of each page stays in its revisions.
 *
 * Run: scripts/wp eval-file "$PWD/scripts/native-blocks.php"
 */

function shcp_el( $type, $settings, $children = array() ) {
	$el = array( 'id' => substr( md5( uniqid( '', true ) ), 0, 7 ), 'settings' => $settings, 'elements' => $children, 'isInner' => false );
	return 'container' === $type ? array( 'elType' => 'container' ) + $el : array( 'elType' => 'widget', 'widgetType' => $type ) + $el;
}

function shcp_box( $class, $children, $gap = 0, $row = false ) {
	$s = array(
		'content_width' => 'full',
		'flex_direction' => $row ? 'row' : 'column',
		'flex_gap' => array( 'unit' => 'px', 'size' => $gap, 'column' => (string) $gap, 'row' => (string) $gap, 'isLinked' => true ),
		'padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ),
	);
	if ( $class ) {
		$s['css_classes'] = $class;
	}
	return shcp_el( 'container', $s, $children );
}

function shcp_heading( $title, $tag, $extra = array() ) {
	return shcp_el( 'heading', array( 'title' => $title, 'header_size' => $tag ) + $extra );
}

/** SHCP Milestones widget from [ year, description HTML ] pairs; the description field is plain text. */
function shcp_milestones( array $rows ) {
	$items = array();
	foreach ( $rows as list( $year, $body ) ) {
		$body    = preg_replace( '~<br\s*/?>\s*|</p>\s*<p[^>]*>~', "\n", $body );
		$items[] = array(
			'_id'  => substr( md5( uniqid( '', true ) ), 0, 7 ),
			'year' => html_entity_decode( wp_strip_all_tags( $year ), ENT_QUOTES, 'UTF-8' ),
			'text' => trim( html_entity_decode( wp_strip_all_tags( $body ), ENT_QUOTES, 'UTF-8' ) ),
		);
	}
	return shcp_el( 'shcp-milestones', array( 'items' => $items ) );
}

function shcp_inner( $node ) {
	$out = '';
	foreach ( $node->childNodes as $c ) {
		$out .= $node->ownerDocument->saveHTML( $c );
	}
	return trim( $out );
}

/** Returns the replacement element, or null when the markup is not the shape we expect. */
function shcp_convert( $markup ) {
	$dom = new DOMDocument();
	@$dom->loadHTML( '<?xml encoding="utf-8"?><body>' . $markup . '</body>' );
	$x    = new DOMXPath( $dom );
	$body = $dom->getElementsByTagName( 'body' )->item( 0 );
	$root = $body ? $x->query( './*', $body ) : null;
	if ( ! $root || 1 !== $root->length ) {
		return null;
	}
	$root  = $root->item( 0 );
	$class = $root->getAttribute( 'class' );

	if ( 'shcp-motto' === $class ) {
		$span = $x->query( './span', $root )->item( 0 );
		if ( ! $span ) {
			return null;
		}
		$accent = shcp_inner( $span );
		$root->removeChild( $span );
		$first = trim( preg_replace( '~<br\s*/?>~', ' ', shcp_inner( $root ) ) );
		return shcp_box( '', array(
			shcp_heading( $first, 'p', array( 'align' => 'right', '_css_classes' => 'shcp-motto' ) ),
			shcp_heading( $accent, 'p', array( 'align' => 'right', '_css_classes' => 'shcp-motto shcp-motto--accent' ) ),
		) );
	}

	if ( 'shcp-milestones' !== $class && 'shcp-offices' !== $class ) {
		return null;
	}
	$items = array();
	foreach ( $x->query( './div', $root ) as $div ) {
		$title = $x->query( './h3', $div )->item( 0 );
		$body  = $x->query( './p', $div )->item( 0 );
		if ( ! $title || ! $body || 2 !== $x->query( './*', $div )->length ) {
			return null;
		}
		if ( 'shcp-milestones' === $class ) {
			$items[] = array( shcp_inner( $title ), shcp_inner( $body ) );
			continue;
		}
		// Offices: drop the pin image and its span; the pin is drawn by CSS now.
		$span    = $x->query( './span', $body )->item( 0 );
		$items[] = shcp_box( '', array(
			shcp_heading( shcp_inner( $title ), 'h3' ),
			shcp_el( 'text-editor', array( 'editor' => '<p>' . shcp_inner( $span ? $span : $body ) . '</p>' ) ),
		), 8 );
	}
	if ( ! $items ) {
		return null;
	}
	return 'shcp-milestones' === $class ? shcp_milestones( $items ) : shcp_box( $class, $items, 0, true );
}

function shcp_walk( array &$elements, &$done ) {
	foreach ( $elements as &$el ) {
		// The earlier version of this script made one container per year.
		if ( 'container' === $el['elType'] && 'shcp-milestones' === ( $el['settings']['css_classes'] ?? '' ) ) {
			$rows = array();
			foreach ( $el['elements'] as $item ) {
				$by_type = array_column( $item['elements'], 'settings', 'widgetType' );
				$rows[]  = array( $by_type['heading']['title'] ?? '', $by_type['text-editor']['editor'] ?? '' );
			}
			$el = shcp_milestones( $rows );
			++$done;
		} elseif ( 'html' === ( $el['widgetType'] ?? '' ) && preg_match( '~class="shcp-(motto|milestones|offices)"~', $el['settings']['html'] ?? '' ) ) {
			$new = shcp_convert( $el['settings']['html'] );
			if ( $new ) {
				$el = $new;
				++$done;
			} else {
				WP_CLI::warning( "Unexpected markup, left as is (widget {$el['id']})." );
			}
		} elseif ( ! empty( $el['elements'] ) ) {
			shcp_walk( $el['elements'], $done );
		}
	}
}

// Elementor silently skips saving without an editor-capable user.
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );

foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'lang' => '' ) ) as $id ) {
	$data = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
	$done = 0;
	if ( ! $data ) {
		continue;
	}
	shcp_walk( $data, $done );
	if ( $done ) {
		$ok = \Elementor\Plugin::$instance->documents->get( $id, false )->save( array( 'elements' => $data ) );
		WP_CLI::log( "$id " . get_the_title( $id ) . ": $done block(s) " . ( $ok ? 'converted' : 'SAVE FAILED' ) );
	}
}
\Elementor\Plugin::$instance->files_manager->clear_cache();
