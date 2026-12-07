<?php
declare( strict_types=1 );

namespace CoreLabs\ProductOptions\Tests\Unit;

use Brain\Monkey;
use CoreLabs\ProductOptions\Currency;

final class CurrencyTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\Functions\when( 'has_filter' )->justReturn( false );
	}

	private function rate_filter( $rate ): void {
		Monkey\Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) use ( $rate ) {
				return 'clpo_currency_rate' === $tag ? $rate : $value;
			}
		);
	}

	public function test_no_switcher_means_no_conversion(): void {
		$this->assertSame( 1.0, Currency::rate() );
		$this->assertSame( 7.5, Currency::to_shopper( 7.5 ) );
		$this->assertSame( 7.5, Currency::to_store( 7.5 ) );
	}

	public function test_filtered_rate_converts_both_ways(): void {
		$this->rate_filter( 83 );
		$this->assertSame( 83.0, Currency::rate() );
		$this->assertSame( 581.0, Currency::to_shopper( 7.0 ) );
		$this->assertSame( 7.5, Currency::to_store( 622.5 ) );
	}

	public function test_a_broken_rate_falls_back_to_one(): void {
		foreach ( array( 0, -2, 'abc', null, INF, NAN ) as $bad ) {
			$this->rate_filter( $bad );
			$this->assertSame( 1.0, Currency::rate() );
		}
	}

	public function test_probe_reads_the_rate_through_rounding(): void {
		// A switcher that rounds up to whole units and takes a cent off (charm pricing).
		$rate = Currency::probe(
			static function ( $amount ) {
				return ceil( $amount * 83.17 ) - 0.01;
			}
		);
		$this->assertEqualsWithDelta( 83.17, $rate, 0.0001 );
		$this->assertSame( 1.0, Currency::probe( static fn() => 0 ) );
		$this->assertSame( 1.0, Currency::probe( static fn() => 'n/a' ) );
	}

	public function test_display_rate_is_what_printing_multiplies_by(): void {
		$this->assertSame( 1.0, Currency::display_rate() );
		Monkey\Functions\when( 'apply_filters' )->alias(
			static function ( $tag, $value ) {
				return 'raw_woocommerce_price' === $tag ? $value * 83 : $value;
			}
		);
		$this->assertSame( 83.0, Currency::display_rate() );
		$this->assertSame( 1.0, Currency::rate() ); // product prices untouched by such a switcher.
	}
}
