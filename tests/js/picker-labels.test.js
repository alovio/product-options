import { pickerLabel, idsToLookUp } from '../../src/builder/pickerLabels';

describe( 'assignment picker labels', () => {
	it( 'shows a published product by name', () => {
		expect( pickerLabel( { id: 10, name: 'Band', status: '' } ) ).toBe( 'Band' );
	} );
	it( 'adds the status of a product that is not published', () => {
		expect( pickerLabel( { id: 11, name: 'Ring', status: 'Draft' } ) ).toBe( 'Ring (Draft)' );
	} );
	it( 'prefers a category path, falls back to the id', () => {
		expect( pickerLabel( { id: 3, name: 'Rings', path: 'Jewellery › Rings' } ) ).toBe( 'Jewellery › Rings' );
		expect( pickerLabel( { id: 9 } ) ).toBe( '#9' );
	} );
	it( 'looks up only unnamed ids, once', () => {
		const asked = new Set( [ 4 ] );
		expect( idsToLookUp( [ 1, 2, 3, 4 ], { 2: 'Named' }, asked ) ).toEqual( [ 1, 3 ] );
		expect( idsToLookUp( [], {}, new Set() ) ).toEqual( [] );
	} );
} );
