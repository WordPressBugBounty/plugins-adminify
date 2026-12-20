"use strict";
(() => {
  // dev/admin/modules/admin-columns/thumbnails/thumbnails.js
  (function($, wp) {
    var text = window.PXLBSAdminifyAdminColumnsThumbnails;
    function save(cell, attachmentId) {
      cell.addClass("is-busy");
      wp.apiFetch({
        path: "/adminify/v2/admin-columns/thumbnail",
        method: "POST",
        data: { post: Number(cell.data("post")), attachment: attachmentId }
      }).then(function(reply) {
        cell.replaceWith(reply.html);
      }).catch(function() {
        cell.removeClass("is-busy");
        window.alert(text.failed);
      });
    }
    function choose(cell) {
      var frame = wp.media({
        title: text.title,
        button: { text: text.button },
        library: { type: "image" },
        multiple: false
      });
      frame.on("select", function() {
        var picked = frame.state().get("selection").first();
        if (picked) {
          save(cell, picked.get("id"));
        }
      });
      frame.open();
      frame.content.mode("browse");
    }
    $(document).on("click", ".pxlbs-ac-thumb [data-act]", function(event) {
      event.preventDefault();
      var cell = $(this).closest(".pxlbs-ac-thumb");
      if ("remove" === $(this).data("act")) {
        save(cell, 0);
      } else {
        choose(cell);
      }
    });
  })(window.jQuery, window.wp);
})();
