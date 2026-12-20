import{D as t,T as B,e as l,g as h,O as $,a as k,x as T,c as m,y as A,z as j,n as y,A as R}from"./utils-BJXMky3_.js";const a={orders:[],loaded:!1,keyword:"",statusFilter:"all",selectedOrderIds:new Set,editingOrderId:null};async function w(e,r){const d=new FormData;Object.entries(r).forEach(([o,i])=>{d.append(o,i??"")});const s=await fetch(e,{method:"POST",mode:"cors",cache:"no-cache",credentials:"same-origin",headers:{"X-CSRF-TOKEN":m(),Accept:"application/json"},redirect:"follow",referrerPolicy:"no-referrer",body:d});if(!s.ok){let o=`HTTP ${s.status}`;try{o=(await s.json()).message??o}catch{}throw new Error(o)}return(s.headers.get("content-type")??"").includes("application/json")?await s.json():null}const f=typeof bootstrap<"u"?new bootstrap.Modal(t.orderCreateAndEditModalElement):null;function E(e){return{id:String(e.id??""),orderJa:e.order_ja??"",order:e.order??"",code:e.code??"",status:y(e.status)}}function L(){const e=a.keyword.trim().toLowerCase();return a.orders.filter(r=>{const d=a.statusFilter==="all"||String(r.status)===a.statusFilter,s=e===""||String(r.code).toLowerCase().includes(e)||String(r.orderJa).toLowerCase().includes(e)||String(r.order).toLowerCase().includes(e);return d&&s})}function C(){return L().map(e=>e.id)}function u(){const e=a.orders.filter(r=>a.selectedOrderIds.has(r.id)).length;t.csvDownloadButton.disabled=!a.loaded||a.orders.length>0&&e===0,t.csvDownloadButton.textContent=e===0?"CSVダウンロード":`CSVダウンロード（${e}件）`}function O(){const e=C();if(e.length===0){t.selectAllOrders.checked=!1,t.selectAllOrders.indeterminate=!1,t.selectAllOrders.disabled=!0;return}t.selectAllOrders.disabled=!1;const r=e.filter(d=>a.selectedOrderIds.has(d)).length;t.selectAllOrders.checked=r===e.length,t.selectAllOrders.indeterminate=r>0&&r<e.length}function p(){const e=L(),r=e.filter(d=>Number(d.status)===0).length;if(t.countPill.textContent=`${e.length} records / 無効 ${r}件`,e.length===0){t.ordersTableBody.innerHTML="",t.tableWrap.classList.add("d-none"),t.emptyBox.classList.remove("d-none"),O(),u();return}t.emptyBox.classList.add("d-none"),t.tableWrap.classList.remove("d-none"),t.ordersTableBody.innerHTML=e.map(d=>{const s=Number(d.status)===1,n=a.selectedOrderIds.has(d.id),o=s?"無効化":"再有効化",i=s?"bi-slash-circle":"bi-arrow-clockwise",c=s?"text-danger":"text-success";return`
        <tr class="${s?"":"table-secondary"}">
            <td class="px-2 py-2 text-center">
            <input
                type="checkbox"
                class="form-check-input mt-0 rowCheckbox js-selectOrder"
                data-order-id="${l(d.id)}"
                aria-label="Orderを選択"
                ${n?"checked":""}
            >
            </td>

            <td class="px-3 py-2 text-nowrap">
            <code>${l(d.code)}</code>
            </td>

            <td class="px-3 py-2">
            <div class="orderNames d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-1 gap-lg-2">
                <div class="orderPrimary">
                <code class="inlineCodeMobile">${l(d.code)}</code>
                <span class="fw-semibold text-dark lh-sm">
                    ${l(d.orderJa)}
                </span>
                </div>

                <span class="d-none d-lg-inline text-body-tertiary">·</span>

                <span class="text-body-secondary fst-italic small lh-sm orderLatin">
                ${l(d.order)}
                </span>
            </div>
            </td>

            <td class="px-3 py-2 text-nowrap">
            <span class="badge ${s?"text-bg-success":"text-bg-secondary"}">
                ${l(h(d.status))}
            </span>
            </td>

            <td class="px-3 py-2 text-end">
            <div class="actionIcons">
                <a
                href="${B}/family?order_id=${l(d.id)}"
                type="button"
                class="actionButton text-primary js-lowerCategory"
                data-order-id="${l(d.id)}"
                title="下位分類"
                aria-label="下位分類"
                >
                <i class="bi bi-diagram-3"></i>
                <span class="actionLabel">下位分類</span>
                </a>

                <button
                type="button"
                class="actionButton text-secondary js-editOrder"
                data-order-id="${l(d.id)}"
                title="編集"
                aria-label="編集"
                >
                <i class="bi bi-pencil"></i>
                <span class="actionLabel">編集</span>
                </button>

                <button
                type="button"
                class="actionButton ${c} js-toggleOrder"
                data-order-id="${l(d.id)}"
                data-next-status="${s?0:1}"
                title="${o}"
                aria-label="${o}"
                >
                <i class="bi ${i}"></i>
                <span class="actionLabel">${o}</span>
                </button>
            </div>
            </td>
        </tr>
        `}).join(""),M(),O(),u()}function x(e){return a.orders.find(r=>r.id===String(e))??null}function v(){t.orderEditErrorBox.classList.add("d-none"),t.orderEditErrorBox.textContent=""}function _(){if(!f){alert("Bootstrap の modal が利用できません。");return}a.editingOrderId=null,v(),t.orderCreateAndEditModalLabel.textContent="Orderを追加",t.editOrderId.value="",t.editOrderCode.value="",t.editOrderLatin.value="",t.editOrderJa.value="",t.editOrderStatus.value="1",f.show()}function D(e){const r=x(e);if(!r){alert("対象の Order が見つかりません。");return}if(!f){alert("Bootstrap の modal が利用できません。");return}a.editingOrderId=r.id,v(),t.orderCreateAndEditModalLabel.textContent="Orderを編集",t.editOrderId.value=r.id,t.editOrderCode.value=r.code??"",t.editOrderLatin.value=r.order??"",t.editOrderJa.value=r.orderJa??"",t.editOrderStatus.value=String(r.status??1),f.show()}function M(){document.querySelectorAll(".js-selectOrder").forEach(e=>{e.addEventListener("change",r=>{const{orderId:d}=r.currentTarget.dataset;r.currentTarget.checked?a.selectedOrderIds.add(d):a.selectedOrderIds.delete(d),O(),u()})}),document.querySelectorAll(".js-lowerCategory").forEach(e=>{e.addEventListener("click",r=>{const{orderId:d}=r.currentTarget.dataset})}),document.querySelectorAll(".js-editOrder").forEach(e=>{e.addEventListener("click",r=>{const{orderId:d}=r.currentTarget.dataset;D(d)})}),document.querySelectorAll(".js-toggleOrder").forEach(e=>{e.addEventListener("click",async r=>{const{orderId:d,nextStatus:s}=r.currentTarget.dataset;await F(d,s)})})}async function F(e,r){const d=x(e);if(!d){alert("対象の Order が見つかりません。");return}try{await w(R,{id:e,status:Number(r)}),I({...d,status:Number(r)}),p()}catch(s){alert(`状態変更に失敗しました: ${s.message}`)}}async function J(e){if(!e)return;const r=new FormData;r.append("csv_file",e),t.csvImportButton&&(t.csvImportButton.classList.add("disabled"),t.csvImportButton.setAttribute("aria-disabled","true"));try{const d=await fetch(T,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":m(),Accept:"application/json"},body:r});if(!d.ok){let n=`HTTP ${d.status}`;try{n=(await d.json()).message??n}catch{}throw new Error(n)}const s=await d.json();await g(),alert(["CSV取込が完了しました。",`追加: ${s.createdCount??0}件`,`更新: ${s.updatedCount??0}件`,`削除: ${s.deletedCount??0}件`,`スキップ: ${s.skippedCount??0}件`].join(`
`))}catch(d){alert(`CSV取込に失敗しました: ${d.message}`)}finally{t.csvImportButton&&(t.csvImportButton.classList.remove("disabled"),t.csvImportButton.removeAttribute("aria-disabled")),t.csvImportInput&&(t.csvImportInput.value="")}}function U(){const e=new Date,r=d=>String(d).padStart(2,"0");return`orders_${e.getFullYear()}${r(e.getMonth()+1)}${r(e.getDate())}_${r(e.getHours())}${r(e.getMinutes())}${r(e.getSeconds())}.csv`}function N(){const e=a.orders.filter(c=>a.selectedOrderIds.has(c.id));if(t.csvDownloadButton.disabled)return;const r=["code","order_ja","order","status"],d=e.map(c=>[c.code,c.orderJa,c.order,h(c.status)]),s=[r,...d].map(c=>c.map(k).join(",")).join(`\r
`),n=new Blob([s],{type:"text/csv;charset=utf-8;"}),o=URL.createObjectURL(n),i=document.createElement("a");i.href=o,i.download=U(),document.body.appendChild(i),i.click(),i.remove(),URL.revokeObjectURL(o)}async function g(){a.loaded=!1,u(),t.loadingBox.classList.remove("d-none"),t.errorBox.classList.add("d-none"),t.errorBox.textContent="",t.emptyBox.classList.add("d-none"),t.tableWrap.classList.add("d-none");try{const e=await fetch($,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const r=await e.json();if(!Array.isArray(r))throw new Error("一覧データの形式が正しくありません。");a.orders=r.map(E),a.loaded=!0;const d=new Set(a.orders.map(s=>s.id));a.selectedOrderIds=new Set([...a.selectedOrderIds].filter(s=>d.has(s))),p()}catch(e){t.errorBox.textContent=`Orders の取得に失敗しました: ${e.message}`,t.errorBox.classList.remove("d-none"),O(),u()}finally{t.loadingBox.classList.add("d-none")}}function b(){a.keyword=t.keywordInput.value,a.statusFilter=t.statusFilter.value,p()}function P(){return t.editOrderCode.value.trim()===""?"code は必須です。":t.editOrderLatin.value.trim()===""?"order は必須です。":t.editOrderJa.value.trim()===""?"order_ja は必須です。":["0","1"].includes(t.editOrderStatus.value)?"":"status が不正です。"}function H(e){a.orders=[e,...a.orders]}function I(e){a.orders=a.orders.map(r=>r.id!==e.id?r:{...r,code:e.code,order:e.order,orderJa:e.orderJa,status:y(e.status)})}async function S(){const e=P();if(e){t.orderEditErrorBox.textContent=e,t.orderEditErrorBox.classList.remove("d-none");return}v(),t.saveOrderButton.disabled=!0;const r=a.editingOrderId===null,d={code:t.editOrderCode.value.trim(),order:t.editOrderLatin.value.trim(),order_ja:t.editOrderJa.value.trim(),status:Number(t.editOrderStatus.value)};r||(d.id=a.editingOrderId);try{const s=await w(r?A:j,d),n=s!=null&&s.data?E(s.data):{id:String(r?(s==null?void 0:s.id)??"":d.id),code:d.code,order:d.order,orderJa:d.order_ja,status:d.status};r?n.id?(H(n),p()):await g():(I(n),p()),await g(),f.hide()}catch(s){t.orderEditErrorBox.textContent=`保存に失敗しました: ${s.message}`,t.orderEditErrorBox.classList.remove("d-none")}finally{t.saveOrderButton.disabled=!1}}t.selectAllOrders.addEventListener("change",e=>{const r=C();e.currentTarget.checked?r.forEach(d=>a.selectedOrderIds.add(d)):r.forEach(d=>a.selectedOrderIds.delete(d)),p()});t.searchButton.addEventListener("click",b);t.reloadButton.addEventListener("click",g);t.csvDownloadButton.addEventListener("click",N);t.csvImportInput.addEventListener("change",async e=>{var d;const r=((d=e.target.files)==null?void 0:d[0])??null;await J(r)});t.keywordInput.addEventListener("keydown",e=>{e.key==="Enter"&&b()});t.statusFilter.addEventListener("change",b);t.addOrderButton.addEventListener("click",_);t.saveOrderButton.addEventListener("click",S);t.orderCreateAndEditForm.addEventListener("submit",e=>{e.preventDefault(),S()});u();O();g();
