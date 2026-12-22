import { useBlockProps } from '@wordpress/block-editor';
import { getBlockType } from '@wordpress/blocks';
import { Disabled, Placeholder } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * Edit component for blocks whose whole output comes from render.php.
 *
 * A block that describes a post has nothing to show in the template editor, where there is no
 * post yet, so its name stands in for it.
 *
 * @param {string} name Block name.
 * @return {(props: Object) => Object} Component for the `edit` setting.
 */
export const serverPreview = ( name ) =>
	function ServerPreview( { attributes, context } ) {
		const { title, usesContext } = getBlockType( name );
		const lacksPost = usesContext.includes( 'postId' ) && ! context.postId;

		return (
			<div { ...useBlockProps() }>
				{ lacksPost ? (
					<Placeholder label={ title } />
				) : (
					<Disabled>
						<ServerSideRender
							block={ name }
							attributes={ attributes }
							urlQueryArgs={
								context.postId
									? { post_id: context.postId }
									: {}
							}
						/>
					</Disabled>
				) }
			</div>
		);
	};
