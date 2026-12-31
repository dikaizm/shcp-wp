<?php
/**
 * SHCP child theme: application post type, ACF fields and shortcodes used by the Elementor templates.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', function () {
	$ver = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'shcp', get_stylesheet_uri(), array( 'hello-elementor' ), $ver );
	wp_enqueue_script( 'shcp', get_stylesheet_directory_uri() . '/assets/site.js', array(), $ver, array( 'strategy' => 'defer' ) );
} );

// Labels used inside templates shared by both languages.
function shcp_t( $key ) {
	$strings = array(
		'learn_more'   => array( 'en' => 'Learn More', 'id' => 'Selengkapnya' ),
		'detail_other' => array( 'en' => 'Explore Other Applications', 'id' => 'Lihat Aplikasi Lainnya' ),
		'detail_quote' => array( 'en' => 'Get Product Quotation', 'id' => 'Minta Penawaran Harga' ),
		'footer_about' => array(
			'en' => 'SHCP manufactures Unsaturated Polyester and Alkyd Resins in Singapore and Indonesia, also supplies a complete range of FRP materials. SHCP has been serving industrial customers since 1974.',
			'id' => 'SHCP memproduksi Unsaturated Polyester Resin dan Alkyd Resin di Singapura dan Indonesia, serta memasok rangkaian lengkap material FRP. SHCP telah melayani pelanggan industri sejak 1974.',
		),
	);
	$lang = function_exists( 'pll_current_language' ) ? pll_current_language() : 'en';
	return $strings[ $key ][ $lang ] ?? $strings[ $key ]['en'] ?? '';
}

// Link to a page in the current language, by its English slug.
function shcp_page_url( $en_slug ) {
	$page = get_page_by_path( $en_slug );
	$id   = $page && function_exists( 'pll_get_post' ) ? ( pll_get_post( $page->ID ) ?: $page->ID ) : ( $page->ID ?? 0 );
	return $id ? get_permalink( $id ) : home_url( '/' );
}

// [shcp_t key=footer_about]
add_shortcode( 'shcp_t', fn( $atts ) => '<p class="shcp-t">' . esc_html( shcp_t( $atts['key'] ?? '' ) ) . '</p>' );

// [shcp_btn key=learn_more href=#details icon=down]
add_shortcode( 'shcp_btn', function ( $atts ) {
	$atts = shortcode_atts( array( 'key' => '', 'href' => '#', 'icon' => 'right', 'style' => '' ), $atts );
	return sprintf( '<a class="shcp-btn %s" href="%s">%s<i class="shcp-btn__icon shcp-btn__icon--%s" aria-hidden="true"></i></a>',
		esc_attr( $atts['style'] ), esc_url( $atts['href'] ), esc_html( shcp_t( $atts['key'] ) ), esc_attr( $atts['icon'] ) );
} );

// [shcp_detail_buttons] bottom buttons of the application detail template.
add_shortcode( 'shcp_detail_buttons', function () {
	return '<div class="shcp-detail-buttons">'
		. sprintf( '<a class="shcp-btn shcp-btn--outline" href="%s">%s</a>', esc_url( shcp_page_url( 'applications' ) ), esc_html( shcp_t( 'detail_other' ) ) )
		. sprintf( '<a class="shcp-btn" href="%s">%s<i class="shcp-btn__icon shcp-btn__icon--right" aria-hidden="true"></i></a>', esc_url( shcp_page_url( 'contact-us' ) . '#form' ), esc_html( shcp_t( 'detail_quote' ) ) )
		. '</div>';
} );

add_action( 'after_setup_theme', function () {
	register_nav_menus( array(
		'shcp-primary' => 'Header menu',
		'shcp-footer'  => 'Footer menu',
	) );
} );

// [shcp_menu location="shcp-primary"] menu by location, so Polylang can swap it per language.
add_shortcode( 'shcp_menu', function ( $atts ) {
	$atts = shortcode_atts( array( 'location' => 'shcp-primary' ), $atts );
	return wp_nav_menu( array(
		'theme_location' => $atts['location'],
		'container'      => 'nav',
		'container_class' => 'shcp-menu shcp-menu--' . sanitize_html_class( $atts['location'] ),
		'fallback_cb'    => '__return_empty_string',
		'depth'          => 1,
		'echo'           => false,
	) );
} );

// Applications list opens in "Sort by Order" mode, the only mode where Simple Page Ordering allows dragging rows.
add_action( 'load-edit.php', function () {
	if ( 'application' === ( $_GET['post_type'] ?? '' ) && ! isset( $_GET['orderby'] ) && ! isset( $_GET['s'] ) && ! isset( $_GET['id'] ) ) {
		wp_safe_redirect( add_query_arg( array( 'orderby' => 'menu_order title', 'order' => 'asc', 'id' => 'simple-page-ordering' ) ) );
		exit;
	}
} );

// Default sidebar order on the application edit screen (a user's own drag-and-drop order still wins).
add_filter( 'get_user_option_meta-box-order_application', fn( $order ) => $order ?: array(
	'side'     => 'submitdiv,product_linediv,postimagediv,ml_box,pageparentdiv',
	'normal'   => '',
	'advanced' => '',
) );

add_action( 'init', function () {
	register_post_type( 'application', array(
		'label'        => 'Applications',
		'labels'       => array(
			'singular_name' => 'Application',
			'add_new'       => 'Add Application',
			'add_new_item'  => 'Add New Application',
			'edit_item'     => 'Edit Application',
			'all_items'     => 'All Applications',
		),
		'public'       => true,
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'applications' ),
		'menu_icon'    => 'dashicons-screenoptions',
		'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
		// Classic edit screen: title, featured image and the fields below. Simpler than the block editor for editors.
		'show_in_rest' => false,
	) );

	register_taxonomy( 'product_line', 'application', array(
		'label'             => 'Product lines',
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'product-line' ),
	) );
} );

add_action( 'acf/include_fields', function () {
	acf_add_local_field_group( array(
		'key'      => 'group_shcp_application',
		'title'    => 'Application details',
		'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'application' ) ) ),
		'fields'   => array(
			array( 'key' => 'field_shcp_intro', 'name' => 'intro', 'label' => 'Hero intro', 'instructions' => 'Short paragraph shown under the page title in the top banner. About 2-3 sentences.', 'type' => 'textarea', 'rows' => 4 ),
			array(
				'key'          => 'field_shcp_benefits',
				'name'         => 'benefits',
				'label'        => 'Benefits',
				'instructions' => 'Optional. Short highlights shown as a row of columns above the specification tables. One row per benefit; leave empty to hide the row. Best with 3-4.',
				'type'         => 'repeater',
				'layout'       => 'table',
				'button_label' => 'Add benefit',
				'sub_fields'   => array(
					array( 'key' => 'field_shcp_benefit_title', 'name' => 'title', 'label' => 'Title', 'instructions' => 'Bold heading of the benefit, a few words.', 'type' => 'text' ),
					array( 'key' => 'field_shcp_benefit_text', 'name' => 'text', 'label' => 'Text', 'instructions' => 'One or two sentences under the title.', 'type' => 'textarea', 'rows' => 3 ),
				),
			),
			array(
				'key'          => 'field_shcp_sections',
				'name'         => 'spec_sections',
				'label'        => 'Specification sections',
				'instructions' => 'Manage tables in TablePress using the Table dropdown to edit, add rows or columns, or import CSV/Excel files. Sections with headings are collapsible. Tables without headings appear directly.',
				'type'         => 'repeater',
				'layout'       => 'block',
				'button_label' => 'Add section',
				'sub_fields'   => array(
					array( 'key' => 'field_shcp_section_heading', 'name' => 'heading', 'label' => 'Heading', 'instructions' => 'Title of a collapsible block. Leave empty to show the table directly with no block.', 'type' => 'text' ),
					array( 'key' => 'field_shcp_section_text', 'name' => 'text', 'label' => 'Description', 'instructions' => 'Optional text shown above the tabs or table.', 'type' => 'textarea', 'rows' => 2 ),
					array(
						'key'          => 'field_shcp_section_tabs',
						'name'         => 'tabs',
						'label'        => 'Variant tabs',
						'instructions' => 'Assign a table to each tab using the dropdown. Click Edit to modify tables or Add New Table / Import Table to create or import CSV/Excel files. Tabs without a table appear greyed out. For a table without tabs, leave the tab name blank and use a single row.',
						'type'         => 'repeater',
						'layout'       => 'table',
						'button_label' => 'Add tab',
						'sub_fields'   => array(
							array( 'key' => 'field_shcp_tab_label', 'name' => 'label', 'label' => 'Tab label', 'instructions' => 'Name on the tab button, e.g. Long Oil Alkyd.', 'type' => 'text' ),
							array( 'key' => 'field_shcp_tab_table', 'name' => 'table', 'label' => 'Table', 'type' => 'select', 'allow_null' => 1, 'ui' => 1, 'choices' => array() ),
						),
					),
				),
			),
		),
	) );
} );

// Tab "Table" dropdown lists TablePress tables.
add_filter( 'acf/load_field/key=field_shcp_tab_table', function ( $field ) {
	$field['instructions'] = '<a href="' . esc_url( shcp_tp_url( '&action=add' ) ) . '" target="_blank">Add new table &#8599;</a> &middot; <a href="' . esc_url( shcp_tp_url( '&action=import' ) ) . '" target="_blank">Import table &#8599;</a>'
		. '<br>Templates: ' . implode( ' &middot; ', array_map(
			fn( $label, $file ) => sprintf( '<a href="%s" download>%s</a>', esc_url( get_stylesheet_directory_uri() . '/assets/table-templates/' . $file ), $label ),
			array( 'CSV', 'Excel', 'Merged header' ),
			array( 'table-template.csv', 'table-template.xlsx', 'table-template-merged-header.csv' )
		) );
	if ( class_exists( 'TablePress' ) ) {
		foreach ( TablePress::$model_table->load_all( false ) as $id ) {
			$table                    = TablePress::$model_table->load( $id, false, false );
			$field['choices'][ $id ] = "#$id " . ( $table['name'] ?? '' );
		}
	}
	return $field;
} );

// Per tab: "Edit this table" link under the dropdown, following the selection live. Add/import links sit in the column header (load_field above).
// Injected by script because ACF hides per-row help text in table-layout repeaters.
function shcp_tp_url( $args ) {
	return admin_url( 'admin.php?page=tablepress' . $args );
}
add_action( 'acf/input/admin_footer', function () {
	?>
	<script>
	(function ($) {
		var url = <?php echo wp_json_encode( shcp_tp_url( '&action=' ) ); ?>;
		var key = '.acf-field[data-key="field_shcp_tab_table"]';
		function sync(f) {
			var id = f.find('select').val();
			f.find('.shcp-tp-edit').attr('href', url + 'edit&table_id=' + id).toggle(!!id);
		}
		function init(root) {
			$(root).find(key).add($(root).filter(key)).each(function () {
				var f = $(this);
				if (!f.find('.shcp-tp-links').length) {
					f.find('.acf-input').append('<div class="shcp-tp-links" style="margin-top:6px;font-size:12px;line-height:1.6">'
						+ '<a class="shcp-tp-edit" target="_blank">Edit this table &#8599;</a></div>');
				}
				sync(f);
			});
		}
		$(document).on('change', key + ' select', function () { sync($(this).closest('.acf-field')); });
		$(function () { init(document); });
		acf.addAction('append', init);
	})(jQuery);
	</script>
	<?php
} );

// TablePress import: CSV and Excel (.xlsx) uploads only. Export: CSV only (TablePress cannot export .xlsx).
add_filter( 'tablepress_exporters', fn( $exporters ) => array_intersect_key( $exporters, array( 'csv' => 1 ) ) );

add_action( 'admin_post_tablepress_import', function () {
	$names = (array) ( $_FILES['import_file_upload']['name'] ?? array() );
	$ok    = 'file-upload' === ( $_POST['import']['source'] ?? '' ) && array_filter( $names );
	foreach ( array_filter( $names ) as $name ) {
		$ok = $ok && in_array( strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ), array( 'csv', 'xlsx' ), true );
	}
	if ( ! $ok ) {
		TablePress::redirect( array( 'action' => 'import', 'message' => 'error_import', 'error_details' => 'Only CSV (.csv) and Excel (.xlsx) file uploads are accepted.' ) );
	}
}, 1 );

add_action( 'admin_footer', function () {
	if ( 'tablepress' !== ( $_GET['page'] ?? '' ) || ! in_array( $_GET['action'] ?? '', array( 'import', 'export' ), true ) ) {
		return;
	}
	?>
	<script>
	(function () {
		function tidy() {
			var f = document.getElementById('tables-import-file-upload');
			if (f) f.accept = '.csv,.xlsx';
			['url', 'server', 'form-field'].forEach(function (v) {
				var r = document.querySelector('input[name="import[source]"][value="' + v + '"]');
				if (r) r.parentElement.parentElement.style.display = 'none';
			});
			document.querySelectorAll('.wrap p').forEach(function (e) {
				var t = e.textContent.trim();
				if (t.indexOf('To export, select') === 0) e.textContent = 'Select the tables to export, then choose the CSV delimiter. Files are exported as CSV (table data only, no table options). If you choose more than one table, the files are stored in a ZIP archive.';
			});
			document.querySelectorAll('p, span, div').forEach(function (e) {
				if (e.children.length) return;
				var t = e.textContent.trim();
				if (t.indexOf('TablePress can import') === 0) e.textContent = 'Import tables from CSV (.csv) or Excel (.xlsx) files.';
				if (t.indexOf('multiple tables by placing them in a ZIP') > -1) e.textContent = 'Accepted files: .csv and .xlsx. The first row is the table header.';
			});
		}
		tidy();
		new MutationObserver(tidy).observe(document.body, { childList: true, subtree: true });
	})();
	</script>
	<?php
} );

// New TablePress tables start styled for this site: no DataTables JS, no zebra/hover.
add_filter( 'tablepress_table_template', function ( $table ) {
	$table['options']['use_datatables']         = false;
	$table['options']['alternating_row_colors'] = false;
	$table['options']['row_hover']              = false;
	$table['options']['print_name']             = false;
	return $table;
} );

// [shcp_lang] Eng / Ind pill switcher.
add_shortcode( 'shcp_lang', function () {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}
	$labels = array( 'en' => 'Eng', 'id' => 'Ind' );
	$out    = '';
	foreach ( pll_the_languages( array( 'raw' => 1, 'hide_if_empty' => 0, 'hide_if_no_translation' => 0 ) ) as $lang ) {
		$out .= sprintf(
			'<a href="%s" class="%s" lang="%s">%s</a>',
			esc_url( $lang['url'] ),
			$lang['current_lang'] ? 'is-current' : '',
			esc_attr( $lang['locale'] ),
			esc_html( $labels[ $lang['slug'] ] ?? $lang['name'] )
		);
	}
	return '<nav class="shcp-lang" aria-label="Language">' . $out . '</nav>';
} );

// [shcp_benefits] benefit columns of the current application.
add_shortcode( 'shcp_benefits', function () {
	$out = '';
	foreach ( get_field( 'benefits' ) ?: array() as $b ) {
		$out .= '<div><h3>' . esc_html( $b['title'] ) . '</h3><p>' . esc_html( $b['text'] ) . '</p></div>';
	}
	return $out ? '<div class="shcp-benefits">' . $out . '</div>' : '';
} );

function shcp_render_table( $id ) {
	if ( ! $id ) {
		return '';
	}
	// Long text cells get a span, so mobile CSS can wrap them while codes and numbers stay on one line.
	$html = do_shortcode( '[table id=' . absint( $id ) . ' use_datatables=false /]' );
	return preg_replace( '~(<td[^>]*>)((?:[^<]|<br\s*/?>){40,})(?=</td>)~', '$1<span class="shcp-long">$2</span>', $html );
}

// [shcp_spec] spec sections: optional collapsible heading, description, variant tabs of TablePress tables.
add_shortcode( 'shcp_spec', function () {
	$out = '';
	foreach ( get_field( 'spec_sections' ) ?: array() as $n => $section ) {
		$tabs = $section['tabs'] ?: array();
		$body = $section['text'] ? '<p class="shcp-spec-text">' . esc_html( $section['text'] ) . '</p>' : '';

		if ( 1 === count( $tabs ) && '' === trim( (string) $tabs[0]['label'] ) ) {
			$body .= '<div class="shcp-spec-panel">' . shcp_render_table( $tabs[0]['table'] ) . '</div>';
		} elseif ( $tabs ) {
			$current = null;
			foreach ( $tabs as $i => $tab ) {
				if ( null === $current && $tab['table'] ) {
					$current = $i;
				}
			}
			$body .= '<div class="shcp-spec-tabs" role="tablist">';
			foreach ( $tabs as $i => $tab ) {
				$body .= sprintf(
					'<button type="button" role="tab" aria-selected="%s"%s>%s</button>',
					$i === $current ? 'true' : 'false',
					$tab['table'] ? '' : ' disabled',
					esc_html( $tab['label'] )
				);
			}
			$body .= '</div>';
			foreach ( $tabs as $i => $tab ) {
				if ( $tab['table'] ) {
					$body .= sprintf( '<div class="shcp-spec-panel" role="tabpanel"%s>%s</div>', $i === $current ? '' : ' hidden', shcp_render_table( $tab['table'] ) );
				} else {
					$body .= '<div class="shcp-spec-panel" role="tabpanel" hidden></div>';
				}
			}
		}

		if ( $section['heading'] ) {
			$out .= sprintf( '<details class="shcp-spec"%s><summary>%s</summary>%s</details>', $n ? '' : ' open', esc_html( $section['heading'] ), $body );
		} else {
			$out .= '<div class="shcp-spec">' . $body . '</div>';
		}
	}
	return $out ? '<div class="shcp-specs">' . $out . '</div>' : '';
} );

// Our CF7 markup is laid out with CSS grid; auto <p>/<br> would break it.
add_filter( 'wpcf7_autop_or_not', '__return_false' );

// Section reveal (fade in + small move up): the class is set before first paint so sections
// never flash visible-then-hidden. If site.js doesn't confirm within 4s, everything is shown.
add_action( 'wp_head', function () {
	if ( ! apply_filters( 'shcp_reveal_enabled', true ) ) {
		return;
	}
	// Not inside the Elementor editor preview: new sections must stay visible while editing.
	if ( isset( $_GET['elementor-preview'] ) || ( class_exists( '\\Elementor\\Plugin' ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) ) {
		return;
	}
	echo "<script>(function(d){d.classList.add('shcp-js');setTimeout(function(){d.classList.contains('shcp-ready')||d.classList.remove('shcp-js')},4000)})(document.documentElement)</script>\n";
}, 1 );

// Footer text is editable under "Footer" in the WP admin (SCF options page). Contact details are shared;
// company name, address and about text are written per language (the front end picks by Polylang language).
function shcp_footer_defaults() {
	return array(
		'footer_email'      => 'enquiry@shcp.com.sg',
		'footer_tel'        => '(65) 6268 8255',
		'footer_fax'        => '(65) 6265 6855',
		'footer_company_en' => 'Singapore Highpolymer Chemical Products Pte Ltd',
		'footer_address_en' => "21 Tanjong Penjuru,\nJurong Industrial Estate, Singapore 609022",
		'footer_about_en'   => 'SHCP manufactures Unsaturated Polyester and Alkyd Resins in Singapore and Indonesia, also supplies a complete range of FRP materials. SHCP has been serving industrial customers since 1974.',
		'footer_company_id' => 'Singapore Highpolymer Chemical Products Pte Ltd',
		'footer_address_id' => "21 Tanjong Penjuru,\nJurong Industrial Estate, Singapore 609022",
		'footer_about_id'   => 'SHCP memproduksi Unsaturated Polyester Resin dan Alkyd Resin di Singapura dan Indonesia, serta memasok rangkaian lengkap material FRP. SHCP telah melayani pelanggan industri sejak 1974.',
	);
}

add_action( 'acf/init', function () {
	acf_add_options_page( array(
		'page_title' => 'Footer',
		'menu_title' => 'Footer',
		'menu_slug'  => 'shcp-footer',
		'capability' => 'edit_posts',
		'icon_url'   => 'dashicons-editor-alignleft',
		'position'   => 59,
		'redirect'   => false,
	) );
} );

add_action( 'acf/include_fields', function () {
	$per_lang = function ( $lang, $label ) {
		return array(
			array( 'key' => "field_shcp_footer_tab_$lang", 'label' => $label, 'type' => 'tab', 'placement' => 'top' ),
			array( 'key' => "field_shcp_footer_company_$lang", 'name' => "footer_company_$lang", 'label' => 'Company name', 'type' => 'text' ),
			array( 'key' => "field_shcp_footer_address_$lang", 'name' => "footer_address_$lang", 'label' => 'Address', 'type' => 'textarea', 'rows' => 3, 'new_lines' => '', 'instructions' => 'Each line break shows as a new line in the footer.' ),
			array( 'key' => "field_shcp_footer_about_$lang", 'name' => "footer_about_$lang", 'label' => 'About text', 'type' => 'textarea', 'rows' => 4 ),
		);
	};
	acf_add_local_field_group( array(
		'key'      => 'group_shcp_footer',
		'title'    => 'Footer',
		'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'shcp-footer' ) ) ),
		'fields'   => array_merge(
			array(
				array( 'key' => 'field_shcp_footer_tab_contact', 'label' => 'Contact details', 'type' => 'tab', 'placement' => 'top' ),
				array( 'key' => 'field_shcp_footer_email', 'name' => 'footer_email', 'label' => 'Email', 'type' => 'email', 'instructions' => 'Shared by both languages.' ),
				array( 'key' => 'field_shcp_footer_tel', 'name' => 'footer_tel', 'label' => 'Telephone', 'type' => 'text', 'wrapper' => array( 'width' => 50 ) ),
				array( 'key' => 'field_shcp_footer_fax', 'name' => 'footer_fax', 'label' => 'Fax', 'type' => 'text', 'wrapper' => array( 'width' => 50 ) ),
			),
			$per_lang( 'en', 'English' ),
			$per_lang( 'id', 'Bahasa Indonesia' )
		),
	) );
} );

// Value of a footer field for the current language; falls back to the built-in text while the field is empty.
function shcp_footer_field( $name ) {
	$key = in_array( $name, array( 'company', 'address', 'about' ), true )
		? 'footer_' . $name . '_' . ( ( function_exists( 'pll_current_language' ) ? pll_current_language() : 'en' ) === 'id' ? 'id' : 'en' )
		: 'footer_' . $name;
	$value = function_exists( 'get_field' ) ? get_field( $key, 'option' ) : '';
	return trim( (string) $value ) !== '' ? $value : ( shcp_footer_defaults()[ $key ] ?? '' );
}

// [shcp_footer part=address|about]
add_shortcode( 'shcp_footer', function ( $atts ) {
	if ( 'about' === ( $atts['part'] ?? '' ) ) {
		return '<p class="shcp-t">' . nl2br( esc_html( shcp_footer_field( 'about' ) ) ) . '</p>';
	}
	$lines = array( nl2br( esc_html( shcp_footer_field( 'address' ) ) ) );
	if ( $email = shcp_footer_field( 'email' ) ) {
		$lines[] = 'Email: <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	}
	$phones = array_filter( array(
		( $tel = shcp_footer_field( 'tel' ) ) ? 'Tel: ' . esc_html( $tel ) : '',
		( $fax = shcp_footer_field( 'fax' ) ) ? 'Fax: ' . esc_html( $fax ) : '',
	) );
	if ( $phones ) {
		$lines[] = implode( ', ', $phones );
	}
	return '<p class="shcp-footer-name">' . esc_html( shcp_footer_field( 'company' ) ) . '</p><p class="shcp-t">' . implode( '<br>', array_filter( $lines ) ) . '</p>';
} );

// Outgoing mail. Admins only enter the business email in wp-admin > Email. The mail server login is
// SHCP_SMTP_USER / SHCP_SMTP_PASS in wp-config.php, never in the database or git.
add_action( 'acf/init', function () {
	acf_add_options_page( array(
		'page_title' => 'Email',
		'menu_title' => 'Email',
		'menu_slug'  => 'shcp-email',
		'capability' => 'manage_options',
		'icon_url'   => 'dashicons-email',
		'position'   => 60,
		'redirect'   => false,
	) );
} );

add_action( 'acf/include_fields', function () {
	acf_add_local_field_group( array(
		'key'      => 'group_shcp_email',
		'title'    => 'Contact form email',
		'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'shcp-email' ) ) ),
		'fields'   => array(
			array( 'key' => 'field_shcp_smtp_to', 'name' => 'smtp_to', 'label' => 'Business email', 'type' => 'email', 'instructions' => 'Receives the contact form, both languages.' ),
		),
	) );
} );

function shcp_email_option( $name ) {
	return function_exists( 'get_field' ) ? trim( (string) get_field( $name, 'option' ) ) : '';
}

function shcp_smtp_ready() {
	return defined( 'SHCP_SMTP_USER' ) && defined( 'SHCP_SMTP_PASS' ) && SHCP_SMTP_USER && SHCP_SMTP_PASS;
}

// Priority 20: wins over the staging mail catcher once the login and business email are both set.
add_action( 'phpmailer_init', function ( $mailer ) {
	if ( ! shcp_smtp_ready() || ! shcp_email_option( 'smtp_to' ) ) {
		return;
	}
	$mailer->isSMTP();
	$mailer->Host       = defined( 'SHCP_SMTP_HOST' ) ? SHCP_SMTP_HOST : 'mail.stelarlab.co';
	$mailer->Port       = 465;
	$mailer->SMTPSecure = 'ssl';
	$mailer->SMTPAuth   = true;
	$mailer->Username   = SHCP_SMTP_USER;
	$mailer->Password   = SHCP_SMTP_PASS;
	$mailer->setFrom( SHCP_SMTP_USER, $mailer->FromName, false ); // the server only sends as the logged-in account
}, 20 );

add_filter( 'wpcf7_mail_components', function ( $components, $form, $mail ) {
	$to = shcp_email_option( 'smtp_to' );
	if ( $to && 'mail' === $mail->name() ) {
		$components['recipient'] = $to;
	}
	return $components;
}, 10, 3 );

// "Send test email" button on the Email page.
add_action( 'admin_notices', function () {
	if ( 'shcp-email' !== ( $_GET['page'] ?? '' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$key = 'shcp_test_mail_' . get_current_user_id();
	if ( $result = get_transient( $key ) ) {
		delete_transient( $key );
		printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $result[0] ), esc_html( $result[1] ) );
	}
	printf(
		'<div class="notice notice-info"><p><a class="button" href="%s">Send test email</a> &nbsp;Click Update first, then test.</p></div>',
		esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=shcp_test_mail' ), 'shcp_test_mail' ) )
	);
} );

add_action( 'admin_post_shcp_test_mail', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'shcp_test_mail' );
	$to    = shcp_email_option( 'smtp_to' );
	$error = '';
	add_action( 'wp_mail_failed', function ( $e ) use ( &$error ) {
		$error = $e->get_error_message();
	} );
	if ( ! $to ) {
		$result = array( 'warning', 'Enter the business email and click Update first.' );
	} elseif ( ! shcp_smtp_ready() ) {
		$result = array( 'warning', 'The mail server login is not set on this site yet. Ask your web developer.' );
	} elseif ( wp_mail( $to, 'SHCP website test email', 'Email sending works.' ) ) {
		$result = array( 'success', "Test email sent to $to." );
	} else {
		$result = array( 'error', "Not sent: $error" );
	}
	set_transient( 'shcp_test_mail_' . get_current_user_id(), $result, MINUTE_IN_SECONDS );
	wp_safe_redirect( admin_url( 'admin.php?page=shcp-email' ) );
	exit;
} );

// Contact form submissions: saved before the mail goes out (kept even if sending fails), listed on the Email page.
add_action( 'init', function () {
	register_post_type( 'shcp_inquiry', array( 'public' => false ) );
} );

add_action( 'wpcf7_before_send_mail', function ( $form, $abort, $submission ) {
	$data = array();
	foreach ( array( 'full-name', 'company', 'your-email', 'phone', 'inquiry', 'your-message' ) as $name ) {
		$data[ $name ] = sanitize_textarea_field( implode( ', ', (array) $submission->get_posted_data( $name ) ) );
	}
	wp_insert_post( wp_slash( array(
		'post_type'   => 'shcp_inquiry',
		'post_status' => 'private',
		'post_title'  => $data['full-name'],
		'meta_input'  => array( 'shcp_data' => $data ),
	) ) );
}, 10, 3 );

add_action( 'acf/include_fields', function () {
	acf_add_local_field_group( array(
		'key'        => 'group_shcp_inquiries',
		'title'      => 'Form submissions',
		'menu_order' => 1,
		'location'   => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'shcp-email' ) ) ),
		'fields'     => array( array( 'key' => 'field_shcp_inquiries', 'label' => '', 'type' => 'message', 'new_lines' => '' ) ),
	) );
} );

add_filter( 'acf/load_field/key=field_shcp_inquiries', function ( $field ) {
	if ( ! is_admin() || 'shcp-email' !== ( $_GET['page'] ?? '' ) || ! current_user_can( 'manage_options' ) ) {
		return $field;
	}
	// ponytail: latest 100 only, add paging or CSV export if the client needs older ones here
	$posts = get_posts( array( 'post_type' => 'shcp_inquiry', 'post_status' => 'private', 'numberposts' => 100, 'lang' => '' ) );
	$rows  = '';
	foreach ( $posts as $post ) {
		$d     = (array) get_post_meta( $post->ID, 'shcp_data', true ) + array_fill_keys( array( 'full-name', 'company', 'your-email', 'phone', 'inquiry', 'your-message' ), '' );
		$rows .= sprintf(
			'<tr><td>%s</td><td>%s<br>%s</td><td><a href="mailto:%s">%s</a><br>%s</td><td>%s</td><td>%s</td></tr>',
			esc_html( get_the_date( 'j M Y H:i', $post ) ),
			esc_html( $d['full-name'] ),
			esc_html( $d['company'] ),
			esc_attr( $d['your-email'] ),
			esc_html( $d['your-email'] ),
			esc_html( $d['phone'] ),
			esc_html( $d['inquiry'] ),
			nl2br( esc_html( $d['your-message'] ) )
		);
	}
	$field['message'] = $rows
		? '<table class="widefat striped"><thead><tr><th>Date</th><th>Name / Company</th><th>E-mail / Phone</th><th>Inquiry</th><th>Message</th></tr></thead><tbody>' . $rows . '</tbody></table>'
		: '<p>No submissions yet.</p>';
	return $field;
} );

// Admin sidebar grouped by use: content, site settings, admin tools. Posts, Comments, Templates and the Hello theme page go last.
add_action( 'admin_menu', function () {
	$GLOBALS['menu'][] = array( '', 'read', 'separator3', '', 'wp-menu-separator' );
} );
add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', function () {
	return array(
		'index.php',
		'separator1',
		'edit.php?post_type=page', 'edit.php?post_type=application', 'tablepress', 'shcp-footer', 'upload.php', 'wpcf7', 'wpcf7-dashboard', 'shcp-email',
		'separator2',
		'elementor-home', 'mlang',
		'separator3',
		'themes.php', 'plugins.php', 'users.php', 'tools.php', 'options-general.php', 'edit.php?post_type=acf-field-group',
		'separator-last',
		'edit.php', 'edit-comments.php', 'edit.php?post_type=elementor_library', 'elementor', 'hello-elementor',
	);
} );

add_action( 'elementor/widgets/register', function ( $widgets ) {
	require_once __DIR__ . '/list-widgets.php';
	require_once __DIR__ . '/hero-widget.php';
	$widgets->register( new SHCP_Hero_Widget() );
	foreach ( array( 'Milestones', 'Offices', 'Tags', 'Stats', 'Product_Cards', 'Strengths', 'Mission', 'Policy', 'Plants', 'Certs' ) as $list ) {
		$class = "SHCP_{$list}_Widget";
		$widgets->register( new $class() );
	}
} );

// Share image: The SEO Framework would pick the first image in the page content (a hero cut-out) before the
// fallback image set in SEO > Settings > Social. Skip that step so pages without their own image use the fallback.
add_filter( 'the_seo_framework_image_generation_params', function ( $params, $args, $context ) {
	if ( 'social' === $context ) {
		unset( $params['cbs']['content'] );
	}
	return $params;
}, 10, 3 );
