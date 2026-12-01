<?php
/**
 * Renders the "notify me" box on out-of-stock products and handles the AJAX request.
 *
 * @package StockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SN_Form {

	const NONCE = 'sn_subscribe';

	public function __construct() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'render' ), 31 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_sn_subscribe', array( $this, 'handle' ) );
		add_action( 'wp_ajax_nopriv_sn_subscribe', array( $this, 'handle' ) );
	}

	public function assets() {
		if ( ! is_product() ) {
			return;
		}
		wp_enqueue_style( 'sn-front', SN_URL . 'assets/css/sn-front.css', array(), SN_VERSION );
		wp_enqueue_script( 'sn-front', SN_URL . 'assets/js/sn-front.js', array(), SN_VERSION, true );
		wp_localize_script(
			'sn-front',
			'snData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'error'   => 'خطایی رخ داد. دوباره تلاش کنید.',
			)
		);
	}

	public function render() {
		global $product;

		if ( ! $product instanceof WC_Product || $product->is_in_stock() || $product->is_type( 'variable' ) ) {
			return;
		}

		$user_email = is_user_logged_in() ? wp_get_current_user()->user_email : '';
		?>
		<div class="sn-box" dir="rtl">
			<div class="sn-box__icon" aria-hidden="true">🔔</div>
			<div class="sn-box__body">
				<p class="sn-box__title">این محصول فعلاً ناموجود است</p>
				<p class="sn-box__text">ایمیلتان را بگذارید؛ به محض موجود شدن خبرتان می‌کنیم.</p>
				<form class="sn-form" novalidate>
					<input type="hidden" name="product_id" value="<?php echo esc_attr( $product->get_id() ); ?>">
					<input type="email" name="email" required placeholder="you@example.com" value="<?php echo esc_attr( $user_email ); ?>" aria-label="ایمیل">
					<button type="submit">خبرم کن</button>
				</form>
				<p class="sn-box__msg" role="status" aria-live="polite"></p>
			</div>
		</div>
		<?php
	}

	public function handle() {
		check_ajax_referer( self::NONCE, 'nonce' );

		$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			wp_send_json_error( array( 'message' => 'محصول نامعتبر است.' ), 400 );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => 'لطفاً یک ایمیل معتبر وارد کنید.' ), 422 );
		}
		if ( $product->is_in_stock() ) {
			wp_send_json_error( array( 'message' => 'این محصول همین حالا موجود است!' ), 409 );
		}

		$result = SN_Repository::add( $product_id, strtolower( $email ) );

		if ( 'exists' === $result ) {
			wp_send_json_success( array( 'message' => 'شما قبلاً ثبت‌نام کرده‌اید؛ خبرتان می‌کنیم.' ) );
		}
		if ( ! $result ) {
			wp_send_json_error( array( 'message' => 'ثبت انجام نشد.' ), 500 );
		}

		/**
		 * Fires after a new subscription is saved (e.g. to also send an SMS).
		 */
		do_action( 'sn_subscribed', $product_id, $email );

		wp_send_json_success( array( 'message' => 'ثبت شد ✓ به محض موجود شدن ایمیل می‌گیرید.' ) );
	}
}
