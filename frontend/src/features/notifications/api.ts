import { z } from "zod";

export const inbox = z.object({
  unread_count: z.number().int().nonnegative(),
  notifications: z.array(
    z.object({
      id: z.number().int().positive(),
      title: z.string(),
      message: z.string(),
      is_read: z.boolean(),
      created_at: z.string().nullable(),
    }),
  ),
});

export type Notice = z.infer<typeof inbox>["notifications"][number];

export interface Endpoints {
  list: string;
  read: string;
  csrf: string;
}

async function request(url: string, init: RequestInit): Promise<unknown> {
  const response = await fetch(url, {
    ...init,
    mode: "same-origin",
    redirect: "error",
    cache: "no-store",
    headers: { Accept: "application/json", ...init.headers },
  });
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
  z.object({ success: z.literal(true) }).parse(result);
}

export function formatDate(value: string | null) {
  const date = value ? new Date(value) : null;
  return !date || Number.isNaN(date.getTime()) ? "Unknown time" : date.toLocaleString();
}
