import { useEntityProp } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';

export const useCurrentPostType = () =>
	useSelect( ( select ) => select( editorStore ).getCurrentPostType(), [] );

/**
 * The fields of the post being edited.
 *
 * @param {string} postType Post type the fields belong to.
 * @return {Array} Field values and a function that changes one of them.
 */
export const useFields = ( postType ) => {
	const [ fields, setFields ] = useEntityProp( 'postType', postType, 'meta' );
	const setField = ( name, content ) =>
		setFields( { ...fields, [ name ]: content } );
	return [ fields ?? {}, setField ];
};
