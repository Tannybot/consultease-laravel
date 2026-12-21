import { expect, test, type Page } from "@playwright/test";
import { randomBytes } from "node:crypto";
import { readFile } from "node:fs/promises";
import { expectReadable } from "./contrast";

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
  const viewport = page.viewportSize();
  const faculty = await browser.newPage({ baseURL, viewport, colorScheme: "dark" });
  const guest = await browser.newPage({ baseURL, viewport });
  const uid = randomBytes(6).toString("hex");
  const title = '=Lab, "quoted" <b>' + uid;
  try {
    for (const member of [faculty, page, guest]) {
      member.on("pageerror", (error) => errors.push(error.message));
      member.on("console", (message) => {
        if (message.type() === "error") {
          const url = message.location().url;
          errors.push(message.text() + (url ? " " + new URL(url).pathname : ""));
        }
      });
      member.on("response", (response) => {
        if (response.status() >= 400) {
          errors.push(response.status() + " " + new URL(response.url()).pathname);
        }
      });
      await member.route(
        (url) => url.origin !== baseURL,
        (route) => {
          // Do not load an external delivery SDK or contact a mail provider in tests.
          return route.fulfill({
            contentType:
              route.request().resourceType() === "script" ? "text/javascript" : "text/css",
            body:
              member === page && route.request().resourceType() === "script"
                ? "window.emailjs = {init() {}, async send() {}};"
                : "",
          });
        },
      );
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
    const add = faculty.getByRole("button", { name: /^Add time for/ });
    await add.click();
    await expect(faculty.locator("#start-" + day + "-1")).toBeFocused();
    await faculty.locator("#start-" + day + "-1").fill("22:15");
    await faculty.locator("#end-" + day + "-1").fill("23:00");
    await faculty.getByRole("button", { name: "Save Availability" }).click();
    await expect(faculty).toHaveURL(/faculty\/settings$/);
    await faculty.goto("/faculty/settings?action=availability");
    await expect(faculty.locator("#start-" + day + "-1")).toHaveValue(/^22:15/);

    await page.locator("#title").fill(title);
    await page.locator("#purpose").fill("Review");
    await page.locator("#docid").selectOption({ label: "Test " + uid });
    await page.locator("#date").fill(today!);
    await page.locator("#time").fill("07:00");
    await page.locator("#nop").fill("2");
    await page.locator("input[name='shedulesubmit']").click();
    await expect(page.getByRole("alert")).toContainText("unavailable");
    await expect(page.locator("#title")).toHaveValue(title);
    await expect(page.locator("#purpose")).toHaveValue("Review");
    await expect(page.locator("#docid option:checked")).toHaveText("Test " + uid);
    await expect(page.locator("#date")).toHaveValue(today!);
    await expect(page.locator("#nop")).toHaveValue("2");
    await page.locator("#time").fill("14:00");
    await page.locator("input[name='shedulesubmit']").click();
    await expect(page.getByText("Session scheduled", { exact: true })).toBeVisible();
    await page.goto("/student/schedule");
    const card = page.locator(".record-card").filter({ hasText: title });
    await expect(card.getByText("Delete Session")).toBeVisible();

    await page.getByRole("button", { name: "List view" }).click();
    await expect(page.locator(".record-card-grid")).toHaveClass(/as-list/);
    await page.reload();
    await expect(page.getByRole("button", { name: "List view" })).toHaveAttribute(
      "aria-pressed",
      "true",
    );
    await page.getByRole("button", { name: "Grid view" }).click();
    await expect(page.locator(".record-card-grid")).not.toHaveClass(/as-list/);

    await guest.goto("/student/schedule");
    const otherCard = guest.locator(".record-card").filter({ hasText: title });
    await expect(otherCard.getByText("Delete Session")).toHaveCount(0);
    const log = guest.waitForResponse((response) =>
      response.url().endsWith("/api/notifications/log"),
    );
    await otherCard.getByText("Book Now").click();
    await expect(guest.getByText(/email to your faculty member could not be sent/)).toBeVisible();
    expect((await log).status()).toBe(200);
    await guest.goto("/student/dashboard");
    await guest.keyboard.press("/");
    await expect(guest.getByRole("searchbox")).toBeFocused();
    const agenda = guest.locator(".agenda");
    await agenda.getByRole("button", { name: "Tomorrow" }).click();
    await expect(agenda.getByRole("status")).toBeVisible();
    await agenda.getByRole("button", { name: "Today" }).click();
    await agenda.getByText(title, { exact: true }).click();
    await expect(agenda.getByText(/Booking #/)).toBeVisible();
    await guest.locator(".poster").last().click();
    await expect(guest).toHaveURL("/student/appointment");
    await guest.getByRole("button", { name: "Today" }).click();
    await expect(guest.locator('input[name="sheduledate"]')).toHaveValue(today!);
    await expect(guest.locator(".record-card")).toContainText(title);
    await page.reload();
    await expect(card.getByText("Delete Session")).toHaveCount(0);
    await expect(card).toContainText("1 / 2");

    // A local SDK stub exercises the success path without a delivery request.
    const success = page.waitForResponse((response) =>
      response.url().endsWith("/api/notifications/log"),
    );
    await card.getByText("Book Now").click();
    expect((await success).request().postDataJSON().title).toBe("Booking Email Sent");
    await page.getByText("Cancel Booking", { exact: true }).click();
    await expect(page.getByRole("dialog")).toContainText(title);
    await page.getByRole("button", { name: "Yes, cancel" }).click();
    await expect(page).toHaveURL("/student/appointment");
    await expect(page.getByText("Appointment successfully cancelled.")).toBeVisible();
    await page.goto("/student/schedule");
    await expect(card).toContainText("1 / 2");

    await faculty.goto("/faculty/appointment");
    await faculty.getByRole("button", { name: "Today", exact: true }).click();
    const current = faculty.locator('[data-date="' + today + '"]');
    await expect(current).toBeFocused();
    const forward = today!.endsWith("-01");
    await current.press(forward ? "ArrowRight" : "ArrowLeft");
    await expect(current).not.toBeFocused();
    await faculty.keyboard.press(forward ? "ArrowLeft" : "ArrowRight");
    await expect(current).toBeFocused();
    await current.press("Enter");
    await expect(faculty.locator(".book-meta")).toContainText(title);
    await expectReadable(faculty);
    await faculty.getByRole("button", { name: /Done/ }).click();
    await expect(faculty.locator(".has-appointment")).toHaveCount(0);
    await faculty.goto("/faculty/settings?action=history");
    await expect(faculty.locator(".history-table")).toContainText(title);
    await faculty.getByRole("button", { name: "Booking ID" }).click();
    await expect(faculty.locator("th").first()).toHaveAttribute("aria-sort", "ascending");
    await expectReadable(faculty);
    const download = faculty.waitForEvent("download");
    await faculty.getByRole("button", { name: "Export CSV" }).click();
    const csv = await download;
    expect(csv.suggestedFilename()).toBe("booking_history.csv");
    const content = await readFile(await csv.path(), "utf8");
    expect(content).toContain(`"'=Lab, ""quoted"" <b>${uid}"`);
    expect(content.split("\r\n")).toHaveLength(2);
    expect(errors).toEqual([]);
  } finally {
    await faculty.close();
    await guest.close();
  }
});
