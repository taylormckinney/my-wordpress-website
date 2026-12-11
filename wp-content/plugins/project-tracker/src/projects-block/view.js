const projects = document.querySelectorAll( '.project-card' );

for ( const project of projects ) {
	const permalink = project.querySelector( '.project-title a[href]' );

	if ( ! permalink ) {
		continue;
	}

	project.addEventListener( 'click', ( event ) => {
		if ( permalink.contains( event.target ) ) {
			return;
		}

		window.location.href = permalink.href;
	} );
}
