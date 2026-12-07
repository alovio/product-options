/**
 * Labels for the assignment pickers (Specific products / categories). Pure —
 * testable without the DOM.
 */
import { __, sprintf } from '@wordpress/i18n';

const T = 'corelabs-product-options';

/**
 * A search row's label: the category path, else the product name, with the
 * product's status when it is not published ("Gift ring (Draft)").
 *
 * @param {{id:number, name?:string, path?:string, status?:string}} item
 * @return {string} Label.
 */
export function pickerLabel( item ) {
	const base = item.path || item.name || `#${ item.id }`;
	/* translators: 1: product name, 2: post status such as Draft or Scheduled */
	return item.status ? sprintf( __( '%1$s (%2$s)', T ), base, item.status ) : base;
}

/**
 * Ids the picker shows that have no label yet: a saved group knows only ids,
 * so these are looked up once with ?include=.
 *
 * @param {number[]}               ids
 * @param {Object<number, string>} labels
 * @param {Set<number>}            asked  ids already looked up (found or not).
 * @return {number[]} Ids to look up.
 */
export function idsToLookUp( ids, labels, asked ) {
	return ids.filter( ( id ) => ! labels[ id ] && ! asked.has( id ) );
}
