import './style.scss';

( function () {
	document.querySelectorAll( '.dp-events-registration' ).forEach( init );

	function init( root ) {
		const statusEl = root.querySelector( '[data-role="status"]' );
		const form = root.querySelector( '[data-role="form"]' );
		const result = root.querySelector( '[data-role="result"]' );
		const capUrl = root.dataset.capacityRest;
		const restUrl = root.dataset.rest;
		const showSpots = root.dataset.showSpots !== '0';
		// Start from the page-rendered nonce (minted as the real current user). Sending it
		// on the capacity GET preserves a logged-in user's identity so the fresh nonce minted
		// there matches them; for guests core ignores it. Falls back to it if the GET fails.
		let nonce = root.dataset.nonce || '';

		// Hydrate live capacity + fresh nonce (bypasses page cache).
		fetch( capUrl, {
			credentials: 'same-origin',
			headers: nonce ? { 'X-WP-Nonce': nonce } : {},
		} )
			.then( ( r ) => r.json() )
			.then( ( data ) => {
				if ( data.nonce ) nonce = data.nonce;
				if ( data.state === 'closed' ) {
					statusEl.textContent = 'Registration is closed.';
					if ( form ) form.hidden = true;
				} else if ( data.state === 'full' ) {
					statusEl.textContent =
						'This event is full — join the waitlist below.';
					if ( form ) form.hidden = false;
				} else if ( data.spots_left !== null ) {
					statusEl.textContent = showSpots
						? data.spots_left + ' spots left.'
						: '';
				}
			} )
			.catch( () => {} );

		if ( ! form ) return;

		form.addEventListener( 'submit', function ( event ) {
			event.preventDefault();
			const formData = new FormData( form );
			const answers = {};
			for ( const [ key, value ] of formData.entries() ) {
				const match = key.match( /^answers\[(.+)\]$/ );
				if ( match ) answers[ match[ 1 ] ] = value;
			}
			const payload = {
				event_id: parseInt( root.dataset.eventId, 10 ),
				first_name: formData.get( 'first_name' ) || '',
				last_name: formData.get( 'last_name' ) || '',
				email: formData.get( 'email' ) || '',
				subscribe: formData.get( 'subscribe' ) === '1',
				hp: formData.get( 'hp' ) || '',
				turnstile_token: formData.get( 'cf-turnstile-response' ) || '',
				answers,
			};

			fetch( restUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': nonce,
				},
				body: JSON.stringify( payload ),
			} )
				.then( ( r ) => r.json().then( ( body ) => ( { ok: r.ok, body } ) ) )
				.then( ( { ok, body } ) => {
					if ( ok ) {
						const confirmUrl = root.dataset.confirmationUrl;
						if ( confirmUrl ) {
							window.location.href = confirmUrl;
							return;
						}
						form.hidden = true;
						result.hidden = false;
						result.textContent = body.message;
						return;
					}
					result.hidden = false;
					if ( body.fields ) {
						result.textContent = Object.values( body.fields ).join( ' ' );
					} else {
						result.textContent =
							body.message || 'Something went wrong, please try again.';
					}
				} )
				.catch( () => {
					result.hidden = false;
					result.textContent = 'Network error, please try again.';
				} );
		} );
	}
} )();
