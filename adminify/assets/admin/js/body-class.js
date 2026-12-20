"use strict";
(() => {
  // dev/admin/core/body-class/body-class.js
  (function() {
    var body = document.body;
    var classes = document.currentScript.getAttribute("data-classes");
    if (body.classList.contains("wp-admin")) {
      return;
    }
    classes.split(/\s+/).forEach(function(name) {
      var answered = name === "no-customize-support" && body.classList.contains("customize-support");
      if (name && !answered) {
        body.classList.add(name);
      }
    });
  })();
})();
