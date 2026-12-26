<?php
/**
 * Options and the settings screen.
 *
 * @package BgImgLazy
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings screen built on the WordPress Settings API.
 */
class BgImgLazy_Settings {

	const OPTION = 'bgimglazy_option';
	const PAGE   = 'bgimglazy';

	/**
	 * Hook suffix of the settings screen.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'hide_notices' ), 99 );
		add_action( 'activated_plugin', array( __CLASS__, 'redirect_after_activation' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( BGIMGLAZY_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Whether a feature switch is on. Every switch is on until settings are saved.
	 *
	 * @param string $key Option key.
	 * @return bool
	 */
	public static function is_enabled( $key ) {
		$options = get_option( self::OPTION );

		return ! is_array( $options ) || ! isset( $options[ $key ] ) || ! empty( $options[ $key ] );
	}

	/**
	 * URL of the custom loader image, or an empty string.
	 *
	 * @return string
	 */
	public static function custom_loader_url() {
		$options = get_option( self::OPTION );
		$url     = is_array( $options ) && isset( $options['loading-icon']['background-image']['url'] ) ? $options['loading-icon']['background-image']['url'] : '';

		return is_string( $url ) ? $url : '';
	}

	/**
	 * URL of the bundled loader image.
	 *
	 * @return string
	 */
	public static function default_loader_url() {
		return BGIMGLAZY_URL . 'assets/images/loader.svg';
	}

	/**
	 * Add the admin menu item.
	 */
	public static function add_menu() {
		self::$hook = (string) add_menu_page(
			__( 'LazyLoad Settings', 'lazy-load-images-and-background-images' ),
			__( 'LazyLoad Settings', 'lazy-load-images-and-background-images' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' ),
			'dashicons-format-image',
			25
		);
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Sanitize submitted settings. The stored structure matches earlier versions.
	 *
	 * @param mixed $input Raw value.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = array();

		foreach ( array_keys( self::switches() ) as $key ) {
			$clean[ $key ] = empty( $input[ $key ] ) ? '' : '1';
		}

		$url = isset( $input['loading-icon']['background-image']['url'] ) ? $input['loading-icon']['background-image']['url'] : '';

		$clean['loading-icon'] = array(
			'background-image' => array(
				'url' => is_string( $url ) ? esc_url_raw( $url ) : '',
			),
		);

		return $clean;
	}

	/**
	 * Feature switches shown on the settings screen.
	 *
	 * @return array
	 */
	private static function switches() {
		return array(
			'enable-image-loading'      => array(
				__( 'Images', 'lazy-load-images-and-background-images' ),
				__( 'Load images only when visitors scroll near them. The first images on a page load right away.', 'lazy-load-images-and-background-images' ),
			),
			'enable-background-loading' => array(
				__( 'Background images', 'lazy-load-images-and-background-images' ),
				__( 'Delay inline CSS backgrounds and Elementor section, column and container backgrounds.', 'lazy-load-images-and-background-images' ),
			),
			'enable-iframe-loading'     => array(
				__( 'Iframes', 'lazy-load-images-and-background-images' ),
				__( 'Delay embedded videos, maps and other iframes.', 'lazy-load-images-and-background-images' ),
			),
		);
	}

	/**
	 * Load assets on the settings screen only.
	 *
	 * @param string $hook Current screen hook.
	 */
	public static function enqueue( $hook ) {
		if ( '' === self::$hook || $hook !== self::$hook ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'bgimglazy-admin', BGIMGLAZY_URL . 'assets/css/admin.css', array(), BGIMGLAZY_VERSION );
		wp_enqueue_script( 'bgimglazy-admin', BGIMGLAZY_URL . 'assets/js/admin.js', array( 'media-editor' ), BGIMGLAZY_VERSION, true );
		wp_localize_script(
			'bgimglazy-admin',
			'bgimglazyAdmin',
			array(
				'defaultLoader' => self::default_loader_url(),
				'title'         => __( 'Choose a loader image', 'lazy-load-images-and-background-images' ),
				'button'        => __( 'Use this image', 'lazy-load-images-and-background-images' ),
			)
		);
	}

	/**
	 * Keep notices from other plugins off this settings screen only.
	 */
	public static function hide_notices() {
		$screen = get_current_screen();

		if ( ! $screen || '' === self::$hook || $screen->id !== self::$hook ) {
			return;
		}

		foreach ( array( 'admin_notices', 'all_admin_notices', 'user_admin_notices', 'network_admin_notices' ) as $hook ) {
			remove_all_actions( $hook );
		}
	}

	/**
	 * Render the settings screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$loader = self::custom_loader_url();
		?>
		<div class="wrap bgimglazy">
			<h1><?php esc_html_e( 'LazyLoad Settings', 'lazy-load-images-and-background-images' ); ?></h1>
			<?php settings_errors(); ?>
			<div class="bgimglazy-layout">
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<div class="bgimglazy-card">
					<?php foreach ( self::switches() as $key => $text ) : ?>
						<div class="bgimglazy-row">
							<div>
								<label class="bgimglazy-label" for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $text[0] ); ?></label>
								<p id="<?php echo esc_attr( $key ); ?>-help"><?php echo esc_html( $text[1] ); ?></p>
							</div>
							<input type="checkbox" class="bgimglazy-switch" value="1"
								id="<?php echo esc_attr( $key ); ?>"
								name="<?php echo esc_attr( self::OPTION . '[' . $key . ']' ); ?>"
								aria-describedby="<?php echo esc_attr( $key ); ?>-help"
								<?php checked( self::is_enabled( $key ) ); ?>>
						</div>
					<?php endforeach; ?>
					<div class="bgimglazy-row">
						<div>
							<span class="bgimglazy-label"><?php esc_html_e( 'Loader image', 'lazy-load-images-and-background-images' ); ?></span>
							<p><?php esc_html_e( 'Shown in place of an image until it has loaded.', 'lazy-load-images-and-background-images' ); ?></p>
						</div>
						<div class="bgimglazy-loader">
							<img id="bgimglazy-preview" src="<?php echo esc_url( $loader ? $loader : self::default_loader_url() ); ?>" alt="">
							<input type="hidden" id="bgimglazy-loader-url" name="<?php echo esc_attr( self::OPTION ); ?>[loading-icon][background-image][url]" value="<?php echo esc_url( $loader ); ?>">
							<button type="button" class="button" id="bgimglazy-choose"><?php esc_html_e( 'Choose image', 'lazy-load-images-and-background-images' ); ?></button>
							<button type="button" class="button-link" id="bgimglazy-reset"<?php echo $loader ? '' : ' hidden'; ?>><?php esc_html_e( 'Use default', 'lazy-load-images-and-background-images' ); ?></button>
						</div>
					</div>
				</div>
				<?php submit_button(); ?>
			</form>
			<aside class="bgimglazy-side">
				<div class="bgimglazy-card bgimglazy-box">
					<h2><?php esc_html_e( 'Control single elements', 'lazy-load-images-and-background-images' ); ?></h2>
					<p><?php esc_html_e( 'Add one of these CSS classes in the block editor, Elementor or your theme.', 'lazy-load-images-and-background-images' ); ?></p>
					<p><code>skip-lazy</code><br><?php esc_html_e( 'Loads the element right away. Good for logos and hero sections.', 'lazy-load-images-and-background-images' ); ?></p>
					<p><code>bgimglazy-bg</code><br><?php esc_html_e( 'Lazy loads a background set in your own stylesheet.', 'lazy-load-images-and-background-images' ); ?></p>
				</div>
				<div class="bgimglazy-card bgimglazy-box">
					<h2><?php esc_html_e( 'Not seeing a change?', 'lazy-load-images-and-background-images' ); ?></h2>
					<p><?php esc_html_e( 'Clear the cache of your caching plugin or host, then reload the page.', 'lazy-load-images-and-background-images' ); ?></p>
					<p>
						<a href="https://wordpress.org/support/plugin/lazy-load-images-and-background-images/" target="_blank" rel="noopener"><?php esc_html_e( 'Get support', 'lazy-load-images-and-background-images' ); ?></a><br>
						<a href="https://wordpress.org/support/plugin/lazy-load-images-and-background-images/reviews/#new-post" target="_blank" rel="noopener"><?php esc_html_e( 'Rate the plugin', 'lazy-load-images-and-background-images' ); ?></a>
					</p>
				</div>
			</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Open the settings screen after a normal, single activation.
	 *
	 * @param string $plugin       Activated plugin.
	 * @param bool   $network_wide Whether it was activated for the network.
	 */
	public static function redirect_after_activation( $plugin, $network_wide = false ) {
		if ( plugin_basename( BGIMGLAZY_FILE ) !== $plugin || $network_wide ) {
			return;
		}

		if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only the shape of the request is checked; core verified the nonce.
		if ( ! isset( $_GET['action'] ) || 'activate' !== $_GET['action'] ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Add links to the plugin row.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$links[] = sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ), esc_html__( 'Settings', 'lazy-load-images-and-background-images' ) );
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( 'https://wordpress.org/support/plugin/lazy-load-images-and-background-images/reviews/#new-post' ), esc_html__( 'Rate the plugin', 'lazy-load-images-and-background-images' ) );

		return $links;
	}
}
