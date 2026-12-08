import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import { ServerSideRender } from '@wordpress/server-side-render';
import metadata from './block.json';

/**
 * Renders the saved task list as a read-only editor preview.
 *
 * @param {Object} props            Block editor props.
 * @param {Object} props.attributes Block attributes.
 * @return {Element} Editor preview.
 */
export default function Edit( props ) {
	const { attributes } = props;
	return (
		<div { ...useBlockProps() }>
			<Disabled>
				<ServerSideRender
					block={ metadata.name }
					attributes={ attributes }
				/>
			</Disabled>
		</div>
	);
}
