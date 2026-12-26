import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";
import { expectReadable } from "./contrast";

test("student inbox uses the Laravel session, CSRF and keyboard controls", async ({
  page,
  isMobile,
}) => {
  const errors: string[] = [];
  if (isMobile) await page.emulateMedia({ colorScheme: "dark" });
  page.on("pageerror", (error) => errors.push(error.message));
  page.on("console", (message) => {
    if (message.type() === "error") errors.push(message.text());
  });
  await page.route("https://fonts.googleapis.com/**", (route) =>
    route.fulfill({ contentType: "text/css", body: "" }),
  );
  await page.goto("/signup/student");
  const password = randomBytes(16).toString("hex");
  const fields = {
    fname: "Test",
    lname: "Student",
    address: "Campus",
    dob: "2001-01-01",
    tele: "01234567890",
    newemail: randomBytes(8).toString("hex") + "@example.test",
    newpassword: password,
    cpassword: password,
  };
  for (const [name, value] of Object.entries(fields)) await page.locator("#" + name).fill(value);
  await page.getByRole("button", { name: "Sign Up" }).click();
  await expect(page).toHaveURL(/student\/dashboard$/);
  const trigger = page.locator("#notification-btn");
  const toggle = page.locator("#menuToggleButton");
  const dialog = page.getByRole("dialog", { name: "Notifications" });
  await expect(page.locator("#notificationPanel")).toHaveJSProperty(
    "tagName",
    process.env.NOTIFICATIONS_BUNDLE === "false" ? "DIV" : "DIALOG",
  );
  if (isMobile) {
    await toggle.click();
    await expect(page.getByRole("navigation")).toBeVisible();
    await page.keyboard.press("Escape");
    await expect(toggle).toBeFocused();
  }
  async function open() {
    await trigger.click();
    await expect(dialog).toBeVisible();
    // The Blade fallback slides in. Measure the final position after its CSS transition.
    await dialog.evaluate(async (panel) => {
      await Promise.all(panel.getAnimations().map((animation) => animation.finished));
    });
    const box = await dialog.boundingBox();
    expect(box?.x).toBeGreaterThanOrEqual(0);
    expect(box!.x + box!.width).toBeLessThanOrEqual(page.viewportSize()!.width + 1);
  }
  await page.route(
    "**/api/notifications",
    (route) => route.fulfill({ json: { unexpected: true } }),
    { times: 1 },
  );
  await open();
  await expect(dialog.getByRole("alert")).toContainText("Could not load notifications");
  if (isMobile) await expectReadable(page);
  await dialog.getByRole("button", { name: "Try again" }).click();
  await expect(dialog.getByText("No new notifications.")).toBeVisible();
  await dialog.getByRole("button", { name: "Close notifications" }).click();
  await expect(dialog).toBeHidden();
  const token = await page.locator('input[name="_token"]').first().inputValue();
  const data = { title: "Schedule notice", message: "Details <b>as text</b>" };
  for (const path of ["log", "read"]) {
    const denied = await page.request.post("/api/notifications/" + path, {
      headers: { Accept: "application/json" },
      data,
    });
    expect(denied.status()).toBe(419);
  }
  const created = await page.request.post("/api/notifications/log", {
    headers: { "X-CSRF-TOKEN": token, Accept: "application/json" },
    data,
  });
  expect(created.status()).toBe(200);
  // Simulate session loss between the list and its receipt. Hide the old contents
  // and leave the actual notification unread for the next successful request.
  await page.route(
    "**/api/notifications/read",
    (route) => route.fulfill({ status: 302, headers: { Location: "/login" } }),
    { times: 1 },
  );
  await open();
  const notice = dialog.getByRole("button", { name: /Schedule notice/ });
  await expect(dialog.getByRole("alert")).toContainText("Your session has expired.");
  await expect(notice).toHaveCount(0);
  await page.keyboard.press("Escape");
  await expect(dialog).toBeHidden();
  const receipt = page.waitForResponse((response) =>
    response.url().endsWith("/api/notifications/read"),
  );
  await open();
  await expect(notice.getByText("New", { exact: true })).toBeVisible();
  await expect(notice).toHaveAttribute("aria-expanded", "false");
  await notice.press("Enter");
  await expect(notice.getByText(data.message)).toBeVisible();
  if (isMobile) await expectReadable(page);
  await notice.press("Space");
  await expect(notice).toHaveAttribute("aria-expanded", "false");
  expect((await receipt).status()).toBe(200);
  await page.keyboard.press("Escape");
  await expect(dialog).toBeHidden();
  await expect(trigger).toBeFocused();
  await open();
  await expect(notice).toBeVisible();
  await expect(dialog.locator(".unread")).toHaveCount(0);
  await expect(notice.getByText("New", { exact: true })).toHaveCount(0);
  await page.keyboard.press("Escape");
  await expect(dialog).toBeHidden();
  await page.context().clearCookies();
  await open();
  await expect(dialog.getByRole("alert")).toContainText("Your session has expired.");
  await expect(notice).toHaveCount(0);
  await dialog.getByRole("link", { name: "Sign in again" }).click();
  await expect(page).toHaveURL("/login");
  expect(errors).toEqual([]);
});
