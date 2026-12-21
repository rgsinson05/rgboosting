/**
 * RG Boosting — Landing Page Interactions
 * Pure Vanilla JavaScript (ES6+)
 * Modules:
 *  1. Lucide Icon Initialization
 *  2. Sticky Navbar Scroll State
 *  3. Mobile Navigation Drawer (click-outside, Escape, scroll-lock)
 *  4. Smooth Anchor Scrolling
 *  5. Active Navigation Section Tracking (Scroll Spy)
 *  6. Accessible FAQ Accordion (Single-open behavior)
 *  7. Scroll Reveal Animations (IntersectionObserver + reduced-motion)
 *  8. Future Backend Placeholder Route Handler
 */

(() => {
  "use strict";

  const prefersReducedMotion = () =>
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ------------------------------------------------------------------------
     1. LUCIDE ICONS
     ------------------------------------------------------------------------ */
  function initIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  /* ------------------------------------------------------------------------
     2. STICKY NAVBAR SCROLL APPEARANCE
     ------------------------------------------------------------------------ */
  function initHeaderScroll() {
    const header = document.getElementById("site-header");
    if (!header) return;

    const updateHeader = () => {
      header.classList.toggle("is-scrolled", window.scrollY > 16);
    };

    updateHeader();
    window.addEventListener("scroll", updateHeader, { passive: true });
  }

  /* ------------------------------------------------------------------------
     3. MOBILE NAVIGATION DRAWER
     ------------------------------------------------------------------------ */
  function initMobileNav() {
    const toggleBtn = document.getElementById("mobile-menu-toggle");
    const drawer = document.getElementById("mobile-nav-drawer");
    const backdrop = document.getElementById("mobile-nav-backdrop");

    if (!toggleBtn || !drawer || !backdrop) return;

    let isOpen = false;
    let closeTimer = null;

    const openMenu = () => {
      if (isOpen) return;
      clearTimeout(closeTimer);
      isOpen = true;

      drawer.hidden = false;
      backdrop.hidden = false;
      toggleBtn.setAttribute("aria-expanded", "true");
      toggleBtn.setAttribute("aria-label", "Close navigation menu");
      document.body.classList.add("nav-open");

      // Trigger transitions on next animation frame
      requestAnimationFrame(() => {
        drawer.classList.add("is-open");
        backdrop.classList.add("is-visible");
      });
    };

    const closeMenu = ({ restoreFocus = false } = {}) => {
      if (!isOpen) return;
      isOpen = false;

      drawer.classList.remove("is-open");
      backdrop.classList.remove("is-visible");
      toggleBtn.setAttribute("aria-expanded", "false");
      toggleBtn.setAttribute("aria-label", "Open navigation menu");
      document.body.classList.remove("nav-open");

      const delay = prefersReducedMotion() ? 0 : 280;
      closeTimer = setTimeout(() => {
        if (!isOpen) {
          drawer.hidden = true;
          backdrop.hidden = true;
        }
      }, delay);

      if (restoreFocus) {
        toggleBtn.focus();
      }
    };

    toggleBtn.addEventListener("click", () => {
      if (isOpen) {
        closeMenu();
      } else {
        openMenu();
      }
    });

    // Close when clicking backdrop or outside drawer/toggle
    backdrop.addEventListener("click", () => closeMenu());

    document.addEventListener("click", (event) => {
      if (!isOpen) return;
      const target = event.target;
      if (!drawer.contains(target) && !toggleBtn.contains(target)) {
        closeMenu();
      }
    });

    // Close when clicking any link inside the mobile drawer
    drawer.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => closeMenu());
    });

    // Close on Escape key
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape" && isOpen) {
        closeMenu({ restoreFocus: true });
      }
    });

    // Ensure menu resets cleanly if viewport widens to desktop
    const desktopMedia = window.matchMedia("(min-width: 1024px)");
    const handleViewportChange = (e) => {
      if (e.matches && isOpen) {
        closeMenu();
      }
    };

    if (typeof desktopMedia.addEventListener === "function") {
      desktopMedia.addEventListener("change", handleViewportChange);
    } else if (typeof desktopMedia.addListener === "function") {
      desktopMedia.addListener(handleViewportChange);
    }
  }

  /* ------------------------------------------------------------------------
     4. SMOOTH SCROLL FOR IN-PAGE ANCHORS
     ------------------------------------------------------------------------ */
  function initSmoothScroll() {
    const header = document.getElementById("site-header");

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
      // Skip links reserved for future backend routes
      if (anchor.hasAttribute("data-future-route")) return;

      anchor.addEventListener("click", (event) => {
        const targetId = anchor.getAttribute("href");
        if (!targetId || targetId === "#") return;

        const targetEl = document.querySelector(targetId);
        if (!targetEl) return;

        event.preventDefault();
        const headerOffset = header ? header.offsetHeight : 72;
        const targetTop =
          targetEl.getBoundingClientRect().top + window.scrollY - headerOffset;

        window.scrollTo({
          top: Math.max(0, targetTop),
          behavior: prefersReducedMotion() ? "auto" : "smooth",
        });

        // Update URL hash cleanly without jump
        if (history.pushState) {
          history.pushState(null, "", targetId);
        }
      });
    });
  }

  /* ------------------------------------------------------------------------
     5. ACTIVE NAVIGATION STATE (SCROLL SPY)
     ------------------------------------------------------------------------ */
  function initActiveNavTracking() {
    const sectionIds = ["home", "services", "how-it-works", "faq"];
    const sections = sectionIds
      .map((id) => document.getElementById(id))
      .filter(Boolean);
    const navLinks = document.querySelectorAll("[data-nav-section]");

    if (!sections.length || !navLinks.length) return;

    const setActive = (activeId) => {
      navLinks.forEach((link) => {
        const isMatch = link.getAttribute("data-nav-section") === activeId;
        link.classList.toggle("is-active", isMatch);
        if (isMatch) {
          link.setAttribute("aria-current", "page");
        } else {
          link.removeAttribute("aria-current");
        }
      });
    };

    const updateActiveFromScroll = () => {
      const scrollMarker = window.scrollY + 140;
      let currentId = sections[0].id;

      for (const section of sections) {
        if (section.offsetTop <= scrollMarker) {
          currentId = section.id;
        }
      }

      setActive(currentId);
    };

    updateActiveFromScroll();
    window.addEventListener("scroll", updateActiveFromScroll, { passive: true });
  }

  /* ------------------------------------------------------------------------
     6. ACCESSIBLE FAQ ACCORDION (ONE OPEN AT A TIME)
     ------------------------------------------------------------------------ */
  function initFaqAccordion() {
    const accordion = document.querySelector("[data-faq-accordion]");
    if (!accordion) return;

    const items = Array.from(accordion.querySelectorAll(".faq-item"));

    const setItemState = (item, shouldOpen) => {
      const trigger = item.querySelector(".faq-trigger");
      if (!trigger) return;

      item.classList.toggle("is-open", shouldOpen);
      trigger.setAttribute("aria-expanded", String(shouldOpen));
    };

    items.forEach((item) => {
      const trigger = item.querySelector(".faq-trigger");
      if (!trigger) return;

      trigger.addEventListener("click", () => {
        const isCurrentlyOpen = trigger.getAttribute("aria-expanded") === "true";

        // Collapse all other items so only one remains open
        items.forEach((otherItem) => {
          if (otherItem !== item) {
            setItemState(otherItem, false);
          }
        });

        setItemState(item, !isCurrentlyOpen);
      });
    });
  }

  /* ------------------------------------------------------------------------
     7. SCROLL REVEAL ANIMATIONS (INTERSECTION OBSERVER)
     ------------------------------------------------------------------------ */
  function initScrollReveal() {
    const revealEls = document.querySelectorAll(".reveal");
    if (!revealEls.length) return;

    if (prefersReducedMotion() || !("IntersectionObserver" in window)) {
      revealEls.forEach((el) => el.classList.add("is-revealed"));
      return;
    }

    const observer = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add("is-revealed");
            obs.unobserve(entry.target);
          }
        });
      },
      {
        threshold: 0.08,
        rootMargin: "0px 0px -20px 0px",
      }
    );

    revealEls.forEach((el) => observer.observe(el));
  }

  /* ------------------------------------------------------------------------
     8. FUTURE BACKEND PLACEHOLDER ROUTE NOTICE
        Keeps future PHP/MySQL routes clearly identified without dead 404s
        or fake login/order functionality.
     ------------------------------------------------------------------------ */
  function initPlaceholderRoutes() {
    const toast = document.getElementById("route-toast");
    const toastTitle = document.getElementById("route-toast-title");
    const toastText = document.getElementById("route-toast-text");
    const closeBtn = document.getElementById("route-toast-close");

    if (!toast || !toastTitle || !toastText || !closeBtn) return;

    let hideTimer = null;
    let dismissTransitionTimer = null;

    const hideToast = () => {
      clearTimeout(hideTimer);
      toast.classList.remove("is-visible");
      const delay = prefersReducedMotion() ? 0 : 280;
      dismissTransitionTimer = setTimeout(() => {
        toast.hidden = true;
      }, delay);
    };

    const showToast = (label, route) => {
      clearTimeout(hideTimer);
      clearTimeout(dismissTransitionTimer);

      toastTitle.textContent = `${label} — Placeholder Route`;
      toastText.innerHTML = "";
      toastText.append(
        document.createTextNode("Destination "),
        Object.assign(document.createElement("code"), { textContent: route }),
        document.createTextNode(" is prepared for upcoming PHP/MySQL integration.")
      );

      toast.hidden = false;
      requestAnimationFrame(() => {
        toast.classList.add("is-visible");
      });

      hideTimer = setTimeout(hideToast, 4600);
    };

    document.querySelectorAll("[data-future-route]").forEach((link) => {
      link.addEventListener("click", (event) => {
        event.preventDefault();
        const route = link.getAttribute("data-future-route") || "#";
        const label = link.getAttribute("data-route-label") || "Page";
        showToast(label, route);
      });
    });

    closeBtn.addEventListener("click", hideToast);
  }

  /* ------------------------------------------------------------------------
     BOOTSTRAP
     ------------------------------------------------------------------------ */
  document.addEventListener("DOMContentLoaded", () => {
    initIcons();
    initHeaderScroll();
    initMobileNav();
    initSmoothScroll();
    initActiveNavTracking();
    initFaqAccordion();
    initScrollReveal();
    initPlaceholderRoutes();
  });
})();
