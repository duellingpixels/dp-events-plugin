import './style.scss';

( function () {
	const roots = document.querySelectorAll( '.dp-mv-registration' );
	roots.forEach( initBlock );

	function initBlock( root ) {
		let nonce = root.dataset.nonce || '';
		const restUrl = root.dataset.rest;
		const capUrl = root.dataset.capacityRest;
		const cards = root.querySelectorAll( '.dp-mv-card input[type="radio"]' );
		const panels = root.querySelectorAll( '[data-location-panel]' );

		// Disable all panel inputs initially so hidden required fields never block submit.
		setPanelsInert( panels, null );

		const showSpots = root.dataset.showSpots !== '0';

		if ( capUrl ) {
			fetch( capUrl, { credentials: 'same-origin', headers: nonce ? { 'X-WP-Nonce': nonce } : {} } )
				.then( ( r ) => r.json() )
				.then( ( data ) => {
					if ( data.nonce ) nonce = data.nonce;
					( data.locations || [] ).forEach( ( loc ) => applyStatus( root, loc, showSpots ) );
					prefillFromUrl( root, panels );
				} )
				.catch( () => { prefillFromUrl( root, panels ); } );
		}

		cards.forEach( ( radio ) => {
			radio.addEventListener( 'change', () => selectLocation( panels, parseInt( radio.value, 10 ) ) );
		} );

		root.addEventListener( 'submit', ( e ) => {
			if ( ! e.target.classList.contains( 'dp-mv-form' ) ) return;
			e.preventDefault();
			submitForm( e.target, root, restUrl, () => nonce );
		} );
	}

	function setPanelsInert( panels, activeId ) {
		panels.forEach( ( panel ) => {
			const id = parseInt( panel.dataset.locationPanel, 10 );
			const active = id === activeId;
			panel.hidden = ! active;
			const form = panel.querySelector( '.dp-mv-form' );
			if ( form ) form.hidden = ! active;
			panel.querySelectorAll( 'input, select, textarea, button' ).forEach( ( el ) => {
				el.disabled = ! active;
			} );
		} );
	}

	function selectLocation( panels, locationId ) {
		setPanelsInert( panels, locationId );
	}

	function prefillFromUrl( root, panels ) {
		const slug = new URLSearchParams( window.location.search ).get( 'location' );
		if ( ! slug ) return;
		const card = root.querySelector( '.dp-mv-card[data-location-slug="' + slug + '"]' );
		if ( ! card ) return;
		const radio = card.querySelector( 'input[type="radio"]' );
		if ( ! radio || radio.disabled ) return;
		radio.checked = true;
		selectLocation( panels, parseInt( radio.value, 10 ) );
	}

	function applyStatus( root, loc, showSpots ) {
		const card = root.querySelector( '[data-role="card-status"][data-location-id="' + loc.event_id + '"]' );
		const radio = root.querySelector( '.dp-mv-card input[value="' + loc.event_id + '"]' );
		if ( ! card ) return;
		if ( loc.state === 'closed' ) {
			card.textContent = 'Closed';
			if ( radio ) radio.disabled = true;
		} else if ( loc.state === 'full' ) {
			if ( loc.allow_waitlist ) {
				card.textContent = 'Full — join waitlist';
			} else {
				card.textContent = 'Full — closed';
				if ( radio ) radio.disabled = true;
			}
		} else if ( loc.spots_left === null ) {
			card.textContent = '';
		} else {
			card.textContent = showSpots ? ( loc.spots_left + ' spots left' ) : '';
		}
	}

	function submitForm( form, root, restUrl, getNonce ) {
		const locationId = parseInt( form.dataset.locationId, 10 );
		const result = root.querySelector( '[data-role="result"][data-location-id="' + locationId + '"]' );
		const fd = new FormData( form );
		const answers = {};
		for ( const [ key, value ] of fd.entries() ) {
			const m = key.match( /^answers\[(.+)\]$/ );
			if ( m ) answers[ m[ 1 ] ] = value;
		}
		const payload = {
			event_id: locationId,
			parent_id: parseInt( root.dataset.parentId, 10 ),
			first_name: fd.get( 'first_name' ) || '',
			last_name: fd.get( 'last_name' ) || '',
			email: fd.get( 'email' ) || '',
			subscribe: fd.get( 'subscribe' ) === '1',
			hp: fd.get( 'hp' ) || '',
			turnstile_token: fd.get( 'cf-turnstile-response' ) || '',
			answers,
		};
		fetch( restUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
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
					if ( result ) {
						form.hidden = true;
						result.hidden = false;
						result.textContent = body.message;
					}
					return;
				}
				if ( ! result ) return;
				result.hidden = false;
				if ( body.fields ) {
					result.textContent = Object.values( body.fields ).join( ' ' );
				} else {
					result.textContent = body.message || 'Something went wrong, please try again.';
				}
			} )
			.catch( () => { if ( result ) { result.hidden = false; result.textContent = 'Network error, please try again.'; } } );
	}
} )();
