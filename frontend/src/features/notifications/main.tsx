import { createRoot } from "react-dom/client";
import { Inbox } from "./Inbox";
import type { Endpoints } from "./api";

declare global {
  interface Window {
    toggleMenu?: (open: boolean) => void;
    setNotificationPanelState?: (open: boolean) => void;
  }
}

const trigger = document.getElementById("notification-btn");
const panel = document.querySelector<HTMLDialogElement>("#notificationPanel");
const content = document.getElementById("notificationContent");

if (trigger && panel && content) {
  const api: Endpoints = {
    list: panel.dataset.list!,
    read: panel.dataset.read!,
    csrf: panel.dataset.csrf!,
  };
  const root = createRoot(content);
  trigger.setAttribute("aria-controls", panel.id);
  trigger.setAttribute("aria-haspopup", "dialog");
  trigger.setAttribute("aria-expanded", "false");

  window.setNotificationPanelState = (open) => {
    if (panel.open === open) return;
    if (!open) {
      panel.close();
      return;
    }
    window.toggleMenu?.(false);
    panel.showModal();
    document.body.classList.add("notification-open");
    trigger.setAttribute("aria-expanded", "true");
    root.render(<Inbox api={api} />);
  };

  trigger.addEventListener("click", () => window.setNotificationPanelState?.(true));
  panel.addEventListener("close", () => {
    root.render(null);
    document.body.classList.remove("notification-open");
    trigger.setAttribute("aria-expanded", "false");
    const menuToggle = document.getElementById("menuToggleButton");
    const target = menuToggle?.offsetWidth ? menuToggle : trigger;
    target.focus({ preventScroll: true });
  });
  panel.addEventListener("click", (event) => {
    if (event.target === panel && event.clientX < panel.getBoundingClientRect().left) panel.close();
  });
}
