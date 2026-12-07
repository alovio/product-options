<?php
declare( strict_types=1 );

namespace CoreLabs\ProductOptions\Frontend;

use CoreLabs\ProductOptions\Currency;
use CoreLabs\ProductOptions\Fields\FieldOptions;
use CoreLabs\ProductOptions\Groups\GroupResolver;
use CoreLabs\ProductOptions\Logic\ConditionalLogic;

defined( 'ABSPATH' ) || exit;

/**
 * Render every resolved option group inside the add-to-cart form, each as its
 * own .apo-options block (spec §3.2). All output is escaped; initial
 * visibility is computed server-side so there is no flash for cached/no-JS
 * visitors.
 *
 * Known limitation (spec-level): field ids are only unique within a group; if
 * two resolved groups share a field id, their `apo[<id>]` inputs collide.
 * Builder-generated ids are effectively unique, so this is accepted for 2.0.
 */
final class ProductFormRenderer {

	public function register(): void {
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'render' ) );
	}

	public function render(): void {
		global $product;
		$product_id = ( is_object( $product ) && method_exists( $product, 'get_id' ) ) ? (int) $product->get_id() : 0;
		if ( ! $product_id ) {
			return;
		}

		$base = ( is_object( $product ) && method_exists( $product, 'get_price' ) ) ? (float) $product->get_price() : 0.0;

		$groups = GroupResolver::for_product( $product_id );
		foreach ( $groups as $group ) {
			$this->render_group( $group, $base );
		}
		$this->render_breakdown_box( $groups, $base );
	}

	/**
	 * One shared price-breakdown box (spec §9, design B): base price, each
	 * engaged priced option, dashed Total. Server renders the initial (default
	 * values) state; the frontend bundle re-renders live.
	 *
	 * @param array[] $groups resolved canonical groups.
	 */
	private function render_breakdown_box( array $groups, float $base ): void {
		$has_priced = false;
		$rows       = array();
		foreach ( $groups as $group ) {
			foreach ( (array) ( $group['fields'] ?? array() ) as $f ) {
				if ( ( isset( $f['price'] ) && (float) $f['price'] > 0 )
					|| 'price' === ( $f['type'] ?? '' )
					|| 'formula' === ( $f['priceMode'] ?? '' )
					|| FieldOptions::has_priced_options( $f ) // prices may live on the options alone.
				) {
					$has_priced = true;
					break 2;
				}
			}
		}
		if ( ! $has_priced ) {
			return;
		}

		$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
		foreach ( $groups as $group ) {
			// Seed with the fields' defaults, the same values the form renders
			// with, so a priced default is in the total before JS takes over.
			// Priced in the store currency (a percentage of the base there too),
			// then shown in the shopper's, the same as the cart does.
			$rows = array_merge( $rows, \CoreLabs\ProductOptions\Cart\PriceCalculator::breakdown( $group, self::default_values( $group ), $decimals, Currency::to_store( $base ) ) );
		}
		foreach ( $rows as $i => $row ) {
			$rows[ $i ]['amount'] = Currency::to_shopper( (float) $row['amount'] );
		}

		$fmt = static fn( float $amount ): string => self::money( $amount );

		printf( '<div class="apo-breakdown" data-apo-breakdown aria-live="polite" aria-atomic="true"%s><ul>', empty( $rows ) ? ' hidden' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $rows ) ) {
			$sum = 0.0;
			printf( '<li class="apo-breakdown__row"><span>%s</span><span>%s</span></li>', esc_html__( 'Base price', 'corelabs-product-options' ), esc_html( $fmt( $base ) ) );
			foreach ( $rows as $row ) {
				$sum += $row['amount'];
				printf( '<li class="apo-breakdown__row"><span>%s</span><span>+%s</span></li>', esc_html( $row['label'] ), esc_html( $fmt( $row['amount'] ) ) );
			}
			printf( '<li class="apo-breakdown__row apo-breakdown__row--total"><span>%s</span><span>%s</span></li>', esc_html__( 'Total', 'corelabs-product-options' ), esc_html( $fmt( $base + $sum ) ) );
		}
		echo '</ul></div>';
	}

	/** @param array<string,mixed> $group canonical group array (id/fields/…). */
	private function render_group( array $group, float $base ): void {
		$fields = $group['fields'] ?? array();
		if ( empty( $fields ) ) {
			return;
		}

		$active = ConditionalLogic::active_map( $group, array() );

		printf(
			'<div class="apo-options" data-apo-group="%d" data-apo-base="%s">',
			(int) ( $group['id'] ?? 0 ),
			esc_attr( (string) $base )
		);
		foreach ( $fields as $f ) {
			$this->render_field( $f, ! empty( $active[ $f['id'] ?? '' ] ) );
		}
		echo '<script type="application/json" class="apo-rules">'
			. wp_json_encode( array( 'fields' => $fields ), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP )
			. '</script>';
		echo '</div>';
	}

	private function label_text( array $f ): string {
		$label = (string) ( $f['label'] ?? '' );
		return '' !== $label ? $label : self::type_label( (string) ( $f['type'] ?? '' ) );
	}

	/**
	 * The values the form starts with — each field's default. Mirrors the JS
	 * previewFieldValues() so the first paint and the first live update agree.
	 *
	 * @param array<string,mixed> $group
	 * @return array<string,mixed> field id => default value
	 */
	private static function default_values( array $group ): array {
		$out = array();
		foreach ( (array) ( $group['fields'] ?? array() ) as $f ) {
			$id      = (string) ( $f['id'] ?? '' );
			$default = (string) ( $f['default'] ?? '' );
			if ( '' !== $id && '' !== $default ) {
				$out[ $id ] = $default;
			}
		}
		return $out;
	}

	/**
	 * The price pill shown at the right edge of a field-card header:
	 * "+$8.00" / "+$2.00 each" / "+$0.50 / character" / "+10%" /
	 * "price varies" (formula). Empty when the field carries no charge.
	 */
	private static function price_pill( array $f ): string {
		$mode  = (string) ( $f['priceMode'] ?? 'fixed' );
		$price = isset( $f['price'] ) ? (float) $f['price'] : 0.0;

		$text = '';
		$fmt  = static fn( float $amount ): string => self::shopper_money( $amount );

		// A formula decides the amount at runtime, so no per-option summary can
		// be honest here — say so before anything else.
		if ( 'formula' === $mode ) {
			return '<span class="apo-price-pill">' . esc_html__( 'price varies', 'corelabs-product-options' ) . '</span>';
		}
		// Options priced individually: summarise what the field can charge —
		// unpriced options fall back to the field price, so the span covers
		// them too (each option also prints its own price beside its label).
		if ( FieldOptions::has_priced_options( $f ) && 'price' !== ( $f['type'] ?? '' ) ) {
			list( $min, $max ) = FieldOptions::price_range( $f );
			if ( $max <= 0 ) {
				return '';
			}
			$one = static fn( float $amount ): string => 'percent' === $mode
				/* translators: %s: percentage number */
				? sprintf( __( '+%s%%', 'corelabs-product-options' ), (string) ( $amount + 0 ) )
				: '+' . $fmt( $amount );
			$text = $min === $max
				? $one( $min )
				/* translators: 1: lowest price, 2: highest price */
				: sprintf( __( '%1$s – %2$s', 'corelabs-product-options' ), $one( $min ), $one( $max ) );
			return '<span class="apo-price-pill">' . esc_html( $text ) . '</span>';
		}
		if ( $price <= 0 || 'price' === ( $f['type'] ?? '' ) ) {
			$text = ''; // surcharge fields already print their own +fee row.
		} elseif ( 'percent' === $mode ) {
			/* translators: %s: percentage number */
			$text = sprintf( __( '+%s%%', 'corelabs-product-options' ), (string) ( $price + 0 ) );
		} elseif ( 'per_unit' === $mode ) {
			/* translators: %s: formatted price */
			$text = sprintf( __( '+%s each', 'corelabs-product-options' ), $fmt( $price ) );
		} elseif ( 'per_char' === $mode ) {
			/* translators: %s: formatted price */
			$text = sprintf( __( '+%s / character', 'corelabs-product-options' ), $fmt( $price ) );
		} else {
			$text = '+' . $fmt( $price );
		}

		return '' === $text ? '' : '<span class="apo-price-pill">' . esc_html( $text ) . '</span>';
	}

	/** An option price (store currency) as the shopper sees it, formatted. */
	private static function shopper_money( float $store_amount ): string {
		return self::money( Currency::to_shopper( $store_amount ) );
	}

	/**
	 * Formatted money as PLAIN text, for an amount already in the shopper's
	 * currency. wc_price() returns markup whose currency symbol is an HTML
	 * entity, so strip the tags and decode it — callers can then escape once,
	 * and comparisons/tests see real characters.
	 */
	private static function money( float $amount ): string {
		if ( ! function_exists( 'wc_price' ) ) {
			return number_format( $amount, 2 );
		}
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * What a single choice reads as: its label, plus what picking it costs
	 * ("21x30 (+£399.00)") so shoppers compare without opening the cart.
	 *
	 * The amount comes from the same helper pricing uses, so an unpriced
	 * option shows the field price it falls back to and a repeated label shows
	 * the price that label will actually be charged. Only fields that price
	 * options individually get suffixes — otherwise the field's own pill
	 * already says it once. Formula fields never do: their amount is only
	 * known once the customer fills the form.
	 *
	 * The submitted value stays the bare label — only the display changes.
	 *
	 * @param array<string,mixed> $f
	 * @param mixed               $option
	 */
	/**
	 * Pre-escaped data attributes carrying a swatch's product image, or ''. The
	 * frontend reads these off the checked radio to swap the WooCommerce product
	 * gallery. Resolves a single-product-sized URL + srcset from the attachment id
	 * (falls back to the stored URL).
	 *
	 * @param mixed $option
	 */
	private static function gallery_image_attrs( $option ): string {
		if ( ! is_array( $option ) ) {
			return '';
		}
		$id     = isset( $option['productImageId'] ) ? (int) $option['productImageId'] : 0;
		$url    = '';
		$srcset = '';
		if ( $id > 0 ) {
			$url    = (string) wp_get_attachment_image_url( $id, 'woocommerce_single' );
			$srcset = (string) wp_get_attachment_image_srcset( $id, 'woocommerce_single' );
		}
		if ( '' === $url ) {
			$url = isset( $option['productImage'] ) ? (string) $option['productImage'] : '';
		}
		if ( '' === $url ) {
			return '';
		}
		$attrs = ' data-apo-gallery-image="' . esc_url( $url ) . '"';
		if ( '' !== $srcset ) {
			$attrs .= ' data-apo-gallery-srcset="' . esc_attr( $srcset ) . '"';
		}
		return $attrs;
	}

	private static function option_text( array $f, $option ): string {
		$label = FieldOptions::label( $option );
		if ( 'formula' === (string) ( $f['priceMode'] ?? 'fixed' ) || ! FieldOptions::has_priced_options( $f ) ) {
			return $label;
		}
		$price = FieldOptions::effective_price( $f, $label );
		if ( $price <= 0 ) {
			return $label;
		}
		if ( 'percent' === (string) ( $f['priceMode'] ?? 'fixed' ) ) {
			/* translators: %s: percentage number */
			$suffix = sprintf( __( '+%s%%', 'corelabs-product-options' ), (string) ( $price + 0 ) );
		} else {
			$suffix = '+' . self::shopper_money( $price );
		}

		/**
		 * Filter the price suffix appended to an option label. Return an empty
		 * string to print the bare label.
		 *
		 * @param string $suffix e.g. "+$399.00".
		 * @param mixed  $option the option (string or {label, price, …}).
		 * @param array  $f      the field definition.
		 */
		$suffix = (string) apply_filters( 'clpo_option_price_suffix', $suffix, $option, $f );
		if ( '' === $suffix ) {
			return $label;
		}
		/* translators: 1: option label, 2: price suffix, e.g. "+$399.00" */
		return sprintf( __( '%1$s (%2$s)', 'corelabs-product-options' ), $label, $suffix );
	}

	private static function type_label( string $type ): string {
		switch ( $type ) {
			case 'textarea':
				return __( 'Text area', 'corelabs-product-options' );
			case 'number':
				return __( 'Number', 'corelabs-product-options' );
			case 'checkbox':
				return __( 'Checkbox', 'corelabs-product-options' );
			case 'radio':
			case 'select':
			case 'swatch':
				return __( 'Choose an option', 'corelabs-product-options' );
			case 'price':
				return __( 'Surcharge', 'corelabs-product-options' );
			case 'date':
				return __( 'Date', 'corelabs-product-options' );
			case 'text':
				return __( 'Text', 'corelabs-product-options' );
			default:
				return __( 'Option', 'corelabs-product-options' );
		}
	}

	private function required_marker( array $f ): string {
		if ( empty( $f['required'] ) ) {
			return '';
		}
		return ' <span class="apo-required" aria-hidden="true">*</span><span class="apo-sr-only">'
			. esc_html__( '(required)', 'corelabs-product-options' ) . '</span>';
	}

	private function desc_markup( array $f, string $id ): string {
		// Backward-compatible wrapper (used by the heading branch, which has no
		// inline label-text to host the toggle): toggle + panel together.
		return $this->tip_toggle( $f, $id ) . $this->tip_panel( $f, $id );
	}

	/**
	 * The keyboard-accessible ? toggle (spec §9). Rendered INSIDE the field's
	 * label-text span so it sits inline with the label — its CSS
	 * (.apo-tip-toggle: inline-flex, margin-left) expects that. Empty when the
	 * field has no description.
	 */
	private function tip_toggle( array $f, string $id ): string {
		if ( '' === (string) ( $f['description'] ?? '' ) ) {
			return '';
		}
		return sprintf(
			'<button type="button" class="apo-tip-toggle" aria-expanded="false" aria-controls="%1$s" aria-label="%2$s">?</button>',
			esc_attr( 'clpo_desc_' . $id ),
			esc_attr__( 'More information', 'corelabs-product-options' )
		);
	}

	/**
	 * The collapsible description panel — a block after the label, keeping the
	 * clpo_desc_ id so the toggle's aria-controls / the input's
	 * aria-describedby wiring still resolves.
	 */
	private function tip_panel( array $f, string $id ): string {
		$desc = (string) ( $f['description'] ?? '' );
		if ( '' === $desc ) {
			return '';
		}
		return sprintf(
			'<small class="apo-tip apo-field__desc" id="%1$s" hidden>%2$s</small>',
			esc_attr( 'clpo_desc_' . $id ),
			esc_html( $desc )
		);
	}

	private function render_field( array $f, bool $active ): void {
		$id     = (string) $f['id'];
		$type   = (string) ( $f['type'] ?? '' );
		$hidden = $active ? '' : ' hidden';

		if ( 'heading' === $type ) {
			printf( '<div class="apo-field apo-field--heading" data-apo-field="%s"%s>', esc_attr( $id ), $hidden ); // phpcs:ignore WordPress.Security.EscapeOutput
			printf( '<h4 class="apo-heading">%s</h4>', esc_html( (string) ( $f['label'] ?? '' ) ) );
			echo $this->desc_markup( $f, $id ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
			return;
		}

		$fid   = 'clpo_' . $id;
		$group = in_array( $type, array( 'radio', 'swatch', 'buttons', 'image_swatch' ), true );

		printf( '<div class="apo-field" data-apo-field="%s"%s>', esc_attr( $id ), $hidden ); // phpcs:ignore WordPress.Security.EscapeOutput

		if ( $group ) {
			echo '<fieldset class="apo-fieldset"><legend class="apo-field__label"><span class="apo-field__label-text">'
				. esc_html( $this->label_text( $f ) ) . $this->required_marker( $f ) . $this->tip_toggle( $f, $id ) . '</span>' . self::price_pill( $f ) . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo $this->tip_panel( $f, $id ); // phpcs:ignore WordPress.Security.EscapeOutput
			$this->render_input( $f, $active );
			echo '</fieldset>';
		} elseif ( 'price' === $type ) {
			echo '<span class="apo-field__label"><span class="apo-field__label-text">' . esc_html( $this->label_text( $f ) ) . $this->tip_toggle( $f, $id ) . '</span>' . self::price_pill( $f ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo $this->tip_panel( $f, $id ); // phpcs:ignore WordPress.Security.EscapeOutput
			$this->render_input( $f, $active );
		} else {
			printf(
				'<label class="apo-field__label" for="%s"><span class="apo-field__label-text">%s%s%s</span>%s</label>',
				esc_attr( $fid ),
				esc_html( $this->label_text( $f ) ),
				$this->required_marker( $f ), // phpcs:ignore WordPress.Security.EscapeOutput
				$this->tip_toggle( $f, $id ), // phpcs:ignore WordPress.Security.EscapeOutput
				self::price_pill( $f ) // phpcs:ignore WordPress.Security.EscapeOutput
			);
			echo $this->tip_panel( $f, $id ); // phpcs:ignore WordPress.Security.EscapeOutput
			$this->render_input( $f, $active );
		}
		echo '</div>';
	}

	private function render_input( array $f, bool $active = true ): void {
		$id       = (string) $f['id'];
		$name     = 'apo[' . $id . ']';
		$fid      = 'clpo_' . $id;
		$type     = (string) $f['type'];
		// A field the rules start hidden must not carry `required` at all: the
		// browser cannot focus a control it cannot see, so a stray required
		// aborts the whole submit before our JS ever re-syncs it.
		$required = ! empty( $f['required'] ) && $active;
		$req      = $required ? ' required aria-required="true"' : '';
		$rreq     = $required ? ' required' : '';
		$default  = (string) ( $f['default'] ?? '' );
		$ph       = ( '' !== (string) ( $f['placeholder'] ?? '' ) ) ? sprintf( ' placeholder="%s"', esc_attr( (string) $f['placeholder'] ) ) : '';
		$descby   = ( '' !== (string) ( $f['description'] ?? '' ) ) ? sprintf( ' aria-describedby="%s"', esc_attr( 'clpo_desc_' . $id ) ) : '';

		switch ( $type ) {
			case 'textarea':
				$ml = ! empty( $f['maxLength'] ) ? sprintf( ' maxlength="%d"', (int) $f['maxLength'] ) : '';
				printf( '<textarea id="%s" name="%s" rows="3"%s%s%s%s>%s</textarea>', esc_attr( $fid ), esc_attr( $name ), $req, $ph, $ml, $descby, esc_textarea( $default ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				if ( '' !== $ml ) {
					echo '<span class="apo-counter" data-apo-counter aria-live="polite" aria-atomic="true"></span>';
				}
				break;
			case 'number':
				$min  = ( '' !== (string) ( $f['min'] ?? '' ) ) ? sprintf( ' min="%s"', esc_attr( (string) $f['min'] ) ) : '';
				$max  = ( '' !== (string) ( $f['max'] ?? '' ) ) ? sprintf( ' max="%s"', esc_attr( (string) $f['max'] ) ) : '';
				$step = ( '' !== (string) ( $f['step'] ?? '' ) ) ? sprintf( ' step="%s"', esc_attr( (string) $f['step'] ) ) : '';
				$val  = ( '' !== $default ) ? sprintf( ' value="%s"', esc_attr( $default ) ) : '';
				printf( '<input type="number" id="%s" name="%s"%s%s%s%s%s%s%s />', esc_attr( $fid ), esc_attr( $name ), $req, $ph, $min, $max, $step, $descby, $val ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'date':
				$min = ! empty( $f['min'] ) ? sprintf( ' min="%s"', esc_attr( (string) $f['min'] ) ) : '';
				$max = ! empty( $f['max'] ) ? sprintf( ' max="%s"', esc_attr( (string) $f['max'] ) ) : '';
				$val = ( '' !== $default ) ? sprintf( ' value="%s"', esc_attr( $default ) ) : '';
				printf( '<input type="date" id="%s" name="%s"%s%s%s%s%s />', esc_attr( $fid ), esc_attr( $name ), $req, $min, $max, $descby, $val ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'email':
			case 'url':
			case 'time':
			case 'phone':
				$html_type = 'phone' === $type ? 'tel' : $type;
				$val       = ( '' !== $default ) ? sprintf( ' value="%s"', esc_attr( $default ) ) : '';
				printf( '<input type="%s" id="%s" name="%s"%s%s%s%s />', esc_attr( $html_type ), esc_attr( $fid ), esc_attr( $name ), $req, $ph, $descby, $val ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'checkbox':
				$chk = ( 'yes' === $default ) ? ' checked' : '';
				printf( '<input type="checkbox" id="%s" name="%s" value="yes"%s%s%s />', esc_attr( $fid ), esc_attr( $name ), $req, $descby, $chk ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'radio':
			case 'buttons':
				foreach ( (array) $f['options'] as $opt ) {
					$opt_label = FieldOptions::label( $opt );
					$chk       = ( $opt_label === $default ) ? ' checked' : '';
					printf( '<label class="apo-opt%s"><input type="radio" name="%s" value="%s"%s%s /> <span>%s</span></label>', 'buttons' === $type ? ' apo-btnopt' : '', esc_attr( $name ), esc_attr( $opt_label ), $rreq, $chk, esc_html( self::option_text( $f, $opt ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				break;
			case 'select':
				printf( '<select id="%s" name="%s"%s%s><option value="">%s</option>', esc_attr( $fid ), esc_attr( $name ), $req, $descby, esc_html__( 'Choose an option', 'corelabs-product-options' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( (array) $f['options'] as $opt ) {
					$opt_label = FieldOptions::label( $opt );
					$sel       = ( $opt_label === $default ) ? ' selected' : '';
					printf( '<option value="%s"%s>%s</option>', esc_attr( $opt_label ), $sel, esc_html( self::option_text( $f, $opt ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</select>';
				break;
			case 'swatch':
				echo '<div class="apo-swatches">';
				foreach ( (array) $f['options'] as $opt ) {
					$opt_label = FieldOptions::label( $opt );
					$opt_text  = self::option_text( $f, $opt );
					$opt_color = is_array( $opt ) ? (string) ( $opt['color'] ?? '#cccccc' ) : '#cccccc';
					$chk       = ( $opt_label === $default ) ? ' checked' : '';
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- label/name/color escaped via esc_attr; $rreq/$chk are internal constant attribute fragments.
					printf(
						'<label class="apo-swatch" title="%6$s"><input type="radio" name="%2$s" value="%1$s"%8$s%3$s%5$s aria-label="%6$s" /><span class="apo-swatch__dot" style="background-color:%4$s"></span><span class="apo-swatch__label">%7$s</span></label>',
						esc_attr( $opt_label ),
						esc_attr( $name ),
						$rreq,
						esc_attr( $opt_color ),
						$chk,
						esc_attr( $opt_text ),
						esc_html( $opt_text ),
						self::gallery_image_attrs( $opt )
					);
					// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</div>';
				break;
			case 'quantity':
				$min = ( '' !== (string) ( $f['min'] ?? '' ) ) ? sprintf( ' min="%s"', esc_attr( (string) $f['min'] ) ) : ' min="0"';
				$max = ( '' !== (string) ( $f['max'] ?? '' ) ) ? sprintf( ' max="%s"', esc_attr( (string) $f['max'] ) ) : '';
				$val = ( '' !== $default ) ? esc_attr( $default ) : '0';
				echo '<span class="apo-qty">';
				echo '<button type="button" class="apo-qty__btn" data-apo-step="-1" aria-hidden="true" tabindex="-1">−</button>';
				printf( '<input type="number" id="%s" name="%s" inputmode="numeric" step="1"%s%s%s%s value="%s" />', esc_attr( $fid ), esc_attr( $name ), $req, $min, $max, $descby, $val ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<button type="button" class="apo-qty__btn" data-apo-step="1" aria-hidden="true" tabindex="-1">＋</button>';
				echo '</span>';
				break;
			case 'image_swatch':
				echo '<div class="apo-swatches apo-swatches--image">';
				foreach ( (array) $f['options'] as $opt ) {
					$opt_label = FieldOptions::label( $opt );
					$opt_text  = self::option_text( $f, $opt );
					$opt_image = is_array( $opt ) ? (string) ( $opt['image'] ?? '' ) : '';
					$chk       = ( $opt_label === $default ) ? ' checked' : '';
					// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- all parts escaped below; $rreq/$chk internal fragments.
					printf(
						'<label class="apo-swatch apo-swatch--image" title="%6$s"><input type="radio" name="%2$s" value="%1$s"%8$s%3$s%5$s aria-label="%6$s" />%4$s<span class="apo-swatch__label">%7$s</span></label>',
						esc_attr( $opt_label ),
						esc_attr( $name ),
						$rreq,
						'' !== $opt_image ? '<img class="apo-swatch__img" src="' . esc_url( $opt_image ) . '" alt="" />' : '<span class="apo-swatch__dot"></span>',
						$chk,
						esc_attr( $opt_text ),
						esc_html( $opt_text ),
						self::gallery_image_attrs( $opt )
					);
					// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				echo '</div>';
				break;
			case 'file':
				$maxf = min( 10, max( 1, (int) ( $f['maxFiles'] ?? 1 ) ) );
				$mult = $maxf > 1 ? sprintf( ' multiple data-apo-max-files="%d"', $maxf ) : '';
				echo '<span class="apo-file">';
				printf( '<input type="hidden" name="%s" value="" />', esc_attr( $name ) );
				printf( '<input type="file" id="%s" class="apo-file-picker"%s%s%s />', esc_attr( $fid ), $req, $mult, $descby ); // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<span class="apo-file-list"></span>';
				echo '<span class="apo-file-status" aria-live="polite"></span>';
				echo '</span>';
				break;
			case 'price':
				printf( '<input type="hidden" name="%s" value="yes" />', esc_attr( $name ) );
				if ( 'formula' !== ( $f['priceMode'] ?? 'fixed' ) && (float) ( $f['price'] ?? 0 ) > 0 ) {
					// Formula surcharges show live in the breakdown box instead.
					printf( '<span class="apo-fee">+%s</span>', esc_html( self::shopper_money( (float) $f['price'] ) ) );
				}
				break;
			default: // text
				$ml  = ! empty( $f['maxLength'] ) ? sprintf( ' maxlength="%d"', (int) $f['maxLength'] ) : '';
				$val = ( '' !== $default ) ? sprintf( ' value="%s"', esc_attr( $default ) ) : '';
				printf( '<input type="text" id="%s" name="%s"%s%s%s%s%s />', esc_attr( $fid ), esc_attr( $name ), $req, $ph, $ml, $descby, $val ); // phpcs:ignore WordPress.Security.EscapeOutput
				if ( '' !== $ml ) {
					echo '<span class="apo-counter" data-apo-counter aria-live="polite" aria-atomic="true"></span>';
				}
		}
	}
}
