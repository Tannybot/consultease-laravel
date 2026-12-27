import { expect, test } from "@playwright/test";
import { randomBytes } from "node:crypto";
import { expectReadable } from "./contrast";

test("chat opens over the workspace, preserves a minimized draft and receives a private reply", async ({
  page,
  browser,
  baseURL,
  isMobile,
}, info) => {
  test.setTimeout(90000);
  const faculty = await browser.newPage({
    baseURL,
    viewport: page.viewportSize(),
    colorScheme: "dark",
  });
  const errors: string[] = [];
  const uid = randomBytes(3).toString("hex");
  try {
    for (const actor of [faculty, page]) {
      actor.on("pageerror", (error) => errors.push(error.message));
      await actor.route(
        (url) => url.origin !== baseURL,
        (route) => route.abort(),
      );
      const role = actor === faculty ? "faculty" : "student";
      const password = randomBytes(16).toString("hex");
      await actor.goto("/signup/" + role);
      const response = await actor.request.post("/signup/" + role, {
        form: {
          _token: await actor.locator('input[name="_token"]').first().inputValue(),
          fname: actor === faculty ? "Alex" : "Maya",
          lname: actor === faculty ? "Reyes " + uid : "Cruz",
          tele: "01234567890",
          address: "Campus",
          dob: "2001-01-01",
          subject: "Algebra",
          newemail: randomBytes(10).toString("hex") + "@example.test",
          newpassword: password,
          cpassword: password,
        },
      });
      expect(response.url()).toContain("/" + role + "/dashboard");
      await actor.goto("/" + role + "/dashboard");
    }

    const chat = page.getByRole("dialog", { name: "Messages" });
    const inbox = faculty.getByRole("dialog", { name: "Messages" });
    if (isMobile) await faculty.locator("#menuToggleButton").click();
    await faculty.getByRole("link", { name: "Messages", exact: true }).click();
    await expect(inbox.getByText("No contacts yet")).toBeVisible();
    await page.getByRole("button", { name: "Open messages" }).click();
    const search = chat.getByRole("searchbox");
    await expect(search).toBeVisible();
    if (process.env.LAYOUT_PREVIEWS) {
      await page.screenshot({
        path: `../storage/framework/testing/chat-picker-${info.project.name}.png`,
        animations: "disabled",
      });
    }
    if (!isMobile) {
      await page.locator(".chat-launch").click();
      await expect(chat).toBeHidden();
      await page.getByRole("button", { name: "Open messages" }).click();
      await expect(search).toBeVisible();
    }
    await search.fill("No match " + uid);
    await expect(chat.getByText("No matching contacts.")).toBeVisible();
    await search.fill(uid);
    await chat.locator(".chat-person:visible").click();
    const draft = chat.getByLabel("Private message");
    await draft.fill("Can we meet on Monday?");
    await chat.getByRole("button", { name: "Minimize chat" }).click();
    await expect(chat).toBeHidden();
    await expect(page).toHaveURL("/student/dashboard");
    await page.getByRole("button", { name: /Resume chat with Alex/ }).click();
    await expect(draft).toHaveValue("Can we meet on Monday?");
    await draft.press("Shift+Enter");
    await draft.pressSequentially("I have a question about <vectors>.");
    await draft.press("Enter");
    await expect(chat.locator(".is-mine")).toContainText("about <vectors>");
    await expect(draft).toHaveValue("");

    await inbox.locator(".chat-person").first().click({ timeout: 18000 });
    await expect(inbox.getByRole("log")).toContainText("Can we meet on Monday?");
    await expect(inbox.locator("vectors")).toHaveCount(0);
    await inbox.getByLabel("Private message").fill("Yes, 10 AM works. See you then!");
    await inbox.getByRole("button", { name: "Send message" }).click();
    await expect(chat.getByRole("log")).toContainText("10 AM works", { timeout: 15000 });
    await expect(chat.locator(".chat-entry")).toHaveCount(2);
    await expectReadable(page);
    await expectReadable(faculty);
    if (process.env.LAYOUT_PREVIEWS) {
      for (const [actor, name] of [
        [page, "student"],
        [faculty, "faculty"],
      ] as const) {
        await actor.screenshot({
          path: `../storage/framework/testing/chat-${name}-${info.project.name}.png`,
          animations: "disabled",
        });
      }
    }
    const initial = page.viewportSize()!;
    for (const width of [320, 375, 768, 1024, 1440]) {
      await page.setViewportSize({ width, height: 700 });
      const box = (await chat.boundingBox())!;
      expect(box.x).toBeGreaterThanOrEqual(0);
      expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
      expect(await chat.evaluate((node) => node.scrollWidth <= node.clientWidth)).toBeTruthy();
    }
    await page.setViewportSize(initial);
    await chat.getByRole("link", { name: "Back to chats" }).click();
    await chat.locator(".chat-person").first().click();
    await chat.getByRole("link", { name: "Open full page" }).click();
    await expect(page).toHaveURL(/student\/messages\?with=\d+/);
    await expect(page.getByRole("log")).toContainText("10 AM works");
    if (process.env.LAYOUT_PREVIEWS) {
      await page.screenshot({
        path: `../storage/framework/testing/chat-page-${info.project.name}.png`,
        animations: "disabled",
      });
    }
    await page.goto("/student/faculty");
    await page.getByRole("link", { name: "Message Alex Reyes " + uid }).click();
    await expect(chat.getByRole("log")).toContainText("10 AM works");
    await chat.getByRole("button", { name: "Close chat" }).click();
    await expect(chat).toBeHidden();
    await expect(page).toHaveURL("/student/faculty");
    await faculty.context().clearCookies();
    await expect(inbox.getByRole("link", { name: "Sign in again" })).toBeVisible({
      timeout: 15000,
    });
    await expect(inbox.getByRole("log")).toHaveCount(0);
    const fallback = await browser.newContext({
      baseURL,
      javaScriptEnabled: false,
      viewport: initial,
      storageState: await page.context().storageState(),
    });
    try {
      const plain = await fallback.newPage();
      await plain.goto("/student/messages");
      await plain.locator(".chat-person").filter({ hasText: uid }).click();
      await expect(plain.getByRole("log")).toContainText("10 AM works");
      await plain.getByLabel("Private message").fill("Thank you!");
      await plain.getByRole("button", { name: "Send message" }).click();
      await expect(plain.getByRole("log")).toContainText("Thank you!");
    } finally {
      await fallback.close();
    }
    expect(errors).toEqual([]);
  } finally {
    await faculty.close();
  }
});
