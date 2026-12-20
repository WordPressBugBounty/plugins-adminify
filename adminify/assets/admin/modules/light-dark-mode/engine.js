"use strict";
(() => {
  var __defProp = Object.defineProperty;
  var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
  var __publicField = (obj, key, value) => __defNormalProp(obj, typeof key !== "symbol" ? key + "" : key, value);

  // dev/admin/modules/light-dark-mode/engine/src/default.js
  var DEFAULT_COLORS = {
    darkScheme: {
      // background: "#181a1b",
      // text: "#e8e6e3",
      background: "#131516",
      text: "#d8d4cf"
      // background: "black",
      // text: "white",
    },
    lightScheme: {
      // background: "#dcdad7",
      // text: "#181a1b",
      background: "#004daa",
      text: "#e8e6e3"
    }
  };
  var DEFAULT_THEME = {
    mode: 1,
    brightness: 100,
    contrast: 100,
    grayscale: 0,
    sepia: 0,
    imgGrayscale: false,
    // boolean true | flase
    imgGrayscalePercent: "100%",
    // (min:0% | max:100% )
    videoGrayscale: false,
    videoGrayscalePercent: "100%",
    useFont: false,
    // fontFamily: isMacOS ? "Helvetica Neue" : isWindows ? "Segoe UI" : "Open Sans",
    fontFamily: "Open Sans",
    textStroke: 0,
    engine: "",
    //ThemeEngine.dynamicTheme,
    stylesheet: "",
    darkSchemeBackgroundColor: DEFAULT_COLORS.darkScheme.background,
    darkSchemeTextColor: DEFAULT_COLORS.darkScheme.text,
    lightSchemeBackgroundColor: DEFAULT_COLORS.lightScheme.background,
    lightSchemeTextColor: DEFAULT_COLORS.lightScheme.text,
    // scrollbarColor: isMacOS ? "" : "auto",
    scrollbarColor: "auto",
    selectionColor: "auto",
    styleSystemControls: false,
    lightColorScheme: "Default",
    darkColorScheme: "Default",
    immediateModify: false
  };
  var DEFAULT_COLORSCHEME = {
    light: {
      Default: {
        backgroundColor: DEFAULT_COLORS.lightScheme.background,
        textColor: DEFAULT_COLORS.lightScheme.text
      }
    },
    dark: {
      Default: {
        backgroundColor: DEFAULT_COLORS.darkScheme.background,
        textColor: DEFAULT_COLORS.darkScheme.text
      }
    }
  };

  // dev/admin/modules/light-dark-mode/engine/src/utils/math.js
  function scale(x, inLow, inHigh, outLow, outHigh) {
    return (x - inLow) * (outHigh - outLow) / (inHigh - inLow) + outLow;
  }
  function clamp2(x, min, max) {
    return Math.min(max, Math.max(min, x));
  }
  function multiplyMatrices(m1, m2) {
    const result = [];
    for (let i = 0, len = m1.length; i < len; i++) {
      result[i] = [];
      for (let j = 0, len2 = m2[0].length; j < len2; j++) {
        let sum = 0;
        for (let k = 0, len3 = m1[0].length; k < len3; k++) {
          sum += m1[i][k] * m2[k][j];
        }
        result[i][j] = sum;
      }
    }
    return result;
  }

  // dev/admin/modules/light-dark-mode/engine/src/generators/utils/matrix.js
  function createFilterMatrix(config) {
    let m = Matrix.identity();
    if (config.sepia !== 0) {
      m = multiplyMatrices(m, Matrix.sepia(config.sepia / 100));
    }
    if (config.grayscale !== 0) {
      m = multiplyMatrices(m, Matrix.grayscale(config.grayscale / 100));
    }
    if (config.contrast !== 100) {
      m = multiplyMatrices(m, Matrix.contrast(config.contrast / 100));
    }
    if (config.brightness !== 100) {
      m = multiplyMatrices(m, Matrix.brightness(config.brightness / 100));
    }
    if (config.mode === 1) {
      m = multiplyMatrices(m, Matrix.invertNHue());
    }
    return m;
  }
  function applyColorMatrix([r, g, b], matrix) {
    const rgb = [[r / 255], [g / 255], [b / 255], [1], [1]];
    const result = multiplyMatrices(matrix, rgb);
    return [0, 1, 2].map((i) => clamp2(Math.round(result[i][0] * 255), 0, 255));
  }
  var Matrix = {
    identity() {
      return [
        [1, 0, 0, 0, 0],
        [0, 1, 0, 0, 0],
        [0, 0, 1, 0, 0],
        [0, 0, 0, 1, 0],
        [0, 0, 0, 0, 1]
      ];
    },
    invertNHue() {
      return [
        [0.333, -0.667, -0.667, 0, 1],
        [-0.667, 0.333, -0.667, 0, 1],
        [-0.667, -0.667, 0.333, 0, 1],
        [0, 0, 0, 1, 0],
        [0, 0, 0, 0, 1]
      ];
    },
    brightness(v) {
      return [
        [v, 0, 0, 0, 0],
        [0, v, 0, 0, 0],
        [0, 0, v, 0, 0],
        [0, 0, 0, 1, 0],
        [0, 0, 0, 0, 1]
      ];
    },
    contrast(v) {
      const t = (1 - v) / 2;
      return [
        [v, 0, 0, 0, t],
        [0, v, 0, 0, t],
        [0, 0, v, 0, t],
        [0, 0, 0, 1, 0],
        [0, 0, 0, 0, 1]
      ];
    },
    sepia(v) {
      return [
        [0.393 + 0.607 * (1 - v), 0.769 - 0.769 * (1 - v), 0.189 - 0.189 * (1 - v), 0, 0],
        [0.349 - 0.349 * (1 - v), 0.686 + 0.314 * (1 - v), 0.168 - 0.168 * (1 - v), 0, 0],
        [0.272 - 0.272 * (1 - v), 0.534 - 0.534 * (1 - v), 0.131 + 0.869 * (1 - v), 0, 0],
        [0, 0, 0, 1, 0],
        [0, 0, 0, 0, 1]
      ];
    },
    grayscale(v) {
      return [
        [0.2126 + 0.7874 * (1 - v), 0.7152 - 0.7152 * (1 - v), 0.0722 - 0.0722 * (1 - v), 0, 0],
        [0.2126 - 0.2126 * (1 - v), 0.7152 + 0.2848 * (1 - v), 0.0722 - 0.0722 * (1 - v), 0, 0],
        [0.2126 - 0.2126 * (1 - v), 0.7152 - 0.7152 * (1 - v), 0.0722 + 0.9278 * (1 - v), 0, 0],
        [0, 0, 0, 1, 0],
        [0, 0, 0, 0, 1]
      ];
    }
  };

  // dev/admin/modules/light-dark-mode/engine/src/utils/url.js
  var anchor;
  var parsedURLCache = /* @__PURE__ */ new Map();
  function fixBaseURL($url) {
    if (!anchor) {
      anchor = document.createElement("a");
    }
    anchor.href = $url;
    return anchor.href;
  }
  function parseURL($url, $base = null) {
    const key = `${$url}${$base ? `;${$base}` : ""}`;
    if (parsedURLCache.has(key)) {
      return parsedURLCache.get(key);
    }
    if ($base) {
      const parsedURL2 = new URL($url, fixBaseURL($base));
      parsedURLCache.set(key, parsedURL2);
      return parsedURL2;
    }
    const parsedURL = new URL(fixBaseURL($url));
    parsedURLCache.set($url, parsedURL);
    return parsedURL;
  }
  function getAbsoluteURL($base, $relative) {
    if ($relative.match(/^data\\?\:/)) {
      return $relative;
    }
    if (/^\/\//.test($relative)) {
      return `${location.protocol}${$relative}`;
    }
    const b = parseURL($base);
    const a = parseURL($relative, b.href);
    return a.href;
  }
  function isRelativeHrefOnAbsolutePath(href) {
    if (href.startsWith("data:")) {
      return true;
    }
    const url = parseURL(href);
    if (url.protocol !== location.protocol) {
      return false;
    }
    if (url.hostname !== location.hostname) {
      return false;
    }
    if (url.port !== location.port) {
      return false;
    }
    return url.pathname === location.pathname;
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/text.js
  function getMatches(regex, input, group = 0) {
    const matches = [];
    let m;
    while (m = regex.exec(input)) {
      matches.push(m[group]);
    }
    return matches;
  }
  function getParenthesesRange(input, searchStartIndex = 0) {
    const length = input.length;
    let depth = 0;
    let firstOpenIndex = -1;
    for (let i = searchStartIndex; i < length; i++) {
      if (depth === 0) {
        const openIndex = input.indexOf("(", i);
        if (openIndex < 0) {
          break;
        }
        firstOpenIndex = openIndex;
        depth++;
        i = openIndex;
      } else {
        const closingIndex = input.indexOf(")", i);
        if (closingIndex < 0) {
          break;
        }
        const openIndex = input.indexOf("(", i);
        if (openIndex < 0 || closingIndex < openIndex) {
          depth--;
          if (depth === 0) {
            return { start: firstOpenIndex, end: closingIndex + 1 };
          }
          i = closingIndex;
        } else {
          depth++;
          i = openIndex;
        }
      }
    }
    return null;
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/platform.js
  var isShadowDomSupported = typeof ShadowRoot === "function";
  var isFirefox = navigator.userAgent.indexOf("Firefox") != -1;
  var isSafari = navigator.userAgent.indexOf("Safari") != -1;
  var isCSSColorSchemePropSupported = (() => {
    try {
      if (typeof document === "undefined") {
        return false;
      }
      const el = document.createElement("div");
      if (!el || typeof el.style !== "object") {
        return false;
      }
      if (typeof el.style.colorScheme === "string") {
        return true;
      }
      el.setAttribute("style", "color-scheme: dark");
      return el.style.colorScheme === "dark";
    } catch (e) {
      return false;
    }
  })();
  var chromiumVersion = (() => {
    const m = navigator.userAgent.match(/chrom(?:e|ium)(?:\/| )([^ ]+)/);
    if (m && m[1]) {
      return m[1];
    }
    return "";
  })();
  var firefoxVersion = (() => {
    const m = navigator.userAgent.match(/(?:firefox|librewolf)(?:\/| )([^ ]+)/);
    if (m && m[1]) {
      return m[1];
    }
    return "";
  })();

  // dev/admin/modules/light-dark-mode/engine/src/generators/css-filter.js
  var FilterMode;
  (function(FilterMode2) {
    FilterMode2[FilterMode2["light"] = 0] = "light";
    FilterMode2[FilterMode2["dark"] = 1] = "dark";
  })(FilterMode || (FilterMode = {}));
  function getCSSFilterValue(config) {
    const filters = [];
    if (config.mode === FilterMode.dark) {
      filters.push("invert(100%) hue-rotate(180deg)");
    }
    if (config.brightness !== 100) {
      filters.push(`brightness(${config.brightness}%)`);
    }
    if (config.contrast !== 100) {
      filters.push(`contrast(${config.contrast}%)`);
    }
    if (config.grayscale !== 0) {
      filters.push(`grayscale(${config.grayscale}%)`);
    }
    if (config.sepia !== 0) {
      filters.push(`sepia(${config.sepia}%)`);
    }
    if (filters.length === 0) {
      return null;
    }
    return filters.join(" ");
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/math-eval.js
  function evalMath(expression) {
    const rpnStack = [];
    const workingStack = [];
    let lastToken;
    for (let i = 0, len = expression.length; i < len; i++) {
      const token = expression[i];
      if (!token || token === " ") {
        continue;
      }
      if (operators.has(token)) {
        const op = operators.get(token);
        while (workingStack.length) {
          const currentOp = operators.get(workingStack[0]);
          if (!currentOp) {
            break;
          }
          if (op.lessOrEqualThan(currentOp)) {
            rpnStack.push(workingStack.shift());
          } else {
            break;
          }
        }
        workingStack.unshift(token);
      } else if (!lastToken || operators.has(lastToken)) {
        rpnStack.push(token);
      } else {
        rpnStack[rpnStack.length - 1] += token;
      }
      lastToken = token;
    }
    rpnStack.push(...workingStack);
    const stack = [];
    for (let i = 0, len = rpnStack.length; i < len; i++) {
      const op = operators.get(rpnStack[i]);
      if (op) {
        const args = stack.splice(0, 2);
        stack.push(op.exec(args[1], args[0]));
      } else {
        stack.unshift(parseFloat(rpnStack[i]));
      }
    }
    return stack[0];
  }
  var Operator = class {
    constructor(precedence, method) {
      this.precendce = precedence;
      this.execMethod = method;
    }
    exec(left, right) {
      return this.execMethod(left, right);
    }
    lessOrEqualThan(op) {
      return this.precendce <= op.precendce;
    }
  };
  var operators = /* @__PURE__ */ new Map([
    ["+", new Operator(1, (left, right) => left + right)],
    ["-", new Operator(1, (left, right) => left - right)],
    ["*", new Operator(2, (left, right) => left * right)],
    ["/", new Operator(2, (left, right) => left / right)]
  ]);

  // dev/admin/modules/light-dark-mode/engine/src/utils/color.js
  var hslaParseCache = /* @__PURE__ */ new Map();
  var rgbaParseCache = /* @__PURE__ */ new Map();
  function parseColorWithCache($color) {
    $color = $color.trim();
    if (rgbaParseCache.has($color)) {
      return rgbaParseCache.get($color);
    }
    if ($color.includes("calc(")) {
      $color = lowerCalcExpression($color);
    }
    const color = parse($color);
    color && rgbaParseCache.set($color, color);
    return color;
  }
  function parseToHSLWithCache(color) {
    if (hslaParseCache.has(color)) {
      return hslaParseCache.get(color);
    }
    const rgb = parseColorWithCache(color);
    if (!rgb) {
      return null;
    }
    const hsl = rgbToHSL2(rgb);
    hslaParseCache.set(color, hsl);
    return hsl;
  }
  function clearColorCache() {
    hslaParseCache.clear();
    rgbaParseCache.clear();
  }
  function hslToRGB({ h, s, l, a = 1 }) {
    if (s === 0) {
      const [r2, b2, g2] = [l, l, l].map((x2) => Math.round(x2 * 255));
      return { r: r2, g: g2, b: b2, a };
    }
    const c = (1 - Math.abs(2 * l - 1)) * s;
    const x = c * (1 - Math.abs(h / 60 % 2 - 1));
    const m = l - c / 2;
    const [r, g, b] = (h < 60 ? [c, x, 0] : h < 120 ? [x, c, 0] : h < 180 ? [0, c, x] : h < 240 ? [0, x, c] : h < 300 ? [x, 0, c] : [c, 0, x]).map((n) => Math.round((n + m) * 255));
    return { r, g, b, a };
  }
  function rgbToHSL2({ r: r255, g: g255, b: b255, a = 1 }) {
    const r = r255 / 255;
    const g = g255 / 255;
    const b = b255 / 255;
    const max = Math.max(r, g, b);
    const min = Math.min(r, g, b);
    const c = max - min;
    const l = (max + min) / 2;
    if (c === 0) {
      return { h: 0, s: 0, l, a };
    }
    let h = (max === r ? (g - b) / c % 6 : max === g ? (b - r) / c + 2 : (r - g) / c + 4) * 60;
    if (h < 0) {
      h += 360;
    }
    const s = c / (1 - Math.abs(2 * l - 1));
    return { h, s, l, a };
  }
  function toFixed(n, digits = 0) {
    const fixed = n.toFixed(digits);
    if (digits === 0) {
      return fixed;
    }
    const dot = fixed.indexOf(".");
    if (dot >= 0) {
      const zerosMatch = fixed.match(/0+$/);
      if (zerosMatch) {
        if (zerosMatch.index === dot + 1) {
          return fixed.substring(0, dot);
        }
        return fixed.substring(0, zerosMatch.index);
      }
    }
    return fixed;
  }
  function rgbToString(rgb) {
    const { r, g, b, a } = rgb;
    if (a != null && a < 1) {
      return `rgba(${toFixed(r)}, ${toFixed(g)}, ${toFixed(b)}, ${toFixed(a, 2)})`;
    }
    return `rgb(${toFixed(r)}, ${toFixed(g)}, ${toFixed(b)})`;
  }
  function rgbToHexString({ r, g, b, a }) {
    return `#${(a != null && a < 1 ? [r, g, b, Math.round(a * 255)] : [r, g, b]).map((x) => {
      return `${x < 16 ? "0" : ""}${x.toString(16)}`;
    }).join("")}`;
  }
  var rgbMatch = /^rgba?\([^\(\)]+\)$/;
  var hslMatch = /^hsla?\([^\(\)]+\)$/;
  var hexMatch = /^#[0-9a-f]+$/i;
  function parse($color) {
    const c = $color.trim().toLowerCase();
    if (c.match(rgbMatch)) {
      return parseRGB(c);
    }
    if (c.match(hslMatch)) {
      return parseHSL(c);
    }
    if (c.match(hexMatch)) {
      return parseHex(c);
    }
    if (knownColors.has(c)) {
      return getColorByName(c);
    }
    if (systemColors.has(c)) {
      return getSystemColor(c);
    }
    if ($color === "transparent") {
      return { r: 0, g: 0, b: 0, a: 0 };
    }
    return null;
  }
  function getNumbers($color) {
    const numbers = [];
    let prevPos = 0;
    let isMining = false;
    const startIndex = $color.indexOf("(");
    $color = $color.substring(startIndex + 1, $color.length - 1);
    for (let i = 0; i < $color.length; i++) {
      const c = $color[i];
      if (c >= "0" && c <= "9" || c === "." || c === "+" || c === "-") {
        isMining = true;
      } else if (isMining && (c === " " || c === "," || c === "/")) {
        numbers.push($color.substring(prevPos, i));
        isMining = false;
        prevPos = i + 1;
      } else if (!isMining) {
        prevPos = i + 1;
      }
    }
    if (isMining) {
      numbers.push($color.substring(prevPos, $color.length));
    }
    return numbers;
  }
  function getNumbersFromString(str, range, units) {
    const raw = getNumbers(str);
    const unitsList = Object.entries(units);
    const numbers = raw.map((r) => r.trim()).map((r, i) => {
      let n;
      const unit = unitsList.find(([u]) => r.endsWith(u));
      if (unit) {
        n = parseFloat(r.substring(0, r.length - unit[0].length)) / unit[1] * range[i];
      } else {
        n = parseFloat(r);
      }
      if (range[i] > 1) {
        return Math.round(n);
      }
      return n;
    });
    return numbers;
  }
  var rgbRange = [255, 255, 255, 1];
  var rgbUnits = { "%": 100 };
  function parseRGB($rgb) {
    const [r, g, b, a = 1] = getNumbersFromString($rgb, rgbRange, rgbUnits);
    return { r, g, b, a };
  }
  var hslRange = [360, 1, 1, 1];
  var hslUnits = { "%": 100, deg: 360, rad: 2 * Math.PI, turn: 1 };
  function parseHSL($hsl) {
    const [h, s, l, a = 1] = getNumbersFromString($hsl, hslRange, hslUnits);
    return hslToRGB({ h, s, l, a });
  }
  function parseHex($hex) {
    const h = $hex.substring(1);
    switch (h.length) {
      case 3:
      case 4: {
        const [r, g, b] = [0, 1, 2].map((i) => parseInt(`${h[i]}${h[i]}`, 16));
        const a = h.length === 3 ? 1 : parseInt(`${h[3]}${h[3]}`, 16) / 255;
        return { r, g, b, a };
      }
      case 6:
      case 8: {
        const [r, g, b] = [0, 2, 4].map((i) => parseInt(h.substring(i, i + 2), 16));
        const a = h.length === 6 ? 1 : parseInt(h.substring(6, 8), 16) / 255;
        return { r, g, b, a };
      }
    }
    return null;
  }
  function getColorByName($color) {
    const n = knownColors.get($color);
    return {
      r: n >> 16 & 255,
      g: n >> 8 & 255,
      b: n >> 0 & 255,
      a: 1
    };
  }
  function getSystemColor($color) {
    const n = systemColors.get($color);
    return {
      r: n >> 16 & 255,
      g: n >> 8 & 255,
      b: n >> 0 & 255,
      a: 1
    };
  }
  function lowerCalcExpression(color) {
    let searchIndex = 0;
    const replaceBetweenIndices = (start, end, replacement) => {
      color = color.substring(0, start) + replacement + color.substring(end);
    };
    while ((searchIndex = color.indexOf("calc(")) !== -1) {
      const range = getParenthesesRange(color, searchIndex);
      if (!range) {
        break;
      }
      let slice = color.slice(range.start + 1, range.end - 1);
      const includesPercentage = slice.includes("%");
      slice = slice.split("%").join("");
      const output = Math.round(evalMath(slice));
      replaceBetweenIndices(range.start - 4, range.end, output + (includesPercentage ? "%" : ""));
    }
    return color;
  }
  var knownColors = new Map(
    Object.entries({
      aliceblue: 15792383,
      antiquewhite: 16444375,
      aqua: 65535,
      aquamarine: 8388564,
      azure: 15794175,
      beige: 16119260,
      bisque: 16770244,
      black: 0,
      blanchedalmond: 16772045,
      blue: 255,
      blueviolet: 9055202,
      brown: 10824234,
      burlywood: 14596231,
      cadetblue: 6266528,
      chartreuse: 8388352,
      chocolate: 13789470,
      coral: 16744272,
      cornflowerblue: 6591981,
      cornsilk: 16775388,
      crimson: 14423100,
      cyan: 65535,
      darkblue: 139,
      darkcyan: 35723,
      darkgoldenrod: 12092939,
      darkgray: 11119017,
      darkgrey: 11119017,
      darkgreen: 25600,
      darkkhaki: 12433259,
      darkmagenta: 9109643,
      darkolivegreen: 5597999,
      darkorange: 16747520,
      darkorchid: 10040012,
      darkred: 9109504,
      darksalmon: 15308410,
      darkseagreen: 9419919,
      darkslateblue: 4734347,
      darkslategray: 3100495,
      darkslategrey: 3100495,
      darkturquoise: 52945,
      darkviolet: 9699539,
      deeppink: 16716947,
      deepskyblue: 49151,
      dimgray: 6908265,
      dimgrey: 6908265,
      dodgerblue: 2003199,
      firebrick: 11674146,
      floralwhite: 16775920,
      forestgreen: 2263842,
      fuchsia: 16711935,
      gainsboro: 14474460,
      ghostwhite: 16316671,
      gold: 16766720,
      goldenrod: 14329120,
      gray: 8421504,
      grey: 8421504,
      green: 32768,
      greenyellow: 11403055,
      honeydew: 15794160,
      hotpink: 16738740,
      indianred: 13458524,
      indigo: 4915330,
      ivory: 16777200,
      khaki: 15787660,
      lavender: 15132410,
      lavenderblush: 16773365,
      lawngreen: 8190976,
      lemonchiffon: 16775885,
      lightblue: 11393254,
      lightcoral: 15761536,
      lightcyan: 14745599,
      lightgoldenrodyellow: 16448210,
      lightgray: 13882323,
      lightgrey: 13882323,
      lightgreen: 9498256,
      lightpink: 16758465,
      lightsalmon: 16752762,
      lightseagreen: 2142890,
      lightskyblue: 8900346,
      lightslategray: 7833753,
      lightslategrey: 7833753,
      lightsteelblue: 11584734,
      lightyellow: 16777184,
      lime: 65280,
      limegreen: 3329330,
      linen: 16445670,
      magenta: 16711935,
      maroon: 8388608,
      mediumaquamarine: 6737322,
      mediumblue: 205,
      mediumorchid: 12211667,
      mediumpurple: 9662683,
      mediumseagreen: 3978097,
      mediumslateblue: 8087790,
      mediumspringgreen: 64154,
      mediumturquoise: 4772300,
      mediumvioletred: 13047173,
      midnightblue: 1644912,
      mintcream: 16121850,
      mistyrose: 16770273,
      moccasin: 16770229,
      navajowhite: 16768685,
      navy: 128,
      oldlace: 16643558,
      olive: 8421376,
      olivedrab: 7048739,
      orange: 16753920,
      orangered: 16729344,
      orchid: 14315734,
      palegoldenrod: 15657130,
      palegreen: 10025880,
      paleturquoise: 11529966,
      palevioletred: 14381203,
      papayawhip: 16773077,
      peachpuff: 16767673,
      peru: 13468991,
      pink: 16761035,
      plum: 14524637,
      powderblue: 11591910,
      purple: 8388736,
      rebeccapurple: 6697881,
      red: 16711680,
      rosybrown: 12357519,
      royalblue: 4286945,
      saddlebrown: 9127187,
      salmon: 16416882,
      sandybrown: 16032864,
      seagreen: 3050327,
      seashell: 16774638,
      sienna: 10506797,
      silver: 12632256,
      skyblue: 8900331,
      slateblue: 6970061,
      slategray: 7372944,
      slategrey: 7372944,
      snow: 16775930,
      springgreen: 65407,
      steelblue: 4620980,
      tan: 13808780,
      teal: 32896,
      thistle: 14204888,
      tomato: 16737095,
      turquoise: 4251856,
      violet: 15631086,
      wheat: 16113331,
      white: 16777215,
      whitesmoke: 16119285,
      yellow: 16776960,
      yellowgreen: 10145074
    })
  );
  var systemColors = new Map(
    Object.entries({
      ActiveBorder: 3906044,
      ActiveCaption: 0,
      AppWorkspace: 11184810,
      Background: 6513614,
      ButtonFace: 16777215,
      ButtonHighlight: 15329769,
      ButtonShadow: 10461343,
      ButtonText: 0,
      CaptionText: 0,
      GrayText: 8355711,
      Highlight: 11720703,
      HighlightText: 0,
      InactiveBorder: 16777215,
      InactiveCaption: 16777215,
      InactiveCaptionText: 0,
      InfoBackground: 16514245,
      InfoText: 0,
      Menu: 16185078,
      MenuText: 16777215,
      Scrollbar: 11184810,
      ThreeDDarkShadow: 0,
      ThreeDFace: 12632256,
      ThreeDHighlight: 16777215,
      ThreeDLightShadow: 16777215,
      ThreeDShadow: 0,
      Window: 15527148,
      WindowFrame: 11184810,
      WindowText: 0,
      "-webkit-focus-ring-color": 15046400
    }).map(([key, value]) => [key.toLowerCase(), value])
  );
  function getSRGBLightness(r, g, b) {
    return (0.2126 * r + 0.7152 * g + 0.0722 * b) / 255;
  }

  // dev/admin/modules/light-dark-mode/engine/src/generators/modify-colors.js
  function getBgPole(theme) {
    const isDarkScheme = theme.mode === 1;
    const prop = isDarkScheme ? "darkSchemeBackgroundColor" : "lightSchemeBackgroundColor";
    return theme[prop];
  }
  function getFgPole(theme) {
    const isDarkScheme = theme.mode === 1;
    const prop = isDarkScheme ? "darkSchemeTextColor" : "lightSchemeTextColor";
    return theme[prop];
  }
  var colorModificationCache = /* @__PURE__ */ new Map();
  function clearColorModificationCache() {
    colorModificationCache.clear();
  }
  var rgbCacheKeys = ["r", "g", "b", "a"];
  var themeCacheKeys = [
    "mode",
    "brightness",
    "contrast",
    "grayscale",
    "sepia",
    "darkSchemeBackgroundColor",
    "darkSchemeTextColor",
    "lightSchemeBackgroundColor",
    "lightSchemeTextColor"
  ];
  function getCacheId(rgb, theme) {
    let resultId = "";
    rgbCacheKeys.forEach((key) => {
      resultId += `${rgb[key]};`;
    });
    themeCacheKeys.forEach((key) => {
      resultId += `${theme[key]};`;
    });
    return resultId;
  }
  function modifyColorWithCache(rgb, theme, modifyHSL, poleColor, anotherPoleColor) {
    let fnCache;
    if (colorModificationCache.has(modifyHSL)) {
      fnCache = colorModificationCache.get(modifyHSL);
    } else {
      fnCache = /* @__PURE__ */ new Map();
      colorModificationCache.set(modifyHSL, fnCache);
    }
    const id = getCacheId(rgb, theme);
    if (fnCache.has(id)) {
      return fnCache.get(id);
    }
    const hsl = rgbToHSL2(rgb);
    const pole = poleColor == null ? null : parseToHSLWithCache(poleColor);
    const anotherPole = anotherPoleColor == null ? null : parseToHSLWithCache(anotherPoleColor);
    const modified = modifyHSL(hsl, pole, anotherPole);
    const { r, g, b, a } = hslToRGB(modified);
    const matrix = createFilterMatrix(theme);
    const [rf, gf, bf] = applyColorMatrix([r, g, b], matrix);
    const color = a === 1 ? rgbToHexString({ r: rf, g: gf, b: bf }) : rgbToString({ r: rf, g: gf, b: bf, a });
    fnCache.set(id, color);
    return color;
  }
  function noopHSL(hsl) {
    return hsl;
  }
  function modifyColor(rgb, theme) {
    return modifyColorWithCache(rgb, theme, noopHSL);
  }
  function modifyLightSchemeColor(rgb, theme) {
    const poleBg = getBgPole(theme);
    const poleFg = getFgPole(theme);
    return modifyColorWithCache(rgb, theme, modifyLightModeHSL, poleFg, poleBg);
  }
  function modifyLightModeHSL({ h, s, l, a }, poleFg, poleBg) {
    const isDark = l < 0.5;
    let isNeutral;
    if (isDark) {
      isNeutral = l < 0.2 || s < 0.12;
    } else {
      const isBlue = h > 200 && h < 280;
      isNeutral = s < 0.24 || l > 0.8 && isBlue;
    }
    let hx = h;
    let sx = l;
    if (isNeutral) {
      if (isDark) {
        hx = poleFg.h;
        sx = poleFg.s;
      } else {
        hx = poleBg.h;
        sx = poleBg.s;
      }
    }
    const lx = scale(l, 0, 1, poleFg.l, poleBg.l);
    return { h: hx, s: sx, l: lx, a };
  }
  var MAX_BG_LIGHTNESS = 0.4;
  function modifyBgHSL({ h, s, l, a }, pole) {
    const isDark = l < 0.5;
    const isBlue = h > 200 && h < 280;
    const isNeutral = s < 0.12 || l > 0.8 && isBlue;
    if (isDark) {
      const lx2 = scale(l, 0, 0.5, 0, MAX_BG_LIGHTNESS);
      if (isNeutral) {
        const hx2 = pole.h;
        const sx = pole.s;
        return { h: hx2, s: sx, l: lx2, a };
      }
      return { h, s, l: lx2, a };
    }
    let lx = scale(l, 0.5, 1, MAX_BG_LIGHTNESS, pole.l);
    if (isNeutral) {
      const hx2 = pole.h;
      const sx = pole.s;
      return { h: hx2, s: sx, l: lx, a };
    }
    let hx = h;
    const isYellow = h > 60 && h < 180;
    if (isYellow) {
      const isCloserToGreen = h > 120;
      if (isCloserToGreen) {
        hx = scale(h, 120, 180, 135, 180);
      } else {
        hx = scale(h, 60, 120, 60, 105);
      }
    }
    if (hx > 40 && hx < 80) {
      lx *= 0.75;
    }
    return { h: hx, s, l: lx, a };
  }
  function modifyBackgroundColor(rgb, theme) {
    if (theme.mode === 0) {
      return modifyLightSchemeColor(rgb, theme);
    }
    const pole = getBgPole(theme);
    return modifyColorWithCache(rgb, { ...theme, mode: 0 }, modifyBgHSL, pole);
  }
  var MIN_FG_LIGHTNESS = 0.55;
  function modifyBlueFgHue(hue) {
    return scale(hue, 205, 245, 205, 220);
  }
  function modifyFgHSL({ h, s, l, a }, pole) {
    const isLight = l > 0.5;
    const isNeutral = l < 0.2 || s < 0.24;
    const isBlue = !isNeutral && h > 205 && h < 245;
    if (isLight) {
      const lx2 = scale(l, 0.5, 1, MIN_FG_LIGHTNESS, pole.l);
      if (isNeutral) {
        const hx3 = pole.h;
        const sx = pole.s;
        return { h: hx3, s: sx, l: lx2, a };
      }
      let hx2 = h;
      if (isBlue) {
        hx2 = modifyBlueFgHue(h);
      }
      return { h: hx2, s, l: lx2, a };
    }
    if (isNeutral) {
      const hx2 = pole.h;
      const sx = pole.s;
      const lx2 = scale(l, 0, 0.5, pole.l, MIN_FG_LIGHTNESS);
      return { h: hx2, s: sx, l: lx2, a };
    }
    let hx = h;
    let lx;
    if (isBlue) {
      hx = modifyBlueFgHue(h);
      lx = scale(l, 0, 0.5, pole.l, Math.min(1, MIN_FG_LIGHTNESS + 0.05));
    } else {
      lx = scale(l, 0, 0.5, pole.l, MIN_FG_LIGHTNESS);
    }
    return { h: hx, s, l: lx, a };
  }
  function modifyForegroundColor(rgb, theme) {
    if (theme.mode === 0) {
      return modifyLightSchemeColor(rgb, theme);
    }
    const pole = getFgPole(theme);
    return modifyColorWithCache(rgb, { ...theme, mode: 0 }, modifyFgHSL, pole);
  }
  function modifyBorderHSL({ h, s, l, a }, poleFg, poleBg) {
    const isDark = l < 0.5;
    const isNeutral = l < 0.2 || s < 0.24;
    let hx = h;
    let sx = s;
    if (isNeutral) {
      if (isDark) {
        hx = poleFg.h;
        sx = poleFg.s;
      } else {
        hx = poleBg.h;
        sx = poleBg.s;
      }
    }
    const lx = scale(l, 0, 1, 0.5, 0.2);
    return { h: hx, s: sx, l: lx, a };
  }
  function modifyBorderColor(rgb, theme) {
    if (theme.mode === 0) {
      return modifyLightSchemeColor(rgb, theme);
    }
    const poleFg = getFgPole(theme);
    const poleBg = getBgPole(theme);
    return modifyColorWithCache(rgb, { ...theme, mode: 0 }, modifyBorderHSL, poleFg, poleBg);
  }
  function modifyShadowColor(rgb, filter2) {
    return modifyBackgroundColor(rgb, filter2);
  }
  function modifyGradientColor(rgb, filter2) {
    return modifyBackgroundColor(rgb, filter2);
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/array.js
  function isArrayLike(items) {
    return items.length != null;
  }
  function forEach(items, iterator) {
    if (isArrayLike(items)) {
      for (let i = 0, len = items.length; i < len; i++) {
        iterator(items[i]);
      }
    } else {
      for (const item of items) {
        iterator(item);
      }
    }
  }
  function push(array, addition) {
    forEach(addition, (a) => array.push(a));
  }
  function toArray(items) {
    const results = [];
    for (let i = 0, len = items.length; i < len; i++) {
      results.push(items[i]);
    }
    return results;
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/throttle.js
  function throttle(callback) {
    let pending = false;
    let frameId = null;
    let lastArgs;
    const throttled = (...args) => {
      lastArgs = args;
      if (frameId) {
        pending = true;
      } else {
        callback(...lastArgs);
        frameId = requestAnimationFrame(() => {
          frameId = null;
          if (pending) {
            callback(...lastArgs);
            pending = false;
          }
        });
      }
    };
    const cancel = () => {
      cancelAnimationFrame(frameId);
      pending = false;
      frameId = null;
    };
    return Object.assign(throttled, { cancel });
  }
  function createAsyncTasksQueue() {
    const tasks = [];
    let frameId = null;
    function runTasks() {
      let task;
      while (task = tasks.shift()) {
        task();
      }
      frameId = null;
    }
    function add(task) {
      tasks.push(task);
      if (!frameId) {
        frameId = requestAnimationFrame(runTasks);
      }
    }
    function cancel() {
      tasks.splice(0);
      cancelAnimationFrame(frameId);
      frameId = null;
    }
    return { add, cancel };
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/visibility.js
  var documentVisibilityListener = null;
  var documentIsVisible_ = !document.hidden;
  var listenerOptions = {
    capture: true,
    passive: true
  };
  function watchForDocumentVisibility() {
    document.addEventListener("visibilitychange", documentVisibilityListener, listenerOptions);
    window.addEventListener("pageshow", documentVisibilityListener, listenerOptions);
    window.addEventListener("focus", documentVisibilityListener, listenerOptions);
  }
  function stopWatchingForDocumentVisibility() {
    document.removeEventListener("visibilitychange", documentVisibilityListener, listenerOptions);
    window.removeEventListener("pageshow", documentVisibilityListener, listenerOptions);
    window.removeEventListener("focus", documentVisibilityListener, listenerOptions);
  }
  function setDocumentVisibilityListener(callback) {
    const alreadyWatching = Boolean(documentVisibilityListener);
    documentVisibilityListener = () => {
      if (!document.hidden) {
        removeDocumentVisibilityListener();
        callback();
        documentIsVisible_ = true;
      }
    };
    if (!alreadyWatching) {
      watchForDocumentVisibility();
    }
  }
  function removeDocumentVisibilityListener() {
    stopWatchingForDocumentVisibility();
    documentVisibilityListener = null;
  }
  function documentIsVisible() {
    return documentIsVisible_;
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/time.js
  function getDuration(time) {
    let duration = 0;
    if (time.seconds) {
      duration += time.seconds * 1e3;
    }
    if (time.minutes) {
      duration += time.minutes * 60 * 1e3;
    }
    if (time.hours) {
      duration += time.hours * 60 * 60 * 1e3;
    }
    if (time.days) {
      duration += time.days * 24 * 60 * 60 * 1e3;
    }
    return duration;
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/utils/dom.js
  function watchForNodePosition(node, mode, onRestore = Function.prototype) {
    const MAX_ATTEMPTS_COUNT = 10;
    const RETRY_TIMEOUT = getDuration({ seconds: 2 });
    const ATTEMPTS_INTERVAL = getDuration({ seconds: 10 });
    const prevSibling = node.previousSibling;
    let parent = node.parentNode;
    if (!parent) {
      throw new Error("Unable to watch for node position: parent element not found");
    }
    if (mode === "prev-sibling" && !prevSibling) {
      throw new Error("Unable to watch for node position: there is no previous sibling");
    }
    let attempts = 0;
    let start = null;
    let timeoutId = null;
    const restore = throttle(() => {
      if (timeoutId) {
        return;
      }
      attempts++;
      const now = Date.now();
      if (start == null) {
        start = now;
      } else if (attempts >= MAX_ATTEMPTS_COUNT) {
        if (now - start < ATTEMPTS_INTERVAL) {
          timeoutId = setTimeout(() => {
            start = null;
            attempts = 0;
            timeoutId = null;
            restore();
          }, RETRY_TIMEOUT);
          return;
        }
        start = now;
        attempts = 1;
      }
      if (mode === "head") {
        if (prevSibling && prevSibling.parentNode !== parent) {
          stop();
          return;
        }
      }
      if (mode === "prev-sibling") {
        if (prevSibling.parentNode == null) {
          stop();
          return;
        }
        if (prevSibling.parentNode !== parent) {
          updateParent(prevSibling.parentNode);
        }
      }
      if (mode === "head" && !parent.isConnected) {
        parent = document.head;
      }
      parent.insertBefore(
        node,
        prevSibling && prevSibling.isConnected ? prevSibling.nextSibling : parent.firstChild
      );
      observer.takeRecords();
      onRestore && onRestore();
    });
    const observer = new MutationObserver(() => {
      if (mode === "head" && (node.parentNode !== parent || !node.parentNode.isConnected) || mode === "prev-sibling" && node.previousSibling !== prevSibling) {
        restore();
      }
    });
    const run2 = () => {
      observer.observe(parent, { childList: true });
    };
    const stop = () => {
      clearTimeout(timeoutId);
      observer.disconnect();
      restore.cancel();
    };
    const skip = () => {
      observer.takeRecords();
    };
    const updateParent = (parentNode) => {
      parent = parentNode;
      stop();
      run2();
    };
    run2();
    return { run: run2, stop, skip };
  }
  function iterateShadowHosts(root, iterator) {
    if (root == null) {
      return;
    }
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT, {
      acceptNode(node) {
        return node.shadowRoot == null ? NodeFilter.FILTER_SKIP : NodeFilter.FILTER_ACCEPT;
      }
    });
    for (let node = root.shadowRoot ? walker.currentNode : walker.nextNode(); node != null; node = walker.nextNode()) {
      if (node.classList.contains("surfingkeys_hints_host")) {
        continue;
      }
      iterator(node);
      iterateShadowHosts(node.shadowRoot, iterator);
    }
  }
  var readyStateCompleteListeners = /* @__PURE__ */ new Set();
  function isReadyStateComplete() {
    return document.readyState === "complete";
  }
  function addReadyStateCompleteListener2(listener) {
    isReadyStateComplete() ? listener() : readyStateCompleteListeners.add(listener);
  }
  var isDOMReady = () => {
    return document.readyState === "complete" || document.readyState === "interactive";
  };
  var readyStateListeners = /* @__PURE__ */ new Set();
  function removeNode(node) {
    node && node.parentNode && node.parentNode.removeChild(node);
  }
  function removeDOMReadyListener(listener) {
    readyStateListeners.delete(listener);
  }
  function cleanReadyStateCompleteListeners() {
    readyStateCompleteListeners.clear();
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/css-rules.js
  function isLayerRule(rule) {
    return typeof CSSLayerBlockRule !== "undefined" && rule instanceof CSSLayerBlockRule;
  }
  function iterateCSSRules(rules, iterate, onMediaRuleError) {
    forEach(rules, (rule) => {
      if (rule.selectorText) {
        iterate(rule);
      } else if (rule.href) {
        try {
          iterateCSSRules(rule.styleSheet.cssRules, iterate, onMediaRuleError);
        } catch (err) {
          onMediaRuleError && onMediaRuleError();
        }
      } else if (rule.media) {
        const media = Array.from(rule.media);
        const isScreenOrAllOrQuery = media.some(
          (m) => m.startsWith("screen") || m.startsWith("all") || m.startsWith("(")
        );
        const isPrintOrSpeech = media.some(
          (m) => m.startsWith("print") || m.startsWith("speech")
        );
        if (isScreenOrAllOrQuery || !isPrintOrSpeech) {
          iterateCSSRules(rule.cssRules, iterate, onMediaRuleError);
        }
      } else if (rule.conditionText) {
        if (CSS.supports(rule.conditionText)) {
          iterateCSSRules(rule.cssRules, iterate, onMediaRuleError);
        }
      } else if (isLayerRule(rule)) {
        iterateCSSRules(rule.cssRules, iterate, onMediaRuleError);
      } else {
      }
    });
  }
  var shorthandVarDependantProperties = [
    "background",
    "border",
    "border-color",
    "border-bottom",
    "border-left",
    "border-right",
    "border-top",
    "outline",
    "outline-color"
  ];
  var shorthandVarDepPropRegexps = isSafari ? shorthandVarDependantProperties.map((prop) => {
    const regexp = new RegExp(`${prop}:\\s*(.*?)\\s*(?:!important)?\\s*;`);
    return [prop, regexp];
  }) : null;
  function iterateCSSDeclarations(style, iterate) {
    forEach(style, (property) => {
      const value = style.getPropertyValue(property).trim();
      if (!value) {
        return;
      }
      iterate(property, value);
    });
    const cssText = style.cssText;
    if (cssText.includes("var(")) {
      if (isSafari) {
        shorthandVarDepPropRegexps.forEach(([prop, regexp]) => {
          const match = cssText.match(regexp);
          if (match && match[1]) {
            const val = match[1].trim();
            iterate(prop, val);
          }
        });
      } else {
        shorthandVarDependantProperties.forEach((prop) => {
          const val = style.getPropertyValue(prop);
          if (val && val.includes("var(")) {
            iterate(prop, val);
          }
        });
      }
    }
  }
  var cssURLRegex = /url\((('.*?')|(".*?")|([^\)]*?))\)/g;
  var cssImportRegex = /@import\s*(url\()?(('.+?')|(".+?")|([^\)]*?))\)? ?(screen)?;?/gi;
  function getCSSURLValue(cssURL) {
    return cssURL.trim().replace(/[\n\r\\]+/g, "").replace(/^url\((.*)\)$/, "$1").trim().replace(/^"(.*)"$/, "$1").replace(/^'(.*)'$/, "$1").replace(/(?:\\(.))/g, "$1");
  }
  function getCSSBaseBath2(url) {
    const cssURL = parseURL(url);
    return `${cssURL.origin}${cssURL.pathname.replace(/\?.*$/, "").replace(/(\/)([^\/]+)$/i, "$1")}`;
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/parsing.js
  var gradientLength = "gradient".length;
  var conicGradient = "conic-";
  var conicGradientLength = conicGradient.length;
  var radialGradient = "radial-";
  var linearGradient = "linear-";
  function parseGradient(value) {
    const result = [];
    let index = 0;
    let startIndex = conicGradient.length;
    while ((index = value.indexOf("gradient", startIndex)) !== -1) {
      let typeGradient;
      [linearGradient, radialGradient, conicGradient].find((possibleType) => {
        if (index - possibleType.length >= 0) {
          const possibleGradient = value.substring(index - possibleType.length, index);
          if (possibleGradient === possibleType) {
            if (value.slice(
              index - possibleType.length - 10,
              index - possibleType.length - 1
            ) === "repeating") {
              typeGradient = `repeating-${possibleType}gradient`;
              return true;
            }
            if (value.slice(
              index - possibleType.length - 8,
              index - possibleType.length - 1
            ) === "-webkit") {
              typeGradient = `-webkit-${possibleType}gradient`;
              return true;
            }
            typeGradient = `${possibleType}gradient`;
            return true;
          }
        }
      });
      if (!typeGradient) {
        break;
      }
      const { start, end } = getParenthesesRange(value, index + gradientLength);
      const match = value.substring(start + 1, end - 1);
      startIndex = end + 1 + conicGradientLength;
      result.push({
        typeGradient,
        match,
        // <type>-gradient() is not within match, so in order to still "skip" that section
        // we add that length as offset.
        offset: typeGradient.length + 2,
        index: index - typeGradient.length + gradientLength,
        hasComma: true
      });
    }
    if (result.length) {
      result[result.length - 1].hasComma = false;
    }
    return result;
  }

  // dev/admin/modules/light-dark-mode/engine/src/generators/svg-filter.js
  function toSVGMatrix(matrix) {
    return matrix.slice(0, 4).map((m) => m.map((m2) => m2.toFixed(3)).join(" ")).join(" ");
  }
  function getSVGFilterMatrixValue(config) {
    return toSVGMatrix(createFilterMatrix(config));
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/network.js
  async function getOKResponse(url, mimeType, origin) {
    const response = await fetch(url, {
      cache: "force-cache",
      credentials: "omit",
      referrer: origin
    });
    if (isFirefox && mimeType === "text/css" && url.startsWith("moz-extension://") && url.endsWith(".css")) {
      return response;
    }
    if (mimeType && !response.headers.get("Content-Type").startsWith(mimeType)) {
      throw new Error(`Mime type mismatch when loading ${url}`);
    }
    if (!response.ok) {
      throw new Error(`Unable to load ${url} ${response.status} ${response.statusText}`);
    }
    return response;
  }
  async function loadAsDataURL(url, mimeType) {
    const response = await getOKResponse(url, mimeType);
    return await readResponseAsDataURL(response);
  }
  async function readResponseAsDataURL(response) {
    const blob = await response.blob();
    const dataURL = await new Promise((resolve) => {
      const reader = new FileReader();
      reader.onloadend = () => resolve(reader.result);
      reader.readAsDataURL(blob);
    });
    return dataURL;
  }

  // dev/admin/modules/light-dark-mode/engine/src/utils/async-queue.js
  var AsyncQueue = class {
    constructor() {
      __publicField(this, "queue", []);
      __publicField(this, "timerId", null);
      __publicField(this, "frameDuration", 1e3 / 60);
    }
    addToQueue(entry) {
      this.queue.push(entry);
      this.startQueue();
    }
    stopQueue() {
      if (this.timerId !== null) {
        cancelAnimationFrame(this.timerId);
        this.timerId = null;
      }
      this.queue = [];
    }
    // Ensures 60FPS.
    startQueue() {
      if (this.timerId) {
        return;
      }
      this.timerId = requestAnimationFrame(() => {
        this.timerId = null;
        const start = Date.now();
        let cb;
        while (cb = this.queue.shift()) {
          cb();
          if (Date.now() - start >= this.frameDuration) {
            this.startQueue();
            break;
          }
        }
      });
    }
  };

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/image.js
  var imageManager = new AsyncQueue();
  async function getImageDetails(url) {
    return new Promise(async (resolve, reject) => {
      let dataURL;
      if (url.startsWith("data:")) {
        dataURL = url;
      } else {
        try {
          dataURL = await getImageDataURL(url);
        } catch (error) {
          reject(error);
          return;
        }
      }
      try {
        const image = await urlToImage(dataURL);
        imageManager.addToQueue(() => {
          resolve({
            src: url,
            dataURL,
            width: image.naturalWidth,
            height: image.naturalHeight,
            ...analyzeImage(image)
          });
        });
      } catch (error) {
        reject(error);
      }
    });
  }
  async function getImageDataURL(url) {
    const parsedURL = new URL(url);
    if (parsedURL.origin === location.origin) {
      return await loadAsDataURL(url);
    }
  }
  async function urlToImage(url) {
    return new Promise((resolve, reject) => {
      const image = new Image();
      image.onload = () => resolve(image);
      image.onerror = () => reject(`Unable to load image ${url}`);
      image.src = url;
    });
  }
  var MAX_ANALIZE_PIXELS_COUNT = 32 * 32;
  var canvas;
  var context;
  function createCanvas() {
    const maxWidth = MAX_ANALIZE_PIXELS_COUNT;
    const maxHeight = MAX_ANALIZE_PIXELS_COUNT;
    canvas = document.createElement("canvas");
    canvas.width = maxWidth;
    canvas.height = maxHeight;
    context = canvas.getContext("2d", { willReadFrequently: true });
    context.imageSmoothingEnabled = false;
  }
  function removeCanvas() {
    canvas = null;
    context = null;
  }
  var MAX_IMAGE_SIZE = 5 * 1024 * 1024;
  function analyzeImage(image) {
    if (!canvas) {
      createCanvas();
    }
    const { naturalWidth, naturalHeight } = image;
    if (naturalHeight === 0 || naturalWidth === 0) {
      return {
        isDark: false,
        isLight: false,
        isTransparent: false,
        isLarge: false,
        isTooLarge: false
      };
    }
    const size = naturalWidth * naturalHeight * 4;
    if (size > MAX_IMAGE_SIZE) {
      return {
        isDark: false,
        isLight: false,
        isTransparent: false,
        isLarge: false,
        isTooLarge: true
      };
    }
    const naturalPixelsCount = naturalWidth * naturalHeight;
    const k = Math.min(1, Math.sqrt(MAX_ANALIZE_PIXELS_COUNT / naturalPixelsCount));
    const width = Math.ceil(naturalWidth * k);
    const height = Math.ceil(naturalHeight * k);
    context.clearRect(0, 0, width, height);
    context.drawImage(image, 0, 0, naturalWidth, naturalHeight, 0, 0, width, height);
    const imageData = context.getImageData(0, 0, width, height);
    const d = imageData.data;
    const TRANSPARENT_ALPHA_THRESHOLD = 0.05;
    const DARK_LIGHTNESS_THRESHOLD = 0.4;
    const LIGHT_LIGHTNESS_THRESHOLD = 0.7;
    let transparentPixelsCount = 0;
    let darkPixelsCount = 0;
    let lightPixelsCount = 0;
    let i, x, y;
    let r, g, b, a;
    let l;
    for (y = 0; y < height; y++) {
      for (x = 0; x < width; x++) {
        i = 4 * (y * width + x);
        r = d[i + 0];
        g = d[i + 1];
        b = d[i + 2];
        a = d[i + 3];
        if (a / 255 < TRANSPARENT_ALPHA_THRESHOLD) {
          transparentPixelsCount++;
        } else {
          l = getSRGBLightness(r, g, b);
          if (l < DARK_LIGHTNESS_THRESHOLD) {
            darkPixelsCount++;
          }
          if (l > LIGHT_LIGHTNESS_THRESHOLD) {
            lightPixelsCount++;
          }
        }
      }
    }
    const totalPixelsCount = width * height;
    const opaquePixelsCount = totalPixelsCount - transparentPixelsCount;
    const DARK_IMAGE_THRESHOLD = 0.7;
    const LIGHT_IMAGE_THRESHOLD = 0.7;
    const TRANSPARENT_IMAGE_THRESHOLD = 0.1;
    const LARGE_IMAGE_PIXELS_COUNT = 800 * 600;
    return {
      isDark: darkPixelsCount / opaquePixelsCount >= DARK_IMAGE_THRESHOLD,
      isLight: lightPixelsCount / opaquePixelsCount >= LIGHT_IMAGE_THRESHOLD,
      isTransparent: transparentPixelsCount / totalPixelsCount >= TRANSPARENT_IMAGE_THRESHOLD,
      isLarge: naturalPixelsCount >= LARGE_IMAGE_PIXELS_COUNT,
      isTooLarge: false
    };
  }
  function getFilteredImageDataURL({ dataURL, width, height }, theme) {
    const matrix = getSVGFilterMatrixValue(theme);
    const svg = [
      `<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="${width}" height="${height}">`,
      "<defs>",
      '<filter id="pxlbsadminify-image-filter">',
      `<feColorMatrix type="matrix" values="${matrix}" />`,
      "</filter>",
      "</defs>",
      `<image width="${width}" height="${height}" filter="url(#pxlbsadminify-image-filter)" xlink:href="${dataURL}" />`,
      "</svg>"
    ].join("");
    return `data:image/svg+xml;base64,${btoa(svg)}`;
  }
  function cleanImageProcessingCache() {
    imageManager && imageManager.stopQueue();
    removeCanvas();
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/modify-css.js
  var fallbackFactory = null;
  function getPriority(ruleStyle, property) {
    return Boolean(ruleStyle && ruleStyle.getPropertyPriority(property));
  }
  var unparsableColors = /* @__PURE__ */ new Set([
    "inherit",
    "transparent",
    "initial",
    "currentcolor",
    "none",
    "unset"
  ]);
  function getColorModifier(prop, value, rule) {
    if (unparsableColors.has(value.toLowerCase())) {
      return value;
    }
    const rgb = parseColorWithCache(value);
    if (!rgb) {
      return null;
    }
    if (prop.includes("background")) {
      if (rule.style.webkitMaskImage && rule.style.webkitMaskImage !== "none" || rule.style.webkitMask && !rule.style.webkitMask.startsWith("none") || rule.style.mask && rule.style.mask !== "none" || rule.style.getPropertyValue("mask-image") && rule.style.getPropertyValue("mask-image") !== "none") {
        return (filter2) => modifyForegroundColor(rgb, filter2);
      }
      return (filter2) => modifyBackgroundColor(rgb, filter2);
    }
    if (prop.includes("border") || prop.includes("outline")) {
      return (filter2) => modifyBorderColor(rgb, filter2);
    }
    return (filter2) => modifyForegroundColor(rgb, filter2);
  }
  function getVariableModifier(variablesStore2, prop, value, rule, ignoredImgSelectors, isCancelled) {
    return variablesStore2.getModifierForVariable({
      varName: prop,
      sourceValue: value,
      rule,
      ignoredImgSelectors,
      isCancelled
    });
  }
  function getVariableDependantModifier(variablesStore2, prop, value) {
    return variablesStore2.getModifierForVarDependant(prop, value);
  }
  function getShadowModifier(value) {
    const shadowModifier = getShadowModifierWithInfo(value);
    if (!shadowModifier) {
      return null;
    }
    return (theme) => shadowModifier(theme).result;
  }
  function getModifiableCSSDeclaration(property, value, rule, variablesStore2, ignoreImageSelectors, isCancelled) {
    if (property.startsWith("--")) {
      const modifier = getVariableModifier(
        variablesStore2,
        property,
        value,
        rule,
        ignoreImageSelectors,
        isCancelled
      );
      if (modifier) {
        return {
          property,
          value: modifier,
          important: getPriority(rule.style, property),
          sourceValue: value
        };
      }
    } else if (value.includes("var(")) {
      const modifier = getVariableDependantModifier(variablesStore2, property, value);
      if (modifier) {
        return {
          property,
          value: modifier,
          important: getPriority(rule.style, property),
          sourceValue: value
        };
      }
    } else if (property === "color-scheme") {
      return null;
    } else if (property.includes("color") && property !== "-webkit-print-color-adjust" || property === "fill" || property === "stroke" || property === "stop-color") {
      const modifier = getColorModifier(property, value, rule);
      if (modifier) {
        return {
          property,
          value: modifier,
          important: getPriority(rule.style, property),
          sourceValue: value
        };
      }
    } else if (property === "background-image" || property === "list-style-image") {
      const modifier = getBgImageModifier(value, rule, ignoreImageSelectors, isCancelled);
      if (modifier) {
        return {
          property,
          value: modifier,
          important: getPriority(rule.style, property),
          sourceValue: value
        };
      }
    } else if (property.includes("shadow")) {
      const modifier = getShadowModifier(value);
      if (modifier) {
        return {
          property,
          value: modifier,
          important: getPriority(rule.style, property),
          sourceValue: value
        };
      }
    }
    return null;
  }
  function getModifiedFallbackStyle(filter2, { strict }) {
    const factory = fallbackFactory || defaultFallbackFactory;
    return factory(filter2, { strict });
  }
  function joinSelectors(...selectors) {
    return selectors.filter(Boolean).join(", ");
  }
  function defaultFallbackFactory(filter2, { strict }) {
    const lines = [];
    const isMicrosoft = ["microsoft.com", "docs.microsoft.com"].includes(location.hostname);
    lines.push(
      `html, body, ${strict ? `body :not(iframe)${isMicrosoft ? ':not(div[style^="position:absolute;top:0;left:-"]' : ""}` : "body > :not(iframe)"} {`
    );
    lines.push(
      `    background-color: ${modifyBackgroundColor(
        { r: 255, g: 255, b: 255 },
        filter2
      )} !important;`
    );
    lines.push(
      `    border-color: ${modifyBorderColor({ r: 64, g: 64, b: 64 }, filter2)} !important;`
    );
    lines.push(`    color: ${modifyForegroundColor({ r: 0, g: 0, b: 0 }, filter2)} !important;`);
    lines.push("}");
    return lines.join("\n");
  }
  function getSelectionColor(theme) {
    let backgroundColorSelection;
    let foregroundColorSelection;
    if (theme.selectionColor === "auto") {
      backgroundColorSelection = modifyBackgroundColor(
        { r: 0, g: 96, b: 212 },
        { ...theme, grayscale: 0 }
      );
      foregroundColorSelection = modifyForegroundColor(
        { r: 255, g: 255, b: 255 },
        { ...theme, grayscale: 0 }
      );
    } else {
      const rgb = parseColorWithCache(theme.selectionColor);
      const hsl = rgbToHSL(rgb);
      backgroundColorSelection = theme.selectionColor;
      if (hsl.l < 0.5) {
        foregroundColorSelection = "#FFF";
      } else {
        foregroundColorSelection = "#000";
      }
    }
    return { backgroundColorSelection, foregroundColorSelection };
  }
  function getModifiedSelectionStyle(theme) {
    const lines = [];
    const modifiedSelectionColor = getSelectionColor(theme);
    const backgroundColorSelection = modifiedSelectionColor.backgroundColorSelection;
    const foregroundColorSelection = modifiedSelectionColor.foregroundColorSelection;
    ["::selection", "::-moz-selection"].forEach((selection) => {
      lines.push(`${selection} {`);
      lines.push(`    background-color: ${backgroundColorSelection} !important;`);
      lines.push(`    color: ${foregroundColorSelection} !important;`);
      lines.push("}");
    });
    return lines.join("\n");
  }
  function getModifiedUserAgentStyle(theme, isIFrame2, styleSystemControls) {
    const lines = [];
    if (!isIFrame2) {
      lines.push("html {");
      lines.push(
        `    background-color: ${modifyBackgroundColor(
          { r: 255, g: 255, b: 255 },
          theme
        )} !important;`
      );
      lines.push("}");
    }
    if (isCSSColorSchemePropSupported) {
      lines.push("html {");
      lines.push(`    color-scheme: ${theme.mode === 1 ? "dark" : "dark light"} !important;`);
      lines.push("}");
    }
    const bgSelectors = joinSelectors(
      isIFrame2 ? "" : "html, body",
      styleSystemControls ? "input, textarea, select, button, dialog" : ""
    );
    if (bgSelectors) {
      lines.push(`${bgSelectors} {`);
      lines.push(
        `    background-color: ${modifyBackgroundColor({ r: 255, g: 255, b: 255 }, theme)};`
      );
      lines.push("}");
    }
    lines.push(
      `${joinSelectors(
        "html, body",
        styleSystemControls ? "input, textarea, select, button" : ""
      )} {`
    );
    lines.push(`    border-color: ${modifyBorderColor({ r: 76, g: 76, b: 76 }, theme)};`);
    lines.push(`    color: ${modifyForegroundColor({ r: 0, g: 0, b: 0 }, theme)};`);
    lines.push("}");
    lines.push("a {");
    lines.push(`    color: ${modifyForegroundColor({ r: 0, g: 64, b: 255 }, theme)};`);
    lines.push("}");
    lines.push("table {");
    lines.push(`    border-color: ${modifyBorderColor({ r: 128, g: 128, b: 128 }, theme)};`);
    lines.push("}");
    lines.push("::placeholder {");
    lines.push(`    color: ${modifyForegroundColor({ r: 169, g: 169, b: 169 }, theme)};`);
    lines.push("}");
    lines.push("input:-webkit-autofill,");
    lines.push("textarea:-webkit-autofill,");
    lines.push("select:-webkit-autofill {");
    lines.push(
      `    background-color: ${modifyBackgroundColor(
        { r: 250, g: 255, b: 189 },
        theme
      )} !important;`
    );
    lines.push(`    color: ${modifyForegroundColor({ r: 0, g: 0, b: 0 }, theme)} !important;`);
    lines.push("}");
    if (theme.scrollbarColor) {
      lines.push(getModifiedScrollbarStyle(theme));
    }
    if (theme.selectionColor) {
      lines.push(getModifiedSelectionStyle(theme));
    }
    return lines.join("\n");
  }
  function getModifiedScrollbarStyle(theme) {
    const lines = [];
    let colorTrack;
    let colorIcons;
    let colorThumb;
    let colorThumbHover;
    let colorThumbActive;
    let colorCorner;
    if (theme.scrollbarColor === "auto") {
      colorTrack = modifyBackgroundColor({ r: 241, g: 241, b: 241 }, theme);
      colorIcons = modifyForegroundColor({ r: 96, g: 96, b: 96 }, theme);
      colorThumb = modifyBackgroundColor({ r: 176, g: 176, b: 176 }, theme);
      colorThumbHover = modifyBackgroundColor({ r: 144, g: 144, b: 144 }, theme);
      colorThumbActive = modifyBackgroundColor({ r: 96, g: 96, b: 96 }, theme);
      colorCorner = modifyBackgroundColor({ r: 255, g: 255, b: 255 }, theme);
    } else {
      const rgb = parseColorWithCache(theme.scrollbarColor);
      const hsl = rgbToHSL(rgb);
      const isLight = hsl.l > 0.5;
      const lighten = (lighter) => ({ ...hsl, l: clamp2(hsl.l + lighter, 0, 1) });
      const darken = (darker) => ({ ...hsl, l: clamp2(hsl.l - darker, 0, 1) });
      colorTrack = hslToString(darken(0.4));
      colorIcons = hslToString(isLight ? darken(0.4) : lighten(0.4));
      colorThumb = hslToString(hsl);
      colorThumbHover = hslToString(lighten(0.1));
      colorThumbActive = hslToString(lighten(0.2));
      colorCorner = hslToString(darken(0.5));
    }
    lines.push("::-webkit-scrollbar {");
    lines.push(`    background-color: ${colorTrack};`);
    lines.push(`    color: ${colorIcons};`);
    lines.push("}");
    lines.push("::-webkit-scrollbar-thumb {");
    lines.push(`    background-color: ${colorThumb};`);
    lines.push("}");
    lines.push("::-webkit-scrollbar-thumb:hover {");
    lines.push(`    background-color: ${colorThumbHover};`);
    lines.push("}");
    lines.push("::-webkit-scrollbar-thumb:active {");
    lines.push(`    background-color: ${colorThumbActive};`);
    lines.push("}");
    lines.push("::-webkit-scrollbar-corner {");
    lines.push(`    background-color: ${colorCorner};`);
    lines.push("}");
    if (isFirefox) {
      lines.push("* {");
      lines.push(`    scrollbar-color: ${colorThumb} ${colorTrack};`);
      lines.push("}");
    }
    return lines.join("\n");
  }
  function shouldIgnoreImage(selectorText, selectors) {
    if (!selectorText || selectors.length === 0) {
      return false;
    }
    if (selectors.some((s) => s === "*")) {
      return true;
    }
    const ruleSelectors = selectorText.split(/,\s*/g);
    for (let i = 0; i < selectors.length; i++) {
      const ignoredSelector = selectors[i];
      if (ruleSelectors.some((s) => s === ignoredSelector)) {
        return true;
      }
    }
    return false;
  }
  var imageDetailsCache = /* @__PURE__ */ new Map();
  var awaitingForImageLoading = /* @__PURE__ */ new Map();
  function getBgImageModifier(value, rule, ignoreImageSelectors, isCancelled) {
    try {
      const gradients = parseGradient(value);
      const urls = getMatches(cssURLRegex, value);
      if (urls.length === 0 && gradients.length === 0) {
        return value;
      }
      const getIndices = (matches2) => {
        let index = 0;
        return matches2.map((match) => {
          const valueIndex = value.indexOf(match, index);
          index = valueIndex + match.length;
          return { match, index: valueIndex };
        });
      };
      const matches = gradients.map((i) => ({ type: "gradient", ...i })).concat(getIndices(urls).map((i) => ({ type: "url", offset: 0, ...i }))).sort((a, b) => a.index > b.index ? 1 : -1);
      const getGradientModifier = (gradient) => {
        const { typeGradient, match, hasComma } = gradient;
        const partsRegex = /([^\(\),]+(\([^\(\)]*(\([^\(\)]*\)*[^\(\)]*)?\))?([^\(\), ]|( (?!calc)))*),?/g;
        const colorStopRegex = /^(from|color-stop|to)\(([^\(\)]*?,\s*)?(.*?)\)$/;
        const parts = getMatches(partsRegex, match, 1).map((part) => {
          part = part.trim();
          let rgb = parseColorWithCache(part);
          if (rgb) {
            return (filter2) => modifyGradientColor(rgb, filter2);
          }
          const space = part.lastIndexOf(" ");
          rgb = parseColorWithCache(part.substring(0, space));
          if (rgb) {
            return (filter2) => `${modifyGradientColor(rgb, filter2)} ${part.substring(space + 1)}`;
          }
          const colorStopMatch = part.match(colorStopRegex);
          if (colorStopMatch) {
            rgb = parseColorWithCache(colorStopMatch[3]);
            if (rgb) {
              return (filter2) => `${colorStopMatch[1]}(${colorStopMatch[2] ? `${colorStopMatch[2]}, ` : ""}${modifyGradientColor(rgb, filter2)})`;
            }
          }
          return () => part;
        });
        return (filter2) => {
          return `${typeGradient}(${parts.map((modify) => modify(filter2)).join(", ")})${hasComma ? ", " : ""}`;
        };
      };
      const getURLModifier = (urlValue) => {
        var _a;
        if (shouldIgnoreImage(rule.selectorText, ignoreImageSelectors)) {
          return null;
        }
        let url = getCSSURLValue(urlValue);
        const isURLEmpty = url.length === 0;
        const { parentStyleSheet } = rule;
        const baseURL = parentStyleSheet && parentStyleSheet.href ? getCSSBaseBath2(parentStyleSheet.href) : ((_a = parentStyleSheet.ownerNode) == null ? void 0 : _a.baseURI) || location.origin;
        url = getAbsoluteURL(baseURL, url);
        const absoluteValue = `url("${url}")`;
        return async (filter2) => {
          if (isURLEmpty) {
            return "url('')";
          }
          let imageDetails;
          if (imageDetailsCache.has(url)) {
            imageDetails = imageDetailsCache.get(url);
          } else {
            try {
              if (awaitingForImageLoading.has(url)) {
                const awaiters = awaitingForImageLoading.get(url);
                imageDetails = await new Promise((resolve) => awaiters.push(resolve));
                if (!imageDetails) {
                  return null;
                }
              } else {
                awaitingForImageLoading.set(url, []);
                imageDetails = await getImageDetails(url);
                imageDetailsCache.set(url, imageDetails);
                awaitingForImageLoading.get(url).forEach((resolve) => resolve(imageDetails));
                awaitingForImageLoading.delete(url);
              }
              if (isCancelled()) {
                return null;
              }
            } catch (err) {
              if (awaitingForImageLoading.has(url)) {
                awaitingForImageLoading.get(url).forEach((resolve) => resolve(null));
                awaitingForImageLoading.delete(url);
              }
              return absoluteValue;
            }
          }
          const bgImageValue = getBgImageValue(imageDetails, filter2) || absoluteValue;
          return bgImageValue;
        };
      };
      const getBgImageValue = (imageDetails, filter2) => {
        const { isDark, isLight, isTransparent, isLarge, isTooLarge, width } = imageDetails;
        let result;
        if (isTooLarge) {
          result = `url("${imageDetails.src}")`;
        } else if (isDark && isTransparent && filter2.mode === 1 && !isLarge && width > 2) {
          const inverted = getFilteredImageDataURL(imageDetails, {
            ...filter2,
            sepia: clamp2(filter2.sepia + 10, 0, 100)
          });
          result = `url("${inverted}")`;
        } else if (isLight && !isTransparent && filter2.mode === 1) {
          if (isLarge) {
            result = "none";
          } else {
            const dimmed = getFilteredImageDataURL(imageDetails, filter2);
            result = `url("${dimmed}")`;
          }
        } else if (filter2.mode === 0 && isLight && !isLarge) {
          const filtered = getFilteredImageDataURL(imageDetails, {
            ...filter2,
            brightness: clamp2(filter2.brightness - 10, 5, 200),
            sepia: clamp2(filter2.sepia + 10, 0, 100)
          });
          result = `url("${filtered}")`;
        } else {
          result = null;
        }
        return result;
      };
      const modifiers = [];
      let matchIndex = 0;
      let prevHasComma = false;
      matches.forEach(({ type, match, index, typeGradient, hasComma, offset }, i) => {
        const matchStart = index;
        const prefixStart = matchIndex;
        const matchEnd = matchStart + match.length + offset;
        matchIndex = matchEnd;
        if (prefixStart !== matchStart) {
          if (prevHasComma) {
            modifiers.push(() => {
              let betweenValue = value.substring(prefixStart, matchStart);
              if (betweenValue[0] === ",") {
                betweenValue = betweenValue.substring(1);
              }
              return betweenValue;
            });
          } else {
            modifiers.push(() => value.substring(prefixStart, matchStart));
          }
        }
        prevHasComma = hasComma || false;
        if (type === "url") {
          modifiers.push(getURLModifier(match));
        } else if (type === "gradient") {
          modifiers.push(
            getGradientModifier({
              match,
              index,
              typeGradient,
              hasComma: hasComma || false,
              offset
            })
          );
        }
        if (i === matches.length - 1) {
          modifiers.push(() => value.substring(matchEnd));
        }
      });
      return (filter2) => {
        const results = modifiers.filter(Boolean).map((modify) => modify(filter2));
        if (results.some((r) => r instanceof Promise)) {
          return Promise.all(results).then((asyncResults) => {
            return asyncResults.filter(Boolean).join("");
          });
        }
        const combinedResult = results.join("");
        if (combinedResult.endsWith(", initial")) {
          return combinedResult.slice(0, -9);
        }
        return combinedResult;
      };
    } catch (err) {
      return null;
    }
  }
  function getShadowModifierWithInfo(value) {
    try {
      let index = 0;
      const colorMatches = getMatches(
        /(^|\s)(?!calc)([a-z]+\(.+?\)|#[0-9a-f]+|[a-z]+)(.*?(inset|outset)?($|,))/gi,
        value,
        2
      );
      let notParsed = 0;
      const modifiers = colorMatches.map((match, i) => {
        const prefixIndex = index;
        const matchIndex = value.indexOf(match, index);
        const matchEnd = matchIndex + match.length;
        index = matchEnd;
        const rgb = parseColorWithCache(match);
        if (!rgb) {
          notParsed++;
          return () => value.substring(prefixIndex, matchEnd);
        }
        return (filter2) => `${value.substring(prefixIndex, matchIndex)}${modifyShadowColor(rgb, filter2)}${i === colorMatches.length - 1 ? value.substring(matchEnd) : ""}`;
      });
      return (filter2) => {
        const modified = modifiers.map((modify) => modify(filter2)).join("");
        return {
          matchesLength: colorMatches.length,
          unparseableMatchesLength: notParsed,
          result: modified
        };
      };
    } catch (err) {
      return null;
    }
  }
  function cleanModificationCache() {
    clearColorModificationCache();
    imageDetailsCache.clear();
    cleanImageProcessingCache();
    awaitingForImageLoading.clear();
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/variables.js
  var VAR_TYPE_BGCOLOR = 1 << 0;
  var VAR_TYPE_TEXTCOLOR = 1 << 1;
  var VAR_TYPE_BORDERCOLOR = 1 << 2;
  var VAR_TYPE_BGIMG = 1 << 3;
  var VariablesStore = class {
    constructor() {
      __publicField(this, "varTypes", /* @__PURE__ */ new Map());
      __publicField(this, "rulesQueue", []);
      __publicField(this, "definedVars", /* @__PURE__ */ new Set());
      __publicField(this, "varRefs", /* @__PURE__ */ new Map());
      __publicField(this, "unknownColorVars", /* @__PURE__ */ new Set());
      __publicField(this, "unknownBgVars", /* @__PURE__ */ new Set());
      __publicField(this, "undefinedVars", /* @__PURE__ */ new Set());
      __publicField(this, "initialVarTypes", /* @__PURE__ */ new Map());
      __publicField(this, "changedTypeVars", /* @__PURE__ */ new Set());
      __publicField(this, "typeChangeSubscriptions", /* @__PURE__ */ new Map());
      __publicField(this, "unstableVarValues", /* @__PURE__ */ new Map());
    }
    clear() {
      this.varTypes.clear();
      this.rulesQueue.splice(0);
      this.definedVars.clear();
      this.varRefs.clear();
      this.unknownColorVars.clear();
      this.unknownBgVars.clear();
      this.undefinedVars.clear();
      this.initialVarTypes.clear();
      this.changedTypeVars.clear();
      this.typeChangeSubscriptions.clear();
      this.unstableVarValues.clear();
    }
    isVarType(varName, typeNum) {
      return this.varTypes.has(varName) && (this.varTypes.get(varName) & typeNum) > 0;
    }
    addRulesForMatching(rules) {
      this.rulesQueue.push(rules);
    }
    matchVariablesAndDependants() {
      this.changedTypeVars.clear();
      this.initialVarTypes = new Map(this.varTypes);
      this.collectRootVariables();
      this.collectVariablesAndVarDep(this.rulesQueue);
      this.rulesQueue.splice(0);
      this.collectRootVarDependants();
      this.varRefs.forEach((refs, v) => {
        refs.forEach((r) => {
          if (this.varTypes.has(v)) {
            this.resolveVariableType(r, this.varTypes.get(v));
          }
        });
      });
      this.unknownColorVars.forEach((v) => {
        if (this.unknownBgVars.has(v)) {
          this.unknownColorVars.delete(v);
          this.unknownBgVars.delete(v);
          this.resolveVariableType(v, VAR_TYPE_BGCOLOR);
        } else if (this.isVarType(v, VAR_TYPE_BGCOLOR | VAR_TYPE_TEXTCOLOR | VAR_TYPE_BORDERCOLOR)) {
          this.unknownColorVars.delete(v);
        } else {
          this.undefinedVars.add(v);
        }
      });
      this.unknownBgVars.forEach((v) => {
        const hasColor = this.findVarRef(v, (ref) => {
          return this.unknownColorVars.has(ref) || this.isVarType(ref, VAR_TYPE_TEXTCOLOR | VAR_TYPE_BORDERCOLOR);
        }) != null;
        if (hasColor) {
          this.itarateVarRefs(v, (ref) => {
            this.resolveVariableType(ref, VAR_TYPE_BGCOLOR);
          });
        } else if (this.isVarType(v, VAR_TYPE_BGCOLOR | VAR_TYPE_BGIMG)) {
          this.unknownBgVars.delete(v);
        } else {
          this.undefinedVars.add(v);
        }
      });
      this.changedTypeVars.forEach((varName) => {
        if (this.typeChangeSubscriptions.has(varName)) {
          this.typeChangeSubscriptions.get(varName).forEach((callback) => {
            callback();
          });
        }
      });
      this.changedTypeVars.clear();
    }
    getModifierForVariable(options) {
      return (theme) => {
        const { varName, sourceValue, rule, ignoredImgSelectors, isCancelled } = options;
        const getDeclarations = () => {
          const declarations = [];
          const addModifiedValue = (typeNum, varNameWrapper, colorModifier) => {
            if (!this.isVarType(varName, typeNum)) {
              return;
            }
            const property = varNameWrapper(varName);
            let modifiedValue;
            if (isVarDependant(sourceValue)) {
              if (isConstructedColorVar(sourceValue)) {
                let value = insertVarValues(sourceValue, this.unstableVarValues);
                if (!value) {
                  value = typeNum === VAR_TYPE_BGCOLOR ? "#ffffff" : "#000000";
                }
                modifiedValue = colorModifier(value, theme);
              } else {
                modifiedValue = replaceCSSVariablesNames(
                  sourceValue,
                  (v) => varNameWrapper(v),
                  (fallback) => colorModifier(fallback, theme)
                );
              }
            } else {
              modifiedValue = colorModifier(sourceValue, theme);
            }
            declarations.push({
              property,
              value: modifiedValue
            });
          };
          addModifiedValue(VAR_TYPE_BGCOLOR, wrapBgColorVariableName, tryModifyBgColor);
          addModifiedValue(VAR_TYPE_TEXTCOLOR, wrapTextColorVariableName, tryModifyTextColor);
          addModifiedValue(
            VAR_TYPE_BORDERCOLOR,
            wrapBorderColorVariableName,
            tryModifyBorderColor
          );
          if (this.isVarType(varName, VAR_TYPE_BGIMG)) {
            const property = wrapBgImgVariableName(varName);
            let modifiedValue = sourceValue;
            if (isVarDependant(sourceValue)) {
              modifiedValue = replaceCSSVariablesNames(
                sourceValue,
                (v) => wrapBgColorVariableName(v),
                (fallback) => tryModifyBgColor(fallback, theme)
              );
            }
            const bgModifier = getBgImageModifier(
              modifiedValue,
              rule,
              ignoredImgSelectors,
              isCancelled
            );
            modifiedValue = typeof bgModifier === "function" ? bgModifier(theme) : bgModifier;
            declarations.push({
              property,
              value: modifiedValue
            });
          }
          return declarations;
        };
        const callbacks = /* @__PURE__ */ new Set();
        const addListener = (onTypeChange) => {
          const callback = () => {
            const decs = getDeclarations();
            onTypeChange(decs);
          };
          callbacks.add(callback);
          this.subscribeForVarTypeChange(varName, callback);
        };
        const removeListeners = () => {
          callbacks.forEach((callback) => {
            this.unsubscribeFromVariableTypeChanges(varName, callback);
          });
        };
        return {
          declarations: getDeclarations(),
          onTypeChange: { addListener, removeListeners }
        };
      };
    }
    getModifierForVarDependant(property, sourceValue) {
      if (sourceValue.match(/^\s*(rgb|hsl)a?\(/)) {
        const isBg = property.startsWith("background");
        const isText = isTextColorProperty(property);
        return (theme) => {
          let value = insertVarValues(sourceValue, this.unstableVarValues);
          if (!value) {
            value = isBg ? "#ffffff" : "#000000";
          }
          const modifier = isBg ? tryModifyBgColor : isText ? tryModifyTextColor : tryModifyBorderColor;
          return modifier(value, theme);
        };
      }
      if (property === "background-color") {
        return (theme) => {
          return replaceCSSVariablesNames(
            sourceValue,
            (v) => wrapBgColorVariableName(v),
            (fallback) => tryModifyBgColor(fallback, theme)
          );
        };
      }
      if (isTextColorProperty(property)) {
        return (theme) => {
          return replaceCSSVariablesNames(
            sourceValue,
            (v) => wrapTextColorVariableName(v),
            (fallback) => tryModifyTextColor(fallback, theme)
          );
        };
      }
      if (property === "background" || property === "background-image" || property === "box-shadow") {
        return (theme) => {
          const unknownVars = /* @__PURE__ */ new Set();
          const modify = () => {
            const variableReplaced = replaceCSSVariablesNames(
              sourceValue,
              (v) => {
                if (this.isVarType(v, VAR_TYPE_BGCOLOR)) {
                  return wrapBgColorVariableName(v);
                }
                if (this.isVarType(v, VAR_TYPE_BGIMG)) {
                  return wrapBgImgVariableName(v);
                }
                unknownVars.add(v);
                return v;
              },
              (fallback) => tryModifyBgColor(fallback, theme)
            );
            if (property === "box-shadow") {
              const shadowModifier = getShadowModifierWithInfo(variableReplaced);
              const modifiedShadow = shadowModifier(theme);
              if (modifiedShadow.unparseableMatchesLength !== modifiedShadow.matchesLength) {
                return modifiedShadow.result;
              }
            }
            return variableReplaced;
          };
          const modified = modify();
          if (unknownVars.size > 0) {
            const pending = new Promise((resolve) => {
              const firstUnknownVar = unknownVars.values().next().value;
              const callback = () => {
                this.unsubscribeFromVariableTypeChanges(firstUnknownVar, callback);
                const newValue = modify();
                resolve(newValue);
              };
              this.subscribeForVarTypeChange(firstUnknownVar, callback);
            });
            pending.interim = modified;
            return pending;
          }
          return modified;
        };
      }
      if (/^(border|outline).*-(style|width|radius|offset|spacing)$/.test(property)) {
        return null;
      }
      if (property.startsWith("border") || property.startsWith("outline")) {
        return (theme) => {
          return replaceCSSVariablesNames(
            sourceValue,
            (v) => wrapBorderColorVariableName(v),
            (fallback) => tryModifyBorderColor(fallback, theme)
          );
        };
      }
      return null;
    }
    subscribeForVarTypeChange(varName, callback) {
      if (!this.typeChangeSubscriptions.has(varName)) {
        this.typeChangeSubscriptions.set(varName, /* @__PURE__ */ new Set());
      }
      const rootStore = this.typeChangeSubscriptions.get(varName);
      if (!rootStore.has(callback)) {
        rootStore.add(callback);
      }
    }
    unsubscribeFromVariableTypeChanges(varName, callback) {
      if (this.typeChangeSubscriptions.has(varName)) {
        this.typeChangeSubscriptions.get(varName).delete(callback);
      }
    }
    // Because of the similar expensive task between the old `collectVariables`
    // and `collectVarDepandant`, we only want to do it once.
    // This function should only do the same expensive task once
    // and ensure that the result comes to the correct task.
    // The task is either `inspectVariable` or `inspectVarDependant`.
    collectVariablesAndVarDep(ruleList) {
      ruleList.forEach((rules) => {
        iterateCSSRules(rules, (rule) => {
          rule.style && iterateCSSDeclarations(rule.style, (property, value) => {
            if (isVariable(property)) {
              this.inspectVariable(property, value);
            }
            if (isVarDependant(value)) {
              this.inspectVarDependant(property, value);
            }
          });
        });
      });
    }
    collectRootVariables() {
      iterateCSSDeclarations(document.documentElement.style, (property, value) => {
        if (isVariable(property)) {
          this.inspectVariable(property, value);
        }
      });
    }
    inspectVariable(varName, value) {
      this.unstableVarValues.set(varName, value);
      if (isVarDependant(value) && isConstructedColorVar(value)) {
        this.unknownColorVars.add(varName);
        this.definedVars.add(varName);
      }
      if (this.definedVars.has(varName)) {
        return;
      }
      this.definedVars.add(varName);
      const isColor = rawValueRegex.test(value) || parseColorWithCache(value);
      if (isColor) {
        this.unknownColorVars.add(varName);
      } else if (value.includes("url(") || value.includes("linear-gradient(") || value.includes("radial-gradient(")) {
        this.resolveVariableType(varName, VAR_TYPE_BGIMG);
      }
    }
    resolveVariableType(varName, typeNum) {
      const initialType = this.initialVarTypes.get(varName) || 0;
      const currentType = this.varTypes.get(varName) || 0;
      const newType = currentType | typeNum;
      this.varTypes.set(varName, newType);
      if (newType !== initialType || this.undefinedVars.has(varName)) {
        this.changedTypeVars.add(varName);
        this.undefinedVars.delete(varName);
      }
      this.unknownColorVars.delete(varName);
      this.unknownBgVars.delete(varName);
    }
    collectRootVarDependants() {
      iterateCSSDeclarations(document.documentElement.style, (property, value) => {
        if (isVarDependant(value)) {
          this.inspectVarDependant(property, value);
        }
      });
    }
    inspectVarDependant(property, value) {
      if (isVariable(property)) {
        this.iterateVarDeps(value, (ref) => {
          if (!this.varRefs.has(property)) {
            this.varRefs.set(property, /* @__PURE__ */ new Set());
          }
          this.varRefs.get(property).add(ref);
        });
      } else if (property === "background-color" || property === "box-shadow") {
        this.iterateVarDeps(value, (v) => this.resolveVariableType(v, VAR_TYPE_BGCOLOR));
      } else if (isTextColorProperty(property)) {
        this.iterateVarDeps(value, (v) => this.resolveVariableType(v, VAR_TYPE_TEXTCOLOR));
      } else if (property.startsWith("border") || property.startsWith("outline")) {
        this.iterateVarDeps(value, (v) => this.resolveVariableType(v, VAR_TYPE_BORDERCOLOR));
      } else if (property === "background" || property === "background-image") {
        this.iterateVarDeps(value, (v) => {
          if (this.isVarType(v, VAR_TYPE_BGCOLOR | VAR_TYPE_BGIMG)) {
            return;
          }
          const isBgColor = this.findVarRef(v, (ref) => {
            return this.unknownColorVars.has(ref) || this.isVarType(ref, VAR_TYPE_TEXTCOLOR | VAR_TYPE_BORDERCOLOR);
          }) != null;
          this.itarateVarRefs(v, (ref) => {
            if (isBgColor) {
              this.resolveVariableType(ref, VAR_TYPE_BGCOLOR);
            } else {
              this.unknownBgVars.add(ref);
            }
          });
        });
      }
    }
    iterateVarDeps(value, iterator) {
      const varDeps = /* @__PURE__ */ new Set();
      iterateVarDependencies(value, (v) => varDeps.add(v));
      varDeps.forEach((v) => iterator(v));
    }
    findVarRef(varName, iterator, stack = /* @__PURE__ */ new Set()) {
      if (stack.has(varName)) {
        return null;
      }
      stack.add(varName);
      const result = iterator(varName);
      if (result) {
        return varName;
      }
      const refs = this.varRefs.get(varName);
      if (!refs || refs.size === 0) {
        return null;
      }
      for (const ref of refs) {
        const found = this.findVarRef(ref, iterator, stack);
        if (found) {
          return found;
        }
      }
      return null;
    }
    itarateVarRefs(varName, iterator) {
      this.findVarRef(varName, (ref) => {
        iterator(ref);
        return false;
      });
    }
    setOnRootVariableChange(callback) {
      this.onRootVariableDefined = callback;
    }
    putRootVars(styleElement, theme) {
      const sheet = styleElement.sheet;
      if (sheet.cssRules.length > 0) {
        sheet.deleteRule(0);
      }
      const declarations = /* @__PURE__ */ new Map();
      iterateCSSDeclarations(document.documentElement.style, (property, value) => {
        if (isVariable(property)) {
          if (this.isVarType(property, VAR_TYPE_BGCOLOR)) {
            declarations.set(
              wrapBgColorVariableName(property),
              tryModifyBgColor(value, theme)
            );
          }
          if (this.isVarType(property, VAR_TYPE_TEXTCOLOR)) {
            declarations.set(
              wrapTextColorVariableName(property),
              tryModifyTextColor(value, theme)
            );
          }
          if (this.isVarType(property, VAR_TYPE_BORDERCOLOR)) {
            declarations.set(
              wrapBorderColorVariableName(property),
              tryModifyBorderColor(value, theme)
            );
          }
          this.subscribeForVarTypeChange(property, this.onRootVariableDefined);
        }
      });
      const cssLines = [];
      cssLines.push(":root {");
      for (const [property, value] of declarations) {
        cssLines.push(`    ${property}: ${value};`);
      }
      cssLines.push("}");
      const cssText = cssLines.join("\n");
      sheet.insertRule(cssText);
    }
  };
  var variablesStore = new VariablesStore();
  function getVariableRange(input, searchStart = 0) {
    const start = input.indexOf("var(", searchStart);
    if (start >= 0) {
      const range = getParenthesesRange(input, start + 3);
      if (range) {
        return { start, end: range.end };
      }
    }
    return null;
  }
  function getVariablesMatches(input) {
    const ranges = [];
    let i = 0;
    let range;
    while (range = getVariableRange(input, i)) {
      const { start, end } = range;
      ranges.push({ start, end, value: input.substring(start, end) });
      i = range.end + 1;
    }
    return ranges;
  }
  function replaceVariablesMatches(input, replacer) {
    const matches = getVariablesMatches(input);
    const matchesCount = matches.length;
    if (matchesCount === 0) {
      return input;
    }
    const inputLength = input.length;
    const replacements = matches.map((m) => replacer(m.value));
    const parts = [];
    parts.push(input.substring(0, matches[0].start));
    for (let i = 0; i < matchesCount; i++) {
      parts.push(replacements[i]);
      const start = matches[i].end;
      const end = i < matchesCount - 1 ? matches[i + 1].start : inputLength;
      parts.push(input.substring(start, end));
    }
    return parts.join("");
  }
  function getVariableNameAndFallback(match) {
    const commaIndex = match.indexOf(",");
    let name;
    let fallback;
    if (commaIndex >= 0) {
      name = match.substring(4, commaIndex).trim();
      fallback = match.substring(commaIndex + 1, match.length - 1).trim();
    } else {
      name = match.substring(4, match.length - 1).trim();
      fallback = "";
    }
    return { name, fallback };
  }
  function replaceCSSVariablesNames(value, nameReplacer, fallbackReplacer) {
    const matchReplacer = (match) => {
      const { name, fallback } = getVariableNameAndFallback(match);
      const newName = nameReplacer(name);
      if (!fallback) {
        return `var(${newName})`;
      }
      let newFallback;
      if (isVarDependant(fallback)) {
        newFallback = replaceCSSVariablesNames(fallback, nameReplacer, fallbackReplacer);
      } else if (fallbackReplacer) {
        newFallback = fallbackReplacer(fallback);
      } else {
        newFallback = fallback;
      }
      return `var(${newName}, ${newFallback})`;
    };
    return replaceVariablesMatches(value, matchReplacer);
  }
  function iterateVarDependencies(value, iterator) {
    replaceCSSVariablesNames(value, (varName) => {
      iterator(varName);
      return varName;
    });
  }
  function wrapBgColorVariableName(name) {
    return `--pxlbsadminify-bg${name}`;
  }
  function wrapTextColorVariableName(name) {
    return `--pxlbsadminify-text${name}`;
  }
  function wrapBorderColorVariableName(name) {
    return `--pxlbsadminify-border${name}`;
  }
  function wrapBgImgVariableName(name) {
    return `--pxlbsadminify-bgimg${name}`;
  }
  function isVariable(property) {
    return property.startsWith("--");
  }
  function isVarDependant(value) {
    return value.includes("var(");
  }
  function isConstructedColorVar(value) {
    return value.match(/^\s*(rgb|hsl)a?\(/);
  }
  function isTextColorProperty(property) {
    return property === "color" || property === "caret-color" || property === "-webkit-text-fill-color";
  }
  var rawValueRegex = /^\d{1,3}, ?\d{1,3}, ?\d{1,3}$/;
  function parseRawValue(color) {
    if (rawValueRegex.test(color)) {
      const splitted = color.split(",");
      let resultInRGB = "rgb(";
      splitted.forEach((number) => {
        resultInRGB += `${number.trim()}, `;
      });
      resultInRGB = resultInRGB.substring(0, resultInRGB.length - 2);
      resultInRGB += ")";
      return { isRaw: true, color: resultInRGB };
    }
    return { isRaw: false, color };
  }
  function handleRawValue(color, theme, modifyFunction) {
    const { isRaw, color: newColor } = parseRawValue(color);
    const rgb = parseColorWithCache(newColor);
    if (rgb) {
      const outputColor = modifyFunction(rgb, theme);
      if (isRaw) {
        const outputInRGB = parseColorWithCache(outputColor);
        return outputInRGB ? `${outputInRGB.r}, ${outputInRGB.g}, ${outputInRGB.b}` : outputColor;
      }
      return outputColor;
    }
    return newColor;
  }
  function tryModifyBgColor(color, theme) {
    return handleRawValue(color, theme, modifyBackgroundColor);
  }
  function tryModifyTextColor(color, theme) {
    return handleRawValue(color, theme, modifyForegroundColor);
  }
  function tryModifyBorderColor(color, theme) {
    return handleRawValue(color, theme, modifyBorderColor);
  }
  function insertVarValues(source, varValues, stack = /* @__PURE__ */ new Set()) {
    let containsUnresolvedVar = false;
    const matchReplacer = (match) => {
      const { name, fallback } = getVariableNameAndFallback(match);
      if (stack.has(name)) {
        containsUnresolvedVar = true;
        return null;
      }
      stack.add(name);
      const varValue = varValues.get(name) || fallback;
      let inserted = null;
      if (varValue) {
        if (isVarDependant(varValue)) {
          inserted = insertVarValues(varValue, varValues, stack);
        } else {
          inserted = varValue;
        }
      }
      if (!inserted) {
        containsUnresolvedVar = true;
        return null;
      }
      return inserted;
    };
    const replaced = replaceVariablesMatches(source, matchReplacer);
    if (containsUnresolvedVar) {
      return null;
    }
    return replaced;
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/inline-style.js
  var overrides = {
    "background-color": {
      customProp: "--pxlbsadminify-inline-bgcolor",
      cssProp: "background-color",
      dataAttr: "data-pxlbsadminify-inline-bgcolor"
    },
    "background-image": {
      customProp: "--pxlbsadminify-inline-bgimage",
      cssProp: "background-image",
      dataAttr: "data-pxlbsadminify-inline-bgimage"
    },
    "border-color": {
      customProp: "--pxlbsadminify-inline-border",
      cssProp: "border-color",
      dataAttr: "data-pxlbsadminify-inline-border"
    },
    "border-bottom-color": {
      customProp: "--pxlbsadminify-inline-border-bottom",
      cssProp: "border-bottom-color",
      dataAttr: "data-pxlbsadminify-inline-border-bottom"
    },
    "border-left-color": {
      customProp: "--pxlbsadminify-inline-border-left",
      cssProp: "border-left-color",
      dataAttr: "data-pxlbsadminify-inline-border-left"
    },
    "border-right-color": {
      customProp: "--pxlbsadminify-inline-border-right",
      cssProp: "border-right-color",
      dataAttr: "data-pxlbsadminify-inline-border-right"
    },
    "border-top-color": {
      customProp: "--pxlbsadminify-inline-border-top",
      cssProp: "border-top-color",
      dataAttr: "data-pxlbsadminify-inline-border-top"
    },
    "box-shadow": {
      customProp: "--pxlbsadminify-inline-boxshadow",
      cssProp: "box-shadow",
      dataAttr: "data-pxlbsadminify-inline-boxshadow"
    },
    color: {
      customProp: "--pxlbsadminify-inline-color",
      cssProp: "color",
      dataAttr: "data-pxlbsadminify-inline-color"
    },
    fill: {
      customProp: "--pxlbsadminify-inline-fill",
      cssProp: "fill",
      dataAttr: "data-pxlbsadminify-inline-fill"
    },
    stroke: {
      customProp: "--pxlbsadminify-inline-stroke",
      cssProp: "stroke",
      dataAttr: "data-pxlbsadminify-inline-stroke"
    },
    "outline-color": {
      customProp: "--pxlbsadminify-inline-outline",
      cssProp: "outline-color",
      dataAttr: "data-pxlbsadminify-inline-outline"
    },
    "stop-color": {
      customProp: "--pxlbsadminify-inline-stopcolor",
      cssProp: "stop-color",
      dataAttr: "data-pxlbsadminify-inline-stopcolor"
    }
  };
  var overridesList = Object.values(overrides);
  var normalizedPropList = {};
  overridesList.forEach(({ cssProp, customProp }) => normalizedPropList[customProp] = cssProp);
  var INLINE_STYLE_ATTRS = ["style", "fill", "stop-color", "stroke", "bgcolor", "color"];
  var INLINE_STYLE_SELECTOR = INLINE_STYLE_ATTRS.map((attr) => `[${attr}]`).join(", ");
  function getInlineOverrideStyle() {
    return overridesList.map(({ dataAttr, customProp, cssProp }) => {
      return [`[${dataAttr}] {`, `  ${cssProp}: var(${customProp}) !important;`, "}"].join(
        "\n"
      );
    }).join("\n");
  }
  var inlineStyleCache = /* @__PURE__ */ new WeakMap();
  var filterProps = ["brightness", "contrast", "grayscale", "sepia", "mode"];
  function getInlineStyleCacheKey(el, theme) {
    return INLINE_STYLE_ATTRS.map((attr) => `${attr}="${el.getAttribute(attr)}"`).concat(filterProps.map((prop) => `${prop}="${theme[prop]}"`)).join(" ");
  }
  function overrideInlineStyle(element, theme, ignoreInlineSelectors, ignoreImageSelectors) {
    const cacheKey = getInlineStyleCacheKey(element, theme);
    if (cacheKey === inlineStyleCache.get(element)) {
      return;
    }
    const unsetProps = new Set(Object.keys(overrides));
    function setCustomProp(targetCSSProp, modifierCSSProp, cssVal) {
      const isPropertyVariable = targetCSSProp.startsWith("--");
      const { customProp, dataAttr } = isPropertyVariable ? {} : overrides[targetCSSProp];
      const mod = getModifiableCSSDeclaration(
        modifierCSSProp,
        cssVal,
        {
          style: element.style
        },
        variablesStore,
        ignoreImageSelectors,
        null
      );
      if (!mod) {
        return;
      }
      let value = mod.value;
      if (typeof value === "function") {
        value = value(theme);
      }
      if (isPropertyVariable && typeof value === "object") {
        const typedValue = value;
        typedValue.declarations.forEach(({ property, value: value2 }) => {
          !(value2 instanceof Promise) && element.style.setProperty(property, value2);
        });
      } else {
        element.style.setProperty(customProp, value);
        if (!element.hasAttribute(dataAttr)) {
          element.setAttribute(dataAttr, "");
        }
        unsetProps.delete(targetCSSProp);
      }
    }
    if (ignoreInlineSelectors.length > 0) {
      if (shouldIgnoreInlineStyle(element, ignoreInlineSelectors)) {
        unsetProps.forEach((cssProp) => {
          element.removeAttribute(overrides[cssProp].dataAttr);
        });
        return;
      }
    }
    if (element.hasAttribute("bgcolor")) {
      let value = element.getAttribute("bgcolor");
      if (value.match(/^[0-9a-f]{3}$/i) || value.match(/^[0-9a-f]{6}$/i)) {
        value = `#${value}`;
      }
      setCustomProp("background-color", "background-color", value);
    }
    if (element.hasAttribute("color") && element.rel !== "mask-icon") {
      let value = element.getAttribute("color");
      if (value.match(/^[0-9a-f]{3}$/i) || value.match(/^[0-9a-f]{6}$/i)) {
        value = `#${value}`;
      }
      setCustomProp("color", "color", value);
    }
    if (element instanceof SVGElement) {
      if (element.hasAttribute("fill")) {
        const SMALL_SVG_LIMIT = 32;
        const value = element.getAttribute("fill");
        if (value !== "none") {
          if (!(element instanceof SVGTextElement)) {
            const handleSVGElement = () => {
              const { width, height } = element.getBoundingClientRect();
              const isBg = width > SMALL_SVG_LIMIT || height > SMALL_SVG_LIMIT;
              setCustomProp("fill", isBg ? "background-color" : "color", value);
            };
            if (isReadyStateComplete()) {
              handleSVGElement();
            } else {
              addReadyStateCompleteListener2(handleSVGElement);
            }
          } else {
            setCustomProp("fill", "color", value);
          }
        }
      }
      if (element.hasAttribute("stop-color")) {
        setCustomProp("stop-color", "background-color", element.getAttribute("stop-color"));
      }
    }
    if (element.hasAttribute("stroke")) {
      const value = element.getAttribute("stroke");
      setCustomProp(
        "stroke",
        element instanceof SVGLineElement || element instanceof SVGTextElement ? "border-color" : "color",
        value
      );
    }
    element.style && iterateCSSDeclarations(element.style, (property, value) => {
      if (property === "background-image" && value.includes("url")) {
        return;
      }
      if (overrides.hasOwnProperty(property) || property.startsWith("--") && !normalizedPropList[property]) {
        setCustomProp(property, property, value);
      } else {
        const overridenProp = normalizedPropList[property];
        if (overridenProp && !element.style.getPropertyValue(overridenProp) && !element.hasAttribute(overridenProp)) {
          if (overridenProp === "background-color" && element.hasAttribute("bgcolor")) {
            return;
          }
          element.style.setProperty(property, "");
        }
      }
    });
    if (element.style && element instanceof SVGTextElement && element.style.fill) {
      setCustomProp("fill", "color", element.style.getPropertyValue("fill"));
    }
    forEach(unsetProps, (cssProp) => {
      element.removeAttribute(overrides[cssProp].dataAttr);
    });
    inlineStyleCache.set(element, getInlineStyleCacheKey(element, theme));
  }
  var treeObservers = /* @__PURE__ */ new Map();
  var attrObservers = /* @__PURE__ */ new Map();
  function stopWatchingForInlineStyles() {
    treeObservers.forEach((o) => o.disconnect());
    attrObservers.forEach((o) => o.disconnect());
    treeObservers.clear();
    attrObservers.clear();
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/stylesheet-modifier.js
  var themeCacheKeys2 = [
    "mode",
    "brightness",
    "contrast",
    "grayscale",
    "sepia",
    "darkSchemeBackgroundColor",
    "darkSchemeTextColor",
    "lightSchemeBackgroundColor",
    "lightSchemeTextColor"
  ];
  function getThemeKey(theme) {
    let resultKey = "";
    themeCacheKeys2.forEach((key) => {
      resultKey += `${key}:${theme[key]};`;
    });
    return resultKey;
  }
  var asyncQueue = createAsyncTasksQueue();
  function createStyleSheetModifier() {
    let renderId = 0;
    const rulesTextCache = /* @__PURE__ */ new Set();
    const rulesModCache = /* @__PURE__ */ new Map();
    const varTypeChangeCleaners = /* @__PURE__ */ new Set();
    let prevFilterKey = null;
    let hasNonLoadedLink = false;
    let wasRebuilt = false;
    function shouldRebuildStyle() {
      return hasNonLoadedLink && !wasRebuilt;
    }
    function modifySheet(options) {
      const rules = options.sourceCSSRules;
      const { theme, ignoreImageAnalysis, force, prepareSheet, isAsyncCancelled } = options;
      let rulesChanged = rulesModCache.size === 0;
      const notFoundCacheKeys = new Set(rulesModCache.keys());
      const themeKey = getThemeKey(theme);
      const themeChanged = themeKey !== prevFilterKey;
      if (hasNonLoadedLink) {
        wasRebuilt = true;
      }
      const modRules = [];
      iterateCSSRules(
        rules,
        (rule) => {
          let cssText = rule.cssText;
          let textDiffersFromPrev = false;
          notFoundCacheKeys.delete(cssText);
          if (rule.parentRule instanceof CSSMediaRule) {
            cssText += `;${rule.parentRule.media.mediaText}`;
          }
          if (isLayerRule(rule.parentRule)) {
            cssText += `;@layer ${rule.parentRule.name}`;
          }
          if (!rulesTextCache.has(cssText)) {
            rulesTextCache.add(cssText);
            textDiffersFromPrev = true;
          }
          if (textDiffersFromPrev) {
            rulesChanged = true;
          } else {
            modRules.push(rulesModCache.get(cssText));
            return;
          }
          if (rule.style.all === "revert") {
            return;
          }
          const modDecs = [];
          rule.style && iterateCSSDeclarations(rule.style, (property, value) => {
            const mod = getModifiableCSSDeclaration(
              property,
              value,
              rule,
              variablesStore,
              ignoreImageAnalysis,
              isAsyncCancelled
            );
            if (mod) {
              modDecs.push(mod);
            }
          });
          let modRule = null;
          if (modDecs.length > 0) {
            const parentRule = rule.parentRule;
            modRule = {
              selector: rule.selectorText,
              declarations: modDecs,
              parentRule
            };
            modRules.push(modRule);
          }
          rulesModCache.set(cssText, modRule);
        },
        () => {
          hasNonLoadedLink = true;
        }
      );
      notFoundCacheKeys.forEach((key) => {
        rulesTextCache.delete(key);
        rulesModCache.delete(key);
      });
      prevFilterKey = themeKey;
      if (!force && !rulesChanged && !themeChanged) {
        return;
      }
      renderId++;
      function setRule(target, index, rule) {
        const { selector, declarations } = rule;
        const getDeclarationText = (dec) => {
          const { property, value, important, sourceValue } = dec;
          return `${property}: ${value == null ? sourceValue : value}${important ? " !important" : ""};`;
        };
        let cssRulesText = "";
        declarations.forEach((declarations2) => {
          cssRulesText += `${getDeclarationText(declarations2)} `;
        });
        const ruleText = `${selector} { ${cssRulesText} }`;
        target.insertRule(ruleText, index);
      }
      const asyncDeclarations = /* @__PURE__ */ new Map();
      const varDeclarations = /* @__PURE__ */ new Map();
      let asyncDeclarationCounter = 0;
      let varDeclarationCounter = 0;
      const rootReadyGroup = { rule: null, rules: [], isGroup: true };
      const groupRefs = /* @__PURE__ */ new WeakMap();
      function getGroup(rule) {
        if (rule == null) {
          return rootReadyGroup;
        }
        if (groupRefs.has(rule)) {
          return groupRefs.get(rule);
        }
        const group = { rule, rules: [], isGroup: true };
        groupRefs.set(rule, group);
        const parentGroup = getGroup(rule.parentRule);
        parentGroup.rules.push(group);
        return group;
      }
      varTypeChangeCleaners.forEach((clear) => clear());
      varTypeChangeCleaners.clear();
      modRules.filter((r) => r).forEach(({ selector, declarations, parentRule }) => {
        const group = getGroup(parentRule);
        const readyStyleRule = { selector, declarations: [], isGroup: false };
        const readyDeclarations = readyStyleRule.declarations;
        group.rules.push(readyStyleRule);
        function handleAsyncDeclaration(property, modified, important, sourceValue) {
          var _a;
          const asyncKey = ++asyncDeclarationCounter;
          const asyncDeclaration = {
            property,
            value: (_a = modified.interim) != null ? _a : null,
            important,
            asyncKey,
            sourceValue
          };
          readyDeclarations.push(asyncDeclaration);
          const currentRenderId = renderId;
          modified.then((asyncValue) => {
            if (!asyncValue || isAsyncCancelled() || currentRenderId !== renderId) {
              return;
            }
            asyncDeclaration.value = asyncValue;
            asyncQueue.add(() => {
              if (isAsyncCancelled() || currentRenderId !== renderId) {
                return;
              }
              rebuildAsyncRule(asyncKey);
            });
          });
        }
        function handleVarDeclarations(property, modified, important, sourceValue) {
          const { declarations: varDecs, onTypeChange } = modified;
          const varKey = ++varDeclarationCounter;
          const currentRenderId = renderId;
          const initialIndex = readyDeclarations.length;
          let oldDecs = [];
          if (varDecs.length === 0) {
            const tempDec = {
              property,
              value: sourceValue,
              important,
              sourceValue,
              varKey
            };
            readyDeclarations.push(tempDec);
            oldDecs = [tempDec];
          }
          varDecs.forEach((mod) => {
            if (mod.value instanceof Promise) {
              handleAsyncDeclaration(mod.property, mod.value, important, sourceValue);
            } else {
              const readyDec = {
                property: mod.property,
                value: mod.value,
                important,
                sourceValue,
                varKey
              };
              readyDeclarations.push(readyDec);
              oldDecs.push(readyDec);
            }
          });
          onTypeChange.addListener((newDecs) => {
            if (isAsyncCancelled() || currentRenderId !== renderId) {
              return;
            }
            const readyVarDecs = newDecs.map((mod) => {
              return {
                property: mod.property,
                value: mod.value,
                important,
                sourceValue,
                varKey
              };
            });
            const index = readyDeclarations.indexOf(oldDecs[0], initialIndex);
            readyDeclarations.splice(index, oldDecs.length, ...readyVarDecs);
            oldDecs = readyVarDecs;
            rebuildVarRule(varKey);
          });
          varTypeChangeCleaners.add(() => onTypeChange.removeListeners());
        }
        declarations.forEach(({ property, value, important, sourceValue }) => {
          if (typeof value === "function") {
            const modified = value(theme);
            if (modified instanceof Promise) {
              handleAsyncDeclaration(property, modified, important, sourceValue);
            } else if (property.startsWith("--")) {
              handleVarDeclarations(property, modified, important, sourceValue);
            } else {
              readyDeclarations.push({
                property,
                value: modified,
                important,
                sourceValue
              });
            }
          } else {
            readyDeclarations.push({ property, value, important, sourceValue });
          }
        });
      });
      const sheet = prepareSheet();
      function buildStyleSheet() {
        function createTarget(group, parent) {
          const { rule } = group;
          if (rule instanceof CSSMediaRule) {
            const { media } = rule;
            const index = parent.cssRules.length;
            parent.insertRule(`@media ${media.mediaText} {}`, index);
            return parent.cssRules[index];
          }
          if (isLayerRule(rule)) {
            const index = parent.cssRules.length;
            parent.insertRule(`@layer ${rule.name} {}`, index);
            return parent.cssRules[index];
          }
          return parent;
        }
        function iterateReadyRules(group, target, styleIterator) {
          group.rules.forEach((r) => {
            if (r.isGroup) {
              const t = createTarget(r, target);
              iterateReadyRules(r, t, styleIterator);
            } else {
              styleIterator(r, target);
            }
          });
        }
        iterateReadyRules(rootReadyGroup, sheet, (rule, target) => {
          const index = target.cssRules.length;
          rule.declarations.forEach(({ asyncKey, varKey }) => {
            if (asyncKey != null) {
              asyncDeclarations.set(asyncKey, { rule, target, index });
            }
            if (varKey != null) {
              varDeclarations.set(varKey, { rule, target, index });
            }
          });
          setRule(target, index, rule);
        });
      }
      function rebuildAsyncRule(key) {
        const { rule, target, index } = asyncDeclarations.get(key);
        target.deleteRule(index);
        setRule(target, index, rule);
        asyncDeclarations.delete(key);
      }
      function rebuildVarRule(key) {
        const { rule, target, index } = varDeclarations.get(key);
        target.deleteRule(index);
        setRule(target, index, rule);
      }
      buildStyleSheet();
    }
    return { modifySheet, shouldRebuildStyle };
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/style-manager.js
  var rejectorsForLoadingLinks = /* @__PURE__ */ new Map();
  var STYLE_SELECTOR = 'style, link[rel*="stylesheet" i]:not([disabled])';
  var loadingLinkCounter = 0;
  function isFontsGoogleApiStyle(element) {
    if (!element.href) {
      return false;
    }
    try {
      const elementURL = new URL(element.href);
      return elementURL.hostname === "fonts.googleapis.com";
    } catch (err) {
      return false;
    }
  }
  function shouldManageStyle(element) {
    return (element instanceof HTMLStyleElement || element instanceof SVGStyleElement || element instanceof HTMLLinkElement && Boolean(element.rel) && element.rel.toLowerCase().includes("stylesheet") && Boolean(element.href) && !element.disabled && (isFirefox ? !element.href.startsWith("moz-extension://") : true) && !isFontsGoogleApiStyle(element)) && !element.classList.contains("pxlbsadminify") && element.media.toLowerCase() !== "print" && !element.classList.contains("stylus");
  }
  function getManageableStyles(node, results = [], deep = true) {
    if (shouldManageStyle(node)) {
      results.push(node);
    } else if (node instanceof Element || isShadowDomSupported && node instanceof ShadowRoot || node === document) {
      forEach(
        node.querySelectorAll(STYLE_SELECTOR),
        (style) => getManageableStyles(style, results, false)
      );
      if (deep) {
        iterateShadowHosts(
          node,
          (host) => getManageableStyles(host.shadowRoot, results, false)
        );
      }
    }
    return results;
  }
  var syncStyleSet = /* @__PURE__ */ new WeakSet();
  var corsStyleSet = /* @__PURE__ */ new WeakSet();
  function manageStyle(element, { update, loadingStart, loadingEnd }) {
    const prevStyles = [];
    let next = element;
    while ((next = next.nextElementSibling) && next.matches(".pxlbsadminify")) {
      prevStyles.push(next);
    }
    let corsCopy = prevStyles.find((el) => el.matches(".pxlbsadminify--cors") && !corsStyleSet.has(el)) || null;
    let syncStyle = prevStyles.find((el) => el.matches(".pxlbsadminify--sync") && !syncStyleSet.has(el)) || null;
    let corsCopyPositionWatcher = null;
    let syncStylePositionWatcher = null;
    let cancelAsyncOperations = false;
    let isOverrideEmpty = true;
    const sheetModifier = createStyleSheetModifier();
    const observer = new MutationObserver(() => {
      update();
    });
    const observerOptions = {
      attributes: true,
      childList: true,
      subtree: true,
      characterData: true
    };
    function containsCSSImport() {
      return element instanceof HTMLStyleElement && element.textContent.trim().match(cssImportRegex);
    }
    function hasImports(cssRules, checkCrossOrigin) {
      let result = false;
      if (cssRules) {
        let rule;
        cssRulesLoop: for (let i = 0, len = cssRules.length; i < len; i++) {
          rule = cssRules[i];
          if (rule.href) {
            if (checkCrossOrigin) {
              if (!rule.href.startsWith("https://fonts.googleapis.com/") && rule.href.startsWith("http") && !rule.href.startsWith(location.origin)) {
                result = true;
                break cssRulesLoop;
              }
            } else {
              result = true;
              break cssRulesLoop;
            }
          }
        }
      }
      return result;
    }
    function getRulesSync() {
      if (corsCopy) {
        return corsCopy.sheet.cssRules;
      }
      if (containsCSSImport()) {
        return null;
      }
      const cssRules = safeGetSheetRules();
      if (element instanceof HTMLLinkElement && !isRelativeHrefOnAbsolutePath(element.href) && hasImports(cssRules, false)) {
        return null;
      }
      if (hasImports(cssRules, true)) {
        return null;
      }
      return cssRules;
    }
    function insertStyle() {
      if (corsCopy) {
        if (element.nextSibling !== corsCopy) {
          element.parentNode.insertBefore(corsCopy, element.nextSibling);
        }
        if (corsCopy.nextSibling !== syncStyle) {
          element.parentNode.insertBefore(syncStyle, corsCopy.nextSibling);
        }
      } else if (element.nextSibling !== syncStyle) {
        element.parentNode.insertBefore(syncStyle, element.nextSibling);
      }
    }
    function createSyncStyle() {
      syncStyle = element instanceof SVGStyleElement ? document.createElementNS("http://www.w3.org/2000/svg", "style") : document.createElement("style");
      syncStyle.classList.add("pxlbsadminify");
      syncStyle.classList.add("pxlbsadminify--sync");
      syncStyle.media = "screen";
      if (element.title) {
        syncStyle.title = element.title;
      }
      syncStyleSet.add(syncStyle);
    }
    let isLoadingRules = false;
    let wasLoadingError = false;
    const loadingLinkId = ++loadingLinkCounter;
    async function getRulesAsync() {
      let cssText;
      let cssBasePath;
      if (element instanceof HTMLLinkElement) {
        let [cssRules, accessError] = getRulesOrError();
        if (accessError) {
        }
        if (isSafari && !element.sheet || !isSafari && !cssRules && !accessError || isStillLoadingError(accessError)) {
          try {
            await linkLoading(element, loadingLinkId);
          } catch (err) {
            wasLoadingError = true;
          }
          if (cancelAsyncOperations) {
            return null;
          }
          [cssRules, accessError] = getRulesOrError();
          if (accessError) {
          }
        }
        if (cssRules) {
          if (!hasImports(cssRules, false)) {
            return cssRules;
          }
        }
      } else if (containsCSSImport()) {
        cssText = element.textContent.trim();
        cssBasePath = getCSSBaseBath(location.href);
      } else {
        return null;
      }
      if (cssText) {
        try {
          const fullCSSText = await replaceCSSImports(cssText, cssBasePath);
          corsCopy = createCORSCopy(element, fullCSSText);
        } catch (err) {
        }
        if (corsCopy) {
          corsCopyPositionWatcher = watchForNodePosition(corsCopy, "prev-sibling");
          return corsCopy.sheet.cssRules;
        }
      }
      return null;
    }
    function details(options) {
      const rules = getRulesSync();
      if (!rules) {
        if (options.secondRound) {
          return null;
        }
        if (isLoadingRules || wasLoadingError) {
          return null;
        }
        isLoadingRules = true;
        loadingStart();
        getRulesAsync().then((results) => {
          isLoadingRules = false;
          loadingEnd();
          if (results) {
            update();
          }
        }).catch((err) => {
          isLoadingRules = false;
          loadingEnd();
        });
        return null;
      }
      return { rules };
    }
    let forceRenderStyle = false;
    function render(theme, ignoreImageAnalysis) {
      const rules = getRulesSync();
      if (!rules) {
        return;
      }
      cancelAsyncOperations = false;
      function removeCSSRulesFromSheet(sheet) {
        if (!sheet) {
          return;
        }
        for (let i = sheet.cssRules.length - 1; i >= 0; i--) {
          sheet.deleteRule(i);
        }
      }
      function prepareOverridesSheet() {
        if (!syncStyle) {
          createSyncStyle();
        }
        syncStylePositionWatcher && syncStylePositionWatcher.stop();
        insertStyle();
        if (syncStyle.sheet == null) {
          syncStyle.textContent = "";
        }
        const sheet = syncStyle.sheet;
        removeCSSRulesFromSheet(sheet);
        if (syncStylePositionWatcher) {
          syncStylePositionWatcher.run();
        } else {
          syncStylePositionWatcher = watchForNodePosition(syncStyle, "prev-sibling", () => {
            forceRenderStyle = true;
            buildOverrides();
          });
        }
        return syncStyle.sheet;
      }
      function buildOverrides() {
        const force = forceRenderStyle;
        forceRenderStyle = false;
        sheetModifier.modifySheet({
          prepareSheet: prepareOverridesSheet,
          sourceCSSRules: rules,
          theme,
          ignoreImageAnalysis,
          force,
          isAsyncCancelled: () => cancelAsyncOperations
        });
        isOverrideEmpty = syncStyle.sheet.cssRules.length === 0;
        if (sheetModifier.shouldRebuildStyle()) {
          addReadyStateCompleteListener(() => update());
        }
      }
      buildOverrides();
    }
    function getRulesOrError() {
      try {
        if (element.sheet == null) {
          return [null, null];
        }
        return [element.sheet.cssRules, null];
      } catch (err) {
        return [null, err];
      }
    }
    function isStillLoadingError(error) {
      return error && error.message && error.message.includes("loading");
    }
    function safeGetSheetRules() {
      const [cssRules, err] = getRulesOrError();
      if (err) {
        return null;
      }
      return cssRules;
    }
    function watchForSheetChanges() {
      watchForSheetChangesUsingProxy();
    }
    let rulesCheckFrameId = null;
    function stopWatchingForSheetChangesUsingRAF() {
      cancelAnimationFrame(rulesCheckFrameId);
    }
    let areSheetChangesPending = false;
    function onSheetChange() {
      canOptimizeUsingProxy = true;
      stopWatchingForSheetChangesUsingRAF();
      if (areSheetChangesPending) {
        return;
      }
      function handleSheetChanges() {
        areSheetChangesPending = false;
        if (cancelAsyncOperations) {
          return;
        }
        update();
      }
      areSheetChangesPending = true;
      if (typeof queueMicrotask === "function") {
        queueMicrotask(handleSheetChanges);
      } else {
        requestAnimationFrame(handleSheetChanges);
      }
    }
    function watchForSheetChangesUsingProxy() {
      element.addEventListener("__adminify__updateSheet", onSheetChange, {
        passive: true
      });
    }
    function stopWatchingForSheetChangesUsingProxy() {
      element.removeEventListener("__adminify__updateSheet", onSheetChange);
    }
    function stopWatchingForSheetChanges() {
      stopWatchingForSheetChangesUsingProxy();
      stopWatchingForSheetChangesUsingRAF();
    }
    function pause() {
      observer.disconnect();
      cancelAsyncOperations = true;
      corsCopyPositionWatcher && corsCopyPositionWatcher.stop();
      syncStylePositionWatcher && syncStylePositionWatcher.stop();
      stopWatchingForSheetChanges();
    }
    function destroy() {
      pause();
      removeNode(corsCopy);
      removeNode(syncStyle);
      loadingEnd();
      if (rejectorsForLoadingLinks.has(loadingLinkId)) {
        const reject = rejectorsForLoadingLinks.get(loadingLinkId);
        rejectorsForLoadingLinks.delete(loadingLinkId);
        reject && reject();
      }
    }
    function watch() {
      observer.observe(element, observerOptions);
      if (element instanceof HTMLStyleElement) {
        watchForSheetChanges();
      }
    }
    const maxMoveCount = 10;
    let moveCount = 0;
    function restore() {
      if (!syncStyle) {
        return;
      }
      moveCount++;
      if (moveCount > maxMoveCount) {
        return;
      }
      insertStyle();
      corsCopyPositionWatcher && corsCopyPositionWatcher.skip();
      syncStylePositionWatcher && syncStylePositionWatcher.skip();
      if (!isOverrideEmpty) {
        forceRenderStyle = true;
        update();
      }
    }
    return {
      details,
      render,
      pause,
      destroy,
      watch,
      restore
    };
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/watch.js
  var observers = [];
  var observedRoots;
  var elementsDefinitionCallback;
  var undefinedGroups = /* @__PURE__ */ new Map();
  function resetObservers() {
    observers.forEach((o) => o.disconnect());
    observers.splice(0, observers.length);
    observedRoots = /* @__PURE__ */ new WeakSet();
  }
  function handleIsDefined(e) {
    canOptimizeUsingProxy = true;
    const tag = e.detail.tag;
    ASSERT("handleIsDefined() expects lower-case node names", () => tag.toLowerCase() === tag);
    definedCustomElements.add(tag);
    if (resolvers.has(tag)) {
      const r = resolvers.get(tag);
      resolvers.delete(tag);
      r.forEach((r2) => r2());
    }
  }
  function unsubscribeFromDefineCustomElements() {
    elementsDefinitionCallback = null;
    undefinedGroups.clear();
    document.removeEventListener("__adminify__isDefined", handleIsDefined);
  }
  function stopWatchingForStyleChanges() {
    resetObservers();
    unsubscribeFromDefineCustomElements();
  }

  // dev/admin/modules/light-dark-mode/engine/src/inject/dynamic-theme/index.js
  var filter = DEFAULT_THEME;
  var fixes = null;
  var isIFrame = null;
  var styleManagers = /* @__PURE__ */ new Map();
  var ignoredImageAnalysisSelectors = [];
  var ignoredInlineSelectors = [];
  var adoptedStyleManagers = [];
  function createOrUpdateStyle(className, root = document.head || document) {
    let element = root.querySelector(`.${className}`);
    if (!element) {
      element = document.createElement("style");
      element.classList.add("pxlbsadminify");
      element.classList.add(className);
      element.media = "screen";
      element.textContent = "";
    }
    return element;
  }
  var nodePositionWatchers = /* @__PURE__ */ new Map();
  function setupNodePositionWatcher(node, alias) {
    nodePositionWatchers.has(alias) && nodePositionWatchers.get(alias).stop();
    nodePositionWatchers.set(alias, watchForNodePosition(node, "head"));
  }
  function createStaticStyleOverrides() {
    const fallbackStyle = createOrUpdateStyle("pxlbsadminify--fallback", document);
    fallbackStyle.textContent = getModifiedFallbackStyle(filter, { strict: true });
    document.head.insertBefore(fallbackStyle, document.head.firstChild);
    setupNodePositionWatcher(fallbackStyle, "fallback");
    const userAgentStyle = createOrUpdateStyle("pxlbsadminify--user-agent");
    userAgentStyle.textContent = getModifiedUserAgentStyle(
      filter,
      isIFrame,
      filter.styleSystemControls
    );
    document.head.insertBefore(userAgentStyle, fallbackStyle.nextSibling);
    setupNodePositionWatcher(userAgentStyle, "user-agent");
    const textStyle = createOrUpdateStyle("pxlbsadminify--text");
    if (filter.useFont || filter.textStroke > 0) {
      textStyle.textContent = createTextStyle(filter);
    } else {
      textStyle.textContent = "";
    }
    document.head.insertBefore(textStyle, fallbackStyle.nextSibling);
    setupNodePositionWatcher(textStyle, "text");
    const invertStyle = createOrUpdateStyle("pxlbsadminify--invert");
    if (fixes && Array.isArray(fixes.invert) && fixes.invert.length > 0) {
      invertStyle.textContent = [
        `${fixes.invert.join(", ")} {`,
        `    filter: ${getCSSFilterValue({
          ...filter,
          contrast: filter.mode === 0 ? filter.contrast : clamp(filter.contrast - 10, 0, 100)
        })} !important;`,
        "}"
      ].join("\n");
    } else {
      invertStyle.textContent = "";
    }
    document.head.insertBefore(invertStyle, textStyle.nextSibling);
    setupNodePositionWatcher(invertStyle, "invert");
    const inlineStyle = createOrUpdateStyle("pxlbsadminify--inline");
    inlineStyle.textContent = getInlineOverrideStyle();
    document.head.insertBefore(inlineStyle, invertStyle.nextSibling);
    setupNodePositionWatcher(inlineStyle, "inline");
    const overrideStyle = createOrUpdateStyle("pxlbsadminify--override");
    overrideStyle.textContent = fixes && fixes.css ? replaceCSSTemplates(fixes.css) : "";
    document.head.appendChild(overrideStyle);
    setupNodePositionWatcher(overrideStyle, "override");
    const variableStyle = createOrUpdateStyle("pxlbsadminify--variables");
    const selectionColors = getSelectionColor(filter);
    const {
      darkSchemeBackgroundColor,
      darkSchemeTextColor,
      lightSchemeBackgroundColor,
      lightSchemeTextColor,
      mode
    } = filter;
    let schemeBackgroundColor = mode === 0 ? lightSchemeBackgroundColor : darkSchemeBackgroundColor;
    let schemeTextColor = mode === 0 ? lightSchemeTextColor : darkSchemeTextColor;
    schemeBackgroundColor = modifyBackgroundColor(
      parseColorWithCache(schemeBackgroundColor),
      filter
    );
    schemeTextColor = modifyForegroundColor(parseColorWithCache(schemeTextColor), filter);
    variableStyle.textContent = [
      `:root {`,
      `   --pxlbsadminify-neutral-background: ${schemeBackgroundColor};`,
      `   --pxlbsadminify-neutral-text: ${schemeTextColor};`,
      `   --pxlbsadminify-selection-background: ${selectionColors.backgroundColorSelection};`,
      `   --pxlbsadminify-selection-text: ${selectionColors.foregroundColorSelection};`,
      `}`
    ].join("\n");
    document.head.insertBefore(variableStyle, inlineStyle.nextSibling);
    setupNodePositionWatcher(variableStyle, "variables");
    const rootVarsStyle = createOrUpdateStyle("pxlbsadminify--root-vars");
    document.head.insertBefore(rootVarsStyle, variableStyle.nextSibling);
    if (filter.imgGrayscale || filter.videoGrayscale) {
      const adminifyMediaCSS = createOrUpdateStyle("pxlbsadminify--media", document);
      adminifyMediaCSS.textContent = `${filter.imgGrayscale ? `img{filter: grayscale(${filter.imgGrayscalePercent})}` : ""}${filter.videoGrayscale ? `video, .wp-block-embed-youtube, .wp-block-embed[data-title="YouTube"]{filter: grayscale(${filter.videoGrayscalePercent})}` : ""}`;
      document.head.insertBefore(adminifyMediaCSS, rootVarsStyle.nextSibling);
      setupNodePositionWatcher(adminifyMediaCSS, "media");
    }
  }
  function runDynamicStyle() {
    createDynamicStyleOverrides();
  }
  function createThemeAndWatchForUpdates() {
    createStaticStyleOverrides();
    if (!documentIsVisible() && !filter.immediateModify) {
      setDocumentVisibilityListener(runDynamicStyle);
    } else {
      runDynamicStyle();
    }
  }
  function run_createThemeAndWatchForUpdates(config) {
    filter = { ...filter, ...config };
    createThemeAndWatchForUpdates();
  }
  var loadingStylesCounter = 0;
  var loadingStyles = /* @__PURE__ */ new Set();
  function createManager(element) {
    const loadingStyleId = ++loadingStylesCounter;
    function loadingStart() {
      if (!isDOMReady() || !documentIsVisible()) {
        loadingStyles.add(loadingStyleId);
        const fallbackStyle = document.querySelector(".pxlbsadminify--fallback");
        if (!fallbackStyle.textContent) {
          fallbackStyle.textContent = getModifiedFallbackStyle(filter, {
            strict: false
          });
        }
      }
    }
    function loadingEnd() {
      loadingStyles.delete(loadingStyleId);
      if (loadingStyles.size === 0) {
        cleanFallbackStyle();
      }
    }
    function update() {
      const details = manager.details({ secondRound: true });
      if (!details) {
        return;
      }
      variablesStore.addRulesForMatching(details.rules);
      variablesStore.matchVariablesAndDependants();
      manager.render(filter, ignoredImageAnalysisSelectors);
    }
    const manager = manageStyle(element, { update, loadingStart, loadingEnd });
    styleManagers.set(element, manager);
    return manager;
  }
  function createDynamicStyleOverrides() {
    const allStyles = getManageableStyles(document);
    const newManagers = allStyles.filter((style) => !styleManagers.has(style)).map((style) => createManager(style));
    newManagers.map((manager) => manager.details({ secondRound: false })).filter((detail) => detail && detail.rules.length > 0).forEach((detail) => {
      variablesStore.addRulesForMatching(detail.rules);
    });
    variablesStore.matchVariablesAndDependants();
    variablesStore.setOnRootVariableChange(() => {
      const rootVarsStyle2 = createOrUpdateStyle("pxlbsadminify--root-vars");
      variablesStore.putRootVars(rootVarsStyle2, filter);
    });
    const rootVarsStyle = createOrUpdateStyle("pxlbsadminify--root-vars");
    variablesStore.putRootVars(rootVarsStyle, filter);
    styleManagers.forEach((manager) => manager.render(filter, ignoredImageAnalysisSelectors));
    if (loadingStyles.size === 0) {
      cleanFallbackStyle();
    }
    newManagers.forEach((manager) => manager.watch());
    const inlineStyleElements = toArray(document.querySelectorAll(INLINE_STYLE_SELECTOR));
    iterateShadowHosts(document.documentElement, (host) => {
      createShadowStaticStyleOverrides(host.shadowRoot);
      const elements = host.shadowRoot.querySelectorAll(INLINE_STYLE_SELECTOR);
      if (elements.length > 0) {
        push(inlineStyleElements, elements);
      }
    });
    inlineStyleElements.forEach(
      (el) => overrideInlineStyle(el, filter, ignoredInlineSelectors, ignoredImageAnalysisSelectors)
    );
  }
  function cleanFallbackStyle() {
    const fallback = document.querySelector(".pxlbsadminify--fallback");
    if (fallback) {
      fallback.textContent = "";
    }
  }
  function replaceCSSTemplates($cssText) {
    return $cssText.replace(/\${(.+?)}/g, (_, $color) => {
      const color = parseColorWithCache($color);
      if (color) {
        return modifyColor(color, filter);
      }
      return $color;
    });
  }
  function createShadowStaticStyleOverrides(root) {
    const uninit = root.firstChild === null;
    createShadowStaticStyleOverridesInner(root);
    if (uninit) {
      delayedCreateShadowStaticStyleOverrides(root);
    }
  }
  var shadowRootsWithOverrides = /* @__PURE__ */ new Set();
  function createShadowStaticStyleOverridesInner(root) {
    const inlineStyle = createOrUpdateStyle("pxlbsadminify--inline", root);
    inlineStyle.textContent = getInlineOverrideStyle();
    root.insertBefore(inlineStyle, root.firstChild);
    const overrideStyle = createOrUpdateStyle("pxlbsadminify--override", root);
    overrideStyle.textContent = fixes && fixes.css ? replaceCSSTemplates(fixes.css) : "";
    root.insertBefore(overrideStyle, inlineStyle.nextSibling);
    const invertStyle = createOrUpdateStyle("pxlbsadminify--invert", root);
    if (fixes && Array.isArray(fixes.invert) && fixes.invert.length > 0) {
      invertStyle.textContent = [
        `${fixes.invert.join(", ")} {`,
        `    filter: ${getCSSFilterValue({
          ...filter,
          contrast: filter.mode === 0 ? filter.contrast : clamp(filter.contrast - 10, 0, 100)
        })} !important;`,
        "}"
      ].join("\n");
    } else {
      invertStyle.textContent = "";
    }
    root.insertBefore(invertStyle, overrideStyle.nextSibling);
    shadowRootsWithOverrides.add(root);
  }
  function delayedCreateShadowStaticStyleOverrides(root) {
    const observer = new MutationObserver((mutations, observer2) => {
      observer2.disconnect();
      for (const { type, removedNodes } of mutations) {
        if (type === "childList") {
          for (const { nodeName, className } of removedNodes) {
            if (nodeName === "STYLE" && [
              "pxlbsadminify pxlbsadminify--inline",
              "pxlbsadminify pxlbsadminify--override",
              "pxlbsadminify pxlbsadminify--invert"
            ].includes(className)) {
              createShadowStaticStyleOverridesInner(root);
              return;
            }
          }
        }
      }
    });
    observer.observe(root, { childList: true });
  }
  function removeManager(element) {
    const manager = styleManagers.get(element);
    if (manager) {
      manager.destroy();
      styleManagers.delete(element);
    }
  }
  var throttledRenderAllStyles = throttle((callback) => {
    styleManagers.forEach((manager) => manager.render(filter, ignoredImageAnalysisSelectors));
    adoptedStyleManagers.forEach(
      (manager) => manager.render(filter, ignoredImageAnalysisSelectors)
    );
    callback && callback();
  });
  var cancelRendering = function() {
    throttledRenderAllStyles.cancel();
  };
  function removeDynamicTheme() {
    document.documentElement.removeAttribute(`data-pxlbsadminify-mode`);
    document.documentElement.removeAttribute(`data-pxlbsadminify-scheme`);
    cleanDynamicThemeCache();
    removeNode(document.querySelector(".pxlbsadminify--fallback"));
    if (document.head) {
      removeNode(document.head.querySelector(".pxlbsadminify--user-agent"));
      removeNode(document.head.querySelector(".pxlbsadminify--text"));
      removeNode(document.head.querySelector(".pxlbsadminify--invert"));
      removeNode(document.head.querySelector(".pxlbsadminify--inline"));
      removeNode(document.head.querySelector(".pxlbsadminify--override"));
      removeNode(document.head.querySelector(".pxlbsadminify--variables"));
      removeNode(document.head.querySelector(".pxlbsadminify--root-vars"));
      removeNode(document.head.querySelector('meta[name="pxlbsadminify"]'));
    }
    shadowRootsWithOverrides.forEach((root) => {
      removeNode(root.querySelector(".pxlbsadminify--inline"));
      removeNode(root.querySelector(".pxlbsadminify--override"));
    });
    shadowRootsWithOverrides.clear();
    forEach(styleManagers.keys(), (el) => removeManager(el));
    loadingStyles.clear();
  }
  function cleanDynamicThemeCache() {
    variablesStore.clear();
    parsedURLCache.clear();
    removeDocumentVisibilityListener();
    cancelRendering();
    stopWatchingForUpdates();
    cleanModificationCache();
    clearColorCache();
  }
  function stopWatchingForUpdates() {
    styleManagers.forEach((manager) => manager.pause());
    stopStylePositionWatchers();
    stopWatchingForStyleChanges();
    stopWatchingForInlineStyles();
    removeDOMReadyListener(onDOMReady);
    cleanReadyStateCompleteListeners();
  }
  function stopStylePositionWatchers() {
    forEach(nodePositionWatchers.values(), (watcher) => watcher.stop());
    nodePositionWatchers.clear();
  }
  function onDOMReady() {
    if (loadingStyles.size === 0) {
      cleanFallbackStyle();
      return;
    }
  }

  // dev/admin/modules/light-dark-mode/engine/src/main.js
  function run(config) {
    run_createThemeAndWatchForUpdates(config);
  }
  function remove() {
    removeDynamicTheme();
  }

  // dev/admin/modules/light-dark-mode/engine/index.js
  window.AdminifyDarkMode = {
    enable: (config) => run(config),
    disable: () => remove()
  };
})();
