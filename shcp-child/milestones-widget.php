<?php
/** About page timeline: a list in the Elementor panel ("Add Item"), one year + description per entry. */

defined( 'ABSPATH' ) || exit;

class SHCP_Milestones_Widget extends \Elementor\Widget_Base {
	public function get_name() {
		return 'shcp-milestones';
	}

	public function get_title() {
		return 'Milestones';
	}

	public function get_icon() {
		return 'eicon-time-line';
	}

	protected function register_controls() {
		$item = new \Elementor\Repeater();
		$item->add_control( 'year', array( 'label' => 'Year', 'type' => \Elementor\Controls_Manager::TEXT, 'label_block' => true ) );
		$item->add_control( 'text', array( 'label' => 'Description', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'rows' => 8 ) );

		$this->start_controls_section( 'content', array( 'label' => 'Milestones' ) );
		$this->add_control( 'items', array(
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $item->get_controls(),
			'title_field' => '{{{ year }}}',
		) );
		$this->end_controls_section();
	}

	protected function render() {
		echo '<div class="shcp-milestones">';
		foreach ( (array) $this->get_settings_for_display( 'items' ) as $row ) {
			printf( '<div><h3>%s</h3><p>%s</p></div>', esc_html( $row['year'] ?? '' ), nl2br( esc_html( $row['text'] ?? '' ) ) );
		}
		echo '</div>';
	}
}
