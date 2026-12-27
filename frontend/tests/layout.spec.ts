import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";
import { expectReadable } from "./contrast";

for (const role of ["student", "faculty", "admin"]) {
  test(role + " workspace fits the screen", async ({ page }, info) => {
    test.setTimeout(150000);
    const errors: string[] = [];
    let serial: string | undefined;
    page.on("pageerror", (error) => errors.push(error.message));
    page.on("response", (response) => {
      const url = new URL(response.url());
      if (url.origin === info.project.use.baseURL && response.status() >= 400) {
        errors.push(response.status() + " " + url.pathname);
      }
    });
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.route("https://**", (route) => route.abort());
    async function visit(path: string) {
      const response = await page.goto(path);
      expect(response?.status(), path).toEqual(200);
      await page.evaluate(() => document.fonts.ready);
      const unlabeled = await page.evaluate(() =>
        [...document.querySelectorAll<HTMLInputElement>("input, select, textarea")]
          .filter(
            (field) =>
              field.checkVisibility() &&
              !field.matches('[type="submit"],[type="reset"],[aria-label],[aria-labelledby]') &&
              !field.labels?.length,
          )
          .map((field) => field.name),
      );
      expect.soft(unlabeled, path + " field labels").toEqual([]);
      if (path.startsWith("/" + role + "/")) {
        await expect(page.locator("html")).toHaveAttribute("data-theme", "dark");
        await expectReadable(page);
        // Exercise the same rendered records in light mode, including inert-page dialogs.
        await page.evaluate(() => (document.documentElement.dataset.theme = "light"));
        await expectReadable(page);
        await page.evaluate(() => (document.documentElement.dataset.theme = "dark"));
      } else {
        await expectReadable(page);
      }
      const settings = role !== "admin" && path === "/" + role + "/settings";
      if (settings) {
        await expect(
          page.getByText("Google verification is unavailable.", { exact: false }),
        ).toBeVisible();
        const faculty = role === "faculty";
        const card = page.getByRole("article", {
          name: faculty ? "Faculty ID card" : "Student ID card",
        });
        await expect(card.locator(".campus-card__portrait")).toHaveText("AG");
        await expect(card.locator("h2")).toHaveText("Alex Garcia");
        await expect(card).toContainText("01234567890");
        if (faculty) await expect(card).toContainText("Algebra");
        await expect(card.locator("svg")).toBeVisible();
        serial = await card.locator(".campus-card__barcode strong").innerText();
        expect(serial).toMatch(faculty ? /^F-[0-9A-F]{4}$/ : /^[0-9A-F]{4}$/);
      }
      if (path === "/" + role + "/settings?action=view") {
        await expect(page.locator(".overlay .campus-card__barcode strong")).toHaveText(serial!);
      }
      const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - window.innerWidth,
      );
      expect.soft(overflow, path).toBeLessThanOrEqual(1);
      const popup = page.locator(".overlay");
      if (await popup.count()) {
        await expect(popup).toHaveAttribute("role", "dialog");
        const extra = await popup.evaluate((node) => node.scrollWidth - node.clientWidth);
        expect.soft(extra, path + " dialog").toBeLessThanOrEqual(1);
      }
      if (info.project.name === "desktop") {
        const initial = page.viewportSize()!;
        for (const width of [320, 360, 375, 390, 640, 767, 768, 1023, 1024, 1440, 1920]) {
          await page.setViewportSize({ width, height: 900 });
          const fits = await page.evaluate(() => {
            const elements = document.querySelectorAll(
              "html, .overlay, .popup, .poster, .ce-panel, .panel, .record-card, .settings-layout, .campus-card, .campus-card__barcode, .ce-top, .toolbar-search, .app-form-grid, .flow, .figures, .chat-page",
            );
            const fitsWidth = [...elements].every(
              (element) => element.scrollWidth <= element.clientWidth + 1,
            );
            const hero = document.querySelector(".ce-hero")?.getBoundingClientRect();
            const shortcuts = [...document.querySelectorAll(".poster")];
            return (
              fitsWidth &&
              shortcuts.every((shortcut, index) => {
                const bounds = shortcut.getBoundingClientRect();
                const title = shortcut.querySelector(".poster-label")!;
                const art = shortcut.querySelector("img")!.getBoundingClientRect();
                if (hero && bounds.bottom > hero.bottom + 1) return false;
                if (document.body.classList.contains("home")) {
                  const label = title.getBoundingClientRect();
                  return (
                    art.height > 60 &&
                    parseFloat(getComputedStyle(title).fontSize) >= 15 &&
                    label.bottom <= bounds.bottom &&
                    (innerWidth <= 600 ? art.bottom <= label.top : art.right < label.left)
                  );
                }
                if (innerWidth > 600) return art.height > 60;
                const previous = shortcuts[index - 1]?.getBoundingClientRect();
                return (
                  bounds.width > innerWidth * 0.7 &&
                  (!previous || bounds.top >= previous.bottom + 8) &&
                  parseFloat(getComputedStyle(title).fontSize) >= 18 &&
                  art.right < title.getBoundingClientRect().left
                );
              })
            );
          });
          expect.soft(fits, path + " at " + width).toBeTruthy();
          if (
            process.env.LAYOUT_PREVIEWS &&
            [390, 1440].includes(width) &&
            (settings || ["/", "/login", "/" + role + "/dashboard"].includes(path))
          ) {
            const name = path.slice(1).replace("/", "-") || "home";
            await page.screenshot({
              path: `../storage/framework/testing/preview-${name}-${width}.png`,
              animations: "disabled",
            });
          }
          if (process.env.LAYOUT_PREVIEWS && settings) {
            await page.locator(".campus-card").screenshot({
              path: `../storage/framework/testing/${role}-card-${width}-${serial}.png`,
              animations: "disabled",
            });
          }
        }
        await page.setViewportSize(initial);
      }
      for (const image of await page.locator(".poster img").all()) {
        expect(await image.evaluate((img: HTMLImageElement) => img.naturalWidth)).toBeGreaterThan(
          0,
        );
      }
      if (process.env.LAYOUT_PREVIEWS) {
        const file = path.replace(/[^a-z0-9]+/gi, "-");
        await page.screenshot({
          path: "../storage/framework/testing/" + info.project.name + file + ".png",
          animations: "disabled",
        });
      }
    }

    if (role === "admin") {
      await visit("/signup");
      await visit("/login");
      await page.addScriptTag({ url: "/js/app.js" });
      expect(
        await page.evaluate(() => {
          const legacy = window as unknown as {
            axios: { defaults: { headers: { common: Record<string, string> } } };
            _: { sum(values: number[]): number };
          };
          return [legacy.axios.defaults.headers.common["X-Requested-With"], legacy._.sum([2, 3])];
        }),
      ).toEqual(["XMLHttpRequest", 5]);
      await visit("/");
      await page.getByRole("banner").getByRole("link", { name: "Sign in" }).click();
      const password = page.locator("#userpassword");
      const visibility = page.getByRole("button", { name: "Show password" });
      await visibility.click();
      await expect(password).toHaveAttribute("type", "text");
      await visibility.click();
      await expect(password).toHaveAttribute("type", "password");
      await page.locator("#useremail").fill("admin@example.test");
      await page.locator("#userpassword").fill(process.env.BROWSER_ADMIN_PASSWORD!);
      await page.getByRole("button", { name: "Sign in" }).click();
    } else {
      await visit("/signup/" + role);
      const password = randomBytes(16).toString("hex");
      const fields = {
        fname: "Alex",
        lname: "Garcia",
        tele: "01234567890",
        address: "Campus",
        dob: "2001-01-01",
        subject: "Algebra",
        newemail: randomBytes(8).toString("hex") + "@example.test",
        newpassword: password,
        cpassword: password,
      };
      for (const [key, value] of Object.entries(fields)) {
        const field = page.locator("#" + key);
        if (await field.count()) await field.fill(value);
      }
      await page.getByRole("button", { name: "Sign Up" }).click();
    }
    await expect(page).toHaveURL("/" + role + "/dashboard");
    const darkMode = page.getByRole("switch", { name: "Dark mode" });
    await darkMode.click();
    await expect(darkMode).toBeChecked();
    await page.getByRole("search").getByRole("searchbox").fill("Algebra");
    await page.getByRole("button", { name: "Search" }).click();
    await expect(page).toHaveURL("/" + role + (role === "admin" ? "/faculty" : "/schedule"));
    const pages = ["dashboard", "schedule", "appointment", "settings", "concerns", "announcements"];
    if (role !== "admin") pages.push("consultations", "messages");
    if (role === "faculty") pages.push("availability");
    if (role !== "student") pages.push("student", "academics", "reports");
    if (role === "admin") pages.push("accounts", "audit");
    if (role !== "faculty") pages.push("faculty");
    if (role !== "admin") pages.push("settings?action=edit", "settings?action=view");
    if (role === "student")
      pages.push("schedule?action=add-session", "concerns?new=faculty", "concerns?new=dean");
    if (role === "admin") pages.push("faculty?action=add&id=none&error=0");
    if (role === "faculty") pages.push("settings?action=availability", "settings?action=history");
    for (const path of pages) {
      await visit("/" + role + "/" + path);
      await expect(page.locator("#notification-btn")).toBeVisible();
    }
    await page.keyboard.press("Escape");
    await expect(page.locator(".overlay")).toHaveCount(0);
    await page.goto("/" + role + "/dashboard");
    for (const width of [320, 360, 375, 390, 410, 767, 768, 820, 1023, 1024, 1440]) {
      await page.setViewportSize({ width, height: 800 });
      expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
      await expect(page.locator("#menuToggleButton")).toBeVisible({ visible: width < 1024 });
      if (width < 1024) {
        const header = page.locator(".ce-top");
        const menu = await header.locator("#menuToggleButton").boundingBox();
        const bell = await header.locator("#notification-btn").boundingBox();
        expect(bell?.y).toBe(menu?.y);
        expect((await darkMode.boundingBox())?.y).toBe(menu?.y);
        expect(bell!.width).toBeGreaterThanOrEqual(44);
        expect(bell!.height).toBeGreaterThanOrEqual(44);
        if (role !== "admin") {
          const messages = await header
            .getByRole("button", { name: "Open messages" })
            .boundingBox();
          expect(messages?.y).toBe(menu?.y);
          expect(messages!.width).toBeGreaterThanOrEqual(44);
        }
        const toggle = header.locator("#menuToggleButton");
        await toggle.click();
        await expect(page.locator("#sidebar [aria-current]")).toBeFocused();
        await expect(page.locator(".ce-frame")).toHaveJSProperty("inert", true);
        await page.keyboard.press("Escape");
        await expect(toggle).toBeFocused();
        await expect(page.locator("#sidebar")).toHaveJSProperty("inert", true);
      }
    }
    if (role === "student") {
      await page.goto("/student/schedule");
      await page.getByLabel("Seat availability").selectOption("mine");
      await page.getByRole("search").getByRole("button", { name: "Search" }).click();
      await expect(page.getByText("No sessions match these filters.")).toBeVisible();
      await page.getByRole("link", { name: "Clear", exact: true }).click();
      await expect(page.getByLabel("Seat availability")).toHaveValue("");
    }
    if (role !== "admin") {
      await page.goto("/" + role + "/settings?action=edit");
      const dialog = page.getByRole("dialog");
      await expect(dialog.locator('input[type="password"]')).toHaveCount(0);
      await dialog.locator('[name="name"]').fill("Edited Person");
      await dialog.locator('[type="submit"]').click();
      await expect(dialog).toContainText("Profile updated");
      await dialog.getByText("OK", { exact: true }).click();
      await expect(page.locator(".campus-card h2")).toHaveText("Edited Person");
      await expect(page.locator(".campus-card__barcode strong")).toHaveText(serial!);
      await page.getByText("Delete account", { exact: true }).click();
      await dialog.getByText("Keep account", { exact: true }).click();
      await page.getByText("Delete account", { exact: true }).click();
      await dialog.getByRole("button", { name: "Yes, delete" }).click();
      await expect(page).toHaveURL("/login");
    }
    expect(errors).toEqual([]);
  });
}
