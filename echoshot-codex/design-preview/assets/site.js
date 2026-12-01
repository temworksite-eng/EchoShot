(() => {
  "use strict";
  const headers = [...document.querySelectorAll(".site-header, .portal-header")];
  const updateHeader = () => headers.forEach(header => header.classList.toggle("is-scrolled", window.scrollY > 14));
  updateHeader();
  window.addEventListener("scroll", updateHeader, { passive: true });
  document.querySelectorAll("[data-nav-toggle]").forEach(toggle => {
    const menu = document.getElementById(toggle.getAttribute("aria-controls"));
    if (!menu) return;
    const shell = toggle.closest(".nav-shell") || toggle.parentElement;
    const disclosures = [...shell.querySelectorAll("[data-header-disclosure]")];
    const setOpen = open => {
      if (open) disclosures.forEach(disclosure => { disclosure.open = false; });
      menu.classList.toggle("is-open", open);
      toggle.setAttribute("aria-expanded", String(open));
      toggle.setAttribute("aria-label", open ? "Close navigation" : "Open navigation");
    };
    toggle.addEventListener("click", () => setOpen(toggle.getAttribute("aria-expanded") !== "true"));
    menu.addEventListener("click", event => { if (event.target.closest("a")) setOpen(false); });
    disclosures.forEach(disclosure => disclosure.querySelector("summary").addEventListener("click", () => {
      setOpen(false);
      disclosures.forEach(other => { if (other !== disclosure) other.open = false; });
    }));
    document.addEventListener("keydown", event => {
      if (event.key !== "Escape") return;
      const open = disclosures.find(disclosure => disclosure.open);
      if (open) {
        open.open = false;
        open.querySelector("summary").focus();
      } else if (toggle.getAttribute("aria-expanded") === "true") {
        setOpen(false);
        toggle.focus();
      }
    });
    document.addEventListener("click", event => {
      if (!shell.contains(event.target)) setOpen(false);
      disclosures.forEach(disclosure => {
        if (disclosure.open && !disclosure.contains(event.target)) disclosure.open = false;
      });
    });
    const wide = window.matchMedia(shell.closest(".site-header-signed-in") ? "(min-width: 861px)" : "(min-width: 801px)");
    if (wide.addEventListener) wide.addEventListener("change", () => setOpen(false));
  });
  const showImageFallback = image => {
    if (!image.parentNode || image.dataset.fallbackApplied === "true") return;
    image.dataset.fallbackApplied = "true";
    const fallback = document.createElement("div");
    fallback.className = [image.className, "image-fallback"].filter(Boolean).join(" ");
    fallback.setAttribute("role", "img");
    fallback.setAttribute("aria-label", "Image unavailable" + (image.alt ? ": " + image.alt : ""));
    if (image.width && image.height) fallback.style.aspectRatio = image.width + " / " + image.height;
    const text = document.createElement("span");
    text.textContent = "Image unavailable";
    fallback.append(text);
    image.replaceWith(fallback);
  };
  document.addEventListener("error", event => {
    if (event.target instanceof HTMLImageElement) showImageFallback(event.target);
  }, true);
  document.querySelectorAll("img").forEach(image => {
    if (image.complete && image.naturalWidth === 0) showImageFallback(image);
  });
  const heroMedia = document.querySelector("[data-hero-media]");
  const heroVideo = heroMedia?.querySelector(".hero-video[data-src]");
  if (heroVideo) {
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const canObserve = "IntersectionObserver" in window;
    let visible = !canObserve;

    const shouldPlay = () => !reducedMotion.matches && visible && !document.hidden;
    const showPoster = () => heroMedia.removeAttribute("data-hero-playing");
    const syncMotion = () => {
      if (!shouldPlay()) {
        heroVideo.pause();
        if (reducedMotion.matches) showPoster();
        return;
      }
      if (!heroVideo.hasAttribute("src")) heroVideo.src = heroVideo.dataset.src;
      if (heroVideo.error) return;
      heroVideo.play().catch(() => {
        if (heroVideo.paused) showPoster();
      });
    };

    heroVideo.addEventListener("playing", () => {
      if (shouldPlay()) heroMedia.setAttribute("data-hero-playing", "");
    });
    heroVideo.addEventListener("error", showPoster);
    reducedMotion.addEventListener("change", syncMotion);
    document.addEventListener("visibilitychange", syncMotion);
    if (canObserve) {
      new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        syncMotion();
      }).observe(heroMedia);
    }
    syncMotion();
  }
  document.querySelectorAll("[data-event-carousel]").forEach(carousel => {
    const track = carousel.querySelector(".event-carousel-track");
    const list = carousel.querySelector(".event-carousel-list");
    const help = carousel.querySelector("#event-carousel-help");
    const status = carousel.querySelector("[role=status]");
    if (!track || !list || !help || !status) return;

    const copy = list.cloneNode(true);
    copy.setAttribute("aria-hidden", "true");
    track.append(copy);

    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    let paused = false;
    let visible = true;
    const update = () => {
      const canLoop = !reducedMotion.matches;
      carousel.toggleAttribute("data-loop", canLoop);
      carousel.toggleAttribute("data-running", canLoop && !paused && visible && !document.hidden);
      help.hidden = !canLoop;
      if (canLoop) {
        carousel.tabIndex = 0;
      } else {
        carousel.removeAttribute("tabindex");
      }
    };
    const toggleMotion = () => {
      if (reducedMotion.matches) return;
      paused = !paused;
      status.textContent = paused ? "Carousel paused." : "Carousel motion on.";
      update();
    };
    carousel.addEventListener("click", toggleMotion);
    carousel.addEventListener("keydown", event => {
      if (event.key !== " " || event.repeat) return;
      event.preventDefault();
      toggleMotion();
    });
    reducedMotion.addEventListener("change", update);
    document.addEventListener("visibilitychange", update);
    if ("IntersectionObserver" in window) {
      const observer = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        update();
      });
      observer.observe(carousel);
    }
    update();
  });
  document.querySelectorAll("form[data-confirm]").forEach(form => {
    form.addEventListener("submit", event => {
      if (!window.confirm(form.dataset.confirm || "Continue with this action?")) event.preventDefault();
    });
  });
  document.addEventListener("toggle", event => {
    const opened = event.target;
    if (!(opened instanceof HTMLDetailsElement) || !opened.open || !opened.dataset.detailsGroup) return;
    document.querySelectorAll("details[data-details-group]").forEach(other => {
      if (other !== opened && other.dataset.detailsGroup === opened.dataset.detailsGroup) other.open = false;
    });
  }, true);
})();
