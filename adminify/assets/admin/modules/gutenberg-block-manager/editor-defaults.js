"use strict";
(() => {
  // dev/admin/modules/gutenberg-block-manager/editor-defaults.js
  (function() {
    var features = window.PXLBSAdminifyGutenbergBlockManager.features;
    wp.domReady(function() {
      var preferences = wp.data && wp.data.dispatch("core/preferences");
      if (!preferences) {
        return;
      }
      features.forEach(function(feature) {
        preferences.set("core", feature, false);
        preferences.set("core/edit-post", feature, false);
      });
    });
  })();
})();
