( function () {
	function cloneLast( containerId ) {
		const container = document.getElementById( containerId );
		if ( ! container ) return;
		const rows = container.children;
		const last = rows[ rows.length - 1 ];
		const clone = last.cloneNode( true );
		const next = rows.length;
		clone.querySelectorAll( 'input, select' ).forEach( ( field ) => {
			if ( field.name ) field.name = field.name.replace( /\[\d+\]/, '[' + next + ']' );
			if ( field.type === 'checkbox' ) field.checked = false;
			else field.value = '';
		} );
		container.appendChild( clone );
	}
	document.addEventListener( 'click', function ( event ) {
		if ( event.target.dataset.action === 'add-session' ) cloneLast( 'dp-sessions' );
		if ( event.target.dataset.action === 'add-question' ) cloneLast( 'dp-questions' );
	} );
} )();

(function () {
  const hub = document.querySelector('.dp-locations-hub');
  if (!hub) return;
  const btn = hub.querySelector('.dp-add-location');
  const titleInput = hub.querySelector('.dp-new-location-title');
  if (!btn) return;
  btn.addEventListener('click', function () {
    const body = new URLSearchParams();
    body.set('action', 'dp_events_add_location');
    body.set('nonce', hub.dataset.nonce);
    body.set('parent_id', hub.dataset.parent);
    body.set('title', titleInput ? titleInput.value : '');
    btn.disabled = true;
    fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body })
      .then((r) => r.json())
      .then((res) => {
        btn.disabled = false;
        if (res && res.success && res.data && res.data.edit_url) {
          window.open(res.data.edit_url, '_blank');
          if (titleInput) titleInput.value = '';
          window.location.reload();
        } else {
          window.alert('Could not add location.');
        }
      })
      .catch(function () { btn.disabled = false; window.alert('Could not add location.'); });
  });
})();
