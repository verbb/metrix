const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["./WidgetSettings-DV6c3CZR.js","./rolldown-runtime-XKyaHtl9.js","./useWidgetSettingsStore-DmBy9H3n.js","./has-slot-DJv86HKx-BcQ9P2Se.js","./lit-DcdfZI5D.js","./preload-helper-C5jdQSav.js","./dndkit-DTpH6xrR.js","./react-vendor-CyP0uUi7.js","./pk-button-Dzt2a5Nc-g-PTjhTA.js","./icon.styles-KWvfi7RV-C6U-91w2.js","./button-group-item.styles-D7tuu-sr-Z5j8GzwZ.js","./translate-Bxe4lWga.js","./supports-popover-BCqyOPtO-BVBIY4Jg.js","./useWidgetSettingsStore-Yh-lqTwb.css","./MetrixConfig-Cf1ytVgE.js","./forms-Bp9cJWca.js","./Field-BzMQLv6d.js","./pk-form-associated-element-Doh2K3pG-gVxh4bRb.js","./mirror-validator-BkZlEv1Z-BuTMKpbu.js","./pk-clear-DHxP_2cm-BHgvcQ98.js","./pk-dialog-CwDbc9sJ-DVsjMsgc.js","./pk-select-k-9zcdRA-DnPwxidC.js","./option-filter-BkKyBg8L-B_Q_uktm.js","./pk-state-panel-BjL_ch5N-HJuANg-w.js","./useWidgetSettingsForm-DHfUwvcE.js"])))=>i.map(i=>d[i]);
import{r as e}from"./rolldown-runtime-XKyaHtl9.js";import{_ as t,b as n,g as r,h as i,m as a,n as o,p as s,t as c,v as l,y as u}from"./useWidgetSettingsStore-DmBy9H3n.js";import{t as d}from"./forms-Bp9cJWca.js";import{_ as f,a as p,c as m,h,p as g}from"./MetrixConfig-Cf1ytVgE.js";import{a as _,c as v,g as y,o as b,s as x,t as ee,y as S}from"./has-slot-DJv86HKx-BcQ9P2Se.js";import{a as C,i as w,r as te,t as ne}from"./preload-helper-C5jdQSav.js";import{n as T,p as re}from"./dndkit-DTpH6xrR.js";import{c as E,d as D,f as O,l as k,o as ie,p as A,r as ae,s as j}from"./lit-DcdfZI5D.js";import{n as oe}from"./react-vendor-CyP0uUi7.js";import{a as se,c as ce,i as le,l as ue,n as de,o as fe,s as pe,u as M}from"./pk-dialog-CwDbc9sJ-DVsjMsgc.js";import{c as me,d as N,f as P,p as F,u as he}from"./pk-select-k-9zcdRA-DnPwxidC.js";import{r as ge}from"./button-group-item.styles-D7tuu-sr-Z5j8GzwZ.js";import{n as _e}from"./pk-state-panel-BjL_ch5N-HJuANg-w.js";var I=e(re(),1),L=oe();function*R(e=document.activeElement){e!=null&&(yield e,`shadowRoot`in e&&e.shadowRoot&&e.shadowRoot.mode!==`closed`&&(yield*R(e.shadowRoot.activeElement)))}function ve(e){return e?(Array.isArray(e)?e:Object.values(e)).filter(e=>Array.isArray(e)&&e.length>0):[]}function z(e){return e==null?``:String(e)}function B({periodOptions:e,value:t,onChange:r,className:i,size:a,placeholder:o,clearable:s=!1}){let c=(0,I.useMemo)(()=>ve(e),[e]);return c.length===0?null:(0,L.jsx)(f,{className:i,value:t?z(t):``,placeholder:o,clearable:s,size:a,onPkChange:e=>{let t=e.detail?.value;if(t==null||t===``){r(null);return}let n=c.flat().find(e=>z(e.value)===z(t));n&&r(n.value)},onPkClear:()=>r(null),children:c.map((e,t)=>(0,L.jsxs)(I.Fragment,{children:[t>0?(0,L.jsx)(n,{}):null,e.map(e=>(0,L.jsx)(h,{value:z(e.value),disabled:e.disabled,children:e.label},z(e.value)))]},`period-group-${t}`))})}var ye=[ge(),me,A`
        @layer pk-component {
            :host {
                /* Flex column parents stretch cross-axis size — pin to content.
                   (inline-block + align-self; same class of fix as dialog / dropdown.) */
                display: inline-block;
                max-width: 100%;
                align-self: flex-start;
                flex: none;
                vertical-align: middle;
            }

            :host([data-pk-group-orientation]) {
                display: inline-flex;
                vertical-align: middle;
                flex: 0 0 auto;
                align-self: auto;
            }

            :host([data-pk-group-orientation]) ::slotted([slot='trigger']) {
                --pk-bg-start-start-radius: inherit;
                --pk-bg-start-end-radius: inherit;
                --pk-bg-end-start-radius: inherit;
                --pk-bg-end-end-radius: inherit;
            }

            :host([data-pk-group-orientation='horizontal'][data-pk-group-join]) {
                margin-inline-start: var(--pk-bg-horizontal-indent, 0);
            }

            :host([data-pk-group-orientation='vertical'][data-pk-group-join]) {
                margin-block-start: var(--pk-bg-vertical-indent, 0);
            }

            :host([data-pk-group-orientation='horizontal'][data-pk-group-join]:has([slot='trigger'][variant='outline'], [slot='trigger'][variant='dashed'])) {
                margin-inline-start: var(--pk-bg-horizontal-indent-outlined, 0);
            }

            :host([data-pk-group-orientation='vertical'][data-pk-group-join]:has([slot='trigger'][variant='outline'], [slot='trigger'][variant='dashed'])) {
                margin-block-start: var(--pk-bg-vertical-indent-outlined, 0);
            }

            /* Match pk-popup's arrow fill to the panel surface when with-arrow is on. */
            :host([with-arrow]) {
                --pk-popup-arrow-color: var(--pk-color-white);
                --pk-popup-arrow-size: 8px;
            }

            .panel {
                box-sizing: border-box;
                width: 18rem;
                padding: 1rem;
                border-radius: var(--pk-radius-md);
                background: var(--pk-color-white);
                box-shadow: var(--pk-shadow-popover);
                /* Craft CP body text (~gray-700), not gray-900. */
                color: var(--pk-color-gray-700);
            }

            /* Flush panels for command/menu chrome that owns its own inset (variable picker, etc.).
               Match kit v1 PopoverContent min-w 260px / max-w 360px: without min-width,
               width max-content shrinks to short labels and looks narrower than the old picker. */
            :host([flush]) .panel {
                width: max-content;
                min-width: var(--pk-popover-flush-min-width, 16.25rem);
                max-width: min(var(--pk-popover-flush-max-width, 22.5rem), 100vw - 1rem);
                padding: 0;
            }

            .panel[hidden] {
                display: none !important;
            }
        }
    `],V=class extends b{constructor(...e){super(...e),this.open=!1,this.label=``,this.placement=`bottom`,this.sideOffset=4,this.flush=!1,this.withArrow=!1,this.for=``,this.anchor=null,this.triggerElement=null,this.closing=!1,this.panelAnimated=!1,this.triggerId=te(`pk-popover-trigger`),this.dismissRegistered=!1,this.syncingOpenSideEffects=!1,this.exitAnimationPromise=null,this.handleToggleClick=e=>{e.preventDefault(),e.stopPropagation(),!this.closing&&(this.open=!this.open)},this.onDocumentPointerDown=e=>{this.isPointerInside(e)||this.closing||this.closePopover(`light-dismiss`)},this.onDocumentKeyDown=e=>{e.key===`Escape`&&ce(this)&&!this.closing&&(e.preventDefault(),e.stopPropagation(),this.closePopover(`escape`))}}static{this.styles=ye}get panelElement(){return this.popupElement?.getContentElement()??null}disconnectedCallback(){this.closePopover(`api`,!0),super.disconnectedCallback()}willUpdate(e){e.has(`open`)&&this.open===!1&&e.get(`open`)===!0&&!this.syncingOpenSideEffects&&!this.closing&&(this.closing=!0,this.panelAnimated=!1)}async updated(e){if(super.updated(e),!e.has(`open`)||this.syncingOpenSideEffects)return;let t=e.get(`open`);t!==this.open&&(t!==void 0||this.open!==!1)&&(this.open?await this.openPopover():await this.closePopover(`api`))}onTriggerSlotChange(e){let[t]=e.target.assignedElements({flatten:!0});this.unbindTrigger(this.triggerElement),this.triggerElement=t??null,this.bindTrigger(this.triggerElement)}bindTrigger(e){e&&(e.id||=this.triggerId,e.setAttribute(`aria-haspopup`,`dialog`),e.addEventListener(`click`,this.handleToggleClick),this.syncExpanded())}unbindTrigger(e){e?.removeEventListener(`click`,this.handleToggleClick)}async openPopover(){if(!this.getAnchor())return;if(this.exitAnimationPromise&&await this.exitAnimationPromise,this.dismissRegistered&&this.open){this.panelElement&&(this.panelElement.hidden=!1),this.syncExpanded();return}if(!this.dispatchEvent(new pe)){this.syncingOpenSideEffects=!0,this.open=!1,this.syncingOpenSideEffects=!1;return}this.syncingOpenSideEffects=!0,this.open=!0,this.syncingOpenSideEffects=!1,this.closing=!1,this.panelAnimated=!1,this.panelElement&&(this.panelElement.hidden=!1,P(this.panelElement,this.placement)),this.syncExpanded(),this.registerDismissHandlers(),await this.updateComplete;let e=await F(this.popupElement,this.placement,300,{requireEvent:!0});this.panelElement&&P(this.panelElement,e),this.panelAnimated=!0,this.dispatchEvent(new se),this.dispatchEvent(new CustomEvent(`pk-open-change`,{detail:{open:!0},bubbles:!0,composed:!0}))}async closePopover(e=`unknown`,t=!1){if(this.exitAnimationPromise)return this.exitAnimationPromise;if(!this.dismissRegistered&&!this.closing&&!this.open)return;let n=new fe(e);if(!this.dispatchEvent(n)){this.syncingOpenSideEffects=!0,this.open=!0,this.syncingOpenSideEffects=!1,this.closing=!1,this.panelAnimated=!0;return}this.unregisterDismissHandlers(),this.closing=!0,this.panelAnimated=!1,this.open&&(this.syncingOpenSideEffects=!0,this.open=!1,this.syncingOpenSideEffects=!1);let r=async()=>{t||(await this.updateComplete,await this.waitForExitAnimation());let n=!t&&e!==`light-dismiss`&&this.isConnected&&([...R()].some(e=>this.contains(e)||this.panelElement?.contains(e))||(e===`close-button`||e===`escape`)&&document.activeElement===document.body);this.closing=!1,this.panelAnimated=!1,this.panelElement&&(this.panelElement.hidden=!0,this.panelElement.removeAttribute(`data-side`)),this.syncExpanded(),n&&this.getAnchorElement()?.focus({preventScroll:!0}),this.dispatchEvent(new le),this.dispatchEvent(new CustomEvent(`pk-open-change`,{detail:{open:!1},bubbles:!0,composed:!0}))};return this.exitAnimationPromise=r().finally(()=>{this.exitAnimationPromise=null}),this.exitAnimationPromise}waitForExitAnimation(){let e=this.panelElement;return e?new Promise(t=>{let n=!1,r=()=>{n||(n=!0,e.removeEventListener(`animationend`,i),window.clearTimeout(a),e.classList.remove(`closing`),t())},i=t=>{t.target===e&&t.animationName.startsWith(`pk-popup-content-out`)&&r()};e.classList.add(`closing`),e.addEventListener(`animationend`,i);let a=window.setTimeout(r,150)}):Promise.resolve()}getAnchor(){return this.anchor?this.anchor:this.for?N(this,this.for):this.triggerElement?this.triggerElement:null}registerDismissHandlers(){this.dismissRegistered||(ue(this),this.dismissRegistered=!0,document.addEventListener(`pointerdown`,this.onDocumentPointerDown,!0),document.addEventListener(`keydown`,this.onDocumentKeyDown,!0))}unregisterDismissHandlers(){this.dismissRegistered&&=(M(this),!1),document.removeEventListener(`pointerdown`,this.onDocumentPointerDown,!0),document.removeEventListener(`keydown`,this.onDocumentKeyDown,!0)}isPointerInside(e){return he(e,{host:this,anchor:this.getAnchorElement(),panel:this.panelElement})}getAnchorElement(){return this.anchor instanceof HTMLElement?this.anchor:this.triggerElement?this.triggerElement:this.for?N(this,this.for):null}syncExpanded(){this.triggerElement?.setAttribute(`aria-expanded`,this.open?`true`:`false`)}render(){let e=this.getAnchor();return O`
            <slot name="trigger" @slotchange=${this.onTriggerSlotChange}></slot>
            <pk-popup
                .active=${this.open||this.closing}
                .anchor=${e??``}
                .placement=${this.placement}
                .distance=${this.sideOffset}
                .arrow=${this.withArrow}
                flip
                shift
            >
                <div
                    part="panel"
                    role="dialog"
                    aria-label=${this.label||this.triggerElement?.getAttribute(`aria-label`)||this.triggerElement?.textContent?.trim()||D}
                    class=${ie({panel:!0,"pk-popup-content":!0,closing:this.closing})}
                    ?hidden=${!this.open&&!this.closing}
                    data-open=${this.panelAnimated&&!this.closing?``:D}
                    tabindex=${this.open?`-1`:D}
                >
                    <slot></slot>
                </div>
            </pk-popup>
        `}};x([k({type:Boolean,reflect:!0})],V.prototype,`open`,void 0),x([k()],V.prototype,`label`,void 0),x([k({reflect:!0})],V.prototype,`placement`,void 0),x([k({attribute:`side-offset`,type:Number})],V.prototype,`sideOffset`,void 0),x([k({type:Boolean,reflect:!0})],V.prototype,`flush`,void 0),x([k({attribute:`with-arrow`,type:Boolean,reflect:!0})],V.prototype,`withArrow`,void 0),x([k({reflect:!0})],V.prototype,`for`,void 0),x([k({attribute:!1})],V.prototype,`anchor`,void 0),x([j(`pk-popup`)],V.prototype,`popupElement`,void 0),x([E()],V.prototype,`triggerElement`,void 0),x([E()],V.prototype,`closing`,void 0),x([E()],V.prototype,`panelAnimated`,void 0),V=x([v(`pk-popover`)],V);var be=C({tagName:`pk-popover`,elementClass:V,react:I.default,events:{onPkShow:`pk-show`,onPkAfterShow:`pk-after-show`,onPkHide:`pk-hide`,onPkAfterHide:`pk-after-hide`,onPkOpenChange:`pk-open-change`}}),H=e=>{if(e)return t=>{l(t)&&e(t)}},U=I.forwardRef(function(e,t){let{open:n,flush:r,withArrow:i,onPkShow:a,onPkAfterShow:o,onPkHide:s,onPkAfterHide:c,onPkOpenChange:l,...u}=e;return(0,L.jsx)(be,{ref:t,...u,...n===void 0?{}:{open:n},...w([`flush`,`withArrow`],{flush:r,withArrow:i}),...a?{onPkShow:H(a)}:{},...o?{onPkAfterShow:H(o)}:{},...s?{onPkHide:H(s)}:{},...c?{onPkAfterHide:H(c)}:{},...l?{onPkOpenChange:H(l)}:{}})});U.displayName=`Popover`;function xe(e,t=5){let n=e?.response?.data;if(!n)return[];let r=[];n.file&&n.line&&r.push(`${n.file}:${n.line}`);let i=Array.isArray(n.trace)?n.trace:[];for(let e=0;e<Math.min(t,i.length);e++){let t=i[e];t?.file&&t?.line&&r.push(`${t.file}:${t.line}`)}return[...new Set(r)]}function Se(e){let t=d(e),n=xe(e);return{...t,traceAsArray:n,trace:n.join(`
`),traceAsString:n.join(`
`)}}function Ce(e){let t=e?.response?.status;return t?e.response.data?.retryable===!0||t>=500||t===408||t===429:!!e?.request}function we(e,{retrying:t=!1}={}){let n=e?.response?.data?.message||d(e)?.text||``;return typeof n==`string`&&n.includes(`needs to be reconnected`)?n:t?Craft.t(`metrix`,`Failed to fetch widget data. Trying again shortly.`):Craft.t(`metrix`,`Failed to fetch widget data. Please try again.`)}function Te(e){let{inheritPeriod:t,period:n}=e?.data||{};return t==null?n==null:!!t}function Ee(e,{refresh:t=!1}={}){let{globalPeriod:n}=a.getState(),r={id:e.data.id};return t&&(r.refresh=!0),n&&Te(e)&&(r.globalPeriod=n),r}var De=`verbb\\metrix\\widgets\\Realtime`,W=i((e,t)=>{let n=new Map,r=new Map;return{widgets:[],collectionGeneration:0,fetchGeneration:0,loadWidgets:n=>{let r=n.map(e=>({...e,__id:o(),loading:!!e.data?.id,waitForData:!!e.data?.id}));e({widgets:r,collectionGeneration:t().collectionGeneration+1}),r.some(e=>e.data?.id)&&t().fetchAllWidgetData()},fetchAllWidgetData:async({refresh:n=!1}={})=>{let r=t().widgets.filter(e=>e.data?.id);r.length&&(e({fetchGeneration:t().fetchGeneration+1}),await Promise.allSettled(r.map(e=>t().fetchWidgetData(e.__id,{refresh:n}))))},fetchBatchWidgetData:async(e=!1)=>t().fetchAllWidgetData({refresh:e}),addWidget:t=>{let n={...t,__id:o()};e(e=>({widgets:[...e.widgets,n]}))},updateWidget:async(e,n,i=!0)=>{let a=t().widgets.find(t=>t.__id===e.__id);if(!a)return;let o=r.get(a.data.id);o||(o={promise:Promise.resolve(),requestId:0,savedData:a.data,fetchData:!1},r.set(a.data.id,o));let c=++o.requestId;o.fetchData||=i;let l=()=>o.requestId===c&&t().widgets.some(e=>e.__id===a.__id);t().updateWidgetState(a,{data:{...a.data,...n},loading:o.fetchData,error:null,...o.fetchData&&{waitForData:!0,requestId:null}});let u=o.promise.then(async()=>{try{let e=await s.post(`save-widget`,{id:a.data.id,widget:n});if(o.savedData={...o.savedData,...e.data},!l())return;t().updateWidgetState(a,{data:o.savedData,loading:!1,waitForData:!1}),o.fetchData&&t().fetchWidgetData(a.__id)}catch(e){if(!l())return;console.error(`Error updating widget:`,e),t().updateWidgetState(a,{data:o.savedData,loading:!1,waitForData:!1,error:{message:Craft.t(`metrix`,`Failed to update widget. Please try again.`),error:e}})}});o.promise=u,await u,o.promise===u&&r.delete(a.data.id)},removeWidget:async n=>{t().updateWidgetState(n,{loading:!0,error:null});try{await s.post(`delete-widget`,{id:n.data.id}),e(e=>({widgets:e.widgets.filter(e=>e.__id!==n.__id)}))}catch(e){console.error(`Error deleting widget:`,e),t().updateWidgetState(n,{loading:!1,error:{message:Craft.t(`metrix`,`Failed to delete widget. Please try again.`),error:e}})}},duplicateWidget:async n=>{let r=o(),i={...n,__id:r,data:{...n.data,id:null},loading:!0,waitForData:!0};e(e=>({widgets:[...e.widgets,i]}));try{let e=await s.post(`duplicate-widget`,{id:n.data.id});t().updateWidgetState(i,{data:{...i.data,...e.data},waitForData:!1}),await t().fetchWidgetData(r)}catch(n){if(console.error(`Error duplicating widget:`,n),!t().widgets.some(e=>e.__id===r))return;e(e=>({widgets:e.widgets.filter(e=>e.__id!==r)})),Craft.cp.displayError(Craft.t(`metrix`,`Failed to duplicate widget. Please try again.`))}},fetchWidgetData:async(e,{refresh:n=!1,retry:r=!1}={})=>{let i=t().widgets.find(t=>t.__id===e);if(!i){console.error(`Widget with id ${e} not found.`);return}let a=t().fetchGeneration,c=o(),l=()=>t().fetchGeneration===a&&t().widgets.find(t=>t.__id===e)?.requestId===c;t().updateWidgetState(i,r?{requestId:c,waitForData:!0}:{requestId:c,loading:!0,waitForData:!0,error:null});try{let e=Ee(i,{refresh:n}),r=n?await s.post(`widget-data`,e):await s.get(`widget-data`,e);if(!l())return;t().updateWidgetState(i,{chartData:r.data,loading:!1,waitForData:!1,error:null,failedPolls:0})}catch(e){if(!l())return;if(n&&e?.response?.status===429){t().updateWidgetState(i,{loading:!1,waitForData:!1,error:i.error??null}),Craft.cp?.displayNotice?.(e.response.data?.message||Craft.t(`metrix`,`This widget was refreshed recently. Please wait before refreshing it again.`));return}let r=i.data?.type===De&&Ce(e);t().updateWidgetState(i,{loading:!1,waitForData:!1,failedPolls:r?(i.failedPolls??0)+1:0,error:{message:we(e,{retrying:r}),error:e,retryable:r}})}},reorderWidgets:async(r,i)=>{let{widgets:o,collectionGeneration:c}=t(),l=a.getState().currentView,u=o.findIndex(e=>e.__id===r.__id),d=o.findIndex(e=>e.__id===i.__id);if(u===-1||d===-1){console.error(`Widget not found in the current list.`);return}let f=T(o,u,d);e({widgets:f});let p=n.get(l);p||(p={promise:Promise.resolve(),requestId:0,savedIds:o.map(e=>e.data.id)},n.set(l,p));let m=++p.requestId,h=f.map(e=>e.data.id).filter(Boolean),g=p.promise.then(async()=>{try{await s.post(`save-widget-order`,{ids:h}),p.savedIds=h}catch(n){if(m!==p.requestId||c!==t().collectionGeneration)return;console.error(`Error saving widget order:`,n);let r=new Map(p.savedIds.map((e,t)=>[e,t]));e(e=>({widgets:[...e.widgets].sort((e,t)=>(r.get(e.data.id)??1/0)-(r.get(t.data.id)??1/0))})),Craft.cp?.displayError?.(Craft.t(`metrix`,`Failed to save widget order. Please try again.`))}});p.promise=g,await g,p.promise===g&&n.delete(l)},refreshWidgetData:async e=>t().fetchWidgetData(e,{refresh:!0}),updateWidgetState:(t,n)=>{e(e=>({widgets:e.widgets.map(e=>e.__id===t.__id?{...e,...n}:e)}))},clearWidgets:()=>{e({widgets:[],collectionGeneration:t().collectionGeneration+1})}}}),G={default:A`
        --pk-dropdown-item-padding-block: 8px;
        --pk-dropdown-item-padding-inline: 12px;
        --pk-dropdown-item-gap: 0.625rem;
        --pk-dropdown-item-font-size: var(--pk-font-size-base);
        --pk-dropdown-item-line-height: 1.5;
        --pk-dropdown-item-icon-size: 12px;
        --pk-dropdown-label-padding-inline: 12px;
        --pk-dropdown-label-font-size: 13px;
        --pk-dropdown-details-font-size: var(--pk-font-size-sm);
    `,xs:A`
        --pk-dropdown-item-padding-block: 3px;
        --pk-dropdown-item-padding-inline: 8px;
        --pk-dropdown-item-gap: 0.375rem;
        --pk-dropdown-item-font-size: 12px;
        --pk-dropdown-item-line-height: 1.5;
        --pk-dropdown-item-icon-size: 10px;
        --pk-dropdown-label-padding-inline: 8px;
        --pk-dropdown-label-font-size: 11px;
        --pk-dropdown-details-font-size: 11px;
    `,sm:A`
        --pk-dropdown-item-padding-block: 4px;
        --pk-dropdown-item-padding-inline: 10px;
        --pk-dropdown-item-gap: 0.4375rem;
        --pk-dropdown-item-font-size: 13px;
        --pk-dropdown-item-line-height: 1.5;
        --pk-dropdown-item-icon-size: 12px;
        --pk-dropdown-label-padding-inline: 10px;
        --pk-dropdown-label-font-size: 11px;
        --pk-dropdown-details-font-size: 12px;
    `,lg:A`
        --pk-dropdown-item-padding-block: 10px;
        --pk-dropdown-item-padding-inline: 14px;
        --pk-dropdown-item-gap: 0.75rem;
        --pk-dropdown-item-font-size: 16px;
        --pk-dropdown-item-line-height: 1.5;
        --pk-dropdown-item-icon-size: 14px;
        --pk-dropdown-label-padding-inline: 14px;
        --pk-dropdown-label-font-size: 14px;
        --pk-dropdown-details-font-size: var(--pk-font-size-sm);
    `,xl:A`
        --pk-dropdown-item-padding-block: 12px;
        --pk-dropdown-item-padding-inline: 16px;
        --pk-dropdown-item-gap: 0.75rem;
        --pk-dropdown-item-font-size: 18px;
        --pk-dropdown-item-line-height: 1.5;
        --pk-dropdown-item-icon-size: 16px;
        --pk-dropdown-label-padding-inline: 16px;
        --pk-dropdown-label-font-size: 15px;
        --pk-dropdown-details-font-size: var(--pk-font-size-base);
    `},Oe=A`
    @layer pk-component {
        :host {
            ${G.default}
        }

        :host([size='xs']) {
            ${G.xs}
        }

        :host([size='sm']) {
            ${G.sm}
        }

        :host([size='lg']) {
            ${G.lg}
        }

        :host([size='xl']) {
            ${G.xl}
        }
    }
`,K=A`
    @layer pk-component {
        .panel[data-size='default'],
        .submenu-panel[data-size='default'] {
            ${G.default}
        }

        .panel[data-size='xs'],
        .submenu-panel[data-size='xs'] {
            ${G.xs}
        }

        .panel[data-size='sm'],
        .submenu-panel[data-size='sm'] {
            ${G.sm}
        }

        .panel[data-size='lg'],
        .submenu-panel[data-size='lg'] {
            ${G.lg}
        }

        .panel[data-size='xl'],
        .submenu-panel[data-size='xl'] {
            ${G.xl}
        }
    }
`;A`
    ${Oe}
    ${K}
`;var ke=[me,K,A`
    @layer pk-component {
        :host {
            display: block;
            position: relative;
            /*
             * Slotted label text inherits from this host (light DOM), not from
             * shadow .item — pin size-token metrics so Craft CP / Tailwind /
             * bare hosts all get the same item rhythm.
             */
            font-size: var(--pk-dropdown-item-font-size, var(--pk-font-size-base));
            line-height: var(--pk-dropdown-item-line-height, 1.5);
            color: var(--text-color, var(--pk-color-gray-700));
        }

        .item {
            display: flex;
            align-items: center;
            gap: var(--pk-dropdown-item-gap, 0.625rem);
            width: 100%;
            margin: 0;
            padding: var(--pk-dropdown-item-padding-block, 8px) var(--pk-dropdown-item-padding-inline, 12px);
            border: 0;
            background: transparent;
            color: inherit;
            font: inherit;
            font-size: var(--pk-dropdown-item-font-size, var(--pk-font-size-base));
            /* Explicit — do not let font:inherit re-leak page line-height. */
            line-height: var(--pk-dropdown-item-line-height, 1.5);
            font-weight: normal;
            text-align: left;
            white-space: nowrap;
            cursor: default;
            user-select: none;
            outline: none;
            box-sizing: border-box;
        }

        .item:hover:not([disabled]):not([aria-disabled='true']),
        :host([data-highlighted]) .item,
        :host([submenu-open]) .item {
            background: var(--pk-color-slate-100);
        }

        .item:focus-visible {
            background: var(--pk-color-slate-100);
        }

        .item[aria-disabled='true'] {
            pointer-events: none;
            opacity: 0.5;
        }

        .label {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .prefix {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            width: var(--pk-dropdown-item-icon-size, 12px);
            height: var(--pk-dropdown-item-icon-size, 12px);
            line-height: 0;
        }

        .prefix--empty {
            display: none;
        }

        .prefix ::slotted(*) {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            width: var(--pk-dropdown-item-icon-size, 12px);
            height: var(--pk-dropdown-item-icon-size, 12px);
            /* Kill pk-icon text-baseline nudge inside the padded flex row. */
            vertical-align: 0;
        }

        .prefix ::slotted(svg),
        .prefix ::slotted(*) svg,
        .prefix ::slotted(.pk-dropdown-item__prefix-icon) {
            display: block;
            width: var(--pk-dropdown-item-icon-size, 12px) !important;
            height: var(--pk-dropdown-item-icon-size, 12px) !important;
            max-width: var(--pk-dropdown-item-icon-size, 12px);
            max-height: var(--pk-dropdown-item-icon-size, 12px);
            flex-shrink: 0;
            pointer-events: none;
        }

        .details {
            margin-left: auto;
            color: var(--pk-color-gray-500);
            font-size: var(--pk-dropdown-details-font-size, var(--pk-font-size-sm));
            letter-spacing: 0.04em;
        }

        .details:empty {
            display: none;
        }

        .check {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            width: 12px;
            height: 12px;
            color: var(--pk-color-gray-700);
        }

        .check svg {
            display: block;
            width: 12px;
            height: 12px;
            flex-shrink: 0;
            pointer-events: none;
        }

        .submenu-icon {
            display: inline-flex;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            width: 1rem;
            color: var(--pk-color-gray-700);
        }

        .submenu-icon svg {
            display: block;
            width: 1em;
            height: 1em;
            flex-shrink: 0;
            pointer-events: none;
        }

        .check {
            opacity: 0;
        }

        :host([checked]) .check {
            opacity: 1;
        }

        :host([type='checkbox']) .check,
        :host([type='radio']) .check {
            margin-left: auto;
        }

        :host([type='checkbox'][checked]) .check,
        :host([type='radio'][checked]) .check {
            opacity: 1;
        }

        .submenu-icon:empty {
            display: none;
        }

        :host([destructive]) .item {
            color: var(--pk-color-error);
        }

        :host([destructive]) .item:hover:not([disabled]):not([aria-disabled='true']),
        :host([destructive]) .item:focus-visible {
            color: var(--pk-color-error);
        }

        .submenu-panel {
            width: max-content;
            min-width: 8rem;
            max-height: var(--pk-popup-available-height, calc(100dvh - 20px));
            overflow: auto;
            overscroll-behavior: contain;
            padding: 4px 0;
            border-radius: var(--pk-radius-md);
            background: var(--pk-color-white);
            box-shadow: var(--pk-shadow-popup);
            /* Match root menu panel — Craft body text, not gray-900. */
            color: var(--text-color, var(--pk-color-gray-700));
        }

        .submenu-panel ::slotted(pk-dropdown-item),
        .submenu-panel ::slotted(pk-dropdown-separator),
        .submenu-panel ::slotted(pk-dropdown-label) {
            display: block;
        }

        .submenu-panel[hidden] {
            display: none !important;
        }
    }
`],q,Ae=_(y),je=_(S),J=class extends b{static{q=this}constructor(...e){super(...e),this.value=``,this.type=`normal`,this.radioGroup=``,this.disabled=!1,this.destructive=!1,this.checked=!1,this.submenuOpen=!1,this.active=!1,this.submenuAnimated=!1,this.hasSlotController=new ee(this,`submenu`,`details`,`start`,`prefix`),this.handleMouseEnter=()=>{this.hasSubmenu()&&!this.disabled&&(this.notifyParentOfOpening(),this.submenuOpen=!0)},this.handleHostClick=e=>{this.disabled&&(e.preventDefault(),e.stopImmediatePropagation())}}static{this.styles=ke}connectedCallback(){super.connectedCallback(),this.syncRole(),this.syncSubmenuAria(),this.addEventListener(`click`,this.handleHostClick),this.addEventListener(`mouseenter`,this.handleMouseEnter)}disconnectedCallback(){this.removeEventListener(`click`,this.handleHostClick),this.removeEventListener(`mouseenter`,this.handleMouseEnter),this.closeSubmenu(),super.disconnectedCallback()}updated(e){(e.has(`type`)||e.has(`checked`))&&this.syncRole(),(e.has(`submenuOpen`)||e.size===0)&&this.syncSubmenuAria(),e.has(`submenuOpen`)&&(this.submenuOpen?this.ensureSubmenuSurface():this.submenuAnimated=!1)}hasSubmenu(){return this.hasSlotController.test(`submenu`)}syncSubmenuAria(){let e=this.hasSubmenu();e?this.setAttribute(`aria-haspopup`,`menu`):this.removeAttribute(`aria-haspopup`),this.setAttribute(`aria-expanded`,e&&this.submenuOpen?`true`:`false`)}focusControl(){this.shadowRoot?.querySelector(`.item`)?.focus({preventScroll:!0})}focus(e){let t=this.shadowRoot?.querySelector(`.item`);t?t.focus(e):super.focus(e)}get submenuElement(){return this.submenuPanelElement??null}closeSubmenu(){this.submenuAnimated=!1,this.submenuOpen=!1}openSubmenu(){this.hasSubmenu()&&!this.disabled&&this.isConnected&&(this.notifyParentOfOpening(),this.submenuOpen=!0)}notifyParentOfOpening(){this.dispatchEvent(new CustomEvent(`pk-submenu-open`,{bubbles:!0,composed:!0,detail:{item:this}}));let e=this.parentElement;if(e)for(let t of e.children)t!==this&&t instanceof q&&t.getAttribute(`slot`)===this.getAttribute(`slot`)&&t.submenuOpen&&(t.submenuOpen=!1)}ensureSubmenuSurface(){this.hasSubmenu()&&!this.disabled&&(this.submenuAnimated=!0,this.updateComplete.then(()=>{this.submenuOpen&&this.submenuPanelElement&&(this.submenuPanelElement.hidden=!1,P(this.submenuPanelElement,`right-start`),F(this.submenuPopupElement,`right-start`).then(e=>{P(this.submenuPanelElement,e)}))}))}syncRole(){this.type===`checkbox`?(this.setAttribute(`role`,`menuitemcheckbox`),this.setAttribute(`aria-checked`,this.checked?`true`:`false`)):this.type===`radio`?(this.setAttribute(`role`,`menuitemradio`),this.setAttribute(`aria-checked`,this.checked?`true`:`false`)):(this.setAttribute(`role`,`menuitem`),this.removeAttribute(`aria-checked`))}handleClick(e){this.disabled?(e.preventDefault(),e.stopImmediatePropagation()):this.hasSubmenu()&&(e.preventDefault(),this.openSubmenu())}render(){let e=this.hasSubmenu(),t=this.type===`checkbox`||this.type===`radio`,n=this.hasSlotController.test(`start`)||this.hasSlotController.test(`prefix`);return O`
            <button
                part="item"
                type="button"
                class="item"
                ?disabled=${this.disabled}
                aria-disabled=${this.disabled?`true`:D}
                @click=${this.handleClick}
            >
                <span
                    part="prefix"
                    class=${n?`prefix`:`prefix prefix--empty`}
                >
                    <slot name="start"></slot>
                    <slot name="prefix"></slot>
                </span>
                <span part="label" class="label"><slot></slot></span>
                <span class="details"><slot name="details"></slot></span>
                ${t?O`<span part="check" class="check" aria-hidden="true">${ae(Ae)}</span>`:D}
                ${e?O`<span class="submenu-icon" aria-hidden="true">${ae(je)}</span>`:D}
            </button>
            ${e?O`
                <pk-popup
                    .active=${this.submenuOpen}
                    .anchor=${this}
                    placement="right-start"
                    .distance=${0}
                    .skidding=${-4}
                    flip
                    shift
                    auto-size="vertical"
                    .autoSizePadding=${10}
                    hover-bridge
                    style="--pk-popup-z-index: 1001"
                >
                    <div
                        part="submenu"
                        class="submenu-panel pk-popup-content"
                        role="menu"
                        data-size=${Me(this)}
                        ?hidden=${!this.submenuOpen}
                        data-open=${this.submenuAnimated?``:D}
                        aria-orientation="vertical"
                    >
                        <slot name="submenu"></slot>
                    </div>
                </pk-popup>
            `:D}
        `}};x([k()],J.prototype,`value`,void 0),x([k({reflect:!0})],J.prototype,`type`,void 0),x([k({attribute:`radio-group`})],J.prototype,`radioGroup`,void 0),x([k({type:Boolean,reflect:!0})],J.prototype,`disabled`,void 0),x([k({type:Boolean,reflect:!0})],J.prototype,`destructive`,void 0),x([k({type:Boolean,reflect:!0})],J.prototype,`checked`,void 0),x([k({attribute:`submenu-open`,type:Boolean,reflect:!0})],J.prototype,`submenuOpen`,void 0),x([k({type:Boolean})],J.prototype,`active`,void 0),x([E()],J.prototype,`submenuAnimated`,void 0),x([j(`.submenu-panel`)],J.prototype,`submenuPanelElement`,void 0),x([j(`pk-popup`)],J.prototype,`submenuPopupElement`,void 0),J=q=x([v(`pk-dropdown-item`)],J);function Me(e){let t=e.parentElement?.getAttribute(`data-size`);if(t===`xs`||t===`sm`||t==="default"||t===`lg`||t===`xl`)return t;let n=e.closest(`pk-dropdown-menu`)?.getAttribute(`size`);return n===`xs`||n===`sm`||n===`lg`||n===`xl`?n:`default`}var Ne=A`
    @layer pk-component {
        :host {
            display: block;
            /*
             * Slotted label copy inherits through the flat tree from this host
             * when page metrics would otherwise leak via font:inherit chains.
             */
            font-size: var(--pk-dropdown-label-font-size, 13px);
            line-height: 1.3;
            color: var(--pk-color-slate-700, rgba(96, 125, 159, 0.7));
        }

        /* Match v1 DropdownMenuLabel — text-slate-700, regular weight (not medium). */
        .label {
            margin: 0;
            padding-block-start: 6px;
            padding-block-end: 4px;
            padding-inline: var(--pk-dropdown-label-padding-inline, 12px);
            color: inherit;
            font: inherit;
            font-weight: 400;
            user-select: none;
            pointer-events: none;
        }
    }
`,Y=class extends b{static{this.styles=Ne}connectedCallback(){super.connectedCallback(),this.setAttribute(`role`,`presentation`)}render(){return O`
            <div part="label" class="label">
                <slot></slot>
            </div>
        `}};Y=x([v(`pk-dropdown-label`)],Y);var Pe=[ge(),Oe,K,A`
        @layer pk-component {
            /* Standalone: keep a real box so the trigger is not a flex-stretched
               child of the page (display:contents flattened pk-button to full card width).
               Button groups override below — same as legacy + React MenuButton inline-flex wrap. */
            :host {
                display: inline-block;
                position: relative;
                width: fit-content;
                max-width: 100%;
                align-self: flex-start;
                vertical-align: middle;
            }

            :host([data-pk-group-orientation]) {
                display: inline-flex;
                vertical-align: middle;
                flex: 0 0 auto;
                width: auto;
                max-width: none;
                align-self: auto;
            }

            /* Belt-and-suspenders if a parent still flattens layout onto the trigger. */
            ::slotted([slot='trigger']) {
                width: fit-content;
                max-width: 100%;
                flex: 0 0 auto;
                align-self: flex-start;
            }

            :host([data-pk-group-orientation]) ::slotted([slot='trigger']) {
                --pk-bg-start-start-radius: inherit;
                --pk-bg-start-end-radius: inherit;
                --pk-bg-end-start-radius: inherit;
                --pk-bg-end-end-radius: inherit;
                align-self: auto;
                max-width: none;
            }

            :host([data-pk-group-orientation='horizontal'][data-pk-group-join]) {
                margin-inline-start: var(--pk-bg-horizontal-indent, 0);
            }

            :host([data-pk-group-orientation='vertical'][data-pk-group-join]) {
                margin-block-start: var(--pk-bg-vertical-indent, 0);
            }

            :host([data-pk-group-orientation='horizontal'][data-pk-group-join]:has([slot='trigger'][variant='outline'], [slot='trigger'][variant='dashed'])) {
                margin-inline-start: var(--pk-bg-horizontal-indent-outlined, 0);
            }

            :host([data-pk-group-orientation='vertical'][data-pk-group-join]:has([slot='trigger'][variant='outline'], [slot='trigger'][variant='dashed'])) {
                margin-block-start: var(--pk-bg-vertical-indent-outlined, 0);
            }

            /* Menu panel — hug content; do not stretch to trigger/anchor width. */
            .panel {
                display: flex;
                flex-direction: column;
                width: max-content;
                min-width: 8rem;
                max-height: var(--pk-popup-available-height, calc(100dvh - 20px));
                margin: 0;
                overflow: auto;
                overscroll-behavior: contain;
                padding: 4px 0;
                border: 0;
                border-radius: var(--pk-radius-md);
                background: var(--pk-color-white);
                box-shadow: var(--pk-shadow-popup);
                /* v1 DropdownMenuItem had no face color — inherited Craft body
                 * (--text-color ≈ gray-700). Do not force gray-900 (too dark). */
                color: var(--text-color, var(--pk-color-gray-700));
                outline: none;
                text-align: start;
                user-select: none;
                /* Match v1 Base UI: popup writes --pk-transform-origin from the
                 * anchor center on the connecting edge (e.g. top-right for
                 * bottom-end). Keyword edge centers made end-aligned menus
                 * scale from the middle of the panel. */
                transform-origin: var(--pk-transform-origin, top);
            }

            .panel.show {
                animation: pk-dropdown-menu-show 100ms ease;
            }

            .panel.hide {
                animation: pk-dropdown-menu-show 100ms ease reverse;
            }

            .panel[hidden] {
                display: none !important;
            }

            ::slotted(pk-dropdown-item),
            ::slotted(pk-dropdown-separator),
            ::slotted(pk-dropdown-label),
            .panel > pk-dropdown-item,
            .panel > pk-dropdown-separator,
            .panel > pk-dropdown-label {
                display: block;
            }

            ::slotted([data-menu-item]) {
                display: flex;
                align-items: center;
                gap: 0.625rem;
                width: 100%;
                margin: 0;
                padding: 8px 12px;
                border: 0;
                background: transparent;
                color: inherit;
                font: inherit;
                font-size: var(--pk-font-size-base);
                text-align: left;
                white-space: nowrap;
                cursor: default;
                user-select: none;
                outline: none;
                box-sizing: border-box;
            }

            ::slotted([data-menu-item]:hover:not([disabled])) {
                background: var(--pk-color-slate-100);
            }

            ::slotted([data-menu-item]:focus-visible) {
                background: var(--pk-color-slate-100);
            }

            ::slotted([data-menu-item][disabled]) {
                pointer-events: none;
                opacity: 0.5;
            }

            ::slotted(pk-dropdown-item[destructive]),
            ::slotted([data-destructive]) {
                color: var(--pk-color-error);
            }

            ::slotted([data-menu-separator]) {
                display: block;
                height: 1px;
                margin: 4px 0;
                background: var(--pk-color-slate-200);
                border: 0;
                padding: 0;
            }
        }

        /* Outside @layer so constructed stylesheets resolve the name reliably. */
        @keyframes pk-dropdown-menu-show {
            from {
                scale: 0.9;
                opacity: 0;
            }

            to {
                scale: 1;
                opacity: 1;
            }
        }
    `],X=new Set,Z=class extends b{constructor(...e){super(...e),this.open=!1,this.size=`default`,this.placement=`bottom-start`,this.sideOffset=4,this.distance=4,this.skidding=0,this.for=``,this.userTypedQuery=``,this.userTypedTimeout=0,this.openSubmenuStack=[],this.openedByKeyboard=!1,this.triggerElement=null,this.handleMenuClick=e=>{let t=this.resolveMenuItem(e);t&&!t.disabled&&(t.hasSubmenu()?(t.submenuOpen||(this.closeSiblingSubmenus(t),this.addToSubmenuStack(t),t.openSubmenu()),e.stopPropagation()):this.makeSelection(t))},this.handleSubmenuOpening=e=>{let t=e.detail?.item;t instanceof J&&(this.closeSiblingSubmenus(t),this.addToSubmenuStack(t))},this.handleGlobalMouseMove=e=>{let t=this.getCurrentSubmenuItem();if(!t?.submenuOpen||!t.submenuElement)return;let n=t.submenuElement,r=e.composedPath(),i=t.matches(`:hover`),a=!!n.matches(`:hover`),o=i||r.some(e=>e===t),s=a||r.some(e=>e instanceof HTMLElement&&e.closest(`[part="submenu"]`)===n);!o&&!s&&window.setTimeout(()=>{!i&&!a&&(t.submenuOpen=!1)},100)},this.handleTriggerClick=e=>{let t=this.getTrigger();t&&e.composedPath().includes(t)&&(e.preventDefault(),e.stopPropagation(),this.openedByKeyboard=!1,this.open=!this.open)},this.handleExternalTriggerClick=e=>{e.preventDefault(),e.stopPropagation(),this.openedByKeyboard=!1,this.open=!this.open},this.handleTriggerKeyDown=e=>{let t=this.getTrigger();t&&e.composedPath().includes(t)&&(this.open||(e.key===`ArrowDown`||e.key===`ArrowUp`)&&(e.preventDefault(),e.stopPropagation(),this.openedByKeyboard=!0,this.open=!0))},this.handleDocumentKeyDown=e=>{let t=this.isRtl();if(e.key===`Escape`&&this.open&&ce(this)){e.preventDefault(),e.stopPropagation(),this.open=!1,this.getTrigger()?.focus({preventScroll:!0});return}if(!this.open)return;let n=[...R()].find(e=>e.localName===`pk-dropdown-item`),r=n?.localName===`pk-dropdown-item`,i=this.getCurrentSubmenuItem(),a=!!i,o,s,c;a&&i?(o=this.getSubmenuItems(i),s=o.find(e=>e.active||e===n),c=s?o.indexOf(s):-1):(o=this.getItems(),s=o.find(e=>e.active||e===n),c=s?o.indexOf(s):-1);let l;if(e.key===`ArrowUp`&&(e.preventDefault(),e.stopPropagation(),l=c>0?o[c-1]:o[o.length-1]),e.key===`ArrowDown`&&(e.preventDefault(),e.stopPropagation(),l=c!==-1&&c<o.length-1?o[c+1]:o[0]),e.key===(t?`ArrowLeft`:`ArrowRight`)&&r&&s&&s.hasSubmenu())e.preventDefault(),e.stopPropagation(),this.closeSiblingSubmenus(s),s.openSubmenu(),this.addToSubmenuStack(s),window.setTimeout(()=>{let e=this.getSubmenuItems(s);e.length>0&&this.setActiveItem(e,e[0])},0);else if(e.key===(t?`ArrowRight`:`ArrowLeft`)&&a){e.preventDefault(),e.stopPropagation();let t=this.removeFromSubmenuStack();t&&(t.submenuOpen=!1,window.setTimeout(()=>{t.focus({preventScroll:!0}),t.active=!0,(t.slot===`submenu`&&t.parentElement instanceof J?this.getSubmenuItems(t.parentElement):this.getItems()).forEach(e=>{e!==t&&(e.active=!1)})},0))}else if((e.key===`Home`||e.key===`End`)&&(e.preventDefault(),e.stopPropagation(),l=e.key===`Home`?o[0]:o[o.length-1]),e.key===`Tab`)this.open=!1;else{if(e.key.length===1&&!(e.metaKey||e.ctrlKey||e.altKey)&&(e.key!==` `||this.userTypedQuery!==``)){window.clearTimeout(this.userTypedTimeout),this.userTypedTimeout=window.setTimeout(()=>{this.userTypedQuery=``},1e3),this.userTypedQuery+=e.key;let t=this.userTypedQuery.trim().toLowerCase();l=o.find(e=>(e.textContent||``).trim().toLowerCase().startsWith(t))}l?(e.preventDefault(),e.stopPropagation(),this.setActiveItem(o,l)):(e.key===`Enter`||e.key===` `&&this.userTypedQuery===``)&&r&&s&&(e.preventDefault(),e.stopPropagation(),s.hasSubmenu()?(this.closeSiblingSubmenus(s),s.openSubmenu(),this.addToSubmenuStack(s),window.setTimeout(()=>{let e=this.getSubmenuItems(s);e.length>0&&this.setActiveItem(e,e[0])},0)):this.makeSelection(s))}},this.handleDocumentPointerDown=e=>{let t=e.composedPath(),n=this.getTrigger();t.some(e=>e===this||e===n)||(this.open=!1)}}static{this.styles=Pe}get panelElement(){return this.menuElement??null}get popup(){return this.popupElement??null}connectedCallback(){super.connectedCallback(),this.addEventListener(`click`,this.handleTriggerClick,!0),this.addEventListener(`keydown`,this.handleTriggerKeyDown)}firstUpdated(){let e=()=>{this.for?this.resolveExternalTrigger():this.syncSlottedTrigger()};queueMicrotask(e),requestAnimationFrame(e)}disconnectedCallback(){window.clearTimeout(this.userTypedTimeout),this.removeEventListener(`click`,this.handleTriggerClick,!0),this.removeEventListener(`keydown`,this.handleTriggerKeyDown),this.unbindTrigger(this.triggerElement),this.triggerElement=null,this.closeAllSubmenus(),this.popupElement&&(this.popupElement.active=!1),this.menuElement?.classList.remove(`show`,`hide`),document.removeEventListener(`keydown`,this.handleDocumentKeyDown),document.removeEventListener(`pointerdown`,this.handleDocumentPointerDown,!0),document.removeEventListener(`mousemove`,this.handleGlobalMouseMove),M(this),X.delete(this),super.disconnectedCallback()}async updated(e){if(super.updated(e),e.has(`for`)&&this.resolveExternalTrigger(),e.has(`open`)&&this.syncTriggerExpanded(),!e.has(`open`))return;let t=e.get(`open`);t!==this.open&&(t!==void 0||this.open!==!1)&&(this.open?await this.showMenu():(this.closeAllSubmenus(),await this.hideMenu(`unknown`)))}getItems(e=!1){let t=(this.defaultSlot?.assignedElements({flatten:!0})??[]).filter(e=>e.localName===`pk-dropdown-item`);return e?t:t.filter(e=>!e.disabled)}getSubmenuItems(e,t=!1){let n=((e.shadowRoot?.querySelector(`slot[name="submenu"]`))?.assignedElements({flatten:!0})??[...e.children].filter(e=>e.getAttribute(`slot`)===`submenu`)).filter(e=>e.localName===`pk-dropdown-item`);return t?n:n.filter(e=>!e.disabled)}getTrigger(){return this.for?N(this,this.for)??this.triggerElement:this.querySelector(`[slot="trigger"]`)??this.triggerElement}getAnchor(){return this.getTrigger()??``}resolveExternalTrigger(){this.unbindTrigger(this.triggerElement),this.triggerElement=this.for?N(this,this.for):null,this.bindTrigger(this.triggerElement),this.requestUpdate()}onTriggerSlotChange(e){if(this.for)return;let[t]=e.target.assignedElements({flatten:!0});this.unbindTrigger(this.triggerElement),this.triggerElement=t??null,this.bindTrigger(this.triggerElement),this.requestUpdate()}syncSlottedTrigger(){let e=this.renderRoot.querySelector(`slot[name="trigger"]`);e&&this.onTriggerSlotChange({target:e})}bindTrigger(e){e&&(e.setAttribute(`aria-haspopup`,`menu`),this.for&&(e.addEventListener(`click`,this.handleExternalTriggerClick),e.addEventListener(`keydown`,this.handleTriggerKeyDown)),this.syncTriggerExpanded())}unbindTrigger(e){e?.removeEventListener(`click`,this.handleExternalTriggerClick),e?.removeEventListener(`keydown`,this.handleTriggerKeyDown)}syncTriggerExpanded(){this.getTrigger()?.setAttribute(`aria-expanded`,this.open?`true`:`false`)}closeAfterSelect(e=`api`){this.open=!1}makeSelection(e){let t=this.getTrigger();if(e.disabled)return;e.type===`checkbox`&&(e.checked=!e.checked),e.type===`radio`&&!e.checked&&(e.checked=!0);let n={value:e.value,type:e.type,checked:e.checked,radioGroup:e.radioGroup};e.dispatchEvent(new CustomEvent(`pk-select`,{detail:n,bubbles:!1,composed:!1,cancelable:!0}));let r=new CustomEvent(`pk-select`,{detail:n,bubbles:!0,composed:!0,cancelable:!0});this.dispatchEvent(r),r.defaultPrevented||(this.open=!1,t?.focus({preventScroll:!0}))}resolveMenuItem(e){let t=e.target;if(t instanceof J)return t;if(t instanceof Element){let e=t.closest(`pk-dropdown-item`);if(e instanceof J)return e}return e.composedPath().find(e=>e instanceof J)??null}whenClosed(){return this.open?new Promise(e=>{this.addEventListener(`pk-after-hide`,()=>{this.popupElement.stop().then(()=>e())},{once:!0})}):this.popupElement?.active?this.popupElement.stop():Promise.resolve()}forceDismissCleanup(){this.open=!1,this.popupElement.active=!1,this.menuElement?.classList.remove(`show`,`hide`),this.closeAllSubmenus(),document.removeEventListener(`keydown`,this.handleDocumentKeyDown),document.removeEventListener(`pointerdown`,this.handleDocumentPointerDown,!0),document.removeEventListener(`mousemove`,this.handleGlobalMouseMove),M(this),X.delete(this)}isRtl(){return getComputedStyle(this).direction===`rtl`}addToSubmenuStack(e){let t=this.openSubmenuStack.indexOf(e);t===-1?this.openSubmenuStack.push(e):this.openSubmenuStack=this.openSubmenuStack.slice(0,t+1)}removeFromSubmenuStack(){return this.openSubmenuStack.pop()}getCurrentSubmenuItem(){return this.openSubmenuStack.length>0?this.openSubmenuStack[this.openSubmenuStack.length-1]:void 0}closeAllSubmenus(){this.getItems(!0).forEach(e=>{e.submenuOpen=!1,e.active=!1}),this.openSubmenuStack=[]}closeSiblingSubmenus(e){let t=e.closest(`pk-dropdown-item:not([slot="submenu"])`);(t instanceof J?this.getSubmenuItems(t,!0):this.getItems(!0)).forEach(t=>{t!==e&&t.submenuOpen&&(t.submenuOpen=!1)}),this.openSubmenuStack.includes(e)||this.openSubmenuStack.push(e)}setActiveItem(e,t){e.forEach(e=>{e.active=e===t,e===t?e.setAttribute(`data-highlighted`,``):e.removeAttribute(`data-highlighted`)}),t.focus({preventScroll:!0}),t.scrollIntoView({block:`nearest`})}async showMenu(){if(!this.popupElement||!this.menuElement)return;this.for&&!this.triggerElement?.isConnected&&this.resolveExternalTrigger();let e=new pe;if(!this.dispatchEvent(e)){this.open=!1;return}if(this.popupElement.active&&(this.popupElement.active=!1,this.menuElement.classList.remove(`show`,`hide`),await this.updateComplete),X.forEach(e=>{e!==this&&(e.open=!1)}),this.popupElement.active=!0,this.open=!0,X.add(this),ue(this),document.addEventListener(`keydown`,this.handleDocumentKeyDown),document.addEventListener(`pointerdown`,this.handleDocumentPointerDown,!0),document.addEventListener(`mousemove`,this.handleGlobalMouseMove),await this.updateComplete,await F(this.popupElement,this.placement,100,{requireEvent:!0}),!this.open){this.popupElement.active=!1,X.delete(this),M(this),document.removeEventListener(`keydown`,this.handleDocumentKeyDown),document.removeEventListener(`pointerdown`,this.handleDocumentPointerDown,!0),document.removeEventListener(`mousemove`,this.handleGlobalMouseMove);return}this.menuElement.classList.remove(`hide`),await de(this.menuElement,`show`);let t=this.getItems();t.length>0&&(this.openedByKeyboard?this.setActiveItem(t,t[0]):(t.forEach(e=>{e.active=!1,e.removeAttribute(`data-highlighted`)}),this.menuElement.focus({preventScroll:!0}))),this.openedByKeyboard=!1,this.dispatchEvent(new se),this.dispatchEvent(new CustomEvent(`pk-open-change`,{detail:{open:!0},bubbles:!0,composed:!0}))}async hideMenu(e){if(!this.popupElement||!this.menuElement)return;let t=new fe(e);this.dispatchEvent(t)?(this.open=!1,X.delete(this),M(this),document.removeEventListener(`keydown`,this.handleDocumentKeyDown),document.removeEventListener(`pointerdown`,this.handleDocumentPointerDown,!0),document.removeEventListener(`mousemove`,this.handleGlobalMouseMove),this.userTypedQuery=``,window.clearTimeout(this.userTypedTimeout),this.getItems(!0).forEach(e=>{e.active=!1,e.removeAttribute(`data-highlighted`)}),this.menuElement.classList.remove(`show`),await de(this.menuElement,`hide`),this.popupElement.active=!1,this.dispatchEvent(new le),this.dispatchEvent(new CustomEvent(`pk-open-change`,{detail:{open:!1},bubbles:!0,composed:!0}))):this.open=!0}render(){let e=this.hasUpdated?this.popupElement?.active:this.open,t=this.for?this.getAnchor():``;return O`
            <pk-popup
                .anchor=${t}
                placement=${this.placement}
                .distance=${this.distance||this.sideOffset}
                .skidding=${this.skidding}
                ?active=${e}
                flip
                shift
                .shiftPadding=${10}
                auto-size="vertical"
                .autoSizePadding=${10}
            >
                <slot
                    name="trigger"
                    slot="anchor"
                    @slotchange=${this.onTriggerSlotChange}
                ></slot>

                <div
                    id="menu"
                    part="panel"
                    class="panel"
                    role="menu"
                    tabindex="-1"
                    aria-orientation="vertical"
                    data-size=${this.size}
                    @click=${this.handleMenuClick}
                    @pk-submenu-open=${this.handleSubmenuOpening}
                >
                    <slot></slot>
                </div>
            </pk-popup>
        `}};x([k({type:Boolean,reflect:!0})],Z.prototype,`open`,void 0),x([k({reflect:!0})],Z.prototype,`size`,void 0),x([k({reflect:!0})],Z.prototype,`placement`,void 0),x([k({attribute:`side-offset`,type:Number})],Z.prototype,`sideOffset`,void 0),x([k({type:Number})],Z.prototype,`distance`,void 0),x([k({type:Number})],Z.prototype,`skidding`,void 0),x([k({reflect:!0})],Z.prototype,`for`,void 0),x([j(`slot:not([name])`)],Z.prototype,`defaultSlot`,void 0),x([j(`#menu`)],Z.prototype,`menuElement`,void 0),x([j(`pk-popup`)],Z.prototype,`popupElement`,void 0),Z=x([v(`pk-dropdown-menu`)],Z);var Q=class extends b{static{this.styles=A`
        @layer pk-component {
            :host {
                display: block;
            }

            hr {
                display: block;
                height: 1px;
                margin: 4px 0;
                border: 0;
                padding: 0;
                background: var(--pk-color-slate-200);
            }
        }
    `}connectedCallback(){super.connectedCallback(),this.setAttribute(`role`,`separator`)}render(){return O`<hr part="base" />`}};Q=x([v(`pk-dropdown-separator`)],Q);var Fe=C({tagName:`pk-dropdown-menu`,elementClass:Z,react:I.default,events:{onPkSelect:`pk-select`,onPkShow:`pk-show`,onPkAfterShow:`pk-after-show`,onPkHide:`pk-hide`,onPkAfterHide:`pk-after-hide`,onPkOpenChange:`pk-open-change`}}),Ie=C({tagName:`pk-dropdown-item`,elementClass:J,react:I.default,events:{onPkSelect:`pk-select`,onPkSubmenuOpen:`pk-submenu-open`}}),Le=C({tagName:`pk-dropdown-label`,elementClass:Y,react:I.default}),Re=C({tagName:`pk-dropdown-separator`,elementClass:Q,react:I.default}),ze=Fe,$=Ie,Be=Le,Ve=Re;function He({className:e,show:n,children:r}){return(0,L.jsx)(`div`,{className:t(`h-full`,n?`fade-enter-active`:`fade-enter`,e),children:n?r:null})}var Ue=(0,I.lazy)(()=>ne(()=>import(`./WidgetSettings-DV6c3CZR.js`).then(e=>({default:e.WidgetSettings})),__vite__mapDeps([0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20,21,22,23,24]),import.meta.url));function We(e,t){if(!e?.fetchedAt)return null;let n=Math.max(0,Math.floor(t/1e3)-Number(e.fetchedAt)),r;if(n<45)r=Craft.t(`metrix`,`just now`);else if(n<3600){let e=Math.max(1,Math.round(n/60));r=Craft.t(`metrix`,`{n,plural,=1{# min ago} other{# mins ago}}`,{n:e})}else if(n<86400){let e=Math.max(1,Math.round(n/3600));r=Craft.t(`metrix`,`{n,plural,=1{# hour ago} other{# hours ago}}`,{n:e})}else{let e=Math.max(1,Math.round(n/86400));r=Craft.t(`metrix`,`{n,plural,=1{# day ago} other{# days ago}}`,{n:e})}return Craft.t(`metrix`,`Updated {age}`,{age:r})}function Ge({widget:e}){let t=W(e=>e.duplicateWidget),n=W(e=>e.updateWidget),i=W(e=>e.removeWidget),o=W(e=>e.refreshWidgetData),s=a(e=>e.periodOptions),l=a(e=>e.globalPeriod),d=a(e=>e.canManageViewLayouts),f=c(e=>e.getSettingsByType),[h,g]=(0,I.useState)(!1),[_,v]=(0,I.useState)(!1),[y,b]=(0,I.useState)(!1),[x,ee]=(0,I.useState)(Date.now),S=e.chartData?._meta?.fetchedAt;(0,I.useEffect)(()=>{if(!S)return;let e=setInterval(()=>ee(Date.now()),3e4);return()=>clearInterval(e)},[S]);let C=f(e.data.type,e.data.source)?.some(e=>e.name===`period`),w=Te(e),te=w&&l?l:e.data.period,ne=e.data.displayTitle||(e.data.dimensionLabel?`${e.data.dimensionLabel} - ${e.data.metricLabel}`:e.data.metricLabel),T=We(e.chartData?._meta,x);return(0,L.jsxs)(`div`,{className:`flex flex-row items-start relative z-[10] gap-2`,children:[(0,L.jsxs)(`div`,{className:`min-w-0 flex-1`,children:[(0,L.jsx)(`div`,{className:`font-bold text-gray-600 truncate`,children:ne}),e.data.subtitle?(0,L.jsx)(`div`,{className:`text-xs text-gray-500 truncate mt-0.5`,children:e.data.subtitle}):null,T?(0,L.jsx)(`div`,{className:`text-[11px] text-gray-400 truncate mt-0.5`,title:T,children:T}):null]}),(0,L.jsxs)(`div`,{className:`flex flex-row items-center flex-shrink-0 gap-1 metrix-widget-header-controls`,children:[d&&C&&(0,L.jsx)(B,{className:`metrix-widget-period-select`,periodOptions:s,value:te,size:`xxs`,onChange:t=>{t&&n(e,{period:t,inheritPeriod:!1})}}),(0,L.jsxs)(ze,{className:`metrix-widget-header-menu`,open:h,placement:`bottom-end`,onPkOpenChange:e=>{g(!!(e.detail?.open??e.target?.open))},children:[(0,L.jsx)(r,{slot:`trigger`,type:`button`,variant:`default`,size:`xs`,className:`metrix-widget-menu-trigger`,"aria-label":Craft.t(`metrix`,`Widget actions`),children:(0,L.jsx)(u,{icon:`ellipsis-vertical`})}),d?(0,L.jsx)($,{value:`settings`,onPkSelect:()=>{setTimeout(()=>{v(!0)},100)},children:Craft.t(`metrix`,`Settings`)}):null,(0,L.jsx)($,{value:`refresh`,disabled:y||e.loading,onPkSelect:async()=>{b(!0);try{await o(e.__id)}finally{b(!1),g(!1)}},children:y?Craft.t(`metrix`,`Refreshing…`):Craft.t(`metrix`,`Refresh`)}),d&&C&&l&&!w?(0,L.jsx)($,{value:`use-dashboard-period`,onPkSelect:()=>{n(e,{inheritPeriod:!0}),g(!1)},children:Craft.t(`metrix`,`Use dashboard date range`)}):null,d?(0,L.jsxs)(L.Fragment,{children:[(0,L.jsx)($,{value:`duplicate`,onPkSelect:()=>{t(e)},children:Craft.t(`metrix`,`Duplicate`)}),(0,L.jsxs)(`div`,{className:`metrix-widget-menu-width-row`,children:[(0,L.jsx)(`span`,{className:`metrix-widget-menu-width-row__label`,children:Craft.t(`metrix`,`Column Size`)}),(0,L.jsx)(p,{value:e.data.width,onChange:t=>{n(e,{width:t},!1),g(!1)}})]}),(0,L.jsx)(Ve,{}),(0,L.jsx)($,{value:`delete`,destructive:!0,onPkSelect:()=>{window.confirm(Craft.t(`metrix`,`Are you sure you want to delete this widget? This action cannot be undone.`))&&i(e)},children:Craft.t(`metrix`,`Delete`)})]}):null]}),d?(0,L.jsx)(m,{className:`metrix-widget-settings-dialog`,open:_,label:Craft.t(`metrix`,`Widget Settings`),onPkOpenChange:e=>{v(!!e.detail?.open)},children:_?(0,L.jsx)(I.Suspense,{fallback:(0,L.jsx)(`div`,{role:`status`,children:Craft.t(`metrix`,`Loading…`)}),children:(0,L.jsx)(Ue,{widget:e,onClose:()=>v(!1)})}):null}):null]})]})}function Ke({className:e}){return(0,L.jsx)(`div`,{className:t(`pointer-events-none`,`flex-1 absolute inset-0 w-full h-full flex flex-col justify-center`,e),children:(0,L.jsx)(g,{size:`md`,centered:!0})})}var qe=C({tagName:`pk-copy-button`,elementClass:_e,react:I.default,events:{onPkCopy:`pk-copy`,onPkCopyError:`pk-copy-error`}}),Je=()=>(0,L.jsxs)(`svg`,{xmlns:`http://www.w3.org/2000/svg`,viewBox:`0 0 24 24`,fill:`none`,stroke:`currentColor`,strokeWidth:`2`,strokeLinecap:`round`,strokeLinejoin:`round`,className:`size-4`,"aria-hidden":`true`,children:[(0,L.jsx)(`rect`,{width:`8`,height:`4`,x:`8`,y:`2`,rx:`1`,ry:`1`}),(0,L.jsx)(`path`,{d:`M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2`})]});function Ye({error:e,className:n}){let i=e?.error?Se(e.error):null,a=i?.traceAsArray??[],o=e?.message||Craft.t(`metrix`,`Failed to fetch widget data. Please try again.`),s=[i?.text,a.length?a.join(`
`):``].filter(Boolean).join(`

`),c=i?[i.heading,s].filter(Boolean).join(`

`):``;return(0,L.jsxs)(`div`,{className:t(`flex-1 absolute z-[1] pt-10 px-4 inset-0 w-full h-full flex flex-col justify-center`,n),children:[(0,L.jsx)(`div`,{className:`text-center text-error`,children:o}),i&&s&&(0,L.jsx)(`div`,{className:`text-center`,children:(0,L.jsxs)(U,{placement:`bottom`,flush:!0,className:`metrix-widget-error-popover z-[100]`,children:[(0,L.jsx)(r,{slot:`trigger`,type:`button`,variant:`outline`,size:`xs`,className:`mt-2 text-[11px] px-2 py-0.5`,children:Craft.t(`metrix`,`Details`)}),(0,L.jsxs)(`div`,{className:`metrix-widget-error-details`,children:[(0,L.jsx)(qe,{value:c,variant:`transparent`,className:`metrix-widget-error-copy`,children:(0,L.jsx)(`span`,{slot:`icon`,children:(0,L.jsx)(Je,{})})}),i.heading&&(0,L.jsx)(`strong`,{className:`block mb-2 text-left`,children:i.heading}),(0,L.jsx)(`pre`,{className:`metrix-widget-error-pre`,children:s})]})]})})]})}function Xe({error:e,className:n}){return(0,L.jsx)(`div`,{className:t(`pointer-events-none`,`flex-1 absolute inset-0 w-full h-full flex flex-col justify-center`,n),children:(0,L.jsx)(`div`,{className:`mx-auto text-gray-550`,children:Craft.t(`metrix`,`No data available.`)})})}var Ze=3e5;function Qe(e,t){let n=e*2**Math.min(Math.max(t-1,0),16);return Math.min(n,Math.max(e,Ze))}function $e({widget:e,afterFetchData:n,renderContent:r,className:i}){let o=a(e=>e.realtimeInterval),s=W(e=>e.fetchWidgetData),{__id:c,loading:l,error:u,data:d,waitForData:f,chartData:p,failedPolls:m=0}=e;return(0,I.useEffect)(()=>{f||p||u||!d.id||s(c).then(e=>{n&&n(e)})},[c,d.id,d.type,f,p,u,s,n]),(0,I.useEffect)(()=>{if(d.type!==`verbb\\metrix\\widgets\\Realtime`||f||u&&!u.retryable)return;if(u){let e=setTimeout(()=>{s(c,{retry:!0}).then(e=>{n&&n(e)})},Qe(o,m));return()=>clearTimeout(e)}let e=setInterval(()=>{s(c).then(e=>{n&&n(e)})},o);return()=>clearInterval(e)},[c,d.period,f,s,n,o,u,m]),(0,L.jsxs)(`div`,{className:t(`pane group flex h-full flex-col`,i),children:[(0,L.jsx)(Ge,{widget:e}),(0,L.jsxs)(`div`,{className:`relative flex min-h-0 flex-1 flex-col`,children:[l&&(0,L.jsx)(Ke,{}),u&&(0,L.jsx)(Ye,{error:u}),(0,L.jsx)(He,{className:`flex min-h-0 flex-1 flex-col`,show:!l&&!u,children:p?.rows?.length?(0,L.jsx)(`div`,{className:`flex min-h-0 flex-1 flex-col`,children:r(p)},d.type):(0,L.jsx)(Xe,{})})]})]})}export{Ve as a,B as c,ze as i,ve as l,$ as n,W as o,Be as r,U as s,$e as t};
//# sourceMappingURL=Widget-D_RLhM_w.js.map