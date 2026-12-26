const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["../../../assets/WidgetSettings-B8QKZ2KX.js","../../../assets/rolldown-runtime-XKyaHtl9.js","../../../assets/dndkit-BL2FCuuA.js","../../../assets/Widget-BHNoBVTG.js","../../../assets/widgetSettingsSchema-DM3EJR5d.js","../../../assets/has-slot-DJv86HKx-C4KdpQ7u.js","../../../assets/lit-D5q-LYdm.js","../../../assets/preload-helper-CoO00wau.js","../../../assets/react-vendor-By2L_FXW.js","../../../assets/pk-button-Dzt2a5Nc-CEqIEUhd.js","../../../assets/icon.styles-KWvfi7RV-vM0rrR0v.js","../../../assets/button-group-item.styles-D7tuu-sr-BcaoZKVi.js","../../../assets/_baseGet-BhAn9MaR.js","../../../assets/supports-popover-BCqyOPtO-BVBIY4Jg.js","../../../assets/widgetSettingsSchema-rxRvWZBa.css","../../../assets/forms-f1YiXO_U.js","../../../assets/MetrixConfig-YjIYc2Vt.js","../../../assets/Field-BGYrRqC3.js","../../../assets/pk-form-associated-element-Doh2K3pG-BllOyuJl.js","../../../assets/mirror-validator-BkZlEv1Z-BuTMKpbu.js","../../../assets/pk-clear-DHxP_2cm-BHgvcQ98.js","../../../assets/pk-dialog-C0C1hA2t-BF96gvhe.js","../../../assets/pk-select-ChyueLu2-DZrSM6lB.js","../../../assets/option-filter-DNpqxfAw-DGxUs--V.js","../../../assets/pk-state-panel-DE2B4F3O-Br8fD0pl.js","../../../assets/useWidgetSettingsForm-B0Fe8M_2.js"])))=>i.map(i=>d[i]);
import{r as e}from"../../../assets/rolldown-runtime-XKyaHtl9.js";import{a as t,c as n,i as r,n as i,o as a,r as o,s,t as c,u as l,w as u}from"../../../assets/MetrixConfig-YjIYc2Vt.js";import{t as d}from"../../../assets/forms-f1YiXO_U.js";import{a as f,c as p,d as m,i as h,l as g,o as _,p as v,r as y,s as b,t as x,u as S}from"../../../assets/dndkit-BL2FCuuA.js";import{t as C}from"../../../assets/SelectInput-BAT9ixHE.js";import{a as w,c as T,i as E,l as D,n as O,o as k,r as A,s as j}from"../../../assets/Widget-BHNoBVTG.js";import{C as M,E as N,O as P,S as F,T as I,_ as ee,c as te,g as ne,h as re,m as ie,o as ae,p as oe,s as se,u as L}from"../../../assets/widgetSettingsSchema-DM3EJR5d.js";import{n as ce}from"../../../assets/react-vendor-By2L_FXW.js";import{a as le,r as ue,t as de}from"../../../assets/preload-helper-CoO00wau.js";import{a as R,c as z,o as B,r as V,s as H,t as fe}from"../../../assets/has-slot-DJv86HKx-C4KdpQ7u.js";import{a as pe,i as me,r as he}from"../../../assets/pk-state-panel-DE2B4F3O-Br8fD0pl.js";import{a as ge,c as U,d as W,f as G,l as K,p as q}from"../../../assets/lit-D5q-LYdm.js";import{t as _e}from"../../../assets/WidgetLarge-BERtZTHN.js";import{t as ve}from"../../../assets/WidgetSmall-1FO0rFnl.js";var J=e(v(),1),Y=ce(),ye=(0,J.lazy)(()=>de(()=>import(`../../../assets/WidgetSettings-B8QKZ2KX.js`).then(e=>({default:e.WidgetSettings})),__vite__mapDeps([0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24,25]),import.meta.url));function be({open:e,onOpenChange:n}){let r=M(e=>e.newWidget);return(0,Y.jsx)(t,{className:`metrix-widget-settings-dialog`,open:e,label:Craft.t(`metrix`,`Add New Widget`),onPkOpenChange:e=>{n(!!e.detail?.open)},children:e?(0,Y.jsx)(J.Suspense,{fallback:(0,Y.jsx)(`div`,{role:`status`,children:Craft.t(`metrix`,`Loading…`)}),children:(0,Y.jsx)(ye,{isNew:!0,newWidget:r,onClose:()=>n(!1)})}):null})}function xe({buttonSize:e}){let[t,n]=(0,J.useState)(!1);return M(e=>e.canManageViewLayouts)?(0,Y.jsxs)(Y.Fragment,{children:[(0,Y.jsxs)(I,{type:`button`,variant:`default`,size:e,onClick:()=>n(!0),children:[(0,Y.jsx)(P,{slot:`start`,icon:`plus`}),Craft.t(`metrix`,`New widget`)]}),(0,Y.jsx)(be,{open:t,onOpenChange:n})]}):null}var Se=e=>new URLSearchParams(window.location.search).get(e),Ce=(e,t,{replace:n=!1}={})=>{let r=new URLSearchParams(window.location.search);r.set(e,t);let i=`${window.location.pathname}?${r.toString()}${window.location.hash}`;window.history[n?`replaceState`:`pushState`]({},``,i)},we=(e,t=[])=>t.some(t=>t.value===e)?e:t[0]?.value,Te=()=>(0,Y.jsx)(`svg`,{xmlns:`http://www.w3.org/2000/svg`,viewBox:`0 0 24 24`,fill:`none`,stroke:`currentColor`,strokeWidth:`3`,className:`size-4`,"aria-hidden":`true`,children:(0,Y.jsx)(`path`,{strokeLinecap:`round`,strokeLinejoin:`round`,d:`M6 18 18 6M6 6l12 12`})}),Ee=({widget:e,handleWidthChange:t,handleRemove:n,dragHandleProps:r=null,className:a})=>(0,Y.jsxs)(`div`,{className:N(`metrix-layout-settings-row flex items-start gap-2`,a),children:[(0,Y.jsx)(`div`,{className:`shrink-0 text-gray-400`,children:e.component?.meta?.icon&&(0,Y.jsx)(P,{icon:e.component.meta.icon,className:`size-5`})}),(0,Y.jsxs)(`div`,{className:`min-w-0 flex-1`,children:[(0,Y.jsxs)(`div`,{className:`text-sm font-medium leading-tight`,children:[e.data.dimensionLabel&&`${e.data.dimensionLabel} - `,e.data.metricLabel]}),(0,Y.jsxs)(`div`,{className:`text-xs font-medium text-gray-400`,children:[e.component?.meta?.name||Craft.t(`metrix`,`Widget type unavailable`),` - `,e.data.periodLabel]})]}),(0,Y.jsxs)(`div`,{className:`metrix-layout-settings-row__actions`,children:[(0,Y.jsx)(i,{value:e.data.width,onChange:t}),(0,Y.jsx)(`button`,{type:`button`,className:`metrix-layout-settings-row__btn metrix-layout-settings-row__btn--drag`,title:Craft.t(`metrix`,`Drag to reorder`),"aria-label":Craft.t(`metrix`,`Drag to reorder`),...r,children:(0,Y.jsx)(P,{icon:`grip-move`,className:`size-4`})}),(0,Y.jsx)(`button`,{type:`button`,className:`metrix-layout-settings-row__btn metrix-layout-settings-row__btn--danger`,title:Craft.t(`metrix`,`Remove Widget`),"aria-label":Craft.t(`metrix`,`Remove Widget`),onClick:n,children:(0,Y.jsx)(Te,{})})]})]}),De=({widget:e,handleWidthChange:t,handleRemove:n})=>{let{attributes:r,listeners:i,setNodeRef:a,setActivatorNodeRef:o,transform:s,transition:c,isDragging:l}=y({id:e.__id}),u={transform:m.Translate.toString(s),transition:c};return(0,Y.jsx)(`div`,{ref:a,style:u,className:N(`metrix-layout-settings-sortable`,l&&`metrix-layout-settings-sortable--dragging`),children:(0,Y.jsx)(Ee,{widget:e,handleWidthChange:t,handleRemove:n,dragHandleProps:{ref:o,...r,...i}})})},Oe=`(min-width: 768px)`,ke=e=>{let t=window.matchMedia?.(Oe);return t?.addEventListener(`change`,e),()=>t?.removeEventListener(`change`,e)},Ae=()=>window.matchMedia?.(Oe).matches??!0,je=()=>!0,Me=()=>{let e=M(e=>e.canManageViewLayouts),t=k(e=>e.widgets),n=k(e=>e.reorderWidgets),i=k(e=>e.updateWidget),a=k(e=>e.removeWidget),[s,c]=(0,J.useState)(!1),l=(0,J.useSyncExternalStore)(ke,Ae,je),u=S(g(b,{activationConstraint:{delay:0,tolerance:5}}),g(_));if(!e)return null;let d=async({active:e,over:r})=>{if(e.id!==r?.id){let i=t.find(t=>t.__id===e.id),a=t.find(e=>e.__id===r?.id);i&&a&&await n(i,a)}},m=(e,t)=>{i(e,{width:t},!1)},v=e=>{window.confirm(Craft.t(`metrix`,`Are you sure you want to delete this widget? This action cannot be undone.`))&&a(e)};return(0,Y.jsxs)(j,{open:s,placement:l?`left-start`:`bottom-end`,sideOffset:3,flush:!0,withArrow:!0,className:`metrix-layout-settings-popover`,onPkOpenChange:e=>{let t=!!(e.detail?.open??e.target?.open);c(t)},children:[(0,Y.jsx)(I,{slot:`trigger`,type:`button`,variant:`default`,className:`metrix-layout-settings-trigger`,title:Craft.t(`metrix`,`Layout settings`),"aria-label":Craft.t(`metrix`,`Layout settings`),children:(0,Y.jsx)(P,{icon:`gear`})}),(0,Y.jsx)(`div`,{className:`metrix-layout-settings-panel`,children:s?(0,Y.jsx)(f,{sensors:u,collisionDetection:p,modifiers:[r,o],onDragEnd:d,children:(0,Y.jsx)(x,{strategy:h,items:t.map(e=>e.__id),children:(0,Y.jsx)(`div`,{className:`flex flex-col gap-4`,children:t.map(e=>(0,Y.jsx)(De,{widget:e,handleWidthChange:t=>m(e,t),handleRemove:()=>v(e)},e.__id))})})}):null})]})},Ne=({viewOptions:e,currentView:t,onChangeView:n,periodOptions:r,globalPeriod:i,onGlobalPeriodChange:a,showViewSelect:o,showHeaderActions:s,showGlobalPeriod:c})=>{let l=M(e=>e.canManageViewLayouts),u=D(r);return(0,Y.jsxs)(`header`,{className:`flex flex-wrap items-center justify-between mb-4 gap-x-4 gap-y-2`,children:[(0,Y.jsxs)(`div`,{className:`flex flex-wrap items-center gap-x-4 gap-y-2 min-w-0`,children:[(0,Y.jsx)(`h1`,{className:`font-bold text-lg shrink-0`,title:Craft.t(`metrix`,`Dashboard`),children:Craft.t(`metrix`,`Dashboard`)}),o&&e.length>1&&(0,Y.jsx)(C,{className:`shrink-0`,options:e,value:t,onChange:n}),c&&u.length>0&&(0,Y.jsx)(T,{className:`shrink-0`,periodOptions:r,value:i,placeholder:Craft.t(`metrix`,`Date range`),clearable:!0,onChange:a})]}),s&&l&&(0,Y.jsxs)(`div`,{className:`flex gap-2 shrink-0 ms-auto`,children:[(0,Y.jsx)(xe,{}),(0,Y.jsx)(Me,{})]})]})},Pe=(0,J.memo)(({widget:e})=>{let t=te(e.data?.type)??e.component;if(t===null)return null;let n=Number(e.data.width),r=N(`col-span-1`,n===2?`lg:col-span-2`:``,n===3?`lg:col-span-3`:``);return(0,Y.jsx)(J.Suspense,{fallback:(0,Y.jsx)(`div`,{className:r,"aria-busy":`true`}),children:(0,Y.jsx)(t,{widget:e,wrapperClassName:r})})}),Fe=({widgets:e,loading:t})=>(0,Y.jsx)(`div`,{className:N(`grid auto-rows-widgets gap-4 grid-cols-1 md:grid-cols-2 lg:grid-cols-3`,t?`opacity-10`:``),children:e.map(e=>(0,Y.jsx)(Pe,{widget:e},e.__id))}),Ie=({slot:e,variant:t,loading:n,onPresetSelect:r,onNewWidget:i})=>{let a=M(e=>e.presets);return(0,Y.jsxs)(E,{slot:e,placement:`bottom-start`,children:[(0,Y.jsx)(I,{slot:`trigger`,type:`button`,withCaret:!0,loading:n,disabled:n,...t?{variant:t}:{},children:Craft.t(`metrix`,`Add widgets`)}),a.length>0?(0,Y.jsxs)(Y.Fragment,{children:[(0,Y.jsx)(A,{children:Craft.t(`metrix`,`Presets`)}),a.map(e=>(0,Y.jsx)(O,{value:e.value,onPkSelect:()=>r(e.value),children:e.label},e.value)),(0,Y.jsx)(w,{})]}):null,(0,Y.jsx)(O,{value:`new-widget`,onPkSelect:i,children:Craft.t(`metrix`,`New widget`)})]})},Le=e=>typeof Craft.getCpUrl==`function`?Craft.getCpUrl(e):Craft.getUrl(e),Re=({errorPresets:e})=>{let t=e?.error?d(e.error):null;return t?(0,Y.jsxs)(`div`,{className:`mt-6 text-error text-sm text-center w-full max-w-lg mx-auto leading-relaxed`,role:`alert`,children:[(0,Y.jsx)(`strong`,{className:`block mb-1`,children:t.heading||Craft.t(`metrix`,`Unable to load preset.`)}),t.text?(0,Y.jsx)(`span`,{className:`block text-gray-600`,children:t.text}):null]}):null},ze=({type:e,onPresetSelect:t,onNewWidget:n,loadingPresets:r,errorPresets:i})=>{let a=M(e=>e.canManageViewLayouts),o=M(e=>e.canManageSources),c=M(e=>e.currentView),l=M(e=>e.hiddenWidgetTypes),u=M(e=>e.unavailableSources);if(e===`noSources`)return(0,Y.jsxs)(s,{heading:Craft.t(`metrix`,`No sources available`),children:[u?.length?Craft.t(`metrix`,`Every source is turned off or not fully set up, so there’s no data to show.`):Craft.t(`metrix`,`Add and connect a source to see its data here.`),o?(0,Y.jsx)(I,{slot:`actions`,variant:`primary`,href:Le(`metrix/sources`),children:Craft.t(`metrix`,`Go to sources`)}):null]});if(e===`noViewOptions`)return(0,Y.jsxs)(s,{heading:Craft.t(`metrix`,`No views available`),children:[a?Craft.t(`metrix`,`Configure views to display your widgets.`):Craft.t(`metrix`,`No dashboard views are available to you.`),a?(0,Y.jsx)(I,{slot:`actions`,variant:`primary`,href:Le(`metrix/views`),children:Craft.t(`metrix`,`Configure views`)}):null]});let d=se(l,c)??[];return d.length?(0,Y.jsxs)(s,{heading:Craft.t(`metrix`,`This view’s widgets are hidden`),children:[Craft.t(`metrix`,`Every widget in this view has a type that’s turned off in Metrix settings or no longer installed ({types}). They’ll show again once their type is available.`,{types:d.join(`, `)}),a?(0,Y.jsx)(I,{slot:`actions`,variant:`primary`,onClick:n,children:Craft.t(`metrix`,`New widget`)}):null]}):(0,Y.jsxs)(Y.Fragment,{children:[(0,Y.jsxs)(s,{heading:Craft.t(`metrix`,`No widgets yet`),children:[a?Craft.t(`metrix`,`Start adding widgets to see your data at a glance.`):Craft.t(`metrix`,`No widgets have been added to this view.`),a?(0,Y.jsx)(Ie,{slot:`actions`,variant:`primary`,loading:r,onPresetSelect:t,onNewWidget:n}):null]}),(0,Y.jsx)(Re,{errorPresets:i})]})},Be=new Set(`and.as.autoescape.block.do.else.elseif.embed.endautoescape.endblock.endembed.endfor.endif.endmacro.endpaginate.endset.endwith.extends.for.from.if.import.in.include.is.macro.not.only.or.paginate.set.with`.split(`.`)),Ve=new Set([`true`,`false`,`null`,`none`]),He=e=>{let t=/('(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*")|(\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)|([A-Za-z_]\w*)|(\s+)|(\?\?|[^\s\w'"])|([\s\S])/gy,n=[],r;for(;r=t.exec(e);)n.push(r);let i=(e,t)=>{let r=e+t;for(;n[r]?.[4];)r+=t;return n[r]?.[0]};return n.map((e,t)=>{let[n,r,a,o,s]=e;if(r)return[i(t,1)===`:`?`property`:`string`,n];if(a)return[`number`,n];if(s)return[``,n];if(o){let e=i(t,-1),r=i(t,1);return Ve.has(o)?[`number`,n]:Be.has(o)&&e!==`.`?[`keyword`,n]:r===`:`?[`property`,n]:e===`|`||r===`(`?[`function`,n]:[``,n]}return[e[6]?``:`punctuation`,n]})},Ue=(e,t={inTag:!1,quote:``})=>{let n=[],r=/(<!--[\s\S]*?-->)|(<\/?|<!)([\w-]+)|(\/?>)|([\w:@.-]+)(?==)|("[^"]*"|'[^']*'|["'])|(=)|(\s+|[^<>="'\s]+|[\s\S])/gy,i;if(t.quote){let i=e.indexOf(t.quote);if(i===-1)return[[`string`,e]];n.push([`string`,e.slice(0,i+1)]),t.quote=``,r.lastIndex=i+1}for(;i=r.exec(e);){let[r,a,o,s,c,l,u,d]=i;if(a)n.push([`comment`,r]);else if(o)n.push([`delimiter`,o],[`keyword`,s]),t.inTag=!0;else if(c&&t.inTag)n.push([`delimiter`,c]),t.inTag=!1;else if(l&&t.inTag)n.push([`property`,l]);else if(u&&t.inTag){if(u.length===1){n.push([`string`,e.slice(i.index)]),t.quote=u;break}n.push([`string`,u])}else d&&t.inTag?n.push([`punctuation`,d]):n.push([``,r])}return n},We={twig:e=>{let t=[],n={inTag:!1,quote:``},r=/\{#[\s\S]*?#\}|(\{[{%][-~]?)([\s\S]*?)([-~]?[}%]\})/g,i=0,a;for(;a=r.exec(e);)t.push(...Ue(e.slice(i,a.index),n)),a[0].startsWith(`{#`)?t.push([`comment`,a[0]]):t.push([`delimiter`,a[1]],...He(a[2]),[`delimiter`,a[3]]),i=r.lastIndex;return t.push(...Ue(e.slice(i),n)),t},html:e=>Ue(e),json:He,shell:e=>{let t=[],n=/(#[^\n]*)|("(?:\\.|[^"\\])*"|'[^']*')|(\n)|([ \t]+)|(&&|\|\||[|;])|(--?[\w-]+)|([^\s"'|;&#]+|[\s\S])/gy,r=!0,i;for(;i=n.exec(e);){let[e,n,a,o,s,c,l]=i;n&&(t.length===0||/\s$/.test(t[t.length-1][1]))?t.push([`comment`,e]):a?(t.push([`string`,e]),r=!1):o||s?(t.push([``,e]),r||=!!o):c?(t.push([`punctuation`,e]),r=!0):l&&!r?t.push([`property`,e]):(t.push([r?`keyword`:``,e]),r=!1)}return t},http:e=>{let t=e.indexOf(`
`),n=t===-1?e:e.slice(0,t),r=t===-1?``:e.slice(t),i=/^(\s*)([A-Z]+)(\s+)(\S*)([\s\S]*)$/.exec(n);if(!i)return[[``,e]];let[,a,o,s,c,l]=i,[u,d]=c.split(/\?(.*)/s),f=[[``,a],[`keyword`,o],[``,s],[``,u]];return d!==void 0&&(f.push([`punctuation`,`?`]),d.split(`&`).forEach((e,t)=>{t>0&&f.push([`punctuation`,`&`]);let n=e.indexOf(`=`);n===-1?f.push([`property`,e]):f.push([`property`,e.slice(0,n)],[`punctuation`,`=`],[`string`,e.slice(n+1)])})),f.push([``,l+r]),f},text:e=>[[``,e]]};function Ge(e,t){return(We[t]??We.text)(e.replace(/\r\n?/g,`
`)).filter(([,e])=>e!==``)}function Ke(e,t){let n=[[]];for(let[r,i]of Ge(e,t))i.split(`
`).forEach((e,t)=>{t>0&&n.push([]),e&&n[n.length-1].push([r,e])});return n.map(e=>({indent:[.../^[ \t]*/.exec(e.map(([,e])=>e).join(``))?.[0]??``].reduce((e,t)=>e+(t===`	`?4:1),0),tokens:e}))}var qe=q`
    @layer pk-component {
        /*
         * Dark is the default in both control panel themes, so generated code always reads as a code sample. Each
         * appearance sets its own syntax colours on the host, where page CSS on the element can override them.
         */
        :host {
            --pk-code-block-background: var(--pk-color-gray-900, hsl(210, 24%, 16%));
            --pk-code-block-color: #dfe6ee;
            --pk-code-block-border-color: transparent;
            --pk-code-block-radius: 6px;
            --pk-code-block-header-background: hsl(210, 24%, 13%);
            --pk-code-block-header-color: #9fb0c2;
            --pk-code-block-header-rule: rgba(255, 255, 255, 0.08);
            --pk-code-block-scrollbar: rgba(255, 255, 255, 0.22);
            --pk-code-block-copy-tint: hsl(211, 35%, 62%);
            --pk-code-block-focus: #7dd3fc;
            --pk-syntax-keyword: #c4b5fd;
            --pk-syntax-string: #86efac;
            --pk-syntax-property: #93c5fd;
            --pk-syntax-number: #fcd34d;
            --pk-syntax-function: #7dd3fc;
            --pk-syntax-delimiter: #fda4af;
            --pk-syntax-punctuation: #94a3b8;
            --pk-syntax-comment: #8b9bb0;

            display: block;
            min-width: 0;
            font-size: var(--pk-font-size-base, 14px);
        }

        :host([appearance='light']) {
            --pk-code-block-background: var(--pk-color-white, #fff);
            --pk-code-block-color: var(--pk-color-gray-800, hsl(209, 20%, 25%));
            --pk-code-block-border-color: var(--pk-color-gray-200, hsl(212, 30%, 85%));
            --pk-code-block-header-background: var(--pk-color-gray-50, hsl(212, 60%, 97%));
            --pk-code-block-header-color: var(--pk-color-gray-600, hsl(209, 14%, 37%));
            --pk-code-block-header-rule: var(--pk-color-gray-200, hsl(212, 30%, 85%));
            --pk-code-block-scrollbar: rgba(31, 41, 51, 0.25);
            --pk-code-block-focus: var(--pk-color-sky-600, #0284c7);
            --pk-syntax-keyword: #6d28d9;
            --pk-syntax-string: #15803d;
            --pk-syntax-property: #1d4ed8;
            --pk-syntax-number: #b45309;
            --pk-syntax-function: #0e7490;
            --pk-syntax-delimiter: #be123c;
            --pk-syntax-punctuation: #64748b;
            --pk-syntax-comment: #6b7785;
        }

        :host([hidden]) {
            display: none;
        }

        .base {
            position: relative;
            border-radius: var(--pk-code-block-radius);
            background: var(--pk-code-block-background);
            box-shadow: inset 0 0 0 1px var(--pk-code-block-border-color);
            color: var(--pk-code-block-color);
        }

        .header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            box-sizing: border-box;
            height: 34px;
            padding: 0 5px 0 14px;
            border-bottom: 1px solid var(--pk-code-block-header-rule);
            border-radius: var(--pk-code-block-radius) var(--pk-code-block-radius) 0 0;
            background: var(--pk-code-block-header-background);
            color: var(--pk-code-block-header-color);
            font: 12px/1 var(--pk-font-family-mono);
        }

        .label {
            flex: 1;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .scroll {
            max-height: var(--pk-code-block-max-height, none);
            overflow: auto;
            border-radius: var(--pk-code-block-radius);
            scrollbar-width: thin;
            scrollbar-color: var(--pk-code-block-scrollbar) transparent;
        }

        .has-header .scroll {
            border-radius: 0 0 var(--pk-code-block-radius) var(--pk-code-block-radius);
        }

        .scroll:focus-visible {
            outline: 2px solid var(--pk-code-block-focus);
            outline-offset: 2px;
        }

        /* Inline-block grows to the longest line, so the right padding still shows at the end of a scroll. */
        .code {
            display: inline-block;
            box-sizing: border-box;
            min-width: 100%;
            margin: 0;
            padding: 10px 14px;
            font-family: var(--pk-font-family-mono);
            font-size: var(--pk-font-size-mono);
            line-height: 1.55;
            white-space: pre;
            tab-size: 4;
            vertical-align: top;
        }

        /* Room for the corner copy button at the end of the first line. */
        .code.has-copy {
            padding-inline-end: 46px;
        }

        .line {
            display: block;
            min-height: 1.55em;
        }

        /*
         * Wrapped lines hang 2ch past their own indent, so a wrapped line doesn't read as a new one. A float keeps the
         * first lines clear of the corner button, rather than narrowing every line.
         */
        :host([wrap]) .code {
            display: block;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        :host([wrap]) .code.has-copy {
            padding-inline-end: 14px;
        }

        :host([wrap]) .code.has-copy::before {
            content: '';
            float: inline-end;
            width: 34px;
            height: 26px;
        }

        :host([wrap]) .line {
            padding-inline-start: calc(var(--pk-code-block-indent, 0ch) + 2ch);
            text-indent: calc(-1 * (var(--pk-code-block-indent, 0ch) + 2ch));
        }

        /* Fades code under the copy button while there's more to scroll, and hides at the end. */
        .fade {
            position: absolute;
            inset-block: 0;
            inset-inline-end: 0;
            width: 56px;
            border-start-end-radius: var(--pk-code-block-radius);
            border-end-end-radius: var(--pk-code-block-radius);
            background: linear-gradient(to right, transparent, var(--pk-code-block-background) 80%);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.15s;
        }

        .has-header .fade {
            inset-block-start: 34px;
            border-start-end-radius: 0;
        }

        .has-more .fade {
            opacity: 1;
        }

        .copy {
            position: absolute;
            z-index: 1;
            inset-block-start: 5px;
            inset-inline-end: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            box-sizing: border-box;
            height: 28px;
            min-width: 28px;
            margin: 0;
            padding: 0 6px;
            border: 1px solid color-mix(in srgb, var(--pk-code-block-background) 70%, var(--pk-code-block-copy-tint));
            border-radius: 5px;
            background: color-mix(in srgb, var(--pk-code-block-background) 90%, var(--pk-code-block-copy-tint));
            color: #b4c2d1;
            font: 600 12px/1 var(--pk-font-family);
            cursor: pointer;
            transition:
                background-color 0.12s,
                border-color 0.12s,
                color 0.12s;
        }

        .header .copy {
            position: static;
        }

        .copy svg {
            flex: none;
            width: 14px;
            height: 14px;
            fill: currentColor;
        }

        .copy:hover {
            border-color: color-mix(in srgb, var(--pk-code-block-background) 55%, var(--pk-code-block-copy-tint));
            background: color-mix(in srgb, var(--pk-code-block-background) 80%, var(--pk-code-block-copy-tint));
            color: #e6edf5;
        }

        .copy:focus-visible {
            outline: 2px solid var(--pk-code-block-focus);
            outline-offset: 1px;
        }

        .copy--copied,
        .copy--copied:hover {
            padding: 0 8px 0 7px;
            border-color: rgba(134, 239, 172, 0.4);
            background: color-mix(in srgb, var(--pk-code-block-background) 84%, #86efac);
            color: #a7f3c4;
        }

        .copy--failed,
        .copy--failed:hover {
            padding: 0 8px 0 7px;
            border-color: rgba(253, 164, 175, 0.45);
            background: color-mix(in srgb, var(--pk-code-block-background) 84%, #fda4af);
            color: #fecdd3;
        }

        .header .copy {
            padding: 0 8px 0 7px;
        }

        .copy-text {
            white-space: nowrap;
        }

        :host([appearance='light']) .copy {
            border-color: var(--pk-color-gray-200);
            background: var(--pk-color-white);
            color: var(--pk-color-gray-600);
        }

        :host([appearance='light']) .copy:hover {
            border-color: var(--pk-color-gray-300);
            background: var(--pk-color-gray-50);
            color: var(--pk-color-gray-900);
        }

        :host([appearance='light']) .copy--copied,
        :host([appearance='light']) .copy--copied:hover {
            border-color: #86efac;
            background: #f0fdf4;
            color: #15803d;
        }

        :host([appearance='light']) .copy--failed,
        :host([appearance='light']) .copy--failed:hover {
            border-color: #fda4af;
            background: #fff1f2;
            color: #be123c;
        }

        .t-keyword {
            color: var(--pk-syntax-keyword);
        }

        .t-string {
            color: var(--pk-syntax-string);
        }

        .t-property {
            color: var(--pk-syntax-property);
        }

        .t-number {
            color: var(--pk-syntax-number);
        }

        .t-function {
            color: var(--pk-syntax-function);
        }

        .t-delimiter {
            color: var(--pk-syntax-delimiter);
        }

        .t-punctuation {
            color: var(--pk-syntax-punctuation);
        }

        .t-comment {
            color: var(--pk-syntax-comment);
            font-style: italic;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }

        @media (prefers-reduced-motion: reduce) {
            .fade,
            .copy {
                transition: none;
            }
        }
    }
`,Je={idle:R(V.copy),copied:R(V.check),failed:R(V.circleExclamation)},Ye=2e3;function Xe(){let e=navigator.userAgentData?.platform??navigator.platform??``;return/mac|iphone|ipad|ipod/i.test(e)?`⌘C`:`Ctrl+C`}function Ze(e){let t=e.replace(/\r\n?/g,`
`).replace(/^(?:[ \t]*\n)+/,``).replace(/\s+$/,``).split(`
`),n=t.filter(e=>e.trim()).map(e=>/^[ \t]*/.exec(e)?.[0].length??0),r=n.length?Math.min(...n):0;return t.map(e=>e.slice(Math.min(r,/^[ \t]*/.exec(e)?.[0].length??0))).join(`
`)}var X=class extends B{constructor(...e){super(...e),this.code=``,this.language=`text`,this.appearance=`dark`,this.wrap=!1,this.label=``,this.maxHeight=``,this.hideCopy=!1,this.regionLabel=`Code`,this.copyLabel=`Copy`,this.copiedLabel=`Copied`,this.copyFailedLabel=``,this.copyState=`idle`,this.textContentCode=``,this.hasMore=!1,this.lines=[],this.linesKey=``,this.textObserver=new MutationObserver(()=>this.readTextContent()),this.resizeObserver=new ResizeObserver(()=>this.updateOverflow()),this.updateOverflow=()=>{let e=this.scrollRegion;this.hasMore=!!(e&&!this.wrap&&e.scrollLeft+e.clientWidth<e.scrollWidth-1)}}static{this.styles=qe}get value(){return this.code||this.textContentCode}connectedCallback(){super.connectedCallback(),this.readTextContent(),this.textObserver.observe(this,{characterData:!0,childList:!0,subtree:!0})}disconnectedCallback(){this.textObserver.disconnect(),this.resizeObserver.disconnect(),window.clearTimeout(this.resultTimer),super.disconnectedCallback()}firstUpdated(){let e=this.scrollRegion;e&&this.resizeObserver.observe(e)}updated(e){(e.has(`code`)||e.has(`wrap`)||e.has(`language`)||e.has(`textContentCode`))&&this.updateOverflow()}async copy(){let e=this.value;window.clearTimeout(this.resultTimer);try{if(!e)throw Error(`Nothing to copy.`);await pe(e),this.copyState=`copied`,this.dispatchEvent(new me(e))}catch{this.copyState=`failed`,this.selectCode(),this.dispatchEvent(new he)}this.resultTimer=window.setTimeout(()=>{this.copyState=`idle`},Ye)}get scrollRegion(){return this.renderRoot.querySelector(`.scroll`)}readTextContent(){this.textContentCode=Ze(this.textContent??``)}selectCode(){let e=this.renderRoot.querySelector(`code`),t=window.getSelection();if(!e||!t)return;let n=document.createRange();n.selectNodeContents(e),t.removeAllRanges(),t.addRange(n)}get highlightedLines(){let e=`${this.language}\u0000${this.value}`;return e!==this.linesKey&&(this.linesKey=e,this.lines=Ke(this.value,this.language)),this.lines}renderCopyButton(){if(this.hideCopy)return W;let e=this.copyFailedLabel||`Press ${Xe()}`,t=(this.copyState===`copied`?this.copiedLabel:this.copyState===`failed`?e:``)||(this.label?this.copyLabel:``);return G`<button
            part="copy-button"
            class="copy copy--${this.copyState}"
            type="button"
            aria-label=${this.copyLabel}
            title=${this.copyLabel}
            @click=${this.copy}
        >${ge(Je[this.copyState])}${t?G`<span class="copy-text" aria-hidden="true">${t}</span>`:W}</button>`}render(){let e=this.copyState===`copied`?this.copiedLabel:this.copyState===`failed`?this.copyFailedLabel||`Press ${Xe()}`:``,t=!!this.label,n=this.maxHeight?`max-height: ${this.maxHeight}`:W;return G`<div part="base" class="base ${t?`has-header`:``} ${this.hasMore?`has-more`:``}">
            ${t?G`<div part="header" class="header"><span part="label" class="label">${this.label}</span>${this.renderCopyButton()}</div>`:W}
            <div
                part="scroll"
                class="scroll"
                tabindex="0"
                role="region"
                aria-label=${this.label||this.regionLabel}
                style=${n}
                @scroll=${this.updateOverflow}
            ><pre part="code" class="code ${t||this.hideCopy?``:`has-copy`}"><code>${this.highlightedLines.map(e=>G`<span class="line" style="--pk-code-block-indent: ${e.indent}ch">${e.tokens.map(([e,t])=>e?G`<span class="t-${e}">${t}</span>`:t)}</span>`)}</code></pre></div>
            ${t?W:this.renderCopyButton()}
            <div class="fade" aria-hidden="true"></div>
            <span class="sr-only" role="status">${e}</span>
        </div>`}};H([K()],X.prototype,`code`,void 0),H([K({reflect:!0})],X.prototype,`language`,void 0),H([K({reflect:!0})],X.prototype,`appearance`,void 0),H([K({type:Boolean,reflect:!0})],X.prototype,`wrap`,void 0),H([K()],X.prototype,`label`,void 0),H([K({attribute:`max-height`})],X.prototype,`maxHeight`,void 0),H([K({type:Boolean,attribute:`hide-copy`,reflect:!0})],X.prototype,`hideCopy`,void 0),H([K({attribute:`region-label`})],X.prototype,`regionLabel`,void 0),H([K({attribute:`copy-label`})],X.prototype,`copyLabel`,void 0),H([K({attribute:`copied-label`})],X.prototype,`copiedLabel`,void 0),H([K({attribute:`copy-failed-label`})],X.prototype,`copyFailedLabel`,void 0),H([U()],X.prototype,`copyState`,void 0),H([U()],X.prototype,`textContentCode`,void 0),H([U()],X.prototype,`hasMore`,void 0),X=H([z(`pk-code-block`)],X);var Qe=q`
    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }
`,$e=q`
    @layer pk-component {
        :host {
            display: block;
            container-type: inline-size;
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
            color: var(--pk-color-gray-800);
            --pk-setup-checklist-padding: 1.5rem;
            --pk-setup-checklist-accent: var(--pk-color-gray-800);
            --pk-setup-checklist-done: var(--pk-color-emerald-600);
            --pk-setup-checklist-current-background: var(--pk-color-gray-50);
            --pk-setup-checklist-card-background: var(--pk-color-white);
            --pk-setup-checklist-card-shadow:
                0 0 0 1px color-mix(in srgb, var(--pk-color-gray-900) 10%, transparent),
                0 2px 12px -4px color-mix(in srgb, var(--pk-color-gray-900) 10%, transparent);
            --pk-setup-checklist-aside-width: 15rem;
        }

        .base {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
            align-items: start;
        }

        @container (min-width: 48rem) {
            .base[data-aside] {
                grid-template-columns: minmax(0, 2fr) minmax(var(--pk-setup-checklist-aside-width), 1fr);
            }
        }

        .card {
            min-width: 0;
            box-sizing: border-box;
            padding: 1.25rem var(--pk-setup-checklist-padding);
            border-radius: var(--pk-radius-lg);
            background: var(--pk-setup-checklist-card-background);
            box-shadow: var(--pk-setup-checklist-card-shadow);
        }

        /* The last step's row sits flush with the card's bottom edge, so its highlight reaches the corners. */
        .checklist {
            padding-bottom: 0;
            overflow: hidden;
        }

        .header {
            display: flex;
            gap: 0.75rem;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .header-text {
            min-width: 0;
        }

        .heading {
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.375;
        }

        .intro {
            margin-top: 0.25rem;
            color: var(--pk-color-gray-500);
        }

        .intro ::slotted(*) {
            margin: 0;
        }

        .count {
            flex: none;
            padding-top: 0.125rem;
            color: var(--pk-color-gray-500);
            font-size: var(--pk-font-size-sm);
            white-space: nowrap;
        }

        .steps {
            display: block;
            margin-inline: calc(-1 * var(--pk-setup-checklist-padding));
        }

        /* Inside a pane that is already a card, the checklist and aside drop their own cards. The steps still reach past
           the content by the padding, so the current step's highlight runs to the pane's edges. */
        :host([appearance='plain']) .card {
            padding: 0;
            border-radius: 0;
            background: none;
            box-shadow: none;
        }

        :host([appearance='plain']) .checklist {
            overflow: visible;
        }
    }
`,et=[Qe,q`
        @layer pk-component {
            :host {
                display: block;
                container-type: inline-size;
                padding-inline: var(--pk-setup-checklist-padding, 1.5rem);
                font-family: var(--pk-font-family);
                font-size: var(--pk-font-size-base);
                line-height: var(--pk-line-height);
                color: var(--pk-color-gray-800);
            }

            :host([current]) {
                background: var(--pk-setup-checklist-current-background, var(--pk-color-gray-50));
            }

            /* The marker and action line up with the heading's first line, so a tall step, such as one holding starter
               cards, keeps its number beside its heading. */
            .base {
                --_heading-line: calc(var(--pk-font-size-base) * var(--pk-line-height));
                display: grid;
                grid-template-columns: 1.5rem minmax(0, 1fr) auto;
                gap: 0.25rem 0.75rem;
                align-items: start;
                padding-block: 0.875rem;
                border-top: 1px solid color-mix(in srgb, var(--pk-color-gray-900) 10%, transparent);
            }

            .marker {
                display: grid;
                place-items: center;
                width: 1.5rem;
                height: 1.5rem;
                border-radius: 50%;
                background: var(--pk-color-gray-100);
                color: var(--pk-color-gray-600);
                margin-top: calc((var(--_heading-line) - 1.5rem) / 2);
                font-size: 0.75rem;
                font-weight: 600;
                font-variant-numeric: tabular-nums;
            }

            .marker svg {
                width: 0.875rem;
                height: 0.875rem;
                fill: none;
                stroke: currentColor;
                stroke-width: 3;
                stroke-linecap: round;
                stroke-linejoin: round;
            }

            :host([current]) .marker {
                background: var(--pk-setup-checklist-accent, var(--pk-color-gray-800));
                color: var(--pk-color-white);
            }

            :host([done]) .marker {
                background: var(--pk-setup-checklist-done, var(--pk-color-emerald-600));
                color: var(--pk-color-white);
            }

            .body {
                min-width: 0;
            }

            .heading {
                font-weight: 600;
            }

            :host([done]) .heading-text {
                color: var(--pk-color-gray-500);
                text-decoration: line-through;
            }

            .description {
                margin-top: 0.125rem;
                color: var(--pk-color-gray-500);
            }

            .description ::slotted(*) {
                margin: 0;
            }

            .snippet {
                margin-top: 0.625rem;
            }

            .actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
                justify-content: flex-end;
            }

            /* In a narrow card the action drops under the description instead of squeezing it. */
            @container (max-width: 30rem) {
                .base {
                    grid-template-columns: 1.5rem minmax(0, 1fr);
                }

                .actions {
                    grid-column: 2;
                    justify-content: flex-start;
                }
            }
        }
    `],tt=G`<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>`,Z=class extends B{constructor(...e){super(...e),this.hasSlotController=new fe(this,`action`,`change`),this.heading=``,this.done=!1,this.snippet=``,this.position=0,this.current=!1,this.headingLevel=3,this.doneLabel=`(done)`,this.copyLabel=`Copy`,this.copiedLabel=`Copied`,this.handleActionSlotChange=()=>{this.dispatchEvent(new Event(`pk-setup-step-update`,{bubbles:!0,composed:!1}))}}static{this.styles=et}connectedCallback(){super.connectedCallback(),this.hasAttribute(`role`)||this.setAttribute(`role`,`listitem`)}updated(e){e.has(`current`)&&(this.current?this.setAttribute(`aria-current`,`step`):this.removeAttribute(`aria-current`)),e.has(`done`)&&this.dispatchEvent(new Event(`pk-setup-step-update`,{bubbles:!0,composed:!1}))}renderSnippet(){return this.done||!this.snippet?W:G`
            <div part="snippet" class="snippet">
                <pk-code-block
                    language="twig"
                    .code=${this.snippet}
                    region-label=${this.heading}
                    copy-label=${this.copyLabel}
                    copied-label=${this.copiedLabel}
                ></pk-code-block>
            </div>
        `}renderActions(){let e=this.done?`change`:`action`;return this.hasSlotController.test(e)?G`<div part="actions" class="actions"><slot name=${e} @slotchange=${this.handleActionSlotChange}></slot></div>`:W}render(){return G`
            <div part="base" class="base">
                <span part="marker" class="marker" aria-hidden="true">${this.done?tt:this.position||W}</span>
                <div part="body" class="body">
                    <div part="heading" class="heading" role="heading" aria-level=${this.headingLevel}>
                        <span class="heading-text">${this.heading}</span>${this.done?G`<span class="sr-only"> ${this.doneLabel}</span>`:W}
                    </div>
                    <div part="description" class="description"><slot></slot></div>
                    ${this.renderSnippet()}
                </div>
                ${this.renderActions()}
            </div>
        `}};H([K()],Z.prototype,`heading`,void 0),H([K({type:Boolean,reflect:!0})],Z.prototype,`done`,void 0),H([K()],Z.prototype,`snippet`,void 0),H([K({type:Number,reflect:!0})],Z.prototype,`position`,void 0),H([K({type:Boolean,reflect:!0})],Z.prototype,`current`,void 0),H([K({type:Number,attribute:`heading-level`})],Z.prototype,`headingLevel`,void 0),H([K({attribute:`done-label`})],Z.prototype,`doneLabel`,void 0),H([K({attribute:`copy-label`})],Z.prototype,`copyLabel`,void 0),H([K({attribute:`copied-label`})],Z.prototype,`copiedLabel`,void 0),Z=H([z(`pk-setup-step`)],Z);var Q=`data-pk-setup-primary`;function nt(e){let t=`pk-button, .btn, button`;return e.matches(t)?e:e.querySelector(t)}var $=class extends B{constructor(...e){super(...e),this.hasSlotController=new fe(this,`intro`,`aside`),this.headingId=ue(`pk-setup-checklist-heading`),this.heading=``,this.headingLevel=2,this.countLabel=`{done} of {total} done`,this.doneLabel=`(done)`,this.copyLabel=`Copy`,this.copiedLabel=`Copied`,this.primaryAction=`current`,this.primaryClass=`submit`,this.appearance=`card`,this.steps=[],this.handleStepUpdate=()=>{this.requestUpdate()}}static{this.styles=$e}get doneCount(){return this.steps.filter(e=>e.done).length}get currentPosition(){return this.steps.findIndex(e=>!e.done)+1}connectedCallback(){super.connectedCallback(),this.addEventListener(`pk-setup-step-update`,this.handleStepUpdate),this.collectSteps()}disconnectedCallback(){this.removeEventListener(`pk-setup-step-update`,this.handleStepUpdate),super.disconnectedCallback()}collectSteps(){this.steps=[...this.children].filter(e=>e instanceof Z)}willUpdate(){let e=this.currentPosition,t=Math.min(this.headingLevel+1,6);this.steps.forEach((n,r)=>{n.position=r+1,n.current=r+1===e,n.headingLevel=t,n.doneLabel=this.doneLabel,n.copyLabel=this.copyLabel,n.copiedLabel=this.copiedLabel})}updated(){this.syncPrimaryAction()}syncPrimaryAction(){this.steps.forEach(e=>{let t=this.primaryAction===`current`&&e.current&&!e.done;for(let n of e.querySelectorAll(`:scope > [slot="action"]`)){let e=nt(n);if(!e)continue;let r=e.hasAttribute(Q);if(t&&!r)e.localName===`pk-button`?(e.setAttribute(Q,e.getAttribute(`variant`)??``),e.setAttribute(`variant`,`primary`)):e.classList.contains(this.primaryClass)||(e.setAttribute(Q,``),e.classList.add(this.primaryClass));else if(!t&&r){if(e.localName===`pk-button`){let t=e.getAttribute(Q);t?e.setAttribute(`variant`,t):e.removeAttribute(`variant`)}else e.classList.remove(this.primaryClass);e.removeAttribute(Q)}}})}renderCount(){if(!this.steps.length)return W;let e=this.countLabel.replaceAll(`{done}`,String(this.doneCount)).replaceAll(`{total}`,String(this.steps.length));return G`<span part="count" class="count">${e}</span>`}render(){let e=this.hasSlotController.test(`aside`);return G`
            <div part="base" class="base" ?data-aside=${e}>
                <section part="card" class="card checklist" aria-labelledby=${this.headingId}>
                    <div part="header" class="header">
                        <div class="header-text">
                            <div part="heading" class="heading" id=${this.headingId} role="heading" aria-level=${this.headingLevel}>${this.heading}</div>
                            ${this.hasSlotController.test(`intro`)?G`<div part="intro" class="intro"><slot name="intro"></slot></div>`:W}
                        </div>
                        ${this.renderCount()}
                    </div>
                    <div part="steps" class="steps" role="list" aria-labelledby=${this.headingId}>
                        <slot @slotchange=${this.collectSteps}></slot>
                    </div>
                </section>
                ${e?G`<div part="aside" class="card aside"><slot name="aside"></slot></div>`:W}
            </div>
        `}};H([K()],$.prototype,`heading`,void 0),H([K({type:Number,attribute:`heading-level`})],$.prototype,`headingLevel`,void 0),H([K({attribute:`count-label`})],$.prototype,`countLabel`,void 0),H([K({attribute:`done-label`})],$.prototype,`doneLabel`,void 0),H([K({attribute:`copy-label`})],$.prototype,`copyLabel`,void 0),H([K({attribute:`copied-label`})],$.prototype,`copiedLabel`,void 0),H([K({attribute:`primary-action`,reflect:!0})],$.prototype,`primaryAction`,void 0),H([K({attribute:`primary-class`})],$.prototype,`primaryClass`,void 0),H([K({reflect:!0})],$.prototype,`appearance`,void 0),H([U()],$.prototype,`steps`,void 0),$=H([z(`pk-setup-checklist`)],$);var rt=le({tagName:`pk-setup-checklist`,elementClass:$,react:J.default}),it=le({tagName:`pk-setup-step`,elementClass:Z,react:J.default,events:{onPkCopy:`pk-copy`,onPkCopyError:`pk-copy-error`}}),at=rt,ot=it,st=e=>typeof Craft.getCpUrl==`function`?Craft.getCpUrl(e):Craft.getUrl(e),ct=({setup:e,loadingPresets:t,onPresetSelect:n,onNewWidget:r})=>{let i=M(e=>e.sources),a=M(e=>e.viewOptions),o=M(e=>e.canManageViewLayouts),{source:s,connect:c,widgets:l}=e,u=o&&i.length>0&&a.length>0,d=o&&a.length===0,f=!s.done&&!e.canManageSources||!c.done&&!e.canConnectSources||!o,p=Craft.t(`metrix`,`Sign in to the service or check its API credentials so Metrix can read its data.`);return c.needsEnabling?p=Craft.t(`metrix`,`“{name}” is connected. Turn on its Enabled setting so Metrix can read its data.`,{name:c.sourceName}):c.sourceName&&(p=Craft.t(`metrix`,`Connect “{name}” so Metrix can read its data.`,{name:c.sourceName})),(0,Y.jsxs)(at,{heading:Craft.t(`metrix`,`Build Your Analytics Dashboard`),countLabel:Craft.t(`metrix`,`{done} of {total} done`),doneLabel:Craft.t(`metrix`,`(done)`),children:[(0,Y.jsxs)(`span`,{slot:`intro`,children:[Craft.t(`metrix`,`Your widgets will show here. Each step ticks itself off when Metrix sees it done.`),f?` ${Craft.t(`metrix`,`Someone who can manage Metrix sources and dashboard layouts can finish these steps.`)}`:null]}),(0,Y.jsxs)(ot,{heading:Craft.t(`metrix`,`Add a source`),done:s.done,children:[Craft.t(`metrix`,`Choose the analytics service Metrix reads from, such as Google Analytics, Plausible or Fathom.`),s.url?(0,Y.jsx)(I,{slot:`action`,href:s.url,children:Craft.t(`metrix`,`New source`)}):null]}),(0,Y.jsxs)(ot,{heading:Craft.t(`metrix`,`Connect your source`),done:c.done,children:[c.done?Craft.t(`metrix`,`Metrix can read data from your source.`):p,c.url?(0,Y.jsx)(I,{slot:`action`,href:c.url,children:c.needsEnabling?Craft.t(`metrix`,`Enable source`):Craft.t(`metrix`,`Connect source`)}):null]}),(0,Y.jsxs)(ot,{heading:Craft.t(`metrix`,`Add widgets or load a preset`),done:l.done,children:[Craft.t(`metrix`,`Start from a preset dashboard or add widgets one at a time.`),u?(0,Y.jsx)(Ie,{slot:`action`,loading:t,onPresetSelect:n,onNewWidget:r}):null,d?(0,Y.jsx)(I,{slot:`action`,href:st(`metrix/views`),children:Craft.t(`metrix`,`Configure views`)}):null]})]})},lt=()=>{let e=k(e=>e.widgets),t=k(e=>e.loadWidgets),n=k(e=>e.clearWidgets),r=M(e=>e.viewOptions),i=M(e=>e.currentView),a=M(e=>e.setCurrentView),o=M(e=>e.globalPeriod),s=M(e=>e.setGlobalPeriod),c=M(e=>e.periodOptions),u=M(e=>e.sources),f=M(e=>e.setup),p=M(e=>e.setSetup),m=M(e=>e.canManageViewLayouts),h=k(e=>e.fetchAllWidgetData),[g,_]=(0,J.useState)(!1),[v,y]=(0,J.useState)(null),[b,x]=(0,J.useState)(!1),[S,C]=(0,J.useState)(null),[w,T]=(0,J.useState)(!1),E=(0,J.useRef)(0),D=(0,J.useRef)(!1);(0,J.useEffect)(()=>{let e=Se(`view`);if(r.length>0){let t=we(e,r);a(t),e!==t&&Ce(`view`,t,{replace:!0})}},[r,a]);let O=async e=>{if(D.current)return;D.current=!0;let n=++E.current;x(!0),C(null);try{let{data:r}=await F.post(`apply-preset`,{view:i,preset:e});if(n!==E.current)return;let a=L(r);t(a)}catch(e){if(n!==E.current)return;console.error(`Failed to load preset widgets:`,e),C({message:Craft.t(`metrix`,`Failed to load preset widgets.`),error:e})}finally{n===E.current&&(D.current=!1,x(!1))}},A=e=>{s(e||null),h()},j=(0,J.useCallback)(async(e,r=!0)=>{let i=++E.current;a(e),s(null),D.current=!1,x(!1),C(null),r&&Ce(`view`,e),n(),_(!0),y(null);try{let{data:n}=await F.post(`widgets`,{view:e});if(i!==E.current)return;let r=L(n);t(r)}catch(e){if(i!==E.current)return;console.error(`Failed to load widgets:`,e),y({message:Craft.t(`metrix`,`Failed to load widgets.`),error:e})}finally{i===E.current&&_(!1)}},[a,s,n,t]);(0,J.useEffect)(()=>{let e=()=>{let e=we(Se(`view`),r);e&&e!==M.getState().currentView&&j(e,!1)};return window.addEventListener(`popstate`,e),()=>window.removeEventListener(`popstate`,e)},[r,j]);let N=e.length>0,P=r.length>0,I=u.length>0;(0,J.useEffect)(()=>{N&&f&&p(null)},[N,f,p]);let ee=!!f&&!N&&(P||m),te=I&&P,ne=te&&N;return(0,Y.jsxs)(`div`,{className:`mx-auto max-w-screen-xl`,children:[(0,Y.jsx)(Ne,{viewOptions:r,currentView:i,onChangeView:j,periodOptions:c,globalPeriod:o,onGlobalPeriodChange:A,showViewSelect:te,showHeaderActions:ne,showGlobalPeriod:N}),(()=>{if(ee)return(0,Y.jsxs)(Y.Fragment,{children:[(0,Y.jsx)(ct,{setup:f,loadingPresets:b,onPresetSelect:O,onNewWidget:()=>T(!0)}),(0,Y.jsx)(Re,{errorPresets:S})]});if(!I)return(0,Y.jsx)(ze,{type:`noSources`});if(!P)return(0,Y.jsx)(ze,{type:`noViewOptions`});if(g)return(0,Y.jsx)(`div`,{className:`w-full h-[50vh] flex items-center justify-center`,children:(0,Y.jsx)(l,{size:`lg`,centered:!0})});if(v){let e=d(v?.error);return(0,Y.jsxs)(`div`,{className:`w-full h-[50vh] flex items-center justify-center text-error text-lg text-center`,children:[(0,Y.jsx)(`strong`,{className:`block mb-1`,children:e.heading}),(0,Y.jsx)(`small`,{className:`block mb-1`,children:e.text}),(0,Y.jsx)(`small`,{className:`block font-mono text-[9px] whitespace-nowrap overflow-auto`,children:e.traceAsArray.map(e=>(0,Y.jsx)(`span`,{className:`block`,children:e},e))})]})}return N?(0,Y.jsx)(Fe,{widgets:e,loading:g}):(0,Y.jsx)(ze,{type:`noWidgets`,onPresetSelect:O,onNewWidget:()=>T(!0),loadingPresets:b,errorPresets:S})})(),m?(0,Y.jsx)(be,{open:w,onOpenChange:T}):null]})};n(),re(`Metrix`),ie(`Dashboard`,e=>{let t=oe({containerSelector:`.metrix-dashboard`,pluginHandle:`metrix`,styleTexts:[u],missingContainerMessage:`Dashboard container not found: .metrix-dashboard`});if(!t)return;let{mountNode:n,portalContainer:r,targetContainer:i}=t,{loadWidgets:o}=k.getState(),{loadSettings:s}=ae.getState(),{setNewWidget:c,setPeriodOptions:l,setViewOptions:d,setPresets:f,setSources:p,setUnavailableSources:m,setHiddenWidgetTypes:h,setRealtimeInterval:g,setGlobalPeriod:_,setCanManageViewLayouts:v,setCanManageSources:y,setSetup:b}=M.getState(),{widgets:x,widgetSettings:S,realtimeInterval:C,newWidget:w,periodOptions:T,viewOptions:E,presets:D,sources:O,unavailableSources:A=[],hiddenWidgetTypes:j={},canManageViewLayouts:N,canManageSources:P,setup:F}=e;o(L(x)),s(S),g(C),c(w),l(T),d(E),f(D),p(O),m(A),h(j),_(null),v(N),y(!!P),b(F??null),ee({mountNode:n,portalContainer:r,shadowRootSelectors:t.shadowRootSelectors,children:(0,J.createElement)(a,{surface:`dashboard`},(0,J.createElement)(lt,{widgetStore:k}))}),ne(i,`metrix-dashboard--ready`)}),Craft.Metrix.Config=new c,Craft.Metrix.SharedComponents={WidgetLarge:_e,WidgetSmall:ve},document.dispatchEvent(new CustomEvent(`onMetrixConfigReady`,{bubbles:!0}));
//# sourceMappingURL=metrix-dashboard.js.map