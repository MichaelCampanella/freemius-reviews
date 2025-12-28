import { __ } from "@wordpress/i18n";
import {
	SelectControl,
	__experimentalBorderBoxControl as BorderBoxControl,
	__experimentalToolsPanel as ToolsPanel,
	__experimentalToolsPanelItem as ToolsPanelItem,
} from "@wordpress/components";
import {
	__experimentalBorderRadiusControl as BorderRadiusControl,
	useSetting,
} from "@wordpress/block-editor";

const DEFAULT_BORDER_WIDTH = 0;
const DEFAULT_BORDER_STYLE = "solid";
const DEFAULT_RADIUS = 12;
const DEFAULT_SHADOW = "subtle";

/**
 * CardBorderShadowControl
 * Controls border (width + color), radius, and shadow preset for *cards*.
 *
 * Expected attributes:
 * - cardBorderWidth (number)
 * - cardBorderColor (string)
 * - cardRadius (number)
 * - cardShadow (string: "off" | "subtle" | "strong")
 */
export default function CardBorderShadowControl({ attributes, setAttributes }) {
	const { cardBorderWidth, cardBorderColor, cardRadius, cardShadow } =
		attributes;

	const palette = useSetting("color.palette") || [];
	const allowCustom = useSetting("color.custom") !== false;

	const widthValue =
		typeof cardBorderWidth === "number"
			? `${cardBorderWidth}px`
			: `${DEFAULT_BORDER_WIDTH}px`;

	const borderValue = {
		top: {
			color: cardBorderColor || undefined,
			style: DEFAULT_BORDER_STYLE,
			width: widthValue,
		},
		right: {
			color: cardBorderColor || undefined,
			style: DEFAULT_BORDER_STYLE,
			width: widthValue,
		},
		bottom: {
			color: cardBorderColor || undefined,
			style: DEFAULT_BORDER_STYLE,
			width: widthValue,
		},
		left: {
			color: cardBorderColor || undefined,
			style: DEFAULT_BORDER_STYLE,
			width: widthValue,
		},
	};

	// When the user hits the ToolsPanel "Reset" button, we set attributes to `undefined`.
	// BorderBoxControl will still render our computed `borderValue` (0px solid) unless we
	// explicitly pass `undefined` to clear the control UI.
	const borderControlValue =
		cardBorderWidth === undefined && !cardBorderColor ? undefined : borderValue;

	const onChangeBorder = (next) => {
		// BorderBoxControl can return either:
		// - a per-side object { top, right, bottom, left }
		// - or a flat border { color, style, width }
		if (!next) {
			setAttributes({ cardBorderWidth: undefined, cardBorderColor: undefined });
			return;
		}

		const border =
			next?.top || next?.right || next?.bottom || next?.left || next;
		if (!border) return;

		// Width can be number, string like "2px", or an object like { value: "2px" } depending on WP version.
		const rawWidth =
			typeof border.width === "object" && border.width
				? border.width.value
				: border.width;

		const parsedWidth =
			typeof rawWidth === "number"
				? rawWidth
				: typeof rawWidth === "string"
				? parseFloat(rawWidth)
				: undefined;

		// Important: the BorderBoxControl color picker has its own "Reset" button.
		// When used, WP can send `undefined`, `null`, or an empty string for the color.
		// We must NOT fall back to the previous attribute value, otherwise the reset
		// appears to do nothing.
		const hasBorderColorProp =
			border && Object.prototype.hasOwnProperty.call(border, "color");
		const hasNextColorProp =
			next && Object.prototype.hasOwnProperty.call(next, "color");

		const rawNextColor = hasBorderColorProp
			? border.color
			: hasNextColorProp
			? next.color
			: undefined;

		const nextColor =
			typeof rawNextColor === "string" && rawNextColor.trim() !== ""
				? rawNextColor
				: undefined;

		setAttributes({
			cardBorderWidth: Number.isFinite(parsedWidth)
				? parsedWidth
				: DEFAULT_BORDER_WIDTH,
			cardBorderColor: nextColor,
		});
	};

	return (
		<ToolsPanel
			label={__("Border & Shadow", "freemius-reviews")}
			panelId="fbk-fr-card-border-shadow"
			resetAll={() =>
				setAttributes({
					cardBorderWidth: undefined,
					cardBorderColor: undefined,
					cardRadius: undefined,
					cardShadow: undefined,
				})
			}
		>
			<ToolsPanelItem
				label={__("Border", "freemius-reviews")}
				panelId="fbk-fr-card-border-shadow"
				isShownByDefault
				hasValue={() =>
					typeof cardBorderWidth === "number" || !!cardBorderColor
				}
				onDeselect={() =>
					setAttributes({
						cardBorderWidth: undefined,
						cardBorderColor: undefined,
					})
				}
			>
				<BorderBoxControl
					__next40pxDefaultSize
					label={__("Border", "freemius-reviews")}
					value={borderControlValue}
					onChange={onChangeBorder}
					enableStyle={false}
					colors={palette}
					disableCustomColors={!allowCustom}
				/>
			</ToolsPanelItem>

			<ToolsPanelItem
				label={__("Radius", "freemius-reviews")}
				panelId="fbk-fr-card-border-shadow"
				isShownByDefault
				hasValue={() =>
					(typeof cardRadius === "number" && cardRadius !== DEFAULT_RADIUS) ||
					(!!cardRadius && typeof cardRadius === "object")
				}
				onDeselect={() => setAttributes({ cardRadius: undefined })}
			>
				{(() => {
					// BorderRadiusControl expects string values with units.
					const defaultRadius = `${DEFAULT_RADIUS}px`;

					// Back-compat: if older blocks stored a number, convert it.
					const radiusValues =
						cardRadius && typeof cardRadius === "object"
							? cardRadius
							: {
									value:
										typeof cardRadius === "number"
											? `${cardRadius}px`
											: defaultRadius,
							  };

					return (
						<BorderRadiusControl
							label={__("Radius", "freemius-reviews")}
							values={radiusValues}
							onChange={(nextValues) => {
								// `nextValues` is either { value: "12px" } or per-corner keys.
								setAttributes({ cardRadius: nextValues });
							}}
						/>
					);
				})()}
			</ToolsPanelItem>

			<ToolsPanelItem
				label={__("Shadow", "freemius-reviews")}
				panelId="fbk-fr-card-border-shadow"
				isShownByDefault
				hasValue={() =>
					typeof cardShadow === "string" && cardShadow !== DEFAULT_SHADOW
				}
				onDeselect={() => setAttributes({ cardShadow: undefined })}
			>
				<SelectControl
					label={__("Shadow", "freemius-reviews")}
					value={cardShadow || DEFAULT_SHADOW}
					options={[
						{ label: __("Off", "freemius-reviews"), value: "off" },
						{ label: __("Subtle", "freemius-reviews"), value: "subtle" },
						{ label: __("Strong", "freemius-reviews"), value: "strong" },
					]}
					onChange={(value) => setAttributes({ cardShadow: value })}
					__next40pxDefaultSize
					__nextHasNoMarginBottom
				/>
			</ToolsPanelItem>
		</ToolsPanel>
	);
}
