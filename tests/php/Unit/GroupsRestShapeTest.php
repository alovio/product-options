<?php
declare( strict_types=1 );

namespace CoreLabs\ProductOptions\Tests\Unit;

use CoreLabs\ProductOptions\Admin\GroupsRestController;

final class GroupsRestShapeTest extends TestCase {

	private function group( array $overrides = array() ): array {
		return array_merge(
			array(
				'id'         => 7,
				'title'      => 'Gift options',
				'status'     => 'publish',
				'fields'     => array(
					array( 'id' => 'a', 'type' => 'checkbox', 'label' => 'Wrap', 'price' => 8, 'priceMode' => 'fixed' ),
					array( 'id' => 'b', 'type' => 'text', 'label' => 'Note', 'price' => 0, 'priceMode' => 'fixed' ),
					array( 'id' => 'c', 'type' => 'price', 'label' => 'Fee', 'price' => 0, 'priceMode' => 'fixed' ),
				),
				'assignment' => array( 'mode' => 'all', 'ids' => array() ),
				'priority'   => 10,
			),
			$overrides
		);
	}

	public function test_summarize_all_mode(): void {
		$s = GroupsRestController::summarize( $this->group() );
		$this->assertSame( 7, $s['id'] );
		$this->assertSame( 'Gift options', $s['title'] );
		$this->assertSame( 'publish', $s['status'] );
		$this->assertSame( 3, $s['field_count'] );
		$this->assertSame( 2, $s['priced_count'] ); // price>0 (a) + type price (c)
		$this->assertSame( 'All products', $s['assignment_summary'] );
		$this->assertSame( 10, $s['priority'] );
	}

	public function test_priced_count_includes_option_priced_and_formula_fields(): void {
		$s = GroupsRestController::summarize(
			array(
				'fields' => array(
					array( 'id' => 'plain', 'type' => 'select', 'price' => 0, 'options' => array( 'S', 'M' ) ),
					array( 'id' => 'sizes', 'type' => 'select', 'price' => 0, 'options' => array( array( 'label' => '50x70', 'price' => 799 ) ) ),
					array( 'id' => 'calc', 'type' => 'number', 'price' => 0, 'priceMode' => 'formula', 'formula' => '{a}*2' ),
				),
			)
		);
		// 'plain' has neither a field price nor priced options; the other two do.
		$this->assertSame( 2, $s['priced_count'] );
	}

	public function test_summarize_categories_and_products(): void {
		$cats = GroupsRestController::summarize( $this->group( array( 'assignment' => array( 'mode' => 'categories', 'ids' => array( 1, 2, 3 ) ) ) ) );
		$this->assertSame( '3 categories', $cats['assignment_summary'] );

		$one = GroupsRestController::summarize( $this->group( array( 'assignment' => array( 'mode' => 'products', 'ids' => array( 9 ) ) ) ) );
		$this->assertSame( '1 product', $one['assignment_summary'] );
	}

	public function test_parse_ids(): void {
		$this->assertSame( array( 1, 2 ), GroupsRestController::parse_ids( '1, 2,x,2,-4,0' ) );
		$this->assertSame( array(), GroupsRestController::parse_ids( null ) );
		$this->assertSame( array(), GroupsRestController::parse_ids( '' ) );
		$this->assertCount( 100, GroupsRestController::parse_ids( implode( ',', range( 1, 150 ) ) ) );
	}

	public function test_product_item_names_status_only_when_not_published(): void {
		$this->assertSame(
			array( 'id' => 5, 'name' => 'Ring', 'status' => '' ),
			GroupsRestController::product_item( 5, 'Ring', 'publish', 'Published' )
		);
		$this->assertSame(
			array( 'id' => 6, 'name' => 'Ring', 'status' => 'Draft' ),
			GroupsRestController::product_item( 6, 'Ring', 'draft', 'Draft' )
		);
	}

	private function stub_product_search( array &$seen ): void {
		\Brain\Monkey\Functions\when( 'get_posts' )->alias(
			static function ( $args ) use ( &$seen ) {
				$seen = $args;
				return array(
					(object) array( 'ID' => 11, 'post_title' => 'Ring', 'post_status' => 'draft' ),
					(object) array( 'ID' => 10, 'post_title' => 'Band', 'post_status' => 'publish' ),
				);
			}
		);
		\Brain\Monkey\Functions\when( 'get_post_status_object' )->alias(
			static function ( $s ) {
				return (object) array( 'label' => 'draft' === $s ? 'Draft' : 'Published' );
			}
		);
		\Brain\Monkey\Functions\when( 'rest_ensure_response' )->returnArg( 1 );
	}

	private function request( array $params ): object {
		return new class( $params ) {
			private $p;
			public function __construct( array $p ) {
				$this->p = $p;
			}
			public function get_param( $k ) {
				return $this->p[ $k ] ?? null;
			}
		};
	}

	private function controller(): GroupsRestController {
		return ( new \ReflectionClass( GroupsRestController::class ) )->newInstanceWithoutConstructor();
	}

	public function test_product_search_finds_drafts_and_marks_them(): void {
		$seen = array();
		$this->stub_product_search( $seen );
		$out = $this->controller()->search_products( $this->request( array( 'q' => 'ring' ) ) );

		$this->assertSame( 'ring', $seen['s'] );
		$this->assertContains( 'draft', $seen['post_status'] );
		$this->assertContains( 'pending', $seen['post_status'] );
		$this->assertContains( 'private', $seen['post_status'] );
		$this->assertContains( 'future', $seen['post_status'] );
		$this->assertNotContains( 'trash', $seen['post_status'] );
		$this->assertSame(
			array(
				array( 'id' => 11, 'name' => 'Ring', 'status' => 'Draft' ),
				array( 'id' => 10, 'name' => 'Band', 'status' => '' ),
			),
			$out
		);
	}

	public function test_product_search_include_looks_up_ids_not_text(): void {
		$seen = array();
		$this->stub_product_search( $seen );
		$this->controller()->search_products( $this->request( array( 'q' => 'ignored', 'include' => '11,10' ) ) );

		$this->assertSame( array( 11, 10 ), $seen['post__in'] );
		$this->assertSame( 'post__in', $seen['orderby'] );
		$this->assertSame( 2, $seen['numberposts'] );
		$this->assertArrayNotHasKey( 's', $seen );
	}
}
