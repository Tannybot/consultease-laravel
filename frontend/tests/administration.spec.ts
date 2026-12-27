import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";

test("Dean navigation, academic catalog, notices, reports and audit", async ({
  page,
  isMobile,
}) => {
  test.setTimeout(100000);
  const uid = randomBytes(6).toString("hex");
  await page.route("https://**", (route) => route.abort());
  await page.goto("/login");
  await page.locator("#useremail").fill("admin@example.test");
  await page.locator("#userpassword").fill(process.env.BROWSER_ADMIN_PASSWORD!);
  await page.getByRole("button", { name: "Sign in" }).click();
  await expect(page).toHaveURL("/admin/dashboard");
  const visit = async (name: string) => {
    if (isMobile) await page.locator("#menuToggleButton").click();
    await page.locator("#sidebar").getByRole("link", { name, exact: true }).click();
    await expect(page.locator("h1")).toHaveText(name);
  };
  if (!isMobile) {
    const toggle = page.getByRole("button", { name: "Toggle sidebar" });
    await toggle.click();
    await expect(page.locator("#sidebar")).toBeHidden();
    await toggle.click();
  }
  await visit("Students");
  await page.getByRole("link", { name: "Add student" }).click();
  const password = randomBytes(16).toString("hex");
  await page.getByLabel("Full name").fill("Student " + uid);
  await page.getByLabel("Sign-in email").fill(uid + "@example.test");
  await page.getByLabel("Password", { exact: true }).fill(password);
  await page.getByLabel("Confirm password").fill(password);
  await page.getByRole("button", { name: "Save student" }).click();
  await expect(page.getByText("Student saved.")).toBeVisible();
  await visit("Students");
  const student = page.locator(".ce-person").filter({ hasText: uid });
  await student.getByRole("link", { name: "Edit student" }).click();
  await expect(page.getByLabel("Sign-in email")).toHaveAttribute("readonly", "");
  await page.getByLabel("Full name").fill("Edited " + uid);
  await page.getByRole("button", { name: "Save student" }).click();
  await visit("Students");
  await expect(student).toContainText("Edited " + uid);
  await visit("System settings");
  await expect(page.getByRole("heading", { name: "Concerns and private messages" })).toBeVisible();
  await visit("Academics");
  await page.getByText("Add course", { exact: true }).click();
  await page
    .getByLabel("Course name")
    .filter({ visible: true })
    .fill("Course " + uid);
  await page.getByRole("button", { name: "Save course" }).click();
  await expect(page.getByText("Academic records updated.")).toBeVisible();
  await page.getByText("Add subject", { exact: true }).click();
  const subject = page.locator("details[open]");
  await subject.locator('[name="name"]').fill("Subject " + uid);
  await subject.locator('[name="course_id"]').selectOption({ label: "Course " + uid });
  await subject.getByRole("button", { name: "Save subject" }).click();
  await expect(page.locator("summary").filter({ hasText: "Subject " + uid })).toBeVisible();
  await visit("Announcements");
  await page.getByText("New announcement").click();
  await page.locator('details[open] [name="title"]').fill("Notice " + uid);
  await page.locator('details[open] [name="body"]').fill("Announcement <example>");
  await page.getByRole("button", { name: "Publish" }).click();
  await expect(page.getByRole("heading", { name: "Notice " + uid })).toBeVisible();
  await visit("Reports");
  await page.locator('[name="period"]').selectOption("semester");
  await page.getByRole("button", { name: "Generate report" }).click();
  await expect(
    page.locator("section").filter({ hasText: "Resolution by intake month" }).locator(".chart"),
  ).toHaveCount(6);
  const file = page.waitForEvent("download");
  await page.getByRole("link", { name: "Export CSV" }).click();
  expect((await file).suggestedFilename()).toMatch(/^consultations-.*csv$/);
  await visit("Audit log");
  await page.locator('[name="event"]').fill("report.export");
  await page.getByRole("button", { name: "Filter" }).click();
  await expect(page.getByText("report.export").first()).toBeVisible();
});
