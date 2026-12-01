<?php
/**
 * REST endpoint: GET /wp-json/stock-notifier/v1/stats
 * Lets a dashboard or another system read demand for out-of-stock products.
 *
 * @package StockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SN_Rest {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		register_rest_route(
			'stock-notifier/v1',
			'/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'stats' ),
				'permission_callback' => function () {
					return current_user_can( 'manage_woocommerce' );
				},
			)
		);
	}

	public function stats() {
		$data = array();

		foreach ( SN_Repository::stats_by_product() as $row ) {
			$product = wc_get_product( $row->product_id );
			$data[]  = array(
				'product_id' => (int) $row->product_id,
				'name'       => $product ? $product->get_name() : null,
				'waiting'    => (int) $row->waiting,
				'notified'   => (int) $row->notified,
			);
		}

		return rest_ensure_response( $data );
	}
}
