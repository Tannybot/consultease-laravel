import { expect, test, type Page } from "@playwright/test";
import { randomBytes } from "node:crypto";

async function submit(page: Page, url: string, fields: Record<string, string>) {
  const token = await page.locator('input[name="_token"]').first().inputValue();
  const response = await page.request.post(url, { form: { ...fields, _token: token } });
  expect(response.ok()).toBeTruthy();
  return response.url();
}

test("a second student's reservation protects the session and appears on the faculty calendar", async ({
  page,
  browser,
  baseURL,
}) => {
  test.setTimeout(60000);
  const errors: string[] = [];
  const faculty = await browser.newPage({ baseURL });
  const guest = await browser.newPage({ baseURL });
  const uid = randomBytes(6).toString("hex");
  const title = "Lab <b>" + uid;
  try {
    for (const member of [faculty, page, guest]) {
      member.on("pageerror", (error) => errors.push(error.message));
      member.on("console", (message) => {
        if (message.type() === "error") errors.push(message.text());
      });
      await member.route("https://**", (route) => {
        // Do not load an external delivery SDK or contact a mail provider in tests.
        return route.fulfill({
          contentType: route.request().resourceType() === "script" ? "text/javascript" : "text/css",
          body: "",
        });
      });
      const role = member === faculty ? "faculty" : "student";
      const password = randomBytes(14).toString("hex");
      await member.goto("/signup/" + role);
      const target = await submit(member, "/signup/" + role, {
        fname: "Test",
        lname: uid,
        tele: "01234567890",
        address: "Campus",
        dob: "2001-01-01",
        subject: "Algebra",
        newemail: randomBytes(8).toString("hex") + "@example.test",
        newpassword: password,
        cpassword: password,
      });
      expect(target).toContain("/" + role + "/dashboard");
    }

    await faculty.goto("/faculty/settings?action=availability");
    await page.goto("/student/schedule?action=add-session");
    const today = await page.locator("#date").getAttribute("min");
    const day = new Date(today + "T00:00:00Z").getUTCDay() || 7;
    await faculty.locator('input[name="start_time[' + day + '][]"]').fill("08:00");
    await faculty.locator('input[name="end_time[' + day + '][]"]').fill("22:00");
    await faculty.getByRole("button", { name: "Save Availability" }).click();
    await expect(faculty).toHaveURL(/faculty\/settings$/);

    await page.locator("#title").fill(title);
    await page.locator("#purpose").fill("Review");
    await page.locator("#docid").selectOption({ label: "Test " + uid });
    await page.locator("#date").fill(today!);
    await page.locator("#time").fill("14:00");
    await page.locator("#nop").fill("2");
    await page.locator("input[name='shedulesubmit']").click();
    await expect(page.getByText("Session scheduled", { exact: true })).toBeVisible();
    await page.goto("/student/schedule");
    const card = page.locator(".record-card").filter({ hasText: title });
    await expect(card.getByText("Delete Session")).toBeVisible();

    await guest.goto("/student/schedule");
    const otherCard = guest.locator(".record-card").filter({ hasText: title });
    await expect(otherCard.getByText("Delete Session")).toHaveCount(0);
    const log = guest.waitForResponse((response) =>
      response.url().endsWith("/api/notifications/log"),
    );
    await otherCard.getByText("Book Now").click();
    await expect(guest.getByText(/email to your faculty member could not be sent/)).toBeVisible();
    expect((await log).status()).toBe(200);
    await page.reload();
    await expect(card.getByText("Delete Session")).toHaveCount(0);
    await expect(card).toContainText("1 / 2");

    await faculty.goto("/faculty/appointment");
    await faculty.locator('[data-date="' + today + '"]').press("Enter");
    await expect(faculty.locator(".book-meta")).toContainText(title);
    await faculty.getByRole("button", { name: /Done/ }).click();
    await expect(faculty.locator(".has-appointment")).toHaveCount(0);
    await faculty.goto("/faculty/settings?action=history");
    await expect(faculty.locator(".history-table")).toContainText(title);
    expect(errors).toEqual([]);
  } finally {
    await faculty.close();
    await guest.close();
  }
});
