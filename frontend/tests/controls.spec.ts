import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";

test.beforeEach(async ({ page, baseURL }) => {
  await page.route(
    (url) => url.origin !== baseURL,
    (route) => route.fulfill({ contentType: "text/css", body: "" }),
  );
});

test("admin add, reset, view, edit, remove, and sign out", async ({ page, isMobile }) => {
  const uid = randomBytes(6).toString("hex");
  const password = randomBytes(16).toString("hex");
  await page.goto("/login");
  await page.locator("#useremail").fill("admin@example.test");
  await page.locator("#userpassword").fill(process.env.BROWSER_ADMIN_PASSWORD!);
  await page.getByRole("button", { name: "Sign in" }).click();
  await expect(page).toHaveURL("/admin/dashboard");
  await page.goto("/admin/faculty");
  await page.getByText("Add New Faculty").click();
  const dialog = page.getByRole("dialog");
  await page.locator("#add_name").fill("Reset");
  await dialog.getByRole("button", { name: "Reset" }).click();
  await expect(page.locator("#add_name")).toHaveValue("");
  const fields = {
    name: "Faculty " + uid,
    email: uid + "@example.test",
    tele: "01234567890",
    spec: "Statistics",
    password,
    cpassword: password,
  };
  for (const [key, value] of Object.entries(fields)) {
    await page.locator("#add_" + key).fill(value);
  }
  await dialog.getByRole("button", { name: "Add", exact: true }).click();
  await expect(dialog).toContainText("Faculty added successfully");
  await page.goto("/admin/faculty");
  const card = page.locator(".record-card").filter({ hasText: uid });
  await card.getByText("View", { exact: true }).click();
  await expect(dialog).toContainText("Statistics");
  await page.keyboard.press("Escape");
  await expect(card.getByText("View", { exact: true })).toBeFocused();
  await card.getByText("Edit", { exact: true }).click();
  await page.locator("#edit_name").fill("Edited " + uid);
  await page.locator("#edit_password").fill(password);
  await page.locator("#edit_cpassword").fill(password);
  await dialog.getByRole("button", { name: "Save" }).click();
  await expect(dialog).toContainText("Faculty updated successfully");
  await page.goto("/admin/faculty");
  await card.getByText("Remove").click();
  await expect(dialog).toContainText("Edited " + uid);
  await dialog.getByRole("button", { name: "Yes, delete" }).click();
  await expect(page).toHaveURL("/admin/faculty");
  await expect(card).toHaveCount(0);
  if (isMobile) await page.locator("#menuToggleButton").click();
  await page.getByRole("button", { name: "Log out" }).click();
  await expect(page).toHaveURL("/login");
  await page.goto("/admin/dashboard");
  await expect(page).toHaveURL("/login");
});

test("browser POST routes reject requests without a token", async ({ page }) => {
  await page.goto("/login");
  const paths = [
    "login",
    "logout",
    "signup/role",
    "signup/student",
    "signup/faculty",
    "settings/google-2fa/enable",
    "settings/google-2fa/disable",
    "api/notifications/log",
    "api/notifications/read",
    ...["admin", "student", "faculty"].flatMap((role) =>
      ["schedule", "schedule/delete", "appointment/delete"].map((path) => role + "/" + path),
    ),
    ...["student", "faculty"].flatMap((role) =>
      ["settings", "settings/edit", "settings/delete"].map((path) => role + "/" + path),
    ),
    "student/faculty",
    "student/schedule/add",
    "student/appointment",
    "faculty/appointment/done",
    "faculty/submit-review",
    "admin/appointment",
    "admin/student",
    "admin/faculty",
    "admin/faculty/add",
    "admin/faculty/edit",
    "admin/faculty/delete",
  ];
  for (const path of paths) {
    const response = await page.request.post("/" + path, {
      headers: { Accept: "application/json" },
      maxRedirects: 0,
    });
    expect(response.status(), path).toBe(419);
  }
});
