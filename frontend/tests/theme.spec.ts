import { expect, test } from "@playwright/test";
import { expectReadable } from "./contrast";

test("dark mode follows the device until a choice is saved across pages", async ({ page }) => {
  await page.emulateMedia({ colorScheme: "light", reducedMotion: "reduce" });
  await page.goto("/");
  const toggle = page.getByRole("switch", { name: "Dark mode" });
  const scene = page.getByRole("switch", { name: "Night scene" });
  await expect(toggle).not.toBeChecked();
  await page.emulateMedia({ colorScheme: "dark" });
  await expect(toggle).toBeChecked();
  await expect(scene).toBeChecked();
  await scene.click();
  await expect(scene).not.toBeChecked();
  await expect(toggle).toBeChecked();
  await expectReadable(page);
  await toggle.press("Space");
  await expect(toggle).not.toBeChecked();
  await page.reload();
  await expect(toggle).not.toBeChecked();
  await toggle.click();
  await page.emulateMedia({ colorScheme: "light" });
  await expect(toggle).toBeChecked();
  await expect(scene).toBeChecked();
  await expectReadable(page);
  for (const name of ["Students", "Faculty", "FAQs"]) {
    await page.locator(".slide-links").getByText(name, { exact: true }).click();
    if (name === "FAQs") await page.locator("#faq-1 summary").click();
    await expectReadable(page);
  }
  await page.locator(".account-links [data-login]").click();
  await expect(page.getByRole("dialog", { name: "Welcome back" })).toBeVisible();
  await expectReadable(page);
  await page.keyboard.press("Escape");
  await page.locator(".account-links").getByText("About Us").click();
  await expect(page).toHaveURL("/about");
  await expect(toggle).toBeChecked();
  await expectReadable(page);
  for (const path of ["/login", "/signup", "/signup/student", "/signup/faculty", "/missing-page"]) {
    const response = await page.goto(path);
    expect(response?.status()).toBe(path === "/missing-page" ? 404 : 200);
    await expect(toggle).toBeChecked();
    await expectReadable(page);
  }
  await toggle.click();
  await page.goto("/");
  await expect(toggle).not.toBeChecked();
});

test("other tabs follow the switch even when the night image fails", async ({ page }) => {
  await page.emulateMedia({ colorScheme: "light" });
  await page.route("**/img/valley-night.webp", (route) => route.abort(), { times: 1 });
  await page.goto("/");
  const other = await page.context().newPage();
  await other.goto("/login");
  const toggle = other.getByRole("switch", { name: "Dark mode" });
  await toggle.click();
  await expect(page.getByRole("switch", { name: "Dark mode" })).toBeChecked();
  await expect(page.locator(".scene-status")).toContainText("unavailable");
  const scene = page.getByRole("switch", { name: "Night scene" });
  await expect(scene).not.toBeChecked();
  await scene.click();
  await expect(scene).not.toHaveAttribute("aria-busy", "true");
  await expect(scene).toBeChecked();
  await expectReadable(page);
  await page.getByRole("switch", { name: "Dark mode" }).click();
  await expect(toggle).not.toBeChecked();
});

test("the switch works when the browser blocks preference storage", async ({ page }) => {
  await page.addInitScript(() => {
    Object.defineProperty(window, "localStorage", {
      get() {
        throw new DOMException("Blocked", "SecurityError");
      },
    });
  });
  await page.emulateMedia({ colorScheme: "light" });
  await page.goto("/");
  const toggle = page.getByRole("switch", { name: "Dark mode" });
  await toggle.click();
  await expect(toggle).toBeChecked();
  await expectReadable(page);
  await toggle.click();
  await expect(toggle).not.toBeChecked();
});
