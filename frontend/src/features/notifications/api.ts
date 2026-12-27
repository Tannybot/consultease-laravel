import { z } from "zod/mini";

export const inbox = z.object({
  unread_count: z.int().check(z.nonnegative()),
  notifications: z.array(
    z.object({
      id: z.int().check(z.positive()),
      title: z.string(),
      message: z.string(),
      is_read: z.boolean(),
      created_at: z.nullable(z.string()),
    }),
  ),
});
const receipt = z.object({ success: z.literal(true) });

export type Notice = z.infer<typeof inbox>["notifications"][number];

export interface Endpoints {
  list: string;
  read: string;
  login: string;
  csrf: string;
}

export class SessionExpired extends Error {}

async function request(url: string, init: RequestInit): Promise<unknown> {
  const response = await fetch(url, {
    ...init,
    mode: "same-origin",
    redirect: "manual",
    cache: "no-store",
    headers: { Accept: "application/json", ...init.headers },
  });
  // A missing session redirects to login. A revoked one returns 401.
  if (response.type === "opaqueredirect" || response.status === 401 || response.status === 419) {
    throw new SessionExpired();
  }
  if (!response.ok) throw new Error("Notification request failed");
  return response.json();
}

export async function loadInbox(api: Endpoints, signal: AbortSignal) {
  return inbox.parse(await request(api.list, { signal })).notifications;
}

export async function markRead(api: Endpoints, items: Notice[], signal: AbortSignal) {
  if (signal.aborted || !items.some((item) => !item.is_read)) return;
  // Never acknowledge notifications that arrived after this snapshot.
  const through_id = items.reduce((highest, item) => Math.max(highest, item.id), 0);
  const result = await request(api.read, {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": api.csrf },
    body: JSON.stringify({ through_id }),
    signal,
  });
  receipt.parse(result);
}

export function formatDate(value: string | null) {
  const date = value ? new Date(value) : null;
  return !date || Number.isNaN(date.getTime()) ? "Unknown time" : date.toLocaleString();
}
