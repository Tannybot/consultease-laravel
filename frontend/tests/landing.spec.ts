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
  await page.getByRole("button", { name: "Next slide" }).click();
  await page.getByText("Which time zone does ConsultEase use?").click();
  await expect(page.getByText(/Asia\/Manila/)).toBeVisible();
  expect(errors).toEqual([]);
});

test("slide controls, keyboard and browser history keep the active guide in sync", async ({
  page,
  isMobile,
}) => {
  await page.goto("/");
  const controls = page.getByRole("group", { name: "Slide controls" });
  const selected = controls.locator("[aria-current]");
  const title = page.getByRole("heading", { level: 1, name: "ConsultEase" });
  await expect(title).toBeInViewport();
  await expect(selected).toHaveText("Welcome");
  await page.getByPlaceholder("Enter your email").press("ArrowRight");
  await expect(selected).toHaveText("Welcome");
  await controls.getByRole("button", { name: "Previous slide" }).click();
  await expect(selected).toHaveText("FAQs");
  await expect(page.locator(".valley")).toHaveAttribute("inert", "");
  await selected.press("ArrowLeft");
  await expect(selected).toHaveText("Faculty");
  await expect(selected).toBeFocused();
  await expect(page.locator("#faculty")).toBeInViewport();
  await page.goBack();
  await expect(selected).toHaveText("FAQs");
  await page.goForward();
  await expect(selected).toHaveText("Faculty");
  await controls.getByRole("link", { name: "Welcome" }).click();
  await expect(title).toBeInViewport();
  if (isMobile) {
    const cdp = await page.context().newCDPSession(page);
    await cdp.send("Input.dispatchTouchEvent", {
      type: "touchStart",
      touchPoints: [{ x: 285, y: 246 }],
    });
    await cdp.send("Input.dispatchTouchEvent", {
      type: "touchMove",
      touchPoints: [{ x: 85, y: 248 }],
    });
    await cdp.send("Input.dispatchTouchEvent", { type: "touchEnd", touchPoints: [] });
    await expect(selected).toHaveText("Students");
    await cdp.detach();
  }
  await page.goto("/#about");
  await expect(selected).toHaveText("Students");
  await expect(page.locator("#student-1 p")).toBeInViewport();
});

test("guides and registration stay accessible with scripts disabled", async ({
  browser,
  baseURL,
}) => {
  const page = await browser.newPage({ baseURL, javaScriptEnabled: false });
  try {
    await page.goto("/");
    await expect(page.locator(".slide-bar")).toBeHidden();
    await expect(page.locator("[data-slide]:visible")).toHaveCount(4);
    await page.getByRole("link", { name: "Get started" }).click();
    await expect(page).toHaveURL("/signup");
  } finally {
    await page.close();
  }
});

test("responsive hero and reduced motion", async ({ page }) => {
  await page.emulateMedia({ reducedMotion: "reduce" });
  await page.goto("/");
  await page.evaluate(() => document.fonts.ready);
  const footer = page.getByRole("contentinfo");
  await expect(footer).toHaveText("ConsultEase created since 2026");
  await expect(footer.locator("*")).toHaveCount(0);
  const account = page.locator(".account-links");
  const about = account.getByRole("link", { name: "About Us" });
  const signIn = account.getByRole("link", { name: "Sign in" });
  for (const [width, height] of [
    [320, 568],
    [360, 800],
    [375, 812],
    [568, 320],
    [390, 844],
    [768, 1024],
    [820, 390],
    [1024, 768],
    [1280, 800],
    [1300, 684],
    [1440, 900],
  ] as const) {
    await page.setViewportSize({ width, height });
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
    await expect(about).toBeInViewport({ ratio: 1 });
    const left = (await about.boundingBox())!;
    const right = (await signIn.boundingBox())!;
    expect(left.y).toBe(right.y);
    expect(left.x + left.width).toBeLessThan(right.x);
    await expect(page.locator("#headline")).toBeInViewport({ ratio: 1 });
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
      expect(rows[1].left).toBeGreaterThan(rows[0].right);
      expect(rows[2].left).toBeGreaterThan(rows[1].right);
      expect(rows.every((row) => row.top === rows[0].top && row.width > 80)).toBeTruthy();
    }
    if (height >= 568) await expect(page.locator(".slide-bar")).toBeInViewport({ ratio: 1 });
    if (height >= 768) await expect(page.locator(".posters")).toBeInViewport({ ratio: 1 });
    expect(await page.evaluate(() => document.getAnimations().length)).toBe(0);
  }
  await about.click();
  await expect(page).toHaveURL("/about");
});

test("About Us opens from the menu and links back to a guide", async ({ page, isMobile }) => {
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.goto("/");
  const menu = page.getByRole("button", { name: "Navigation menu" });
  const nav = page.getByRole("navigation", { name: "Main" });
  if (isMobile) await menu.click();
  const about = nav.getByRole("link", { name: "About Us" });
  await about.click();
  await expect(page).toHaveURL("/about");
  await expect(page.locator(".developer h1")).toBeVisible();
  await expect(page.getByRole("heading", { name: "About ConsultEase" })).toBeVisible();
  const images = page.locator(".developer img");
  await expect(images).toHaveCount(2);
  for (const image of await images.all()) {
    const alpha = await image.evaluate(async (img: HTMLImageElement) => {
      await img.decode();
      const ctx = document.createElement("canvas").getContext("2d")!;
      ctx.drawImage(img, 0, 0, 100, 100);
      const sample = (x: number, y: number) => ctx.getImageData(x, y, 1, 1).data[3];
      return {
        corners: [sample(0, 0), sample(0, 99), sample(99, 0), sample(99, 99)],
        center: sample(50, 50),
      };
    });
    expect(alpha.corners).toEqual([0, 0, 0, 0]);
    expect(alpha.center).toBeGreaterThanOrEqual(250);
  }
  if (isMobile) await menu.click();
  await expect(about).toHaveAttribute("aria-current", "page");
  await nav.getByText("For students", { exact: true }).click();
  await nav.getByRole("link", { name: "Choose a session" }).click();
  await expect(page.locator("#student-2 p")).toBeVisible();
  expect(errors).toEqual([]);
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
  await expect(page.locator("#faq-5 summary")).toBeFocused();
  await page.locator(".poster").nth(1).click();
  await expect(page.locator("#student-2 p")).toBeVisible();
  await page.locator(".poster").last().click();
  await expect(page.locator("#faculty-1 p")).toBeVisible();
});
