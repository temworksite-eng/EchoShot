/* Static review guard: no connection, fake success, or saved state. */
(() => {
  "use strict";
  const disconnected = "Design preview only. No availability was checked and no booking was sent. Live actions require the PHP/MySQL application.";
  window.fetch = async () => ({
    ok: false,
    status: 503,
    json: async () => ({ error: disconnected })
  });
  document.addEventListener("submit", event => {
    event.preventDefault();
    const form = event.target;
    // The source wizard may navigate between its local steps; all API calls fail above.
    if (form.id === "booking-form") return;
    event.stopImmediatePropagation();
    let message = form.querySelector(".preview-feedback");
    if (!message) {
      message = document.createElement("p");
      message.className = "preview-feedback";
      message.setAttribute("role", "status");
      form.append(message);
    }
    message.textContent = "Design preview only. This action has not been sent or saved; the example data remains unchanged.";
  }, true);
})();
