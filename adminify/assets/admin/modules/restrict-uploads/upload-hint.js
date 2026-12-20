"use strict";
(() => {
  // dev/admin/modules/restrict-uploads/upload-hint.js
  (function() {
    "use strict";
    var data = window.pxlbsadminifyUploadHint;
    var refusals = data && data.errors;
    if (!refusals) {
      return;
    }
    function isRefusal(text) {
      return refusals.some(function(refusal) {
        return text.indexOf(refusal) !== -1;
      });
    }
    function addHint(message) {
      if (message.dataset.adminifyHint || !isRefusal(message.textContent)) {
        return;
      }
      message.dataset.adminifyHint = "1";
      var link = document.createElement("a");
      link.href = data.url;
      link.textContent = data.module;
      link.target = "_blank";
      link.rel = "noopener noreferrer";
      var hint = document.createElement("span");
      hint.className = "adminify-upload-hint";
      hint.appendChild(document.createTextNode(data.before + " "));
      hint.appendChild(link);
      hint.appendChild(document.createTextNode(" " + data.after));
      message.appendChild(document.createElement("br"));
      message.appendChild(hint);
    }
    function scan() {
      [].forEach.call(
        document.querySelectorAll(".upload-error-message, .media-item .error-div"),
        addHint
      );
    }
    var observer = new MutationObserver(scan);
    function watch(target) {
      observer.observe(target, { childList: true, subtree: true });
      scan();
    }
    function watchUploads() {
      var items = document.getElementById("media-items");
      var errors = window.wp && window.wp.Uploader && window.wp.Uploader.errors;
      function idle() {
        observer.disconnect();
        if (items) {
          watch(items);
        }
      }
      idle();
      if (errors) {
        errors.on("add", function() {
          watch(document.body);
        });
        errors.on("reset", idle);
        if (errors.length) {
          watch(document.body);
        }
      }
    }
    function watchNotices() {
      var wpData = window.wp && window.wp.data;
      if (!wpData || !wpData.select("core/notices")) {
        return;
      }
      var seen = {};
      wpData.subscribe(function() {
        wpData.select("core/notices").getNotices().forEach(function(notice) {
          if (seen[notice.id] || typeof notice.content !== "string" || !isRefusal(notice.content)) {
            return;
          }
          seen[notice.id] = true;
          wpData.dispatch("core/notices").createNotice("info", data.before + " " + data.module + " " + data.after, {
            id: "pxlbsadminify-upload-hint",
            type: notice.type,
            actions: [
              {
                label: data.module,
                onClick: function() {
                  window.open(data.url, "_blank", "noopener,noreferrer");
                }
              }
            ]
          });
        });
      });
    }
    function start() {
      watchUploads();
      watchNotices();
    }
    if (document.readyState === "complete") {
      start();
    } else {
      window.addEventListener("load", start);
    }
  })();
})();
