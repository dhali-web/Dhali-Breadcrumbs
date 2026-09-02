/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { __ } from "@wordpress/i18n";

/**
 * React hook that is used to mark the block wrapper element.
 * It provides all the necessary props like the class name.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-block-editor/#useblockprops
 */
import { useSelect } from "@wordpress/data";
import { useBlockProps, InspectorControls } from "@wordpress/block-editor";
import { TextControl, PanelBody, RangeControl } from "@wordpress/components";

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * Those files can contain any CSS code that gets applied to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import "./editor.scss";

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-edit-save/#edit
 *
 * @return {Element} Element to render.
 */
export default function Edit({ attributes, setAttributes }) {
	const { crumbsSeparator = ">", separatorSpacing = 6 } = attributes;

	// Get current page title and ID from the editor store
	const { currentPostId, currentTitle } = useSelect((select) => {
		return {
			currentPostId: select("core/editor").getCurrentPostId(),
			currentTitle: select("core/editor").getEditedPostAttribute("title"),
		};
	}, []);

	// Fetch the current page record from the database to get its 'ancestors' array
	const ancestorIds = useSelect(
		(select) => {
			if (!currentPostId) return [];

			const pageRecord = select("core").getEntityRecord(
				"postType",
				"page",
				currentPostId,
			);
			return pageRecord ? pageRecord.ancestors : [];
		},
		[currentPostId],
	);

	// Fetch the actual page records for all ancestor IDs so we can get their titles
	const ancestorPages = useSelect(
		(select) => {
			if (!ancestorIds || ancestorIds.length == 0) {
				return [];
			}
			return select("core").getEntityRecords("postType", "page", {
				include: ancestorIds,
			});
		},
		[ancestorIds],
	);

	const separatorStyle = { margin: `0 ${separatorSpacing}px` };

	const separatorElement = (
		<span className="dhali-crumb-separator" style={separatorStyle}>
			{crumbsSeparator}
		</span>
	);

	return (
		<>
			<div {...useBlockProps()}>
				<InspectorControls>
					<PanelBody
						title={__("Breadcrumbs Settings", "dhali-breadcrumbs")}
						initialOpen={true}
					>
						<TextControl
							label="Separator"
							value={crumbsSeparator}
							onChange={(newSeparator) =>
								setAttributes({ crumbsSeparator: newSeparator })
							}
							help="Change the separator if desired."
						/>
						<RangeControl
							label="Separator Spacing (px)"
							value={separatorSpacing}
							onChange={(newValue) =>
								setAttributes({ separatorSpacing: newValue })
							}
							min={0}
							max={30}
						/>
					</PanelBody>
				</InspectorControls>
			</div>
			<p {...useBlockProps()}>
				{/* Static Home Link */}
				<span className="dhali-ancestor-crumb">
					<a href="#">Home</a>
				</span>
				{separatorElement}

				{/* Map through ancestors.
            Note: We reverse the array because WP returns ancestors
            from closest parent up to the top level, but breadcrumbs
            should display top-level down to closest parent!
        */}
				{ancestorPages &&
					[...ancestorPages].reverse().map((page) => (
						<span key={page.id}>
							<span className="dhali-ancestor-crumb">
								<a href="#">{page.title.rendered}</a>
							</span>
							{separatorElement}
						</span>
					))}

				{/* Current Page Title */}
				<span className="dhali-current-crumb">
					{currentTitle || __("Current Page", "dhali-breadcrumbs")}
				</span>
			</p>
		</>
	);
}
