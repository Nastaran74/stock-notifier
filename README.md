# Stock Notifier for WooCommerce

Lets customers ask to be emailed when an out-of-stock product is available again — and tells the store which missing products are most in demand.

## Features

- Clean RTL "Notify me" box on out-of-stock product pages (AJAX, no page reload)
- Custom table with a unique `product + email` key (no duplicate subscriptions)
- Detects "back in stock" through `woocommerce_product_set_stock_status`
- Sends emails **in the background with WP-Cron, in batches of 50**, so saving a product stays fast
- Branded HTML email with product image and "buy now" button
- Admin report under **WooCommerce → خبرم کن**: products ranked by waiting customers + CSV export (Excel-friendly UTF-8)
- REST endpoint for dashboards: `GET /wp-json/stock-notifier/v1/stats` (shop managers only)
- HPOS compatible
- Security: nonces, capability checks, `sanitize_email`, prepared queries, escaped output

## Developer hooks

```php
// Also send an SMS when someone subscribes.
add_action( 'sn_subscribed', function ( $product_id, $email ) { /* ... */ }, 10, 2 );

// Customize the email.
add_filter( 'sn_email_subject', function ( $subject, $product ) { return $subject; }, 10, 2 );
add_filter( 'sn_email_body', function ( $html, $product ) { return $html; }, 10, 2 );
```

## Structure

```
stock-notifier/
├── stock-notifier.php                 Bootstrap, activation, HPOS declaration
├── includes/
│   ├── class-sn-repository.php        Custom table + queries ($wpdb, dbDelta)
│   ├── class-sn-form.php              Front-end box + AJAX handler
│   ├── class-sn-notifier.php          Stock hook + WP-Cron batch emails
│   ├── class-sn-admin.php             Admin report + CSV export
│   └── class-sn-rest.php              REST API endpoint
└── assets/ (css, js)
```

## Notes

- Works with simple products. Variable products are planned for the next version.
- WP-Cron runs on site visits; on busy stores, trigger it with a real server cron for exact timing.

**Requirements:** WordPress 6.0+, WooCommerce 7.0+, PHP 7.4+
