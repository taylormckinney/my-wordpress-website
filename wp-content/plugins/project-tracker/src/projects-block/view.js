const projectBlocks = document.querySelectorAll(
	'.wp-block-project-tracker-projects-block'
);

for ( const projectBlock of projectBlocks ) {
	const projects = projectBlock.querySelectorAll( '.project-card' );
	const filters = projectBlock.querySelector( '.projects-filters' );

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

	if ( ! filters ) {
		continue;
	}

	const selectedFilters = {
		status: '',
		category: '',
	};

	const updateProjects = () => {
		for ( const project of projects ) {
			const statuses = ( project.dataset.projectStatuses || '' ).split(
				' '
			);
			const categories = (
				project.dataset.projectCategories || ''
			).split( ' ' );
			const matchesStatus =
				! selectedFilters.status ||
				statuses.includes( selectedFilters.status );
			const matchesCategory =
				! selectedFilters.category ||
				categories.includes( selectedFilters.category );

			project.hidden = ! matchesStatus || ! matchesCategory;
		}
	};

	filters.addEventListener( 'click', ( event ) => {
		const button = event.target.closest( 'button[data-filter-value]' );

		if ( ! button || ! filters.contains( button ) ) {
			return;
		}

		const group = button.closest( '[data-filter-group]' );
		const groupName = group.dataset.filterGroup;

		selectedFilters[ groupName ] = button.dataset.filterValue;

		for ( const groupButton of group.querySelectorAll(
			'button[data-filter-value]'
		) ) {
			groupButton.setAttribute(
				'aria-pressed',
				String( groupButton === button )
			);
		}

		updateProjects();
	} );
}
