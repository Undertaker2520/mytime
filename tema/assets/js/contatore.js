/**
 * Numeri grandi (pattern "Numeri"): contano da 0 al valore scritto nell'editor quando entrano nello schermo.
 * Solo le cifre intere ("8"); un testo come "1° ott" resta fermo. Con "riduci movimento" non succede niente.
 */
( () => {
	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}
	const durata = 1200;

	const conta = ( numero, fine ) => {
		const inizio = performance.now();
		const passo = ( ora ) => {
			const t = Math.min( ( ora - inizio ) / durata, 1 );
			numero.textContent = String( Math.round( fine * ( 1 - Math.pow( 1 - t, 3 ) ) ) ); // rallenta verso la fine
			if ( t < 1 ) {
				requestAnimationFrame( passo );
			}
		};
		requestAnimationFrame( passo );
	};

	const osservatore = new IntersectionObserver(
		( voci ) => voci.forEach( ( v ) => {
			if ( v.isIntersecting ) {
				osservatore.unobserve( v.target );
				conta( v.target.firstChild, parseInt( v.target.lastChild.textContent, 10 ) );
			}
		} ),
		{ threshold: 0.6 }
	);

	document.querySelectorAll( '.mt-numero-cifra' ).forEach( ( el ) => {
		const valore = el.textContent.trim();
		if ( ! /^\d+$/.test( valore ) ) {
			return;
		}
		// Il numero che conta è nascosto ai lettori di schermo, che leggono subito il valore finale.
		const numero = document.createElement( 'span' );
		numero.setAttribute( 'aria-hidden', 'true' );
		numero.textContent = '0';
		const finale = document.createElement( 'span' );
		finale.className = 'screen-reader-text';
		finale.textContent = valore;
		el.replaceChildren( numero, finale );
		osservatore.observe( el );
	} );
} )();
