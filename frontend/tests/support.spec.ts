import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";

test("a student can reach the Dean privately and review the response", async ({
  page,
  browser,
  baseURL,
}) => {
  test.setTimeout(90000);
  const dean = await browser.newPage({ baseURL, viewport: page.viewportSize() });
  const managed = process.env.BROWSER_SUPPORT_MODE === "managed";
  const toggleSupport = async (enable: boolean) => {
    await dean.goto("/admin/settings");
    if (enable) await dean.getByRole("checkbox", { name: /I confirm/ }).check();
    dean.once("dialog", (dialog) => dialog.accept());
    await dean.getByRole("button", { name: enable ? "Enable support" : "Disable support" }).click();
    await expect(dean.getByText("Permission saved.")).toBeVisible();
  };
  try {
    for (const actor of [page, dean]) {
      await actor.route(
        (url) => url.origin !== baseURL,
        (route) => route.abort(),
      );
    }
    await dean.goto("/login");
    await dean.locator("#useremail").fill("admin@example.test");
    await dean.locator("#userpassword").fill(process.env.BROWSER_ADMIN_PASSWORD!);
    await dean.getByRole("button", { name: "Sign in" }).click();
    await expect(dean).toHaveURL("/admin/dashboard");
    const password = randomBytes(15).toString("hex");
    await page.goto("/signup/student");
    for (const [key, value] of Object.entries({
      fname: "Test",
      lname: "Student",
      tele: "01234567890",
      address: "Campus",
      dob: "2001-01-01",
      newemail: randomBytes(8).toString("hex") + "@example.test",
      newpassword: password,
      cpassword: password,
    })) {
      await page.locator("#" + key).fill(value);
    }
    await page.getByRole("button", { name: "Sign Up" }).click();
    if (managed) {
      await expect(page).toHaveURL("/student/dashboard");
      await expect(page.locator("#sidebar a[href$='/concerns']")).toHaveCount(0);
      await toggleSupport(true);
      await page.reload();
    }
    await page.getByRole("link", { name: "Confidential report to Dean" }).click();
    await expect(page.locator('[name="facid"]')).toHaveCount(0);
    await page.locator('[name="body"]').fill("Private <example>");
    await page.getByRole("button", { name: "Send to Dean" }).click();
    await expect(page.locator(".prose")).toHaveText("Private <example>");
    const params = new URL(page.url()).search;
    await dean.goto("/admin/dashboard");
    await dean.getByRole("link", { name: /Confidential \(/ }).click();
    await dean.locator('a[href$="' + params + '"]').click();
    for (const action of ["start", "resolve"]) {
      await dean.locator('select[name="action"]').selectOption(action);
      await dean.locator('[name="body"]').fill("Response " + action);
      await dean.getByRole("button", { name: "Save update" }).click();
      await expect(dean.getByText("Response " + action)).toBeVisible();
    }
    await page.reload();
    await expect(page.getByText("Response resolve")).toBeVisible();
    await page.locator('select[name="action"]').selectOption("reopen");
    await page.locator('[name="body"]').fill("Follow up");
    await page.getByRole("button", { name: "Save update" }).click();
    await expect(page.locator(".state")).toHaveText("reopened");
    for (const width of [320, 375, 390, 768, 1024, 1440]) {
      await page.setViewportSize({ width, height: 820 });
      expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
    }
    if (managed) {
      await toggleSupport(false);
      await page.goto("/student/dashboard");
      await expect(page.locator("#sidebar a[href$='/concerns']")).toHaveCount(0);
      await expect(page.locator("#sidebar a[href$='/messages']")).toHaveCount(0);
    }
  } finally {
    await dean.close();
  }
});
