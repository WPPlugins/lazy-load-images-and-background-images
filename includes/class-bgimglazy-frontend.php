<?php
/**
 * Front-end lazy loading.
 *
 * @package BgImgLazy
 */

defined( 'ABSPATH' ) || exit;

/**
 * Marks images, backgrounds and iframes in the page before it reaches the
 * browser, so off-screen files are never requested early.
 */
class BgImgLazy_Frontend {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 1 );
	}

	/**
	 * Start lazy loading for normal page views.
	 */
	public static function start() {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() || is_customize_preview() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only check for page builder editors.
		if ( isset( $_GET['elementor-preview'] ) || ( function_exists( 'amp_is_request' ) && amp_is_request() ) ) {
			return;
		}

		$images      = BgImgLazy_Settings::is_enabled( 'enable-image-loading' );
		$backgrounds = BgImgLazy_Settings::is_enabled( 'enable-background-loading' );
		$iframes     = BgImgLazy_Settings::is_enabled( 'enable-iframe-loading' );

		/**
		 * Turn lazy loading off for the current page.
		 *
		 * @param bool $enabled Whether to lazy load.
		 */
		if ( ! ( $images || $backgrounds || $iframes ) || ! apply_filters( 'bgimglazy_enabled', true ) ) {
			return;
		}

		if ( $images || $backgrounds ) {
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
			add_action( 'wp_head', array( __CLASS__, 'print_head_script' ), 1 );
		}

		ob_start( array( __CLASS__, 'filter_buffer' ) );
	}

	/**
	 * Enqueue front-end assets.
	 */
	public static function enqueue() {
		$loader = BgImgLazy_Settings::custom_loader_url();
		$loader = esc_url_raw( $loader ? $loader : BgImgLazy_Settings::default_loader_url() );
		$loader = str_replace( array( '\\', '"', "'", '(', ')', '<', '>' ), array( '%5C', '%22', '%27', '%28', '%29', '%3C', '%3E' ), $loader );

		wp_enqueue_style( 'bgimglazy', BGIMGLAZY_URL . 'assets/css/lazy-load.css', array(), BGIMGLAZY_VERSION );
		wp_add_inline_style( 'bgimglazy', 'html.bgimglazy-js img.bgimglazy-img:not(.bgimglazy-in){background:url("' . $loader . '") center/48px auto no-repeat}' );
		wp_enqueue_script(
			'bgimglazy',
			BGIMGLAZY_URL . 'assets/js/lazy-load.js',
			array(),
			BGIMGLAZY_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Switch the CSS on only when JavaScript runs, and back off if the main
	 * script did not load, so backgrounds can never stay hidden.
	 */
	public static function print_head_script() {
		wp_print_inline_script_tag( "(function(c){c.add('bgimglazy-js');addEventListener('load',function(){window.bgimglazyReady||c.remove('bgimglazy-js')})})(document.documentElement.classList);" );
	}

	/**
	 * Output buffer callback.
	 *
	 * @param string $html  Buffered output.
	 * @param int    $phase Output handler flags.
	 * @return string
	 */
	public static function filter_buffer( $html, $phase ) {
		// Only touch complete pages, not chunks of a page that was flushed early.
		if ( ! ( $phase & PHP_OUTPUT_HANDLER_START ) || ! ( $phase & PHP_OUTPUT_HANDLER_FINAL ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}

		return self::process( $html );
	}

	/**
	 * Add lazy loading attributes to a page.
	 *
	 * @param string $html Page markup.
	 * @return string
	 */
	public static function process( $html ) {
		$images      = BgImgLazy_Settings::is_enabled( 'enable-image-loading' );
		$backgrounds = BgImgLazy_Settings::is_enabled( 'enable-background-loading' );
		$iframes     = BgImgLazy_Settings::is_enabled( 'enable-iframe-loading' );

		/**
		 * Number of images without a loading attribute that load right away.
		 *
		 * @param int $count Default is the WordPress threshold.
		 */
		$eager_images = (int) apply_filters( 'bgimglazy_eager_images', wp_omit_loading_attr_threshold() );

		$tags = new WP_HTML_Tag_Processor( $html );

		while ( $tags->next_tag() ) {
			$tag     = $tags->get_tag();
			$classes = $tags->get_attribute( 'class' );
			$classes = is_string( $classes ) ? $classes : '';

			if ( preg_match( '/(^|\s)(skip-lazy|no-lazy)(\s|$)/', $classes ) || null !== $tags->get_attribute( 'data-no-lazy' ) ) {
				continue;
			}

			if ( 'IMG' === $tag && $images ) {
				self::process_image( $tags, $eager_images );
			} elseif ( 'IFRAME' === $tag && $iframes ) {
				self::process_iframe( $tags );
			}

			if ( $backgrounds && 'BODY' !== $tag && 'HTML' !== $tag && self::has_background( $tags, $classes ) ) {
				$tags->add_class( 'bgimglazy-bg' );
			}
		}

		return $tags->get_updated_html();
	}

	/**
	 * Lazy load one image.
	 *
	 * @param WP_HTML_Tag_Processor $tags  Processor at an IMG tag.
	 * @param int                   $eager Images still allowed to load right away.
	 */
	private static function process_image( $tags, &$eager ) {
		$src = $tags->get_attribute( 'src' );

		// Leave inline images and images handled by another lazy loader alone.
		if ( ! is_string( $src ) || '' === $src || 0 === stripos( $src, 'data:' ) || null !== $tags->get_attribute( 'data-src' ) || null !== $tags->get_attribute( 'data-lazy-src' ) ) {
			return;
		}

		$loading = $tags->get_attribute( 'loading' );

		if ( null === $loading ) {
			if ( $eager > 0 ) {
				--$eager;
				return;
			}

			if ( 'high' === $tags->get_attribute( 'fetchpriority' ) ) {
				return;
			}

			$tags->set_attribute( 'loading', 'lazy' );
			$loading = 'lazy';
		}

		if ( is_string( $loading ) && 'lazy' === strtolower( $loading ) ) {
			$tags->add_class( 'bgimglazy-img' );
		}
	}

	/**
	 * Lazy load one iframe.
	 *
	 * @param WP_HTML_Tag_Processor $tags Processor at an IFRAME tag.
	 */
	private static function process_iframe( $tags ) {
		$src   = $tags->get_attribute( 'src' );
		$style = $tags->get_attribute( 'style' );

		// Hidden and pixel-sized iframes do background work, so they must load.
		$is_hidden = in_array( $tags->get_attribute( 'width' ), array( '0', '1' ), true )
			|| in_array( $tags->get_attribute( 'height' ), array( '0', '1' ), true )
			|| ( is_string( $style ) && preg_match( '/display\s*:\s*none|visibility\s*:\s*hidden/i', $style ) );

		if ( is_string( $src ) && '' !== $src && null === $tags->get_attribute( 'loading' ) && ! $is_hidden ) {
			$tags->set_attribute( 'loading', 'lazy' );
		}
	}

	/**
	 * Whether the current element has a background image worth delaying.
	 *
	 * @param WP_HTML_Tag_Processor $tags    Processor at any tag.
	 * @param string                $classes Class attribute.
	 * @return bool
	 */
	private static function has_background( $tags, $classes ) {
		$style = $tags->get_attribute( 'style' );

		if ( is_string( $style ) && preg_match( '/background(-image)?\s*:[^;]*url\(\s*["\']?(?!\s*data:)/i', $style ) ) {
			return true;
		}

		if ( ! preg_match( '/(^|\s)(elementor-section|elementor-column|e-con)(\s|$)/', $classes ) ) {
			return false;
		}

		$settings = $tags->get_attribute( 'data-settings' );

		return is_string( $settings ) && false !== strpos( $settings, '"background_background":"classic"' );
	}
}
