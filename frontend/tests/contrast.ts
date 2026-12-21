import { expect, type Page } from "@playwright/test";

// Compare text and form values with their CSS surfaces. Check artwork separately.
export async function expectReadable(page: Page) {
  const failures = await page.evaluate(() => {
    const ctx = document.createElement("canvas").getContext("2d", { willReadFrequently: true })!;
    function luminance(color: string) {
      // Let the browser resolve both rgb() and color-mix() into sRGB channels.
      ctx.fillStyle = color;
      ctx.fillRect(0, 0, 1, 1);
      const [r, g, b] = ctx.getImageData(0, 0, 1, 1).data;
      function linear(channel: number) {
        const value = channel / 255;
        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
      }
      return 0.2126 * linear(r!) + 0.7152 * linear(g!) + 0.0722 * linear(b!);
    }

    const issues: string[] = [];
    for (const el of document.body.querySelectorAll("*")) {
      const text = Array.from(el.childNodes).some(
        (node) => node.nodeType === Node.TEXT_NODE && node.textContent?.trim(),
      );
      if (!text && !el.matches("input:not([type=radio],[type=checkbox]), select, textarea"))
        continue;
      if (!el.checkVisibility({ visibilityProperty: true }) || el.closest("[inert]")) continue;

      // Paint from the first opaque ancestor inwards, including translucent layers.
      const layers: string[] = [];
      for (let surface: Element | null = el; surface; surface = surface.parentElement) {
        const color = getComputedStyle(surface).backgroundColor;
        if (color !== "rgba(0, 0, 0, 0)") layers.unshift(color);
        if (color.startsWith("rgb(")) break;
      }
      ctx.clearRect(0, 0, 1, 1);
      let bg = 0;
      for (const color of layers) bg = luminance(color);
      const pseudo = el.matches(":placeholder-shown") ? "::placeholder" : null;
      const fg = luminance(getComputedStyle(el, pseudo).color);
      const ratio = (Math.max(fg, bg) + 0.05) / (Math.min(fg, bg) + 0.05);
      if (ratio < 4.5) issues.push([el.tagName, el.className, pseudo, ratio.toFixed(2)].join(" "));
    }
    return issues;
  });
  expect(failures, new URL(page.url()).pathname + " text contrast below 4.5:1").toEqual([]);
}
