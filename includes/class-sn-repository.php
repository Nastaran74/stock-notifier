<?php
/**
 * Data access for subscriptions (custom table).
 *
 * @package StockNotifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SN_Repository {

	const DB_VERSION        = '1.0.0';
	const DB_VERSION_OPTION = 'sn_db_version';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'sn_subscriptions';
	}

	public static function install() {
		global $wpdb;

		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		// One email can subscribe to a product only once (UNIQUE KEY).
		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			email varchar(190) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			created_at datetime NOT NULL,
			notified_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY product_email (product_id, email),
			KEY status (status)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	public static function maybe_upgrade() {
		if ( get_option( self::DB_VERSION_OPTION ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Adds a subscription. Returns true, or 'exists' if already subscribed.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $email      Customer email.
	 * @return true|string|false
	 */
	public static function add( $product_id, $email ) {
		global $wpdb;

		$exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . self::table() . " WHERE product_id = %d AND email = %s AND status = 'pending'",
				$product_id,
				$email
			)
		);
		if ( $exists ) {
			return 'exists';
		}

		// REPLACE re-activates an old "notified" row for the same email.
		$result = $wpdb->replace(
			self::table(),
			array(
				'product_id'  => $product_id,
				'email'       => $email,
				'status'      => 'pending',
				'created_at'  => current_time( 'mysql' ),
				'notified_at' => null,
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);

		return false !== $result;
	}

	/**
	 * Pending subscribers for a product, in batches.
	 *
	 * @param int $product_id Product ID.
	 * @param int $limit      Batch size.
	 * @return array
	 */
	public static function pending_for_product( $product_id, $limit = 50 ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, email FROM ' . self::table() . " WHERE product_id = %d AND status = 'pending' ORDER BY id ASC LIMIT %d",
				$product_id,
				$limit
			)
		);
	}

	public static function mark_notified( array $ids ) {
		global $wpdb;

		if ( empty( $ids ) ) {
			return;
		}

		$ids          = array_map( 'absint', $ids );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

		// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders -- placeholders are built above.
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table() . " SET status = 'notified', notified_at = %s WHERE id IN ({$placeholders})",
				array_merge( array( current_time( 'mysql' ) ), $ids )
			)
		);
	}

	/**
	 * Waiting customers grouped by product, most wanted first.
	 *
	 * @return array
	 */
	public static function stats_by_product() {
		global $wpdb;

		return $wpdb->get_results(
			'SELECT product_id,
				SUM(status = \'pending\') AS waiting,
				SUM(status = \'notified\') AS notified,
				MAX(created_at) AS last_request
			 FROM ' . self::table() . '
			 GROUP BY product_id
			 ORDER BY waiting DESC
			 LIMIT 200'
		);
	}

	public static function all_rows() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC', ARRAY_A );
	}
}
