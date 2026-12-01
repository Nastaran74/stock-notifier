<?php
/**
 * Admin report: most requested out-of-stock products + CSV export.
 *
 * @package StockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SN_Admin {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_sn_export', array( $this, 'export_csv' ) );
	}

	public function menu() {
		add_submenu_page(
			'woocommerce',
			'درخواست‌های موجودی',
			'خبرم کن',
			'manage_woocommerce',
			'stock-notifier',
			array( $this, 'page' )
		);
	}

	public function page() {
		$rows       = SN_Repository::stats_by_product();
		$export_url = wp_nonce_url( admin_url( 'admin-post.php?action=sn_export' ), 'sn_export' );
		$total      = array_sum( wp_list_pluck( $rows, 'waiting' ) );
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">درخواست‌های «خبرم کن»</h1>
			<a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action">خروجی CSV</a>
			<p><strong><?php echo esc_html( number_format_i18n( $total ) ); ?></strong> مشتری منتظر موجود شدن محصولات هستند. محصولات بالای جدول بیشترین تقاضا را دارند.</p>

			<table class="widefat striped">
				<thead>
					<tr>
						<th>محصول</th>
						<th>در انتظار</th>
						<th>اطلاع داده‌شده</th>
						<th>آخرین درخواست</th>
					</tr>
				</thead>
				<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="4">هنوز درخواستی ثبت نشده است.</td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php $product = wc_get_product( $row->product_id ); ?>
						<tr>
							<td>
								<?php if ( $product ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( $product->get_id() ) ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
								<?php else : ?>
									<?php echo esc_html( '#' . $row->product_id ); ?>
								<?php endif; ?>
							</td>
							<td><strong><?php echo esc_html( number_format_i18n( $row->waiting ) ); ?></strong></td>
							<td><?php echo esc_html( number_format_i18n( $row->notified ) ); ?></td>
							<td><?php echo esc_html( $row->last_request ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public function export_csv() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی ندارید.', 403 );
		}
		check_admin_referer( 'sn_export' );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=stock-notifier-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel shows Persian correctly.
		fputcsv( $out, array( 'id', 'product_id', 'product', 'email', 'status', 'created_at', 'notified_at' ) );

		foreach ( SN_Repository::all_rows() as $row ) {
			$product = wc_get_product( $row['product_id'] );
			fputcsv(
				$out,
				array(
					$row['id'],
					$row['product_id'],
					$product ? $product->get_name() : '',
					$row['email'],
					$row['status'],
					$row['created_at'],
					$row['notified_at'],
				)
			);
		}
		fclose( $out );
		exit;
	}
}
