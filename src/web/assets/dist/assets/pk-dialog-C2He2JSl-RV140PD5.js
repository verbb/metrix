import{a as e,c as t,o as n,r,s as i}from"./has-slot-DJv86HKx-BpPSAP5a.js";import{c,d,f,l,o,p,r as a,s}from"./lit-Ct6x4Vu0.js";var u=globalThis.__PK_DISMISSIBLE_STACK__??=[];function m(e){h(e),u.push(e)}function h(e){for(let t=u.length-1;t>=0;--t)if(u[t]===e){u.splice(t,1);break}}function g(e){return _()===e}function _(){return function(){for(let e=u.length-1;e>=0;--e){let t=u[e];t instanceof Node&&!t.isConnected&&u.splice(e,1)}}(),u[u.length-1]}var v=class extends Event{constructor(){super(`pk-show`,{bubbles:!0,cancelable:!1,composed:!0})}},y=class extends Event{constructor(){super(`pk-after-show`,{bubbles:!0,cancelable:!1,composed:!0})}},b=class extends Event{constructor(e=`unknown`){super(`pk-hide`,{bubbles:!0,cancelable:!0,composed:!0}),this.detail={source:e}}},x=class extends Event{constructor(){super(`pk-after-hide`,{bubbles:!0,cancelable:!1,composed:!0})}},S=new Set,C=new Set,w=null,T=new Set([` `,`ArrowUp`,`ArrowDown`,`ArrowLeft`,`ArrowRight`,`PageUp`,`PageDown`,`Home`,`End`]);function E(e){if([...S].every(e=>C.has(e)))return!0;for(let t of e.composedPath())if(t instanceof HTMLElement&&S.has(t))return!0;return!1}function D(e){C.delete(e),S.has(e)||(S.add(e),S.size===1&&(document.documentElement.classList.add(`pk-scroll-lock`),document.documentElement.style.setProperty(`--pk-scroll-lock-size`,`0px`),w=function(){let e=document.body,t=e.style.overflow;e.style.setProperty(`overflow`,`hidden`,`important`);let n=e=>{E(e)||e.preventDefault()},r=e=>{E(e)||e.preventDefault()},i=e=>{T.has(e.key)&&(E(e)||function(e){if(!(e instanceof HTMLElement))return!1;if(e.isContentEditable)return!0;let t=e.tagName;return t===`INPUT`||t===`TEXTAREA`||t===`SELECT`}(e.target)||e.preventDefault())};return window.addEventListener(`wheel`,n,{passive:!1,capture:!0}),window.addEventListener(`touchmove`,r,{passive:!1,capture:!0}),window.addEventListener(`keydown`,i,{capture:!0}),()=>{window.removeEventListener(`wheel`,n,{capture:!0}),window.removeEventListener(`touchmove`,r,{capture:!0}),window.removeEventListener(`keydown`,i,{capture:!0}),e.style.removeProperty(`overflow`),t&&(e.style.overflow=t)}}()))}function O(e){S.has(e)&&C.add(e)}function k(e){S.delete(e),C.delete(e),S.size===0&&(w?.(),w=null,document.documentElement.classList.remove(`pk-scroll-lock`),document.documentElement.style.removeProperty(`--pk-scroll-lock-size`),document.documentElement.style.removeProperty(`--pk-scroll-lock-gutter`))}function A(e,t,n=`vertical`,r=`smooth`){let i={top:Math.round(e.getBoundingClientRect().top-t.getBoundingClientRect().top),left:Math.round(e.getBoundingClientRect().left-t.getBoundingClientRect().left)},c=i.top+t.scrollTop,d=i.left+t.scrollLeft,f=t.scrollLeft,l=t.scrollLeft+t.offsetWidth,o=t.scrollTop,p=t.scrollTop+t.offsetHeight;(n===`horizontal`||n===`both`)&&(d<f?t.scrollTo({left:d,behavior:r}):d+e.clientWidth>l&&t.scrollTo({left:d-t.offsetWidth+e.clientWidth,behavior:r})),(n===`vertical`||n===`both`)&&(c<o?t.scrollTo({top:c,behavior:r}):c+e.clientHeight>p&&t.scrollTo({top:c-t.offsetHeight+e.clientHeight,behavior:r}))}function j(e,t,n=500){return new Promise(r=>{let i=new AbortController,{signal:c}=i;if(e.classList.contains(t)){r();return}e.classList.add(t);let d=!1,f=()=>{d||(d=!0,e.classList.remove(t),window.clearTimeout(l),r(),i.abort())};e.addEventListener(`animationend`,f,{once:!0,signal:c}),e.addEventListener(`animationcancel`,f,{once:!0,signal:c});let l=window.setTimeout(f,n);requestAnimationFrame(()=>{!d&&e.getAnimations().length===0&&f()})})}var M=`.modal-shade, .modal`,N=e=>{let t=getComputedStyle(e);return t.display!==`none`&&t.visibility!==`hidden`&&Number.parseFloat(t.opacity||`1`)>0},P=e=>Array.from(e.querySelectorAll(M)).filter(e=>e instanceof HTMLElement&&!e.closest(`pk-dialog`)&&N(e));function F(e,t={}){let n=t.getDocument?.()??document,r=t.root??n.body,i=new Set(t.ignoreExisting?P(n):[]),c=()=>P(n).some(e=>!i.has(e)),d=c(),f=()=>{let t=c();t!==d&&(d=t,e(t))},l=new MutationObserver(()=>{f()});l.observe(r,{childList:!0,subtree:!0,attributes:!0,attributeFilter:[`class`,`style`,`hidden`]});let o=window.setInterval(f,250);return{disconnect:()=>{l.disconnect(),window.clearInterval(o)}}}var I=()=>{let e=document.activeElement;for(;e?.shadowRoot?.activeElement;)e=e.shadowRoot.activeElement;return e instanceof HTMLElement?e:null},L=e=>e.isContentEditable?`${e.querySelectorAll(`*`).length}:${e.textContent}`:String(e.value??``),R=e=>{if(e instanceof HTMLInputElement||e instanceof HTMLTextAreaElement){let{selectionStart:t,selectionEnd:n,selectionDirection:r}=e;return t===null?null:()=>e.setSelectionRange(t,n,r??void 0)}let t=document.getSelection();if(!e.isContentEditable||!t?.anchorNode||!t.focusNode)return null;let{anchorNode:n,anchorOffset:r,focusNode:i,focusOffset:c}=t;return()=>{e.contains(n)&&e.contains(i)&&document.getSelection()?.setBaseAndExtent(n,r,i,c)}},z=e=>{let t=L(e),n=R(e),r=()=>L(e)===t;return{control:e,isCurrent:r,restore:()=>!e.isConnected||e===document.body||(e.focus({preventScroll:!0}),I()!==e)?!1:(r()&&n?.(),!0)}},B=p`
    @layer pk-component {
        :host {
            /* Not display:contents — that flattens the trigger slot into flex parents
               (e.g. playground cards) and stretches pk-button full width, same class of
               bug as the dropdown host. Dialog host is display none/block, not contents. */
            display: inline-block;
            width: fit-content;
            max-width: 100%;
            align-self: flex-start;
            flex: none;
            vertical-align: middle;
        }

        /*
         * Controlled dialogs (no slot="trigger") — panel is top-layer / fixed while
         * yielding. An inline-block host still sizes to the open <dialog> box in some
         * engines and expands parents (Formie nested field cards grow a blank gap).
         *
         * Zero box ≠ gone from the tree: Tailwind space-y-* uses :not(:last-child) on
         * DOM siblings, so an in-tree host still steals last-child and margins the
         * previous sibling. Prefer flex/grid gap-* (skips out-of-flow children), or
         * mount overlays outside the spaced stack. True light-DOM portal would also fix it.
         */
        :host(:not([data-has-trigger])) {
            position: absolute;
            width: 0;
            height: 0;
            max-width: none;
            margin: 0;
            padding: 0;
            overflow: visible;
            vertical-align: unset;
        }

        .dialog {
            display: flex;
            flex-direction: column;
            width: min(100%, var(--pk-dialog-width, var(--pk-dialog-max-width, 32rem)));
            min-width: var(--pk-dialog-min-width, 0);
            /* Keep UA :modal inset (0) — that + margin:auto centers the panel. Do not
             * unset inset; it breaks centering (field edit landed top-left). */
            height: var(--pk-dialog-height, fit-content);
            min-height: var(--pk-dialog-min-height, 0);
            max-height: var(--pk-dialog-max-height, calc(100vh - 2rem));
            margin: auto;
            padding: 0;
            /* v1 DialogContent: no CSS border — edge is the 1px ring inside --pk-shadow-modal. */
            border: 0;
            border-radius: var(--pk-radius-lg);
            background: var(--pk-color-white);
            box-shadow: var(--pk-shadow-modal);
            color: var(--pk-color-gray-900);
            overflow: hidden;
            opacity: 1;
            transform: scale(1);
        }

        .dialog:focus,
        .dialog:focus-visible {
            outline: none;
        }

        .dialog:not([open]) {
            display: none;
        }

        .dialog--wide {
            --pk-dialog-max-width: 42rem;
        }

        /* motion only via animateWithClass — never auto-animate on [open] alone. */
        .dialog.show {
            animation: pk-dialog-in 0.15s ease;
        }

        .dialog.hide {
            animation: pk-dialog-out 0.15s ease forwards;
        }

        .dialog.pulse {
            animation: pk-dialog-pulse 0.25s ease;
        }

        @keyframes pk-dialog-in {
            from {
                opacity: 0;
                transform: scale(0.95);
            }

            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes pk-dialog-out {
            from {
                opacity: 1;
                transform: scale(1);
            }

            to {
                opacity: 0;
                transform: scale(0.95);
            }
        }

        @keyframes pk-dialog-pulse {
            0%, 100% {
                transform: scale(1);
            }

            50% {
                transform: scale(0.98);
            }
        }

        .dialog.show::backdrop {
            animation: pk-dialog-backdrop-in 0.15s ease;
        }

        .dialog.hide::backdrop {
            animation: pk-dialog-backdrop-in 0.15s ease reverse;
        }

        .dialog::backdrop {
            background: hsl(from var(--pk-color-gray-900) h s l / 0.2);
            opacity: 1;
        }

        @keyframes pk-dialog-backdrop-in {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        .header {
            position: relative;
            display: flex;
            flex-shrink: 0;
            flex-direction: column;
            gap: 0.2rem;
            padding: 1rem;
            border-bottom: 1px solid var(--pk-color-gray-150);
            border-radius: var(--pk-radius-lg) var(--pk-radius-lg) 0 0;
            background: #f3f7fb;
            text-align: left;
        }

        .title {
            margin: 0;
            padding-inline-end: 2rem;
            font-size: 0.9375rem;
            font-weight: 600;
            line-height: 1.2;
            color: var(--pk-color-gray-900);
        }

        .description {
            margin: 0;
            padding-inline-end: 2rem;
            font-size: 0.75rem;
            font-weight: 400;
            line-height: 1.4;
            color: var(--pk-color-gray-500);
        }

        .close {
            --pk-dialog-close-focus-padding: 0.25rem;
            position: absolute;
            top: calc(1rem - var(--pk-dialog-close-focus-padding));
            right: calc(1rem - var(--pk-dialog-close-focus-padding));
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: calc(1.125rem + 2 * var(--pk-dialog-close-focus-padding));
            height: calc(1.125rem + 2 * var(--pk-dialog-close-focus-padding));
            margin: 0;
            padding: var(--pk-dialog-close-focus-padding);
            border: 0;
            border-radius: var(--pk-radius-sm);
            background: transparent;
            color: var(--pk-color-gray-600);
            cursor: pointer;
            line-height: 0;
            opacity: 0.7;
            transition: opacity 0.12s ease;
            box-sizing: border-box;
        }

        .close-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 0;
        }

        .close-icon svg {
            display: block;
            width: 1.125rem;
            height: 1.125rem;
        }

        .close:hover {
            opacity: 1;
            background: transparent;
        }

        .close:focus-visible {
            opacity: 1;
            box-shadow: 0 0 0 2px var(--pk-color-gray-600);
        }

        .body {
            flex: 1 1 auto;
            min-height: 0;
            overflow: auto;
            padding: 0;
            /* v1 DialogContent inherited CP text defaults (14px / gray-700) — do not
             * downshift body copy to sm/gray-600 or slotted content reads smaller than v1. */
            font-size: var(--pk-font-size-base);
            line-height: 1.5;
            color: var(--pk-color-gray-700);
        }

        .body--padded {
            padding: 1rem;
        }

        .footer {
            display: flex;
            flex-shrink: 0;
            flex-direction: row;
            justify-content: flex-end;
            gap: 0.5rem;
            padding: 0.625rem 1rem;
            border-top: 1px solid var(--pk-color-gray-150);
            border-radius: 0 0 var(--pk-radius-lg) var(--pk-radius-lg);
            background: #e4edf6;
        }
    }
`,V,H=e(r.xmark),U=(e,t)=>{let n=t;for(;n;){if(n===e)return!0;n=n.parentNode??(n instanceof ShadowRoot?n.host:null)}return!1},W=e=>e instanceof HTMLElement&&e.localName===`pk-dropdown-menu`,G=e=>{let t=e;for(;t;){if(W(t))return t;t=t.parentNode??(t instanceof ShadowRoot?t.host:null)}let n=_();return W(n)?n:null},K=()=>{let e=I(),t=G(e)?.getTrigger();return t&&!(e&&U(t,e))?t:e},q=class extends n{static{V=this}constructor(...e){super(...e),this.open=!1,this.label=``,this.description=``,this.disablePointerDismissal=!1,this.withoutHeader=!1,this.withoutBodyPadding=!1,this.disableScrollLock=!1,this.size=`default`,this.triggerElement=null,this.previouslyFocused=[],this.yieldingToHostModal=!1,this.yieldedFocus=null,this.hostModalObserver=null,this.yieldBox=null,this.pressBelowOverlay=null,this.handleWindowPointerDown=e=>{this.pressBelowOverlay=g(this)?null:e},this.handleDocumentKeyDown=e=>{this.yieldingToHostModal||e.isComposing||e.keyCode===229||e.key===`Escape`&&this.open&&g(this)&&!this.isInOpenMenu(e)&&(e.preventDefault(),e.stopPropagation(),this.requestClose(`escape`))},this.onHostModalPresenceChange=e=>{e?this.yieldToHostModal():this.restoreFromHostModal()},this.showing=!1,this.isClosing=!1,this.transitionId=0,this.handleDialogCancel=e=>{e.preventDefault(),!this.dialogElement.classList.contains(`hide`)&&g(this)&&this.requestClose(`escape`)},this.handleDialogClick=e=>{e.composedPath().some(e=>e instanceof Element&&e.matches(`[data-dialog="close"], [data-dialog-close]`))&&(e.stopPropagation(),this.requestClose(`close-button`))},this.handleDialogPointerDown=async e=>{e.target===this.dialogElement&&e!==this.pressBelowOverlay&&g(this)&&(this.disablePointerDismissal?await j(this.dialogElement,`pulse`):this.requestClose(`pointer-dismiss`))},this.onTriggerClick=e=>{e.preventDefault(),this.open=!0},this.onFooterSlotChange=()=>{this.requestUpdate()}}static{this.styles=B}hasCustomHeaderSlot(){return this.querySelector(`:scope > [slot="header"]`)!==null}isInOpenMenu(e){let t=e.composedPath();return t.slice(0,Math.max(t.indexOf(this),0)).some(e=>W(e)&&e.open)}applyYieldPosition(e){let t=this.dialogElement;t.style.position=`fixed`,t.style.top=`${e.top}px`,t.style.left=`${e.left}px`,t.style.width=`${e.width}px`,t.style.height=`${e.height}px`,t.style.margin=`0`,t.style.maxHeight=`none`,t.style.zIndex=`99`,t.toggleAttribute(`data-yielding`,!0)}clearYieldPosition(){let e=this.dialogElement;e&&(e.style.position=``,e.style.top=``,e.style.left=``,e.style.width=``,e.style.height=``,e.style.margin=``,e.style.maxHeight=``,e.style.zIndex=``,e.removeAttribute(`data-yielding`),this.yieldBox=null)}yieldToHostModal(){if(this.yieldingToHostModal||!this.open||!this.dialogElement?.open)return;let e=this.dialogElement.getBoundingClientRect();this.yieldBox={top:e.top,left:e.left,width:e.width,height:e.height},this.yieldingToHostModal=!0;let t=I(),n=t&&z(t);try{this.dialogElement.close(),this.dialogElement.show(),this.applyYieldPosition(this.yieldBox),O(this),this.keepFocus(n),this.rememberYieldedFocus(n)}catch{this.yieldingToHostModal=!1,this.clearYieldPosition()}}keepFocus(...e){e.some(e=>e?.restore())||this.dialogElement.focus({preventScroll:!0})}rememberYieldedFocus(e){this.yieldedFocus=e&&U(this,e.control)?e:null,this.yieldedFocus?.control.addEventListener(`blur`,()=>{e&&this.yieldedFocus===e&&(this.yieldedFocus=z(e.control))},{once:!0})}returningFocus(){let e=I(),t=this.yieldedFocus;return!e||e===this.dialogElement||!U(this,e)||t?.control===e&&t.isCurrent()?t:z(e)}restoreFromHostModal(){if(!this.yieldingToHostModal||(this.yieldingToHostModal=!1,this.clearYieldPosition(),!this.open||!this.dialogElement))return;this.disableScrollLock||D(this);let e=function(e){let t=u.lastIndexOf(e);return t===-1?[]:u.slice(t+1)}(this).filter(e=>e instanceof V),t=e.length?I():null,n=this.returningFocus(),r=this.yieldedFocus;this.yieldedFocus=null,e.filter(e=>e.yieldingToHostModal).forEach(e=>{e.yieldedFocus=e.returningFocus()});try{this.dialogElement.open&&this.dialogElement.close(),this.dialogElement.showModal()}catch{}e.forEach(e=>e.reenterTopLayer()),t?.isConnected&&e.some(e=>U(e,t))?t.focus({preventScroll:!0}):this.keepFocus(n,r)}reenterTopLayer(){if(this.open&&!this.isClosing&&!this.yieldingToHostModal&&this.dialogElement?.matches(`:modal`))try{this.dialogElement.close(),this.dialogElement.showModal()}catch{}}firstUpdated(){this.open&&this.show()}disconnectedCallback(){this.transitionId++,this.showing=!1,this.isClosing=!1,this.disableScrollLock||k(this),this.removeOpenListeners(),super.disconnectedCallback()}updated(e){super.updated(e),e.has(`open`)&&this.hasUpdated&&this.handleOpenChange()}handleOpenChange(){this.open&&(!this.dialogElement.open||this.isClosing)?this.show():!this.open&&this.dialogElement.open&&!this.isClosing&&this.requestClose(`api`)}async show(e=`api`){if(this.showing||this.dialogElement?.open&&!this.isClosing)return;let t=++this.transitionId;this.isClosing=!1,this.showing=!0,this.dialogElement.classList.remove(`hide`);try{let e=new v;if(!this.dispatchEvent(e)){this.open=!1;return}if(this.dialogElement.open||(this.previouslyFocused=[K(),document.activeElement]),this.addOpenListeners(),this.open=!0,this.dialogElement.open||this.dialogElement.showModal(),this.disableScrollLock||D(this),requestAnimationFrame(()=>{if(t!==this.transitionId||!this.isConnected)return;let e=this.querySelector(`[autofocus]`);e?(e.shadowRoot?.querySelector(`input, textarea, select, button`)??e).focus({preventScroll:!0}):this.dialogElement.focus({preventScroll:!0})}),await j(this.dialogElement,`show`),t!==this.transitionId||!this.isConnected)return;this.dispatchEvent(new CustomEvent(`pk-open-change`,{detail:{open:!0},bubbles:!0,composed:!0})),this.dispatchEvent(new y)}finally{t===this.transitionId&&(this.showing=!1)}}async hide(e=`unknown`){await this.requestClose(e)}closeDialog(){this.requestClose(`close-button`)}async requestClose(e=`unknown`){if(this.isClosing||!this.dialogElement?.open)return;let t=new b(typeof e==`string`?e:`close-button`);if(!this.dispatchEvent(t)){this.open=!0,await j(this.dialogElement,`pulse`);return}let n=++this.transitionId;if(this.isClosing=!0,this.showing=!1,this.open=!1,this.dialogElement.classList.remove(`show`),this.removeOpenListeners(),await j(this.dialogElement,`hide`),n!==this.transitionId||!this.isConnected)return;this.isClosing=!1,this.dialogElement.close(),this.disableScrollLock||k(this);let r=this.previouslyFocused;this.previouslyFocused=[],window.setTimeout(()=>{n===this.transitionId&&!this.open&&r.some(e=>(e?.focus({preventScroll:!0}),e?.matches(`:focus-within`)))},0),this.dispatchEvent(new x),this.dispatchEvent(new CustomEvent(`pk-open-change`,{detail:{open:!1},bubbles:!0,composed:!0}))}forceOverlayReset(){if(this.transitionId++,this.showing=!1,this.isClosing=!1,this.open=!1,this.yieldingToHostModal=!1,this.clearYieldPosition(),this.removeOpenListeners(),this.dialogElement?.open)try{this.dialogElement.close()}catch{}this.dialogElement?.classList.remove(`hide`,`show`,`pulse`),this.disableScrollLock||k(this)}addOpenListeners(){document.addEventListener(`keydown`,this.handleDocumentKeyDown),window.addEventListener(`pointerdown`,this.handleWindowPointerDown,!0),m(this),this.hostModalObserver?.disconnect(),this.hostModalObserver=F(this.onHostModalPresenceChange,{ignoreExisting:!0})}removeOpenListeners(){document.removeEventListener(`keydown`,this.handleDocumentKeyDown),window.removeEventListener(`pointerdown`,this.handleWindowPointerDown,!0),this.pressBelowOverlay=null,h(this),this.hostModalObserver?.disconnect(),this.hostModalObserver=null,this.yieldingToHostModal=!1,this.yieldedFocus=null,this.clearYieldPosition()}syncHasTriggerAttribute(){this.toggleAttribute(`data-has-trigger`,!!this.triggerElement)}onTriggerSlotChange(e){let[t]=e.target.assignedElements({flatten:!0});this.triggerElement&&this.triggerElement.removeEventListener(`click`,this.onTriggerClick),this.triggerElement=t??null,this.syncHasTriggerAttribute(),this.triggerElement&&this.triggerElement.addEventListener(`click`,this.onTriggerClick)}render(){let e=!this.hasCustomHeaderSlot()&&!this.withoutHeader&&!!this.label,t=e&&!this.withoutBodyPadding,n=this.querySelector(`:scope > [slot="footer"]`)!==null;return f`
            <slot name="trigger" @slotchange=${this.onTriggerSlotChange}></slot>
            <dialog
                part="panel"
                aria-label=${this.label||d}
                class=${o({dialog:!0,open:this.open,"dialog--wide":this.size===`wide`})}
                tabindex="-1"
                @cancel=${this.handleDialogCancel}
                @click=${this.handleDialogClick}
                @pointerdown=${this.handleDialogPointerDown}
            >
                <slot name="header">
                    ${e?f`
                            <header part="header" class="header">
                                <h2 part="title" class="title">
                                    <slot name="label">${this.label}</slot>
                                </h2>
                                ${this.description?f`
                                        <p part="description" class="description">
                                            <slot name="description">${this.description}</slot>
                                        </p>
                                    `:f`<slot name="description" hidden></slot>`}
                                <button type="button" class="close" data-dialog="close" aria-label="Close">
                                    <span class="close-icon" aria-hidden="true">${a(H)}</span>
                                </button>
                            </header>
                        `:d}
                </slot>
                <div
                    part="body"
                    class=${o({body:!0,"body--padded":t})}
                >
                    <slot></slot>
                </div>
                ${n?f`
                        <footer part="footer" class="footer">
                            <slot name="footer" @slotchange=${this.onFooterSlotChange}></slot>
                        </footer>
                    `:f`<slot name="footer" @slotchange=${this.onFooterSlotChange} hidden></slot>`}
            </dialog>
        `}};i([l({type:Boolean,reflect:!0})],q.prototype,`open`,void 0),i([l()],q.prototype,`label`,void 0),i([l()],q.prototype,`description`,void 0),i([l({attribute:`disable-pointer-dismissal`,type:Boolean,reflect:!0})],q.prototype,`disablePointerDismissal`,void 0),i([l({attribute:`without-header`,type:Boolean,reflect:!0})],q.prototype,`withoutHeader`,void 0),i([l({attribute:`without-body-padding`,type:Boolean,reflect:!0})],q.prototype,`withoutBodyPadding`,void 0),i([l({attribute:`disable-scroll-lock`,type:Boolean,reflect:!0})],q.prototype,`disableScrollLock`,void 0),i([l({reflect:!0})],q.prototype,`size`,void 0),i([s(`dialog`)],q.prototype,`dialogElement`,void 0),i([c()],q.prototype,`triggerElement`,void 0),q=V=i([t(`pk-dialog`)],q);export{y as a,g as c,x as i,m as l,j as n,b as o,A as r,v as s,q as t,h as u};
//# sourceMappingURL=pk-dialog-C2He2JSl-RV140PD5.js.map