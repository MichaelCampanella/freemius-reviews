import { __ } from "@wordpress/i18n";
import {
	InspectorControls,
	useBlockProps,
	BlockControls,
	PanelColorSettings,
} from "@wordpress/block-editor";
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	Placeholder,
	Button,
	RangeControl,
	Notice,
	ToolbarGroup,
	ToolbarButton,
	Icon,
} from "@wordpress/components";
import { useEffect, useMemo, useState } from "@wordpress/element";
import { check, update, settings } from "@wordpress/icons";
import pbSpinnerIcon from "../../includes/icons/pb-icon-spinner.svg";
import CardBorderShadowControl from "./helpers/CardBorderShadowControl";
import ResponsiveRangeControl from "./helpers/ResponsiveRangeControl";
import apiFetch from "@wordpress/api-fetch";
import "./editor.scss";

const MYSTERY_MAN_AVATAR = "https://secure.gravatar.com/avatar/?s=96&d=mm&r=g";

function Stars({ rate }) {
	// Freemius returns `rate` as 0–100. Convert to 0–5.
	const value = Math.max(0, Math.min(5, Math.round((Number(rate) || 0) / 20)));
	const stars = new Array(5).fill("☆").map((s, i) => (i < value ? "★" : "☆"));
	return (
		<span className="fbk-fr-stars" aria-label={`${value} / 5`}>
			{stars.join(" ")}
		</span>
	);
}

function ReviewCard({ review, attrs }) {
	const {
		showAvatar,
		showName,
		showJobTitle,
		showCompany,
		showVerified,
		showRating,
	} = attrs;

	const name = review?.name || "";
	const title = review?.title || "";
	const text = review?.text || "";
	const jobTitle = review?.job_title || "";
	const company = review?.company || "";
	const companyUrl = review?.company_url || "";
	const picture = review?.picture || MYSTERY_MAN_AVATAR;
	const isVerified = !!review?.is_verified;
	const rate = review?.rate;

	return (
		<div className="fbk-fr-card">
			<div className="fbk-fr-card-inner">
				<div className="fbk-fr-card__header">
					{showAvatar ? (
						<div className="fbk-fr-card__avatar">
							<img
								src={picture}
								alt={
									name ? `${name}` : __("Reviewer avatar", "freemius-reviews")
								}
								loading="lazy"
							/>
						</div>
					) : null}

					<div className="fbk-fr-card__meta">
						{showRating ? (
							<div className="fbk-fr-card__rating">
								<Stars rate={rate} />
							</div>
						) : null}

						{title ? <div className="fbk-fr-card__title">{title}</div> : null}

						<div className="fbk-fr-card__byline">
							{showName && name ? (
								<span className="fbk-fr-card__name">{name}</span>
							) : null}
							{showJobTitle && jobTitle ? (
								<span className="fbk-fr-card__job">
									{showName && name ? " · " : ""}
									{jobTitle}
								</span>
							) : null}
							{showCompany && company ? (
								<span className="fbk-fr-card__company">
									{(showName && name) || (showJobTitle && jobTitle)
										? " · "
										: ""}
									{companyUrl ? (
										<a
											href={companyUrl}
											target="_blank"
											rel="noreferrer noopener"
										>
											{company}
										</a>
									) : (
										company
									)}
								</span>
							) : null}
							{showVerified && isVerified ? (
								<span className="fbk-fr-card__verified">
									<Icon icon={check} size={18} />
									{__("Verified Customer", "freemius-reviews")}
								</span>
							) : null}
						</div>
					</div>
				</div>
			</div>

			{text ? <div className="fbk-fr-card__text">{text}</div> : null}
		</div>
	);
}

export default function Edit({ attributes, setAttributes }) {
	const {
		isConfigured,
		selectedReviewIds,
		reviewsSnapshot,
		viewMode = "",
		columnsDesktop,
		columnsTablet,
		columnsMobile,
		gap,
		showAvatar,
		showName,
		showJobTitle,
		showCompany,
		showVerified,
		showRating,
		cardBackground,
		headingColor,
		textColor,
		authorColor,
		verifiedColor,
		starsColor,
		cardBorderWidth,
		cardBorderColor,
		cardRadius,
		cardShadow,
	} = attributes;

	const radiusIsObject = cardRadius && typeof cardRadius === "object";
	const radiusIsLinked = radiusIsObject && typeof cardRadius.value === "string";
	const radiusIsNumber = typeof cardRadius === "number";

	const baseRadius = radiusIsLinked
		? cardRadius.value
		: radiusIsNumber
		? `${cardRadius}px`
		: radiusIsObject
		? cardRadius.topLeft ||
		  cardRadius.topRight ||
		  cardRadius.bottomRight ||
		  cardRadius.bottomLeft ||
		  "12px"
		: undefined;

	const borderWidthValue =
		typeof cardBorderWidth === "number"
			? cardBorderWidth
			: typeof cardBorderWidth === "string"
				? parseFloat(cardBorderWidth)
				: 0;

	const blockProps = useBlockProps({
		className: "fbk-fr-block",
		style: {
			"--fbk-fr-heading": headingColor || undefined,
			"--fbk-fr-text": textColor || undefined,
			"--fbk-fr-author": authorColor || undefined,
			"--fbk-fr-verified": verifiedColor || undefined,
			"--fbk-fr-stars": starsColor || undefined,
			"--fbk-fr-background": cardBackground || undefined,

			"--fbk-fr-card-border-width": `${Number.isFinite(borderWidthValue) ? borderWidthValue : 0}px`,
			"--fbk-fr-card-border-color": cardBorderColor || "transparent",
			"--fbk-fr-card-border-style": "solid",

			// Always set a usable linked radius var so CSS fallbacks don't break.
			...(baseRadius ? { "--fbk-fr-card-radius": baseRadius } : {}),

			// If per-corner radii are in use, also expose corner vars.
			...(radiusIsObject && !radiusIsLinked
				? {
						"--fbk-fr-card-radius-tl": cardRadius.topLeft,
						"--fbk-fr-card-radius-tr": cardRadius.topRight,
						"--fbk-fr-card-radius-br": cardRadius.bottomRight,
						"--fbk-fr-card-radius-bl": cardRadius.bottomLeft,
				  }
				: {}),
		},
	});

	// The block should render from saved attributes, so the editor preview matches the frontend.
	const [reviews, setReviews] = useState(
		Array.isArray(reviewsSnapshot) ? reviewsSnapshot : [],
	);
	const [isLoading, setIsLoading] = useState(false);
	const [error, setError] = useState("");

	const attrsForCard = useMemo(
		() => ({
			showAvatar,
			showName,
			showJobTitle,
			showCompany,
			showVerified,
			showRating,
		}),
		[showAvatar, showName, showJobTitle, showCompany, showVerified, showRating],
	);

	// Keep local preview state in sync with saved attributes.
	useEffect(() => {
		setReviews(Array.isArray(reviewsSnapshot) ? reviewsSnapshot : []);
	}, [reviewsSnapshot]);

	function refreshReviews() {
		if (!isConfigured) return;

		setIsLoading(true);
		setError("");

		apiFetch({ path: "/fbk-fr/v1/selected-reviews" })
			.then((data) => {
				const next = Array.isArray(data) ? data : [];
				const nextIds = next
					.map((r) => r?.id)
					.filter((id) => typeof id === "number" || typeof id === "string");

				// Persist the snapshot so the frontend can render without additional fetching.
				setAttributes({
					selectedReviewIds: nextIds,
					reviewsSnapshot: next,
				});

				// Update the editor preview immediately.
				setReviews(next);
			})
			.catch((e) => {
				setError(e?.message || __("Unable to load reviews.", "freemius-reviews"));
				setReviews([]);
			})
			.finally(() => {
				setIsLoading(false);
			});
	}

	useEffect(() => {
		if (!isConfigured) return;

		const hasSnapshot =
			Array.isArray(reviewsSnapshot) && reviewsSnapshot.length > 0;

		// If the block is configured but doesn't yet have a saved snapshot,
		// fetch once so both the editor and frontend have data to render.
		if (!hasSnapshot) {
			refreshReviews();
		}
		// Intentionally do not include refreshReviews in deps to avoid re-fetch loops.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [isConfigured]);


	function beginSetup(nextMode) {
		setAttributes({
			isConfigured: true,
			viewMode: nextMode,
		});
	}

	function setModeAndConfigure(nextMode) {
		// Allow clearing back to the unconfigured state.
		if (!nextMode) {
			setAttributes({
				isConfigured: false,
				viewMode: "",
			});
			return;
		}

		setAttributes({
			isConfigured: true,
			viewMode: nextMode,
		});
	}

	function resetSetup() {
		setAttributes({
			isConfigured: false,
		});
	}

	const hasReviews = reviews && reviews.length > 0;

	const masonryStyle = {
		"--fbk-fr-gap": `${gap}px`,
		"--fbk-fr-cols": columnsDesktop,
		"--fbk-fr-cols-tablet": columnsTablet,
		"--fbk-fr-cols-mobile": columnsMobile,
	};

	const sliderStyle = {
		"--fbk-fr-gap": `${gap}px`,
	};

	const toolbarLabel =
		viewMode === "slider"
			? __("Slider", "freemius-reviews")
			: __("Masonry", "freemius-reviews");

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={__("General Layout Settings", "freemius-reviews")}
					initialOpen={true}
				>
					<SelectControl
						label={__("View mode", "freemius-reviews")}
						value={viewMode}
						options={[
							{ label: __("-- Select Mode --", "freemius-reviews"), value: "" },
							{ label: __("Masonry", "freemius-reviews"), value: "masonry" },
							{ label: __("Slider", "freemius-reviews"), value: "slider" },
						]}
						help={__(
							"Display Review Cards in a Masonry Layout or as a Slider.",
							"freemius-reviews",
						)}
						onChange={(value) => setModeAndConfigure(value)}
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					{isConfigured ? (
						<div style={{ marginTop: "12px" }}>
							<Button
								variant="secondary"
								onClick={refreshReviews}
								disabled={isLoading}
							>
								{__("Refresh Reviews", "freemius-reviews")}
							</Button>
						</div>
					) : null}
					{viewMode === "masonry" ? (
						<ResponsiveRangeControl
							label={__("Columns", "freemius-reviews")}
							columns={columnsDesktop}
							tabletColumns={columnsTablet}
							mobileColumns={columnsMobile}
							min={1}
							max={6}
							onChange={({ columns, tabletColumns, mobileColumns }) => {
								// The control may return one or more values depending on active device.
								const next = {};
								if (typeof columns === "number") next.columnsDesktop = columns;
								if (typeof tabletColumns === "number")
									next.columnsTablet = tabletColumns;
								if (typeof mobileColumns === "number")
									next.columnsMobile = mobileColumns;
								setAttributes(next);
							}}
						/>
					) : null}
					<RangeControl
						label={__("Gap", "freemius-reviews")}
						value={gap}
						min={0}
						max={48}
						onChange={(value) => setAttributes({ gap: value })}
						help={__("Set size of the gap in Pixels.", "freemius-reviews")}
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
				</PanelBody>

				<PanelBody
					title={__("Reviews Card Content", "freemius-reviews")}
					initialOpen={true}
				>
					<ToggleControl
						label={__("Show Avatar", "freemius-reviews")}
						checked={!!showAvatar}
						onChange={(value) => setAttributes({ showAvatar: !!value })}
						help={__(
							"Display reviewer avatar if available.",
							"freemius-reviews",
						)}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={__("Show Name", "freemius-reviews")}
						checked={!!showName}
						onChange={(value) => setAttributes({ showName: !!value })}
						help={__("Display reviewer name.", "freemius-reviews")}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={__("Show Job Title", "freemius-reviews")}
						checked={!!showJobTitle}
						onChange={(value) => setAttributes({ showJobTitle: !!value })}
						help={__("Display reviewer job title.", "freemius-reviews")}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={__("Show Company", "freemius-reviews")}
						checked={!!showCompany}
						onChange={(value) => setAttributes({ showCompany: !!value })}
						help={__("Display reviewer company.", "freemius-reviews")}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={__("Show Verified Badge", "freemius-reviews")}
						checked={!!showVerified}
						onChange={(value) => setAttributes({ showVerified: !!value })}
						help={__("Display Verfifed Customer badge.", "freemius-reviews")}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={__("Show Rating", "freemius-reviews")}
						checked={!!showRating}
						onChange={(value) => setAttributes({ showRating: !!value })}
						help={__("Display review rating.", "freemius-reviews")}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<InspectorControls group="styles">
				<PanelColorSettings
					title={__("Review Card Colors", "freemius-reviews")}
					initialOpen={false}
					colorSettings={[
						{
							label: __("Card Background", "freemius-reviews"),
							value: cardBackground,
							onChange: (value) => setAttributes({ cardBackground: value }),
						},
						{
							label: __("Stars", "freemius-reviews"),
							value: starsColor,
							onChange: (value) => setAttributes({ starsColor: value }),
						},
						{
							label: __("Heading", "freemius-reviews"),
							value: headingColor,
							onChange: (value) => setAttributes({ headingColor: value }),
						},
						{
							label: __("Author", "freemius-reviews"),
							value: authorColor,
							onChange: (value) => setAttributes({ authorColor: value }),
						},
						{
							label: __("Verified Badge", "freemius-reviews"),
							value: verifiedColor,
							onChange: (value) => setAttributes({ verifiedColor: value }),
						},
						{
							label: __("Review Text", "freemius-reviews"),
							value: textColor,
							onChange: (value) => setAttributes({ textColor: value }),
						},
					]}
				/>
				<CardBorderShadowControl
					attributes={attributes}
					setAttributes={setAttributes}
				/>
			</InspectorControls>
			{isConfigured ? (
				<>
					<BlockControls>
						<ToolbarGroup>
							<ToolbarButton
								isPressed={viewMode === "masonry"}
								onClick={() => setAttributes({ viewMode: "masonry" })}
							>
								{__("Masonry", "freemius-reviews")}
							</ToolbarButton>
							<ToolbarButton
								isPressed={viewMode === "slider"}
								onClick={() => setAttributes({ viewMode: "slider" })}
							>
								{__("Slider", "freemius-reviews")}
							</ToolbarButton>
						</ToolbarGroup>
						<ToolbarGroup>
							<ToolbarButton
								icon={settings}
								label={__("Setup", "freemius-reviews")}
								showTooltip
								onClick={resetSetup}
							/>
							<ToolbarButton
								icon={update}
								label={__("Refresh Reviews", "freemius-reviews")}
								showTooltip
								onClick={refreshReviews}
								disabled={isLoading}
							/>
						</ToolbarGroup>
					</BlockControls>

					<div {...blockProps} data-card-shadow={cardShadow || "subtle"}>
						{isLoading ? (
							<Placeholder>
								<div className="fbk-fr-loading">
									<img
										className="fbk-fr-loading__spinner"
										src={pbSpinnerIcon}
									/>
									<span>{__("Loading reviews…", "freemius-reviews")}</span>
								</div>
							</Placeholder>
						) : null}

						{error ? (
							<Notice status="error" isDismissible={false}>
								{error}
							</Notice>
						) : null}

						{!isLoading && !error && !hasReviews ? (
							<Notice status="warning" isDismissible={false}>
								{__(
									"No reviews are selected yet. Go to Settings → Freemius Reviews to select which reviews to display.",
									"freemius-reviews",
								)}
							</Notice>
						) : null}

						{hasReviews ? (
							<div
								className="fbk-fr-preview"
								data-view-mode={viewMode}
								aria-label={toolbarLabel}
							>
								{viewMode === "slider" ? (
									<div className="fbk-fr-slider" style={sliderStyle}>
										<div className="fbk-fr-slider__track">
											{reviews.map((review) => (
												<div className="fbk-fr-slider__slide" key={review.id}>
													<ReviewCard review={review} attrs={attrsForCard} />
												</div>
											))}
										</div>
									</div>
								) : (
									<div className="fbk-fr-masonry" style={masonryStyle}>
										{reviews.map((review) => (
											<ReviewCard
												review={review}
												attrs={attrsForCard}
												key={review.id}
											/>
										))}
									</div>
								)}
							</div>
						) : null}
					</div>
				</>
			) : (
				<div {...blockProps}>
					<Placeholder
						icon="format-quote"
						label={__("Freemius Reviews", "freemius-reviews")}
						instructions={__(
							"Choose a layout to get started. You can customize what appears on each card in the block settings.",
							"freemius-reviews",
						)}
					>
						<div className="fbk-fr-onboarding">
							<Button
								variant="primary"
								onClick={() => setModeAndConfigure("masonry")}
							>
								{__("Masonry grid", "freemius-reviews")}
							</Button>
							<Button
								variant="secondary"
								onClick={() => setModeAndConfigure("slider")}
							>
								{__("Slider", "freemius-reviews")}
							</Button>
						</div>
					</Placeholder>
				</div>
			)}
		</>
	);
}
