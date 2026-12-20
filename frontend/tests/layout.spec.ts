import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";

for (const role of ["student", "faculty", "admin"]) {
  test(role + " workspace fits the screen", async ({ page }, info) => {
    const errors: string[] = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await page.route("https://**", (route) => route.abort());
    async function visit(path: string) {
      const response = await page.goto(path);
      expect(response?.status(), path).toEqual(200);
      await page.evaluate(() => document.fonts.ready);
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
    await page.getByRole("search").getByRole("searchbox").fill("Algebra");
    await page.getByRole("button", { name: "Search" }).click();
    await expect(page).toHaveURL("/" + role + (role === "admin" ? "/faculty" : "/schedule"));
    const pages = ["dashboard", "schedule", "appointment", "settings"];
    if (role !== "student") pages.push("student");
    if (role !== "faculty") pages.push("faculty");
    if (role !== "admin") pages.push("settings?action=edit", "settings?action=view");
    if (role === "student") pages.push("schedule?action=add-session");
    if (role === "admin") pages.push("faculty?action=add&id=none&error=0");
    if (role === "faculty") pages.push("settings?action=availability", "settings?action=history");
    for (const path of pages) {
      await visit("/" + role + "/" + path);
      await expect(page.locator("#notification-btn")).toBeVisible();
    }
    await page.keyboard.press("Escape");
    await expect(page.locator(".overlay")).toHaveCount(0);
    await page.goto("/" + role + "/dashboard");
    for (const width of [320, 768, 820, 1024]) {
      await page.setViewportSize({ width, height: 800 });
      expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
      await expect(page.locator("#menuToggleButton")).toBeVisible({ visible: width <= 768 });
    }
    if (role !== "admin") {
      await page.goto("/" + role + "/settings?action=edit");
      const dialog = page.getByRole("dialog");
      const password = randomBytes(16).toString("hex");
      await dialog.locator('[name="name"]').fill("Edited Person");
      await dialog.locator('[name="password"]').fill(password);
      await dialog.locator('[name="cpassword"]').fill(password);
      await dialog.locator('[type="submit"]').click();
      await expect(dialog).toContainText("Profile updated");
      await dialog.getByText("OK", { exact: true }).click();
      await page.getByText("Delete account", { exact: true }).click();
      await dialog.getByText("Keep account", { exact: true }).click();
      await page.getByText("Delete account", { exact: true }).click();
      await dialog.getByRole("button", { name: "Yes, delete" }).click();
      await expect(page).toHaveURL("/login");
    }
    expect(errors).toEqual([]);
  });
}
