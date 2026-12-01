(() => {
  "use strict";
  const syncKey = account => "echoshot:notification-state:" + location.pathname.replace(/[^/]*$/, "") + account;
  const announceChange = account => {
    try { localStorage.setItem(syncKey(account), Date.now() + "." + Math.random()); }
    catch { /* Regular polling still refreshes other tabs. */ }
  };
  const openNotification = async (url, csrf) => {
    const result = await fetch(url, {
      method: "POST",
      headers: { Accept: "application/json" },
      body: new URLSearchParams({ csrf }),
      redirect: "error"
    });
    if (!result.ok) throw new Error("Notification could not be opened");
    return (await result.json()).destination;
  };
  const handoff = document.querySelector("[data-notification-open]");
  if (handoff) {
    const button = handoff.querySelector("button");
    handoff.addEventListener("submit", async event => {
      event.preventDefault();
      if (button.disabled) return;
      button.disabled = true;
      try {
        const destination = await openNotification(handoff.action, handoff.elements.csrf.value);
        announceChange(handoff.dataset.account);
        location.replace(destination);
      } catch {
        document.querySelector("[data-notification-open-error]").hidden = false;
        document.querySelector("[data-notification-open-direct]").hidden = false;
        button.disabled = false;
      }
    });
    if (handoff.hasAttribute("data-auto-open")) {
      if (document.prerendering) {
        document.addEventListener("prerenderingchange", () => handoff.requestSubmit(), { once: true });
      } else {
        handoff.requestSubmit();
      }
    }
    return;
  }
  const bell = document.querySelector("[data-notifications]");
  if (!bell) return;

  const account = bell.dataset.account;
  const [role, accountId] = account.split(":");
  const csrfToken = document.querySelector('meta[name="echoshot-csrf"]').content;
  const trigger = bell.querySelector("summary");
  const badge = bell.querySelector("[data-notification-badge]");
  const summary = bell.querySelector("[data-notification-summary]");
  const connectionStatus = bell.querySelector("[data-notification-status]");
  const preferences = bell.querySelector("[data-notification-preferences]");
  const alertButton = bell.querySelector("[data-browser-alerts]");
  const alertStatus = bell.querySelector("[data-browser-alerts-status]");
  const feedUrl = new URL("notifications-feed", location.href);
  feedUrl.searchParams.set("account", bell.dataset.account);
  const subscriptionUrl = new URL("push-subscription", location.href);

  const rows = list => [...list.querySelectorAll("[data-notification-id]")];
  const setText = (element, value) => {
    if (element.textContent !== value) element.textContent = value;
  };

  let list = bell.querySelector("[data-notification-list]");
  let timer;
  let polling = false;
  let pollAgain = false;
  let bellRevision = 0;
  let ended = false;

  const refreshBadge = () => {
    setText(badge, list.dataset.badge);
    badge.hidden = list.dataset.badge === "0";
    setText(summary, list.dataset.badgeLabel);
  };
  const replaceBellList = next => {
    if (!next.isEqualNode(list)) {
      const focused = document.activeElement?.closest("[data-notification-id]")?.dataset.notificationId;
      list.replaceWith(next);
      list = next;
      if (focused) {
        const row = rows(list).find(item => item.dataset.notificationId === focused);
        (row?.querySelector("a") ?? trigger).focus({ preventScroll: true });
      }
    }
    connectionStatus.hidden = true;
    refreshBadge();
  };

  let opening = false;
  document.addEventListener("click", async event => {
    const link = event.target.closest("a[data-notification-open-link]");
    if (!link || event.defaultPrevented || event.button !== 0 ||
        event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (opening) return;
    opening = true;
    try {
      const destination = await openNotification(link.href, csrfToken);
      announceChange(account);
      location.assign(destination);
    } catch {
      location.assign(link.href);
    }
  });

  const pushKey = bell.dataset.pushKey;
  const supportsAlerts = Boolean(pushKey && window.isSecureContext && "Notification" in window &&
    "serviceWorker" in navigator && "PushManager" in window);
  let enabled = false;
  let changing = false;
  let worker;
  const getWorker = () => {
    worker ??= navigator.serviceWorker.register(new URL("notification-worker.js", feedUrl))
      .then(() => navigator.serviceWorker.ready)
      .catch(error => { worker = undefined; throw error; });
    return worker;
  };

  const syncPreferences = () => {
    alertButton.hidden = !supportsAlerts;
    alertButton.disabled = supportsAlerts && Notification.permission === "denied";
    alertButton.setAttribute("aria-pressed", String(enabled));
    setText(alertStatus, !supportsAlerts ? "Browser alerts are unavailable here." : alertButton.disabled
      ? "Allow notifications in your browser settings." : enabled
        ? "On, even when the EchoShot tab is closed." : "Get alerts even when the EchoShot tab is closed.");
  };
  preferences.hidden = false;
  syncPreferences();

  const getPushState = async () => {
    if (!supportsAlerts || changing || ended) return;
    if (Notification.permission !== "granted") {
      enabled = false;
      syncPreferences();
      return;
    }
    try {
      const registration = await getWorker();
      const subscription = await registration.pushManager.getSubscription();
      const response = subscription && await fetch(subscriptionUrl, { cache: "no-store" });
      if (changing || ended) return;
      if (response && !response.ok) throw new Error("Browser alert settings unavailable");
      const savedEndpoint = response && (await response.json()).endpointHash;
      const digest = savedEndpoint && await crypto.subtle.digest("SHA-256", new TextEncoder().encode(subscription.endpoint));
      if (changing || ended) return;
      enabled = Boolean(digest && [...new Uint8Array(digest)].map(byte => byte.toString(16).padStart(2, "0")).join("") === savedEndpoint);
      syncPreferences();
    } catch {
      if (!changing && !ended) setText(alertStatus, "Browser alert settings are temporarily unavailable.");
    }
  };

  const saveSubscription = async body => {
    const response = await fetch(subscriptionUrl, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-EchoShot-CSRF": csrfToken
      },
      body: JSON.stringify(body)
    });
    if (!response.ok) throw new Error("Browser alert settings could not be saved");
  };

  if (supportsAlerts) {
    // Warm up the service worker ahead of the permission prompt.
    void getWorker().catch(() => {});
    void getPushState();
  }
  alertButton.addEventListener("click", async () => {
    if (changing || ended) return;
    changing = true;
    alertButton.setAttribute("aria-busy", "true");
    try {
      const registration = await getWorker();
      let subscription = await registration.pushManager.getSubscription();
      if (enabled) {
        await saveSubscription({ action: "disable" });
        enabled = false;
        if (subscription) await subscription.unsubscribe().catch(() => {});
      } else {
        const key = Uint8Array.from(atob(pushKey.replace(/-/g, "+").replace(/_/g, "/")), char => char.charCodeAt(0));
        if (subscription) {
          const oldKey = new Uint8Array(subscription.options.applicationServerKey);
          if (key.length !== oldKey.length || key.some((byte, i) => byte !== oldKey[i])) {
            await subscription.unsubscribe();
            subscription = null;
          }
        }
        subscription ??= await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key });
        await saveSubscription({ action: "enable", subscription: subscription.toJSON() });
        enabled = true;
      }
      syncPreferences();
    } catch {
      syncPreferences();
      if (Notification.permission !== "denied") setText(alertStatus, "Browser alerts couldn’t be updated. Try again.");
    } finally {
      changing = false;
      alertButton.removeAttribute("aria-busy");
    }
  });

  const poll = async () => {
    if (ended) return;
    if (polling) {
      pollAgain = true;
      return;
    }
    clearTimeout(timer);
    polling = true;
    const revision = bellRevision;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch(feedUrl, { cache: "no-store", redirect: "error", signal: controller.signal });
      if (response.status === 401) {
        ended = true;
        bell.hidden = true;
        list.replaceChildren();
        return;
      }
      if (!response.ok) throw new Error("Notification feed unavailable");
      const next = new DOMParser().parseFromString(await response.text(), "text/html").querySelector("[data-notification-list]");
      if (!next) throw new Error("Notification list missing");
      if (revision === bellRevision) replaceBellList(next);
    } catch {
      if (revision === bellRevision && !list.hasAttribute("data-unavailable")) {
        setText(connectionStatus, "Live updates are temporarily unavailable. Reconnecting…");
        connectionStatus.hidden = false;
      }
    } finally {
      polling = false;
      clearTimeout(timeout);
      if (!ended && pollAgain) {
        pollAgain = false;
        void poll();
      } else if (!ended) {
        timer = setTimeout(poll, 12000);
      }
    }
  };

  let inbox = document.querySelector("[data-notification-history]");
  let saving = false;
  let inboxRefresh = null;
  const readInbox = async response => {
    if (!response.ok) throw new Error("Notifications could not be loaded");
    const page = new DOMParser().parseFromString(await response.text(), "text/html");
    const header = page.querySelector("[data-notifications]");
    const nextInbox = page.querySelector("[data-notification-history]");
    const nextList = header?.querySelector("[data-notification-list]");
    if (!nextInbox || !nextList || header.dataset.account !== account) throw new Error("Notification account changed");
    return { nextInbox, nextList };
  };
  const replaceInbox = ({ nextInbox, nextList }, action) => {
    const active = document.activeElement;
    const restoreFocus = inbox.contains(active);
    const previousRow = active?.closest("[data-history-event]");
    const deleting = active?.matches(".notification-delete");
    const previousUndoToken = inbox.querySelector("[name=undo_token]")?.value;
    inbox.replaceWith(nextInbox);
    inbox = nextInbox;
    bellRevision++;
    replaceBellList(nextList);
    if (action === "delete" || action === "clear-read") {
      const undo = inbox.querySelector(".notification-undo button");
      if (undo && undo.form.elements.undo_token.value !== previousUndoToken) {
        undo.focus({ preventScroll: true });
        return;
      }
    }
    if (restoreFocus) {
      const candidates = deleting ? [previousRow, previousRow.nextElementSibling, previousRow.previousElementSibling] : [previousRow];
      const row = candidates.filter(Boolean).map(item => inbox.querySelector(`[data-history-event="${item.dataset.historyEvent}"]`)).find(Boolean);
      const selector = deleting ? ".notification-delete" : active.matches("button") ? ".notification-mark-one" : "a";
      const replacement = row?.querySelector(selector);
      (replacement ?? inbox.querySelector("[aria-current=page]"))?.focus({ preventScroll: true });
    }
  };
  const refreshInbox = async () => {
    if (!inbox || saving || ended) return;
    inboxRefresh?.abort();
    const controller = new AbortController();
    inboxRefresh = controller;
    try {
      const next = await readInbox(await fetch(location.href, { cache: "no-store", signal: controller.signal }));
      if (!saving && !controller.signal.aborted) replaceInbox(next);
    } catch {
      // The inbox can be reloaded from the page or the live bell.
    } finally {
      if (inboxRefresh === controller) inboxRefresh = null;
    }
  };
  document.addEventListener("submit", async event => {
    const form = event.target;
    if (!inbox?.contains(form) || !form.matches("[data-notification-action]") || !event.submitter) return;
    event.preventDefault();
    if (saving) return;
    saving = true;
    inboxRefresh?.abort();
    inbox.setAttribute("aria-busy", "true");
    inbox.querySelector("[data-notification-save-error]").hidden = true;
    try {
      const body = new FormData(form);
      body.set("action", event.submitter.value);
      replaceInbox(await readInbox(await fetch(form.getAttribute("action"), { method: "POST", body })), event.submitter.value);
      announceChange(account);
    } catch {
      inbox.querySelector("[data-notification-save-error]").hidden = false;
    } finally {
      inbox.removeAttribute("aria-busy");
      saving = false;
    }
  });

  const importLegacyReadState = async () => {
    if (role !== "customer") return;
    const key = "echoshot:seen-booking-updates:" + accountId;
    try {
      const saved = JSON.parse(localStorage.getItem(key));
      if (!Array.isArray(saved)) return;
      const ids = saved.filter(id => typeof id === "string" && /^[1-9][0-9]{0,19}$/.test(id)).slice(0, 24);
      if (!ids.length) return;
      const body = new URLSearchParams({
        action: "import",
        csrf: csrfToken
      });
      ids.forEach(id => body.append("events[]", id));
      const response = await fetch(new URL("notifications", location.href), { method: "POST", body, redirect: "error" });
      if (response.status !== 204) return;
      localStorage.removeItem(key);
      announceChange(account);
      if (inbox) void refreshInbox();
      else void poll();
    } catch {
      // Keep browser-local data available for a later import.
    }
  };
  document.addEventListener("visibilitychange", () => {
    if (document.hidden || ended) return;
    void getPushState();
    void poll();
  });
  window.addEventListener("storage", event => {
    if (event.key !== syncKey(account)) return;
    bellRevision++;
    void poll();
    void refreshInbox();
  });
  window.addEventListener("online", poll);
  window.addEventListener("pageshow", event => {
    opening = false;
    if (event.persisted) {
      void poll();
      void refreshInbox();
    }
  });
  timer = setTimeout(poll, 12000);
  void importLegacyReadState();
})();
