<?php
/**
 * Plugin main class
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Class
 */
class Plugin {

	/**
	 * Plugin instance
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Get plugin instance
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialize the plugin
	 *
	 * @return void
	 */
	private function init() {
		register_activation_hook( SLBP_PLUGIN_FILE, [ $this, 'plugin_activation' ] );
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'woocommerce_single_product_summary', [ $this, 'display_banks_on_product_page' ], 25 );
	}

	/**
	 * Plugin activation hook
	 *
	 * @return void
	 */
	public function plugin_activation() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			deactivate_plugins( plugin_basename( SLBP_PLUGIN_FILE ) );
			wp_die(
				esc_html__(
					'SL Bank Pricing for WooCommerce plugin requires WooCommerce to be installed and activated. Please install and activate WooCommerce first',
					'sl-bank-pricing-for-woocommerce'
				)
			);
		}

		$default_options = [
			'enabled_banks'              => [],
			'default_installment_plans'  => '',
		];

		add_option( 'slbp_plugin_options', $default_options );
	}

	/**
	 * Add admin menu
	 *
	 * @return void
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			esc_html__( 'SL Bank Pricing for WooCommerce', 'sl-bank-pricing-for-woocommerce' ),
			esc_html__( 'SL Bank Pricing for WooCommerce', 'sl-bank-pricing-for-woocommerce' ),
			'manage_options',
			'sl-bank-pricing',
			[ $this, 'settings_page' ]
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Hook name.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'woocommerce_page_sl-bank-pricing' !== $hook ) {
			return;
		}

		$admin_css = plugin_dir_path( SLBP_PLUGIN_FILE ) . 'assets/css/admin.css';
		$admin_css_version = file_exists( $admin_css ) ? filemtime( $admin_css ) : '1.0.0';

		wp_enqueue_style(
			'slbp_admin_bootstrap',
			plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/css/bootstrap.min.css',
			[],
			'5.0.2'
		);

		wp_enqueue_style(
			'slbp_admin',
			plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/css/admin.css',
			[ 'slbp_admin_bootstrap' ],
			$admin_css_version
		);

		wp_enqueue_script(
			'slbp_admin_bootstrap_bundle',
			plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/js/bootstrap.bundle.min.js',
			[ 'jquery' ],
			'5.0.2',
			true
		);
	}

	/**
	 * Enqueue frontend assets
	 *
	 * @return void
	 */
	public function enqueue_frontend_assets() {
		$style_css = plugin_dir_path( SLBP_PLUGIN_FILE ) . 'assets/css/style.css';
		$style_version = file_exists( $style_css ) ? filemtime( $style_css ) : '1.0.0';

		wp_enqueue_style(
			'slbp',
			plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/css/style.css',
			[],
			$style_version
		);
	}

	/**
	 * Settings page callback
	 *
	 * @return void
	 */
	public function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'sl-bank-pricing-for-woocommerce' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SL Bank Pricing for WooCommerce Settings', 'sl-bank-pricing-for-woocommerce' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'slbp_settings_group' );
				do_settings_sections( 'sl-bank-pricing' );
				wp_nonce_field( 'slbp_settings_nonce', 'slbp_settings_nonce_field' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register settings
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'slbp_settings_group',
			'slbp_enable_special_pricing',
			[
				'sanitize_callback' => 'rest_sanitize_boolean',
			]
		);

		register_setting(
			'slbp_settings_group',
			'slbp_selected_banks',
			[
				'sanitize_callback' => [ $this, 'sanitize_selected_banks' ],
			]
		);

		register_setting(
			'slbp_settings_group',
			'slbp_payment_options',
			[
				'sanitize_callback' => [ $this, 'sanitize_payment_options' ],
			]
		);

		register_setting(
			'slbp_settings_group',
			'slbp_show_instant_prices',
			[
				'sanitize_callback' => 'sanitize_text_field',
			]
		);

		register_setting(
			'slbp_settings_group',
			'slbp_front_end_message',
			[
				'sanitize_callback' => [ $this, 'sanitize_frontend_message' ],
			]
		);

		add_settings_section(
			'slbp_general_settings',
			__( 'General Settings', 'sl-bank-pricing-for-woocommerce' ),
			null,
			'sl-bank-pricing'
		);

		add_settings_field(
			'slbp_enable_special_pricing',
			__( 'Show pricing for all products?', 'sl-bank-pricing-for-woocommerce' ),
			[ $this, 'field_enable_special_pricing' ],
			'sl-bank-pricing',
			'slbp_general_settings'
		);

		add_settings_field(
			'slbp_selected_banks',
			__( 'Select banks for installment plans', 'sl-bank-pricing-for-woocommerce' ),
			[ $this, 'field_selected_banks' ],
			'sl-bank-pricing',
			'slbp_general_settings'
		);

		add_settings_field(
			'slbp_show_instant_prices',
			__( 'Show instant pricing for all products?', 'sl-bank-pricing-for-woocommerce' ),
			[ $this, 'field_show_instant_prices' ],
			'sl-bank-pricing',
			'slbp_general_settings'
		);

		add_settings_field(
			'slbp_front_end_message',
			__( 'Show a message to your customers about these prices', 'sl-bank-pricing-for-woocommerce' ),
			[ $this, 'field_front_end_message' ],
			'sl-bank-pricing',
			'slbp_general_settings'
		);

		add_settings_field(
			'slbp_payment_options',
			__( 'Configure installment plans and discounts for each bank', 'sl-bank-pricing-for-woocommerce' ),
			[ $this, 'field_payment_options' ],
			'sl-bank-pricing',
			'slbp_general_settings'
		);
	}

	/**
	 * Sanitize selected banks
	 *
	 * @param mixed $input Input value.
	 * @return array
	 */
	public function sanitize_selected_banks( $input ) {
		return is_array( $input ) ? array_map( 'sanitize_text_field', $input ) : [];
	}

	/**
	 * Sanitize payment options
	 *
	 * @param mixed $input Input value.
	 * @return array
	 */
	public function sanitize_payment_options( $input ) {
		if ( ! is_array( $input ) ) {
			return [];
		}

		$valid_banks = array_flip( $this->get_banks_list() );

		foreach ( $input as $key => $values ) {
			if ( ! isset( $valid_banks[ $key ] ) ) {
				unset( $input[ $key ] );
				continue;
			}

			if ( isset( $values['installment'] ) && is_array( $values['installment'] ) ) {
				foreach ( $values['installment'] as $duration => $details ) {
					$surcharge = isset( $details['surcharge'] ) ? floatval( $details['surcharge'] ) : 0;
					$surcharge = min( max( $surcharge, 0 ), 100 );
					$enabled    = isset( $details['enabled'] ) ? filter_var( $details['enabled'], FILTER_VALIDATE_BOOLEAN ) : false;

					$input[ $key ]['installment'][ (int) $duration ] = [
						'surcharge' => $surcharge,
						'enabled'   => (bool) $enabled,
					];
				}
			} else {
				$input[ $key ]['installment'] = [];
			}

			$instant = isset( $values['instant'] ) ? floatval( $values['instant'] ) : 0;
			$instant = min( max( $instant, 0 ), 100 );
			$input[ $key ]['instant'] = $instant;
		}

		return $input;
	}

	/**
	 * Sanitize frontend message
	 *
	 * @param mixed $input Input value.
	 * @return string
	 */
	public function sanitize_frontend_message( $input ) {
		return wp_kses_post( $input );
	}

	/**
	 * Field: Enable special pricing
	 *
	 * @return void
	 */
	public function field_enable_special_pricing() {
		$value   = get_option( 'slbp_enable_special_pricing' );
		$checked = $value ? 'checked' : '';
		?>
		<div class="container">
			<div class="row">
				<div class="col">
					<input type="checkbox" value="1" id="slbp_enable_special_pricing" name="slbp_enable_special_pricing" <?php echo esc_attr( $checked ); ?> />
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Field: Show instant prices
	 *
	 * @return void
	 */
	public function field_show_instant_prices() {
		$value   = get_option( 'slbp_show_instant_prices' );
		$checked = $value ? 'checked' : '';
		?>
		<div class="container">
			<div class="row">
				<div class="col">
					<input type="checkbox" value="1" id="slbp_show_instant_prices" name="slbp_show_instant_prices" <?php echo esc_attr( $checked ); ?> />
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Field: Selected banks
	 *
	 * @return void
	 */
	public function field_selected_banks() {
		$banks          = $this->get_banks_list();
		$selected_banks = get_option( 'slbp_selected_banks', [] );
		?>
		<div class="container">
			<div class="row">
				<?php
				foreach ( $banks as $bank ) {
					$checked = in_array( $bank, $selected_banks, true ) ? 'checked' : '';
					?>
					<div class="col-12">
						<label>
							<input type="checkbox" name="slbp_selected_banks[]" value="<?php echo esc_attr( $bank ); ?>" <?php echo esc_attr( $checked ); ?> />
							<?php echo esc_html( $bank ); ?>
						</label>
						<br>
					</div>
					<?php
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Field: Frontend message
	 *
	 * @return void
	 */
	public function field_front_end_message() {
		$default_message = esc_textarea(
			__( 'Please contact us before placing an order if you want to use the special prices listed here.', 'sl-bank-pricing-for-woocommerce' )
		);
		$message         = get_option( 'slbp_front_end_message', $default_message );
		?>
		<div class="container">
			<div class="row">
				<div class="col">
					<label for="slbp_front_end_message" class="form-label">
						<?php esc_html_e( 'Enter your message here.', 'sl-bank-pricing-for-woocommerce' ); ?>
						<i><small><?php esc_html_e( 'You can use HTML if you require', 'sl-bank-pricing-for-woocommerce' ); ?></small></i>
					</label>
					<textarea class="form-control" id="slbp_front_end_message" name="slbp_front_end_message" rows="3"><?php echo esc_textarea( $message ); ?></textarea>
					<div id="slbp_front_end_message_help" class="form-text">
						<?php esc_html_e( 'An example would be: Please contact us on 077123456 before placing your order if you want to use the special prices mentioned', 'sl-bank-pricing-for-woocommerce' ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Field: Payment options
	 *
	 * @return void
	 */
	public function field_payment_options() {
		$payment_options       = get_option( 'slbp_payment_options', [] );
		$selected_banks        = get_option( 'slbp_selected_banks', [] );
		$installment_durations = [ 6, 12, 24, 36 ];
		?>
		<div class="container">
			<div class="row">
				<?php
				if ( ! $selected_banks ) {
					echo '<p>' . esc_html__( 'No banks selected. Please select banks in the above section.', 'sl-bank-pricing-for-woocommerce' ) . '</p>';
					return;
				}

				foreach ( $selected_banks as $bank ) {
					$disabled   = '';
					$installment = isset( $payment_options[ $bank ]['installment'] ) ? $payment_options[ $bank ]['installment'] : [];
					$instant    = isset( $payment_options[ $bank ]['instant'] ) ? $payment_options[ $bank ]['instant'] : 0;
					?>
					<div class="col-12 col-md-4">
						<div class="slbp_bank_settings" name="<?php echo esc_attr( $bank ); ?>">
							<div class="card" <?php echo esc_attr( $disabled ); ?>>
								<div class="card-body">
									<div class="slbp-bank-image-holder">
										<img src="<?php echo esc_url( plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/images/' . str_replace( ' ', '_', esc_attr( $bank ) ) . '.jpg' ); ?>" class="card-img-top slbp-bank-image" alt="<?php echo esc_attr( $bank ); ?>">
									</div>
									<p class="card-text mt-4">
										<?php
										echo sprintf(
											/* translators: %s: Bank name */
											esc_html__( 'Offer installments for %s customers', 'sl-bank-pricing-for-woocommerce' ),
											'<b>' . esc_html( $bank ) . '</b>'
										);
										?>
									</p>
									<hr />
									<div class="row mt-3">
										<?php
										foreach ( $installment_durations as $month ) {
											$month_enabled = isset( $installment[ $month ]['enabled'] ) && $installment[ $month ]['enabled'] ? 'checked' : '';
											$month_value   = isset( $installment[ $month ]['surcharge'] ) ? esc_attr( $installment[ $month ]['surcharge'] ) : '';
											?>
											<div class="col-12">
												<div class="row">
													<div class="col-2">
														<input type="checkbox" name="slbp_payment_options[<?php echo esc_attr( $bank ); ?>][installment][<?php echo esc_attr( $month ); ?>][enabled]" <?php echo esc_attr( $month_enabled ); ?> />
													</div>
													<div class="col-10">
															<label><small><?php /* translators: %d: Number of months */ echo esc_html( sprintf( __( 'Surcharge %d months installment plans', 'sl-bank-pricing-for-woocommerce' ), $month ) ); ?></small></label>
													</div>
												</div>
												<div class="input-group mb-3 input-group-sm">
																	<input type="number" step="1" class="form-control" placeholder="<?php esc_attr_e( 'Installment', 'sl-bank-pricing-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Installment Duration', 'sl-bank-pricing-for-woocommerce' ); ?>" aria-describedby="installment-duration" name="slbp_payment_options[<?php echo esc_attr( $bank ); ?>][installment][<?php echo esc_attr( $month ); ?>][surcharge]" value="<?php echo esc_attr( $month_value ); ?>" <?php echo esc_attr( $month_enabled ) ? '' : 'disabled'; ?> min="0">
													<span class="input-group-text" id="slbp_percentage">%</span>
												</div>
											</div>
											<?php
										}
										?>
									</div>
									<p class="card-text mt-4">
										<?php
										echo sprintf(
											/* translators: %1$s: Bank name, %2$s: HTML break tag */
											esc_html__( 'Offer a special discount for %1$s customers when they pay instantly. %2$s Set the field to zero (0) if you don\'t want to show a special price for this bank.', 'sl-bank-pricing-for-woocommerce' ),
											'<b>' . esc_html( $bank ) . '</b>',
											'<br> <small><i>'
										);
										?>
										</i></small></p>
									<hr />
									<div class="row mt-1">
										<div class="col-12">
											<label><small><?php esc_html_e( 'Instant Payment Discount', 'sl-bank-pricing-for-woocommerce' ); ?></small></label>
											<div class="input-group mb-3 input-group-sm">
												<input type="number" step="0.1" class="form-control" placeholder="<?php esc_attr_e( 'Instant', 'sl-bank-pricing-for-woocommerce' ); ?>" aria-label="<?php esc_attr_e( 'Instant Payment Discount', 'sl-bank-pricing-for-woocommerce' ); ?>" aria-describedby="instant-payment-discount" name="slbp_payment_options[<?php echo esc_attr( $bank ); ?>][instant]" value="<?php echo esc_attr( $instant ); ?>" max="100" min="0">
												<span class="input-group-text" id="slbp_percentage">%</span>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
					<?php
				}
				?>
			</div>
			<p class="mt-5"><small><?php esc_html_e( 'Disclosure: The logos of the banks featured in this plugin are trademarks of their respective owners and are used solely for illustrative purposes within the plugin to represent available payment options.', 'sl-bank-pricing-for-woocommerce' ); ?></small></p>
		</div>
		<?php
	}

	/**
	 * Display banks on product page
	 *
	 * @return void
	 */
	public function display_banks_on_product_page() {
		global $product;

		if ( ! $product ) {
			return;
		}

		$banks               = get_option( 'slbp_payment_options', [] );
		$enabled             = get_option( 'slbp_enable_special_pricing' );
		$show_instant_prices = (bool) get_option( 'slbp_show_instant_prices' );

		if ( ! $enabled ) {
			return;
		}

		if ( empty( $banks ) ) {
			return;
		}

		$product_price = (float) $product->get_price();

		?>
		<div class="slbp-container slbp_mt_10">
			<div class="slbp-row">
				<h4 class="slbp-main-title"><?php esc_html_e( 'Bank-Specific Pricing Options', 'sl-bank-pricing-for-woocommerce' ); ?></h4>
				<?php
				$front_end_message = get_option( 'slbp_front_end_message', '' );

				if ( ! empty( $front_end_message ) ) {
				/* translators: %s: Custom front-end message */
					$this->display_instant_pricing( $banks, $product_price );
				}
				?>
			</div>

			<div class="slbp-row">
				<h5 class="slbp-bank-installment-title"><?php esc_html_e( 'Bank Specific Installment Rates', 'sl-bank-pricing-for-woocommerce' ); ?></h5>
				<?php $this->display_installment_pricing( $banks, $product_price ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Display instant pricing
	 *
	 * @param array $banks Banks configuration.
	 * @param float $product_price Product price.
	 * @return void
	 */
	private function display_instant_pricing( $banks, $product_price ) {
		if ( ! is_array( $banks ) || empty( $banks ) ) {
			return;
		}

		foreach ( $banks as $bank => $bank_prices ) {
			if ( ! is_array( $bank_prices ) ) {
				continue;
			}

			if ( ! isset( $bank_prices['instant'] ) || 0 === $bank_prices['instant'] ) {
				continue;
			}

			$discount_percentage = (float) $bank_prices['instant'];
			
			if ( $product_price <= 0 ) {
				continue;
			}

			$discounted_price = $product_price - ( $product_price * ( $discount_percentage / 100 ) );
			$image_path = plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/images/' . str_replace( ' ', '_', esc_attr( $bank ) ) . '.jpg';
			?>
			<div class="slbp-col-sm-12 slbp-col-md-12 slbp-col-lg-5">
				<div class="slbp-bank-plan slbp-bank-instant-price">
					<div class="slbp-bank-discount-wrapper">
						<p class="slbp-bank-discount-percentage"><?php echo esc_html( number_format( $discount_percentage, 1 ) . '% off' ); ?></p>
					</div>
					<div class="slbp-bank-image-holder">
						<img src="<?php echo esc_url( $image_path ); ?>" class="slbp-bank-image" alt="<?php echo esc_attr( sprintf( '%1$s%% off for %2$s customers.', number_format( $discount_percentage, 1 ), $bank ) ); ?>">
					</div>
					<p><b><?php echo wp_kses_post( wc_price( $discounted_price ) ); ?></b></p>
				</div>
			</div>
			<?php
		}
	}

	/**
	 * Display installment pricing
	 *
	 * @param array $banks Banks configuration.
	 * @param float $product_price Product price.
	 * @return void
	 */
	private function display_installment_pricing( $banks, $product_price ) {
		if ( ! is_array( $banks ) || empty( $banks ) ) {
			return;
		}

		if ( $product_price <= 0 ) {
			return;
		}

		foreach ( $banks as $bank => $bank_prices ) {
			if ( ! is_array( $bank_prices ) ) {
				continue;
			}

			if ( ! isset( $bank_prices['installment'] ) || ! is_array( $bank_prices['installment'] ) ) {
				continue;
			}

			$enabled_installments = array_filter(
				$bank_prices['installment'],
				function ( $details ) {
					return isset( $details['enabled'] ) && $details['enabled'];
				}
			);

			if ( empty( $enabled_installments ) ) {
				continue;
			}

			try {
				$highest_duration     = (int) max( array_keys( $enabled_installments ) );
				
				if ( ! isset( $enabled_installments[ $highest_duration ] ) ) {
					continue;
				}

				$highest_installment  = $enabled_installments[ $highest_duration ];

				if ( ! is_array( $highest_installment ) ) {
					continue;
				}

				$surcharge_percentage = isset( $highest_installment['surcharge'] ) ? (float) $highest_installment['surcharge'] : 0;
				$total_price          = $product_price + ( $product_price * ( $surcharge_percentage / 100 ) );
				$monthly_price        = $highest_duration > 0 ? $total_price / $highest_duration : $total_price;
				$image_path           = plugin_dir_url( SLBP_PLUGIN_FILE ) . 'assets/images/' . str_replace( ' ', '_', esc_attr( $bank ) ) . '.jpg';
				?>
				<div class="slbp-col-sm-12 slbp-col-md-5">
					<div class="slbp-bank-plan slbp-bank-installment-price">
						<div class="slbp-bank-image-holder">
							<img src="<?php echo esc_url( $image_path ); ?>" class="card-img-top slbp-bank-image" alt="<?php echo esc_attr( $bank ); ?>">
						</div>
						<p>
							<b><?php echo wp_kses_post( wc_price( $monthly_price ) ); ?></b>
							<br />
							<span class="slbp-bank-installment-month">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %d: Number of months */
										_n( 'per month for %d month', 'per month for %d months', $highest_duration, 'sl-bank-pricing-for-woocommerce' ),
										$highest_duration
									)
								);
								?>
							</span>
						</p>
					</div>
				</div>
				<?php
			} catch ( Exception $e ) {
				continue;
			}
		}
	}

	/**
	 * Get banks list
	 *
	 * @return array
	 */
	private function get_banks_list() {
		return [
			'Nations Trust Bank',
			'Commercial Bank',
			'Hatton National Bank',
			'Sampath Bank',
			'Seylan Bank',
			'Bank of Ceylon',
		];
	}
}
