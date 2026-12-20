"use strict";
(() => {
  // dev/admin/modules/quick-menu/quick-menu.js
  (function() {
    const menu = document.getElementById("adminify-quick-menu");
    if (!menu) {
      return;
    }
    const trigger = menu.querySelector(".adminify-quick-menu__trigger");
    const items = Array.from(menu.querySelectorAll(".adminify-quick-menu__item"));
    const side = document.documentElement.dir === "rtl" ? 1 : -1;
    const radius = Math.max(80, items.length * 16);
    let closeTimer = 0;
    menu.style.setProperty("--pxlbsadminify-quick-menu-radius", radius + "px");
    items.forEach((item, i) => {
      const angle = items.length > 1 ? Math.PI * i / (items.length - 1) : Math.PI / 2;
      const x = Math.round(side * Math.sin(angle) * radius);
      const y = Math.round(-Math.cos(angle) * radius);
      item.style.setProperty("--pxlbsadminify-x", x + "px");
      item.style.setProperty("--pxlbsadminify-y", y + "px");
      item.style.transitionDelay = i * 25 + "ms";
    });
    const setOpen = (open) => {
      clearTimeout(closeTimer);
      menu.classList.toggle("is-open", open);
      trigger.setAttribute("aria-expanded", String(open));
      items.forEach((item) => {
        item.style.transform = open ? "translate(var(--pxlbsadminify-x), var(--pxlbsadminify-y))" : "";
        item.tabIndex = open ? 0 : -1;
      });
    };
    menu.addEventListener("mouseenter", () => setOpen(true));
    menu.addEventListener("mouseleave", () => {
      closeTimer = setTimeout(() => setOpen(false), 200);
    });
    trigger.addEventListener("click", () => setOpen(!menu.classList.contains("is-open")));
    menu.addEventListener("keydown", (e) => {
      if (e.key === "Escape") {
        setOpen(false);
        trigger.focus();
      }
    });
    menu.addEventListener("focusout", (e) => {
      if (!menu.contains(e.relatedTarget)) {
        setOpen(false);
      }
    });
  })();
})();
