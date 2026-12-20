"use strict";
(() => {
  // dev/admin/modules/admin-ui-builder/shell/head.js
  (function(root) {
    try {
      if (localStorage.getItem("pxlbsadminify-theme-collapsed") === "1") {
        root.classList.add("pxlbsadminify-theme-collapsed");
      }
    } catch (error) {
    }
    setTimeout(function() {
      root.classList.add("pxlbsadminify-theme-ready");
    }, 2500);
  })(document.documentElement);
})();
