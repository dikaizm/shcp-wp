<?php
/**
 * "Add Item" lists for Elementor: editors only fill in fields; layout and look come from style.css.
 * The wrapper class of each list is its WRAP constant.
 */

defined( 'ABSPATH' ) || exit;

abstract class SHCP_List_Widget extends \Elementor\Widget_Base {
	/** field key => [ label, 'text' | 'textarea' | 'media' ]. The first one names the entry in the panel. */
	const FIELDS = array();

	/** $v: field key => safe HTML. */
	abstract protected function item( array $v );

	public function get_name() {
		return static::NAME;
	}

	public function get_title() {
		return static::TITLE;
	}

	public function get_icon() {
		return static::ICON;
	}

	protected function register_controls() {
		$types = array(
			'text'     => \Elementor\Controls_Manager::TEXT,
			'textarea' => \Elementor\Controls_Manager::TEXTAREA,
			'media'    => \Elementor\Controls_Manager::MEDIA,
		);
		$item  = new \Elementor\Repeater();
		$name  = '';
		foreach ( static::FIELDS as $key => list( $label, $type ) ) {
			$item->add_control( $key, array( 'label' => $label, 'type' => $types[ $type ], 'label_block' => true ) );
			if ( ! $name && 'media' !== $type ) {
				$name = "{{{ $key }}}";
			}
		}
		$this->start_controls_section( 'content', array( 'label' => static::TITLE ) );
		$this->add_control( 'items', array( 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $item->get_controls(), 'title_field' => $name ) );
		$this->end_controls_section();
	}

	protected function render() {
		$inline = array( 'br' => array(), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'sup' => array(), 'sub' => array(), 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) );
		echo '<div class="' . esc_attr( static::WRAP ) . '">';
		foreach ( (array) $this->get_settings_for_display( 'items' ) as $row ) {
			$v = array();
			foreach ( static::FIELDS as $key => list( , $type ) ) {
				$value = $row[ $key ] ?? '';
				if ( 'media' !== $type ) {
					$v[ $key ] = nl2br( wp_kses( $value, $inline ) );
				} elseif ( ! empty( $value['id'] ) && wp_attachment_is_image( $value['id'] ) ) {
					$v[ $key ] = wp_get_attachment_image( $value['id'], 'full' );
				} else {
					$v[ $key ] = empty( $value['url'] ) ? '' : '<img src="' . esc_url( $value['url'] ) . '" alt="" loading="lazy">';
				}
			}
			echo $this->item( $v ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
		}
		echo '</div>';
	}
}

class SHCP_Milestones_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-milestones', WRAP = 'shcp-milestones', TITLE = 'Milestones', ICON = 'eicon-time-line';
	const FIELDS = array( 'year' => array( 'Year', 'text' ), 'text' => array( 'Description', 'textarea' ) );

	protected function item( array $v ) {
		return "<div><h3>{$v['year']}</h3><p>{$v['text']}</p></div>";
	}
}

class SHCP_Offices_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-offices', WRAP = 'shcp-offices', TITLE = 'Offices', ICON = 'eicon-map-pin';
	const FIELDS = array( 'name' => array( 'Office name', 'text' ), 'text' => array( 'Address', 'textarea' ) );

	protected function item( array $v ) {
		$pin = esc_url( get_stylesheet_directory_uri() . '/assets/icons/icon-location.svg' );
		return "<div><h3>{$v['name']}</h3><p><img src=\"$pin\" alt=\"\" width=\"32\" height=\"32\"><span>{$v['text']}</span></p></div>";
	}
}

class SHCP_Tags_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-tags', WRAP = 'shcp-chips', TITLE = 'Product tags', ICON = 'eicon-tags';
	const FIELDS = array( 'name' => array( 'Tag', 'text' ) );

	protected function item( array $v ) {
		return "<span>{$v['name']}</span>";
	}
}

class SHCP_Stats_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-stats', WRAP = 'shcp-list-stats', TITLE = 'Statistics', ICON = 'eicon-counter';
	const FIELDS = array( 'number' => array( 'Number', 'text' ), 'label' => array( 'Label', 'text' ), 'icon' => array( 'Icon', 'media' ) );

	protected function item( array $v ) {
		return "<div class=\"shcp-stat\">{$v['icon']}<div><p class=\"shcp-stat__n\">{$v['number']}</p><p class=\"shcp-stat__l\">{$v['label']}</p></div></div>";
	}
}

class SHCP_Product_Cards_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-products', WRAP = 'shcp-list-products shcp-scroll-x', TITLE = 'Product cards', ICON = 'eicon-products';
	const FIELDS = array( 'name' => array( 'Product name', 'text' ), 'image' => array( 'Photo', 'media' ) );

	protected function item( array $v ) {
		return "<div>{$v['image']}<h3>{$v['name']}</h3></div>";
	}
}

class SHCP_Strengths_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-strengths', WRAP = 'shcp-list-strengths shcp-scroll-x', TITLE = 'Strength cards', ICON = 'eicon-info-box';
	const FIELDS = array( 'title' => array( 'Title', 'text' ), 'text' => array( 'Description', 'textarea' ), 'image' => array( 'Photo', 'media' ) );

	protected function item( array $v ) {
		return "<div><div><h3>{$v['title']}</h3><p>{$v['text']}</p></div>{$v['image']}</div>";
	}
}

class SHCP_Mission_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-mission', WRAP = 'shcp-list-mission', TITLE = 'Mission points', ICON = 'eicon-bullet-list';
	const FIELDS = array( 'title' => array( 'Title', 'text' ), 'text' => array( 'Description', 'textarea' ) );

	protected function item( array $v ) {
		return "<div><h3>{$v['title']}</h3><p>{$v['text']}</p></div>";
	}
}

class SHCP_Policy_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-policy', WRAP = 'shcp-list-policy', TITLE = 'Policy points', ICON = 'eicon-check-circle';
	const FIELDS = array( 'text' => array( 'Policy', 'textarea' ) );

	protected function item( array $v ) {
		return "<p>{$v['text']}</p>";
	}
}

class SHCP_Plants_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-plants', WRAP = 'shcp-list-plants', TITLE = 'Plants', ICON = 'eicon-site-identity';
	const FIELDS = array( 'name' => array( 'Plant name', 'text' ), 'text' => array( 'Details', 'textarea' ) );

	protected function item( array $v ) {
		return "<div><p class=\"shcp-pill\">{$v['name']}</p><p>{$v['text']}</p></div>";
	}
}

class SHCP_Certs_Widget extends SHCP_List_Widget {
	const NAME = 'shcp-list-certs', WRAP = 'shcp-list-certs', TITLE = 'Certifications', ICON = 'eicon-trophy';
	const FIELDS = array( 'name' => array( 'Certification', 'text' ) );

	protected function item( array $v ) {
		return "<p>{$v['name']}</p>";
	}
}
