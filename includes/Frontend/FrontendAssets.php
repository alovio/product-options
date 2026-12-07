<?php
declare( strict_types=1 );

namespace CoreLabs\ProductOptions\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the product-page runtime bundle (conditional logic + price display).
 */
final class FrontendAssets {

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function enqueue(): void {
		// Option rows in the cart, checkout and mini-cart drawer (which can
		// render on any page): one option per line instead of the Block cart's
		// inline " / " soup. Tiny, so it loads site-wide.
		if ( apply_filters( 'clpo_cart_option_styles', true ) ) {
			wp_enqueue_style( 'clpo-cart', CLPO_URL . 'assets/css/cart.css', array(), CLPO_VERSION );
		}

		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$asset_file = CLPO_PATH . 'build/frontend.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return;
		}
		$asset = require $asset_file;

		wp_enqueue_script( 'clpo-frontend', CLPO_URL . 'build/frontend.js', $asset['dependencies'], $asset['version'], true );
		wp_localize_script(
			'clpo-frontend',
			'CLPO_FE',
			array(
				'symbol'      => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'decimals'    => wc_get_price_decimals(),
				'decimalSep'  => wc_get_price_decimal_separator(),
				'thousandSep' => wc_get_price_thousand_separator(),
				'position'    => get_option( 'woocommerce_currency_pos', 'left' ),
				// Option prices are in the store currency; shown at this rate.
				'rate'        => \CoreLabs\ProductOptions\Currency::rate(),
				// …and printed at this one, as wc_price() would print them.
				'displayRate' => \CoreLabs\ProductOptions\Currency::display_rate(),
				'i18n'        => array(
					'base'  => __( 'Base price', 'corelabs-product-options' ),
					'total' => __( 'Total', 'corelabs-product-options' ),
				),
				'messages'    => array(
					/* translators: %s: field label */
					'required' => __( '“%s” is required.', 'corelabs-product-options' ),
					/* translators: %s: field label */
					'number'   => __( '“%s” must be a number.', 'corelabs-product-options' ),
				),
				'upload'      => array(
					'url'       => esc_url_raw( rest_url( 'clpo/v1/upload' ) ),
					'nonce'     => wp_create_nonce( 'clpo_upload' ),
					// Logged-in visitors: REST cookie auth demands a wp_rest nonce
					// or the request is rejected before our permission callback.
					'restNonce' => wp_create_nonce( 'wp_rest' ),
					'maxMb'     => (int) ceil( \CoreLabs\ProductOptions\Cart\FileUploads::max_bytes() / 1048576 ),
				),
			)
		);
		wp_set_script_translations( 'clpo-frontend', 'corelabs-product-options', CLPO_PATH . 'languages' );
		if ( file_exists( CLPO_PATH . 'build/frontend.css' ) ) {
			wp_enqueue_style( 'clpo-frontend', CLPO_URL . 'build/frontend.css', array(), $asset['version'] );
			wp_style_add_data( 'clpo-frontend', 'rtl', 'replace' );
		}
	}
}
