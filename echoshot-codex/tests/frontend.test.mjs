import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { runInNewContext } from "node:vm";
import {checkSlot,validPhone,manilaNow,formatSchedule} from "../htdocs/assets/booking.js";
const now=new Date("2026-11-28T02:00:00Z");
const valid={date:"2026-12-10",time:"14:00",hours:2};
test("Philippine calendar day rolls over independently of host timezone",()=>{assert.deepEqual(manilaNow(new Date("2026-11-28T17:30:00Z")),{date:"2026-11-29",time:"01:30"});});
test("impossible calendar dates are rejected",()=>{assert.equal(checkSlot({...valid,date:"2027-02-29"},[],now).code,"date");});
test("past or current minute cannot be booked",()=>{assert.equal(checkSlot({...valid,date:"2026-11-28",time:"10:00"},[],now).code,"past");});
test("session must fit in the configured window",()=>{assert.equal(checkSlot({...valid,time:"21:00"},[],now).code,"hours");assert.equal(checkSlot({...valid,time:"20:00"},[],now).code,"ok");});
test("configured hours are honored instead of hardcoded business rules",()=>{assert.equal(checkSlot({...valid,time:"07:00"},[],now,{openingMinute:360,closingMinute:720,minHours:1,maxHours:3}).code,"ok");});
test("non-integer and oversized duration are rejected",()=>{assert.equal(checkSlot({...valid,hours:2.5},[],now).code,"time");assert.equal(checkSlot({...valid,hours:6},[],now).code,"time");});
test("adjacent active slots are allowed and overlapping slots are rejected",()=>{const records=[{date:valid.date,time:"12:00",hours:2,status:"confirmed"}];assert.equal(checkSlot(valid,records,now).code,"ok");assert.equal(checkSlot({...valid,time:"13:59"},records,now).code,"conflict");});
test("cancelled bookings do not occupy a slot",()=>{assert.equal(checkSlot(valid,[{...valid,status:"cancelled"}],now).code,"ok");});
test("phone validation accepts local and international formats without letters",()=>{assert.equal(validPhone("0917 123 4567"),true);assert.equal(validPhone("+63 917 123 4567"),true);assert.equal(validPhone("0917ABC4567"),false);assert.equal(validPhone("123"),false);});
test("schedule output preserves requested start and duration",()=>{const value=formatSchedule(valid);assert.match(value,/2:00 PM/);assert.match(value,/4:00 PM/);});
test("setup and teardown buffers fit inside the configured opening window",()=>{const rules={setupBufferMinutes:30,teardownBufferMinutes:30};assert.equal(checkSlot({...valid,time:"09:00"},[],now,rules).code,"hours");assert.equal(checkSlot({...valid,time:"20:00"},[],now,rules).code,"hours");assert.equal(checkSlot({...valid,time:"09:30"},[],now,rules).code,"ok");});
test("preparation buffers prevent otherwise adjacent sessions from overlapping",()=>{const records=[{date:valid.date,time:"12:00",hours:2,status:"confirmed"}],rules={setupBufferMinutes:15,teardownBufferMinutes:15};assert.equal(checkSlot(valid,records,now,rules).code,"conflict");assert.equal(checkSlot({...valid,time:"14:30"},records,now,rules).code,"ok");});

test("a background push opens the exact event within the app scope", async () => {
  const source = readFileSync(new URL("../htdocs/notification-worker.js", import.meta.url), "utf8");
  const handlers = new Map();
  let notification, opened, focused, pending;
  const self = {
    addEventListener: (name, handler) => handlers.set(name, handler),
    registration: {
      scope: "https://example.test/echoshot/",
      showNotification: async (title, options) => { notification = { title, ...options }; },
    },
    clients: {
      matchAll: async () => [{
        url: "https://example.test/echoshot/dashboard",
        focus: async () => { focused = "https://example.test/echoshot/dashboard"; },
      }],
      openWindow: async url => { opened = url; },
    },
  };
  runInNewContext(source, { self, URL });
  const waitUntil = task => { pending = task; };
  handlers.get("push")({ data: { json: () => ({ event: "42", type: "request_submitted" }) }, waitUntil });
  await pending;
  assert.equal(notification.title, "EchoShot");
  assert.equal(notification.tag, "echoshot-event-42");
  assert.equal(notification.data.event, "42");
  let closed = false;
  handlers.get("notificationclick")({ notification: { ...notification, close: () => { closed = true; } }, waitUntil });
  await pending;
  assert.equal(closed, true);
  assert.equal(opened, "https://example.test/echoshot/notifications-open?event=42");
  handlers.get("notificationclick")({ notification: { data: { destination: "dashboard.php" }, close: () => {} }, waitUntil });
  await pending;
  assert.equal(focused, "https://example.test/echoshot/dashboard");
  opened = undefined;
  handlers.get("notificationclick")({ notification: { data: { event: "42&next=https://example.org/" }, close: () => {} }, waitUntil });
  assert.equal(opened, undefined);
});

