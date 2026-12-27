import { afterEach, expect, it, vi } from "vitest";
import {
  formatDate,
  inbox,
  loadInbox,
  markRead,
  SessionExpired,
} from "../src/features/notifications/api";

const api = { list: "/list", read: "/read", login: "/login", csrf: "test-token" };
const signal = new AbortController().signal;
const notice = { id: 3, title: "Title", message: "Message", is_read: false, created_at: null };

afterEach(() => vi.unstubAllGlobals());

it("validates the actual wire types before acknowledging data", () => {
  expect(inbox.safeParse({ unread_count: 1, notifications: [notice] }).success).toBe(true);
  for (const id of [0, -1, 1.5, Number.MAX_SAFE_INTEGER + 1, "3"]) {
    expect(inbox.safeParse({ unread_count: 1, notifications: [{ ...notice, id }] }).success).toBe(
      false,
    );
  }
  expect(inbox.safeParse({ unread_count: -1, notifications: [] }).success).toBe(false);
  expect(
    inbox.safeParse({ unread_count: 1, notifications: [{ ...notice, is_read: "false" }] }).success,
  ).toBe(false);
  expect(formatDate(null)).toBe("Unknown time");
  expect(formatDate("invalid")).toBe("Unknown time");
});

it("rejects HTTP errors and invalid response bodies", async () => {
  const fetch = vi
    .fn()
    .mockResolvedValueOnce(new Response("", { status: 401 }))
    .mockResolvedValueOnce(Response.json({}))
    .mockResolvedValueOnce(Response.json({ success: false }));
  vi.stubGlobal("fetch", fetch);
  await expect(loadInbox(api, signal)).rejects.toThrow(SessionExpired);
  await expect(loadInbox(api, signal)).rejects.toThrow();
  await expect(markRead(api, [notice], signal)).rejects.toThrow();
});

it("detects a stale token while acknowledging notifications", async () => {
  vi.stubGlobal("fetch", vi.fn().mockResolvedValue(new Response("", { status: 419 })));
  await expect(markRead(api, [notice], signal)).rejects.toThrow(SessionExpired);
});

it("skips already read or aborted snapshots and sends a bounded CSRF receipt", async () => {
  const fetch = vi.fn().mockResolvedValue(Response.json({ success: true }));
  vi.stubGlobal("fetch", fetch);
  await markRead(api, [], signal);
  await markRead(api, [{ ...notice, is_read: true }], signal);
  await markRead(api, [notice], AbortSignal.abort());
  expect(fetch).not.toHaveBeenCalled();
  await markRead(api, [notice, { ...notice, id: 5 }], signal);
  expect(fetch).toHaveBeenCalledExactlyOnceWith(
    "/read",
    expect.objectContaining({
      method: "POST",
      body: JSON.stringify({ through_id: 5 }),
      headers: expect.objectContaining({ "X-CSRF-TOKEN": api.csrf }),
    }),
  );
});
