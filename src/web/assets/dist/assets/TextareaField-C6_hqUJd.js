import{r as e}from"./rolldown-runtime-XKyaHtl9.js";import{a as t,i as n,r}from"./preload-helper-CoO00wau.js";import{p as i}from"./dndkit-BL2FCuuA.js";import{n as a}from"./react-vendor-By2L_FXW.js";import{c as o,s,t as c}from"./has-slot-DJv86HKx-C4KdpQ7u.js";import{n as l,t as u}from"./Field-BGYrRqC3.js";import{n as d,t as f}from"./pk-form-associated-element-Doh2K3pG-BllOyuJl.js";import{t as p}from"./mirror-validator-BkZlEv1Z-BuTMKpbu.js";import{t as m}from"./required-validator-I58oJGZ3-Do2Ml_-w.js";import{n as h,t as g}from"./field-labels-pY-gQDwQ-qJ92s-2-.js";import{c as _,d as v,f as y,l as b,n as x,p as S,s as C,t as w}from"./lit-D5q-LYdm.js";import{f as T}from"./MetrixConfig-DY8GTJLY.js";var E=e(i(),1),D=a(),O=S`
    @layer pk-component {
        :host {
            display: block;
            width: 100%;
            font-family: var(--pk-font-family);
            font-size: var(--pk-font-size-base);
            line-height: var(--pk-line-height);
        }

        .textarea {
            display: block;
            width: 100%;
            min-height: 5rem;
            margin: 0;
            padding: 7px 10px;
            border: var(--pk-input-border);
            border-radius: var(--pk-textarea-border-radius, var(--pk-radius-md));
            background: var(--pk-input-bg);
            background-clip: padding-box;
            /* Craft CP body / field value text. */
            color: var(--pk-color-gray-700);
            font: inherit;
            line-height: 1.4;
            resize: vertical;
            appearance: none;
            box-sizing: border-box;
            outline: none;
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }

        .textarea::placeholder {
            color: var(--pk-input-placeholder-color, var(--pk-color-gray-400));
        }

        /* Craft: focus is box-shadow only — do not also flip border-color (double ring). */
        :host(:not([invalid]):not(:state(user-invalid))) .textarea:focus,
        :host(:not([invalid]):not(:state(user-invalid))) .textarea:focus-visible,
        :host([data-state='focus-visible']:not([invalid]):not(:state(user-invalid))) .textarea {
            box-shadow: var(--pk-input-focus-shadow);
        }

        .textarea:disabled {
            cursor: not-allowed;
            opacity: 0.5;
            background: var(--pk-color-gray-50);
        }

        :host([invalid]) .textarea,
        :host(:state(user-invalid)) .textarea {
            border-color: var(--pk-color-rose-600);
        }

        :host([invalid]) .textarea:focus,
        :host([invalid]) .textarea:focus-visible,
        :host([invalid][data-state='focus-visible']) .textarea,
        :host(:state(user-invalid)) .textarea:focus,
        :host(:state(user-invalid)) .textarea:focus-visible {
            box-shadow: var(--pk-input-invalid-focus-shadow);
        }

        /* Editable-table cells (v1): flush into the row and fill cell height.
         * Chain height through form-control — percentage on .textarea alone
         * doesn't resolve when the wrapper sizes to content (rows / min-height). */
        :host([fit-cell]),
        :host([data-editable-table-input]) {
            display: block;
            height: 100%;
            min-height: 100%;
            box-sizing: border-box;
            overflow: hidden;
        }

        :host([fit-cell]) .form-control,
        :host([data-editable-table-input]) .form-control {
            display: flex;
            flex-direction: column;
            height: 100%;
            min-height: 100%;
        }

        :host([fit-cell]) .textarea,
        :host([data-editable-table-input]) .textarea {
            flex: 1 1 auto;
            border: none;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
            height: 100%;
            min-height: 0;
            max-height: 100%;
            /* Match text-cell inset (v1 py-1.5 / px-2). 0.5rem block padding +
             * line-height 1.4 overflows the 34px et cell and shows a scrollbar
             * even for empty / single-line notes. */
            padding: 0.375rem 0.5rem;
            line-height: 1.25;
            overflow-x: hidden;
            overflow-y: auto;
            resize: none;
        }

        :host([fit-cell]:not([invalid]):not(:state(user-invalid))) .textarea:focus,
        :host([fit-cell]:not([invalid]):not(:state(user-invalid))) .textarea:focus-visible,
        :host([fit-cell][data-state='focus-visible']:not([invalid]):not(:state(user-invalid))) .textarea,
        :host([data-editable-table-input]:not([invalid]):not(:state(user-invalid))) .textarea:focus,
        :host([data-editable-table-input]:not([invalid]):not(:state(user-invalid))) .textarea:focus-visible,
        :host([data-editable-table-input][data-state='focus-visible']:not([invalid]):not(:state(user-invalid))) .textarea {
            border: none;
            box-shadow: inset 0 0 0 1px var(--pk-color-gray-200);
        }

        :host([fit-cell][invalid]) .textarea,
        :host([fit-cell]:state(user-invalid)) .textarea,
        :host([fit-cell][invalid]) .textarea:focus,
        :host([fit-cell][invalid]) .textarea:focus-visible,
        :host([fit-cell]:state(user-invalid)) .textarea:focus,
        :host([fit-cell]:state(user-invalid)) .textarea:focus-visible,
        :host([data-editable-table-input][invalid]) .textarea,
        :host([data-editable-table-input]:state(user-invalid)) .textarea,
        :host([data-editable-table-input][invalid]) .textarea:focus,
        :host([data-editable-table-input][invalid]) .textarea:focus-visible,
        :host([data-editable-table-input]:state(user-invalid)) .textarea:focus,
        :host([data-editable-table-input]:state(user-invalid)) .textarea:focus-visible {
            border: none;
            box-shadow: inset 0 0 0 1px var(--pk-color-rose-600);
        }
    }
`,k=class extends f{constructor(...e){super(...e),this.assumeInteractionOn=[`blur`,`input`],this.hasSlotController=new c(this,`instructions`,`hint`,`label`),this.controlId=r(`pk-textarea`),this.placeholder=``,this._value=null,this.defaultValue=null,this.size=`default`,this.label=``,this.ariaLabel=null,this.instructions=``,this.readonly=!1,this.invalid=!1,this.fitCell=!1,this.withLabel=!1,this.withInstructions=!1}static{this.styles=[l,O]}static get validators(){return[...super.validators,p(),m()]}get value(){return this.valueHasChanged?this._value??``:this._value??this.defaultValue??``}set value(e){let t=e??``;this._value!==t&&(this.valueHasChanged=!0,this._value=t)}connectedCallback(){this.instructions=h(this,this.instructions),this.hasAttribute(`with-hint`)&&(this.withInstructions=!0),super.connectedCallback()}syncFormValue(){this.setValue(this.value||``)}resetToDefaultValue(){this.valueHasChanged=!1,this._value=null}restoreFormState(e){typeof e==`string`&&(this.value=e)}formResetCallback(){this.valueHasChanged=!1,this._value=null,this.input&&(this.input.value=this.defaultValue??``),super.formResetCallback()}updated(e){(e.has(`value`)||e.has(`defaultValue`))&&this.setState(`blank`,!this.value),super.updated(e)}syncStandaloneAria(){if(!this.input)return;let e=this.hasLabelContent(),t=this.hasInstructionsContent();d({control:this.input,labelId:`${this.controlId}-label`,instructionsId:`${this.controlId}-instructions`,hasLabel:e,hasInstructions:t,required:this.required,invalid:this.invalid||!this.internals.validity.valid})}hasLabelContent(){return!!this.label||this.hasSlotController.test(`label`,this.withLabel)}hasInstructionsContent(){return g((e,t)=>this.hasSlotController.test(e,t),this.instructions,this.withInstructions)}focus(e){this.input?.focus(e)}blur(){this.input?.blur()}handleInput(){this.value=this.input.value,this.dispatchEvent(new Event(`input`,{bubbles:!0,composed:!0}))}handleChange(e){this.value=this.input.value,e.stopPropagation(),this.dispatchEvent(new Event(`change`,{bubbles:!0,composed:!0}))}render(){let e=this.hasLabelContent(),t=this.hasInstructionsContent();return y`
            <div part="form-control" class="form-control">
                ${e?y`
                        <label
                            part="label"
                            class="form-control__label"
                            id=${`${this.controlId}-label`}
                            for=${`${this.controlId}-control`}
                        >
                            <slot name="label">${this.label}</slot>
                        </label>
                    `:v}

                ${t?y`
                        <p
                            part="instructions"
                            class="form-control__instructions"
                            id=${`${this.controlId}-instructions`}
                        >
                            <slot name="instructions">${this.instructions}</slot>
                            <slot name="hint"></slot>
                        </p>
                    `:v}

                <textarea
                    part="textarea"
                    class="textarea"
                    id=${e?`${this.controlId}-control`:v}
                    aria-label=${this.ariaLabel??v}
                    rows=${x(this.fitCell?this.rows??1:this.rows)}
                    .value=${w(this.value)}
                    placeholder=${this.placeholder||v}
                    maxlength=${x(this.maxlength)}
                    ?disabled=${this.disabled}
                    ?readonly=${this.readonly}
                    ?required=${this.required}
                    @input=${this.handleInput}
                    @change=${this.handleChange}
                    @focus=${()=>this.dispatchEvent(new Event(`focus`,{bubbles:!0,composed:!0}))}
                    @blur=${()=>this.dispatchEvent(new Event(`blur`,{bubbles:!0,composed:!0}))}
                ></textarea>
            </div>
        `}};s([C(`textarea`)],k.prototype,`input`,void 0),s([b()],k.prototype,`placeholder`,void 0),s([_()],k.prototype,`value`,null),s([b({attribute:`value`,reflect:!0})],k.prototype,`defaultValue`,void 0),s([b({reflect:!0})],k.prototype,`size`,void 0),s([b()],k.prototype,`label`,void 0),s([b({attribute:`aria-label`})],k.prototype,`ariaLabel`,void 0),s([b()],k.prototype,`instructions`,void 0),s([b({type:Boolean,reflect:!0})],k.prototype,`readonly`,void 0),s([b({type:Boolean,reflect:!0})],k.prototype,`invalid`,void 0),s([b({type:Boolean,reflect:!0,attribute:`fit-cell`})],k.prototype,`fitCell`,void 0),s([b({type:Number})],k.prototype,`rows`,void 0),s([b({type:Number,attribute:`max-length`})],k.prototype,`maxlength`,void 0),s([b({attribute:`with-label`,type:Boolean})],k.prototype,`withLabel`,void 0),s([b({attribute:`with-instructions`,type:Boolean})],k.prototype,`withInstructions`,void 0),k=s([o(`pk-textarea`)],k);var A=t({tagName:`pk-textarea`,elementClass:k,react:E.default,events:{onInput:`input`,onChange:`input`,onFocus:`focus`,onBlur:`blur`}}),j=(0,E.forwardRef)(function(e,t){let{disabled:r,readonly:i,invalid:a,fitCell:o,...s}=e;return(0,D.jsx)(A,{ref:t,...s,...n([`disabled`,`readonly`,`invalid`,`fitCell`],{disabled:r,readonly:i,invalid:a,fitCell:o})})});j.displayName=`Textarea`;var M=({form:e,field:t})=>{let{value:n,setValue:r,setTouched:i,errors:a,isInvalid:o}=T(e,t.name);return(0,D.jsx)(u,{name:t.name,label:t.label,instructions:t.instructions,warning:t.warning,required:t.required,translatable:t.translatable,errors:a,children:(0,D.jsx)(j,{value:String(n??``),onInput:e=>r(e.target.value??``),onBlur:i,placeholder:t.placeholder,disabled:t.disabled,invalid:o})})};export{M as TextareaField};
//# sourceMappingURL=TextareaField-C6_hqUJd.js.map