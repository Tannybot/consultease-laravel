import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";
import { expectReadable } from "./contrast";

test("students can filter faculty, check an ID and hours, and find sessions", async ({
  page,
  baseURL,
  isMobile,
}) => {
  test.setTimeout(60000);
  if (isMobile) await page.emulateMedia({ colorScheme: "dark" });
  const errors: string[] = [];
  page.on("pageerror", (error) => errors.push(error.message));
  await page.route(
    (url) => url.origin !== baseURL,
    (route) => route.abort(),
  );
  const suffix = randomBytes(3).toString("hex");
  async function signup(fname: string, lname: string, subject = "") {
    await page.context().clearCookies();
    const role = subject ? "faculty" : "student";
    const email = fname.toLowerCase() + suffix + "@example.test";
    const password = randomBytes(12).toString("hex");
    await page.goto("/signup/" + role);
    const response = await page.request.post("/signup/" + role, {
      form: {
        _token: await page.locator('[name="_token"]').first().inputValue(),
        fname,
        lname,
        subject,
        tele: "01234567890",
        dob: "2001-01-01",
        address: "Campus",
        newemail: email,
        newpassword: password,
        cpassword: password,
      },
    });
    expect(response.url()).toContain("/" + role + "/dashboard");
    return email;
  }
  const noHours = await signup("Sam", "Rivera", "Literature");
  await signup("Alex", "Santos", "Physics");
  await page.goto("/faculty/settings?action=availability");
  await page.locator("#start-2-0").fill("10:00");
  await page.locator("#end-2-0").fill("12:00");
  await page.getByRole("button", { name: "Save Availability" }).click();
  await expect(page).toHaveURL("/faculty/settings");
  const email = await signup("Ari", "Reyes", "Computer Science");
  await page.goto("/faculty/settings?action=availability");
  for (const day of [1, 3, 5]) {
    await page.locator("#start-" + day + "-0").fill("09:00");
    await page.locator("#end-" + day + "-0").fill("11:30");
  }
  await page.getByRole("button", { name: "Add time for Monday" }).click();
  await page.locator("#start-1-1").fill("14:00");
  await page.locator("#end-1-1").fill("16:00");
  await page.getByRole("button", { name: "Save Availability" }).click();
  await expect(page).toHaveURL("/faculty/settings");
  await signup("Jo", "Garcia");
  await page.goto("/student/faculty");
  const preview = "../storage/framework/testing/faculty-";
  const search = page.getByRole("searchbox");
  const entry = page.locator(".faculty-entry").filter({ hasText: email });
  const availability = entry.getByRole("link", { name: "Availability" });
  const direct = await availability.getAttribute("href");
  const dialog = page.getByRole("dialog");
  const card = dialog.getByRole("article", { name: "Faculty ID card" });
  for (const view of ["Grid", "List"]) {
    await page.getByRole("button", { name: view + " view" }).click();
    await expect(entry).toBeVisible();
    if (isMobile) await expectReadable(page);
    if (process.env.LAYOUT_PREVIEWS) {
      await page.screenshot({
        path: preview + view + (isMobile ? "-phone" : "") + ".png",
        animations: "disabled",
      });
    }
  }
  await search.fill("science");
  await expect(entry).toBeVisible();
  await expect(page.locator(".faculty-entry").filter({ hasText: noHours })).toBeHidden();
  await page.getByRole("button", { name: "Sunday" }).click();
  await expect(entry).toBeHidden();
  await expect(page.getByText("No matching faculty")).toBeVisible();
  await page.getByText("Clear filters").click();
  await expect(search).toBeFocused();
  await search.fill(email);
  const monday = page.getByRole("button", { name: "Monday" });
  await monday.click();
  await expect(page.locator("[data-count]")).toHaveText("1");
  await availability.focus();
  await page.keyboard.press("Enter");
  await expect(card).toContainText("Ari Reyes");
  await expect(card.locator(".campus-card__portrait")).toHaveText("AR");
  const serial = await card.locator(".campus-card__barcode strong").innerText();
  expect(serial).toMatch(/^F-[A-F0-9]{4,}$/);
  await expect(dialog).toContainText("09:00 – 11:30");
  await expect(dialog).toContainText("14:00 – 16:00");
  await expect(dialog).not.toContainText("10:00 – 12:00");
  if (isMobile) await expectReadable(page);
  const initial = page.viewportSize()!;
  for (const width of isMobile ? [initial.width] : [320, 360, 390, 640, 768, 1024, 1440]) {
    await page.setViewportSize({ width, height: initial.height });
    const bounds = await card.boundingBox();
    const hours = await dialog.locator(".faculty-hours").boundingBox();
    if (width >= 768) {
      expect(hours!.x).toBeGreaterThanOrEqual(bounds!.x + bounds!.width - 1);
    } else {
      expect(hours!.y).toBeGreaterThanOrEqual(bounds!.y + bounds!.height - 1);
    }
    const fits = await page.evaluate(() =>
      [
        ...document.querySelectorAll(
          "html,.faculty-entry,.faculty-dialog,.faculty-sheet,.faculty-hours,.campus-card",
        ),
      ].every((el) => el.scrollWidth <= el.clientWidth + 1),
    );
    expect.soft(fits, "Faculty at " + width).toBeTruthy();
    if (process.env.LAYOUT_PREVIEWS) {
      await page.screenshot({ path: preview + "hours-" + width + ".png", animations: "disabled" });
      await card.screenshot({
        path: preview + "card-" + width + "-" + serial + ".png",
        animations: "disabled",
      });
    }
  }
  await page.setViewportSize(initial);
  await page.keyboard.press("Escape");
  await expect(availability).toBeFocused();
  await expect(search).toHaveValue(email);
  await expect(monday).toHaveAttribute("aria-pressed", "true");
  await search.fill(noHours);
  await page.getByRole("button", { name: "Any day" }).click();
  await page.getByRole("link", { name: "View profile for Sam Rivera" }).click();
  await expect(dialog).toContainText("No availability set.");
  await dialog.locator(".close").click();
  await expect(dialog).toHaveCount(0);
  // A failed in-page request should still open the original Blade destination.
  await search.fill(email);
  await page.route(direct!, (route) => route.abort(), { times: 1 });
  await availability.click();
  await expect(page).toHaveURL(direct!);
  await expect(card).toContainText(serial);
  await dialog.getByRole("button", { name: "View sessions" }).click();
  await expect(page).toHaveURL("/student/schedule");
  await expect(page.getByRole("combobox", { name: "Search" })).toHaveValue("Ari Reyes");
  expect(errors).toEqual([]);
});
