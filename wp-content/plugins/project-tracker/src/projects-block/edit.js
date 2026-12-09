import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	ColorPicker,
	Disabled,
	PanelBody,
	SelectControl,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { ServerSideRender } from '@wordpress/server-side-render';
import { decodeEntities } from '@wordpress/html-entities';
import metadata from './block.json';
import './editor.scss';

/**
 * Configures project display and filtering in the Site Editor.
 *
 * @param {Object}                       props               Block editor props.
 * @param {Object}                       props.attributes    Current block attributes.
 * @param {(attributes: Object) => void} props.setAttributes Updates block attributes.
 * @return {Element} Block editor controls and preview.
 */
export default function Edit( { attributes, setAttributes } ) {
	const [ projects, setProjects ] = useState( [] );
	const [ projectsError, setProjectsError ] = useState( '' );
	const [ terms, setTerms ] = useState( [] );
	const [ termsError, setTermsError ] = useState( '' );
	const taxonomy = attributes.filterTaxonomy || '';
	const isArchiveMode = attributes.displayMode === 'archive';

	useEffect( () => {
		let isCurrentRequest = true;

		wp.apiFetch( { path: '/wp/v2/project?per_page=100' } )
			.then( ( fetchedProjects ) => {
				if ( isCurrentRequest ) {
					setProjects( fetchedProjects );
					setProjectsError( '' );
				}
			} )
			.catch( () => {
				if ( isCurrentRequest ) {
					setProjectsError(
						__( 'Could not load projects.', 'project-tracker' )
					);
				}
			} );

		return () => {
			isCurrentRequest = false;
		};
	}, [] );

	useEffect( () => {
		setTerms( [] );
		setTermsError( '' );

		const taxonomyEndpoints = {
			project_category: '/wp/v2/project_category?per_page=100',
			project_status: '/wp/v2/project_status?per_page=100',
		};
		const endpoint = taxonomyEndpoints[ taxonomy ];

		if ( ! isArchiveMode || ! endpoint ) {
			return undefined;
		}

		let isCurrentRequest = true;

		wp.apiFetch( { path: endpoint } )
			.then( ( fetchedTerms ) => {
				if ( isCurrentRequest ) {
					setTerms( fetchedTerms );
					setTermsError( '' );
				}
			} )
			.catch( () => {
				if ( isCurrentRequest ) {
					setTermsError(
						__(
							'Could not load terms for this taxonomy.',
							'project-tracker'
						)
					);
				}
			} );

		return () => {
			isCurrentRequest = false;
		};
	}, [ isArchiveMode, taxonomy ] );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __(
						'Project Display Settings',
						'project-tracker'
					) }
					initialOpen={ true }
				>
					<SelectControl
						label={ __( 'Select Display Mode', 'project-tracker' ) }
						value={ attributes.displayMode || 'list' }
						options={ [
							{
								label: __(
									'List all Projects',
									'project-tracker'
								),
								value: 'list',
							},
							{
								label: __(
									'Display single Project',
									'project-tracker'
								),
								value: 'single',
							},
							{
								label: __(
									'Filter projects by taxonomy',
									'project-tracker'
								),
								value: 'archive',
							},
						] }
						onChange={ ( displayMode ) => {
							setAttributes( { displayMode } );
						} }
					/>

					{ attributes.displayMode === 'single' && (
						<SelectControl
							label={ __(
								'Select Project to Display',
								'project-tracker'
							) }
							value={ attributes.projectId || '' }
							options={ [
								{
									label: __(
										'Choose a project',
										'project-tracker'
									),
									value: '',
								},
								...projects.map( ( project ) => ( {
									label: decodeEntities(
										project.title.rendered
									),
									value: String( project.id ),
								} ) ),
							] }
							onChange={ ( projectId ) =>
								setAttributes( { projectId } )
							}
							help={ projectsError || undefined }
						/>
					) }

					{ isArchiveMode && (
						<>
							<SelectControl
								label={ __(
									'Select a taxonomy to filter projects by',
									'project-tracker'
								) }
								value={ taxonomy }
								options={ [
									{
										label: __(
											'Choose a taxonomy',
											'project-tracker'
										),
										value: '',
									},
									{
										label: __(
											'Project Category',
											'project-tracker'
										),
										value: 'project_category',
									},
									{
										label: __(
											'Project Status',
											'project-tracker'
										),
										value: 'project_status',
									},
								] }
								onChange={ ( filterTaxonomy ) =>
									setAttributes( {
										filterTaxonomy,
										filterTermId: '',
									} )
								}
							/>

							{ taxonomy && (
								<SelectControl
									label={ __(
										'Select filter value',
										'project-tracker'
									) }
									value={ attributes.filterTermId || '' }
									options={ [
										{
											label: __(
												'Choose a value',
												'project-tracker'
											),
											value: '',
										},
										...terms.map( ( term ) => ( {
											label: decodeEntities( term.name ),
											value: String( term.id ),
										} ) ),
									] }
									onChange={ ( filterTermId ) =>
										setAttributes( { filterTermId } )
									}
									help={ termsError || undefined }
								/>
							) }
						</>
					) }
				</PanelBody>
			</InspectorControls>

			<InspectorControls group="styles">
				<PanelBody
					title={ __( 'Project Card Appearance', 'project-tracker' ) }
				>
					<p className="components-base-control__label">
						{ __( 'Card(s) Background color', 'project-tracker' ) }
					</p>
					<ColorPicker
						color={ attributes.cardBackgroundColor }
						onChangeComplete={ ( color ) =>
							setAttributes( { cardBackgroundColor: color.hex } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...useBlockProps() }>
				<Disabled>
					<ServerSideRender
						block={ metadata.name }
						attributes={ attributes }
					/>
				</Disabled>
			</div>
		</>
	);
}
