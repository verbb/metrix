import"../../../assets/plugin-kit-DipmahXN.js";import{r as e,t}from"../../../assets/pk-button-Dzt2a5Nc-CEqIEUhd.js";import{t as n}from"../../../assets/pk-status-CdiRBRyh-De87gHNv.js";import{t as r}from"../../../assets/pk-state-panel-DE2B4F3O-Br8fD0pl.js";import{t as i}from"../../../assets/pk-dialog-C0C1hA2t-BF96gvhe.js";import{A as a,c as o,f as s,s as c}from"../../../assets/has-slot-DJv86HKx-C4KdpQ7u.js";import{c as l,d as u,f as d,l as f,p,u as m}from"../../../assets/lit-D5q-LYdm.js";import{a as h,i as g,n as _,o as v,r as y,s as b,t as x}from"../../../assets/connect-CWvW9p0r.js";var S=p`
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
`,C=e=>e===`connected`?`on`:e===`error`?`off`:`disabled`,w=class extends m{constructor(...e){super(...e),this.action=``,this.status=`disconnected`,this.formSelector=`#main-form`,this.sourceId=null,this.idParam=`sourceId`,this.type=``,this.showStack=!1,this.labelConnected=`Connected`,this.labelNotConnected=`Not Connected`,this.labelConnecting=`Connecting…`,this.labelError=`Error`,this.labelConnect=`Connect`,this.labelRefresh=`Refresh`,this.labelSaveToConnect=`Save to connect.`,this.labelErrorHeading=`Connection error`,this.labelGenericError=`Unable to connect to the provider.`,this.labelShowDetails=`Show details`,this.labelHideDetails=`Hide details`,this.labelClose=`Close`,this.isDirty=!1,this.loading=!1,this.unwatchDirty=null,this.errorDialog=null}static{this.styles=S}createRenderRoot(){return this}connectedCallback(){super.connectedCallback(),this.unwatchDirty=b({formSelector:this.formSelector,host:this,onDirty:()=>{this.isDirty=!0}})}disconnectedCallback(){this.unwatchDirty?.(),this.unwatchDirty=null,this.errorDialog?.remove(),this.errorDialog=null,super.disconnectedCallback()}get labels(){return{connected:this.labelConnected,notConnected:this.labelNotConnected,connecting:this.labelConnecting,error:this.labelError,connect:this.labelConnect,refresh:this.labelRefresh,saveToConnect:this.labelSaveToConnect,errorHeading:this.labelErrorHeading,genericError:this.labelGenericError,showDetails:this.labelShowDetails,hideDetails:this.labelHideDetails}}get fieldHost(){return this.closest(`.pk-connect-field`)}get statusLabel(){switch(this.status){case`connected`:return this.labelConnected;case`error`:return this.labelError;case`connecting`:return this.labelConnecting;default:return this.labelNotConnected}}get statusLabelMuted(){return this.status!==`connected`&&this.status!==`error`}get actionLabel(){return this.status===`connected`?this.labelRefresh:this.labelConnect}setConnectStatus(e){this.status=e,this.dispatchEvent(new CustomEvent(`pk-status-change`,{detail:{status:e},bubbles:!0}))}setModalOpen(e){this.fieldHost?.classList.toggle(`pk-connect-field--modal-open`,e)}ensureErrorDialog(){if(this.errorDialog)return this.errorDialog;let e=document.createElement(`pk-dialog`);return e.className=`pk-connect-dialog`,e.setAttribute(`without-header`,``),e.innerHTML=[`<pk-button slot="trigger" type="button" variant="none" size="none" icon class="pk-connect-dialog__close" data-dialog="close" aria-label="${_(this.labelClose)}">`,`<pk-icon icon="xmark"></pk-icon>`,`</pk-button>`,`<div class="pk-connect-dialog__content">`,`<pk-state-panel class="pk-connect-dialog__state" variant="error" size="lg" announce="assertive">`,`<span class="pk-connect-dialog__message"></span>`,`</pk-state-panel>`,`</div>`].join(``),document.body.appendChild(e),e.addEventListener(`pk-open-change`,e=>{let t=!!e.detail?.open;this.setModalOpen(t)}),this.errorDialog=e,e}showErrorModal(e){let t=this.ensureErrorDialog(),n=t.querySelector(`pk-state-panel`),r=t.querySelector(`.pk-connect-dialog__message`);r&&(r.textContent=e.text||this.labelGenericError);let i=e.traceAsArray.length>0?e.traceAsArray.join(`
`):(e.traceAsString||e.trace||``).replace(/<br\s*\/?>/gi,`
`);if(t.querySelector(`[slot="details"]`)?.remove(),n&&(n.heading=e.heading||this.labelErrorHeading,n.detailsLabel=this.labelShowDetails,n.detailsOpen=!1,n.copyable=!!i,i)){let e=document.createElement(`pre`);e.slot=`details`,e.textContent=i,n.appendChild(e)}t.open=!0,this.setModalOpen(!0)}async handleConnectClick(e){if(e.preventDefault(),this.isDirty||this.loading||!this.action)return;this.loading=!0,this.setConnectStatus(`connecting`),this.setModalOpen(!1);let t=h(this.formSelector,this),n=x(t,{idParam:this.idParam,sourceId:this.sourceId,type:this.type||t.type});try{let e=await g(this.action,n);if(this.loading=!1,e?.data?.success){this.setConnectStatus(`connected`);return}(e?.data?.message||e?.data?.success===!1)&&(this.setConnectStatus(`error`),this.showErrorModal(y(e?.data?.message??null,this.labels)))}catch(e){this.loading=!1,this.setConnectStatus(`error`),this.showErrorModal(y(e,this.labels,{showStack:this.showStack}))}}render(){return this.isDirty?d`
                <div class="heading">
                    <span class="warning with-icon">${this.labelSaveToConnect}</span>
                </div>
            `:d`
            <div class="heading">
                <pk-status
                    status=${C(this.status)}
                    class="pk-connect__status-icon"
                ></pk-status><span class=${this.statusLabelMuted?`light`:u}>${this.statusLabel}</span>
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
        `}};c([f({reflect:!0})],w.prototype,`action`,void 0),c([f({reflect:!0})],w.prototype,`status`,void 0),c([f({attribute:`form-selector`})],w.prototype,`formSelector`,void 0),c([f({attribute:`source-id`})],w.prototype,`sourceId`,void 0),c([f({attribute:`id-param`})],w.prototype,`idParam`,void 0),c([f()],w.prototype,`type`,void 0),c([f({type:Boolean,attribute:`show-stack`})],w.prototype,`showStack`,void 0),c([f({attribute:`label-connected`})],w.prototype,`labelConnected`,void 0),c([f({attribute:`label-not-connected`})],w.prototype,`labelNotConnected`,void 0),c([f({attribute:`label-connecting`})],w.prototype,`labelConnecting`,void 0),c([f({attribute:`label-error`})],w.prototype,`labelError`,void 0),c([f({attribute:`label-connect`})],w.prototype,`labelConnect`,void 0),c([f({attribute:`label-refresh`})],w.prototype,`labelRefresh`,void 0),c([f({attribute:`label-save-to-connect`})],w.prototype,`labelSaveToConnect`,void 0),c([f({attribute:`label-error-heading`})],w.prototype,`labelErrorHeading`,void 0),c([f({attribute:`label-generic-error`})],w.prototype,`labelGenericError`,void 0),c([f({attribute:`label-show-details`})],w.prototype,`labelShowDetails`,void 0),c([f({attribute:`label-hide-details`})],w.prototype,`labelHideDetails`,void 0),c([f({attribute:`label-close`})],w.prototype,`labelClose`,void 0),c([l()],w.prototype,`isDirty`,void 0),c([l()],w.prototype,`loading`,void 0),w=c([o(`pk-connect`)],w);var T=class extends m{constructor(...e){super(...e),this.connected=!1,this.connectAction=``,this.disconnectAction=``,this.paramName=``,this.paramValue=``,this.connectRedirect=``,this.disconnectRedirect=``,this.formSelector=`#main-form`,this.skipDirtyWatch=!1,this.labelConnected=`Connected`,this.labelNotConnected=`Not Connected`,this.labelConnect=`Connect`,this.labelDisconnect=`Disconnect`,this.labelSaveToConnect=`Save to connect.`,this.isDirty=!1,this.unwatchDirty=null}static{this.styles=S}createRenderRoot(){return this}connectedCallback(){super.connectedCallback(),this.skipDirtyWatch||(this.unwatchDirty=b({formSelector:this.formSelector,host:this,onDirty:()=>{this.isDirty=!0}}))}disconnectedCallback(){this.unwatchDirty?.(),this.unwatchDirty=null,super.disconnectedCallback()}submitOAuthAction(e,t){v({formSelector:this.formSelector,host:this,action:e,redirect:t,paramName:this.paramName,paramValue:this.paramValue})}handleConnectClick(e){e.preventDefault(),this.submitOAuthAction(this.connectAction,this.connectRedirect)}handleDisconnectClick(e){e.preventDefault(),this.submitOAuthAction(this.disconnectAction,this.disconnectRedirect)}render(){return this.isDirty?d`
                <div class="heading">
                    <span class="warning with-icon">${this.labelSaveToConnect}</span>
                </div>
            `:this.connected?d`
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
            `:d`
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
        `}};c([f({type:Boolean,reflect:!0})],T.prototype,`connected`,void 0),c([f({attribute:`connect-action`})],T.prototype,`connectAction`,void 0),c([f({attribute:`disconnect-action`})],T.prototype,`disconnectAction`,void 0),c([f({attribute:`param-name`})],T.prototype,`paramName`,void 0),c([f({attribute:`param-value`})],T.prototype,`paramValue`,void 0),c([f({attribute:`connect-redirect`})],T.prototype,`connectRedirect`,void 0),c([f({attribute:`disconnect-redirect`})],T.prototype,`disconnectRedirect`,void 0),c([f({attribute:`form-selector`})],T.prototype,`formSelector`,void 0),c([f({type:Boolean,attribute:`skip-dirty-watch`})],T.prototype,`skipDirtyWatch`,void 0),c([f({attribute:`label-connected`})],T.prototype,`labelConnected`,void 0),c([f({attribute:`label-not-connected`})],T.prototype,`labelNotConnected`,void 0),c([f({attribute:`label-connect`})],T.prototype,`labelConnect`,void 0),c([f({attribute:`label-disconnect`})],T.prototype,`labelDisconnect`,void 0),c([f({attribute:`label-save-to-connect`})],T.prototype,`labelSaveToConnect`,void 0),c([l()],T.prototype,`isDirty`,void 0),T=c([o(`pk-connect-oauth`)],T);var E=[t,w,T,i,e,r,n],D=[`pk-icon`,`pk-button`,`pk-connect`,`pk-connect-oauth`,`pk-dialog`,`pk-state-panel`,`pk-status`];async function O(){s({xmark:a});for(let e of E)if(typeof e!=`function`)throw Error(`Plugin Kit connect constructor missing from bundle`);await Promise.all(D.map(e=>customElements.whenDefined(e)))}O();
//# sourceMappingURL=metrix-sources.js.map