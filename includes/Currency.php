<?php
declare( strict_types=1 );

namespace CoreLabs\ProductOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Store currency → the shopper's currency.
 *
 * Option prices are entered in the store's currency. A currency switcher
 * converts the product's price as the shopper browses, so option amounts are
 * shown at the same rate, and the cart line is handed back in the store
 * currency for the switcher to convert once, as it does for any product.
 *
 * Built in: WooPayments Multi-Currency, CURCY, FOX (WOOCS); WPML WooCommerce
 * Multilingual and Aelia Currency Switcher are detected through their public
 * conversion filters but were not tested against a live install. Anything
 * else: the `clpo_currency_rate` filter. Without a switcher the rate is 1 and
 * nothing changes.
 */
final class Currency {

	/** Probe amount: big enough that a switcher's rounding is lost in it. */
	private const PROBE = 1000000.0;

	/** What one unit of the store currency is worth in the shopper's currency. */
	public static function rate(): float {
		/**
		 * Filters the rate option prices are converted at, store currency to
		 * the shopper's: the multiplier your currency switcher applies to
		 * product prices right now. 1 means no conversion.
		 *
		 * @param float $rate The rate detected from a known switcher, else 1.
		 */
		$rate = apply_filters( 'clpo_currency_rate', self::detect() );
		return self::sane( $rate );
	}

	/**
	 * What printing an amount multiplies it by: some switchers convert in
	 * wc_price() itself (raw_woocommerce_price) instead of the product's
	 * price. PHP output goes through wc_price() and gets this for free; the
	 * product page's script prints its own amounts, so it needs the number.
	 */
	public static function display_rate(): float {
		return self::probe(
			static function ( $amount ) {
				return apply_filters( 'raw_woocommerce_price', $amount, $amount );
			}
		);
	}

	/** An amount in the store currency, as the shopper sees it. */
	public static function to_shopper( float $amount ): float {
		return $amount * self::rate();
	}

	/** An amount in the shopper's currency, back in the store currency. */
	public static function to_store( float $amount ): float {
		return $amount / self::rate();
	}

	/**
	 * Pure: a usable rate, else 1.
	 *
	 * @param mixed $rate
	 */
	public static function sane( $rate ): float {
		$rate = is_numeric( $rate ) ? (float) $rate : 1.0;
		return ( is_finite( $rate ) && $rate > 0 ) ? $rate : 1.0;
	}

	/**
	 * Pure: the rate a converter applies, read off a large amount.
	 *
	 * @param callable $convert amount in the store currency -> the shopper's.
	 */
	public static function probe( callable $convert ): float {
		$out = call_user_func( $convert, self::PROBE );
		return is_numeric( $out ) && (float) $out > 0 ? (float) $out / self::PROBE : 1.0;
	}

	/** The rate of whichever known switcher is converting product prices. */
	private static function detect(): float {
		try {
			// WooPayments: only while it converts prices on the server. In its
			// cache-optimized mode a first visit gets store prices that its
			// script converts in the browser, so ours must stay as they are.
			if ( function_exists( 'WC_Payments_Multi_Currency' ) ) {
				$mc = \WC_Payments_Multi_Currency();
				if ( is_object( $mc ) && method_exists( $mc, 'is_initialized' ) && $mc->is_initialized()
					&& method_exists( $mc, 'get_frontend_prices' )
					&& false !== has_filter( 'woocommerce_product_get_price', array( $mc->get_frontend_prices(), 'get_product_price_string' ) )
				) {
					return (float) $mc->get_selected_currency()->get_rate();
				}
			}

			// CURCY (Multi Currency for WooCommerce, VillaTheme).
			if ( function_exists( 'wmc_get_price' ) ) {
				return self::probe( 'wmc_get_price' );
			}

			// FOX – Currency Switcher Professional for WooCommerce (WOOCS). Only
			// its "multiple currencies at checkout" mode converts product prices;
			// otherwise it converts every printed amount (raw_woocommerce_price),
			// ours included, so converting here as well would do it twice.
			$woocs = $GLOBALS['WOOCS'] ?? null;
			if ( is_object( $woocs ) && method_exists( $woocs, 'get_currencies' ) ) {
				if ( empty( $woocs->is_multiple_allowed ) ) {
					return 1.0;
				}
				$list = $woocs->get_currencies();
				$code = (string) ( $woocs->current_currency ?? '' );
				return isset( $list[ $code ]['rate'] ) ? self::sane( $list[ $code ]['rate'] ) : 1.0;
			}

			// WPML WooCommerce Multilingual (multi-currency mode).
			if ( has_filter( 'wcml_raw_price_amount' ) ) {
				return self::probe(
					static function ( $amount ) {
						return apply_filters( 'wcml_raw_price_amount', $amount );
					}
				);
			}

			// Aelia Currency Switcher.
			if ( has_filter( 'wc_aelia_cs_convert' ) && function_exists( 'get_woocommerce_currency' ) ) {
				$from = (string) get_option( 'woocommerce_currency' );
				$to   = (string) get_woocommerce_currency();
				if ( '' !== $from && $from !== $to ) {
					return self::probe(
						static function ( $amount ) use ( $from, $to ) {
							return apply_filters( 'wc_aelia_cs_convert', $amount, $from, $to );
						}
					);
				}
			}
		} catch ( \Throwable $e ) {
			return 1.0; // a switcher's API changed: show store prices rather than break the page.
		}
		return 1.0;
	}
}
