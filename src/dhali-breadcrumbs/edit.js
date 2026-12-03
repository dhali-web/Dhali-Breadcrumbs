import { __ } from "@wordpress/i18n";
import { useSelect } from "@wordpress/data";
import { useBlockProps, InspectorControls } from "@wordpress/block-editor";
import { TextControl, PanelBody, RangeControl, SelectControl } from "@wordpress/components";
import "./editor.scss";

export default function Edit({ attributes, setAttributes }) {
	const {
		crumbsSeparator = ">",
		separatorSpacing = 6,
		parentMode = "auto",
		parentLabel = "",
		parentUrl = "",
	} = attributes;
	const blockProps = useBlockProps();
	const { currentPostId, currentTitle, currentPostType, archiveLabel } = useSelect((select) => {
		const editor = select("core/editor");
		const postType = editor?.getCurrentPostType?.();
		const isContentType = postType && !["page", "post", "wp_template", "wp_template_part"].includes(postType);
		const type = isContentType ? select("core").getPostType(postType) : null;
		return {
			currentPostId: editor?.getCurrentPostId?.(),
			currentPostType: postType,
			currentTitle: editor?.getEditedPostAttribute?.("title"),
			archiveLabel: type?.has_archive ? type.labels?.name : "",
		};
	}, []);

	// Retain existing page-ancestor preview when the data is available.
	const ancestorIds = useSelect((select) => {
		if (!currentPostId || currentPostType !== "page") return [];
		return select("core").getEntityRecord("postType", "page", currentPostId)?.ancestors || [];
	}, [currentPostId, currentPostType]);
	const ancestorPages = useSelect((select) => {
		if (!ancestorIds.length) return [];
		return select("core").getEntityRecords("postType", "page", { include: ancestorIds });
	}, [ancestorIds]);

	// The template editor does not necessarily know the frontend query.
	const isTemplate = ["wp_template", "wp_template_part"].includes(currentPostType);
	const previewTitle = !isTemplate && typeof currentTitle === "string" && currentTitle
		? currentTitle
		: __("Current Page", "dhali-breadcrumbs");
	const url = parentUrl.trim();
	const customComplete = parentLabel.trim() && /^(https?:\/\/[^/\s?#]+|\/(?!\/))/i.test(url) && !/[\\\x00-\x20\x7f]/.test(url);
	const previewParent = parentMode === "none" ? "" : parentMode === "custom" && customComplete ? parentLabel.trim() : archiveLabel;
	const separatorStyle = { margin: `0 ${separatorSpacing}px` };
	const separatorElement = (
		<span className="dhali-crumb-separator" style={separatorStyle}>{crumbsSeparator}</span>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={__("Breadcrumbs Settings", "dhali-breadcrumbs")} initialOpen={true}>
					<TextControl
						label={__("Separator", "dhali-breadcrumbs")}
						value={crumbsSeparator}
						onChange={(value) => setAttributes({ crumbsSeparator: value })}
						help={__("Change the separator if desired.", "dhali-breadcrumbs")}
					/>
					<RangeControl
						label={__("Separator Spacing (px)", "dhali-breadcrumbs")}
						value={separatorSpacing}
						onChange={(value) => setAttributes({ separatorSpacing: value })}
						min={0}
						max={30}
					/>
					<SelectControl
						label={__("Parent breadcrumb", "dhali-breadcrumbs")}
						value={parentMode}
						options={[
							{ label: __("Automatic (post type archive)", "dhali-breadcrumbs"), value: "auto" },
							{ label: __("Custom parent link", "dhali-breadcrumbs"), value: "custom" },
							{ label: __("None", "dhali-breadcrumbs"), value: "none" },
						]}
						onChange={(value) => setAttributes({ parentMode: value })}
						help={__("Controls the optional parent on single pages and posts. Archives and page ancestors are unchanged.", "dhali-breadcrumbs")}
					/>
					{parentMode === "custom" && (
						<>
							<TextControl
								label={__("Parent label", "dhali-breadcrumbs")}
								value={parentLabel}
								onChange={(value) => setAttributes({ parentLabel: value })}
							/>
							<TextControl
								label={__("Parent URL", "dhali-breadcrumbs")}
								value={parentUrl}
								onChange={(value) => setAttributes({ parentUrl: value })}
								help={__("Enter an HTTP(S) URL or root-relative path, e.g. /programs/. Incomplete or invalid settings use automatic behavior.", "dhali-breadcrumbs")}
							/>
						</>
					)}
				</PanelBody>
			</InspectorControls>
			<p {...blockProps}>
				<span className="dhali-ancestor-crumb"><a href="#">{__("Home", "dhali-breadcrumbs")}</a></span>
				{separatorElement}
				{previewParent && (
					<>
						<span className="dhali-ancestor-crumb"><a href="#">{previewParent}</a></span>
						{separatorElement}
					</>
				)}
				{ancestorPages && [...ancestorPages].reverse().map((page) => (
					<span key={page.id}>
						<span className="dhali-ancestor-crumb"><a href="#">{page.title.rendered}</a></span>
						{separatorElement}
					</span>
				))}
				<span className="dhali-current-crumb">{previewTitle}</span>
			</p>
		</>
	);
}
