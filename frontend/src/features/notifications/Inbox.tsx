import { useEffect, useState } from "react";
import { formatDate, loadInbox, markRead, type Endpoints, type Notice } from "./api";

function NotificationItem({ notice }: { notice: Notice }) {
  const [expanded, setExpanded] = useState(false);
  return (
    <button
      type="button"
      className={[
        "notification-item",
        notice.is_read ? "" : "unread",
        expanded ? "expanded" : "",
      ].join(" ")}
      aria-expanded={expanded}
      onClick={() => setExpanded(!expanded)}
    >
      {!notice.is_read && <span className="notice-label">New</span>}
      <span className="summary">{notice.title || "Notification"}</span>
      <span className="time">{formatDate(notice.created_at)}</span>
      <span className="details">{notice.message || "No additional details provided."}</span>
    </button>
  );
}

export function Inbox({ api }: { api: Endpoints }) {
  const [items, setItems] = useState<Notice[]>();
  const [error, setError] = useState("");
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    const { signal } = controller;
    async function refresh() {
      try {
        const notices = await loadInbox(api, signal);
        if (signal.aborted) return;
        setItems(notices);
        try {
          await markRead(api, notices, signal);
        } catch {
          if (!signal.aborted) setError("Could not mark notifications as read.");
        }
      } catch {
        if (!signal.aborted) setError("Could not load notifications.");
      }
    }
    void refresh();
    return () => controller.abort();
  }, [api, attempt]);

  return (
    <div className="notification-list" id="notificationList" aria-live="polite">
      {error && (
        <div role="alert" className="notification-state notification-state--error">
          <p>{error}</p>
          <button
            className="btn btn-primary-soft"
            onClick={() => {
              setItems(undefined);
              setError("");
              setAttempt(attempt + 1);
            }}
          >
            Try again
          </button>
        </div>
      )}
      {!items && !error && (
        <div role="status" className="notification-state">
          Loading notifications…
        </div>
      )}
      {items?.length === 0 && <div className="notification-state">No new notifications.</div>}
      {items?.map((item) => (
        <NotificationItem key={item.id} notice={item} />
      ))}
    </div>
  );
}
