import { shopperBreakdown, computeBreakdown, formatMoney } from '../../src/frontend/price-update';

const fields = [
	{ id: 'oil', type: 'select', label: 'Oil', price: 0, priceMode: 'fixed', condition: null, options: [ { label: 'Angelica Root', price: 7 }, { label: 'Armoise', price: 3.5 } ] },
	{ id: 'wrap', type: 'checkbox', label: 'Wrap', price: 2, priceMode: 'fixed', condition: null },
	{ id: 'care', type: 'checkbox', label: 'Care', price: 10, priceMode: 'percent', condition: null },
];
const values = { oil: 'Angelica Root', wrap: '1', care: '1' };

describe( 'shopperBreakdown', () => {
	it( 'is the plain breakdown when there is no conversion', () => {
		expect( shopperBreakdown( fields, values, 7.5, 1 ) ).toEqual( computeBreakdown( fields, values, 7.5 ) );
	} );

	it( 'converts option prices at the rate and takes percentages of the shown base', () => {
		// Store $7.50 shown as ₹622.50 at 83.
		const rows = shopperBreakdown( fields, values, 622.5, 83 );
		expect( rows.map( ( r ) => [ r.fieldId, Math.round( r.amount * 100 ) / 100 ] ) ).toEqual( [
			[ 'oil', 581 ],
			[ 'wrap', 166 ],
			[ 'care', 62.25 ],
		] );
	} );

	it( 'treats a broken rate as no conversion', () => {
		[ 0, -1, NaN, Infinity, undefined ].forEach( ( bad ) => {
			expect( shopperBreakdown( fields, values, 7.5, bad ) ).toEqual( computeBreakdown( fields, values, 7.5 ) );
		} );
	} );
} );

describe( 'formatMoney with a print-time switcher', () => {
	afterEach( () => {
		delete window.CLPO_FE;
	} );
	it( 'prints amounts as they are without one', () => {
		window.CLPO_FE = { symbol: '$', decimals: 2, position: 'left' };
		expect( formatMoney( 16.5 ) ).toBe( '$16.50' );
	} );
	it( 'converts at print time like wc_price() does', () => {
		window.CLPO_FE = { symbol: '₹', decimals: 2, position: 'left', displayRate: 83 };
		expect( formatMoney( 16.5 ) ).toBe( '₹1,369.50' );
	} );
} );
