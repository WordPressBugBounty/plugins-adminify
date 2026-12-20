"use strict";
(() => {
  // dev/admin/modules/admin-ui-builder/default-ui/default-ui.js
  (function() {
    "use strict";
    var body = document.body;
    var menu = document.getElementById("adminmenu");
    if (!menu) {
      return;
    }
    var accordion = body.classList.contains("adminify-submenu-accordion");
    if (!accordion && !body.classList.contains("adminify-submenu-toggle")) {
      return;
    }
    if (body.classList.contains("adminify-submenu-link")) {
      return;
    }
    function inPlace() {
      return !body.classList.contains("folded") && window.innerWidth > 782;
    }
    function isOpen(item) {
      return item.classList.contains("wp-has-current-submenu") ? !item.classList.contains("adminify-closed") : item.classList.contains("adminify-open");
    }
    var reducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    function slide(submenu, open) {
      if (submenu.adminifySlide) {
        submenu.adminifySlide.cancel();
      }
      submenu.style.display = "";
      if (reducedMotion || !submenu.animate) {
        return;
      }
      submenu.style.display = "block";
      var style = window.getComputedStyle(submenu);
      var shown = {
        height: submenu.offsetHeight + "px",
        paddingTop: style.paddingTop,
        paddingBottom: style.paddingBottom
      };
      var hidden = { height: "0px", paddingTop: "0px", paddingBottom: "0px" };
      if (open) {
        submenu.style.display = "";
      }
      submenu.style.overflow = "hidden";
      submenu.style.boxSizing = "border-box";
      var animation = submenu.animate(open ? [hidden, shown] : [shown, hidden], {
        duration: 220,
        easing: "ease-in-out"
      });
      submenu.adminifySlide = animation;
      var clear = function() {
        if (submenu.adminifySlide !== animation) {
          return;
        }
        submenu.style.overflow = "";
        submenu.style.boxSizing = "";
        submenu.style.display = "";
        submenu.adminifySlide = null;
      };
      animation.onfinish = clear;
      animation.oncancel = clear;
    }
    function setOpen(item, open) {
      var submenu = item.querySelector(":scope > .wp-submenu");
      if (submenu && !open) {
        submenu.style.display = "block";
      }
      if (item.classList.contains("wp-has-current-submenu")) {
        item.classList.toggle("adminify-closed", !open);
      } else {
        item.classList.toggle("adminify-open", open);
      }
      if (submenu) {
        slide(submenu, open);
      }
    }
    menu.addEventListener("click", function(event) {
      if (!inPlace()) {
        return;
      }
      var link = event.target.closest("a.menu-top");
      var item = link && link.parentElement;
      if (!item || !menu.contains(item) || !item.classList.contains("wp-has-submenu")) {
        return;
      }
      event.preventDefault();
      var open = !isOpen(item);
      if (open && accordion) {
        [].forEach.call(menu.querySelectorAll("li.wp-has-submenu"), function(other) {
          if (other !== item && isOpen(other)) {
            setOpen(other, false);
          }
        });
      }
      setOpen(item, open);
    });
  })();
})();
