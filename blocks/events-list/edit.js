import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, RangeControl, ToggleControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { __ } from '@wordpress/i18n';

export default function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Events', 'dp-events' ) }>
					<SelectControl
						label={ __( 'Show', 'dp-events' ) }
						value={ attributes.scope }
						options={ [
							{ label: __( 'Upcoming', 'dp-events' ), value: 'upcoming' },
							{ label: __( 'Past', 'dp-events' ), value: 'past' },
							{ label: __( 'All', 'dp-events' ), value: 'all' },
						] }
						onChange={ ( v ) => setAttributes( { scope: v } ) }
					/>
					<RangeControl
						label={ __( 'Number of events', 'dp-events' ) }
						min={ 1 } max={ 24 }
						value={ attributes.count }
						onChange={ ( v ) => setAttributes( { count: v } ) }
					/>
					<RangeControl
						label={ __( 'Columns', 'dp-events' ) }
						min={ 1 } max={ 4 }
						value={ attributes.columns }
						onChange={ ( v ) => setAttributes( { columns: v } ) }
					/>
					<ToggleControl
						label={ __( 'Show featured image', 'dp-events' ) }
						checked={ attributes.showFeaturedImage }
						onChange={ ( v ) => setAttributes( { showFeaturedImage: v } ) }
					/>
					<ToggleControl
						label={ __( 'Show location', 'dp-events' ) }
						checked={ attributes.showLocation }
						onChange={ ( v ) => setAttributes( { showLocation: v } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<ServerSideRender block="dp-events/events-list" attributes={ attributes } />
		</div>
	);
}
