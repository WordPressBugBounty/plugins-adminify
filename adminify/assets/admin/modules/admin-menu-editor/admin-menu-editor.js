"use strict";
(() => {
  // dev/admin/modules/admin-menu-editor/admin-menu-editor.js
  (function() {
    "use strict";
    var menu = document.getElementById("adminmenu");
    if (!menu) {
      return;
    }
    [].forEach.call(menu.querySelectorAll("a.adminify-new-window"), function(link) {
      link.target = "_blank";
      link.rel = "noopener noreferrer";
    });
    document.addEventListener("click", function(event) {
      var link = event.composedPath().filter(function(el) {
        return el.tagName === "A";
      })[0];
      if (link && link.href === window.location.href.split("#")[0] + "#" && (menu.contains(link) || link.getRootNode() !== document)) {
        event.preventDefault();
      }
    });
  })();
})();
