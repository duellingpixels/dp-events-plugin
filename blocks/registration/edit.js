import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	Spinner,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

export default function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const events = useSelect(
		( select ) =>
			select( 'core' ).getEntityRecords( 'postType', 'dp_event', {
				per_page: 100,
				status: 'publish',
			} ),
		[]
	);

	const isLoading = events === null;
	const options = ( events || [] ).map( ( e ) => ( {
		label: `${ e.title.rendered || __( '(no title)', 'dp-events' ) } (#${ e.id })`,
		value: String( e.id ),
	} ) );

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Event', 'dp-events' ) }>
					{ isLoading && <Spinner /> }
					{ ! isLoading && options.length === 0 && (
						<p>
							{ __(
								'No events yet — create one first.',
								'dp-events'
							) }
						</p>
					) }
					{ ! isLoading && options.length > 0 && (
						<SelectControl
							label={ __( 'Event', 'dp-events' ) }
							value={ String( attributes.eventId || 0 ) }
							options={ [
								{
									label: __( '— Select an event —', 'dp-events' ),
									value: '0',
								},
								...options,
							] }
							onChange={ ( value ) =>
								setAttributes( {
									eventId: parseInt( value, 10 ) || 0,
								} )
							}
						/>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Event details', 'dp-events' ) }>
					<ToggleControl
						label={ __( 'Show title', 'dp-events' ) }
						checked={ !! attributes.showTitle }
						onChange={ ( v ) => setAttributes( { showTitle: v } ) }
					/>
					<ToggleControl
						label={ __( 'Show sessions', 'dp-events' ) }
						checked={ !! attributes.showSessions }
						onChange={ ( v ) => setAttributes( { showSessions: v } ) }
					/>
					<ToggleControl
						label={ __( 'Show description', 'dp-events' ) }
						checked={ !! attributes.showDescription }
						onChange={ ( v ) =>
							setAttributes( { showDescription: v } )
						}
					/>
					<ToggleControl
						label={ __( 'Show featured image', 'dp-events' ) }
						checked={ !! attributes.showImage }
						onChange={ ( v ) => setAttributes( { showImage: v } ) }
					/>
					<ToggleControl
						label={ __( 'Show spots remaining', 'dp-events' ) }
						checked={ !! attributes.showSpots }
						onChange={ ( v ) => setAttributes( { showSpots: v } ) }
					/>
					<SelectControl
						label={ __( 'Button style', 'dp-events' ) }
						value={ attributes.buttonStyle || 'primary' }
						options={ [
							{
								label: __( 'Primary (filled)', 'dp-events' ),
								value: 'primary',
							},
							{
								label: __( 'Secondary (outline)', 'dp-events' ),
								value: 'secondary',
							},
						] }
						onChange={ ( v ) =>
							setAttributes( { buttonStyle: v } )
						}
					/>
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
			{ attributes.eventId ? (
				<ServerSideRender
					block="dp-events/registration"
					attributes={ attributes }
				/>
			) : (
				<p>
					{ __(
						'Event Registration form — select an event in the sidebar',
						'dp-events'
					) }
				</p>
			) }
		</div>
	);
}
