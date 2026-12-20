"use strict";
(() => {
  // dev/admin/modules/admin-ui-builder/preview/preview-carry.js
  (function() {
    var KEY = "pxlbsadminifyPreview";
    var params = window.PXLBSAdminifyUiBuilderPreview.params;
    var exit = window.PXLBSAdminifyUiBuilderPreview.exit;
    var url = new URL(location.href);
    var stored = null;
    var here = {};
    var found = 0;
    if (url.searchParams.get("adminify_desktop_preview") === "frame") {
      return;
    }
    try {
      stored = JSON.parse(sessionStorage.getItem(KEY) || "null");
    } catch (error) {
    }
    if (url.searchParams.has(exit)) {
      try {
        sessionStorage.removeItem(KEY);
      } catch (error) {
      }
      url.searchParams.delete(exit);
      history.replaceState(null, "", url.href);
      return;
    }
    params.forEach(function(name) {
      var value = url.searchParams.get(name);
      if (value) {
        here[name] = value;
        found++;
      }
    });
    if (found) {
      stored = here;
      try {
        sessionStorage.setItem(KEY, JSON.stringify(here));
      } catch (error) {
      }
    } else if (stored) {
      Object.keys(stored).forEach(function(name) {
        url.searchParams.set(name, stored[name]);
      });
      location.replace(url.href);
      return;
    }
    if (!stored) {
      return;
    }
    document.addEventListener("click", function(event) {
      var link = event.target.closest && event.target.closest("a[href]");
      var target;
      if (!link || link.target === "_blank") {
        return;
      }
      try {
        target = new URL(link.href);
      } catch (error) {
        return;
      }
      if (target.origin !== location.origin || target.pathname.indexOf("/wp-admin/") < 0 || target.searchParams.has(exit)) {
        return;
      }
      Object.keys(stored).forEach(function(name) {
        if (!target.searchParams.has(name)) {
          target.searchParams.set(name, stored[name]);
        }
      });
      link.href = target.href;
    }, true);
  })();
})();
