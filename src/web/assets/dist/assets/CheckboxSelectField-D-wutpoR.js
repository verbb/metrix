import{r as e}from"./rolldown-runtime-BLXQ4ufn.js";import{a as t,o}from"./preload-helper-Z1oHcWjJ.js";import{p}from"./dndkit-BH5h_RDF.js";import{n}from"./react-vendor-6tMHNnxS.js";import{c,o as i,s,t as a}from"./has-slot-DJv86HKx-BpPSAP5a.js";import{t as m}from"./pk-form-associated-element-CpWexmkG-xr5NGrAE.js";import{t as u}from"./required-validator-I58oJGZ3-BViBIKMx.js";import{c as r,d,f,l,o as h,p as g,s as _}from"./lit-Ct6x4Vu0.js";import{t as v}from"./Field-CGPyfog7.js";import{l as y}from"./MetrixConfig-BruKcz4q.js";var b=e(p(),1),x=n(),S=[g`
    @layer pk-component {
        .control {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            position: relative;
            box-sizing: border-box;
            width: var(--pk-checkbox-size);
            height: var(--pk-checkbox-size);
            border: 1px solid var(--pk-checkbox-border-color, #c0cbd9);
            border-radius: var(--pk-radius-sm);
            background: var(--pk-color-white);
            cursor: pointer;
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }

        :host([disabled]) .control {
            cursor: not-allowed;
        }

        .input:focus-visible + .control {
            /* The transparent outline remains visible in forced-colors mode. */
            outline: 2px solid transparent;
            outline-offset: 1px;
            border-color: var(--pk-color-sky-600);
            box-shadow: 0 0 0 1px var(--pk-color-sky-600), 0 0 4px 0 hsl(from var(--pk-color-sky-600) h s l / 0.7);
        }

        :host([invalid]) .control,
        .input[aria-invalid='true'] + .control {
            border-color: var(--pk-color-rose-600);
        }

        :host([invalid]) .input:focus-visible + .control,
        .input[aria-invalid='true']:focus-visible + .control {
            border-color: var(--pk-color-rose-600);
            box-shadow: 0 0 0 1px var(--pk-color-rose-600), 0 0 4px 0 hsl(from var(--pk-color-rose-600) h s l / 0.7);
        }

        .indicator {
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--pk-color-gray-900);
        }

        .icon-check,
        .icon-indeterminate {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
        }

        .icon-check svg {
            width: 14px;
            height: 14px;
            transform: translateY(1px) scale(1.2);
        }

        .icon-indeterminate svg {
            width: 12px;
            height: 12px;
        }

        :host([checked]) .icon-check,
        .input:checked + .control .icon-check {
            opacity: 1;
        }

        :host([indeterminate]) .icon-check,
        .input:indeterminate + .control .icon-check {
            opacity: 0;
        }

        :host([indeterminate]) .icon-indeterminate,
        .input:indeterminate + .control .icon-indeterminate {
            opacity: 1;
        }
    }
`,g`
    @layer pk-component {
        :host {
            display: inline-flex;
            vertical-align: middle;
            /* Hit target is the content-sized .root label (Craft checkbox-select), not the host. */
            cursor: default;
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
        }

        :host([disabled]) {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .root {
            display: inline-flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: flex-start;
            gap: var(--pk-control-label-gap);
            /* Content-sized like Craft's <label> beside the checkbox — not full-row. */
            width: fit-content;
            max-width: 100%;
            margin: 0;
            min-height: 0;
            cursor: pointer;
            user-select: none;
            position: relative;
        }

        :host([disabled]) .root {
            cursor: not-allowed;
        }

        .root--with-hint {
            align-items: flex-start;
        }

        .input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
            opacity: 0;
            appearance: none;
        }

        .text {
            display: flex;
            flex-direction: column;
            gap: 0.125rem;
            min-width: 0;
        }

        .label {
            line-height: max(1rem, var(--pk-checkbox-size));
            /* Match form-control / Craft body labels (gray-700), not gray-900. */
            color: var(--pk-color-gray-700);
            cursor: pointer;
        }

        :host([disabled]) .label {
            cursor: not-allowed;
        }

        :host(.all-option) .label {
            font-weight: 700;
        }

        .hint {
            margin: 0;
            color: var(--pk-color-gray-500);
            font-size: var(--pk-font-size-sm);
            line-height: var(--pk-line-height);
        }

        .hint:empty {
            display: none;
        }
    }
`],C=class extends m{constructor(...e){super(...e),this.assumeInteractionOn=[`change`],this.hasSlotController=new a(this,`hint`),this.checked=!1,this.indeterminate=!1,this.disabled=!1,this.invalid=!1,this.checkboxValue=`on`,this.defaultChecked=!1,this.ariaLabel=null,this.hint=``,this.withHint=!1,this.hasDefaultSlotContent=!1}static{this.shadowRootOptions={mode:`open`,delegatesFocus:!0}}static{this.styles=S}static get validators(){return[...super.validators,u({validationProperty:`checked`})]}get validationTarget(){return this.input}syncFormValue(){this.setFormValue(this.checked?this.checkboxValue:null,this.checked?`on`:`off`)}resetToDefaultValue(){this.checked=this.defaultChecked,this.indeterminate=!1}restoreFormState(e){this.checked=e===`on`||e===this.checkboxValue}updated(e){this.input&&(e.has(`checkboxValue`)&&this.syncFormValue(),e.has(`indeterminate`)||e.has(`checked`))&&(this.input.indeterminate=this.indeterminate,this.input.checked=this.checked),super.updated(e)}defaultSlotChanged(e){let t=e.target;this.hasDefaultSlotContent=t.assignedNodes({flatten:!0}).some(e=>e.nodeType===Node.TEXT_NODE?e.textContent?.trim():e.nodeType===Node.ELEMENT_NODE)}handleChange(e){let t=e.target;this.checked=t.checked,this.indeterminate=!1,this.dispatchEvent(new CustomEvent(`pk-change`,{detail:{checked:this.checked},bubbles:!0,composed:!0})),this.dispatchEvent(new Event(`input`,{bubbles:!0,composed:!0})),this.dispatchEvent(new Event(`change`,{bubbles:!0,composed:!0}))}render(){let e=this.hasDefaultSlotContent,t=!!this.hint||this.hasSlotController.test(`hint`,this.withHint);return f`
            <label
                part="base"
                class=${h({root:!0,"root--with-hint":t})}
            >
                <input
                    part="input"
                    class="input"
                    type="checkbox"
                    .checked=${this.checked}
                    ?disabled=${this.disabled}
                    ?required=${this.required}
                    name=${this.name??d}
                    value=${this.checkboxValue}
                    aria-labelledby=${e?`label`:d}
                    aria-describedby=${t?`hint`:d}
                    aria-label=${e?d:this.ariaLabel??d}
                    aria-invalid=${this.invalid?`true`:d}
                    @change=${this.handleChange}
                />
                <span part="control" class="control">
                    <span part="checked-icon" class="icon-check">${f`
        <svg xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" viewBox="0 0 640 640">
            <path
                fill="currentColor"
                d="M557.5 192L534.9 214.6L278.9 470.6C266.4 483.1 246.1 483.1 233.6 470.6L105.6 342.6L83 320L128.3 274.7C129.6 276 172.3 318.7 256.3 402.7L489.7 169.3L512.3 146.7L557.6 192z"
            />
        </svg>
    `}</span>
                    <span part="indeterminate-icon" class="icon-indeterminate">${f`
        <svg xmlns="http://www.w3.org/2000/svg" role="img" aria-hidden="true" viewBox="0 0 640 640">
            <path fill="currentColor" d="M96 352V288H544V352H96z" />
        </svg>
    `}</span>
                </span>
                ${e||t?f`
                        <span class="text">
                            ${e?f`
                                    <span part="label" class="label" id="label">
                                        <slot @slotchange=${this.defaultSlotChanged}></slot>
                                    </span>
                                `:f`<slot @slotchange=${this.defaultSlotChanged} hidden></slot>`}
                            ${t?f`
                                    <span part="hint" class="hint" id="hint">
                                        <slot name="hint">${this.hint}</slot>
                                    </span>
                                `:d}
                        </span>
                    `:f`<slot @slotchange=${this.defaultSlotChanged} hidden></slot>`}
            </label>
        `}};s([l({type:Boolean,reflect:!0})],C.prototype,`checked`,void 0),s([l({type:Boolean,reflect:!0})],C.prototype,`indeterminate`,void 0),s([l({type:Boolean,reflect:!0})],C.prototype,`disabled`,void 0),s([l({type:Boolean,reflect:!0})],C.prototype,`invalid`,void 0),s([l()],C.prototype,`checkboxValue`,void 0),s([l({attribute:`default-checked`,type:Boolean})],C.prototype,`defaultChecked`,void 0),s([l({attribute:`aria-label`})],C.prototype,`ariaLabel`,void 0),s([l()],C.prototype,`hint`,void 0),s([l({type:Boolean,attribute:`with-hint`})],C.prototype,`withHint`,void 0),s([_(`.input`)],C.prototype,`input`,void 0),s([r()],C.prototype,`hasDefaultSlotContent`,void 0),C=s([c(`pk-checkbox`)],C);var w=g`
    @layer pk-component {
        :host {
            display: block;
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-sm);
            line-height: var(--pk-line-height);
        }

        :host([disabled]) {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .options {
            display: flex;
            flex-direction: column;
            gap: var(--pk-checkbox-select-gap, 0);
        }

        .options--horizontal {
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            gap: var(--pk-checkbox-select-gap, 0);
        }

        ::slotted(pk-checkbox),
        pk-checkbox {
            display: block;
        }

        .options--horizontal pk-checkbox.all-option {
            width: 100%;
        }
    }
`,T={fromAttribute(e){if(!e)return[];try{let t=JSON.parse(e);return Array.isArray(t)?t.filter(e=>!!(e&&typeof e==`object`&&`value`in e)).map(e=>({label:String(e.label??e.value),value:String(e.value)})):[]}catch{return[]}},toAttribute(e){return JSON.stringify(e??[])}},E={fromAttribute(e){if(e==null||e===``)return[];if(e===`*`)return`*`;try{let t=JSON.parse(e);return t===`*`?`*`:Array.isArray(t)?t.map(String):[]}catch{return[]}},toAttribute(e){return e===`*`?`*`:JSON.stringify(e??[])}},D=class extends i{constructor(...e){super(...e),this.options=[],this.value=[],this.showAllOption=!1,this.allLabel=`All`,this.disabled=!1,this.orientation=`vertical`,this.ariaLabel=null,this.optionElements=[],this.allOptionElement=null,this.handleAllChange=e=>{e.stopPropagation(),this.value=e.detail.checked?`*`:[],this.dispatchValueChange()},this.handleItemChange=(e,t)=>{if(t.stopPropagation(),this.isAllSelected)return;let o=t.detail.checked,p=this.selectedValues;this.value=o?[...p,e]:p.filter(t=>t!==e),this.dispatchValueChange()}}static{this.styles=w}connectedCallback(){this.hasAttribute(`role`)||this.setAttribute(`role`,`group`),super.connectedCallback()}updated(e){e.has(`options`)||e.has(`showAllOption`)?this.rebuildOptionElements():(e.has(`value`)||e.has(`disabled`))&&this.updateOptionStates()}firstUpdated(){this.rebuildOptionElements()}focus(e){this.optionElements.find(e=>!e.disabled)?.focus(e)}get isAllSelected(){return this.value===`*`}get selectedValues(){return this.isAllSelected?this.options.map(e=>e.value):Array.isArray(this.value)?this.value:[]}dispatchValueChange(){let e=this.isAllSelected?`*`:[...this.selectedValues];this.dispatchEvent(new CustomEvent(`pk-change`,{detail:{value:e},bubbles:!0,composed:!0})),this.dispatchEvent(new Event(`change`,{bubbles:!0,composed:!0}))}rebuildOptionElements(){let e=this.shadowRoot?.querySelector(`.options`);if(e){for(let e of this.optionElements)e.remove();if(this.optionElements=[],this.allOptionElement=null,this.showAllOption){let t=document.createElement(`pk-checkbox`);t.classList.add(`all-option`),t.append(this.allLabel),t.addEventListener(`pk-change`,this.handleAllChange),e.append(t),this.allOptionElement=t,this.optionElements.push(t)}for(let t of this.options){let o=document.createElement(`pk-checkbox`);o.checkboxValue=t.value,o.append(t.label),o.addEventListener(`pk-change`,e=>{this.handleItemChange(t.value,e)}),e.append(o),this.optionElements.push(o)}this.updateOptionStates()}}updateOptionStates(){this.allOptionElement&&(this.allOptionElement.checked=this.isAllSelected,this.allOptionElement.disabled=this.disabled);for(let e of this.options){let t=this.optionElements.find(t=>t!==this.allOptionElement&&t.checkboxValue===e.value);t&&(t.checked=this.isAllSelected||this.selectedValues.includes(e.value),t.disabled=this.disabled||this.isAllSelected)}}render(){return f`
            <div
                part="base"
                class=${h({options:!0,"options--horizontal":this.orientation===`horizontal`})}
            ></div>
        `}};s([l({attribute:`options`,converter:T})],D.prototype,`options`,void 0),s([l({attribute:`value`,converter:E})],D.prototype,`value`,void 0),s([l({type:Boolean,attribute:`show-all-option`})],D.prototype,`showAllOption`,void 0),s([l({attribute:`all-label`})],D.prototype,`allLabel`,void 0),s([l({type:Boolean,reflect:!0})],D.prototype,`disabled`,void 0),s([l({reflect:!0})],D.prototype,`orientation`,void 0),s([l({attribute:`aria-label`})],D.prototype,`ariaLabel`,void 0),s([r()],D.prototype,`optionElements`,void 0),D=s([c(`pk-checkbox-select`)],D);var O=o({tagName:`pk-checkbox-select`,elementClass:D,react:b.default,events:{onPkChange:`pk-change`,onNativeChange:`change`}}),k=b.forwardRef(function({disabled:e,onChange:o,onPkChange:p,...n},c){let i=b.useCallback(e=>{if(p?.(e),!o)return;let t=e.detail;t&&`value`in t&&o(t.value)},[o,p]);return x.jsx(O,{ref:c,...n,...t([`disabled`],{disabled:e}),...o||p?{onPkChange:i}:{}})});k.displayName=`CheckboxSelect`;var A=({form:e,field:t})=>{let{value:o,setValue:p,errors:n}=y(e,t.name);return x.jsx(v,{name:t.name,label:t.label,instructions:t.instructions,warning:t.warning,required:t.required,errors:n,children:x.jsx(k,{options:t.options||[],value:o??[],onChange:p,showAllOption:t.showAllOption??!1,allLabel:t.allLabel,disabled:t.disabled})})};export{A as CheckboxSelectField};
//# sourceMappingURL=CheckboxSelectField-D-wutpoR.js.map