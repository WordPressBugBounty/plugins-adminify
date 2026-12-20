import{r as e}from"./rolldown-runtime-BLXQ4ufn.js";import{i as t}from"./vendor-react-Bss6qGM2.js";var n=e(t());function r(e){if(e&&typeof window<`u`){var t=document.createElement(`style`);return t.setAttribute(`type`,`text/css`),t.innerHTML=e,document.head.appendChild(t),e}}var i=function(){return i=Object.assign||function(e){for(var t,n=1,r=arguments.length;n<r;n++)for(var i in t=arguments[n])Object.prototype.hasOwnProperty.call(t,i)&&(e[i]=t[i]);return e},i.apply(this,arguments)};function a(e){var t=typeof Symbol==`function`&&Symbol.iterator,n=t&&e[t],r=0;if(n)return n.call(e);if(e&&typeof e.length==`number`)return{next:function(){return e&&r>=e.length&&(e=void 0),{value:e&&e[r++],done:!e}}};throw TypeError(t?`Object is not iterable.`:`Symbol.iterator is not defined.`)}function o(e,t){var n=typeof Symbol==`function`&&e[Symbol.iterator];if(!n)return e;var r=n.call(e),i,a=[],o;try{for(;(t===void 0||t-->0)&&!(i=r.next()).done;)a.push(i.value)}catch(e){o={error:e}}finally{try{i&&!i.done&&(n=r.return)&&n.call(r)}finally{if(o)throw o.error}}return a}function s(){for(var e=[],t=0;t<arguments.length;t++)e=e.concat(o(arguments[t]));return e}r(`.colorpicker {
  background-color: #fff;
  z-index: 1;
}
.colorpicker * {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}
.colorpicker .colorpicker-form {
  display: flex;
}
.colorpicker .colorpicker-form .colorpicker-hex {
  padding-right: 16px;
}
.colorpicker .colorpicker-form .colorpicker-alpha {
  flex-basis: 82px;
}
.colorpicker .color-picker-panel-wrap-has-alpha {
  display: flex;
  height: 36px;
}
.colorpicker-static {
  position: absolute;
  top: 5px;
  left: 0;
}
.colorpicker .color-picker-panel {
  background-color: #fff;
  box-sizing: border-box;
  outline: none;
  z-index: 9;
  padding-bottom: 20px;
  border-radius: 4px;
  -moz-user-select: none;
  -khtml-user-select: none;
  -webkit-user-select: none;
  -ms-user-select: none;
  user-select: none;
}
.colorpicker .color-picker-panel-ribbon {
  position: relative;
  height: 100%;
  width: 100%;
  border-radius: 4px;
  background-image: url(data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiA/PjxzdmcgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiB2aWV3Qm94PSIwIDAgMSAxIiBwcmVzZXJ2ZUFzcGVjdFJhdGlvPSJub25lIj48bGluZWFyR3JhZGllbnQgaWQ9Imxlc3NoYXQtZ2VuZXJhdGVkIiBncmFkaWVudFVuaXRzPSJ1c2VyU3BhY2VPblVzZSIgeDE9IjAlIiB5MT0iMCUiIHgyPSIxMDAlIiB5Mj0iMCUiPjxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiNmZjAwMDAiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iMTAlIiBzdG9wLWNvbG9yPSIjZmY5OTAwIiBzdG9wLW9wYWNpdHk9IjEiLz48c3RvcCBvZmZzZXQ9IjIwJSIgc3RvcC1jb2xvcj0iI2NkZmYwMCIgc3RvcC1vcGFjaXR5PSIxIi8+PHN0b3Agb2Zmc2V0PSIzMCUiIHN0b3AtY29sb3I9IiMzNWZmMDAiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iNDAlIiBzdG9wLWNvbG9yPSIjMDBmZjY2IiBzdG9wLW9wYWNpdHk9IjEiLz48c3RvcCBvZmZzZXQ9IjUwJSIgc3RvcC1jb2xvcj0iIzAwZmZmZCIgc3RvcC1vcGFjaXR5PSIxIi8+PHN0b3Agb2Zmc2V0PSI2MCUiIHN0b3AtY29sb3I9IiMwMDY2ZmYiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iNzAlIiBzdG9wLWNvbG9yPSIjMzIwMGZmIiBzdG9wLW9wYWNpdHk9IjEiLz48c3RvcCBvZmZzZXQ9IjgwJSIgc3RvcC1jb2xvcj0iI2NkMDBmZiIgc3RvcC1vcGFjaXR5PSIxIi8+PHN0b3Agb2Zmc2V0PSI5MCUiIHN0b3AtY29sb3I9IiNmZjAwOTkiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0iI2ZmMDAwMCIgc3RvcC1vcGFjaXR5PSIxIi8+PC9saW5lYXJHcmFkaWVudD48cmVjdCB4PSIwIiB5PSIwIiB3aWR0aD0iMSIgaGVpZ2h0PSIxIiBmaWxsPSJ1cmwoI2xlc3NoYXQtZ2VuZXJhdGVkKSIgLz48L3N2Zz4=);
  background-image: -webkit-linear-gradient(left, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
  background-image: -moz-linear-gradient(left, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
  background-image: -o-linear-gradient(left, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
  background-image: linear-gradient(to right, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
}
.colorpicker .color-picker-panel-ribbon-bg {
  position: absolute;
  height: 100%;
  width: 100%;
  border-radius: 4px;
  background-image: url(data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiA/PjxzdmcgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiB2aWV3Qm94PSIwIDAgMSAxIiBwcmVzZXJ2ZUFzcGVjdFJhdGlvPSJub25lIj48bGluZWFyR3JhZGllbnQgaWQ9Imxlc3NoYXQtZ2VuZXJhdGVkIiBncmFkaWVudFVuaXRzPSJ1c2VyU3BhY2VPblVzZSIgeDE9IjAlIiB5MT0iMCUiIHgyPSIxMDAlIiB5Mj0iMCUiPjxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiNmZjAwMDAiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iMTAlIiBzdG9wLWNvbG9yPSIjZmY5OTAwIiBzdG9wLW9wYWNpdHk9IjEiLz48c3RvcCBvZmZzZXQ9IjIwJSIgc3RvcC1jb2xvcj0iI2NkZmYwMCIgc3RvcC1vcGFjaXR5PSIxIi8+PHN0b3Agb2Zmc2V0PSIzMCUiIHN0b3AtY29sb3I9IiMzNWZmMDAiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iNDAlIiBzdG9wLWNvbG9yPSIjMDBmZjY2IiBzdG9wLW9wYWNpdHk9IjEiLz48c3RvcCBvZmZzZXQ9IjUwJSIgc3RvcC1jb2xvcj0iIzAwZmZmZCIgc3RvcC1vcGFjaXR5PSIxIi8+PHN0b3Agb2Zmc2V0PSI2MCUiIHN0b3AtY29sb3I9IiMwMDY2ZmYiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iNzAlIiBzdG9wLWNvbG9yPSIjMzIwMGZmIiBzdG9wLW9wYWNpdHk9IjEiLz48c3RvcCBvZmZzZXQ9IjgwJSIgc3RvcC1jb2xvcj0iI2NkMDBmZiIgc3RvcC1vcGFjaXR5PSIxIi8+PHN0b3Agb2Zmc2V0PSI5MCUiIHN0b3AtY29sb3I9IiNmZjAwOTkiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0iI2ZmMDAwMCIgc3RvcC1vcGFjaXR5PSIxIi8+PC9saW5lYXJHcmFkaWVudD48cmVjdCB4PSIwIiB5PSIwIiB3aWR0aD0iMSIgaGVpZ2h0PSIxIiBmaWxsPSJ1cmwoI2xlc3NoYXQtZ2VuZXJhdGVkKSIgLz48L3N2Zz4=);
  background-image: -webkit-linear-gradient(left, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
  background-image: -moz-linear-gradient(left, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
  background-image: -o-linear-gradient(left, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
  background-image: linear-gradient(to right, #ff0000 0%, #ff9900 10%, #cdff00 20%, #35ff00 30%, #00ff66 40%, #00fffd 50%, #0066ff 60%, #3200ff 70%, #cd00ff 80%, #ff0099 90%, #ff0000 100%);
}
.colorpicker .color-picker-panel-ribbon-handler {
  position: absolute;
  width: 100%;
  height: 100%;
  cursor: grab;
}
.colorpicker .color-picker-panel-ribbon span {
  position: absolute;
  top: -3px;
  display: block;
  height: 14px;
  width: 14px;
  padding: 1px 0;
  border-radius: 50%;
  margin-left: -7px;
  box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.24);
  border: solid 2px #fff;
  cursor: grab;
}
.colorpicker .color-picker-panel-alpha {
  position: relative;
  height: 100%;
  width: 100%;
  border-radius: 4px;
  background: linear-gradient(to right, transparent, black), url('data:image/svg+xml;utf8, <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 2"><path fill="white" d="M1,0H2V1H1V0ZM0,1H1V2H0V1Z"/><path fill="gray" d="M0,0H1V1H0V0ZM1,1H2V2H1V1Z"/></svg>');
  background-size: 100%, 6px;
  background-repeat: repeat;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
}
.colorpicker .color-picker-panel-alpha-bg {
  position: absolute;
  width: 100%;
  height: 100%;
  border-radius: 4px;
}
.colorpicker .color-picker-panel-alpha-handler {
  position: absolute;
  width: 100%;
  height: 100%;
  cursor: grab;
}
.colorpicker .color-picker-panel-alpha span {
  position: absolute;
  top: -3px;
  height: 14px;
  width: 14px;
  padding: 1px 0;
  margin-left: -7px;
  border-radius: 50%;
  box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.24);
  border: solid 2px #fff;
  cursor: grab;
}
.colorpicker .color-picker-panel-open {
  display: block;
}
.colorpicker .color-picker-panel-close {
  display: none;
}
.colorpicker .color-picker-panel-inner {
  position: relative;
}
.colorpicker .color-picker-panel-preview {
  height: 30px;
  width: 30px;
  overflow: hidden;
  border-radius: 2px;
  background-image: url("data:image/png;base64,R0lGODdhCgAKAPAAAOXl5f///ywAAAAACgAKAEACEIQdqXt9GxyETrI279OIgwIAOw==");
}
.colorpicker .color-picker-panel-preview span,
.colorpicker .color-picker-panel-preview input[type=color] {
  position: absolute;
  display: block;
  height: 100%;
  width: 30px;
  border-radius: 2px;
}
.colorpicker .color-picker-panel-preview span {
  box-shadow: 0 0 2px #808080 inset;
}
.colorpicker .color-picker-panel-preview input[type=color] {
  opacity: 0;
}
.colorpicker .color-picker-panel-wrap {
  width: 100%;
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.colorpicker .color-picker-panel-wrap-preview {
  position: absolute;
  right: 8px;
  display: none;
}
.colorpicker .color-picker-panel-wrap-ribbon {
  height: 8px;
}
.colorpicker .color-picker-panel-wrap-alpha {
  height: 8px;
}
.colorpicker .color-picker-panel-wrap-ribbon {
  height: 8px;
}
.colorpicker .color-picker-panel-board {
  position: relative;
  margin-bottom: 16px;
  font-size: 0;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
}
.colorpicker .color-picker-panel-board-hsv {
  width: 100%;
  height: 120px;
  position: relative;
  z-index: 1;
  border-radius: 6px;
}
.colorpicker .color-picker-panel-board-value {
  border-radius: 6px;
  position: absolute;
  width: 100%;
  height: 100%;
  left: 0;
  top: 0;
  z-index: 2;
  background-image: url(data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiA/PjxzdmcgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiB2aWV3Qm94PSIwIDAgMSAxIiBwcmVzZXJ2ZUFzcGVjdFJhdGlvPSJub25lIj48bGluZWFyR3JhZGllbnQgaWQ9Imxlc3NoYXQtZ2VuZXJhdGVkIiBncmFkaWVudFVuaXRzPSJ1c2VyU3BhY2VPblVzZSIgeDE9IjAlIiB5MT0iMCUiIHgyPSIwJSIgeTI9IjEwMCUiPjxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9InJnYigwLDAsMCkiIHN0b3Atb3BhY2l0eT0iMCIvPjxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0iIzAwMDAwMCIgc3RvcC1vcGFjaXR5PSIxIi8+PC9saW5lYXJHcmFkaWVudD48cmVjdCB4PSIwIiB5PSIwIiB3aWR0aD0iMSIgaGVpZ2h0PSIxIiBmaWxsPSJ1cmwoI2xlc3NoYXQtZ2VuZXJhdGVkKSIgLz48L3N2Zz4=);
  background-image: -webkit-linear-gradient(top, transparent 0%, #000000 100%);
  background-image: -moz-linear-gradient(top, transparent 0%, #000000 100%);
  background-image: -o-linear-gradient(top, transparent 0%, #000000 100%);
  background-image: linear-gradient(to bottom, transparent 0%, #000000 100%);
}
.colorpicker .color-picker-panel-board-saturation {
  border-radius: 6px;
  position: absolute;
  width: 100%;
  height: 100%;
  left: 0;
  top: 0;
  z-index: 1;
  background-image: url(data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiA/PjxzdmcgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiB2aWV3Qm94PSIwIDAgMSAxIiBwcmVzZXJ2ZUFzcGVjdFJhdGlvPSJub25lIj48bGluZWFyR3JhZGllbnQgaWQ9Imxlc3NoYXQtZ2VuZXJhdGVkIiBncmFkaWVudFVuaXRzPSJ1c2VyU3BhY2VPblVzZSIgeDE9IjAlIiB5MT0iMCUiIHgyPSIxMDAlIiB5Mj0iMCUiPjxzdG9wIG9mZnNldD0iMCUiIHN0b3AtY29sb3I9IiNmZmZmZmYiIHN0b3Atb3BhY2l0eT0iMSIvPjxzdG9wIG9mZnNldD0iMTAwJSIgc3RvcC1jb2xvcj0icmdiKDAsMCwwKSIgc3RvcC1vcGFjaXR5PSIwIi8+PC9saW5lYXJHcmFkaWVudD48cmVjdCB4PSIwIiB5PSIwIiB3aWR0aD0iMSIgaGVpZ2h0PSIxIiBmaWxsPSJ1cmwoI2xlc3NoYXQtZ2VuZXJhdGVkKSIgLz48L3N2Zz4=);
  background-image: -webkit-linear-gradient(left, #fff 0%, transparent 100%);
  background-image: -moz-linear-gradient(left, #fff 0%, transparent 100%);
  background-image: -o-linear-gradient(left, #fff 0%, transparent 100%);
  background-image: linear-gradient(to right, #fff 0%, transparent 100%);
}
.colorpicker .color-picker-panel-board-handler {
  cursor: grab;
  cursor: -webkit-grab;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: 3;
}
.colorpicker .color-picker-panel-board span {
  position: absolute;
  border-radius: 10px;
  width: 14px;
  height: 14px;
  box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.24);
  border: solid 2px #fff;
  left: -999px;
  top: -999px;
  z-index: 2;
}
.colorpicker .color-picker-panel-params {
  font-size: 12px;
}
.colorpicker .color-picker-panel-params-input {
  overflow: hidden;
  padding: 2px 8px;
}
.colorpicker .color-picker-panel-params-hex {
  width: 52px;
}
.colorpicker .color-picker-panel-params-lable {
  padding: 2px 8px;
  height: 22px;
  line-height: 18px;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
}
.colorpicker .color-picker-panel-params-lable-hex {
  width: 52px;
}
.colorpicker .color-picker-panel-params-lable-number, .colorpicker .color-picker-panel-params-lable-alpha {
  margin-left: 5px;
  width: 44px;
  text-transform: uppercase;
}
.colorpicker .color-picker-panel-params-lable-number:hover {
  border-radius: 2px;
  background-color: #eee;
  box-shadow: 0 0 0 1px #ccc inset;
  cursor: grab;
}
.colorpicker .color-picker-panel-params-lable label {
  float: left;
  text-align: center;
}
.colorpicker .color-picker-panel-params-has-alpha input[type=number] {
  width: 32px;
}
.colorpicker .color-picker-panel-params input {
  -webkit-user-select: text;
  -moz-user-select: text;
  -ms-user-select: text;
  user-select: text;
  text-align: center;
  padding: 1px;
  margin: 0;
  float: left;
  border-radius: 2px;
  border: 1px solid #cacaca;
  font-family: "Helvetica Neue", Helvetica, sans-serif;
}
.colorpicker .color-picker-trigger {
  border: 1px solid #999;
  display: inline-block;
  padding: 2px;
  border-radius: 2px;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
  width: 20px;
  height: 20px;
  cursor: grab;
  box-shadow: 0 0 0 2px #fff inset;
}
.colorpicker .color-picker-trigger-open {
  box-shadow: 0px 0px 3px #999;
}

.color-picker-panel-params-has-alpha .color-picker-panel-params-lable-number,
.color-picker-panel-params-has-alpha .color-picker-panel-params-lable-alpha {
  width: 32px;
}

.color-picker {
  position: absolute;
  left: -9999px;
  top: -9999px;
  z-index: 1000;
}
.color-picker-wrap {
  display: inline-block;
}
.color-picker-slide-up-enter {
  animation-duration: 0.3s;
  animation-fill-mode: both;
  transform-origin: 0 0;
  display: block !important;
  opacity: 0;
  animation-timing-function: cubic-bezier(0.08, 0.82, 0.17, 1);
  animation-play-state: paused;
}
.color-picker-slide-up-appear {
  animation-duration: 0.3s;
  animation-fill-mode: both;
  transform-origin: 0 0;
  display: block !important;
  opacity: 0;
  animation-timing-function: cubic-bezier(0.08, 0.82, 0.17, 1);
  animation-play-state: paused;
}
.color-picker-slide-up-leave {
  animation-duration: 0.3s;
  animation-fill-mode: both;
  transform-origin: 0 0;
  display: block !important;
  opacity: 1;
  animation-timing-function: cubic-bezier(0.6, 0.04, 0.98, 0.34);
  animation-play-state: paused;
}

.color-picker-slide-up-enter.color-picker-slide-up-enter-active.color-picker-placement-bottomLeft,
.color-picker-slide-up-enter.color-picker-slide-up-enter-active.color-picker-placement-bottomRight,
.color-picker-slide-up-appear.color-picker-slide-up-appear-active.color-picker-placement-bottomLeft,
.color-picker-slide-up-appear.color-picker-slide-up-appear-active.color-picker-placement-bottomRight {
  animation-name: rcColorPickerSlideUpIn;
  animation-play-state: running;
}

.color-picker-slide-up-enter.color-picker-slide-up-enter-active.color-picker-placement-topLeft,
.color-picker-slide-up-enter.color-picker-slide-up-enter-active.color-picker-placement-topRight,
.color-picker-slide-up-appear.color-picker-slide-up-appear-active.color-picker-placement-topLeft,
.color-picker-slide-up-appear.color-picker-slide-up-appear-active.color-picker-placement-topRight {
  animation-name: rcColorPickerSlideDownIn;
  animation-play-state: running;
}

.color-picker-slide-up-leave.color-picker-slide-up-leave-active.color-picker-placement-bottomLeft,
.color-picker-slide-up-leave.color-picker-slide-up-leave-active.color-picker-placement-bottomRight {
  animation-name: rcColorPickerSlideUpOut;
  animation-play-state: running;
}

.color-picker-slide-up-leave.color-picker-slide-up-leave-active.color-picker-placement-topLeft,
.color-picker-slide-up-leave.color-picker-slide-up-leave-active.color-picker-placement-topRight {
  animation-name: rcColorPickerSlideDownOut;
  animation-play-state: running;
}

.gradient-interaction {
  flex-direction: column;
  display: flex;
  z-index: 1;
}
.gradient-interaction .gradient-result {
  height: 74px;
  width: 100%;
  position: relative;
  border-radius: 6px;
  margin-top: 18px;
  flex-grow: 1;
  font-size: 16px;
}
.gradient-interaction .gradient-result:hover .gradient-angle {
  opacity: 1;
}
.gradient-interaction .gradient-result .gradient-mode {
  height: 32px;
  width: 32px;
  position: relative;
  top: 20px;
  left: 16px;
  border: 2px solid white;
  border-radius: 0.15em;
  cursor: pointer;
  opacity: 0.25;
  transition: all 0.3s;
}
.gradient-interaction .gradient-result .gradient-mode::before {
  position: absolute;
  content: "";
  top: 0;
  right: 0;
  bottom: 0;
  left: 0;
  margin: auto;
  transition: all 0.3s;
}
.gradient-interaction .gradient-result .gradient-mode:hover {
  opacity: 1;
}
.gradient-interaction .gradient-result .gradient-mode[data-mode=linear]::before {
  height: 2px;
  width: 70%;
  background: white;
  transform: rotate(45deg);
  border-radius: 50em;
}
.gradient-interaction .gradient-result .gradient-mode[data-mode=radial]::before {
  height: 50%;
  width: 50%;
  border-radius: 100%;
  border: 2px solid white;
  background-color: white;
}
.gradient-interaction .gradient-result .gradient-mode[data-mode=radial]::before + .gradient-angle {
  opacity: 0;
}
.gradient-interaction .gradient-result .gradient-mode[data-mode=radial] + .gradient-angle {
  opacity: 0;
}
.gradient-interaction .gradient-result .gradient-angle {
  height: 0.35em;
  width: 0.35em;
  background: white;
  border-radius: 100%;
  top: 0;
  right: 0;
  bottom: 0;
  left: 0;
  transition: all 0.3s;
  position: absolute;
  margin: auto;
  opacity: 0.25;
}
.gradient-interaction .gradient-result .gradient-angle > div {
  height: 2px;
  width: 2em;
  top: 0;
  right: 0;
  bottom: 0;
  left: 50%;
  position: absolute;
  background: white;
  border-radius: 1em;
  margin: auto 0;
  transform-origin: left;
}
.gradient-interaction .gradient-result .gradient-pos {
  height: 5em;
  width: 5em;
  display: grid;
  display: -ms-grid;
  grid-template-columns: 1fr 1fr 1fr;
  grid-template-rows: 1fr 1fr 1fr;
  -ms-grid-columns: 1fr 1fr 1fr;
  -ms-grid-rows: 1fr 1fr 1fr;
  opacity: 1;
  top: 0;
  right: 0;
  bottom: 0;
  left: 0;
  transition: all 0.3s;
  position: absolute;
  margin: auto;
}
.gradient-interaction .gradient-result .gradient-pos > div {
  height: 15px;
  width: 15px;
  border: 2px solid transparent;
  position: relative;
  margin: auto;
  transition: all 0.3s;
}
.gradient-interaction .gradient-result .gradient-pos > div:not(.gradient-active) {
  cursor: pointer;
}
.gradient-interaction .gradient-result .gradient-pos > div::before {
  position: absolute;
  content: "";
  top: 0;
  right: 0;
  bottom: 0;
  left: 0;
  height: 5px;
  width: 5px;
  border-radius: 100%;
  background: white;
  transition: all 0.3s;
  opacity: 0.25;
  margin: auto;
}
.gradient-interaction .gradient-result .gradient-pos > div:hover::before {
  opacity: 1;
}
.gradient-interaction .gradient-result .gradient-pos > div.gradient-active {
  border-color: white;
  border-radius: 100%;
}
.gradient-interaction .gradient-result .gradient-pos > div.gradient-active::before {
  opacity: 1;
}
.gradient-interaction .gradient-stops {
  margin-top: 18px;
}
.gradient-interaction .gradient-stops .gradient-stop-preview {
  height: 8px;
  width: 100%;
  border-radius: 6px;
  position: relative;
  overflow: hidden;
  cursor: pointer;
}
.gradient-interaction .gradient-stops .gradient-stop-preview::before {
  position: absolute;
  content: "";
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: url('data:image/svg+xml;utf8, <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 2"><path fill="white" d="M1,0H2V1H1V0ZM0,1H1V2H0V1Z"/><path fill="gray" d="M0,0H1V1H0V0ZM1,1H2V2H1V1Z"/></svg>');
  background-size: 8px;
  border-radius: 4px;
  z-index: -1;
}
.gradient-interaction .gradient-stops .gradient-stop-marker {
  position: relative;
  z-index: 1;
}
.gradient-interaction .gradient-stops .gradient-stop-marker .gradient-marker {
  height: 14px;
  width: 14px;
  position: absolute;
  background: currentColor;
  margin: -11px 0 0 -7px;
  border-radius: 100%;
  border: 2px solid white;
  box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.24);
  transition: opacity 0.15s;
  cursor: grab;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
  user-select: none;
}
.gradient-interaction .gradient-stops .gradient-stop-marker .gradient-marker::before {
  position: absolute;
  content: "";
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: url('data:image/svg+xml;utf8, <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2 2"><path fill="white" d="M1,0H2V1H1V0ZM0,1H1V2H0V1Z"/><path fill="gray" d="M0,0H1V1H0V0ZM1,1H2V2H1V1Z"/></svg>');
  background-size: 4px;
  border-radius: 100%;
  z-index: -1;
}
.gradient-interaction .gradient-stops .gradient-stop-marker .gradient-marker.hide {
  opacity: 0;
}
.gradient-interaction .gradient-stops .gradient-stop-marker .gradient-marker.active {
  border-width: 3px;
  box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.6);
}

.default-color-panel {
  display: grid;
  grid-template-columns: repeat(auto-fill, 30px);
  grid-gap: 6px;
  justify-content: space-between;
  margin: 14px -16px 0px -16px;
  padding: 2px 16px 1px 16px;
  overflow: auto;
  max-height: 105px;
}
.default-color-panel .default-color-panel_item {
  height: 30px;
  width: 30px;
  cursor: pointer;
  position: relative;
  outline: none;
  border-radius: 4px;
  box-shadow: 0px 0px 0px 1px #bbbfc5;
}
.default-color-panel .default-color-panel_item.default-color-panel_item-active {
  user-select: none;
}
.default-color-panel .default-color-panel_item.default-color-panel_item-active .item_qub {
  position: absolute;
  inset: 35%;
  background: white;
  border-radius: 50%;
  opacity: 1;
  box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.38);
}

@keyframes rcColorPickerSlideUpIn {
  0% {
    opacity: 0;
    transform-origin: 0% 0%;
    transform: scaleY(0);
  }
  100% {
    opacity: 1;
    transform-origin: 0% 0%;
    transform: scaleY(1);
  }
}
@keyframes rcColorPickerSlideUpOut {
  0% {
    opacity: 1;
    transform-origin: 0% 0%;
    transform: scaleY(1);
  }
  100% {
    opacity: 0;
    transform-origin: 0% 0%;
    transform: scaleY(0);
  }
}
@keyframes rcColorPickerSlideDownIn {
  0% {
    opacity: 0;
    transform-origin: 100% 100%;
    transform: scaleY(0);
  }
  100% {
    opacity: 1;
    transform-origin: 100% 100%;
    transform: scaleY(1);
  }
}
@keyframes rcColorPickerSlideDownOut {
  0% {
    opacity: 1;
    transform-origin: 100% 100%;
    transform: scaleY(1);
  }
  100% {
    opacity: 0;
    transform-origin: 100% 100%;
    transform: scaleY(0);
  }
}`);function c(e){var t={exports:{}};return e(t,t.exports),t.exports}var l=c(function(e){(function(t){var n=/^\s+/,r=/\s+$/,i=0,a=t.round,o=t.min,s=t.max,c=t.random;function l(e,t){if(e||=``,t||={},e instanceof l)return e;if(!(this instanceof l))return new l(e,t);var n=u(e);this._originalInput=e,this._r=n.r,this._g=n.g,this._b=n.b,this._a=n.a,this._roundA=a(100*this._a)/100,this._format=t.format||n.format,this._gradientType=t.gradientType,this._r<1&&(this._r=a(this._r)),this._g<1&&(this._g=a(this._g)),this._b<1&&(this._b=a(this._b)),this._ok=n.ok,this._tc_id=i++}l.prototype={isDark:function(){return this.getBrightness()<128},isLight:function(){return!this.isDark()},isValid:function(){return this._ok},getOriginalInput:function(){return this._originalInput},getFormat:function(){return this._format},getAlpha:function(){return this._a},getBrightness:function(){var e=this.toRgb();return(e.r*299+e.g*587+e.b*114)/1e3},getLuminance:function(){var e=this.toRgb(),n=e.r/255,r=e.g/255,i=e.b/255,a=n<=.03928?n/12.92:t.pow((n+.055)/1.055,2.4),o=r<=.03928?r/12.92:t.pow((r+.055)/1.055,2.4),s=i<=.03928?i/12.92:t.pow((i+.055)/1.055,2.4);return .2126*a+.7152*o+.0722*s},setAlpha:function(e){return this._a=F(e),this._roundA=a(100*this._a)/100,this},toHsv:function(){var e=m(this._r,this._g,this._b);return{h:e.h*360,s:e.s,v:e.v,a:this._a}},toHsvString:function(){var e=m(this._r,this._g,this._b),t=a(e.h*360),n=a(e.s*100),r=a(e.v*100);return this._a==1?`hsv(`+t+`, `+n+`%, `+r+`%)`:`hsva(`+t+`, `+n+`%, `+r+`%, `+this._roundA+`)`},toHsl:function(){var e=f(this._r,this._g,this._b);return{h:e.h*360,s:e.s,l:e.l,a:this._a}},toHslString:function(){var e=f(this._r,this._g,this._b),t=a(e.h*360),n=a(e.s*100),r=a(e.l*100);return this._a==1?`hsl(`+t+`, `+n+`%, `+r+`%)`:`hsla(`+t+`, `+n+`%, `+r+`%, `+this._roundA+`)`},toHex:function(e){return g(this._r,this._g,this._b,e)},toHexString:function(e){return`#`+this.toHex(e)},toHex8:function(e){return _(this._r,this._g,this._b,this._a,e)},toHex8String:function(e){return`#`+this.toHex8(e)},toRgb:function(){return{r:a(this._r),g:a(this._g),b:a(this._b),a:this._a}},toRgbString:function(){return this._a==1?`rgb(`+a(this._r)+`, `+a(this._g)+`, `+a(this._b)+`)`:`rgba(`+a(this._r)+`, `+a(this._g)+`, `+a(this._b)+`, `+this._roundA+`)`},toPercentageRgb:function(){return{r:a(I(this._r,255)*100)+`%`,g:a(I(this._g,255)*100)+`%`,b:a(I(this._b,255)*100)+`%`,a:this._a}},toPercentageRgbString:function(){return this._a==1?`rgb(`+a(I(this._r,255)*100)+`%, `+a(I(this._g,255)*100)+`%, `+a(I(this._b,255)*100)+`%)`:`rgba(`+a(I(this._r,255)*100)+`%, `+a(I(this._g,255)*100)+`%, `+a(I(this._b,255)*100)+`%, `+this._roundA+`)`},toName:function(){return this._a===0?`transparent`:this._a<1?!1:N[g(this._r,this._g,this._b,!0)]||!1},toFilter:function(e){var t=`#`+v(this._r,this._g,this._b,this._a),n=t,r=this._gradientType?`GradientType = 1, `:``;if(e){var i=l(e);n=`#`+v(i._r,i._g,i._b,i._a)}return`progid:DXImageTransform.Microsoft.gradient(`+r+`startColorstr=`+t+`,endColorstr=`+n+`)`},toString:function(e){var t=!!e;e||=this._format;var n=!1,r=this._a<1&&this._a>=0;return!t&&r&&(e===`hex`||e===`hex6`||e===`hex3`||e===`hex4`||e===`hex8`||e===`name`)?e===`name`&&this._a===0?this.toName():this.toRgbString():(e===`rgb`&&(n=this.toRgbString()),e===`prgb`&&(n=this.toPercentageRgbString()),(e===`hex`||e===`hex6`)&&(n=this.toHexString()),e===`hex3`&&(n=this.toHexString(!0)),e===`hex4`&&(n=this.toHex8String(!0)),e===`hex8`&&(n=this.toHex8String()),e===`name`&&(n=this.toName()),e===`hsl`&&(n=this.toHslString()),e===`hsv`&&(n=this.toHsvString()),n||this.toHexString())},clone:function(){return l(this.toString())},_applyModification:function(e,t){var n=e.apply(null,[this].concat([].slice.call(t)));return this._r=n._r,this._g=n._g,this._b=n._b,this.setAlpha(n._a),this},lighten:function(){return this._applyModification(S,arguments)},brighten:function(){return this._applyModification(C,arguments)},darken:function(){return this._applyModification(w,arguments)},desaturate:function(){return this._applyModification(y,arguments)},saturate:function(){return this._applyModification(b,arguments)},greyscale:function(){return this._applyModification(x,arguments)},spin:function(){return this._applyModification(T,arguments)},_applyCombination:function(e,t){return e.apply(null,[this].concat([].slice.call(t)))},analogous:function(){return this._applyCombination(A,arguments)},complement:function(){return this._applyCombination(E,arguments)},monochromatic:function(){return this._applyCombination(j,arguments)},splitcomplement:function(){return this._applyCombination(k,arguments)},triad:function(){return this._applyCombination(D,arguments)},tetrad:function(){return this._applyCombination(O,arguments)}},l.fromRatio=function(e,t){if(typeof e==`object`){var n={};for(var r in e)e.hasOwnProperty(r)&&(n[r]=r===`a`?e[r]:H(e[r]));e=n}return l(e,t)};function u(e){var t={r:0,g:0,b:0},n=1,r=null,i=null,a=null,c=!1,l=!1;return typeof e==`string`&&(e=q(e)),typeof e==`object`&&(K(e.r)&&K(e.g)&&K(e.b)?(t=d(e.r,e.g,e.b),c=!0,l=String(e.r).substr(-1)===`%`?`prgb`:`rgb`):K(e.h)&&K(e.s)&&K(e.v)?(r=H(e.s),i=H(e.v),t=h(e.h,r,i),c=!0,l=`hsv`):K(e.h)&&K(e.s)&&K(e.l)&&(r=H(e.s),a=H(e.l),t=p(e.h,r,a),c=!0,l=`hsl`),e.hasOwnProperty(`a`)&&(n=e.a)),n=F(n),{ok:c,format:e.format||l,r:o(255,s(t.r,0)),g:o(255,s(t.g,0)),b:o(255,s(t.b,0)),a:n}}function d(e,t,n){return{r:I(e,255)*255,g:I(t,255)*255,b:I(n,255)*255}}function f(e,t,n){e=I(e,255),t=I(t,255),n=I(n,255);var r=s(e,t,n),i=o(e,t,n),a,c,l=(r+i)/2;if(r==i)a=c=0;else{var u=r-i;switch(c=l>.5?u/(2-r-i):u/(r+i),r){case e:a=(t-n)/u+(t<n?6:0);break;case t:a=(n-e)/u+2;break;case n:a=(e-t)/u+4}a/=6}return{h:a,s:c,l}}function p(e,t,n){var r,i,a;e=I(e,360),t=I(t,100),n=I(n,100);function o(e,t,n){return n<0&&(n+=1),n>1&&--n,n<1/6?e+(t-e)*6*n:n<.5?t:n<2/3?e+(t-e)*(2/3-n)*6:e}if(t===0)r=i=a=n;else{var s=n<.5?n*(1+t):n+t-n*t,c=2*n-s;r=o(c,s,e+1/3),i=o(c,s,e),a=o(c,s,e-1/3)}return{r:r*255,g:i*255,b:a*255}}function m(e,t,n){e=I(e,255),t=I(t,255),n=I(n,255);var r=s(e,t,n),i=o(e,t,n),a,c,l=r,u=r-i;if(c=r===0?0:u/r,r==i)a=0;else{switch(r){case e:a=(t-n)/u+(t<n?6:0);break;case t:a=(n-e)/u+2;break;case n:a=(e-t)/u+4}a/=6}return{h:a,s:c,v:l}}function h(e,n,r){e=I(e,360)*6,n=I(n,100),r=I(r,100);var i=t.floor(e),a=e-i,o=r*(1-n),s=r*(1-a*n),c=r*(1-(1-a)*n),l=i%6,u=[r,s,o,o,c,r][l],d=[c,r,r,s,o,o][l],f=[o,o,c,r,r,s][l];return{r:u*255,g:d*255,b:f*255}}function g(e,t,n,r){var i=[V(a(e).toString(16)),V(a(t).toString(16)),V(a(n).toString(16))];return r&&i[0].charAt(0)==i[0].charAt(1)&&i[1].charAt(0)==i[1].charAt(1)&&i[2].charAt(0)==i[2].charAt(1)?i[0].charAt(0)+i[1].charAt(0)+i[2].charAt(0):i.join(``)}function _(e,t,n,r,i){var o=[V(a(e).toString(16)),V(a(t).toString(16)),V(a(n).toString(16)),V(U(r))];return i&&o[0].charAt(0)==o[0].charAt(1)&&o[1].charAt(0)==o[1].charAt(1)&&o[2].charAt(0)==o[2].charAt(1)&&o[3].charAt(0)==o[3].charAt(1)?o[0].charAt(0)+o[1].charAt(0)+o[2].charAt(0)+o[3].charAt(0):o.join(``)}function v(e,t,n,r){return[V(U(r)),V(a(e).toString(16)),V(a(t).toString(16)),V(a(n).toString(16))].join(``)}l.equals=function(e,t){return!e||!t?!1:l(e).toRgbString()==l(t).toRgbString()},l.random=function(){return l.fromRatio({r:c(),g:c(),b:c()})};function y(e,t){t=t===0?0:t||10;var n=l(e).toHsl();return n.s-=t/100,n.s=L(n.s),l(n)}function b(e,t){t=t===0?0:t||10;var n=l(e).toHsl();return n.s+=t/100,n.s=L(n.s),l(n)}function x(e){return l(e).desaturate(100)}function S(e,t){t=t===0?0:t||10;var n=l(e).toHsl();return n.l+=t/100,n.l=L(n.l),l(n)}function C(e,t){t=t===0?0:t||10;var n=l(e).toRgb();return n.r=s(0,o(255,n.r-a(255*-(t/100)))),n.g=s(0,o(255,n.g-a(255*-(t/100)))),n.b=s(0,o(255,n.b-a(255*-(t/100)))),l(n)}function w(e,t){t=t===0?0:t||10;var n=l(e).toHsl();return n.l-=t/100,n.l=L(n.l),l(n)}function T(e,t){var n=l(e).toHsl(),r=(n.h+t)%360;return n.h=r<0?360+r:r,l(n)}function E(e){var t=l(e).toHsl();return t.h=(t.h+180)%360,l(t)}function D(e){var t=l(e).toHsl(),n=t.h;return[l(e),l({h:(n+120)%360,s:t.s,l:t.l}),l({h:(n+240)%360,s:t.s,l:t.l})]}function O(e){var t=l(e).toHsl(),n=t.h;return[l(e),l({h:(n+90)%360,s:t.s,l:t.l}),l({h:(n+180)%360,s:t.s,l:t.l}),l({h:(n+270)%360,s:t.s,l:t.l})]}function k(e){var t=l(e).toHsl(),n=t.h;return[l(e),l({h:(n+72)%360,s:t.s,l:t.l}),l({h:(n+216)%360,s:t.s,l:t.l})]}function A(e,t,n){t||=6,n||=30;var r=l(e).toHsl(),i=360/n,a=[l(e)];for(r.h=(r.h-(i*t>>1)+720)%360;--t;)r.h=(r.h+i)%360,a.push(l(r));return a}function j(e,t){t||=6;for(var n=l(e).toHsv(),r=n.h,i=n.s,a=n.v,o=[],s=1/t;t--;)o.push(l({h:r,s:i,v:a})),a=(a+s)%1;return o}l.mix=function(e,t,n){n=n===0?0:n||50;var r=l(e).toRgb(),i=l(t).toRgb(),a=n/100;return l({r:(i.r-r.r)*a+r.r,g:(i.g-r.g)*a+r.g,b:(i.b-r.b)*a+r.b,a:(i.a-r.a)*a+r.a})},l.readability=function(e,n){var r=l(e),i=l(n);return(t.max(r.getLuminance(),i.getLuminance())+.05)/(t.min(r.getLuminance(),i.getLuminance())+.05)},l.isReadable=function(e,t,n){var r=l.readability(e,t),i,a=!1;switch(i=J(n),i.level+i.size){case`AAsmall`:case`AAAlarge`:a=r>=4.5;break;case`AAlarge`:a=r>=3;break;case`AAAsmall`:a=r>=7}return a},l.mostReadable=function(e,t,n){var r=null,i=0,a,o,s,c;n||={},o=n.includeFallbackColors,s=n.level,c=n.size;for(var u=0;u<t.length;u++)a=l.readability(e,t[u]),a>i&&(i=a,r=l(t[u]));return l.isReadable(e,r,{level:s,size:c})||!o?r:(n.includeFallbackColors=!1,l.mostReadable(e,[`#fff`,`#000`],n))};var M=l.names={aliceblue:`f0f8ff`,antiquewhite:`faebd7`,aqua:`0ff`,aquamarine:`7fffd4`,azure:`f0ffff`,beige:`f5f5dc`,bisque:`ffe4c4`,black:`000`,blanchedalmond:`ffebcd`,blue:`00f`,blueviolet:`8a2be2`,brown:`a52a2a`,burlywood:`deb887`,burntsienna:`ea7e5d`,cadetblue:`5f9ea0`,chartreuse:`7fff00`,chocolate:`d2691e`,coral:`ff7f50`,cornflowerblue:`6495ed`,cornsilk:`fff8dc`,crimson:`dc143c`,cyan:`0ff`,darkblue:`00008b`,darkcyan:`008b8b`,darkgoldenrod:`b8860b`,darkgray:`a9a9a9`,darkgreen:`006400`,darkgrey:`a9a9a9`,darkkhaki:`bdb76b`,darkmagenta:`8b008b`,darkolivegreen:`556b2f`,darkorange:`ff8c00`,darkorchid:`9932cc`,darkred:`8b0000`,darksalmon:`e9967a`,darkseagreen:`8fbc8f`,darkslateblue:`483d8b`,darkslategray:`2f4f4f`,darkslategrey:`2f4f4f`,darkturquoise:`00ced1`,darkviolet:`9400d3`,deeppink:`ff1493`,deepskyblue:`00bfff`,dimgray:`696969`,dimgrey:`696969`,dodgerblue:`1e90ff`,firebrick:`b22222`,floralwhite:`fffaf0`,forestgreen:`228b22`,fuchsia:`f0f`,gainsboro:`dcdcdc`,ghostwhite:`f8f8ff`,gold:`ffd700`,goldenrod:`daa520`,gray:`808080`,green:`008000`,greenyellow:`adff2f`,grey:`808080`,honeydew:`f0fff0`,hotpink:`ff69b4`,indianred:`cd5c5c`,indigo:`4b0082`,ivory:`fffff0`,khaki:`f0e68c`,lavender:`e6e6fa`,lavenderblush:`fff0f5`,lawngreen:`7cfc00`,lemonchiffon:`fffacd`,lightblue:`add8e6`,lightcoral:`f08080`,lightcyan:`e0ffff`,lightgoldenrodyellow:`fafad2`,lightgray:`d3d3d3`,lightgreen:`90ee90`,lightgrey:`d3d3d3`,lightpink:`ffb6c1`,lightsalmon:`ffa07a`,lightseagreen:`20b2aa`,lightskyblue:`87cefa`,lightslategray:`789`,lightslategrey:`789`,lightsteelblue:`b0c4de`,lightyellow:`ffffe0`,lime:`0f0`,limegreen:`32cd32`,linen:`faf0e6`,magenta:`f0f`,maroon:`800000`,mediumaquamarine:`66cdaa`,mediumblue:`0000cd`,mediumorchid:`ba55d3`,mediumpurple:`9370db`,mediumseagreen:`3cb371`,mediumslateblue:`7b68ee`,mediumspringgreen:`00fa9a`,mediumturquoise:`48d1cc`,mediumvioletred:`c71585`,midnightblue:`191970`,mintcream:`f5fffa`,mistyrose:`ffe4e1`,moccasin:`ffe4b5`,navajowhite:`ffdead`,navy:`000080`,oldlace:`fdf5e6`,olive:`808000`,olivedrab:`6b8e23`,orange:`ffa500`,orangered:`ff4500`,orchid:`da70d6`,palegoldenrod:`eee8aa`,palegreen:`98fb98`,paleturquoise:`afeeee`,palevioletred:`db7093`,papayawhip:`ffefd5`,peachpuff:`ffdab9`,peru:`cd853f`,pink:`ffc0cb`,plum:`dda0dd`,powderblue:`b0e0e6`,purple:`800080`,rebeccapurple:`663399`,red:`f00`,rosybrown:`bc8f8f`,royalblue:`4169e1`,saddlebrown:`8b4513`,salmon:`fa8072`,sandybrown:`f4a460`,seagreen:`2e8b57`,seashell:`fff5ee`,sienna:`a0522d`,silver:`c0c0c0`,skyblue:`87ceeb`,slateblue:`6a5acd`,slategray:`708090`,slategrey:`708090`,snow:`fffafa`,springgreen:`00ff7f`,steelblue:`4682b4`,tan:`d2b48c`,teal:`008080`,thistle:`d8bfd8`,tomato:`ff6347`,turquoise:`40e0d0`,violet:`ee82ee`,wheat:`f5deb3`,white:`fff`,whitesmoke:`f5f5f5`,yellow:`ff0`,yellowgreen:`9acd32`},N=l.hexNames=P(M);function P(e){var t={};for(var n in e)e.hasOwnProperty(n)&&(t[e[n]]=n);return t}function F(e){return e=parseFloat(e),(isNaN(e)||e<0||e>1)&&(e=1),e}function I(e,n){z(e)&&(e=`100%`);var r=B(e);return e=o(n,s(0,parseFloat(e))),r&&(e=parseInt(e*n,10)/100),t.abs(e-n)<1e-6?1:e%n/parseFloat(n)}function L(e){return o(1,s(0,e))}function R(e){return parseInt(e,16)}function z(e){return typeof e==`string`&&e.indexOf(`.`)!=-1&&parseFloat(e)===1}function B(e){return typeof e==`string`&&e.indexOf(`%`)!=-1}function V(e){return e.length==1?`0`+e:``+e}function H(e){return e<=1&&(e=e*100+`%`),e}function U(e){return t.round(parseFloat(e)*255).toString(16)}function W(e){return R(e)/255}var G=(function(){var e=`(?:[-\\+]?\\d*\\.\\d+%?)|(?:[-\\+]?\\d+%?)`,t=`[\\s|\\(]+(`+e+`)[,|\\s]+(`+e+`)[,|\\s]+(`+e+`)\\s*\\)?`,n=`[\\s|\\(]+(`+e+`)[,|\\s]+(`+e+`)[,|\\s]+(`+e+`)[,|\\s]+(`+e+`)\\s*\\)?`;return{CSS_UNIT:new RegExp(e),rgb:RegExp(`rgb`+t),rgba:RegExp(`rgba`+n),hsl:RegExp(`hsl`+t),hsla:RegExp(`hsla`+n),hsv:RegExp(`hsv`+t),hsva:RegExp(`hsva`+n),hex3:/^#?([0-9a-fA-F]{1})([0-9a-fA-F]{1})([0-9a-fA-F]{1})$/,hex6:/^#?([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/,hex4:/^#?([0-9a-fA-F]{1})([0-9a-fA-F]{1})([0-9a-fA-F]{1})([0-9a-fA-F]{1})$/,hex8:/^#?([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/}})();function K(e){return!!G.CSS_UNIT.exec(e)}function q(e){e=e.replace(n,``).replace(r,``).toLowerCase();var t=!1;if(M[e])e=M[e],t=!0;else if(e==`transparent`)return{r:0,g:0,b:0,a:0,format:`name`};var i;return(i=G.rgb.exec(e))?{r:i[1],g:i[2],b:i[3]}:(i=G.rgba.exec(e))?{r:i[1],g:i[2],b:i[3],a:i[4]}:(i=G.hsl.exec(e))?{h:i[1],s:i[2],l:i[3]}:(i=G.hsla.exec(e))?{h:i[1],s:i[2],l:i[3],a:i[4]}:(i=G.hsv.exec(e))?{h:i[1],s:i[2],v:i[3]}:(i=G.hsva.exec(e))?{h:i[1],s:i[2],v:i[3],a:i[4]}:(i=G.hex8.exec(e))?{r:R(i[1]),g:R(i[2]),b:R(i[3]),a:W(i[4]),format:t?`name`:`hex8`}:(i=G.hex6.exec(e))?{r:R(i[1]),g:R(i[2]),b:R(i[3]),format:t?`name`:`hex`}:(i=G.hex4.exec(e))?{r:R(i[1]+``+i[1]),g:R(i[2]+``+i[2]),b:R(i[3]+``+i[3]),a:W(i[4]+``+i[4]),format:t?`name`:`hex8`}:(i=G.hex3.exec(e))?{r:R(i[1]+``+i[1]),g:R(i[2]+``+i[2]),b:R(i[3]+``+i[3]),format:t?`name`:`hex`}:!1}function J(e){var t,n;return e||={level:`AA`,size:`small`},t=(e.level||`AA`).toUpperCase(),n=(e.size||`small`).toLowerCase(),t!==`AA`&&t!==`AAA`&&(t=`AA`),n!==`small`&&n!==`large`&&(n=`small`),{level:t,size:n}}e.exports?e.exports=l:window.tinycolor=l})(Math)}),u=(function(e){var t={hex:`#ffffff`,alpha:100},n=l(e);if(e){if(n.isValid()&&!e.trim().startsWith(`radial-gradient`)&&!e.trim().startsWith(`linear-gradient`))t.hex=n.toHexString(),t.alpha=Math.round(n.getAlpha()*100);else return t}return t}),d=(function(e,t){var r=o((0,n.useState)(e),2),i=r[0],a=r[1];return(0,n.useEffect)(function(){var n=setTimeout(function(){a(e)},t);return function(){clearTimeout(n)}},[e,t]),i}),f=[{angle:`0`,name:`to top`},{angle:`45`,name:`to top right`},{angle:`45`,name:`to right top`},{angle:`90`,name:`to right`},{angle:`135`,name:`to right bottom`},{angle:`135`,name:`to bottom right`},{angle:`180`,name:`to bottom`},{angle:`225`,name:`to left bottom`},{angle:`225`,name:`to bottom left`},{angle:`270`,name:`to left`},{angle:`315`,name:`to top left`},{angle:`315`,name:`to left top`}],p=(function(e){var t=l(e),n={stops:[[`rgba(0, 0, 0, 1)`,0,0],[`rgba(183, 80, 174, 0.92)`,1,1]],gradient:`linear-gradient(180deg, rgba(6, 6, 6, 1) 0.0%, rgba(183, 80, 174, 0.92) 100.0%)`,modifier:180,type:`linear`};if(e===`transparent`)return n;if(t.isValid()&&!e.trim().startsWith(`radial-gradient`)&&!e.trim().startsWith(`linear-gradient`)){var r=t.toRgbString();return r&&(n.stops=[[`rgba(0, 0, 0, 1)`,0,0],[r,1,1]],n.gradient=`linear-gradient(180deg, rgba(6, 6, 6, 1) 0.0%, `+r+` 100.0%)`),n}e=e.replace(`;`,``).replace(`background-image:`,``);var i=S(e),a=[],s=``;if(i===`Failed to find gradient`||i===`Not correct position`)return console.warn(`Incorrect gradient value`),n;typeof i!=`string`&&(a=i.stops,s=i.angle?i.angle:i.line);var c=o(e.match(/^(\w+)-gradient\((.*)\)$/i)||[],3),u=c[1],d=c[2];if(!u||!d)return console.warn(`Incorrect gradient value`),n;var p=f.find(function(e){return e.name===s})?.angle||s||(u===`linear`?`180`:`circle at center`);return{gradient:u+`-gradient(`+(typeof i==`string`?e:i.original)+`)`,type:u,modifier:p.match(/\d+/)===null?p:Number(p.match(/\d+/)?.join(``)),stops:a.map(function(e,t){var n=[``+e.color,t];return(e.position||e.position===0)&&n.splice(1,0,e.position),n})}}),m=(function(e,t,n,r){var i=l(e),a,o=r||i.getAlpha()*100;switch(t){case`rgb`:a=i.toRgbString();break;case`hsl`:a=i.toHslString();break;case`hex`:a=n&&o!==100?i.toHex8String():i.toHexString();break;default:a=``}return a}),h=(function(e,t,n,r,i){r===void 0&&(r=`rgb`);var a=``;switch(e){case`linear`:typeof n==`number`&&(a=`linear-gradient(`+n+`deg, `+t.map(function(e){return m(e[0],r,i)+` `+Math.round(e[1]*100).toFixed(2)+`%`})+`)`),typeof n==`string`&&(a=`linear-gradient(`+n+`, `+t.map(function(e){return m(e[0],r,i)+` `+Math.round(e[1]*100).toFixed(2)+`%`})+`)`);break;case`radial`:a=`radial-gradient(`+n+`, `+t.map(function(e){return m(e[0],r,i)+` `+Math.round(e[1]*100).toFixed(2)+`%`})+`)`}return a}),g=(function(e){if(e){if(e.toLowerCase()===`transparent`)return[0,0,0,0];if(e[0]===`#`)return e.length<7&&(e=`#`+e[1]+e[1]+e[2]+e[2]+e[3]+e[3]+(e.length>4?e[4]+e[4]:``)),[parseInt(e.substr(1,2),16),parseInt(e.substr(3,2),16),parseInt(e.substr(5,2),16),e.length>7?parseInt(e.substr(7,2),16)/255:1];if(e.indexOf(`rgb`)===0)return e+=`,1`,e.match(/[\.\d]+/g).map(function(e){return+e})}}),_=(function(e){if(!Array.isArray(e)||e.length<3||e.length>4)return``;var t=e.map(function(e){var t=(+e).toString(16);return t.length===1&&(t=`0`+t),t},[]);return~t.indexOf(`NaN`)?``:`#`+t.join(``)}),v=(function(e){return!!_(e)}),y=function(e,t){return new RegExp(e.reduce(function(e,t){return e+(typeof t==`string`?t:t.source)},``),t)},b=function(){var e=`gi`,t=/(?:[+-]?\d*\.?\d+)(?:deg|grad|rad|turn)/,n=/to\s+((?:(?:left|right)(?:\s+(?:top|bottom))?))/,r=/circle at\s+((?:(?:left|right|center|top|bottom)(?:\s+(?:left|right|center|top|bottom))?))/,i=/\s*,\s*/,a=/\#(?:[a-f0-9]{6,8}|[a-f0-9]{3})/,o=/\(\s*(?:\d{1,3}%?\s*,\s*){2}%?\d{1,3}%?\s*\)/,s=/\(\s*(?:\d{1,3}%?\s*,\s*){2}%?\d{1,3}%?\s*,\s*\d*\.?\d+\)/,c=/(?:[+-]?\d*\.?\d+)(?:%|[a-z]+)?/,l=y([`(?:`,a,`|`,`(?:rgb|hsl)`,o,`|`,`(?:rgba|hsla)`,s,`|`,/[_a-z-][_a-z0-9-]*/,`)`],``),u=y([l,`(?:\\s+`,c,`(?:\\s+`,c,`)?)?`],``),d=y([`(?:`,u,i,`)*`,u],``);return{gradientSearch:y([`(?:(`,y([`(?:(`,t,`)|`,n,`|`,r,`)`],``),`)`,i,`)?(`,d,`)`],e),colorStopSearch:y([`\\s*(`,l,`)`,`(?:\\s+`,`(`,c,`))?`,`(?:`,i,`\\s*)?`],e)}},x=function(e,t){var n={stops:[],angle:``,line:``,original:``},r,a,o;if(e.gradientSearch.lastIndex=0,r=e.gradientSearch.exec(t),r!==null)for(n=i(i({},n),{original:r[0]}),r[1]&&(n.line=r[1]),r[2]&&(n.angle=r[2]),r[3]&&(n.sideCorner=r[3]),e.colorStopSearch.lastIndex=0,a=e.colorStopSearch.exec(r[5]);a!==null;)o={color:l(a[1]).toRgbString()},a[2]&&(o.position=Number((parseInt(a[2],10)/100).toFixed(2))),n.stops.push(o),a=e.colorStopSearch.exec(r[5]);return n},S=(function(e){var t=b(),n,r=/.*gradient\s*\(((?:\([^\)]*\)|[^\)\(]*)*)\)/.exec(e);return r===null?n=`Failed to find gradient`:(n=x(t,r[1]),n.original.trim()!==r[1].trim()&&(n.parseWarning=!0),n.stops.every(function(e){return e.hasOwnProperty(`position`)})===!1&&(n=`Not correct position`)),n}),C=function(){function e(e){var t=this;this.initRgb=function(){var e=t.color.toRgb(),n=e.r,r=e.g,i=e.b;t.redValue=n,t.greenValue=r,t.blueValue=i},this.initHsb=function(){var e=t.color.toHsv(),n=e.h,r=e.s,i=e.v;t.hueValue=n,t.saturationValue=r,t.brightnessValue=i},this.toHexString=function(){return t.color.toHexString()},this.toRgbString=function(){return t.color.toRgbString()},this.toHsv=function(){return t.color.toHsv()},this.color=l(e),this.initRgb(),this.initHsb();var n=this.color.toRgb().a;this.alphaValue=Math.min(1,n)*100,this.hueValue=this.color.toHsv().h,this.saturationValue=this.color.toHsv().s,this.brightnessValue=this.color.toHsv().v,this.redValue=this.color.toRgb().r,this.greenValue=this.color.toRgb().g,this.blueValue=this.color.toRgb().b,this.lightnessValue=0}return e.isValidHex=function(e){return l(e).isValid()},Object.defineProperty(e.prototype,"hex",{get:function(){return this.color.toHex()},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"hue",{get:function(){return this.hueValue},set:function(e){this.color=l({h:e,s:this.saturation,v:this.brightness}),this.initRgb(),this.hueValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"saturation",{get:function(){return this.saturationValue},set:function(e){this.color=l({h:this.hue,s:e,v:this.brightness}),this.initRgb(),this.saturationValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"lightness",{get:function(){return this.lightnessValue},set:function(e){this.color=l({h:this.hue,s:this.saturation,l:e}),this.initRgb(),this.lightnessValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"brightness",{get:function(){return this.brightnessValue},set:function(e){this.color=l({h:this.hue,s:this.saturation,v:e}),this.initRgb(),this.brightnessValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"red",{get:function(){return this.redValue},set:function(e){var t=this.color.toRgb();this.color=l(i(i({},t),{r:e})),this.initHsb(),this.redValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"green",{get:function(){return this.greenValue},set:function(e){var t=this.color.toRgb();this.color=l(i(i({},t),{g:e})),this.initHsb(),this.greenValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"blue",{get:function(){return this.blueValue},set:function(e){var t=this.color.toRgb();this.color=l(i(i({},t),{b:e})),this.initHsb(),this.blueValue=e},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"alpha",{get:function(){return this.color.getAlpha()*100},set:function(e){this.color.setAlpha(e/100)},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"RGB",{get:function(){return[this.red,this.green,this.blue]},enumerable:!1,configurable:!0}),Object.defineProperty(e.prototype,"HSB",{get:function(){return[this.hue,this.saturation,this.brightness]},enumerable:!1,configurable:!0}),e}(),w=200,T=150,E=function(e){var t=e.rootPrefixCls,r=e.color,i=e.colorBoardHeight,a=e.onChange,o=e.setChange,s=(0,n.useRef)(),c=function(){o(!1),window.removeEventListener(`mousemove`,m),window.removeEventListener(`mouseup`,h)},l=function(){o(!1),window.removeEventListener(`touchmove`,f),window.removeEventListener(`touchend`,p)};(0,n.useEffect)(function(){return function(){c(),l()}},[]);var u=function(e){e.preventDefault(),e.buttons===1&&(c(),_({x:e.clientX,y:e.clientY}),window.addEventListener(`mousemove`,m),window.addEventListener(`mouseup`,h))},d=function(e){e.cancelable&&e.preventDefault(),e.touches.length===1&&(l(),_({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY}),window.addEventListener(`touchmove`,f,{passive:!1}),window.addEventListener(`touchend`,p,{passive:!1}))},f=function(e){e.cancelable&&e.preventDefault(),_({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY})},p=function(){l()},m=function(e){e.preventDefault(),_({x:e.clientX,y:e.clientY})},h=function(e){e.preventDefault(),_({x:e.clientX,y:e.clientY}),c()},g=function(){return t+`-board`},_=function(e){var t=s&&s.current.getBoundingClientRect(),n=e.x-t.left,i=e.y-t.top,o=t.width||w,c=t.height||T;n=Math.max(0,n),n=Math.min(n,o),i=Math.max(0,i),i=Math.min(i,c),r.saturation=n/o,r.brightness=1-i/c,a(r)},v=g(),y=new C({h:r.hue,s:1,v:1}).toHexString(),b=r.saturation*100,x=(1-r.brightness)*100;return n.createElement(`div`,{className:v,ref:s},n.createElement(`div`,{className:v+`-hsv`,style:{backgroundColor:y,height:i+`px`,minHeight:i+`px`}},n.createElement(`div`,{className:v+`-value`}),n.createElement(`div`,{className:v+`-saturation`})),n.createElement(`span`,{style:{left:`calc(`+b+`% - 7px)`,top:`calc(`+x+`% - 7px)`,backgroundColor:r.toHexString()}}),n.createElement(`div`,{className:v+`-handler`,onMouseDown:u,onTouchStart:d}))},D=function(e){var t=e.rootPrefixCls,r=e.color,i=e.onChange,a=e.setChange,o=(0,n.useRef)(),s=function(){window.removeEventListener(`mousemove`,u),window.removeEventListener(`mouseup`,d)},c=function(){a(!1),window.removeEventListener(`touchmove`,p),window.removeEventListener(`touchend`,m)};(0,n.useEffect)(function(){return function(){s(),c()}},[]);var l=function(e){e.preventDefault(),g({x:e.clientX,y:e.clientY}),window.addEventListener(`mousemove`,u),window.addEventListener(`mouseup`,d)},u=function(e){g({x:e.clientX,y:e.clientY})},d=function(e){g({x:e.clientX,y:e.clientY}),a(!1),s()},f=function(e){e.cancelable&&e.preventDefault(),e.touches.length===1&&(c(),g({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY}),window.addEventListener(`touchmove`,p,{passive:!1}),window.addEventListener(`touchend`,m,{passive:!1}))},p=function(e){e.cancelable&&e.preventDefault(),g({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY})},m=function(){c()},h=function(){return t+`-ribbon`},g=function(e){var t=o&&o.current.getBoundingClientRect(),n=t.width,a=e.x-t.left;a=Math.max(0,a),a=Math.min(a,n),r.hue=a/n*360,i(r)},_=new C({h:r.hue,s:1,v:1}).toHexString(),v=h(),y=r.hue/360*100;return n.createElement(`div`,{className:v,ref:o,onMouseDown:l,onTouchStart:f},n.createElement(`div`,{className:`color-picker-panel-ribbon-bg`}),n.createElement(`span`,{style:{left:y+`%`,backgroundColor:_}}),n.createElement(`div`,{className:v+`-handler`}))},O=function(e,t,n,r){return`rgba(`+[e,t,n,r/100].join(`,`)+`)`},k=function(e){var t=e.rootPrefixCls,r=e.color,i=e.alpha,a=e.onChange,o=e.setChange,s=(0,n.useRef)(),c=function(){window.removeEventListener(`mousemove`,d),window.removeEventListener(`mouseup`,f)},l=function(){o(!1),window.removeEventListener(`touchmove`,m),window.removeEventListener(`touchend`,h)};(0,n.useEffect)(function(){return function(){c(),l()}},[]);var u=function(e){v({x:e.clientX,y:e.clientY}),window.addEventListener(`mousemove`,d),window.addEventListener(`mouseup`,f)},d=function(e){v({x:e.clientX,y:e.clientY})},f=function(e){v({x:e.clientX,y:e.clientY}),o(!1),c()},p=function(e){e.cancelable&&e.preventDefault(),e.touches.length===1&&(l(),v({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY}),window.addEventListener(`touchmove`,m,{passive:!1}),window.addEventListener(`touchend`,h,{passive:!1}))},m=function(e){e.cancelable&&e.preventDefault(),v({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY})},h=function(){l()},g=function(){var e=r.red,t=r.green,n=r.blue;return`linear-gradient(to right, `+O(e,t,n,0)+` , `+O(e,t,n,100)+`)`},_=function(){return t+`-alpha`},v=function(e){var t=s&&s.current.getBoundingClientRect(),n=t.width,r=e.x-t.left;r=Math.max(0,r),r=Math.min(r,n),a(Math.round(r/n*100))},y=function(){var e=r.red,t=r.green,n=r.blue,a=(i||1)/100;return`rgba(`+e+`, `+t+`, `+n+`, `+a+`)`},b=_();return n.createElement(`div`,{className:b,ref:s,onMouseDown:u,onTouchStart:p},n.createElement(`div`,{className:b+`-bg`,style:{background:g()}}),n.createElement(`span`,{style:{left:i+`%`,backgroundColor:y()}}),n.createElement(`div`,{className:b+`-handler`}))},A=function(e){var t=e.alpha,r=e.className,a=e.hex,s=e.colorBoardHeight,c=e.showAlpha,l=e.onChange,u=(0,n.useRef)(),d=new C(a);d.alpha=t;var f=o((0,n.useState)({color:d,alpha:t}),2),p=f[0],m=f[1],h=o((0,n.useState)(!1),2),g=h[0],_=h[1];(0,n.useEffect)(function(){g||m({color:d,alpha:t})},[a,t]);var v=function(e){_(!0);var t=p.color;t.alpha=e,m({color:t,alpha:e}),l({hex:t.toHexString(),alpha:e})},y=function(e){_(!0),e.alpha=p.alpha,m(i(i({},p),{color:e,alpha:e.alpha})),l({hex:e.toHexString(),alpha:e.alpha})};return n.createElement(`div`,{ref:u,className:[`color-picker-panel`,r].join(` `),tabIndex:0},n.createElement(`div`,{className:`color-picker-panel-inner`},n.createElement(E,{rootPrefixCls:`color-picker-panel`,color:p.color,colorBoardHeight:s,onChange:y,setChange:_}),n.createElement(`div`,{className:`color-picker-panel-wrap`+(c?` color-picker-panel-wrap-has-alpha`:``)},n.createElement(`div`,{className:`color-picker-panel-wrap-ribbon`},n.createElement(D,{rootPrefixCls:`color-picker-panel`,color:p.color,onChange:y,setChange:_})),c&&n.createElement(`div`,{className:`color-picker-panel-wrap-alpha`},n.createElement(k,{rootPrefixCls:`color-picker-panel`,alpha:p.alpha,color:p.color,onChange:v,setChange:_})))))};r(`.input_rgba {
  position: relative;
}
.input_rgba .input_rgba-wrap {
  display: flex;
}
.input_rgba .input_rgba-wrap .input_rgba-hex {
  position: relative;
  width: 100%;
  font-size: 0;
}
.input_rgba .input_rgba-wrap .input_rgba-hex .input_rgba-hex-label {
  position: absolute;
  top: 7px;
  left: 12px;
  font-size: 16px;
  color: #929fb7;
  font-size: 14px;
  font-weight: normal;
  font-stretch: normal;
  font-style: normal;
  line-height: 1.71;
  letter-spacing: normal;
}
.input_rgba .input_rgba-wrap .input_rgba-hex input {
  padding-left: 26px;
}
.input_rgba .input_rgba-wrap .input_rgba-alpha {
  margin-left: 16px;
  position: relative;
  flex-grow: 0;
  flex-shrink: 0;
  flex-basis: 71px;
  font-size: 0;
}
.input_rgba .input_rgba-wrap .input_rgba-alpha .input_rgba-alpha-label {
  position: absolute;
  top: 16%;
  color: #929fb7;
  right: 12px;
  font-size: 16px;
}
.input_rgba .input_rgba-wrap input {
  box-sizing: border-box;
  -webkit-box-sizing: border-box;
  -moz-box-sizing: border-box;
  outline: none;
  border: none;
  box-shadow: none;
  width: 100%;
  height: 40px;
  border-radius: 4px;
  background-color: #fff;
  font-size: 16px;
  font-weight: normal;
  font-stretch: normal;
  font-style: normal;
  line-height: 24px;
  letter-spacing: normal;
  color: #312e55;
  margin-bottom: 8px;
  padding-left: 12px;
  padding-right: 12px;
  padding-top: 0;
  padding-bottom: 0;
  transition: all 0.15s ease;
  box-shadow: 0px 0px 0px 2px #bbbfc5;
}
.input_rgba .input_rgba-wrap input:hover {
  background-color: #d4e5ff;
  box-shadow: none;
}
.input_rgba .input_rgba-wrap input:focus {
  box-shadow: 0px 0px 0px 2px #6dbafd;
  background-color: #e5f3ff;
}
.input_rgba .input_rgba-wrap .input_rgba-label {
  width: 100%;
  text-transform: uppercase;
  font-size: 12px;
  font-weight: bold;
  font-stretch: normal;
  font-style: normal;
  line-height: 1.67;
  letter-spacing: 0.5px;
  text-align: center;
  color: #929fb7;
}`);var j=function(e){return e.replace(/%/i,``),e[0]===`0`&&e.length>1?e.substr(1):Number(e)>=100?100:isNaN(Number(e))?parseInt(e):e||0},M=function(e){return e?e.substr(0,3).replace(/[^\d]/g,``):``},N=function(e){return e&&e.substring(0,1)===`#`&&(e=e.substring(1)),e?e.substr(0,6).replace(/[^a-zA-Z0-9\s-]/gi,``):``},P=function(e,t){e.key===`Enter`&&t()},F=function(e){var t={wrapClass:`input_rgba-hex`,labelSymbol:!0,idInput:`rgba-hex`+Math.random()*1e4,valueInput:e.hexValue,labelText:e.labels?.hex??`Hex`,labelArea:`hex`,labelClass:`input_rgba-label`,onChangeInput:function(t){return e.onChangeHex(N(t.target.value))},name:`hex`},n={wrapClass:`input_rgba-alpha`,labelSymbol:!1,idInput:`rgba-alpha`+Math.random()*1e4,valueInput:e.alphaValue,labelText:e.labels?.alpha??`Alpha`,labelArea:`alpha`,labelClass:`input_rgba-label`,onChangeInput:function(t){return e.onChangeAlpha(M(t.target.value))},name:`alpha`};return e.showAlpha===!1?[t]:[t,n]},I=function(e){var t=e.hex,r=e.alpha,a=e.format,s=a===void 0?`rgb`:a,c=e.showAlpha,u=c===void 0||c,d=e.onChange,f=e.onSubmitChange,p=e.labels,h=p===void 0?{}:p,g=o((0,n.useState)({alpha:r,hex:t}),2),_=g[0],v=g[1],y=function(e){var t=j(e);v(i(i({},_),{alpha:Number(t)}))},b=function(e){v(i(i({},_),{hex:e}))},x=function(){var e=l(_.hex[0]===`#`?_.hex:`#`+_.hex);e.setAlpha(Number(_.alpha)/100),e&&(_.alpha!==r||_.hex!==t)?(d({hex:_.hex[0]===`#`?_.hex:`#`+_.hex,alpha:Number(_.alpha)}),f&&f(m(e.toRgbString(),s,u,_.alpha))):(v({hex:t,alpha:r}),d({hex:t,alpha:r}))};(0,n.useEffect)(function(){v({hex:t,alpha:r})},[t,r]);var S={alphaValue:_.alpha,hexValue:_.hex.replace(/#/i,``),onChangeAlpha:y,onChangeHex:b,showAlpha:u,labels:h};return n.createElement(`div`,{className:`input_rgba`},n.createElement(`div`,{className:`input_rgba-wrap`},F(S).map(function(e,t){var r=e.wrapClass,i=e.labelSymbol,a=e.idInput,o=e.valueInput,s=e.labelText,c=e.labelArea,l=e.labelClass,u=e.onChangeInput,d=e.name;return n.createElement(`div`,{className:r,key:t},i&&n.createElement(`label`,{htmlFor:`rgba-hex`,className:`input_rgba-hex-label`},`#`),d===`alpha`&&n.createElement(`label`,{htmlFor:a,className:`input_rgba-alpha-label`},`%`),n.createElement(`input`,{type:`text`,id:a,value:o,"aria-label":c,onChange:function(e){return u(e)},onBlur:x,onKeyPress:function(e){return P(e,x)}}),n.createElement(`div`,{className:l},s))})))},L=function(e){var t=e.color,r=e.setColor,a=e.activeColor,c=e.setActiveColor,u=e.setInit,d=e.format,f=d===void 0?`rgb`:d,p=e.showAlpha,m=p===void 0||p,v=e.allowAddGradientStops,y=v===void 0||v,b=(0,n.useRef)(),x=o((0,n.useState)(!1),2),S=x[0],C=x[1],w=o((0,n.useState)(!1),2),T=w[0],E=w[1],D=t.stops,O=t.type,k=t.modifier,A=function(e){if(u(!1),e.stopPropagation(),y){var n=e.target;if(n.className!==`gradient-marker`){var o=n.getBoundingClientRect(),d=e.clientX-o.left,p=Number((100/o.width*d).toFixed(0))/100,g=l(a.hex);g.setAlpha(a.alpha/100);var _=s(t.stops,[[g.toRgbString(),p,t.stops.length]]).sort(function(e,t){return e[1]-t[1]}).map(function(e,t){return e[2]=t,e});r(i(i({},t),{gradient:``+h(O,_,k,f,m),stops:_})),c(i(i({},a),{loc:p,index:_.find(function(e){return e[1]===p})[2]}))}}},j=function(){window.removeEventListener(`mousemove`,P),window.removeEventListener(`mouseup`,F)},M=function(){window.removeEventListener(`touchmove`,L),window.removeEventListener(`touchend`,R)},N=function(e,t){if(e.preventDefault(),e.stopPropagation(),e.nativeEvent.stopImmediatePropagation(),e.detail!==2&&(u(!1),e.button===0)){var n=l(t[0]);c({hex:`#`+n.toHex(),alpha:n.getAlpha()*100,loc:t[1],index:t[2]}),z({x:e.clientX,y:e.clientY}),window.addEventListener(`mousemove`,P),window.addEventListener(`mouseup`,F)}},P=function(e){var t=e.clientX,n=e.clientY;n-((b?.current)?.getBoundingClientRect()).y>80&&D.length>2?E(!0):(E(!1),z({x:t,y:n}))},F=function(e){var t=e.clientX,n=e.clientY;n-((b?.current)?.getBoundingClientRect()).y>80&&D.length>2&&C(!0),z({x:t,y:n}),j()},I=function(e,t){if(u(!1),e.cancelable&&e.preventDefault(),e.touches.length===1){M();var n=l(t[0]);c({hex:`#`+n.toHex(),alpha:n.getAlpha()*100,loc:t[1],index:t[2]}),z({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY}),window.addEventListener(`touchmove`,L,{passive:!1}),window.addEventListener(`touchend`,R,{passive:!1})}},L=function(e){e.cancelable&&e.preventDefault();var t=e.targetTouches[0].clientX,n=e.targetTouches[0].clientY;n-((b?.current)?.getBoundingClientRect()).y>80&&D.length>2?E(!0):(E(!1),z({x:t,y:n}))},R=function(){M()},z=function(e){var t=b&&b.current.getBoundingClientRect(),n=t.width,r=e.x-t.left;r=Math.max(0,r),r=Math.min(r,n);var a=Number((100/t.width*r).toFixed(0))/100;c(function(e){return i(i({},e),{loc:a})})},B=function(){if(!(D.length<=2)){var e=D.filter(function(e){return e[2]!==a.index}).map(function(e,t){return e[2]=t,e}),n=g(e[e.length-1][0]),o=e[e.length-1][1],s=_([n[0],n[1],n[2]]),l=e[e.length-1][2];return C(!1),E(!1),c({hex:s,alpha:Number(Math.round(n[3]*100)),loc:o,index:l}),r(i(i({},t),{gradient:``+h(O,e,k,f,m),stops:e}))}};return(0,n.useEffect)(function(){if(S)return B();var e=D.map(function(e){return a.index===e[2]?[e[0],a.loc,e[2]]:e});r(i(i({},t),{gradient:``+h(O,e,k,f,m),stops:e}))},[a.loc,S]),(0,n.useEffect)(function(){return function(){j(),M()}},[]),n.createElement(`div`,{className:`gradient-stops`,onClick:function(e){return A(e)},ref:b},n.createElement(`div`,{className:`gradient-stop-preview`,style:{background:`linear-gradient(to right, `+D.map(function(e){return e[0]+` `+e[1]*100+`%`}).join(`, `)+`)`}}),n.createElement(`div`,{className:`gradient-stop-marker`},D.map(function(e){var t=e[1]*100,r=e[0];return n.createElement(`div`,{key:r+t+Math.random()*100,className:`gradient-marker`+(T&&a.index===e[2]?` hide`:``)+(!T&&a.index===e[2]?` active`:``),style:{left:Math.abs(Math.min(t,100))+`%`,color:r},onTouchStart:function(t){return I(t,e)},onMouseDown:function(t){return N(t,e)},onClick:function(e){return e.stopPropagation()},onDoubleClick:B})})))},R=function(e,t,n){var r=t?`solid`:n?`gradient`:`solid`,i=l(e).isValid();if(e){if(e===`transparent`||i&&!e.trim().startsWith(`radial-gradient`)&&!e.trim().startsWith(`linear-gradient`))return r=`solid`;var a=g(e);if(a){if(v([a[0],a[1],a[2]]))return r=`solid`}else return r=`gradient`}return r},z=function(e,t){if(!e.length||!Array.isArray(e))return[];var n=s(new Set(e));switch(t){case`solid`:return n.filter(function(e,t){return!(!l(e).isValid()||e.trim().startsWith(`radial-gradient`)||e.trim().startsWith(`linear-gradient`))});case`grad`:return n.filter(function(e,t){var n=S(e);return n===`Failed to find gradient`?!1:n===`Not correct position`?(console.warn(`Incorrect gradient default value. You need to indicate the location for the colors. We ignore this gradient value`),!1):!(t>100)});default:return[]}},B=function(e,t){if(e instanceof Array&&t instanceof Array){if(e.length!==t.length)return!1;for(var n=0;n<e.length;n++)if(!B(e[n],t[n]))return!1;return!0}return e===t},V=function(e,t){var n,r,i=Object.keys(e),o=Object.keys(t);if(i.length!==o.length)return!1;try{for(var s=a(i),c=s.next();!c.done;c=s.next()){var l=c.value;if(e[l]!==t[l])return!1}}catch(e){n={error:e}}finally{try{c&&!c.done&&(r=s.return)&&r.call(s)}finally{if(n)throw n.error}}return!0},H=[`#FF6900`,`#FCB900`,`#7BDCB5`,`#00D084`,`#8ED1FC`,`#0693E3`,`#ABB8C3`,`#607d8b`,`#EB144C`,`#F78DA7`,`#ba68c8`,`#9900EF`,`linear-gradient(0deg, rgb(255, 177, 153) 0%, rgb(255, 8, 68) 100%)`,`linear-gradient(270deg, rgb(251, 171, 126) 8.00%, rgb(247, 206, 104) 92.00%)`,`linear-gradient(315deg, rgb(150, 230, 161) 8.00%, rgb(212, 252, 121) 92.00%)`,`linear-gradient(to left, rgb(249, 240, 71) 0%, rgb(15, 216, 80) 100%)`,`linear-gradient(315deg, rgb(194, 233, 251) 8.00%, rgb(161, 196, 253) 92.00%)`,`linear-gradient(0deg, rgb(0, 198, 251) 0%, rgb(0, 91, 234) 100%)`,`linear-gradient(0deg, rgb(167, 166, 203) 0%, rgb(137, 137, 186) 51.00%, rgb(137, 137, 186) 100%)`,`linear-gradient(0deg, rgb(80, 82, 133) 0%, rgb(88, 94, 146) 15.0%, rgb(101, 104, 159) 28.00%, rgb(116, 116, 176) 43.00%, rgb(126, 126, 187) 57.00%, rgb(131, 137, 199) 71.00%, rgb(151, 149, 212) 82.00%, rgb(162, 161, 220) 92.00%, rgb(181, 174, 228) 100%)`,`linear-gradient(270deg, rgb(255, 126, 179) 0%, rgb(255, 117, 140) 100%)`,`linear-gradient(90deg, rgb(120, 115, 245) 0%, rgb(236, 119, 171) 100%)`,`linear-gradient(45deg, #2e266f 0.00%, #9664dd38 100.00%)`,`radial-gradient(circle at center, yellow 0%, #009966 50%, purple 100%)`],U=[{pos:`tl`,css:`circle at left top`,active:!1},{pos:`tm`,css:`circle at center top`,active:!1},{pos:`tr`,css:`circle at right top`,active:!1},{pos:`l`,css:`circle at left`,active:!1},{pos:`m`,css:`circle at center`,active:!0},{pos:`r`,css:`circle at right`,active:!1},{pos:`bl`,css:`circle at left bottom`,active:!1},{pos:`bm`,css:`circle at center bottom`,active:!1},{pos:`br`,css:`circle at right bottom`,active:!1}],W=(0,n.memo)(function(e){var t=e.color,r=e.setColor,a=e.activeColor,s=e.setActiveColor,c=e.setInit,l=e.format,u=l===void 0?`rgb`:l,d=e.showAlpha,f=d===void 0||d,p=e.showGradientResult,m=p===void 0||p,g=e.showGradientStops,_=g===void 0||g,v=e.showGradientMode,y=v===void 0||v,b=e.showGradientAngle,x=b===void 0||b,S=e.showGradientPosition,C=S===void 0||S,w=e.allowAddGradientStops,T=w===void 0||w,E=(0,n.useRef)(),D=t.stops,O=t.gradient,k=t.type,A=t.modifier,j=o((0,n.useState)(U),2),M=j[0],N=j[1],P=function(){switch(c(!1),k){case`linear`:var e=M.find(function(e){return e.active});r(i(i({},t),{modifier:e?.css||A,gradient:``+h(`radial`,D,e?.css||A,u,f),type:`radial`}));break;case`radial`:r(i(i({},t),{gradient:``+h(`linear`,D,180,u,f),type:`linear`}))}},F=function(e){c(!1);var n=e.target.getAttribute(`data-pos`),a=M.map(function(e){return e.pos===n?i(i({},e),{active:!0}):i(i({},e),{active:!1})});N(a);var o=a.find(function(e){return e.active});r(i(i({},t),{modifier:o?.css||A,gradient:``+h(`radial`,D,o?.css||A,u,f)}))},I=function(){window.removeEventListener(`mousemove`,B),window.removeEventListener(`mouseup`,V)},R=function(){window.removeEventListener(`touchmove`,W),window.removeEventListener(`touchend`,G)},z=function(e){if(e.preventDefault(),c(!1),e.button===0){var t=e.clientX,n=e.clientY,r=e.shiftKey,i=e.ctrlKey*2;e.target.className!==`gradient-mode`&&k===`linear`&&(K({x:t,y:n,shiftKey:r,ctrlKey:i}),window.addEventListener(`mousemove`,B),window.addEventListener(`mouseup`,V))}},B=function(e){K({x:e.clientX,y:e.clientY,shiftKey:e.shiftKey,ctrlKey:e.ctrlKey*2})},V=function(e){K({x:e.clientX,y:e.clientY,shiftKey:e.shiftKey,ctrlKey:e.ctrlKey*2}),I()},H=function(e){c(!1),e.cancelable&&e.preventDefault(),e.touches.length===1&&(R(),K({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY,shiftKey:!1,ctrlKey:0}),window.addEventListener(`touchmove`,W,{passive:!1}),window.addEventListener(`touchend`,G,{passive:!1}))},W=function(e){e.cancelable&&e.preventDefault(),K({x:e.targetTouches[0].clientX,y:e.targetTouches[0].clientY,shiftKey:!1,ctrlKey:0})},G=function(){R()},K=function(e){var n=E&&E.current.getBoundingClientRect(),a=n.left+n.width/2,o=n.top+n.height/2,s=Math.atan2(e.x-a,e.y-o)-Math.PI,c=Math.abs(s*180/Math.PI),l=c-c%(45/[1,2,4][Number(e.shiftKey||e.ctrlKey)]);r(i(i({},t),{gradient:``+h(k,D,l,u,f),modifier:l}))};return(0,n.useEffect)(function(){return function(){I(),R()}},[]),(0,n.useEffect)(function(){if(k===`radial`){var e=M.find(function(e){return e.css===A});r(i(i({},t),{modifier:e?.css||A,gradient:``+h(`radial`,D,e?.css||A,u,f)})),N(U.map(function(e){return e.css===A?i(i({},e),{active:!0}):i(i({},e),{active:!1})}))}},[A]),n.createElement(`div`,{className:`gradient-interaction`},m&&n.createElement(`div`,{className:`gradient-result`,onMouseDown:x?z:void 0,onTouchStart:x?H:void 0,style:{background:O}},y&&n.createElement(`div`,{"data-mode":k,className:`gradient-mode`,onClick:function(){return P()}}),x&&n.createElement(`div`,{className:`gradient-angle`,ref:E,style:{visibility:k===`linear`?`visible`:`hidden`}},n.createElement(`div`,{style:{transform:`rotate(`+(typeof A==`number`?A-90+`deg`:A)+`)`}})),C&&n.createElement(`div`,{className:`gradient-pos`,style:{opacity:k===`radial`?`1`:`0`,visibility:k===`radial`?`visible`:`hidden`}},M.map(function(e){return n.createElement(`div`,{key:e.pos,"data-pos":e.pos,className:e.active?`gradient-active`:``,onClick:function(e){return F(e)}})}))),_&&n.createElement(L,{color:t,setColor:r,activeColor:a,setActiveColor:s,setInit:c,format:u,showAlpha:f,allowAddGradientStops:T}))},function(e,t){return!!(B(e.color.stops,t.color.stops)&&e.color.modifier===t.color.modifier&&e.color.type===t.color.type&&V(e.activeColor,t.activeColor))}),G=function(e){var t=e.defaultColors,r=t===void 0?[]:t,i=e.setColor,a=e.setActiveColor,s=e.onDefaultColorSelect,c=e.setInit,l=e.colorType,d=o((0,n.useState)(-1),2),f=d[0],m=d[1],h=o((0,n.useState)([]),2),v=h[0],y=h[1];(0,n.useEffect)(function(){y(l===`gradient`?z(r,`grad`).map(function(e){return p(e)}):z(r,`solid`))},[]);var b=function(e,t){if(t!==f){if(l===`gradient`&&typeof e!=`string`){var n=e.stops,r=g(n[n.length-1][0]),o=n[n.length-1][1],d=_([r[0],r[1],r[2]]),p=n[n.length-1][2];c(!1),s?.(e?.gradient),i(e),a&&a({hex:d,alpha:Number(Math.round(r[3]*100)),loc:o,index:p}),m(t)}else l!==`gradient`&&typeof e==`string`&&(c(!1),s?.(e),i(u(e)),m(t))}};return!Array.isArray(r)||!r.length?null:n.createElement(`div`,{className:`default-color-panel`},v.map(function(e,t){switch(l){case`gradient`:if(typeof e!=`string`){var r=e.gradient;return n.createElement(`div`,{onClick:function(){return b(e,t)},key:e.gradient+t,className:`default-color-panel_item`+(f===t?` default-color-panel_item-active`:``),style:{background:r}},n.createElement(`div`,{className:`item_qub`}))}return null;case`solid`:return typeof e==`string`?n.createElement(`div`,{onClick:function(){return b(e,t)},key:e+t,className:`default-color-panel_item`+(f===t?` default-color-panel_item-active`:``),style:{background:e,boxShadow:f===t?e+` 0px 0px 4px`:`none`}},n.createElement(`div`,{className:`item_qub`})):null;default:return null}}))},K=function(e){var t=e.value,r=t===void 0?`#ffffff`:t,a=e.onChange,s=a===void 0?function(){return{}}:a,c=e.onDefaultColorSelect,u=c===void 0?function(){return{}}:c,f=e.format,m=f===void 0?`rgb`:f,v=e.debounceMS,y=v===void 0?300:v,b=e.debounce,x=b===void 0||b,S=e.showAlpha,C=S===void 0||S,w=e.showInputs,T=w===void 0||w,E=e.showGradientResult,D=E===void 0||E,O=e.showGradientStops,k=O===void 0||O,j=e.showGradientMode,M=j===void 0||j,N=e.showGradientAngle,P=N===void 0||N,F=e.showGradientPosition,L=F===void 0||F,R=e.allowAddGradientStops,z=R===void 0||R,B=e.colorBoardHeight,V=B===void 0?120:B,H=e.defaultColors,U=e.labels,K=U===void 0?{}:U,q=(0,n.useCallback)(function(){return p(r)},[r])(),J=q.stops,ee=g(J[J.length-1][0]),te=J[J.length-1][1],ne=_([ee[0],ee[1],ee[2]]),re=J[J.length-1][2],Y=o((0,n.useState)(!0),2),ie=Y[0],ae=Y[1],oe=o((0,n.useState)({hex:ne,alpha:Number(Math.round(ee[3]*100)),loc:te,index:re}),2),X=oe[0],Z=oe[1],se=o((0,n.useState)(q),2),Q=se[0],ce=se[1],$=d(Q,y);(0,n.useEffect)(function(){if(x&&$&&ie===!1){if($.gradient===q.gradient)return;s&&s($.gradient)}else if(ie===!1){if($.gradient===q.gradient)return;s&&s($.gradient)}},[$]),(0,n.useEffect)(function(){ce(q);var e=q.stops.find(function(e){return e[2]===X.index});if(e){var t=l(String(e[0]));`#`+t.toHex()!==X.hex&&Z(i(i({},X),{hex:`#`+t.toHex(),alpha:t.getAlpha()*100}))}},[r]);var le=(0,n.useCallback)(function(e){ae(!1),Z(i(i({},X),{hex:e.hex,alpha:Number(Math.round(e.alpha))}));var t=Q.stops,n=Q.type,r=Q.modifier,a=l(e.hex);a.setAlpha(e.alpha/100);var o=t.map(function(e){return e[1]===X.loc?[a.toRgbString(),e[1],e[2]]:e});ce(i(i({},Q),{gradient:``+h(n,o,r,m,C),stops:o}))},[X,Q]);return n.createElement(`div`,{className:`colorpicker`},n.createElement(A,{hex:X.hex,alpha:X.alpha,showAlpha:C,onChange:le,colorBoardHeight:V}),T&&n.createElement(I,{hex:X.hex,alpha:X.alpha,showAlpha:C,onChange:function(e){return Z(function(t){return i(i({},t),{hex:e.hex,alpha:e.alpha})})},onSubmitChange:function(e){var t=g(e);le({hex:_([t[0],t[1],t[2]]),alpha:t[3]*100})},labels:K}),n.createElement(W,{color:Q,setColor:ce,activeColor:X,setActiveColor:Z,setInit:ae,format:m,showAlpha:C,showGradientResult:D,showGradientStops:k,showGradientMode:M,showGradientAngle:P,showGradientPosition:L,allowAddGradientStops:z}),n.createElement(G,{defaultColors:H,setColor:ce,setActiveColor:Z,setInit:ae,onDefaultColorSelect:u,colorType:`gradient`}))},q=function(e){var t=e.value,r=t===void 0?`#ffffff`:t,i=e.onChange,a=i===void 0?function(){return{}}:i,s=e.onDefaultColorSelect,c=s===void 0?function(){return{}}:s,f=e.format,p=f===void 0?`rgb`:f,h=e.debounceMS,g=h===void 0?300:h,_=e.debounce,v=_===void 0||_,y=e.showAlpha,b=y===void 0||y,x=e.showInputs,S=x===void 0||x,C=e.colorBoardHeight,w=C===void 0?120:C,T=e.defaultColors,E=e.labels,D=E===void 0?{}:E,O=(0,n.useRef)(null),k=o((0,n.useState)(!0),2),j=k[0],M=k[1],N=o((0,n.useState)(u(r)),2),P=N[0],F=N[1],L=d(P,g);return(0,n.useEffect)(function(){if(v&&L&&j===!1){r===`transparent`&&P.alpha===0&&(P.alpha=100);var e=l(P.hex);if(e.setAlpha(P.alpha/100),l(e).toRgbString()===l(r).toRgbString())return;a(m(e.toRgbString(),p,b,L.alpha))}},[L]),(0,n.useEffect)(function(){F(u(r))},[r]),n.createElement(`div`,{ref:O,className:`colorpicker`},n.createElement(A,{hex:P.hex,alpha:P.alpha,colorBoardHeight:w,showAlpha:b,onChange:function(e){M(!1),F({hex:e.hex,alpha:Math.round(e.alpha)})}}),S&&n.createElement(I,{hex:P.hex,alpha:P.alpha,format:p,showAlpha:b,onChange:F,onSubmitChange:a,labels:D}),n.createElement(G,{defaultColors:T,setColor:F,setInit:M,onDefaultColorSelect:c,colorType:`solid`}))};r(`.popup_tabs {
  position: relative;
  background-color: #ffffff;
  box-shadow: 0 8px 24px 0 rgba(0, 0, 0, 0.12);
  border-radius: 6px;
}
.popup_tabs-header {
  width: 100%;
  height: 49px;
  box-shadow: inset 0 2px 6px 0 rgba(0, 0, 0, 0.04);
  background-color: #f6f7f9;
  display: flex;
  border-radius: 6px;
  border-bottom-right-radius: 0px;
  border-bottom-left-radius: 0px;
  overflow: hidden;
}
.popup_tabs-header .popup_tabs-header-label {
  width: 100%;
  height: 49px;
  font-size: 14px;
  font-weight: bold;
  font-stretch: normal;
  font-style: normal;
  line-height: 24px;
  letter-spacing: 0.5px;
  text-align: center;
  color: #929fb7;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  text-transform: uppercase;
}
.popup_tabs-header .popup_tabs-header-label-active {
  background-color: #ffffff;
  cursor: default;
  color: #312e55;
}
.popup_tabs-body {
  padding: 16px;
}`);var J=function(e){var t=e.children,r=e.activeTab,i=e.popupWidth,a=n.Children.map(t,function(e){return n.cloneElement(e,{activeTab:r})});return n.createElement(`div`,{className:`popup_tabs`,style:{width:i+`px`}},a)},ee=function(e){var t=e.children,r=e.activeTab,i=e.tabName,a=e.onClick;return n.createElement(`div`,{className:`popup_tabs-header-label`+(r===i?` popup_tabs-header-label-active`:``),onClick:a},t)},te=function(e){var t=e.children,r=e.activeTab,i=n.Children.map(t,function(e){return n.cloneElement(e,{activeTab:r})});return n.createElement(`div`,{className:`popup_tabs-header`},i)},ne=function(e){var t=e.children,r=e.activeTab,i=n.Children.map(t,function(e){return n.cloneElement(e,{activeTab:r})});return n.createElement(`div`,{className:`popup_tabs-body`},i)},re=function(e){var t=e.children;return e.activeTab===e.tabName?n.createElement(`div`,{className:`popup_tabs-body-item`},t):null},Y=function(e){var t=e.value,r=t===void 0?`#ffffff`:t,i=e.format,a=i===void 0?`rgb`:i,s=e.gradient,c=s!==void 0&&s,l=e.solid,u=l===void 0||l,d=e.debounceMS,f=d===void 0?300:d,p=e.debounce,m=p===void 0||p,h=e.showAlpha,g=h===void 0||h,_=e.showInputs,v=_===void 0||_,y=e.showGradientResult,b=y===void 0||y,x=e.showGradientStops,S=x===void 0||x,C=e.showGradientMode,w=C===void 0||C,T=e.showGradientAngle,E=T===void 0||T,D=e.showGradientPosition,O=D===void 0||D,k=e.allowAddGradientStops,A=k===void 0||k,j=e.popupWidth,M=j===void 0?267:j,N=e.colorBoardHeight,P=N===void 0?120:N,F=e.defaultColors,I=F===void 0?H:F,L=e.defaultActiveTab,z=e.onChangeTabs,B=e.onChange,V=B===void 0?function(){return{}}:B,U=e.onDefaultColorSelect,W=U===void 0?function(){return{}}:U,G=e.labels,Y=G===void 0?{}:G,ie=o((0,n.useState)(L??R(r,u,c)),2),ae=ie[0],oe=ie[1],X=function(e){V(e)},Z=function(e){V(e)},se=function(e){oe(e),typeof z==`function`&&z&&z(e)},Q=(0,n.useMemo)(function(){return[u&&{name:`solid`,label:Y.solid??`Solid`},c&&{name:`gradient`,label:Y.gradient??`Gradient`}].filter(Boolean)},[u,c,Y]);return n.createElement(J,{activeTab:ae,popupWidth:M},Q?.length>1?n.createElement(te,null,Q?.map(function(e){return n.createElement(ee,{key:e.name,tabName:e.name,onClick:function(){return se(e.name)}},e.label)})):n.createElement(n.Fragment,null),n.createElement(ne,null,Q?.map(function(e){switch(e.name){case`solid`:return n.createElement(re,{key:e.name,tabName:`solid`},n.createElement(q,{onChange:X,onDefaultColorSelect:W,value:r,format:a,defaultColors:I,debounceMS:f,debounce:m,showAlpha:g,showInputs:v,colorBoardHeight:P,labels:Y}));case`gradient`:return n.createElement(re,{key:e.name,tabName:`gradient`},n.createElement(K,{onChange:Z,onDefaultColorSelect:W,value:r,format:a,defaultColors:I,debounceMS:f,debounce:m,showAlpha:g,showInputs:v,showGradientResult:b,showGradientStops:S,showGradientMode:w,showGradientAngle:E,showGradientPosition:O,allowAddGradientStops:A,colorBoardHeight:P,labels:Y}));default:return n.createElement(n.Fragment,null)}})))};export{Y as t};