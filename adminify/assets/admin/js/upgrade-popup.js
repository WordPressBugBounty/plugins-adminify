"use strict";
(() => {
  // dev/admin/core/upgrade-popup/upgrade-popup.js
  (function() {
    "use strict";
    function start(el) {
      var left = parseInt(el.dataset.seconds, 10);
      var timer;
      function set(key, value) {
        el.querySelector('[data-counter="' + key + '"]').textContent = value;
      }
      function tick() {
        if (left <= 0) {
          el.style.display = "none";
          clearInterval(timer);
          return;
        }
        set("days", Math.floor(left / 86400));
        set("hours", Math.floor(left % 86400 / 3600));
        set("minutes", Math.floor(left % 3600 / 60));
        set("seconds", left % 60);
        left--;
      }
      el.style.display = "flex";
      timer = setInterval(tick, 1e3);
      tick();
    }
    function contentEnd(column) {
      var last = column.lastElementChild;
      return last ? last.getBoundingClientRect().bottom : column.getBoundingClientRect().top;
    }
    function placeInColumn() {
      var box = document.getElementById("pxlbsadminify_dashboard_widget");
      var layout = document.querySelector("#pxlbsadminify_dashboard .pxlbsadminify-widget--columns");
      if (!box || !layout) {
        return;
      }
      var shortest = [].reduce.call(layout.children, function(best, column) {
        return contentEnd(column) < contentEnd(best) ? column : best;
      });
      var item = document.createElement("div");
      item.className = "pxlbsadminify-columns__item";
      item.innerHTML = '<div class="pxlbsadminify-widget pxlbsadminify-widget--wp-box"><div class="pxlbsadminify-widget__wp-inside"></div></div>';
      item.querySelector(".pxlbsadminify-widget__wp-inside").appendChild(box);
      shortest.appendChild(item);
      box.classList.add("is-placed");
    }
    placeInColumn();
    document.querySelectorAll(".pxlbsadminify-popup-countdown[data-seconds]").forEach(start);
  })();
})();
