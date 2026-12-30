<?php
/** Homepage hero slider: each slide picks one of the ready-made designs; editors fill in photos and text. */

defined( 'ABSPATH' ) || exit;

class SHCP_Hero_Widget extends \Elementor\Widget_Base {
	/** Design => label in the panel. The look of each is .shcp-slide--{key} in style.css. */
	const DESIGNS = array(
		'classic' => '1. Card left, people right',
		'mirror'  => '2. People left, card right',
		'card'    => '3. Card left, photo only',
		'center'  => '4. Card centred',
		'plain'   => '5. White text on photo',
		'panel'   => '6. Blue side panel',
		'bottom'  => '7. Wide card at the bottom',
	);
	const WITH_CUTOUT = array( 'classic', 'mirror' );

	public function get_name() {
		return 'shcp-hero';
	}

	public function get_title() {
		return 'Hero slider';
	}

	public function get_icon() {
		return 'eicon-slides';
	}

	public function get_script_depends() {
		return array( 'swiper' );
	}

	public function get_style_depends() {
		return array( 'swiper', 'e-swiper' );
	}

	protected function register_controls() {
		$m     = '\Elementor\Controls_Manager';
		$slide = new \Elementor\Repeater();
		$slide->add_control( 'design', array( 'label' => 'Design', 'type' => $m::SELECT, 'options' => self::DESIGNS, 'default' => 'classic', 'label_block' => true ) );
		$slide->add_control( 'title', array( 'label' => 'Title', 'type' => $m::TEXTAREA, 'rows' => 2, 'default' => 'New slide title' ) );
		$slide->add_control( 'text', array( 'label' => 'Text', 'type' => $m::TEXTAREA, 'rows' => 4 ) );
		$slide->add_control( 'photo', array( 'label' => 'Background photo', 'type' => $m::MEDIA ) );
		$slide->add_control( 'cutout', array( 'label' => 'People cut-out (transparent PNG)', 'type' => $m::MEDIA, 'condition' => array( 'design' => self::WITH_CUTOUT ) ) );
		$slide->add_control( 'button', array( 'label' => 'Button text', 'type' => $m::TEXT, 'label_block' => true ) );
		$slide->add_control( 'link', array( 'label' => 'Button link', 'type' => $m::URL ) );

		$this->start_controls_section( 'content', array( 'label' => 'Slides' ) );
		$this->add_control( 'slides', array( 'type' => $m::REPEATER, 'fields' => $slide->get_controls(), 'title_field' => '{{{ title }}}' ) );
		$this->end_controls_section();

		$this->start_controls_section( 'auto', array( 'label' => 'Auto slide' ) );
		$this->add_control( 'autoplay', array( 'label' => 'Auto slide', 'type' => $m::SWITCHER, 'label_on' => 'On', 'label_off' => 'Off', 'return_value' => 'yes', 'default' => 'yes' ) );
		$this->add_control( 'seconds', array( 'label' => 'Seconds per slide', 'type' => $m::NUMBER, 'min' => 2, 'max' => 60, 'default' => 10, 'condition' => array( 'autoplay' => 'yes' ) ) );
		$this->end_controls_section();
	}

	private function image_url( $media ) {
		$url = empty( $media['id'] ) ? '' : wp_get_attachment_image_url( $media['id'], 'full' );
		return $url ? $url : ( $media['url'] ?? '' );
	}

	protected function render() {
		$slides = (array) $this->get_settings_for_display( 'slides' );
		$delay = 'yes' === $this->get_settings_for_display( 'autoplay' ) ? max( 2, (int) $this->get_settings_for_display( 'seconds' ) ) * 1000 : 0;
		echo '<div class="shcp-slider swiper" data-autoplay="' . (int) $delay . '"><div class="swiper-wrapper">';
		foreach ( array_values( $slides ) as $i => $s ) {
			$design = isset( self::DESIGNS[ $s['design'] ?? '' ] ) ? $s['design'] : 'classic';
			$photo  = $this->image_url( $s['photo'] ?? array() );
			$cutout = in_array( $design, self::WITH_CUTOUT, true ) ? $this->image_url( $s['cutout'] ?? array() ) : '';
			$h      = $i ? 'h2' : 'h1';
			$glass  = in_array( $design, array( 'plain', 'panel' ), true ) ? '' : ' shcp-glass';

			printf( '<div class="swiper-slide shcp-slide shcp-slide--%s"%s><div class="shcp-slide__wrap">', esc_attr( $design ), $photo ? ' style="background-image:url(\'' . esc_url( $photo ) . '\')"' : '' );
			echo '<div class="shcp-slide__card' . esc_attr( $glass ) . '"><div class="shcp-slide__copy">';
			printf( '<%1$s class="shcp-slide__title">%2$s</%1$s>', $h, nl2br( wp_kses_post( $s['title'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- $h is h1|h2
			if ( ! empty( $s['text'] ) ) {
				echo '<p class="shcp-slide__text">' . nl2br( wp_kses_post( $s['text'] ) ) . '</p>';
			}
			echo '</div>';
			$url = $s['link']['url'] ?? '';
			if ( ! empty( $s['button'] ) && $url ) {
				printf( '<a class="shcp-btn" href="%s"%s><span>%s</span>', esc_url( $url ), empty( $s['link']['is_external'] ) ? '' : ' target="_blank" rel="noopener"', esc_html( $s['button'] ) );
				\Elementor\Icons_Manager::render_icon( array( 'value' => 'fas fa-chevron-' . ( '#' === $url[0] ? 'down' : 'right' ), 'library' => 'fa-solid' ), array( 'aria-hidden' => 'true' ) );
				echo '</a>';
			}
			echo '</div>';
			if ( $cutout ) {
				echo '<img class="shcp-slide__cutout" src="' . esc_url( $cutout ) . '" alt="">';
			}
			echo '</div></div>';
		}
		echo '</div>' . ( count( $slides ) > 1 ? '<div class="swiper-pagination"></div>' : '' ) . '</div>';
	}
}
