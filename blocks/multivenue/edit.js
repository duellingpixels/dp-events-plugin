import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, ToggleControl, Spinner } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

export default function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const [ parents, setParents ] = useState( null );

	useEffect( () => {
		apiFetch( { path: '/dp-events/v1/multivenue-parents' } )
			.then( ( list ) => setParents( list || [] ) )
			.catch( () => setParents( [] ) );
	}, [] );

	const options = [ { label: __( 'Select a multi-venue event…', 'dp-events' ), value: 0 } ].concat(
		( parents || [] ).map( ( p ) => ( { label: p.title, value: p.id } ) )
	);

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Event', 'dp-events' ) }>
					{ parents === null ? (
						<Spinner />
					) : (
						<SelectControl
							label={ __( 'Multi-venue event', 'dp-events' ) }
							value={ attributes.parentId }
							options={ options }
							onChange={ ( v ) => setAttributes( { parentId: parseInt( v, 10 ) } ) }
						/>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Display', 'dp-events' ) } initialOpen={ false }>
					<ToggleControl label={ __( 'Show title', 'dp-events' ) } checked={ attributes.showTitle }
						onChange={ ( v ) => setAttributes( { showTitle: v } ) } />
					<ToggleControl label={ __( 'Show description', 'dp-events' ) } checked={ attributes.showDescription }
						onChange={ ( v ) => setAttributes( { showDescription: v } ) } />
					<ToggleControl label={ __( 'Show image', 'dp-events' ) } checked={ attributes.showImage }
						onChange={ ( v ) => setAttributes( { showImage: v } ) } />
					<ToggleControl label={ __( 'Show spots left', 'dp-events' ) } checked={ attributes.showSpots }
						onChange={ ( v ) => setAttributes( { showSpots: v } ) } />
					<ToggleControl label={ __( 'Show location detail (address / Virtual)', 'dp-events' ) } checked={ attributes.showLocationDetail }
						onChange={ ( v ) => setAttributes( { showLocationDetail: v } ) } />
					<SelectControl
						label={ __( 'Button style', 'dp-events' ) }
						value={ attributes.buttonStyle || 'primary' }
						options={ [
							{ label: __( 'Primary (filled)', 'dp-events' ), value: 'primary' },
							{ label: __( 'Secondary (outline)', 'dp-events' ), value: 'secondary' },
						] }
						onChange={ ( v ) => setAttributes( { buttonStyle: v } ) } />
				</PanelBody>
				<PanelBody title={ __( 'Registration', 'dp-events' ) } initialOpen={ false }>
					<TextControl
						label={ __( 'Confirmation page URL', 'dp-events' ) }
						help={ __( 'Redirect here after a successful registration. Leave blank to show an inline message.', 'dp-events' ) }
						value={ attributes.confirmationUrl || '' }
						onChange={ ( v ) => setAttributes( { confirmationUrl: v } ) }
						type="url"
						placeholder="https://"
					/>
				</PanelBody>
			</InspectorControls>
			{ attributes.parentId ? (
				<ServerSideRender block="dp-events/multivenue-registration" attributes={ attributes } />
			) : (
				<p>{ __( 'Select a multi-venue event in the sidebar.', 'dp-events' ) }</p>
			) }
		</div>
	);
}
