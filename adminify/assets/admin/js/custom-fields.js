"use strict";
(() => {
  // dev/admin/core/custom-fields/custom-fields.js
  (function($) {
    $(document).on("click", "[data-pxlbsadminify-image] [data-pick]", function() {
      var box = $(this).closest("[data-pxlbsadminify-image]");
      var frame = wp.media({ title: this.textContent, library: { type: "image" }, multiple: false });
      frame.on("select", function() {
        var image = frame.state().get("selection").first().toJSON();
        var url = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;
        box.find("input").val(image.id);
        box.find("img").attr("src", url).prop("hidden", false);
        box.find("[data-clear]").prop("hidden", false);
      });
      frame.open();
    });
    $(document).on("click", "[data-pxlbsadminify-image] [data-clear]", function() {
      var box = $(this).closest("[data-pxlbsadminify-image]");
      box.find("input").val("");
      box.find("img").attr("src", "").prop("hidden", true);
      $(this).prop("hidden", true);
    });
    $(function() {
      $(".pxlbsadminify-color").wpColorPicker();
    });
    function valueOf(name) {
      var $inputs = $('[name="' + name.replace(/"/g, '\\"') + '"]');
      if (!$inputs.length) return null;
      var $radio = $inputs.filter(":radio");
      if ($radio.length) return String($radio.filter(":checked").val() || "");
      var $check = $inputs.filter(":checkbox");
      if ($check.length) return $check.is(":checked") ? "1" : "";
      return String($inputs.last().val() || "");
    }
    function apply() {
      $("[data-show-if]").each(function() {
        var $field = $(this);
        var current = valueOf($field.data("show-if-name"));
        if (current === null) return;
        var wanted = String($field.data("show-if-to") || "");
        var test = String($field.data("show-if-is") || "is");
        var show = test === "filled" ? current !== "" : test === "empty" ? current === "" : test === "is_not" ? current !== wanted : current === wanted;
        $field.toggle(show);
      });
    }
    $(document).on("click", "[data-pxlbsadminify-repeater] [data-add]", function() {
      var box = $(this).closest("[data-pxlbsadminify-repeater]");
      var rows = box.find("[data-rows]").first();
      var next = box.data("next");
      if (typeof next !== "number") next = rows.find("[data-row]").length;
      box.data("next", next + 1);
      var html = box.find("[data-row-template]").first().html().split("__i__").join(String(next));
      rows.append(html);
    });
    $(document).on("click", "[data-pxlbsadminify-repeater] [data-remove]", function() {
      $(this).closest("[data-row]").remove();
    });
    $(function() {
      if (!$("[data-show-if]").length) return;
      apply();
      $(document).on("change keyup", ".pxlbsadminify-fields :input", apply);
    });
  })(jQuery);
})();
