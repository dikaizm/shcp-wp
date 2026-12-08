<?php
/** "Add Item" lists for Elementor: a title + a plain-text body per entry (About timeline, Contact offices). */

defined( 'ABSPATH' ) || exit;

abstract class SHCP_List_Widget extends \Elementor\Widget_Base {
	/** [ field key, field label ] of the title line. */
	abstract protected function title_field();
	abstract protected function body_label();
	abstract protected function item( $title, $body ); // both already escaped

	protected function register_controls() {
		list( $key, $label ) = $this->title_field();
		$item = new \Elementor\Repeater();
		$item->add_control( $key, array( 'label' => $label, 'type' => \Elementor\Controls_Manager::TEXT, 'label_block' => true ) );
		$item->add_control( 'text', array( 'label' => $this->body_label(), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'rows' => 8 ) );

		$this->start_controls_section( 'content', array( 'label' => $this->get_title() ) );
		$this->add_control( 'items', array(
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $item->get_controls(),
			'title_field' => "{{{ $key }}}",
		) );
		$this->end_controls_section();
	}

	protected function render() {
		$key = $this->title_field()[0];
		echo '<div class="' . esc_attr( $this->get_name() ) . '">';
		foreach ( (array) $this->get_settings_for_display( 'items' ) as $row ) {
			echo $this->item( esc_html( $row[ $key ] ?? '' ), nl2br( esc_html( $row['text'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</div>';
	}
}

class SHCP_Milestones_Widget extends SHCP_List_Widget {
	public function get_name() {
		return 'shcp-milestones';
	}

	public function get_title() {
		return 'Milestones';
	}

	public function get_icon() {
		return 'eicon-time-line';
	}

	protected function title_field() {
		return array( 'year', 'Year' );
	}

	protected function body_label() {
		return 'Description';
	}

	protected function item( $title, $body ) {
		return "<div><h3>$title</h3><p>$body</p></div>";
	}
}

class SHCP_Offices_Widget extends SHCP_List_Widget {
	public function get_name() {
		return 'shcp-offices';
	}

	public function get_title() {
		return 'Offices';
	}

	public function get_icon() {
		return 'eicon-map-pin';
	}

	protected function title_field() {
		return array( 'name', 'Office name' );
	}

	protected function body_label() {
		return 'Address';
	}

	protected function item( $title, $body ) {
		$pin = esc_url( get_stylesheet_directory_uri() . '/assets/icons/icon-location.svg' );
		return "<div><h3>$title</h3><p><img src=\"$pin\" alt=\"\" width=\"32\" height=\"32\"><span>$body</span></p></div>";
	}
}
