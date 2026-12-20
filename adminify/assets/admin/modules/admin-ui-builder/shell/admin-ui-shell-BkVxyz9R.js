import{n as e,t}from"../../../chunks/vendor-react-Bss6qGM2.js";import{a as n,n as r,o as i,r as a,t as o}from"../../../chunks/base-BvmBO7Uv.js";import{f as s,l as c,o as l,r as u}from"../../../chunks/Logo-CFsMBJ_9.js";var d=e(),f=t();function p(){let e=i(`adminmenu`,c);return(0,f.jsx)(u,{value:{layout:l,menu:e},children:(0,f.jsx)(n,{})})}var m={"#query-monitor-container":`
    #query-monitor-main#query-monitor-main {
      --qm-admin-toolbar-height: var(--pxlbsadminify-theme-top);
    }
    #query-monitor-main#query-monitor-main.wp-admin:not(.qm-show-right) {
      left: var(--pxlbsadminify-theme-left) !important;
      right: 0 !important;
      width: auto !important;
    }
  `};function h(){for(let[e,t]of Object.entries(m)){let n=document.querySelector(e)?.shadowRoot;if(!n)continue;let r=new CSSStyleSheet;r.replaceSync(t),n.adoptedStyleSheets=[...n.adoptedStyleSheets,r]}}function g(){document.readyState===`complete`?h():window.addEventListener(`load`,h,{once:!0})}async function _(e){a(l);let t=e.attachShadow({mode:`open`}),n=document.createElement(`style`);n.textContent=[o,await r(l.id),s().pluginCss].join(`
`),t.appendChild(n);let i=document.createElement(`div`);t.appendChild(i),(0,d.createRoot)(i).render((0,f.jsx)(p,{}))}var v=document.getElementById(`pxlbsadminify-admin-theme`);v&&!v.shadowRoot&&(_(v),g());