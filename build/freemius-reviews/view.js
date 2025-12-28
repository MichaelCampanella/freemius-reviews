/******/ (() => { // webpackBootstrap
/*!**************************************!*\
  !*** ./src/freemius-reviews/view.js ***!
  \**************************************/
document.addEventListener('DOMContentLoaded', () => {
  (function () {
    "use strict";

    function supportsNativeMasonry() {
      // We only treat "grid-lanes" as native masonry support for this block.
      // Some engines may return true for CSS.supports("grid-template-rows","masonry")
      // even when they don't actually implement masonry layout, which would disable
      // our JS fallback incorrectly.
      if (typeof document === "undefined") return false;
      const el = document.createElement("div");
      el.style.display = "grid-lanes";

      // Append briefly so computed styles are reliable in more engines.
      document.documentElement.appendChild(el);
      const display = getComputedStyle(el).display;
      el.remove();
      return display === "grid-lanes";
    }
    function parsePx(value) {
      const n = parseFloat(value);
      return Number.isFinite(n) ? n : 0;
    }
    function getGapPx(el) {
      const cs = getComputedStyle(el);
      // Prefer gap/column-gap if present, fallback to CSS var
      const gap = parsePx(cs.columnGap) || parsePx(cs.gap) || parsePx(cs.getPropertyValue("--fbk-fr-gap"));
      return gap || 16;
    }
    function getColumnCount(container) {
      const cs = getComputedStyle(container);

      // Best: if it's a grid, parse grid-template-columns
      const gtc = cs.gridTemplateColumns;
      if (gtc && gtc !== "none") {
        // e.g. "200px 200px 200px" or "repeat(3, 1fr)" (computed usually expands)
        const parts = gtc.split(" ").filter(Boolean);
        if (parts.length > 0) return parts.length;
      }

      // Fallback: read CSS var (desktop/tablet/mobile handled by your media queries if you swap vars)
      const v = parseInt(cs.getPropertyValue("--fbk-fr-cols"), 10) || parseInt(cs.getPropertyValue("--fbk-fr-cols-desktop"), 10);
      return Number.isFinite(v) && v > 0 ? v : 3;
    }
    function layoutMasonry(container) {
      const items = Array.from(container.children).filter(node => node.classList.contains("fbk-fr-card"));
      if (!items.length) return;
      const gap = getGapPx(container);
      const cols = Math.max(1, getColumnCount(container));

      // Prepare container & items for absolute positioning
      container.style.position = "relative";

      // Measure available width (avoid padding issues)
      const containerWidth = container.clientWidth;
      const colWidth = (containerWidth - gap * (cols - 1)) / cols;
      const colHeights = new Array(cols).fill(0);
      items.forEach(item => {
        item.style.position = "absolute";
        item.style.width = `${colWidth}px`;

        // Find shortest column
        let colIndex = 0;
        for (let i = 1; i < cols; i++) {
          if (colHeights[i] < colHeights[colIndex]) colIndex = i;
        }
        const x = colIndex * (colWidth + gap);
        const y = colHeights[colIndex];
        item.style.transform = `translate(${x}px, ${y}px)`;

        // Update height (must read after width is set)
        const h = item.offsetHeight;
        colHeights[colIndex] = y + h + gap;
      });

      // Set container height to tallest column (remove last gap)
      const maxH = Math.max(...colHeights);
      container.style.height = `${Math.max(0, maxH - gap)}px`;
    }
    function initMasonryFallback(root) {
      if (supportsNativeMasonry()) return;
      const containers = root.querySelectorAll(".fbk-fr-masonry");
      containers.forEach(container => {
        let raf = 0;
        const schedule = () => {
          cancelAnimationFrame(raf);
          raf = requestAnimationFrame(() => layoutMasonry(container));
        };

        // First layout
        schedule();

        // Re-layout on resize
        const ro = new ResizeObserver(schedule);
        ro.observe(container);

        // Re-layout if fonts affect sizing
        if (document.fonts && document.fonts.ready) {
          document.fonts.ready.then(schedule).catch(() => {});
        }

        // Optional: observe content changes (e.g. toggles, dynamic edits)
        const mo = new MutationObserver(schedule);
        mo.observe(container, {
          childList: true,
          subtree: true,
          characterData: true
        });
      });
    }
    document.addEventListener("DOMContentLoaded", () => {
      initMasonryFallback(document);
    });
  })();
});
/******/ })()
;
//# sourceMappingURL=view.js.map