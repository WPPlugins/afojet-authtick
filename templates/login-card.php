<?php
/**
 * WhatsApp OTP login / register card.
 *
 * Override in a theme: yourtheme/afojet-whatsapp-otp/login-card.php
 *
 * Available: $context (account|checkout|shortcode|preview), $layout (split|compact), $preview,
 *            $show_login, $show_register, $show_password, $headline, $subtext, $redirect,
 *            $channels (array of whatsapp|email for login), $register_via (whatsapp|email)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- included inside AuthTick_WooCommerce::render(), so these variables are local.

if ( ! $show_login && ! $show_register && ! $show_password ) {
	return;
}

$uid      = 'afwa-' . wp_unique_id();
$has_wa   = in_array( 'whatsapp', $channels, true );
$has_mail = in_array( 'email', $channels, true );
$via0     = $channels[0];
if ( ! $headline ) {
	$headline = $has_wa ? __( 'Sign in with WhatsApp', 'afojet-authtick' ) : __( 'Sign in with a one-time code', 'afojet-authtick' );
}
if ( ! $subtext ) {
	$subtext = $has_wa ? __( 'No passwords. Just a one-time code sent to the WhatsApp you already use.', 'afojet-authtick' ) : __( 'No passwords. Just a one-time code sent to your email.', 'afojet-authtick' );
}

$tabs = array();
if ( $show_login ) {
	$tabs['login'] = __( 'Log in', 'afojet-authtick' );
}
if ( $show_register ) {
	$tabs['register'] = __( 'Create account', 'afojet-authtick' );
}
if ( $show_password ) {
	$tabs['password'] = __( 'Password', 'afojet-authtick' );
}
$first = key( $tabs );

$wa_icon = '<svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 3C8.8 3 3 8.7 3 15.8c0 2.5.7 4.9 2 7L3.1 29l6.4-1.8A13.2 13.2 0 0 0 16 28.7c7.2 0 13-5.7 13-12.9S23.2 3 16 3Zm0 23.4c-2 0-4-.6-5.7-1.6l-.4-.2-3.8 1 1-3.6-.3-.4a10.5 10.5 0 0 1-1.7-5.8C5.1 10 10 5.3 16 5.3S26.9 10 26.9 15.8 22 26.4 16 26.4Zm6-7.8c-.3-.2-2-1-2.3-1-.3-.1-.5-.2-.7.1l-1 1.3c-.2.2-.4.3-.7.1a8.7 8.7 0 0 1-4.3-3.7c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-1-2.5c-.3-.6-.5-.5-.7-.6h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.3 1.4 3.5c.2.2 2.4 3.6 5.8 5 2.1.9 3 1 4 .8.7-.1 2-.8 2.3-1.6.3-.8.3-1.4.2-1.6l-.6-.3Z"/></svg>';
$arrow   = '<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M11.3 4.3a1 1 0 0 1 1.4 0l5 5a1 1 0 0 1 0 1.4l-5 5a1 1 0 1 1-1.4-1.4l3.3-3.3H3a1 1 0 1 1 0-2h11.6l-3.3-3.3a1 1 0 0 1 0-1.4Z"/></svg>';
$check   = '<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z"/></svg>';

/**
 * The phone → code → done steps shared by both flows.
 */
$code_step = function ( $mode ) use ( $uid, $arrow, $check ) {
	$label = 'register' === $mode ? __( 'Verify & create account', 'afojet-authtick' ) : __( 'Verify & log in', 'afojet-authtick' );
	?>
	<div class="afwa-step" data-step="code" hidden>
		<button type="button" class="afwa-back" data-afwa-back>&larr; <?php esc_html_e( 'Back', 'afojet-authtick' ); ?></button>
		<p class="afwa-title"><?php esc_html_e( 'Enter your code', 'afojet-authtick' ); ?></p>
		<p class="afwa-sub" data-afwa-sentto></p>
		<div class="afwa-otp" data-afwa-otp role="group" aria-label="<?php esc_attr_e( '6-digit code', 'afojet-authtick' ); ?>">
			<?php for ( $i = 0; $i < AuthTick_OTP::LENGTH; $i++ ) : ?>
				<input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="afwa-otp__box" <?php echo 0 === $i ? 'autocomplete="one-time-code"' : 'autocomplete="off"'; ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %d digit position */ __( 'Digit %d', 'afojet-authtick' ), $i + 1 ) ); ?>">
			<?php endfor; ?>
		</div>
		<button type="submit" class="afwa-btn"><span><?php echo esc_html( $label ); ?></span><?php echo $arrow; // phpcs:ignore ?></button>
		<button type="button" class="afwa-link" data-afwa-resend disabled></button>
	</div>
	<div class="afwa-step afwa-done" data-step="done" hidden>
		<span class="afwa-done__icon"><?php echo $check; // phpcs:ignore ?></span>
		<p class="afwa-title" data-afwa-done-text></p>
	</div>
	<div class="afwa-alert" role="status" aria-live="polite" hidden></div>
	<?php
};

$classes = array( 'afwa', 'afwa--' . $layout, 'afwa--ctx-' . $context );
?>
<?php if ( 'checkout' === $context ) : ?>
<details class="afwa-checkout">
	<summary class="afwa-checkout__summary">
		<span class="afwa-checkout__icon"><?php echo $wa_icon; // phpcs:ignore ?></span>
		<span><?php echo $has_wa ? esc_html__( 'Returning customer? Log in instantly with WhatsApp', 'afojet-authtick' ) : esc_html__( 'Returning customer? Log in instantly with a one-time code', 'afojet-authtick' ); ?></span>
	</summary>
<?php endif; ?>

<div class="afwa-wrap">
<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-afwa <?php echo $preview ? 'data-afwa-preview' : ''; ?> data-redirect="<?php echo esc_attr( $redirect ); ?>">

	<?php if ( 'split' === $layout || $preview ) : ?>
	<aside class="afwa-brand" aria-hidden="true" <?php echo 'split' === $layout ? '' : 'hidden'; ?>>
		<div class="afwa-brand__inner">
			<span class="afwa-brand__logo"><?php echo $wa_icon; // phpcs:ignore ?></span>
			<p class="afwa-brand__title"><?php echo esc_html( $headline ); ?></p>
			<p class="afwa-brand__text"><?php echo esc_html( $subtext ); ?></p>

			<?php if ( $has_wa ) : ?>
			<div class="afwa-chat">
				<div class="afwa-chat__head">
					<span class="afwa-chat__avatar"><?php echo esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ); ?></span>
					<span class="afwa-chat__name"><?php echo esc_html( get_bloginfo( 'name' ) ); ?> <i><?php echo $check; // phpcs:ignore ?></i></span>
				</div>
				<div class="afwa-chat__bubble">
					<?php esc_html_e( 'Your verification code is', 'afojet-authtick' ); ?>
					<b class="afwa-chat__code">• • • • • •</b>
					<span class="afwa-chat__meta">now <i><?php echo $check . $check; // phpcs:ignore ?></i></span>
				</div>
			</div>
			<?php endif; ?>

			<ul class="afwa-perks">
				<li><?php echo $check; // phpcs:ignore ?><?php esc_html_e( 'No password to remember', 'afojet-authtick' ); ?></li>
				<li><?php echo $check; // phpcs:ignore ?><?php esc_html_e( 'Code arrives in seconds', 'afojet-authtick' ); ?></li>
				<li><?php echo $check; // phpcs:ignore ?><?php esc_html_e( 'Verified, spam-free accounts', 'afojet-authtick' ); ?></li>
			</ul>
		</div>
	</aside>
	<?php endif; ?>

	<section class="afwa-main">
		<?php if ( ( 'compact' === $layout || $preview ) && 'checkout' !== $context ) : ?>
			<div class="afwa-compact-head">
				<span class="afwa-brand__logo afwa-brand__logo--sm"><?php echo $wa_icon; // phpcs:ignore ?></span>
				<p class="afwa-title"><?php echo esc_html( $headline ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( count( $tabs ) > 1 ) : ?>
		<div class="afwa-tabs" role="tablist" style="--afwa-tabs: <?php echo (int) count( $tabs ); ?>">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<button type="button" role="tab" class="afwa-tab" id="<?php echo esc_attr( $uid . '-tab-' . $slug ); ?>" aria-controls="<?php echo esc_attr( $uid . '-' . $slug ); ?>" aria-selected="<?php echo $slug === $first ? 'true' : 'false'; ?>" tabindex="<?php echo $slug === $first ? '0' : '-1'; ?>" data-afwa-tab="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
			<span class="afwa-tabs__ink" aria-hidden="true"></span>
		</div>
		<?php endif; ?>

		<?php if ( $show_login ) : ?>
		<div class="afwa-panel" role="tabpanel" id="<?php echo esc_attr( $uid . '-login' ); ?>" aria-labelledby="<?php echo esc_attr( $uid . '-tab-login' ); ?>" <?php echo 'login' === $first ? '' : 'hidden'; ?>>
			<form class="afwa-flow" data-afwa-flow="login" data-afwa-via="<?php echo esc_attr( $via0 ); ?>" novalidate>
				<div class="afwa-step" data-step="phone">
					<p class="afwa-title"><?php esc_html_e( 'Welcome back', 'afojet-authtick' ); ?></p>
					<?php if ( count( $channels ) > 1 ) : ?>
						<div class="afwa-via" role="group" aria-label="<?php esc_attr_e( 'Get the code by', 'afojet-authtick' ); ?>">
							<button type="button" class="afwa-via__btn is-active" data-afwa-via-btn="whatsapp" aria-pressed="true"><?php esc_html_e( 'WhatsApp', 'afojet-authtick' ); ?></button>
							<button type="button" class="afwa-via__btn" data-afwa-via-btn="email" aria-pressed="false"><?php esc_html_e( 'Email', 'afojet-authtick' ); ?></button>
						</div>
					<?php endif; ?>
					<?php if ( $has_wa ) : ?>
					<div data-afwa-via-field="whatsapp" <?php echo 'whatsapp' === $via0 ? '' : 'hidden'; ?>>
						<p class="afwa-sub"><?php esc_html_e( 'Enter the WhatsApp number on your account. We\'ll send you a login code.', 'afojet-authtick' ); ?></p>
						<label class="afwa-label" for="<?php echo esc_attr( $uid . '-lphone' ); ?>"><?php esc_html_e( 'WhatsApp number', 'afojet-authtick' ); ?></label>
						<input type="tel" class="afwa-input afwa-phone" id="<?php echo esc_attr( $uid . '-lphone' ); ?>" name="phone" autocomplete="tel" required>
					</div>
					<?php endif; ?>
					<?php if ( $has_mail ) : ?>
					<div data-afwa-via-field="email" <?php echo 'email' === $via0 ? '' : 'hidden'; ?>>
						<p class="afwa-sub"><?php esc_html_e( 'Enter the email on your account. We\'ll send you a login code.', 'afojet-authtick' ); ?></p>
						<label class="afwa-label" for="<?php echo esc_attr( $uid . '-lemail' ); ?>"><?php esc_html_e( 'Email address', 'afojet-authtick' ); ?></label>
						<input type="email" class="afwa-input" id="<?php echo esc_attr( $uid . '-lemail' ); ?>" name="email" autocomplete="email" required>
					</div>
					<?php endif; ?>
					<button type="submit" class="afwa-btn"><span><?php esc_html_e( 'Send login code', 'afojet-authtick' ); ?></span><?php echo $arrow; // phpcs:ignore ?></button>
				</div>
				<?php $code_step( 'login' ); ?>
			</form>
		</div>
		<?php endif; ?>

		<?php if ( $show_register ) : ?>
		<div class="afwa-panel" role="tabpanel" id="<?php echo esc_attr( $uid . '-register' ); ?>" aria-labelledby="<?php echo esc_attr( $uid . '-tab-register' ); ?>" <?php echo 'register' === $first ? '' : 'hidden'; ?>>
			<form class="afwa-flow" data-afwa-flow="register" data-afwa-via="<?php echo esc_attr( $register_via ); ?>" novalidate>
				<div class="afwa-step" data-step="phone">
					<p class="afwa-title"><?php esc_html_e( 'Create your account', 'afojet-authtick' ); ?></p>
					<p class="afwa-sub"><?php echo 'email' === $register_via ? esc_html__( 'Takes 30 seconds. We verify your email with a code.', 'afojet-authtick' ) : esc_html__( 'Takes 30 seconds. We verify your number on WhatsApp.', 'afojet-authtick' ); ?></p>
					<div class="afwa-row">
						<div>
							<label class="afwa-label" for="<?php echo esc_attr( $uid . '-first' ); ?>"><?php esc_html_e( 'First name', 'afojet-authtick' ); ?></label>
							<input type="text" class="afwa-input" id="<?php echo esc_attr( $uid . '-first' ); ?>" name="first_name" autocomplete="given-name" required>
						</div>
						<div>
							<label class="afwa-label" for="<?php echo esc_attr( $uid . '-last' ); ?>"><?php esc_html_e( 'Last name', 'afojet-authtick' ); ?></label>
							<input type="text" class="afwa-input" id="<?php echo esc_attr( $uid . '-last' ); ?>" name="last_name" autocomplete="family-name">
						</div>
					</div>
					<label class="afwa-label" for="<?php echo esc_attr( $uid . '-email' ); ?>"><?php esc_html_e( 'Email address', 'afojet-authtick' ); ?></label>
					<input type="email" class="afwa-input" id="<?php echo esc_attr( $uid . '-email' ); ?>" name="email" autocomplete="email" required>
					<label class="afwa-label" for="<?php echo esc_attr( $uid . '-rphone' ); ?>"><?php echo 'email' === $register_via ? esc_html__( 'Phone number (optional)', 'afojet-authtick' ) : esc_html__( 'WhatsApp number', 'afojet-authtick' ); ?></label>
					<input type="tel" class="afwa-input afwa-phone" id="<?php echo esc_attr( $uid . '-rphone' ); ?>" name="phone" autocomplete="tel" <?php echo 'email' === $register_via ? '' : 'required'; ?>>
					<button type="submit" class="afwa-btn"><span><?php esc_html_e( 'Send verification code', 'afojet-authtick' ); ?></span><?php echo $arrow; // phpcs:ignore ?></button>
					<?php if ( function_exists( 'wc_registration_privacy_policy_text' ) && ! $preview ) : ?>
						<div class="afwa-privacy"><?php wc_registration_privacy_policy_text(); ?></div>
					<?php endif; ?>
				</div>
				<?php $code_step( 'register' ); ?>
			</form>
		</div>
		<?php endif; ?>

		<?php if ( $show_password ) : ?>
		<div class="afwa-panel" role="tabpanel" id="<?php echo esc_attr( $uid . '-password' ); ?>" aria-labelledby="<?php echo esc_attr( $uid . '-tab-password' ); ?>" <?php echo 'password' === $first ? '' : 'hidden'; ?>>
			<form class="afwa-flow woocommerce-form woocommerce-form-login login" method="post" <?php echo $preview ? 'onsubmit="return false"' : ''; ?>>
				<p class="afwa-title"><?php esc_html_e( 'Log in with password', 'afojet-authtick' ); ?></p>
				<?php if ( ! $preview ) { do_action( 'woocommerce_login_form_start' ); } // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook. ?>
				<label class="afwa-label" for="<?php echo esc_attr( $uid . '-user' ); ?>"><?php esc_html_e( 'Username or email address', 'afojet-authtick' ); ?></label>
				<input type="text" class="afwa-input woocommerce-Input input-text" name="username" id="<?php echo esc_attr( $uid . '-user' ); ?>" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && ! $preview ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['username'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification ?>" required>
				<label class="afwa-label" for="<?php echo esc_attr( $uid . '-pass' ); ?>"><?php esc_html_e( 'Password', 'afojet-authtick' ); ?></label>
				<input type="password" class="afwa-input woocommerce-Input input-text" name="password" id="<?php echo esc_attr( $uid . '-pass' ); ?>" autocomplete="current-password" required>
				<?php if ( ! $preview ) { do_action( 'woocommerce_login_form' ); } // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook. ?>
				<label class="afwa-check">
					<input name="rememberme" type="checkbox" value="forever"> <span><?php esc_html_e( 'Remember me', 'afojet-authtick' ); ?></span>
				</label>
				<?php if ( ! $preview ) { wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); } ?>
				<button type="submit" class="afwa-btn woocommerce-button woocommerce-form-login__submit" name="login" value="<?php esc_attr_e( 'Log in', 'afojet-authtick' ); ?>"><span><?php esc_html_e( 'Log in', 'afojet-authtick' ); ?></span><?php echo $arrow; // phpcs:ignore ?></button>
				<?php if ( function_exists( 'wp_lostpassword_url' ) ) : ?>
					<a class="afwa-link" href="<?php echo esc_url( function_exists( 'wc_lostpassword_url' ) ? wc_lostpassword_url() : wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'afojet-authtick' ); ?></a>
				<?php endif; ?>
				<?php if ( ! $preview ) { do_action( 'woocommerce_login_form_end' ); } // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce hook. ?>
			</form>
		</div>
		<?php endif; ?>

		<p class="afwa-foot">
			<svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10 1.7 3.3 4.2v5c0 4.3 2.9 8.2 6.7 9.1 3.8-.9 6.7-4.8 6.7-9.1v-5L10 1.7Zm-1 11.6-3-3 1.4-1.4L9 10.5l3.6-3.6L14 8.3l-5 5Z"/></svg>
			<?php echo $has_wa ? esc_html__( 'Secured with WhatsApp verification', 'afojet-authtick' ) : esc_html__( 'Secured with one-time code verification', 'afojet-authtick' ); ?>
		</p>
	</section>
</div>
</div>

<?php if ( 'checkout' === $context ) : ?>
</details>
<?php endif; ?>
