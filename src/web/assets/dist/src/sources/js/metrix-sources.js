import"../../../assets/plugin-kit-DnEyzK1U.js";import{r as e,t}from"../../../assets/pk-button-D_M3YLnt-D0BXBC7X.js";import{t as _}from"../../../assets/pk-status-rIiABKmh-CVuVcr7R.js";import{t as y}from"../../../assets/pk-state-panel-cNYYtD_p-D8Hv4ZSE.js";import{t as g}from"../../../assets/pk-dialog-C2He2JSl-RV140PD5.js";import{A as h,c,f,s}from"../../../assets/has-slot-DJv86HKx-BpPSAP5a.js";import{c as v,d,f as m,l,p,u}from"../../../assets/lit-Ct6x4Vu0.js";import{a,i,n,o,r,s as b,t as x}from"../../../assets/connect-C12GlX0i.js";var S=p`
    @layer pk-component {
        :host {
            display: flex;
            flex-wrap: nowrap;
            align-items: stretch;
            justify-content: space-between;
            box-sizing: border-box;
            width: 100%;
            flex: 1 1 100%;
            min-width: 0;
            min-height: 2.75rem;
        }

        :host .heading {
            display: flex;
            align-items: center;
            gap: var(--pk-connect-status-gap, 15px);
            margin: 0;
            flex: 1 1 auto;
            min-width: 0;
            line-height: 1.125rem;
            padding-block: 0.75rem;
            padding-inline: var(--pk-connect-heading-padding-inline, var(--m, 1rem) var(--s, 0.75rem));
            color: var(--pk-connect-heading-color, var(--gray-600, #515f6c));
        }

        :host .heading:only-child {
            flex: 1 1 100%;
        }

        :host .input {
            display: flex;
            align-items: center;
            flex: 0 0 auto;
            padding-block: var(--pk-connect-input-padding-block, var(--s, 0.75rem));
            padding-inline: var(--pk-connect-input-padding-inline, 10px var(--m, 1rem));
        }

        :host .heading .light {
            color: var(--pk-connect-muted-color, var(--gray-500, #606d7b));
        }

        :host .heading pk-status.pk-connect__status-icon {
            display: block;
            flex-shrink: 0;
            width: 0.75rem;
            height: 0.75rem;
            --pk-status-ring: var(--gray-500);
        }

        :host .heading .warning.with-icon::before {
            margin-inline-end: 7px;
        }
    }
`,C=class extends u{constructor(...e){super(...e),this.action=``,this.status=`disconnected`,this.formSelector=`#main-form`,this.sourceId=null,this.idParam=`sourceId`,this.type=``,this.showStack=!1,this.labelConnected=`Connected`,this.labelNotConnected=`Not Connected`,this.labelConnecting=`Connecting…`,this.labelError=`Error`,this.labelConnect=`Connect`,this.labelRefresh=`Refresh`,this.labelSaveToConnect=`Save to connect.`,this.labelErrorHeading=`Connection error`,this.labelGenericError=`Unable to connect to the provider.`,this.labelShowDetails=`Show details`,this.labelHideDetails=`Hide details`,this.labelClose=`Close`,this.isDirty=!1,this.loading=!1,this.unwatchDirty=null,this.errorDialog=null}static{this.styles=S}createRenderRoot(){return this}connectedCallback(){super.connectedCallback(),this.unwatchDirty=b({formSelector:this.formSelector,host:this,onDirty:()=>{this.isDirty=!0}})}disconnectedCallback(){this.unwatchDirty?.(),this.unwatchDirty=null,this.errorDialog?.remove(),this.errorDialog=null,super.disconnectedCallback()}get labels(){return{connected:this.labelConnected,notConnected:this.labelNotConnected,connecting:this.labelConnecting,error:this.labelError,connect:this.labelConnect,refresh:this.labelRefresh,saveToConnect:this.labelSaveToConnect,errorHeading:this.labelErrorHeading,genericError:this.labelGenericError,showDetails:this.labelShowDetails,hideDetails:this.labelHideDetails}}get fieldHost(){return this.closest(`.pk-connect-field`)}get statusLabel(){switch(this.status){case`connected`:return this.labelConnected;case`error`:return this.labelError;case`connecting`:return this.labelConnecting;default:return this.labelNotConnected}}get statusLabelMuted(){return this.status!==`connected`&&this.status!==`error`}get actionLabel(){return this.status===`connected`?this.labelRefresh:this.labelConnect}setConnectStatus(e){this.status=e,this.dispatchEvent(new CustomEvent(`pk-status-change`,{detail:{status:e},bubbles:!0}))}setModalOpen(e){this.fieldHost?.classList.toggle(`pk-connect-field--modal-open`,e)}ensureErrorDialog(){if(this.errorDialog)return this.errorDialog;let e=document.createElement(`pk-dialog`);return e.className=`pk-connect-dialog`,e.setAttribute(`without-header`,``),e.innerHTML=[`<pk-button slot="trigger" type="button" variant="none" size="none" icon class="pk-connect-dialog__close" data-dialog="close" aria-label="${n(this.labelClose)}">`,`<pk-icon icon="xmark"></pk-icon>`,`</pk-button>`,`<div class="pk-connect-dialog__content">`,`<pk-state-panel class="pk-connect-dialog__state" variant="error" size="lg" announce="assertive">`,`<span class="pk-connect-dialog__message"></span>`,`</pk-state-panel>`,`</div>`].join(``),document.body.appendChild(e),e.addEventListener(`pk-open-change`,e=>{let t=!!e.detail?.open;this.setModalOpen(t)}),this.errorDialog=e,e}showErrorModal(e){let t=this.ensureErrorDialog(),_=t.querySelector(`pk-state-panel`),y=t.querySelector(`.pk-connect-dialog__message`);y&&(y.textContent=e.text||this.labelGenericError);let g=e.traceAsArray.length>0?e.traceAsArray.join(`
`):(e.traceAsString||e.trace||``).replace(/<br\s*\/?>/gi,`
`);if(t.querySelector(`[slot="details"]`)?.remove(),_&&(_.heading=e.heading||this.labelErrorHeading,_.detailsLabel=this.labelShowDetails,_.detailsOpen=!1,_.copyable=!!g,g)){let e=document.createElement(`pre`);e.slot=`details`,e.textContent=g,_.appendChild(e)}t.open=!0,this.setModalOpen(!0)}async handleConnectClick(e){if(e.preventDefault(),this.isDirty||this.loading||!this.action)return;this.loading=!0,this.setConnectStatus(`connecting`),this.setModalOpen(!1);let t=a(this.formSelector,this),_=x(t,{idParam:this.idParam,sourceId:this.sourceId,type:this.type||t.type});try{let e=await i(this.action,_);if(this.loading=!1,e?.data?.success){this.setConnectStatus(`connected`);return}(e?.data?.message||e?.data?.success===!1)&&(this.setConnectStatus(`error`),this.showErrorModal(r(e?.data?.message??null,this.labels)))}catch(e){this.loading=!1,this.setConnectStatus(`error`),this.showErrorModal(r(e,this.labels,{showStack:this.showStack}))}}render(){return this.isDirty?m`
                <div class="heading">
                    <span class="warning with-icon">${this.labelSaveToConnect}</span>
                </div>
            `:m`
            <div class="heading">
                <pk-status
                    status=${(e=>e===`connected`?`on`:e===`error`?`off`:`disabled`)(this.status)}
                    class="pk-connect__status-icon"
                ></pk-status><span class=${this.statusLabelMuted?`light`:d}>${this.statusLabel}</span>
            </div>

            <div class="input ltr">
                <pk-button
                    type="button"
                    size="xs"
                    variant="default"
                    class="pk-connect__action"
                    spinner-size="xs"
                    ?loading=${this.loading}
                    ?disabled=${this.loading||this.isDirty}
                    @click=${this.handleConnectClick}
                >
                    ${this.actionLabel}
                </pk-button>
            </div>
        `}};s([l({reflect:!0})],C.prototype,`action`,void 0),s([l({reflect:!0})],C.prototype,`status`,void 0),s([l({attribute:`form-selector`})],C.prototype,`formSelector`,void 0),s([l({attribute:`source-id`})],C.prototype,`sourceId`,void 0),s([l({attribute:`id-param`})],C.prototype,`idParam`,void 0),s([l()],C.prototype,`type`,void 0),s([l({type:Boolean,attribute:`show-stack`})],C.prototype,`showStack`,void 0),s([l({attribute:`label-connected`})],C.prototype,`labelConnected`,void 0),s([l({attribute:`label-not-connected`})],C.prototype,`labelNotConnected`,void 0),s([l({attribute:`label-connecting`})],C.prototype,`labelConnecting`,void 0),s([l({attribute:`label-error`})],C.prototype,`labelError`,void 0),s([l({attribute:`label-connect`})],C.prototype,`labelConnect`,void 0),s([l({attribute:`label-refresh`})],C.prototype,`labelRefresh`,void 0),s([l({attribute:`label-save-to-connect`})],C.prototype,`labelSaveToConnect`,void 0),s([l({attribute:`label-error-heading`})],C.prototype,`labelErrorHeading`,void 0),s([l({attribute:`label-generic-error`})],C.prototype,`labelGenericError`,void 0),s([l({attribute:`label-show-details`})],C.prototype,`labelShowDetails`,void 0),s([l({attribute:`label-hide-details`})],C.prototype,`labelHideDetails`,void 0),s([l({attribute:`label-close`})],C.prototype,`labelClose`,void 0),s([v()],C.prototype,`isDirty`,void 0),s([v()],C.prototype,`loading`,void 0),C=s([c(`pk-connect`)],C);var w=class extends u{constructor(...e){super(...e),this.connected=!1,this.connectAction=``,this.disconnectAction=``,this.paramName=``,this.paramValue=``,this.connectRedirect=``,this.disconnectRedirect=``,this.formSelector=`#main-form`,this.skipDirtyWatch=!1,this.labelConnected=`Connected`,this.labelNotConnected=`Not Connected`,this.labelConnect=`Connect`,this.labelDisconnect=`Disconnect`,this.labelSaveToConnect=`Save to connect.`,this.isDirty=!1,this.unwatchDirty=null}static{this.styles=S}createRenderRoot(){return this}connectedCallback(){super.connectedCallback(),this.skipDirtyWatch||(this.unwatchDirty=b({formSelector:this.formSelector,host:this,onDirty:()=>{this.isDirty=!0}}))}disconnectedCallback(){this.unwatchDirty?.(),this.unwatchDirty=null,super.disconnectedCallback()}submitOAuthAction(e,t){o({formSelector:this.formSelector,host:this,action:e,redirect:t,paramName:this.paramName,paramValue:this.paramValue})}handleConnectClick(e){e.preventDefault(),this.submitOAuthAction(this.connectAction,this.connectRedirect)}handleDisconnectClick(e){e.preventDefault(),this.submitOAuthAction(this.disconnectAction,this.disconnectRedirect)}render(){return this.isDirty?m`
                <div class="heading">
                    <span class="warning with-icon">${this.labelSaveToConnect}</span>
                </div>
            `:this.connected?m`
                <div class="heading">
                    <pk-status status="on" class="pk-connect__status-icon"></pk-status>${this.labelConnected}
                </div>

                <div class="input ltr">
                    <pk-button
                        type="button"
                        size="xs"
                        variant="default"
                        class="pk-connect__action"
                        @click=${this.handleDisconnectClick}
                    >
                        ${this.labelDisconnect}
                    </pk-button>
                </div>
            `:m`
            <div class="heading">
                <pk-status status="disabled" class="pk-connect__status-icon"></pk-status><span class="light">${this.labelNotConnected}</span>
            </div>

            <div class="input ltr">
                <pk-button
                    type="button"
                    size="xs"
                    variant="default"
                    class="pk-connect__action"
                    @click=${this.handleConnectClick}
                >
                    ${this.labelConnect}
                </pk-button>
            </div>
        `}};s([l({type:Boolean,reflect:!0})],w.prototype,`connected`,void 0),s([l({attribute:`connect-action`})],w.prototype,`connectAction`,void 0),s([l({attribute:`disconnect-action`})],w.prototype,`disconnectAction`,void 0),s([l({attribute:`param-name`})],w.prototype,`paramName`,void 0),s([l({attribute:`param-value`})],w.prototype,`paramValue`,void 0),s([l({attribute:`connect-redirect`})],w.prototype,`connectRedirect`,void 0),s([l({attribute:`disconnect-redirect`})],w.prototype,`disconnectRedirect`,void 0),s([l({attribute:`form-selector`})],w.prototype,`formSelector`,void 0),s([l({type:Boolean,attribute:`skip-dirty-watch`})],w.prototype,`skipDirtyWatch`,void 0),s([l({attribute:`label-connected`})],w.prototype,`labelConnected`,void 0),s([l({attribute:`label-not-connected`})],w.prototype,`labelNotConnected`,void 0),s([l({attribute:`label-connect`})],w.prototype,`labelConnect`,void 0),s([l({attribute:`label-disconnect`})],w.prototype,`labelDisconnect`,void 0),s([l({attribute:`label-save-to-connect`})],w.prototype,`labelSaveToConnect`,void 0),s([v()],w.prototype,`isDirty`,void 0),w=s([c(`pk-connect-oauth`)],w);var T=[t,C,w,g,e,y,_],E=[`pk-icon`,`pk-button`,`pk-connect`,`pk-connect-oauth`,`pk-dialog`,`pk-state-panel`,`pk-status`];(async function(){f({xmark:h});for(let e of T)if(typeof e!=`function`)throw Error(`Plugin Kit connect constructor missing from bundle`);await Promise.all(E.map(e=>customElements.whenDefined(e)))})();
//# sourceMappingURL=metrix-sources.js.map