/**
 * Helper function to remove the built-in taxonomy panel for project_status in post editor, and 
 * replace it with a custom panel containing a select dropdown for allowed project statuses.
 * 
 * Note: This function is executed immediately to ensure the custom panel is registered when the 
 * script is loaded. This function is not intended to enforce any restrictions on the taxonomy or 
 * REST endpoint, but rather to provide a user-friendly interface for selecting pre-defined statuses.
 * @param {Object} wp - The WordPress global object.
 * @return {void}
 */
(function (wp) {
    const { createElement: el, useEffect, useState } = wp.element;
    const { useDispatch, useSelect } = wp.data;

    const allowedStatuses = [
        'Planned',
        'In Progress',
        'Completed',
        'On Hold',
        'Cancelled',
    ];

    /**
     * Renders the custom project status panel in the post editor sidebar.
     * @returns {JSX.Element} The rendered panel.
     */
    function ProjectStatusPanel() {
        const [terms, setTerms] = useState([]);
        const [error, setError] = useState('');

        const assignedTermIds = useSelect(
            (select) =>
                select('core/editor').getEditedPostAttribute('project_status') || [],
            []
        );
        const { editPost } = useDispatch('core/editor');

        useEffect(() => {
            // Hide Gutenberg's built-in taxonomy panel, not the taxonomy or REST endpoint.
            wp.data
                .dispatch('core/editor')
                .removeEditorPanel('taxonomy-panel-project_status');

            let isCurrent = true;

            // Fetch all project_status terms from REST API to extract term IDs for allowed statuses. 
            wp.apiFetch({ path: '/wp/v2/project_status?per_page=100' })
                .then((fetchedTerms) => {
                    if (isCurrent) {
                        setTerms(fetchedTerms);
                    }
                })
                .catch(() => {
                    if (isCurrent) {
                        setError('Could not load project statuses.');
                    }
                });

            return () => {
                isCurrent = false;
            };
        }, []);

        // Filter fetched terms to only include allowed statuses & map to SelectControl options format.
        const options = [
            { label: 'Select a status', value: '' },
            ...terms
                .filter((term) => allowedStatuses.includes(term.name))
                .map((term) => ({
                    label: term.name,
                    value: String(term.id),
                })),
        ];

        return el(
            wp.editor.PluginDocumentSettingPanel,
            { name: 'project-status', title: 'Project Status' },
            el(wp.components.SelectControl, {
                __next40pxDefaultSize: true,
                label: 'Status',
                value: String(assignedTermIds[0] || ''),
                options,
                onChange: (value) => {
                    editPost({
                        project_status: value ? [Number(value)] : [],
                    });
                },
                help: error || undefined,
            })
        );
    }

    wp.plugins.registerPlugin('project-status-panel', {
        render: ProjectStatusPanel,
    });
})(window.wp); //immediately invoked function expression (IIFE) to avoid polluting the global namespace