<?php
/**
 * Admin screens: AuthTick → Connect, Login, Appearance, Send Test, Log, Docs (+ tabs from add-ons).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AuthTick_Admin {

	const PAGE         = 'afojet-whatsapp-settings';
	const FORUM_URL    = 'https://wordpress.org/support/plugin/afojet-authtick/';
	const REVIEW_URL   = 'https://wordpress.org/support/plugin/afojet-authtick/reviews/#new-post';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( 'AuthTick_Settings', 'register' ) );
		add_action( 'admin_init', array( $this, 'maybe_clear_log' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_action( 'wp_ajax_afwa_admin_test', array( $this, 'ajax_test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AUTHTICK_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	public static function url( $tab = 'settings', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	public static function pro_active() {
		return defined( 'AUTHTICK_PRO_VERSION' );
	}

	/**
	 * Tabs: slug => [ label, dashicon, callback ].
	 */
	public static function tabs() {
		$tabs = array(
			'settings'      => array( __( 'Connect', 'afojet-authtick' ), 'dashicons-admin-links', array( self::instance(), 'tab_settings' ) ),
			'login'         => array( __( 'Login', 'afojet-authtick' ), 'dashicons-lock', array( self::instance(), 'tab_login' ) ),
			'appearance'    => array( __( 'Appearance', 'afojet-authtick' ), 'dashicons-art', array( self::instance(), 'tab_appearance' ) ),
			'api_testing'   => array( __( 'Send Test', 'afojet-authtick' ), 'dashicons-controls-play', array( self::instance(), 'tab_api_testing' ) ),
			'log'           => array( __( 'Log', 'afojet-authtick' ), 'dashicons-media-text', array( self::instance(), 'tab_log' ) ),
			'documentation' => array( __( 'Docs', 'afojet-authtick' ), 'dashicons-book', array( self::instance(), 'tab_documentation' ) ),
		);
		if ( ! self::pro_active() ) {
			$tabs['pro'] = array( __( 'Go Pro', 'afojet-authtick' ), 'dashicons-star-filled', array( self::instance(), 'tab_pro' ) );
		}
		/**
		 * Add or change admin tabs.
		 *
		 * @param array $tabs slug => [ label, dashicon, callable ]
		 */
		return apply_filters( 'authtick_admin_tabs', $tabs );
	}

	private static function current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'settings';
	}

	/** Shield-with-tick logo used in the admin header. */
	public static function logo_svg() {
		return '<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 2.5 4.5 6.8v8.1c0 7.2 4.9 13.6 11.5 15.6 6.6-2 11.5-8.4 11.5-15.6V6.8L16 2.5Zm-1.6 19.2-5.3-5.3 2.1-2.1 3.2 3.2 7-7 2.1 2.1-9.1 9.1Z"/></svg>';
	}

	/** Same logo as a data-URI so WordPress can colour it in the admin menu. */
	private static function menu_icon() {
		$svg = str_replace( array( '<svg ', 'currentColor' ), array( '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" ', '#a7aaad' ), self::logo_svg() );
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
	}

	public function menu() {
		add_menu_page(
			__( 'AuthTick', 'afojet-authtick' ),
			__( 'AuthTick', 'afojet-authtick' ),
			'manage_options',
			self::PAGE,
			array( $this, 'page' ),
			self::menu_icon(),
			56
		);
	}

	public function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'afwa-admin', AUTHTICK_URL . 'assets/css/admin-style.css', array(), AUTHTICK_VERSION );
		wp_enqueue_script( 'afwa-admin', AUTHTICK_URL . 'assets/js/admin.js', array(), AUTHTICK_VERSION, true );
		wp_localize_script(
			'afwa-admin',
			'AFWAAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'afwa_admin' ),
				'i18n'    => array(
					'sending' => __( 'Sending…', 'afojet-authtick' ),
					'copied'  => __( 'Copied!', 'afojet-authtick' ),
					'network' => __( 'Request failed. Please try again.', 'afojet-authtick' ),
				),
			)
		);

		if ( 'appearance' === self::current_tab() ) {
			AuthTick_WooCommerce::instance()->register_assets();
			wp_enqueue_style( 'afwa-front' );
			wp_enqueue_script( 'afwa-front' );
		}
		do_action( 'authtick_admin_assets', self::current_tab() );
	}

	/* ------------------------------------------------------------------ *
	 * Notices & plugin list links
	 * ------------------------------------------------------------------ */

	public function notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id || AuthTick_Settings::api_configured() ) {
			return;
		}
		printf(
			'<div class="notice notice-info is-dismissible"><p><strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a></p></div>',
			esc_html__( 'AuthTick:', 'afojet-authtick' ),
			esc_html__( 'connect WhatsApp or switch on email codes to start showing the code login.', 'afojet-authtick' ),
			esc_url( self::url() ),
			esc_html__( 'Open settings', 'afojet-authtick' )
		);
	}

	public function action_links( $links ) {
		$own = array( '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'afojet-authtick' ) . '</a>' );
		if ( ! self::pro_active() ) {
			$own[] = '<a href="' . esc_url( AUTHTICK_PRO_URL ) . '" target="_blank" rel="noopener" style="color:#0f8a45;font-weight:600">' . esc_html__( 'Get Pro', 'afojet-authtick' ) . '</a>';
		}
		return array_merge( $own, $links );
	}

	public function row_meta( $links, $file ) {
		if ( plugin_basename( AUTHTICK_FILE ) === $file ) {
			$links[] = '<a href="' . esc_url( self::url( 'documentation' ) ) . '">' . esc_html__( 'Documentation', 'afojet-authtick' ) . '</a>';
			$links[] = '<a href="' . esc_url( self::FORUM_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support forum', 'afojet-authtick' ) . '</a>';
		}
		return $links;
	}

	/* ------------------------------------------------------------------ *
	 * Page shell
	 * ------------------------------------------------------------------ */

	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tab  = self::current_tab();
		$tabs = self::tabs();
		$wide = in_array( $tab, array( 'appearance', 'documentation', 'pro' ), true );
		?>
		<div class="wrap afwa-admin">
			<h1 class="screen-reader-text"><?php esc_html_e( 'AuthTick', 'afojet-authtick' ); ?></h1>
			<hr class="wp-header-end">

			<header class="afwa-hero">
				<div class="afwa-hero__brand">
					<span class="afwa-hero__logo"><?php echo self::logo_svg(); // phpcs:ignore -- static SVG. ?></span>
					<div>
						<p class="afwa-hero__title">AuthTick<?php echo self::pro_active() ? ' Pro' : ''; ?> <span class="afwa-hero__tag"><?php esc_html_e( 'OTP Login & User Verification', 'afojet-authtick' ); ?></span></p>
						<p class="afwa-hero__meta">
							<?php
							/* translators: %s version */
							printf( esc_html__( 'Version %s', 'afojet-authtick' ), esc_html( self::pro_active() ? AUTHTICK_PRO_VERSION : AUTHTICK_VERSION ) );
							?>
							· <a href="https://www.afojet.com" target="_blank" rel="noopener">afojet.com</a>
						</p>
					</div>
				</div>
				<div class="afwa-hero__chips">
					<?php
					do_action( 'authtick_header_chips' );
					$ready = AuthTick_Settings::api_configured();
					self::chip( $ready ? self::channel_summary() : __( 'Not connected', 'afojet-authtick' ), $ready ? 'ok' : 'bad', 'dashicons-admin-links', self::url() );
					self::chip( class_exists( 'WooCommerce' ) ? 'WooCommerce ' . ( defined( 'WC_VERSION' ) ? WC_VERSION : '' ) : __( 'WooCommerce missing', 'afojet-authtick' ), class_exists( 'WooCommerce' ) ? 'ok' : 'warn', 'dashicons-cart' );
					?>
				</div>
			</header>

			<nav class="afwa-nav" aria-label="<?php esc_attr_e( 'Plugin sections', 'afojet-authtick' ); ?>">
				<?php foreach ( $tabs as $slug => $info ) : ?>
					<a href="<?php echo esc_url( self::url( $slug ) ); ?>" class="afwa-nav__item<?php echo $slug === $tab ? ' is-active' : ''; ?><?php echo 'pro' === $slug ? ' afwa-nav__item--pro' : ''; ?>" <?php echo $slug === $tab ? 'aria-current="page"' : ''; ?>>
						<span class="dashicons <?php echo esc_attr( $info[1] ); ?>"></span><?php echo esc_html( $info[0] ); ?>
						<?php if ( ! empty( $info[3] ) ) : ?><i class="afwa-dot"></i><?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php
			if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				echo '<div class="afwa-flash is-success"><span class="dashicons dashicons-yes-alt"></span>' . esc_html__( 'Settings saved.', 'afojet-authtick' ) . '</div>';
			}
			do_action( 'authtick_admin_flash', $tab );
			?>

			<div class="afwa-layout<?php echo $wide ? ' afwa-layout--wide' : ''; ?>">
				<main class="afwa-content">
					<?php call_user_func( $tabs[ $tab ][2] ); ?>
				</main>
				<?php if ( ! $wide ) : ?>
					<aside class="afwa-aside"><?php $this->aside(); ?></aside>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/** "WhatsApp (Afojet) + Email" style label. */
	private static function channel_summary() {
		$names = array();
		foreach ( AuthTick_Channels::available() as $c ) {
			$names[] = 'email' === $c ? __( 'Email', 'afojet-authtick' ) : AuthTick_Channels::provider()->label();
		}
		return implode( ' + ', $names );
	}

	public static function chip( $label, $state, $icon, $link = '' ) {
		$tag = $link ? 'a' : 'span';
		printf(
			'<%1$s class="afwa-chip is-%2$s"%3$s><span class="dashicons %4$s"></span>%5$s</%1$s>',
			esc_html( $tag ),
			esc_attr( $state ),
			$link ? ' href="' . esc_url( $link ) . '"' : '',
			esc_attr( $icon ),
			esc_html( $label )
		);
	}

	private function aside() {
		$steps = array(
			array( AuthTick_Settings::api_configured(), __( 'Connect WhatsApp or turn on email codes', 'afojet-authtick' ), self::url() ),
			array( (bool) get_option( 'afwa_test_ok' ), __( 'Send a test code', 'afojet-authtick' ), self::url( 'api_testing' ) ),
			array( class_exists( 'WooCommerce' ) && 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ), __( 'Allow account creation in WooCommerce', 'afojet-authtick' ), admin_url( 'admin.php?page=wc-settings&tab=account' ) ),
		);
		if ( 'settings' === self::current_tab() ) {
			$this->provider_guides();
		}
		$steps = apply_filters( 'authtick_setup_steps', $steps );
		$done  = count( array_filter( wp_list_pluck( $steps, 0 ) ) );
		?>
		<div class="afwa-card afwa-checklist">
			<p class="afwa-card__title"><?php esc_html_e( 'Setup checklist', 'afojet-authtick' ); ?></p>
			<div class="afwa-progress" style="--p: <?php echo esc_attr( (string) round( $done / max( 1, count( $steps ) ) * 100 ) ); ?>%"><span></span></div>
			<ol>
				<?php foreach ( $steps as $s ) : ?>
					<li class="<?php echo $s[0] ? 'is-done' : ''; ?>"><a href="<?php echo esc_url( $s[2] ); ?>"><span class="afwa-tick"></span><?php echo esc_html( $s[1] ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</div>
		<div class="afwa-card afwa-card--brand">
			<p class="afwa-card__title"><?php esc_html_e( 'Place the login form anywhere', 'afojet-authtick' ); ?></p>
			<p><?php esc_html_e( 'My Account is automatic. For any other page, popup or page builder use:', 'afojet-authtick' ); ?></p>
			<button type="button" class="afwa-code" data-afwa-copy="[afojet_whatsapp_login]"><code>[afojet_whatsapp_login]</code><span class="dashicons dashicons-admin-page"></span></button>
			<p class="afwa-small"><?php esc_html_e( 'Options: show="login|register|both" layout="split|compact"', 'afojet-authtick' ); ?></p>
		</div>
		<?php if ( has_action( 'authtick_admin_aside' ) ) : ?>
			<?php do_action( 'authtick_admin_aside' ); ?>
		<?php else : ?>
			<div class="afwa-card">
				<p class="afwa-card__title"><?php esc_html_e( 'Need a hand?', 'afojet-authtick' ); ?></p>
				<ul class="afwa-links">
					<li><a href="<?php echo esc_url( self::url( 'documentation' ) ); ?>"><span class="dashicons dashicons-book"></span><?php esc_html_e( 'Setup guide', 'afojet-authtick' ); ?></a></li>
					<li><a href="<?php echo esc_url( self::FORUM_URL ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-format-chat"></span><?php esc_html_e( 'Support forum', 'afojet-authtick' ); ?></a></li>
					<li><a href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-star-filled"></span><?php esc_html_e( 'Rate AuthTick', 'afojet-authtick' ); ?></a></li>
				</ul>
			</div>
		<?php endif; ?>
		<?php
	}

	/** Template guide cards for providers that have one; shown only for the chosen provider. */
	private function provider_guides() {
		$current = AuthTick_Channels::provider()->id();
		$show    = 'email' !== AuthTick_Settings::channel_mode();
		foreach ( AuthTick_Channels::providers() as $id => $p ) {
			$guides = $p->guide();
			if ( ! $guides ) {
				continue;
			}
			if ( isset( $guides['title'] ) ) {
				$guides = array( $guides );
			}
			foreach ( $guides as $g ) :
			?>
			<div class="afwa-card afwa-guide" data-afwa-provider-panel="<?php echo esc_attr( $id ); ?>" data-afwa-show-for="whatsapp both" <?php echo ( $show && $id === $current ) ? '' : 'hidden'; ?>>
				<p class="afwa-card__title"><span class="dashicons dashicons-<?php echo esc_attr( isset( $g['icon'] ) ? $g['icon'] : 'welcome-learn-more' ); ?>"></span><?php echo esc_html( $g['title'] ); ?></p>
				<ol class="afwa-guide__steps">
					<?php foreach ( $g['steps'] as $step ) : ?>
						<li><?php echo wp_kses_post( $step ); ?></li>
					<?php endforeach; ?>
				</ol>
				<?php if ( ! empty( $g['preview'] ) ) : ?>
					<p class="afwa-guide__label"><?php esc_html_e( 'Customers will receive:', 'afojet-authtick' ); ?></p>
					<div class="afwa-guide__phone">
						<div class="afwa-guide__bubble">
							<p><?php echo wp_kses( preg_replace( '/\*([^*]+)\*/', '<strong>$1</strong>', esc_html( $g['preview']['body'] ) ), array( 'strong' => array() ) ); ?></p>
							<?php if ( ! empty( $g['preview']['footer'] ) ) : ?><small><?php echo esc_html( $g['preview']['footer'] ); ?></small><?php endif; ?>
						</div>
						<?php if ( ! empty( $g['preview']['button'] ) ) : ?>
							<div class="afwa-guide__btn"><span class="dashicons dashicons-admin-page"></span><?php echo esc_html( $g['preview']['button'] ); ?></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $g['tips'] ) ) : ?>
					<ul class="afwa-guide__tips">
						<?php foreach ( $g['tips'] as $tip ) : ?>
							<li><?php echo wp_kses_post( $tip ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php if ( ! empty( $g['link'] ) ) : ?>
					<a class="afwa-button is-ghost afwa-guide__link" href="<?php echo esc_url( $g['link'][0] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $g['link'][1] ); ?> <span class="dashicons dashicons-external"></span></a>
				<?php endif; ?>
			</div>
			<?php
			endforeach;
		}
	}

	/* ------------------------------------------------------------------ *
	 * Field helpers (public so add-ons can reuse them)
	 * ------------------------------------------------------------------ */

	public static function field_text( $name, $label, $help = '', $type = 'text', $attrs = '' ) {
		$value = AuthTick_Settings::get( $name );
		if ( 'secret' === $type ) {
			$value = AuthTick_Settings::mask( $value );
			$type  = 'text';
			$attrs .= ' data-afwa-secret';
		}
		?>
		<div class="afwa-field">
			<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $name ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php echo $attrs; // phpcs:ignore -- static attributes. ?>>
			<?php if ( $help ) : ?><p class="afwa-help"><?php echo wp_kses_post( $help ); ?></p><?php endif; ?>
		</div>
		<?php
	}

	public static function field_toggle( $name, $label, $help = '' ) {
		?>
		<label class="afwa-toggle">
			<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( AuthTick_Settings::enabled( $name ) ); ?>>
			<span class="afwa-toggle__ui" aria-hidden="true"></span>
			<span class="afwa-toggle__text"><strong><?php echo esc_html( $label ); ?></strong><?php if ( $help ) : ?><small><?php echo esc_html( $help ); ?></small><?php endif; ?></span>
		</label>
		<?php
	}

	public static function form_open( $group ) {
		echo '<form method="post" action="options.php" class="afwa-form">';
		settings_fields( $group );
	}

	public static function form_close( $label = '' ) {
		echo '<div class="afwa-actions"><button type="submit" class="afwa-button">' . esc_html( $label ? $label : __( 'Save changes', 'afojet-authtick' ) ) . '</button></div></form>';
	}

	/** Small "Pro" badge, links to the Go Pro tab. */
	public static function pro_badge() {
		if ( self::pro_active() ) {
			return '';
		}
		return '<a class="afwa-pro-badge" href="' . esc_url( self::url( 'pro' ) ) . '">PRO</a>';
	}

	/* ------------------------------------------------------------------ *
	 * Tabs
	 * ------------------------------------------------------------------ */

	public function tab_settings() {
		$mode      = AuthTick_Settings::channel_mode();
		$current   = AuthTick_Channels::provider()->id();
		$providers = AuthTick_Channels::providers();
		self::form_open( 'afojet_whatsapp_settings_group' );
		?>
		<section class="afwa-card">
			<p class="afwa-card__title"><?php esc_html_e( 'How customers get their code', 'afojet-authtick' ); ?></p>
			<div class="afwa-segment afwa-segment--3">
				<?php
				$modes = array(
					'whatsapp' => __( 'WhatsApp', 'afojet-authtick' ),
					'email'    => __( 'Email', 'afojet-authtick' ),
					'both'     => __( 'WhatsApp or email', 'afojet-authtick' ),
				);
				foreach ( $modes as $val => $lbl ) :
					?>
					<label><input type="radio" name="authtick_channel_mode" value="<?php echo esc_attr( $val ); ?>" <?php checked( $mode, $val ); ?> data-afwa-mode><span><?php echo esc_html( $lbl ); ?></span></label>
				<?php endforeach; ?>
			</div>
			<p class="afwa-help"><?php esc_html_e( '"WhatsApp or email" lets customers pick on the login form. New accounts are verified on WhatsApp, or by email when WhatsApp is off.', 'afojet-authtick' ); ?></p>
		</section>

		<section class="afwa-card" data-afwa-show-for="whatsapp both">
			<p class="afwa-card__title"><?php esc_html_e( 'WhatsApp provider', 'afojet-authtick' ); ?></p>
			<div class="afwa-providers">
				<?php foreach ( $providers as $id => $p ) : ?>
					<label class="afwa-provider">
						<input type="radio" name="afojet_whatsapp_provider" value="<?php echo esc_attr( $id ); ?>" <?php checked( $current, $id ); ?> data-afwa-provider>
						<span>
							<strong><?php echo esc_html( $p->label() ); ?> <?php if ( $p->is_configured() ) : ?><em class="afwa-provider__ok"><?php esc_html_e( 'Set up', 'afojet-authtick' ); ?></em><?php endif; ?></strong>
							<small><?php echo esc_html( $p->description() ); ?></small>
						</span>
					</label>
				<?php endforeach; ?>
				<?php do_action( 'authtick_provider_list_after', $providers ); ?>
			</div>
		</section>

		<?php foreach ( $providers as $id => $p ) : ?>
			<section class="afwa-card" data-afwa-provider-panel="<?php echo esc_attr( $id ); ?>" data-afwa-show-for="whatsapp both" <?php echo $id === $current ? '' : 'hidden'; ?>>
				<p class="afwa-card__title"><?php echo esc_html( $p->label() ); ?></p>
				<?php if ( $p->intro() ) : ?>
					<p class="afwa-card__lead"><?php echo wp_kses_post( $p->intro() ); ?></p>
				<?php endif; ?>
				<div class="afwa-grid">
					<?php
					$toggles = array();
					foreach ( $p->fields() as $f ) {
						if ( 'toggle' === $f[3] ) {
							$toggles[] = $f;
							continue;
						}
						self::field_text( $f[0], $f[1], $f[2], $f[3], isset( $f[4] ) ? $f[4] : '' );
					}
					?>
				</div>
				<?php
				foreach ( $toggles as $f ) {
					self::field_toggle( $f[0], $f[1], $f[2] );
				}
				?>
			</section>
		<?php endforeach; ?>

		<section class="afwa-card" data-afwa-show-for="email both">
			<p class="afwa-card__title"><?php esc_html_e( 'Email codes', 'afojet-authtick' ); ?></p>
			<p class="afwa-card__lead"><?php esc_html_e( 'Codes are sent with your site\'s normal email (wp_mail). Use an SMTP plugin so they reach the inbox, not spam.', 'afojet-authtick' ); ?></p>
			<?php self::field_text( 'authtick_email_subject', __( 'Email subject', 'afojet-authtick' ), __( 'Leave empty for "123456 is your Store login code". You can use {code} and {site}.', 'afojet-authtick' ), 'text', 'placeholder="{code} is your {site} login code"' ); ?>
		</section>
		<?php
		do_action( 'authtick_settings_tab_after' );
		self::form_close();
	}

	public function tab_login() {
		self::form_open( 'afojet_whatsapp_login_group' );
		?>
		<section class="afwa-card">
			<p class="afwa-card__title"><?php esc_html_e( 'Where customers see code login', 'afojet-authtick' ); ?></p>
			<div class="afwa-toggles">
				<?php
				self::field_toggle( 'afojet_whatsapp_enable_login', __( 'Log in with a code', 'afojet-authtick' ), __( 'Replaces the My Account login form.', 'afojet-authtick' ) );
				self::field_toggle( 'afojet_whatsapp_enable_register', __( 'Create account with a code', 'afojet-authtick' ), __( 'Needs WooCommerce → Settings → Accounts → "Allow customers to create an account on My account".', 'afojet-authtick' ) );
				self::field_toggle( 'afojet_whatsapp_password_tab', __( 'Keep a "Password" tab', 'afojet-authtick' ), __( 'Lets existing customers and staff still log in with a password.', 'afojet-authtick' ) );
				do_action( 'authtick_login_tab_toggles' );
				self::field_toggle( 'afojet_whatsapp_allow_admins', __( 'Allow administrators to log in with a code', 'afojet-authtick' ), __( 'Off by default for security: admins use their password.', 'afojet-authtick' ) );
				?>
			</div>
			<?php if ( ! self::pro_active() ) : ?>
				<p class="afwa-help afwa-upsell"><span class="dashicons dashicons-star-filled"></span><?php echo wp_kses_post( sprintf( /* translators: %s link */ __( 'Checkout login, Contact Form 7 verification and more are in <a href="%s">AuthTick Pro</a>.', 'afojet-authtick' ), esc_url( self::url( 'pro' ) ) ) ); ?></p>
			<?php endif; ?>
		</section>
		<section class="afwa-card">
			<p class="afwa-card__title"><?php esc_html_e( 'Codes & redirects', 'afojet-authtick' ); ?></p>
			<div class="afwa-grid">
				<?php
				self::field_text( 'afojet_whatsapp_default_country', __( 'Default country', 'afojet-authtick' ), __( 'Two-letter code shown first in the number field, e.g. in, us, ae, gb.', 'afojet-authtick' ), 'text', 'maxlength="2" style="text-transform:uppercase"' );
				self::field_text( 'afojet_whatsapp_otp_expiry', __( 'Code valid for (minutes)', 'afojet-authtick' ), __( '1–30. For WhatsApp, match the expiry set in your template.', 'afojet-authtick' ), 'number', 'min="1" max="30"' );
				self::field_text( 'afojet_whatsapp_redirect', __( 'After login, go to', 'afojet-authtick' ), __( 'Leave empty to stay on the same page (My Account dashboard).', 'afojet-authtick' ), 'url', 'placeholder="' . esc_attr( home_url( '/shop/' ) ) . '"' );
				?>
			</div>
			<p class="afwa-help"><?php esc_html_e( 'Built-in protection: 60-second resend wait, 5 codes per number or email per hour, 15 per visitor IP, 5 wrong attempts per code.', 'afojet-authtick' ); ?></p>
		</section>
		<?php
		self::form_close();
	}

	/** Colour presets: name => [ brand, accent, hover, card ]. */
	public static function presets() {
		return apply_filters(
			'authtick_presets',
			array(
				'WhatsApp' => array( '#0b4f43', '#0f8a45', '#0b6f37', '#ffffff' ),
			)
		);
	}

	public function tab_appearance() {
		$colors = array(
			'afojet_whatsapp_primary_color'    => array( __( 'Brand panel', 'afojet-authtick' ), '--afwa-brand' ),
			'afojet_whatsapp_secondary_color'  => array( __( 'Buttons & highlights', 'afojet-authtick' ), '--afwa-accent' ),
			'afojet_whatsapp_hover_color'      => array( __( 'Button hover', 'afojet-authtick' ), '--afwa-hover' ),
			'afojet_whatsapp_background_color' => array( __( 'Card background', 'afojet-authtick' ), '--afwa-card' ),
		);
		?>
		<div class="afwa-split">
			<?php self::form_open( 'afojet_whatsapp_appearance_group' ); ?>
			<section class="afwa-card">
				<p class="afwa-card__title"><?php esc_html_e( 'Style', 'afojet-authtick' ); ?></p>
				<div class="afwa-presets" role="group" aria-label="<?php esc_attr_e( 'Colour presets', 'afojet-authtick' ); ?>">
					<?php foreach ( self::presets() as $name => $p ) : ?>
						<button type="button" class="afwa-preset" data-afwa-preset="<?php echo esc_attr( implode( ',', $p ) ); ?>" style="--a:<?php echo esc_attr( $p[0] ); ?>;--b:<?php echo esc_attr( $p[1] ); ?>"><i></i><?php echo esc_html( $name ); ?></button>
					<?php endforeach; ?>
					<?php if ( ! self::pro_active() ) : ?>
						<a class="afwa-preset is-locked" href="<?php echo esc_url( self::url( 'pro' ) ); ?>" style="--a:#111827;--b:#6366f1"><i></i><?php esc_html_e( '+4 presets in Pro', 'afojet-authtick' ); ?></a>
					<?php endif; ?>
				</div>
				<div class="afwa-colors">
					<?php foreach ( $colors as $name => $c ) : ?>
						<label class="afwa-color">
							<input type="color" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( AuthTick_Settings::get( $name ) ); ?>" data-afwa-var="<?php echo esc_attr( $c[1] ); ?>">
							<span><?php echo esc_html( $c[0] ); ?><code><?php echo esc_html( AuthTick_Settings::get( $name ) ); ?></code></span>
						</label>
					<?php endforeach; ?>
				</div>
				<div class="afwa-field">
					<label for="afwa-radius"><?php esc_html_e( 'Corner roundness', 'afojet-authtick' ); ?> <output data-afwa-radius-out><?php echo (int) AuthTick_Settings::get( 'afojet_whatsapp_radius' ); ?>px</output></label>
					<input type="range" id="afwa-radius" min="0" max="32" name="afojet_whatsapp_radius" value="<?php echo (int) AuthTick_Settings::get( 'afojet_whatsapp_radius' ); ?>" data-afwa-var="--afwa-radius" data-unit="px">
				</div>
				<div class="afwa-field">
					<span class="afwa-label"><?php esc_html_e( 'Layout', 'afojet-authtick' ); ?></span>
					<div class="afwa-segment">
						<?php foreach ( array( 'split' => __( 'Split with brand panel', 'afojet-authtick' ), 'compact' => __( 'Compact card', 'afojet-authtick' ) ) as $val => $lbl ) : ?>
							<label><input type="radio" name="afojet_whatsapp_layout" value="<?php echo esc_attr( $val ); ?>" <?php checked( AuthTick_Settings::get( 'afojet_whatsapp_layout' ), $val ); ?> data-afwa-layout><span><?php echo esc_html( $lbl ); ?></span></label>
						<?php endforeach; ?>
					</div>
				</div>
			</section>
			<section class="afwa-card">
				<p class="afwa-card__title"><?php esc_html_e( 'Text', 'afojet-authtick' ); ?></p>
				<?php
				self::field_text( 'afojet_whatsapp_headline', __( 'Headline', 'afojet-authtick' ), '', 'text', 'placeholder="' . esc_attr__( 'Sign in with WhatsApp', 'afojet-authtick' ) . '" data-afwa-text=".afwa-brand__title"' );
				self::field_text( 'afojet_whatsapp_subtext', __( 'Intro text', 'afojet-authtick' ), '', 'text', 'placeholder="' . esc_attr__( 'No passwords. Just a one-time code sent to the WhatsApp you already use.', 'afojet-authtick' ) . '" data-afwa-text=".afwa-brand__text"' );
				?>
			</section>
			<?php self::form_close( __( 'Save appearance', 'afojet-authtick' ) ); ?>

			<div class="afwa-preview">
				<div class="afwa-preview__bar"><i></i><i></i><i></i><span><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?>/my-account</span></div>
				<div class="afwa-preview__stage" data-afwa-preview-stage>
					<?php echo AuthTick_WooCommerce::instance()->render( array( 'context' => 'preview', 'preview' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
				<p class="afwa-help"><?php esc_html_e( 'Live preview — try the tabs and buttons. No messages are sent from here.', 'afojet-authtick' ); ?></p>
			</div>
		</div>
		<?php
	}

	public function tab_api_testing() {
		$channels = array();
		if ( AuthTick_Channels::whatsapp_ready() ) {
			$channels['whatsapp'] = sprintf( 'WhatsApp — %s', AuthTick_Channels::provider()->label() );
		}
		$channels['email'] = __( 'Email', 'afojet-authtick' );
		?>
		<section class="afwa-card">
			<p class="afwa-card__title"><?php esc_html_e( 'Send a test code', 'afojet-authtick' ); ?></p>
			<p class="afwa-card__lead"><?php esc_html_e( 'Sends a real code with the saved settings and shows the provider\'s exact answer.', 'afojet-authtick' ); ?></p>
			<?php if ( ! AuthTick_Channels::whatsapp_ready() ) : ?>
				<div class="afwa-flash is-warn"><span class="dashicons dashicons-warning"></span><?php esc_html_e( 'WhatsApp is not set up yet, so only email can be tested.', 'afojet-authtick' ); ?> <a href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Open Connect', 'afojet-authtick' ); ?> &rarr;</a></div>
			<?php endif; ?>
			<form class="afwa-inline" data-afwa-test>
				<div class="afwa-field">
					<label for="afwa-test-via"><?php esc_html_e( 'Send by', 'afojet-authtick' ); ?></label>
					<select id="afwa-test-via" name="via" data-afwa-test-via>
						<?php foreach ( $channels as $val => $lbl ) : ?>
							<option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="afwa-field">
					<label for="afwa-test-phone" data-afwa-test-label="whatsapp"><?php esc_html_e( 'WhatsApp number with country code', 'afojet-authtick' ); ?></label>
					<label for="afwa-test-phone" data-afwa-test-label="email" hidden><?php esc_html_e( 'Email address', 'afojet-authtick' ); ?></label>
					<input type="text" id="afwa-test-phone" name="to" placeholder="+91 98765 43210" required>
				</div>
				<button type="submit" class="afwa-button"><span class="dashicons dashicons-controls-play"></span><?php esc_html_e( 'Send test', 'afojet-authtick' ); ?></button>
			</form>
			<div class="afwa-result" data-afwa-test-result hidden>
				<p class="afwa-result__status"></p>
				<pre class="afwa-console"></pre>
			</div>
		</section>
		<section class="afwa-card">
			<p class="afwa-card__title"><?php esc_html_e( 'Common errors', 'afojet-authtick' ); ?></p>
			<dl class="afwa-faq">
				<dt>(#132001) Template name does not exist</dt><dd><?php esc_html_e( 'Check the template name and language code match the approved template exactly.', 'afojet-authtick' ); ?></dd>
				<dt>(#131008) / (#132000) Parameter mismatch</dt><dd><?php esc_html_e( 'Meta: toggle "Template has a Copy code button" in Connect. Afojet: make sure the template category is Authentication.', 'afojet-authtick' ); ?></dd>
				<dt>Error validating access token</dt><dd><?php esc_html_e( 'Temporary Meta tokens expire after 24 hours. Create a permanent System User token.', 'afojet-authtick' ); ?></dd>
				<dt>(#131030) Recipient not in allowed list</dt><dd><?php esc_html_e( 'While your Meta app is in development, add the test number in Meta → API Setup → "To".', 'afojet-authtick' ); ?></dd>
				<dt>Invalid API key / Low wallet balance</dt><dd><?php esc_html_e( 'Afojet: copy a new key from afojet.com → Developers, or top up your Afojet wallet.', 'afojet-authtick' ); ?></dd>
				<dt>wp_mail() returned false</dt><dd><?php esc_html_e( 'Your server could not send email. Install an SMTP plugin and send its test email first.', 'afojet-authtick' ); ?></dd>
			</dl>
		</section>
		<?php
	}

	public function tab_log() {
		$file    = AuthTick_OTP::log_file();
		$content = file_exists( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$lines   = array_reverse( array_filter( explode( "\n", $content ) ) );
		$total   = count( $lines );
		self::form_open( 'afojet_whatsapp_log_group' );
		?>
		<section class="afwa-card">
			<p class="afwa-card__title"><?php esc_html_e( 'Delivery log', 'afojet-authtick' ); ?></p>
			<?php self::field_toggle( 'afojet_whatsapp_log_enabled', __( 'Record sends and errors', 'afojet-authtick' ), __( 'Numbers and emails are partly hidden. Codes and tokens are never written. The file is private and capped at 1 MB.', 'afojet-authtick' ) ); ?>
		</section>
		<?php self::form_close(); ?>
		<section class="afwa-card">
			<div class="afwa-card__row">
				<p class="afwa-card__title"><?php esc_html_e( 'Latest entries', 'afojet-authtick' ); ?></p>
				<div>
					<?php do_action( 'authtick_log_actions', $total ); ?>
					<?php if ( $total ) : ?>
						<a class="afwa-button is-ghost" href="<?php echo esc_url( wp_nonce_url( self::url( 'log', array( 'afwa_clear_log' => 1 ) ), 'afwa_clear_log' ) ); ?>"><span class="dashicons dashicons-trash"></span><?php esc_html_e( 'Clear log', 'afojet-authtick' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( ! $total ) : ?>
				<p class="afwa-empty"><span class="dashicons dashicons-media-text"></span><?php esc_html_e( 'Nothing logged yet.', 'afojet-authtick' ); ?></p>
			<?php else : ?>
				<pre class="afwa-console afwa-console--tall"><?php echo esc_html( implode( "\n", $lines ) ); ?></pre>
			<?php endif; ?>
		</section>
		<?php
	}

	public function tab_documentation() {
		echo '<section class="afwa-card afwa-docs">';
		include AUTHTICK_PATH . 'templates/documentation.php';
		do_action( 'authtick_docs_sections' );
		echo '</section>';
	}

	public function tab_pro() {
		$rows = array(
			array( __( 'WhatsApp login & signup on My Account', 'afojet-authtick' ), true, true ),
			array( __( 'Email codes', 'afojet-authtick' ), true, true ),
			array( __( 'Providers: Meta Cloud API, Afojet WhatsApp API', 'afojet-authtick' ), true, true ),
			array( __( 'Shortcode for any page, popup or builder', 'afojet-authtick' ), true, true ),
			array( __( 'Hashed codes, rate limits, admin password protection', 'afojet-authtick' ), true, true ),
			array( __( 'Login box on the classic checkout and Checkout block', 'afojet-authtick' ), false, true ),
			array( __( 'Contact Form 7: send only after the number is verified', 'afojet-authtick' ), false, true ),
			array( __( '5 style presets', 'afojet-authtick' ), false, true ),
			array( __( 'Delivery log CSV download', 'afojet-authtick' ), false, true ),
			array( __( 'Priority email & WhatsApp support from Afojet', 'afojet-authtick' ), false, true ),
		);
		?>
		<section class="afwa-card afwa-pro">
			<p class="afwa-card__title"><?php esc_html_e( 'AuthTick Pro', 'afojet-authtick' ); ?></p>
			<p class="afwa-card__lead"><?php esc_html_e( 'Pro is a small add-on that runs on top of this plugin. Your settings stay as they are.', 'afojet-authtick' ); ?></p>
			<table class="afwa-compare">
				<thead><tr><th></th><th><?php esc_html_e( 'Free', 'afojet-authtick' ); ?></th><th><?php esc_html_e( 'Pro', 'afojet-authtick' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<tr>
							<td><?php echo esc_html( $r[0] ); ?></td>
							<td><?php echo $r[1] ? '<span class="dashicons dashicons-yes"></span>' : '<span class="afwa-muted">—</span>'; ?></td>
							<td><span class="dashicons dashicons-yes"></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<div class="afwa-actions afwa-actions--row">
				<a class="afwa-button" href="<?php echo esc_url( AUTHTICK_PRO_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See Pro plans on afojet.com', 'afojet-authtick' ); ?></a>
			</div>
		</section>
		<?php
	}

	/* ------------------------------------------------------------------ *
	 * Actions
	 * ------------------------------------------------------------------ */

	public function maybe_clear_log() {
		if ( empty( $_GET['afwa_clear_log'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		check_admin_referer( 'afwa_clear_log' );
		$file = AuthTick_OTP::log_file();
		if ( file_exists( $file ) ) {
			file_put_contents( $file, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		wp_safe_redirect( self::url( 'log' ) );
		exit;
	}

	public function ajax_test() {
		check_ajax_referer( 'afwa_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'afojet-authtick' ) ), 403 );
		}
		$via = isset( $_POST['via'] ) && 'email' === $_POST['via'] ? 'email' : 'whatsapp';
		$to  = AuthTick_OTP::normalize_to( isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '', $via );
		if ( ! AuthTick_OTP::is_valid_to( $to, $via ) ) {
			wp_send_json_error( array( 'message' => 'email' === $via ? __( 'Enter a valid email address.', 'afojet-authtick' ) : __( 'Enter the number with country code, e.g. +91 98765 43210.', 'afojet-authtick' ) ) );
		}
		if ( 'whatsapp' === $via && ! AuthTick_Channels::whatsapp_ready() ) {
			wp_send_json_error( array( 'message' => __( 'Save the WhatsApp provider settings first.', 'afojet-authtick' ) ) );
		}
		$raw    = '';
		$code   = AuthTick_OTP::new_code();
		$result = AuthTick_Channels::deliver( $via, $to, $code, $raw );
		$pretty = json_decode( (string) $raw );
		$raw    = $pretty ? wp_json_encode( $pretty, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) : (string) $raw;

		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			wp_send_json_error(
				array(
					'message'  => isset( $data['reason'] ) ? $data['reason'] : $result->get_error_message(),
					'response' => $raw,
				)
			);
		}
		update_option( 'afwa_test_ok', time(), false );
		wp_send_json_success(
			array(
				'message'  => 'email' === $via
					/* translators: %s code */
					? sprintf( __( 'Sent! Code %s should arrive by email shortly.', 'afojet-authtick' ), $code )
					/* translators: %s code */
					: sprintf( __( 'Sent! Code %s should arrive on WhatsApp in a few seconds.', 'afojet-authtick' ), $code ),
				'response' => $raw,
			)
		);
	}
}
