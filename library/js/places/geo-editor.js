/**
 * Places in the block editor (library/places/admin.php): after a post is saved, one note
 * per place of the post whose spot on the map is still waiting (being looked up, a
 * suggestion to confirm, or nothing found), with a link to the place. Places are mostly
 * made here, in the tag box; the admin notice that asks for the answer is not shown in
 * the block editor. Each place and state is told once per editor session.
 */
( function () {
	var cfg = window.tiagsspacePlacesEditor;
	if ( ! cfg || ! window.wp || ! wp.data ) {
		return;
	}
	var editor = wp.data.select( 'core/editor' );
	var told = {};
	var wasSaving = false;

	function check() {
		var body = new FormData();
		body.set( 'action', 'tiagsspace_place_geo_post_places' );
		body.set( '_nonce', cfg.nonce );
		body.set( 'post', String( editor.getCurrentPostId() ) );
		fetch( cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( ! res || ! res.success ) {
					return;
				}
				( res.data.places || [] ).forEach( function ( p ) {
					var key = p.id + ':' + p.status;
					if ( told[ key ] || ! cfg.words[ p.status ] ) {
						return;
					}
					told[ key ] = true;
					wp.data.dispatch( 'core/notices' ).createNotice( 'info', cfg.words[ p.status ].replace( '%s', p.name ), {
						id: 'tiagsspace-place-geo-' + p.id,
						isDismissible: true,
						actions: [ { label: cfg.words.open, url: p.edit } ]
					} );
				} );
			} )
			.catch( function () {} );
	}

	wp.data.subscribe( function () {
		var saving = editor.isSavingPost() && ! editor.isAutosavingPost();
		if ( wasSaving && ! saving && editor.didPostSaveRequestSucceed() ) {
			check();
		}
		wasSaving = saving;
	} );
} )();
