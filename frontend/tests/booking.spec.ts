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
  test.setTimeout(110000);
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
          return route.abort();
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
    const currentDate = await page.locator("#date").getAttribute("min");
    const tomorrow = new Date(currentDate + "T00:00:00Z");
    tomorrow.setUTCDate(tomorrow.getUTCDate() + 1);
    const sessionDate = tomorrow.toISOString().slice(0, 10);
    const day = new Date(sessionDate + "T00:00:00Z").getUTCDay() || 7;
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
    await page.locator("#date").fill(sessionDate);
    await page.locator("#time").fill("07:00");
    await page.locator("#nop").fill("2");
    await page.locator("input[name='shedulesubmit']").click();
    await expect(page.getByRole("alert")).toContainText("unavailable");
    await expect(page.locator("#title")).toHaveValue(title);
    await expect(page.locator("#purpose")).toHaveValue("Review");
    await expect(page.locator("#docid option:checked")).toHaveText("Test " + uid);
    await expect(page.locator("#date")).toHaveValue(sessionDate);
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
    await otherCard.getByText("Book Now").click();
    const purpose = guest.getByLabel("Purpose", { exact: true });
    await expect(purpose).toBeVisible();
    const confirmation = guest.locator(".confirmation-form");
    const size = await confirmation.evaluate((form) =>
      [...form.querySelectorAll("input:not([type=hidden]),select,button")].every((field) => {
        const rect = field.getBoundingClientRect();
        return rect.height >= 44 && rect.right <= innerWidth;
      }),
    );
    expect(size).toBeTruthy();
    await purpose.fill("Student request");
    await guest.getByRole("button", { name: "Book Now" }).click();
    await expect(guest.getByText(/Awaiting faculty confirmation/)).toBeVisible();
    await guest.goto("/student/dashboard");
    await guest.keyboard.press("/");
    await expect(guest.getByRole("searchbox")).toBeFocused();
    const agenda = guest.locator(".agenda");
    await agenda.getByRole("button", { name: "Today" }).click();
    await expect(agenda.getByRole("status")).toBeVisible();
    await agenda.getByRole("button", { name: "Tomorrow" }).click();
    await agenda.getByText(title, { exact: true }).click();
    await expect(agenda.getByText(/Booking #/)).toBeVisible();
    await guest.locator(".poster").last().click();
    await expect(guest).toHaveURL("/student/appointment");
    await guest.getByRole("button", { name: "Tomorrow" }).click();
    await expect(guest.locator('input[name="sheduledate"]')).toHaveValue(sessionDate);
    await expect(guest.locator(".record-card")).toContainText(title);
    await guest.getByRole("link", { name: "Manage", exact: true }).click();
    await guest.getByRole("link", { name: "Ask about this consultation" }).click();
    await expect(guest.locator("select[name=facid] option:checked")).toContainText(uid);
    await expect(guest.locator("select[name=appoid] option:checked")).toContainText(sessionDate);
    await guest.getByLabel("Describe your concern").fill("Question " + uid);
    await guest.getByRole("button", { name: "Submit concern" }).click();
    await expect(guest.getByText("Concern submitted.")).toBeVisible();
    await page.reload();
    await expect(card.getByText("Delete Session")).toHaveCount(0);
    await expect(card).toContainText("1 / 2");

    await card.getByText("Book Now").click();
    await expect(page.locator('[name="purpose"]')).toHaveValue("Review");
    await page.getByRole("button", { name: "Book Now" }).click();
    await page.getByText("Cancel Booking", { exact: true }).click();
    await expect(page.getByRole("dialog")).toContainText(title);
    await page.getByRole("button", { name: "Yes, cancel" }).click();
    await expect(page).toHaveURL("/student/appointment");
    await expect(page.getByText("Appointment successfully cancelled.")).toBeVisible();
    await page.goto("/student/schedule");
    await expect(card).toContainText("1 / 2");

    await faculty.goto("/faculty/appointment");
    if (currentDate!.slice(0, 7) === sessionDate.slice(0, 7)) {
      await faculty.getByRole("button", { name: "Today", exact: true }).click();
      await faculty.locator('[data-date="' + currentDate + '"]').press("ArrowRight");
      const current = faculty.locator('[data-date="' + sessionDate + '"]');
      await expect(current).toBeFocused();
      const forward = sessionDate.endsWith("-01");
      await current.press(forward ? "ArrowRight" : "ArrowLeft");
      await expect(current).not.toBeFocused();
      await faculty.keyboard.press(forward ? "ArrowLeft" : "ArrowRight");
      await expect(current).toBeFocused();
      await current.press("Enter");
      await expect(faculty.locator(".book-meta")).toContainText(title);
      await expectReadable(faculty);
      await faculty.getByRole("link", { name: "Manage", exact: true }).click();
    } else {
      await faculty.goto("/faculty/consultations");
    }
    await faculty.getByRole("button", { name: "Confirm", exact: true }).click();
    await faculty.goto("/faculty/student");
    await faculty.getByLabel("Student name").fill(uid);
    await faculty.getByRole("button", { name: "Search", exact: true }).click();
    await expect(faculty.locator(".queue-row")).toHaveCount(1);
    await expect(faculty.locator(".queue-row")).toContainText(uid);
    await faculty.getByRole("link", { name: "View consultations" }).click();
    await expect(faculty.locator("article")).toContainText(title);
    await faculty.getByText("Record outcome").click();
    await faculty.locator('[name="outcome"]').fill("Reviewed");
    await faculty.getByRole("button", { name: "Complete consultation" }).click();
    await faculty.goto("/faculty/appointment");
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
    await guest.goto("/student/appointment");
    await guest.getByRole("link", { name: "Outcomes and feedback" }).click();
    await guest.getByText("Give feedback").click();
    await guest.getByLabel("Rating").selectOption("5");
    await guest.locator('[name="comments"]').fill("Reviewed together");
    await guest.getByRole("button", { name: "Submit feedback" }).click();
    await expect(guest.getByText("Feedback saved.")).toBeVisible();
    await faculty.goto("/faculty/consultations");
    await expect(faculty.getByText("Reviewed together")).toBeVisible();
    await guest.goto("/student/messages");
    await guest.getByRole("searchbox", { name: "Find a contact" }).fill(uid);
    await guest.locator(".chat-person").filter({ hasText: uid }).click();
    await guest.getByLabel("Private message").fill("Private <text>");
    await guest.getByRole("button", { name: "Send message" }).click();
    await expect(guest.getByText("Message sent.")).toBeVisible();
    await faculty.goto("/faculty/messages");
    await faculty.locator(".chat-person").first().click();
    await expect(faculty.getByText("Private <text>")).toBeVisible();
    await faculty.getByLabel("Private message").fill("Reply");
    await faculty.getByRole("button", { name: "Send message" }).click();
    await expect(faculty.getByText("Message sent.")).toBeVisible();
    await expect(guest.getByText("Reply", { exact: true })).toBeVisible({ timeout: 15000 });
    expect(errors).toEqual([]);
  } finally {
    await faculty.close();
    await guest.close();
  }
});
