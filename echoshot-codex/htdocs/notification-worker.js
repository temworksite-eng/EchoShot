"use strict";

self.addEventListener("install", event => event.waitUntil(self.skipWaiting()));

self.addEventListener("push", event => {
  let payload;
  try { payload = event.data?.json(); }
  catch { return; }
  if (!payload || typeof payload.event !== "string" || !/^[1-9][0-9]{0,19}$/.test(payload.event)) return;
  const messages = {
    booking_submitted: "A new booking request is ready to review.",
    request_submitted: "A customer request is ready to review.",
    status_changed: "You have a booking status update.",
    request_approved: "Your booking request has been reviewed.",
    request_rejected: "Your booking request has been reviewed."
  };
  const body = Object.hasOwn(messages, payload.type) ? messages[payload.type] : "You have a new booking update.";
  event.waitUntil(self.registration.showNotification("EchoShot", {
    body,
    icon: new URL("assets/mark.svg", self.registration.scope).href,
    tag: "echoshot-event-" + payload.event,
    data: { event: payload.event }
  }));
});

self.addEventListener("notificationclick", event => {
  event.notification.close();
  const data = event.notification.data;
  let path;
  if (typeof data?.event === "string" && /^[1-9][0-9]{0,19}$/.test(data.event)) {
    path = "notifications-open?event=" + data.event;
  } else if (typeof data?.destination === "string" && /^(customer|dashboard)(\.php)?$/.test(data.destination)) {
    path = data.destination.replace(/\.php$/, "");
  } else {
    return;
  }
  const target = new URL(path, self.registration.scope);

  event.waitUntil((async () => {
    const windows = await self.clients.matchAll({ type: "window", includeUncontrolled: true });
    const existing = windows.find(client => client.url === target.href);
    if (existing) return existing.focus();
    return self.clients.openWindow(target.href);
  })());
});
