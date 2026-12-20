"use strict";
(() => {
  // dev/admin/modules/custom-welcome-panel/custom-welcome-panel.js
  (function() {
    "use strict";
    var panel = document.querySelector(".adminify-welcome-panel");
    if (!panel) {
      return;
    }
    var core = document.getElementById("welcome-panel");
    if (core && core.contains(panel)) {
      core.classList.add("adminify-custom-welcome");
      return;
    }
    var widgets = document.getElementById("dashboard-widgets-wrap");
    if (widgets) {
      widgets.parentNode.insertBefore(panel, widgets);
    }
  })();
})();
