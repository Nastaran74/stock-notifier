<?php
/**
 * Detects "back in stock" and sends emails in the background with WP-Cron.
 *
 * @package StockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SN_Notifier {

	const CRON_HOOK  = 'sn_send_batch';
	const BATCH_SIZE = 50;

	public function __construct() {
		// Fires whenever WooCommerce changes a product's stock status.
		add_action( 'woocommerce_product_set_stock_status', array( $this, 'on_stock_status' ), 10, 3 );
		add_action( self::CRON_HOOK, array( $this, 'send_batch' ) );
	}

	/**
	 * Schedules sending instead of mailing during the admin's save request,
	 * so saving a product stays fast even with hundreds of subscribers.
	 *
	 * @param int        $product_id   Product ID.
	 * @param string     $stock_status New status.
	 * @param WC_Product $product      Product.
	 */
	public function on_stock_status( $product_id, $stock_status, $product = null ) {
		if ( 'instock' !== $stock_status ) {
			return;
		}
		if ( ! wp_next_scheduled( self::CRON_HOOK, array( (int) $product_id ) ) ) {
			wp_schedule_single_event( time() + 10, self::CRON_HOOK, array( (int) $product_id ) );
		}
	}

	/**
	 * Sends one batch; schedules itself again if more subscribers remain.
	 *
	 * @param int $product_id Product ID.
	 */
	public function send_batch( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_in_stock() ) {
			return;
		}

		$rows = SN_Repository::pending_for_product( $product_id, self::BATCH_SIZE );
		if ( empty( $rows ) ) {
			return;
		}

		$subject = apply_filters(
			'sn_email_subject',
			sprintf( '«%s» دوباره موجود شد!', $product->get_name() ),
			$product
		);

		$sent = array();
		foreach ( $rows as $row ) {
			if ( wp_mail( $row->email, $subject, $this->email_body( $product ), array( 'Content-Type: text/html; charset=UTF-8' ) ) ) {
				$sent[] = (int) $row->id;
			}
		}

		SN_Repository::mark_notified( $sent );

		if ( count( $rows ) === self::BATCH_SIZE ) {
			wp_schedule_single_event( time() + 60, self::CRON_HOOK, array( (int) $product_id ) );
		}
	}

	/**
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private function email_body( $product ) {
		$image = wp_get_attachment_image_url( $product->get_image_id(), 'medium' );

		ob_start();
		?>
		<div dir="rtl" style="font-family:Tahoma,sans-serif;max-width:480px;margin:auto;padding:24px;border:1px solid #e5e7eb;border-radius:16px;text-align:center">
			<?php if ( $image ) : ?>
				<img src="<?php echo esc_url( $image ); ?>" alt="" style="max-width:200px;border-radius:12px">
			<?php endif; ?>
			<h2 style="color:#047857"><?php echo esc_html( $product->get_name() ); ?></h2>
			<p>محصولی که منتظرش بودید دوباره موجود شد. تا تمام نشده سفارش دهید.</p>
			<a href="<?php echo esc_url( $product->get_permalink() ); ?>" style="display:inline-block;padding:12px 28px;background:#059669;color:#fff;border-radius:999px;text-decoration:none">مشاهده و خرید</a>
		</div>
		<?php
		return apply_filters( 'sn_email_body', ob_get_clean(), $product );
	}

	public static function clear_scheduled() {
		wp_unschedule_hook( self::CRON_HOOK );
	}
}
