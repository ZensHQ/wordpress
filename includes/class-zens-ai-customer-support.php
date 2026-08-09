<?php
/**
 * Main plugin class.
 *
 * @package Zens_AI_Customer_Support
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers settings and loads the Zens AI browser SDK.
 */
final class Zens_AI_Customer_Support {
	/**
	 * WordPress option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'zens_ai_customer_support_settings';

	/**
	 * Settings group.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'zens_ai_customer_support';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'zens-ai-customer-support';

	/**
	 * Frontend script handle.
	 *
	 * @var string
	 */
	const SCRIPT_HANDLE = 'zens-ai-customer-support-widget';

	/**
	 * Zens AI service origin.
	 *
	 * @var string
	 */
	const SERVICE_ORIGIN = 'https://zens.ai';

	/**
	 * Default settings.
	 *
	 * @var array<string, int|string>
	 */
	const DEFAULT_SETTINGS = array(
		'enabled'             => 0,
		'site_id'             => '',
		'show_widget'         => 1,
		'registration_prompt' => 1,
		'session_recording'   => 0,
		'share_identity'      => 0,
	);

	/**
	 * Registers plugin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_widget' ) );

		add_filter(
			'script_loader_tag',
			array( __CLASS__, 'add_widget_script_attributes' ),
			10,
			3
		);
		add_filter(
			'plugin_action_links_' . plugin_basename( ZENS_AI_CUSTOMER_SUPPORT_FILE ),
			array( __CLASS__, 'add_plugin_action_links' )
		);
	}

	/**
	 * Returns normalized settings.
	 *
	 * @return array<string, int|string>
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_NAME, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::DEFAULT_SETTINGS );
	}

	/**
	 * Registers all settings fields.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'default'           => self::DEFAULT_SETTINGS,
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);

		add_settings_section(
			'zens_ai_connection',
			__( 'Connection', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_connection_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'zens_ai_enabled',
			__( 'Enable Zens AI', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_enabled_field' ),
			self::PAGE_SLUG,
			'zens_ai_connection'
		);

		add_settings_field(
			'zens_ai_site_id',
			__( 'Site ID', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_site_id_field' ),
			self::PAGE_SLUG,
			'zens_ai_connection'
		);

		add_settings_section(
			'zens_ai_experience',
			__( 'Visitor experience', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_experience_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'zens_ai_show_widget',
			__( 'Chat launcher', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_show_widget_field' ),
			self::PAGE_SLUG,
			'zens_ai_experience'
		);

		add_settings_field(
			'zens_ai_registration_prompt',
			__( 'Follow-up email', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_registration_prompt_field' ),
			self::PAGE_SLUG,
			'zens_ai_experience'
		);

		add_settings_field(
			'zens_ai_session_recording',
			__( 'Session recording', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_session_recording_field' ),
			self::PAGE_SLUG,
			'zens_ai_experience'
		);

		add_settings_section(
			'zens_ai_identity',
			__( 'Logged-in visitors', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_identity_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'zens_ai_share_identity',
			__( 'Signed identity', 'zens-ai-customer-support' ),
			array( __CLASS__, 'render_share_identity_field' ),
			self::PAGE_SLUG,
			'zens_ai_identity'
		);
	}

	/**
	 * Sanitizes settings before storage.
	 *
	 * @param mixed $input Submitted setting.
	 * @return array<string, int|string>
	 */
	public static function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$previous = self::get_settings();
		$output   = self::DEFAULT_SETTINGS;

		$output['enabled']             = empty( $input['enabled'] ) ? 0 : 1;
		$output['show_widget']         = empty( $input['show_widget'] ) ? 0 : 1;
		$output['registration_prompt'] = empty( $input['registration_prompt'] ) ? 0 : 1;
		$output['session_recording']   = empty( $input['session_recording'] ) ? 0 : 1;
		$output['share_identity']      = empty( $input['share_identity'] ) ? 0 : 1;

		$site_id = isset( $input['site_id'] )
			? sanitize_text_field( $input['site_id'] )
			: '';
		$site_id = trim( $site_id );

		if ( '' !== $site_id && ! preg_match( '/^[A-Za-z0-9_-]{3,160}$/', $site_id ) ) {
			add_settings_error(
				self::OPTION_NAME,
				'zens_ai_invalid_site_id',
				__( 'The Site ID may only contain letters, numbers, underscores, and hyphens.', 'zens-ai-customer-support' )
			);
			$site_id = (string) $previous['site_id'];
		}

		$output['site_id'] = $site_id;

		if ( 1 === $output['enabled'] && '' === $output['site_id'] ) {
			$output['enabled'] = 0;
			add_settings_error(
				self::OPTION_NAME,
				'zens_ai_missing_site_id',
				__( 'Add a Site ID before enabling Zens AI.', 'zens-ai-customer-support' )
			);
		}

		if ( 1 === $output['share_identity'] && ! self::has_signing_secret() ) {
			add_settings_error(
				self::OPTION_NAME,
				'zens_ai_missing_signing_secret',
				__( 'Signed identity is selected, but ZENS_AI_SIGNING_SECRET is not configured. Anonymous support will continue to work.', 'zens-ai-customer-support' ),
				'warning'
			);
		}

		return $output;
	}

	/**
	 * Adds the settings page under Settings.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'Zens AI Customer Support', 'zens-ai-customer-support' ),
			__( 'Zens AI', 'zens-ai-customer-support' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Loads the settings page stylesheet only where needed.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue_admin_assets( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'zens-ai-customer-support-admin',
			ZENS_AI_CUSTOMER_SUPPORT_URL . 'assets/admin.css',
			array(),
			ZENS_AI_CUSTOMER_SUPPORT_VERSION
		);
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings  = self::get_settings();
		$is_active = 1 === (int) $settings['enabled'] && '' !== $settings['site_id'];
		?>
		<div class="wrap zens-ai-settings">
			<header class="zens-ai-settings__header">
				<div>
					<p class="zens-ai-settings__eyebrow">
						<?php esc_html_e( 'Customer support for WordPress', 'zens-ai-customer-support' ); ?>
					</p>
					<h1><?php esc_html_e( 'Zens AI', 'zens-ai-customer-support' ); ?></h1>
					<p class="zens-ai-settings__lede">
						<?php esc_html_e( 'Connect your site to a support workspace without pasting code into your theme.', 'zens-ai-customer-support' ); ?>
					</p>
				</div>
				<p class="zens-ai-settings__status <?php echo $is_active ? 'is-active' : ''; ?>">
					<span aria-hidden="true"></span>
					<?php
					echo esc_html(
						$is_active
							? __( 'Widget active', 'zens-ai-customer-support' )
							: __( 'Widget inactive', 'zens-ai-customer-support' )
					);
					?>
				</p>
			</header>

			<?php settings_errors( self::OPTION_NAME ); ?>

			<div class="zens-ai-settings__layout">
				<form
					class="zens-ai-settings__form"
					action="options.php"
					method="post"
				>
					<?php
					settings_fields( self::SETTINGS_GROUP );
					do_settings_sections( self::PAGE_SLUG );
					submit_button( __( 'Save settings', 'zens-ai-customer-support' ) );
					?>
				</form>

				<aside class="zens-ai-settings__aside" aria-label="<?php esc_attr_e( 'Setup help', 'zens-ai-customer-support' ); ?>">
					<h2><?php esc_html_e( 'Before you connect', 'zens-ai-customer-support' ); ?></h2>
					<ol>
						<li>
							<a href="https://zens.ai/settings/sites" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Create a site in Zens AI', 'zens-ai-customer-support' ); ?>
							</a>
						</li>
						<li><?php esc_html_e( 'Add this WordPress domain to the allowed origins.', 'zens-ai-customer-support' ); ?></li>
						<li><?php esc_html_e( 'Copy the Site ID and enable the connection here.', 'zens-ai-customer-support' ); ?></li>
					</ol>

					<div class="zens-ai-settings__secret">
						<p class="zens-ai-settings__label">
							<?php esc_html_e( 'Signing secret', 'zens-ai-customer-support' ); ?>
						</p>
						<p>
							<?php
							echo esc_html(
								self::has_signing_secret()
									? __( 'Configured securely in wp-config.php.', 'zens-ai-customer-support' )
									: __( 'Not configured. Required only for signed identity.', 'zens-ai-customer-support' )
							);
							?>
						</p>
					</div>

					<p class="zens-ai-settings__links">
						<a href="https://zens.ai/docs/getting-started/customer-integration" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Integration guide', 'zens-ai-customer-support' ); ?>
						</a>
						<span aria-hidden="true">·</span>
						<a href="https://zens.ai/privacy" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Privacy', 'zens-ai-customer-support' ); ?>
						</a>
					</p>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Explains the external service boundary.
	 *
	 * @return void
	 */
	public static function render_connection_section() {
		?>
		<p>
			<?php
			esc_html_e(
				'Nothing is sent to Zens AI until you add a Site ID and enable the connection.',
				'zens-ai-customer-support'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Explains visitor-facing settings.
	 *
	 * @return void
	 */
	public static function render_experience_section() {
		?>
		<p>
			<?php
			esc_html_e(
				'Choose what visitors see and which optional support signals may be collected.',
				'zens-ai-customer-support'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Explains signed identity.
	 *
	 * @return void
	 */
	public static function render_identity_section() {
		?>
		<p>
			<?php
			esc_html_e(
				'Optionally connect logged-in WordPress users to their support conversations with a server-signed profile.',
				'zens-ai-customer-support'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Renders the main enable switch.
	 *
	 * @return void
	 */
	public static function render_enabled_field() {
		$settings = self::get_settings();
		?>
		<label for="zens-ai-enabled">
			<input
				id="zens-ai-enabled"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enabled]"
				type="checkbox"
				value="1"
				<?php checked( 1, (int) $settings['enabled'] ); ?>
			/>
			<?php esc_html_e( 'Load the Zens AI service on public pages', 'zens-ai-customer-support' ); ?>
		</label>
		<p class="description">
			<?php
			esc_html_e(
				'When enabled, page context, anonymous device and session identifiers, and chat activity are sent to zens.ai to provide support.',
				'zens-ai-customer-support'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Renders the Site ID field.
	 *
	 * @return void
	 */
	public static function render_site_id_field() {
		$settings = self::get_settings();
		?>
		<input
			id="zens-ai-site-id"
			class="regular-text code"
			name="<?php echo esc_attr( self::OPTION_NAME ); ?>[site_id]"
			type="text"
			value="<?php echo esc_attr( (string) $settings['site_id'] ); ?>"
			placeholder="site_xxxxxxxxxxxxxxxxxx"
			pattern="[A-Za-z0-9_-]{3,160}"
			maxlength="160"
			autocomplete="off"
			spellcheck="false"
		/>
		<p class="description">
			<?php esc_html_e( 'The public Site ID from Zens AI Settings → Sites. This value is not a secret.', 'zens-ai-customer-support' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the chat launcher field.
	 *
	 * @return void
	 */
	public static function render_show_widget_field() {
		$settings = self::get_settings();
		?>
		<label for="zens-ai-show-widget">
			<input
				id="zens-ai-show-widget"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[show_widget]"
				type="checkbox"
				value="1"
				<?php checked( 1, (int) $settings['show_widget'] ); ?>
			/>
			<?php esc_html_e( 'Show the floating support button', 'zens-ai-customer-support' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Disable this only if your theme opens Zens AI through a custom button.', 'zens-ai-customer-support' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the registration prompt field.
	 *
	 * @return void
	 */
	public static function render_registration_prompt_field() {
		$settings = self::get_settings();
		?>
		<label for="zens-ai-registration-prompt">
			<input
				id="zens-ai-registration-prompt"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[registration_prompt]"
				type="checkbox"
				value="1"
				<?php checked( 1, (int) $settings['registration_prompt'] ); ?>
			/>
			<?php esc_html_e( 'Let anonymous visitors leave an email after sending a message', 'zens-ai-customer-support' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'The visitor chooses whether to provide an email for follow-up.', 'zens-ai-customer-support' ); ?>
		</p>
		<?php
	}

	/**
	 * Renders the session recording opt-in field.
	 *
	 * @return void
	 */
	public static function render_session_recording_field() {
		$settings = self::get_settings();
		?>
		<label for="zens-ai-session-recording">
			<input
				id="zens-ai-session-recording"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[session_recording]"
				type="checkbox"
				value="1"
				<?php checked( 1, (int) $settings['session_recording'] ); ?>
			/>
			<?php esc_html_e( 'Allow session recording when it is enabled for this Zens AI site', 'zens-ai-customer-support' ); ?>
		</label>
		<p class="description">
			<?php
			esc_html_e(
				'Off by default. Review your consent flow and privacy policy before enabling recordings.',
				'zens-ai-customer-support'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Renders the identity opt-in field.
	 *
	 * @return void
	 */
	public static function render_share_identity_field() {
		$settings = self::get_settings();
		?>
		<label for="zens-ai-share-identity">
			<input
				id="zens-ai-share-identity"
				name="<?php echo esc_attr( self::OPTION_NAME ); ?>[share_identity]"
				type="checkbox"
				value="1"
				<?php checked( 1, (int) $settings['share_identity'] ); ?>
			/>
			<?php esc_html_e( 'Share the logged-in user ID, display name, email, and registration date', 'zens-ai-customer-support' ); ?>
		</label>
		<p class="description">
			<?php esc_html_e( 'Profiles are sent only when the signature can be created on the server.', 'zens-ai-customer-support' ); ?>
		</p>
		<?php if ( ! self::has_signing_secret() ) : ?>
			<div class="zens-ai-settings__code-help">
				<p>
					<?php esc_html_e( 'Add the one-time signing secret above the “stop editing” line in wp-config.php:', 'zens-ai-customer-support' ); ?>
				</p>
				<code>define( 'ZENS_AI_SIGNING_SECRET', 'cc_secret_xxxxxxxxxx' );</code>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * Enqueues the public Zens AI SDK and optional identity bootstrap.
	 *
	 * @return void
	 */
	public static function enqueue_widget() {
		$settings = self::get_settings();
		$enabled  = 1 === (int) $settings['enabled'] && '' !== $settings['site_id'];

		/**
		 * Filters whether the Zens AI widget should load on the current request.
		 *
		 * @param bool                         $enabled  Current loading decision.
		 * @param array<string, int|string>    $settings Plugin settings.
		 */
		$enabled = (bool) apply_filters(
			'zens_ai_customer_support_should_load',
			$enabled,
			$settings
		);

		if ( ! $enabled ) {
			return;
		}

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			self::SERVICE_ORIGIN . '/sdk.js',
			array(),
			ZENS_AI_CUSTOMER_SUPPORT_VERSION,
			array(
				'strategy'  => 'async',
				'in_footer' => true,
			)
		);

		self::add_identity_bootstrap( $settings );
	}

	/**
	 * Adds configuration attributes to the SDK script element.
	 *
	 * @param string $tag    Script tag HTML.
	 * @param string $handle Registered script handle.
	 * @param string $src    Script source URL.
	 * @return string
	 */
	public static function add_widget_script_attributes( $tag, $handle, $src ) {
		if ( self::SCRIPT_HANDLE !== $handle ) {
			return $tag;
		}

		$settings  = self::get_settings();
		$processor = new WP_HTML_Tag_Processor( $tag );

		if ( ! $processor->next_tag( 'script' ) ) {
			return $tag;
		}

		$processor->set_attribute( 'data-site-id', (string) $settings['site_id'] );
		$processor->set_attribute( 'data-api-base', self::SERVICE_ORIGIN );
		$processor->set_attribute(
			'data-widget',
			1 === (int) $settings['show_widget'] ? 'true' : 'false'
		);
		$processor->set_attribute(
			'data-registration-prompt',
			1 === (int) $settings['registration_prompt'] ? 'true' : 'false'
		);
		$processor->set_attribute(
			'data-session-recording',
			1 === (int) $settings['session_recording'] ? 'true' : 'false'
		);
		$processor->set_attribute( 'data-login-url', wp_login_url() );
		$processor->set_attribute(
			'data-register-url',
			get_option( 'users_can_register' ) ? wp_registration_url() : wp_login_url()
		);

		return $processor->get_updated_html();
	}

	/**
	 * Adds a queued identify call before the async SDK.
	 *
	 * @param array<string, int|string> $settings Plugin settings.
	 * @return void
	 */
	private static function add_identity_bootstrap( $settings ) {
		if (
			1 !== (int) $settings['share_identity'] ||
			! self::has_signing_secret() ||
			! is_user_logged_in()
		) {
			return;
		}

		$user = wp_get_current_user();

		if ( ! $user->exists() ) {
			return;
		}

		$profile = array(
			'externalUserId' => sprintf(
				'wordpress:%d:%d',
				get_current_blog_id(),
				(int) $user->ID
			),
			'email'          => (string) $user->user_email,
			'name'           => (string) $user->display_name,
			'registeredAt'   => mysql2date( 'c', $user->user_registered, false ),
		);

		/**
		 * Filters the WordPress profile before it is signed and sent to Zens AI.
		 *
		 * Keep externalUserId stable. The final value is signed after this filter.
		 *
		 * @param array<string, string> $profile Zens AI identity profile.
		 * @param WP_User               $user    Current WordPress user.
		 */
		$profile = apply_filters(
			'zens_ai_customer_support_identity_profile',
			$profile,
			$user
		);

		if (
			! is_array( $profile ) ||
			empty( $profile['externalUserId'] ) ||
			! is_scalar( $profile['externalUserId'] )
		) {
			return;
		}

		$external_user_id          = (string) $profile['externalUserId'];
		$profile['externalUserId'] = $external_user_id;
		$profile['signedUserHash'] = hash_hmac(
			'sha256',
			$external_user_id,
			(string) ZENS_AI_SIGNING_SECRET
		);

		$profile_json = wp_json_encode(
			$profile,
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);

		if ( false === $profile_json ) {
			return;
		}

		$bootstrap = '(function(profile){'
			. 'var chat=window.SupportChat;'
			. 'if(chat&&typeof chat.identify==="function"){chat.identify(profile);return;}'
			. 'chat=Array.isArray(chat)?chat:[];'
			. 'chat.push(["identify",profile]);'
			. 'window.SupportChat=chat;'
			. '})(' . $profile_json . ');';

		wp_add_inline_script( self::SCRIPT_HANDLE, $bootstrap, 'before' );
	}

	/**
	 * Checks whether a server-only signing secret is available.
	 *
	 * @return bool
	 */
	private static function has_signing_secret() {
		return defined( 'ZENS_AI_SIGNING_SECRET' )
			&& is_string( ZENS_AI_SIGNING_SECRET )
			&& '' !== trim( ZENS_AI_SIGNING_SECRET );
	}

	/**
	 * Adds privacy policy guidance for site administrators.
	 *
	 * @return void
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$policy = wp_kses_post(
			'<p class="privacy-policy-tutorial">'
			. __(
				'This suggested text describes Zens AI Customer Support. Adjust it to match the options you enable and your legal requirements.',
				'zens-ai-customer-support'
			)
			. '</p>'
			. '<h2>' . __( 'Customer support chat', 'zens-ai-customer-support' ) . '</h2>'
			. '<p>'
			. __(
				'When customer support chat is enabled, this site uses Zens AI, an external customer support service. Page URLs and titles, referrers, browser language, anonymous visitor and session identifiers, chat messages, attachments, and an email address a visitor chooses to provide may be sent to Zens AI. If signed identity is enabled, the logged-in user ID, display name, email address, and registration date are also sent. If session recording is enabled, interactions and visible page content may be recorded for support purposes.',
				'zens-ai-customer-support'
			)
			. '</p>'
			. '<p>'
			. sprintf(
				/* translators: 1: Zens AI privacy policy URL, 2: Zens AI terms URL. */
				__(
					'Zens AI processes this data to provide customer support. See the <a href="%1$s">Zens AI Privacy Policy</a> and <a href="%2$s">Terms of Service</a>.',
					'zens-ai-customer-support'
				),
				'https://zens.ai/privacy',
				'https://zens.ai/terms'
			)
			. '</p>'
		);

		wp_add_privacy_policy_content(
			__( 'Zens AI Customer Support', 'zens-ai-customer-support' ),
			$policy
		);
	}

	/**
	 * Adds a settings shortcut on the Plugins screen.
	 *
	 * @param array<int, string> $links Existing action links.
	 * @return array<int, string>
	 */
	public static function add_plugin_action_links( $links ) {
		$url = add_query_arg(
			'page',
			self::PAGE_SLUG,
			admin_url( 'options-general.php' )
		);

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">'
			. esc_html__( 'Settings', 'zens-ai-customer-support' )
			. '</a>'
		);

		return $links;
	}
}
