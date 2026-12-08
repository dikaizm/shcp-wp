<?php
/**
 * One-off: turn the HTML boxes and the repeated containers into the theme's "Add Item" list widgets
 * (list-widgets.php), and the motto into two headings. Content is read from the database (keeps client edits).
 * Also upgrades the container-per-item version an earlier run made. Safe to run twice.
 * A previous version of each page stays in its revisions.
 *
 * Run: scripts/wp eval-file "$PWD/scripts/native-blocks.php"
 */

function shcp_id() {
	return substr( md5( uniqid( '', true ) ), 0, 7 );
}

function shcp_widget( $type, $settings ) {
	return array( 'elType' => 'widget', 'widgetType' => $type, 'id' => shcp_id(), 'settings' => $settings, 'elements' => array(), 'isInner' => false );
}

/** Milestones / Offices widget from [ title, body HTML ] pairs; the body field is plain text. */
function shcp_list( $type, array $rows ) {
	$key   = 'shcp-milestones' === $type ? 'year' : 'name';
	$plain = fn( $html ) => trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
	$items = array();
	foreach ( $rows as list( $title, $body ) ) {
		$items[] = array(
			'_id'  => shcp_id(),
			$key   => $plain( $title ),
			'text' => $plain( preg_replace( '~<br\s*/?>\s*|</p>\s*<p[^>]*>~', "\n", $body ) ),
		);
	}
	return shcp_widget( $type, array( 'items' => $items ) );
}

function shcp_text( $html ) {
	$html = preg_replace( '~<br\s*/?>\s*|</p>\s*<p[^>]*>~', "\n", (string) $html );
	return trim( html_entity_decode( strip_tags( $html, '<strong><b><em><i><sup><sub><a>' ), ENT_QUOTES, 'UTF-8' ) );
}

/** Widgets inside an element, in page order. */
function shcp_leaves( array $el ) {
	if ( 'widget' === $el['elType'] ) {
		return array( $el );
	}
	return array_merge( array(), ...array_map( 'shcp_leaves', $el['elements'] ) );
}

function shcp_signature( array $el ) {
	return 'container' === $el['elType'] ? implode( ',', array_column( shcp_leaves( $el ), 'widgetType' ) ) : '';
}

/** List widget from item containers. $map: field => [ position of the source widget, its setting ]. */
function shcp_from( $type, array $containers, array $map ) {
	$items = array();
	foreach ( $containers as $c ) {
		$leaves = shcp_leaves( $c );
		$item   = array( '_id' => shcp_id() );
		foreach ( $map as $field => list( $i, $setting ) ) {
			$value          = $leaves[ $i ]['settings'][ $setting ] ?? '';
			$item[ $field ] = is_array( $value ) ? $value : shcp_text( $value );
		}
		$items[] = $item;
	}
	return shcp_widget( $type, array( 'items' => $items ) );
}

/** Rows of repeated containers: replaces $el (or its children) with a list widget. Returns how many. */
function shcp_lists( array &$el ) {
	$kids = $el['elements'] ?? array();
	if ( 'container' !== $el['elType'] || ! $kids ) {
		return 0;
	}
	$class = $el['settings']['css_classes'] ?? '';
	$sigs  = array_map( 'shcp_signature', $kids );
	$same  = 1 === count( array_unique( $sigs ) ) ? $sigs[0] : '';

	if ( 'image,heading,text-editor' === $same && false !== strpos( $class, 'shcp-stats-row' ) ) {
		$el = shcp_from( 'shcp-list-stats', $kids, array( 'icon' => array( 0, 'image' ), 'number' => array( 1, 'title' ), 'label' => array( 2, 'editor' ) ) );
	} elseif ( 'image,heading' === $same && false !== strpos( $class, 'shcp-products' ) ) {
		$el = shcp_from( 'shcp-list-products', $kids, array( 'image' => array( 0, 'image' ), 'name' => array( 1, 'title' ) ) );
	} elseif ( 'heading,text-editor,image' === $same && 'shcp-strength' === ( $kids[0]['settings']['css_classes'] ?? '' ) ) {
		$el = shcp_from( 'shcp-list-strengths', $kids, array( 'title' => array( 0, 'title' ), 'text' => array( 1, 'editor' ), 'image' => array( 2, 'image' ) ) );
	} elseif ( 'text-editor,text-editor' === $same ) {
		$el = shcp_from( 'shcp-list-plants', $kids, array( 'name' => array( 0, 'editor' ), 'text' => array( 1, 'editor' ) ) );
	} elseif ( 'heading' === $same && count( $kids ) > 1 && 'p' === ( shcp_leaves( $kids[0] )[0]['settings']['header_size'] ?? '' ) ) {
		if ( 'center' === ( shcp_leaves( $kids[0] )[0]['settings']['align'] ?? '' ) ) {
			$el = shcp_from( 'shcp-list-certs', $kids, array( 'name' => array( 0, 'title' ) ) );
		} else { // keep the container: it holds the column width
			$el['elements'] = array( shcp_from( 'shcp-list-policy', $kids, array( 'text' => array( 0, 'title' ) ) ) );
		}
	} else {
		// Mission points: heading + text blocks sitting under the column's own title.
		$points = array_keys( $sigs, 'heading,text-editor', true );
		if ( count( $points ) < 2 || 'heading' !== ( $kids[0]['widgetType'] ?? '' ) || count( $points ) !== count( $kids ) - 1 ) {
			return 0;
		}
		$el['elements'] = array( $kids[0], shcp_from( 'shcp-list-mission', array_slice( $kids, 1 ), array( 'title' => array( 0, 'title' ), 'text' => array( 1, 'editor' ) ) ) );
	}
	return 1;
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
		return array(
			'elType' => 'container', 'id' => shcp_id(), 'isInner' => false,
			'settings' => array( 'content_width' => 'full', 'flex_direction' => 'column',
				'flex_gap' => array( 'unit' => 'px', 'size' => 0, 'column' => '0', 'row' => '0', 'isLinked' => true ),
				'padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ) ),
			'elements' => array(
				shcp_widget( 'heading', array( 'title' => $first, 'header_size' => 'p', 'align' => 'right', '_css_classes' => 'shcp-motto' ) ),
				shcp_widget( 'heading', array( 'title' => $accent, 'header_size' => 'p', 'align' => 'right', '_css_classes' => 'shcp-motto shcp-motto--accent' ) ),
			),
		);
	}

	if ( preg_match( '~^shcp-chips\b~', $class ) ) {
		$items = array();
		foreach ( $x->query( './span', $root ) as $span ) {
			$items[] = array( '_id' => shcp_id(), 'name' => shcp_text( shcp_inner( $span ) ) );
		}
		$settings = array( 'items' => $items ) + ( false !== strpos( $class, 'shcp-chips--end' ) ? array( '_css_classes' => 'shcp-chips-end' ) : array() );
		return $items ? shcp_widget( 'shcp-list-tags', $settings ) : null;
	}

	if ( 'shcp-milestones' !== $class && 'shcp-offices' !== $class ) {
		return null;
	}
	$rows = array();
	foreach ( $x->query( './div', $root ) as $div ) {
		$title = $x->query( './h3', $div )->item( 0 );
		$text  = $x->query( './p', $div )->item( 0 );
		if ( ! $title || ! $text || 2 !== $x->query( './*', $div )->length ) {
			return null;
		}
		// Offices: the address sits in a span next to the pin image; the widget adds the pin itself.
		$span   = $x->query( './span', $text )->item( 0 );
		$rows[] = array( shcp_inner( $title ), shcp_inner( $span ? $span : $text ) );
	}
	return $rows ? shcp_list( $class, $rows ) : null;
}

/** The home page's nested carousel -> the theme's Hero slider widget (design 1 = the look it had). */
function shcp_hero( array $carousel ) {
	$slides = array();
	foreach ( $carousel['elements'] as $c ) {
		$w = array();
		foreach ( shcp_leaves( $c ) as $leaf ) {
			$w[ $leaf['widgetType'] ] = $leaf['settings'];
		}
		$slides[] = array(
			'_id'    => shcp_id(),
			'design' => 'classic',
			'title'  => shcp_text( $w['heading']['title'] ?? '' ),
			'text'   => shcp_text( $w['text-editor']['editor'] ?? '' ),
			'photo'  => $c['settings']['background_image'] ?? array(),
			'cutout' => $w['image']['image'] ?? array(),
			'button' => $w['button']['text'] ?? '',
			'link'   => $w['button']['link'] ?? array( 'url' => '' ),
		);
	}
	return shcp_widget( 'shcp-hero', array( 'slides' => $slides ) );
}

function shcp_walk( array &$elements, &$done ) {
	foreach ( $elements as &$el ) {
		$class = $el['settings']['css_classes'] ?? '';
		if ( 'nested-carousel' === ( $el['widgetType'] ?? '' ) && false !== strpos( $el['settings']['_css_classes'] ?? '', 'shcp-hero-carousel' ) ) {
			$el = shcp_hero( $el );
			++$done;
		} elseif ( 'container' === $el['elType'] && in_array( $class, array( 'shcp-milestones', 'shcp-offices' ), true ) ) {
			$rows = array();
			foreach ( $el['elements'] as $item ) {
				$by_type = array_column( $item['elements'], 'settings', 'widgetType' );
				$rows[]  = array( $by_type['heading']['title'] ?? '', $by_type['text-editor']['editor'] ?? '' );
			}
			$el = shcp_list( $class, $rows );
			++$done;
		} elseif ( 'html' === ( $el['widgetType'] ?? '' ) && preg_match( '~class="shcp-(motto|milestones|offices|chips)\b~', $el['settings']['html'] ?? '' ) ) {
			$new = shcp_convert( $el['settings']['html'] );
			if ( $new ) {
				$el = $new;
				++$done;
			} else {
				WP_CLI::warning( "Unexpected markup, left as is (widget {$el['id']})." );
			}
		} elseif ( shcp_lists( $el ) ) {
			++$done;
			if ( ! empty( $el['elements'] ) ) {
				shcp_walk( $el['elements'], $done );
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
