import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";

test.beforeEach(async ({ page, baseURL }) => {
  await page.route(
    (url) => url.origin !== baseURL,
    (route) => route.abort(),
  );
});

test("home sign-in errors and role selection preserve the registration email privately", async ({
  page,
}) => {
  await page.goto("/");
  const dialog = page.getByRole("dialog");
  const address = randomBytes(8).toString("hex") + "@example.test";
  await page.getByRole("banner").getByText("Sign in").click();
  await expect(page.locator("#useremail")).toBeFocused();
  await page.locator("#useremail").fill(address);
  await page.locator("#userpassword").fill(randomBytes(8).toString("hex"));
  await dialog.getByRole("button", { name: "Sign in" }).click();
  await expect(dialog.getByRole("alert")).toContainText("Invalid email or password");
  await expect(page.locator("#userpassword")).toHaveValue("");
  await page.keyboard.press("Escape");
  const start = page.getByRole("button", { name: "Get started" });
  await page.getByPlaceholder("Enter your email").fill("invalid");
  await start.click();
  await expect(dialog).toHaveCount(0);
  await page.getByPlaceholder("Enter your email").fill(address);
  await start.click();
  await expect(dialog.getByLabel("Email address")).toHaveValue(address);
  await dialog.getByRole("radio", { name: /Student/ }).check();
  await dialog.getByRole("button", { name: "Continue" }).click();
  await expect(page).toHaveURL("/signup/student");
  await expect(page.locator("#newemail")).toHaveValue(address);
});

test("scene controls, navigation, walkthroughs and gallery support the keyboard", async ({
  page,
  isMobile,
}) => {
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.goto("/");
  const night = page.getByRole("switch", { name: "Night scene" });
  const sound = page.getByRole("button", { name: "Ambient sound" });
  await expect(page.locator(".night")).not.toHaveAttribute("src");
  await night.press("Space");
  await expect(night).toBeChecked();
  await night.press("Space");
  await expect(night).not.toBeChecked();
  await sound.click();
  await expect(sound).toHaveAttribute("aria-pressed", "true");
  await sound.click();
  await expect(sound).toHaveAttribute("aria-pressed", "false");
  const nav = page.getByRole("navigation");
  const toggle = page.getByRole("button", { name: "Navigation menu" });
  if (isMobile) await toggle.tap();
  const faculty = nav.getByText("For faculty", { exact: true });
  await faculty.press("Enter");
  const step = nav.getByRole("link", { name: "Track appointments" });
  await expect(step).toBeVisible();
  await page.keyboard.press("Escape");
  await expect(faculty).toBeFocused();
  await expect(step).toBeHidden();
  await faculty.click();
  await step.click();
  await expect(page.locator("#faculty-3 p")).toBeInViewport();
  await expect(page.locator("#faculty-3 p")).toBeVisible();
  if (isMobile) await expect(toggle).toHaveAttribute("aria-expanded", "false");
  const photo = page.getByRole("button", { name: "Enlarge faculty study photograph" });
  await photo.click();
  const gallery = page.getByRole("dialog", { name: "Study photographs" });
  await expect(gallery.getByAltText(/Reading glasses/)).toBeVisible();
  await page.keyboard.press("ArrowRight");
  await expect(gallery.getByAltText(/open notebook/)).toBeVisible();
  await page.keyboard.press("Escape");
  await expect(photo).toBeFocused();
  await page.getByText("Which time zone does ConsultEase use?").click();
  await expect(page.getByText(/Asia\/Manila/)).toBeVisible();
  expect(errors).toEqual([]);
});

test("responsive hero and reduced motion", async ({ page }) => {
  await page.emulateMedia({ reducedMotion: "reduce" });
  await page.goto("/");
  await page.evaluate(() => document.fonts.ready);
  for (const [width, height] of [
    [320, 568],
    [360, 800],
    [568, 320],
    [390, 844],
    [768, 1024],
    [820, 390],
    [1024, 768],
    [1300, 684],
    [1440, 900],
  ] as const) {
    await page.setViewportSize({ width, height });
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
    await expect(page.locator(".scene-controls")).toBeInViewport({ ratio: 1 });
    const overlap = await page.evaluate(
      () =>
        document.querySelector(".get-started")!.getBoundingClientRect().bottom >
        document.querySelector(".scene-controls")!.getBoundingClientRect().top,
    );
    expect(overlap).toBeFalsy();
    if (width <= 600) {
      const posters = page.locator(".poster");
      await expect(posters).toHaveCount(3);
      const rows = await posters.evaluateAll((links) =>
        links.map((link) => link.getBoundingClientRect().toJSON()),
      );
      expect(rows[1].top).toBeGreaterThan(rows[0].bottom);
      expect(rows[2].top).toBeGreaterThan(rows[1].bottom);
      expect(rows[0].width).toBeGreaterThan(width * 0.7);
    }
    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
  }
});

test("missing pages show a working return link and preserve the status", async ({ page }) => {
  const response = await page.goto("/missing-page");
  expect(response?.status()).toBe(404);
  await expect(page.getByRole("heading", { name: "Not Found" })).toBeVisible();
  await page.getByRole("link", { name: "Return home" }).click();
  await expect(page).toHaveURL("/");
});

test("guide search and illustrated shortcuts open the requested step", async ({ page }) => {
  await page.goto("/");
  const finder = page.getByRole("searchbox", { name: "Find a guide" });
  await finder.fill("time zone");
  await finder.press("ArrowDown");
  await page.keyboard.press("Enter");
  await expect(page.locator("#faq-5 p")).toBeVisible();
  await page.locator(".poster").nth(1).click();
  await expect(page.locator("#student-2 p")).toBeVisible();
  await page.locator(".poster").last().click();
  await expect(page.locator("#faculty-1 p")).toBeVisible();
});
