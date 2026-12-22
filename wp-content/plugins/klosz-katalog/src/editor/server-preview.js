import { useBlockProps } from '@wordpress/block-editor';
import { Disabled } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Edit component for blocks whose whole output comes from render.php.
 *
 * @param {string} name Block name.
 * @return {(props: Object) => Object} Component for the `edit` setting.
 */
export const serverPreview = ( name ) =>
	function ServerPreview( { attributes, context } ) {
		return (
			<div { ...useBlockProps() }>
				<Disabled>
					<ServerSideRender
						block={ name }
						attributes={ attributes }
						urlQueryArgs={
							context.postId ? { post_id: context.postId } : {}
						}
					/>
				</Disabled>
			</div>
		);
	};
