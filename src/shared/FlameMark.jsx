import { useState } from '@wordpress/element';

let markSeq = 0;

/**
 * The alovio mark (Alovio Design System, Logos): the candle flame in its
 * vertical gradient with the flame-core inside, on the brand's 64-unit grid.
 * It sits next to the product name on the coal header, so no tile behind it.
 * The paths are the brand's own: never redraw or stretch them.
 *
 * @param {{size?: number, className?: string}} props
 */
export default function FlameMark( { size = 24, className = 'clpo-flame' } ) {
	// Each copy needs its own gradient id: a shared one breaks when the first
	// copy on the page is hidden.
	const [ id ] = useState( () => 'clpo-mark-' + ++markSeq );
	return (
		<svg
			className={ className }
			width={ size }
			height={ size }
			viewBox="0 0 64 64"
			aria-hidden="true"
			focusable="false"
		>
			<defs>
				<linearGradient id={ id } x1="0" y1="1" x2="0" y2="0">
					<stop offset="0" stopColor="#f97316" />
					<stop offset="1" stopColor="#fbbf24" />
				</linearGradient>
			</defs>
			<path
				fill={ `url(#${ id })` }
				d="M32 2 C32 9 36 13 41 18 C47 24 51 31 51 40 A19 19 0 0 1 13 40 C13 31 17 24 23 18 C28 13 32 9 32 2 Z"
			/>
			<path
				fill="#fde68a"
				d="M32 27 C32 32 36 35 38.5 38 C40.5 40.3 41.5 42.5 41.5 45 A9.5 9.5 0 0 1 22.5 45 C22.5 42.5 23.5 40.3 25.5 38 C28 35 32 32 32 27 Z"
			/>
		</svg>
	);
}
