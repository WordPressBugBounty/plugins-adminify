"use strict";
(() => {
  // dev/admin/modules/light-dark-mode/admin.js
  (function() {
    "use strict";
    var cfg = window.PXLBSADMINIFY_LightDark;
    if (!cfg) return;
    var ENGINE_OPTIONS = { brightness: 120 };
    var MODE = cfg.modes || { light: "light", dark: "dark", system: "system" };
    var MODES = [MODE.light, MODE.dark, MODE.system];
    var prefersDark = window.matchMedia ? window.matchMedia("(prefers-color-scheme: dark)") : null;
    var userMode = MODES.indexOf(cfg.userMode) !== -1 ? cfg.userMode : "";
    var userHold = typeof cfg.userHold === "string" ? cfg.userHold : "";
    var currentlyDark = null;
    function osDark() {
      return !!(prefersDark && prefersDark.matches);
    }
    function modeIsDark(mode) {
      return mode === MODE.dark || mode === MODE.system && osDark();
    }
    function minutes(value) {
      var m = /^(\d{1,2}):(\d{2})$/.exec(value || "");
      return m ? Number(m[1]) * 60 + Number(m[2]) : null;
    }
    function scheduleDark() {
      var s = cfg.schedule;
      if (!s) return null;
      var start = minutes(s.start);
      var end = minutes(s.end);
      if (start === null || end === null || start === end) return null;
      var now = /* @__PURE__ */ new Date();
      var t = now.getHours() * 60 + now.getMinutes();
      return start < end ? t >= start && t < end : t >= start || t < end;
    }
    function nextSwitch() {
      var now = /* @__PURE__ */ new Date();
      var next = null;
      [minutes(cfg.schedule.start), minutes(cfg.schedule.end)].forEach(function(m) {
        var at = new Date(now.getFullYear(), now.getMonth(), now.getDate(), Math.floor(m / 60), m % 60);
        if (at <= now) at.setDate(at.getDate() + 1);
        if (next === null || at < next) next = at;
      });
      return next.getTime();
    }
    function newHold() {
      if (scheduleDark() === null) return "";
      return "until:" + nextSwitch();
    }
    function holds() {
      if (scheduleDark() === null) return true;
      var m = /^until:(\d+)$/.exec(userHold);
      return !!m && Date.now() < Number(m[1]);
    }
    function isDark() {
      if (userMode) return modeIsDark(userMode);
      var scheduled = scheduleDark();
      return scheduled !== null ? scheduled : modeIsDark(cfg.defaultMode);
    }
    function withEngine(win, callback) {
      try {
        if (win.AdminifyDarkMode) return callback(win.AdminifyDarkMode);
        if (win.__adminifyDarkLoading) return win.__adminifyDarkLoading.push(callback);
        win.__adminifyDarkLoading = [callback];
        var doc = win.document;
        var script = doc.createElement("script");
        script.src = cfg.engineUrl;
        script.onload = function() {
          var queue = win.__adminifyDarkLoading || [];
          win.__adminifyDarkLoading = null;
          queue.forEach(function(fn) {
            if (win.AdminifyDarkMode) fn(win.AdminifyDarkMode);
          });
        };
        (doc.head || doc.documentElement).appendChild(script);
      } catch (e) {
      }
    }
    function setWindowDark(win, dark) {
      if (dark) {
        withEngine(win, function(engine) {
          engine.enable(ENGINE_OPTIONS);
        });
      } else if (win.AdminifyDarkMode) {
        win.AdminifyDarkMode.disable();
      }
    }
    function setBodyClass(dark) {
      var body = document.body;
      if (!body) return;
      body.classList.toggle("pxlbsadminify-dark-mode", dark);
      body.classList.toggle("pxlbsadminify-light-mode", !dark);
    }
    function editorFrames() {
      return Array.prototype.filter.call(document.querySelectorAll("iframe"), function(frame) {
        return /_ifr$/.test(frame.id || "");
      });
    }
    function syncEditors() {
      editorFrames().forEach(function(frame) {
        if (!frame.__adminifyWatched) {
          frame.__adminifyWatched = true;
          frame.addEventListener("load", function() {
            frame.__adminifyDark = null;
            syncEditors();
          });
        }
        if (frame.contentWindow && frame.__adminifyDark !== !!currentlyDark) {
          frame.__adminifyDark = !!currentlyDark;
          setWindowDark(frame.contentWindow, !!currentlyDark);
        }
      });
    }
    var syncQueued = false;
    function queueSyncEditors() {
      if (syncQueued) return;
      syncQueued = true;
      window.requestAnimationFrame(function() {
        syncQueued = false;
        syncEditors();
      });
    }
    function notify() {
      markSwitcher();
      document.dispatchEvent(new CustomEvent("pxlbsadminify:color-mode", { detail: state() }));
    }
    function apply() {
      var expired = !!userMode && !holds();
      if (expired) {
        userMode = "";
        userHold = "";
        save("", "");
      }
      var dark = isDark();
      if (dark === currentlyDark) {
        if (expired) notify();
        return;
      }
      currentlyDark = dark;
      setWindowDark(window, dark);
      setBodyClass(dark);
      syncEditors();
      if (cfg.schedule || expired) notify();
    }
    apply();
    document.addEventListener("DOMContentLoaded", function() {
      setBodyClass(!!currentlyDark);
      markSwitcher();
      syncEditors();
      new MutationObserver(queueSyncEditors).observe(document.body, { childList: true, subtree: true });
    });
    window.addEventListener("load", function() {
      if (currentlyDark && window.AdminifyDarkMode) window.AdminifyDarkMode.enable(ENGINE_OPTIONS);
    });
    document.addEventListener("pxlbsadminify:restyle", function() {
      if (currentlyDark && window.AdminifyDarkMode) window.AdminifyDarkMode.enable(ENGINE_OPTIONS);
    });
    if (prefersDark && prefersDark.addEventListener) prefersDark.addEventListener("change", apply);
    if (cfg.schedule) window.setInterval(apply, 6e4);
    function switcher() {
      var wrapper = document.getElementById("pxlbsadminify-color-mode-wrapper");
      return wrapper ? { wrapper, icon: wrapper.querySelector(".pxlbsadminify-mode-icon"), dropdown: wrapper.querySelector(".pxlbsadminify-light-dark-dropdown") } : null;
    }
    function setOpen(open) {
      var parts = switcher();
      if (!parts || !parts.dropdown) return;
      parts.dropdown.classList.toggle("pxlbsadminify-is-open", open);
      if (parts.icon) parts.icon.setAttribute("aria-expanded", open ? "true" : "false");
    }
    function shownMode() {
      if (userMode) return userMode;
      if (cfg.schedule && currentlyDark !== null) return currentlyDark ? MODE.dark : MODE.light;
      return cfg.defaultMode;
    }
    function markSwitcher() {
      var parts = switcher();
      if (!parts) return;
      var shown = shownMode();
      if (parts.icon) parts.icon.className = "pxlbsadminify-mode-icon pxlbsadminify-color-mode-" + shown + "-active";
      MODES.forEach(function(mode) {
        var row = parts.dropdown && parts.dropdown.querySelector(".pxlbsadminify-mode-" + mode);
        if (row) row.classList.toggle("pxlbsadminify-is-active", mode === userMode);
      });
    }
    function save(mode, hold) {
      var body = new FormData();
      body.append("action", "pxlbsadminify_color_mode");
      body.append("security", cfg.nonce);
      body.append("mode", mode);
      body.append("hold", hold);
      return window.fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body });
    }
    function pick(mode) {
      userMode = MODES.indexOf(mode) !== -1 ? mode : "";
      userHold = userMode ? newHold() : "";
      markSwitcher();
      setOpen(false);
      apply();
      save(userMode, userHold);
      document.dispatchEvent(new CustomEvent("pxlbsadminify:color-mode", { detail: state() }));
    }
    function state() {
      var labels = cfg.labels || {};
      return {
        current: shownMode(),
        picked: userMode,
        modes: MODES.map(function(mode) {
          return { mode, label: labels[mode] || mode };
        })
      };
    }
    if (cfg.switcher) window.PXLBSAdminifyColorMode = { get: state, set: pick };
    document.addEventListener("click", function(event) {
      var parts = switcher();
      if (!parts || !event.target.closest) return;
      if (event.target.closest("#pxlbsadminify-color-mode-wrapper .pxlbsadminify-mode-icon")) {
        event.preventDefault();
        setOpen(!parts.dropdown.classList.contains("pxlbsadminify-is-open"));
        return;
      }
      var row = event.target.closest("#pxlbsadminify-color-mode-wrapper .pxlbsadminify-light-dark-dropdown > [data-mode]");
      if (row) {
        event.preventDefault();
        pick(row.getAttribute("data-mode"));
        return;
      }
      if (!parts.wrapper.contains(event.target)) setOpen(false);
    });
    document.addEventListener("keydown", function(event) {
      if (event.key === "Escape") return setOpen(false);
      if (event.key !== "Enter" && event.key !== " ") return;
      var target = event.target;
      if (!target.closest || !target.closest("#pxlbsadminify-color-mode-wrapper")) return;
      event.preventDefault();
      target.click();
    });
  })();
})();
