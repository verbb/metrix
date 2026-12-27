const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["./markdown-CD-93Boz.js","./rolldown-runtime-BLXQ4ufn.js"])))=>i.map(i=>d[i]);
import{r as e}from"./rolldown-runtime-BLXQ4ufn.js";import{a,i,n,o}from"./preload-helper-Z1oHcWjJ.js";import{p}from"./dndkit-BH5h_RDF.js";import{n as h}from"./react-vendor-6tMHNnxS.js";import{c,i as g,n as v,o as u,r,s,t}from"./has-slot-DJv86HKx-BpPSAP5a.js";import{a as m,d,f,i as _,l,o as y,p as b,s as x}from"./lit-Ct6x4Vu0.js";var S=e(p(),1),C=h(),w=b`
    @layer pk-component {
        .form-control {
            display: flex;
            flex-direction: column;
            gap: 0.375rem;
            width: 100%;
        }

        .form-control__header {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            min-width: 0;
        }

        .form-control__label {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            margin: 0;
            color: var(--pk-color-gray-700);
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            font-weight: 700;
            line-height: var(--pk-line-height);
        }

        .form-control__instructions,
        .form-control__hint {
            margin: 0;
            color: var(--pk-color-gray-500);
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
        }

        .form-control__instructions:empty,
        .form-control__hint:empty {
            display: none;
        }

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

        .form-control__input {
            display: flex;
            align-items: stretch;
            position: relative;
            width: 100%;
        }

        .form-control__start,
        .form-control__end {
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }

        .form-control__start {
            margin-inline-end: 6px;
        }

        .form-control__end {
            margin-inline-start: 6px;
        }

        .icon-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--pk-color-gray-500);
            cursor: pointer;
            line-height: 0;
        }

        .icon-button:focus-visible {
            outline: none;
            box-shadow: var(--pk-shadow-focus);
            border-radius: var(--pk-radius-sm);
        }

        .icon-button:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }
    }
`,T=b`
    @layer pk-component {
        .pk-inline-markdown a {
            color: var(--pk-color-blue-500);
            text-decoration: none;
        }

        .pk-inline-markdown a:hover {
            text-decoration: underline;
        }

        /* Craft p code — gray chip; tip/warning/error override bg/border on pk-field. */
        .pk-inline-markdown code {
            /* Craft --border-hairline ≈ gray-800 @ 10%. */
            border: 1px solid color-mix(in srgb, var(--pk-color-gray-800) 10%, transparent);
            border-radius: var(--pk-radius-sm);
            background: var(--pk-color-gray-100);
            padding-block: 0.0625em;
            padding-inline: 0.25em;
            font-family: var(--pk-font-family-mono, ui-monospace, monospace);
            /* v1 field help/errors used [&_code]:text-[0.85em] — tighter than --pk-font-size-mono (0.9em). */
            font-size: var(--pk-inline-markdown-code-font-size, 0.85em);
            line-height: var(--pk-line-height-mono, 1.5);
            /* Inherit tip/warning/error/instructions text color (Craft parity). */
            color: inherit;
        }
    }
`;function E({control:e,labelId:a,instructionsId:i,errorsId:n,warningId:o,tipId:p,controlId:h,hasLabel:c,hasInstructions:g,hasErrors:v,hasWarning:u,hasTip:r,hasRequired:s=!1,invalid:t=!1}){e.id||=h,c?e.setAttribute(`aria-labelledby`,a):e.removeAttribute(`aria-labelledby`);let m=[g?i:``,v?n:``,u?o:``,r?p:``].filter(Boolean);m.length>0?e.setAttribute(`aria-describedby`,m.join(` `)):e.removeAttribute(`aria-describedby`),s?e.setAttribute(`aria-required`,`true`):e.removeAttribute(`aria-required`);let d=!!(t||v);d?(e.setAttribute(`aria-invalid`,`true`),e.setAttribute(`aria-errormessage`,n)):(e.removeAttribute(`aria-invalid`),e.removeAttribute(`aria-errormessage`)),function(e,a){`invalid`in e?e.invalid=a:e.toggleAttribute(`invalid`,a)}(e,d)}var D,O,k=()=>O??=n(()=>import(`./markdown-CD-93Boz.js`).then(e=>()=>D=e.renderInlineMarkdown),__vite__mapDeps([0,1]),import.meta.url),A=e=>e?m(e):d;function j(e){return e?D?A(D(e)):_(k().then(a=>A(a(e))),e):d}var M=b`
    @layer pk-component {
        :host {
            display: block;
            width: 100%;
        }

        .form-control__control {
            display: block;
            position: relative;
            width: 100%;
        }

        .form-control__header--with-end {
            flex-direction: row;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .form-control__header-main {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            min-width: 0;
            flex: 1 1 auto;
        }

        .form-control__header-end {
            flex-shrink: 0;
        }

        .form-control__required {
            display: inline-flex;
            align-items: center;
            color: var(--pk-color-rose-600);
            line-height: 0;
        }

        .form-control__required svg {
            display: block;
            width: 10px;
            height: 10px;
        }

        .form-control__translatable {
            display: inline-flex;
            align-items: center;
            color: var(--pk-color-gray-550);
            line-height: 0;
        }

        .form-control__translatable svg {
            display: block;
            width: 1rem;
            height: 1rem;
            fill: currentColor;
        }

        .form-control__errors {
            margin: 0;
            padding-inline-start: 20px;
            color: var(--pk-color-error);
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
            list-style: square;
        }

        .form-control__errors:empty {
            display: none;
        }

        .form-control__warning {
            display: flex;
            align-items: flex-start;
            gap: 0.25rem;
            min-width: 0;
            margin: 0;
            color: var(--pk-color-warning);
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
        }

        .form-control__warning:empty {
            display: none;
        }

        .form-control__warning-icon {
            display: inline-flex;
            flex-shrink: 0;
            margin-top: 0.3em;
            width: 0.75rem;
            height: 0.75rem;
            line-height: 0;
        }

        .form-control__warning-text {
            min-width: 0;
            margin: 0;
        }

        .form-control__warning-icon svg {
            display: block;
            width: 100%;
            height: 100%;
        }

        /* Craft .warning code — amber chip matching warning text. */
        .form-control__warning .pk-inline-markdown code {
            background-color: var(--pk-color-amber-100);
            border-color: var(--pk-color-amber-300);
        }

        .form-control__tip {
            display: flex;
            align-items: flex-start;
            gap: 0.25rem;
            min-width: 0;
            margin: 0;
            color: var(--pk-color-sky-700);
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
        }

        .form-control__tip:empty {
            display: none;
        }

        .form-control__tip-icon {
            display: inline-flex;
            flex-shrink: 0;
            margin-top: 0.3em;
            width: 0.75rem;
            height: 0.75rem;
            line-height: 0;
        }

        .form-control__tip-text {
            min-width: 0;
            margin: 0;
        }

        .form-control__tip-icon svg {
            display: block;
            width: 100%;
            height: 100%;
        }

        .form-control__tip-text a {
            text-decoration: underline;
        }

        /* Craft .tip code — sky/notice chip matching tip text. */
        .form-control__tip .pk-inline-markdown code {
            background-color: var(--pk-color-sky-100);
            border-color: var(--pk-color-sky-300);
        }

        /* Craft --bg-error / --border-error pattern for field errors. */
        .form-control__errors.pk-inline-markdown code {
            background-color: var(--pk-color-red-100);
            border-color: var(--pk-color-red-300);
        }
    }
`,N=class extends u{constructor(...e){super(...e),this.hasSlotController=new t(this,`label`,`instructions`,`hint`,`header-end`,`warning`,`tip`,`errors`),this.baseId=i(`pk-field`),this.label=``,this.instructions=``,this.required=!1,this.translatable=!1,this.warning=``,this.tip=``,this.errors=[],this.for=``,this.onLabelClick=e=>{let a=e.target;a instanceof Element&&(a.closest(`button, a, input, select, textarea, [role="button"], [role="link"]`)||this.focusControl())},this.onControlSlotChange=()=>{this.syncControlAria(),this.requestUpdate()}}static{this.styles=[w,T,M]}connectedCallback(){super.connectedCallback();let e=this.getAttribute(`hint`);e&&!this.instructions&&(this.instructions=e)}updated(e){super.updated(e),(e.has(`label`)||e.has(`instructions`)||e.has(`errors`)||e.has(`warning`)||e.has(`tip`)||e.has(`required`)||e.has(`for`))&&this.syncControlAria()}get labelId(){return`${this.baseId}-label`}get instructionsId(){return`${this.baseId}-instructions`}get errorsId(){return`${this.baseId}-errors`}get warningId(){return`${this.baseId}-warning`}get tipId(){return`${this.baseId}-tip`}get controlId(){return this.for||`${this.baseId}-control`}hasLabel(){return!!this.label||this.hasSlotController.test(`label`)}hasInstructions(){return!!this.instructions||this.hasSlotController.test(`instructions`)||this.hasSlotController.test(`hint`)}hasHeaderEnd(){return this.hasSlotController.test(`header-end`)}hasErrors(){return this.errors.length>0||this.hasSlotController.test(`errors`)}hasWarning(){return!!this.warning||this.hasSlotController.test(`warning`)}hasTip(){return!!this.tip||this.hasSlotController.test(`tip`)}getControlElement(){let[e]=this.controlSlot?.assignedElements({flatten:!0})??[];return e instanceof HTMLElement?e:this.for?this.getRootNode().getElementById(this.for):null}focusControl(){let e=this.getControlElement();e&&typeof e.focus==`function`&&e.focus()}syncControlAria(){let e=this.getControlElement();e&&E({control:e,labelId:this.labelId,instructionsId:this.instructionsId,errorsId:this.errorsId,warningId:this.warningId,tipId:this.tipId,controlId:this.controlId,hasLabel:this.hasLabel(),hasInstructions:this.hasInstructions(),hasErrors:this.hasErrors(),hasWarning:this.hasWarning(),hasTip:this.hasTip(),hasRequired:this.required,invalid:this.hasErrors()})}render(){let e=this.hasLabel(),a=this.hasInstructions(),i=this.hasHeaderEnd(),n=this.hasErrors(),o=this.hasWarning(),p=this.hasTip(),h=this.for||(e?this.controlId:d);return f`
            <div part="form-control" class="form-control">
                ${e||a||i?f`
                        <div
                            part="header"
                            class=${y({"form-control__header":!0,"form-control__header--with-end":i})}
                        >
                            <div class="form-control__header-main">
                                ${e?f`
                                        <label
                                            part="label"
                                            class="form-control__label"
                                            id=${this.labelId}
                                            for=${h}
                                            data-error=${n?`true`:d}
                                            @click=${this.onLabelClick}
                                        >
                                            <slot name="label">${this.label}</slot>
                                            ${this.required?f`
                                                    <span class="sr-only">Required</span>
                                                    <span class="form-control__required" aria-hidden="true">
                                                        ${g(r.asterisk)}
                                                    </span>
                                                `:d}
                                            ${this.translatable?f`
                                                    <span class="form-control__translatable">
                                                        ${v()}
                                                        <span class="sr-only">Translatable</span>
                                                    </span>
                                                `:d}
                                        </label>
                                    `:d}

                                ${a?f`
                                        <p
                                            part="instructions"
                                            class="form-control__instructions pk-inline-markdown"
                                            id=${this.instructionsId}
                                        >
                                            <slot name="instructions">${j(this.instructions)}</slot>
                                            <slot name="hint"></slot>
                                        </p>
                                    `:d}
                            </div>

                            ${i?f`
                                    <div part="header-end" class="form-control__header-end">
                                        <slot name="header-end"></slot>
                                    </div>
                                `:f`<slot name="header-end" hidden></slot>`}
                        </div>
                    `:d}

                <div part="control" class="form-control__control">
                    <slot @slotchange=${this.onControlSlotChange}></slot>
                </div>

                ${n?f`
                        <ul part="errors" class="form-control__errors pk-inline-markdown" id=${this.errorsId}>
                            ${this.errors.map(e=>f`<li>${j(e)}</li>`)}
                            <slot name="errors"></slot>
                        </ul>
                    `:d}

                ${o?f`
                        <div part="warning" class="form-control__warning" id=${this.warningId}>
                            <span class="form-control__warning-icon" aria-hidden="true">
                                ${g(r.triangleExclamation)}
                            </span>
                            <p class="form-control__warning-text pk-inline-markdown">
                                <slot name="warning">${j(this.warning)}</slot>
                            </p>
                        </div>
                    `:d}

                ${p?f`
                        <div part="tip" class="form-control__tip" id=${this.tipId}>
                            <span class="form-control__tip-icon" aria-hidden="true">
                                ${g(r.lightbulb)}
                            </span>
                            <p class="form-control__tip-text pk-inline-markdown">
                                <span class="sr-only">Tip: </span>
                                <slot name="tip">${j(this.tip)}</slot>
                            </p>
                        </div>
                    `:d}
            </div>
        `}};s([l()],N.prototype,`label`,void 0),s([l()],N.prototype,`instructions`,void 0),s([l({type:Boolean,reflect:!0})],N.prototype,`required`,void 0),s([l({type:Boolean,reflect:!0})],N.prototype,`translatable`,void 0),s([l()],N.prototype,`warning`,void 0),s([l()],N.prototype,`tip`,void 0),s([l({attribute:!1})],N.prototype,`errors`,void 0),s([l({reflect:!0})],N.prototype,`for`,void 0),s([x(`slot:not([name])`)],N.prototype,`controlSlot`,void 0),N=s([c(`pk-field`)],N);var P=o({tagName:`pk-field`,elementClass:N,react:S.default}),F=S.forwardRef(function(e,i){let{required:n,translatable:o,headerEnd:p,children:h,...c}=e;return C.jsxs(P,{ref:i,...c,...a([`required`,`translatable`],{required:n,translatable:o}),children:[p?C.jsx(`div`,{slot:`header-end`,children:p}):null,h]})});F.displayName=`Field`;var I=({name:e,label:a,instructions:i,warning:n,tip:o,required:p,translatable:h,errors:c=[],headerEnd:g,className:v,style:u,children:r})=>C.jsxs(F,{className:v,label:a,instructions:i,warning:n,tip:o,required:p,translatable:h,errors:c,"data-name":e,style:u,children:[g?C.jsx(`div`,{slot:`header-end`,children:g}):null,r]});export{w as n,I as t};
//# sourceMappingURL=Field-CGPyfog7.js.map