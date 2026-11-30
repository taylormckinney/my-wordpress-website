/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { useDispatch, useSelect } from '@wordpress/data';
import ServerSideRender from '@wordpress/server-side-render';
import {
	Button,
	Dashicon,
	PanelBody,
	SelectControl,
	TextareaControl,
	TextControl,
	Disabled,
} from '@wordpress/components';
import metadata from './block.json';
import './editor.scss';

const PRIORITY_OPTIONS = [
	{ label: __( 'Low', 'project-tracker' ), value: 'low' },
	{ label: __( 'Medium', 'project-tracker' ), value: 'medium' },
	{ label: __( 'High', 'project-tracker' ), value: 'high' },
	{ label: __( 'Critical', 'project-tracker' ), value: 'critical' },
];

const CATEGORY_OPTIONS = [
	{ label: __( 'Stretch goal', 'project-tracker' ), value: 'stretch goal' },
	{ label: __( 'Planned', 'project-tracker' ), value: 'planned' },
	{ label: __( 'In progress', 'project-tracker' ), value: 'in progress' },
];

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @param {Object} props            Block editor props.
 * @param {Object} props.attributes Block attributes.
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-edit-save/#edit
 *
 * @return {Element} Element to render.
 */
export default function Edit( props ) {
	const { attributes } = props;
	const meta = useSelect(
		( select ) =>
			select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {},
		[]
	);
	const tasksList = Array.isArray( meta.tasks ) ? meta.tasks : [];
	const { editPost } = useDispatch( 'core/editor' );

	const saveTasks = ( tasks ) => {
		editPost( {
			meta: {
				...meta,
				tasks,
			},
		} );
	};

	const addTask = () => {
		const tasksCopy = [ ...tasksList ];
		tasksCopy.push( {
			title: '',
			details: '',
			completed: false,
			priority: 'low',
			category: 'stretch goal',
		} );
		saveTasks( tasksCopy );
	};

	const updateTask = ( index, field, newValue ) => {
		const tasksCopy = [ ...tasksList ];
		tasksCopy[ index ] = {
			...tasksCopy[ index ],
			[ field ]: newValue,
		};
		saveTasks( tasksCopy );
	};

	const removeTask = ( index ) => {
		const tasksCopy = tasksList.filter( ( _, i ) => i !== index );
		saveTasks( tasksCopy );
	};

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody
					title={ __( 'Tasks', 'project-tracker' ) }
					initialOpen={ true }
				>
					{ tasksList.map( ( task, index ) => (
						<PanelBody
							className="project-task-card"
							title={
								task.title ||
								`${ __( 'Task', 'project-tracker' ) } ${ index + 1 }`
							}
							initialOpen={ false }
							key={ index }
						>
							<TextControl
								label={ __( 'Title', 'project-tracker' ) }
								value={ task.title || '' }
								onChange={ ( newValue ) =>
									updateTask( index, 'title', newValue )
								}
							/>
							<TextareaControl
								label={ __( 'Details', 'project-tracker' ) }
								value={ task.details || '' }
								onChange={ ( newValue ) =>
									updateTask( index, 'details', newValue )
								}
							/>
							<SelectControl
								label={ __( 'Priority', 'project-tracker' ) }
								value={ task.priority || 'low' }
								options={ PRIORITY_OPTIONS }
								onChange={ ( newValue ) =>
									updateTask( index, 'priority', newValue )
								}
							/>
							<SelectControl
								label={ __( 'Category', 'project-tracker' ) }
								value={ task.category || 'stretch goal' }
								options={ CATEGORY_OPTIONS }
								onChange={ ( newValue ) =>
									updateTask( index, 'category', newValue )
								}
							/>
							<Button
								isDestructive
								onClick={ () => removeTask( index ) }
								aria-label={ __(
									'Remove task',
									'project-tracker'
								) }
							>
								<Dashicon icon="remove" />
								{ __( 'Remove task', 'project-tracker' ) }
							</Button>
						</PanelBody>
					) ) }
					<Button variant="secondary" onClick={ addTask }>
						<Dashicon icon="insert" />
						{ __( 'Add a new task', 'project-tracker' ) }
					</Button>
				</PanelBody>
			</InspectorControls>

			<div className="project-tasks-render-preview">
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ {
							...attributes,
							previewTasks: tasksList,
							isEditorPreview: true,
						} }
					/>
				</Disabled>
			</div>
		</div>
	);
}
