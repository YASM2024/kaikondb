import{D as a,T as k,e as l,g as w,F as A,a as j,b as O,c as b,d as R,f as M,U as D,n as L,O as U,h as P}from"./utils-BJXMky3_.js";const J=new URLSearchParams(window.location.search),c=J.get("order_id"),r={families:[],loaded:!1,keyword:"",statusFilter:"all",selectedFamilyIds:new Set,editingFamilyId:null,upperTaxa:{orderId:"",orderLabel:""},orderOptions:[]};async function x(e,t){const i=new FormData;Object.entries(t).forEach(([o,d])=>{i.append(o,d??"")});const s=await fetch(e,{method:"POST",mode:"cors",cache:"no-cache",credentials:"same-origin",headers:{"X-CSRF-TOKEN":b(),Accept:"application/json"},redirect:"follow",referrerPolicy:"no-referrer",body:i});if(!s.ok){let o=`HTTP ${s.status}`;try{o=(await s.json()).message??o}catch{}throw new Error(o)}return(s.headers.get("content-type")??"").includes("application/json")?await s.json():null}const m=typeof bootstrap<"u"?new bootstrap.Modal(a.familyCreateAndEditModalElement):null;function H(e,t){return[e,t].filter(Boolean).join(" / ")}function E(e=""){a.editOrderId.innerHTML=['<option value="">選択してください</option>',...r.orderOptions.map(t=>`
      <option value="${l(t.id)}" ${String(t.id)===String(e)?"selected":""}>
        ${l(H(t.order_ja,t.order))}
      </option>
    `)].join("")}function I(e){return{id:String(e.id??""),familyJa:e.family_ja??"",family:e.family??"",code:e.code??"",status:L(e.status),orderId:String(e.order_id??"")}}function C(){const e=r.keyword.trim().toLowerCase();return r.families.filter(t=>{const i=r.statusFilter==="all"||String(t.status)===r.statusFilter,s=e===""||String(t.code).toLowerCase().includes(e)||String(t.familyJa).toLowerCase().includes(e)||String(t.family).toLowerCase().includes(e);return i&&s})}function $(){return C().map(e=>e.id)}function y(){const e=r.families.filter(t=>r.selectedFamilyIds.has(t.id)).length;a.csvDownloadButton.disabled=!r.loaded||r.families.length>0&&e===0,a.csvDownloadButton.textContent=e===0?"CSVダウンロード":`CSVダウンロード（${e}件）`}function f(){const e=$();if(e.length===0){a.selectAllFamilies.checked=!1,a.selectAllFamilies.indeterminate=!1,a.selectAllFamilies.disabled=!0;return}a.selectAllFamilies.disabled=!1;const t=e.filter(i=>r.selectedFamilyIds.has(i)).length;a.selectAllFamilies.checked=t===e.length,a.selectAllFamilies.indeterminate=t>0&&t<e.length}function p(){const e=C(),t=e.filter(i=>Number(i.status)===0).length;if(a.countPill.textContent=`${e.length} records / 無効 ${t}件`,e.length===0){a.familiesTableBody.innerHTML="",a.tableWrap.classList.add("d-none"),a.emptyBox.classList.remove("d-none"),f(),y();return}a.emptyBox.classList.add("d-none"),a.tableWrap.classList.remove("d-none"),a.familiesTableBody.innerHTML=e.map(i=>{const s=Number(i.status)===1,n=r.selectedFamilyIds.has(i.id),o=s?"無効化":"再有効化",d=s?"bi-slash-circle":"bi-arrow-clockwise",u=s?"text-danger":"text-success";return`
      <tr class="${s?"":"table-secondary"}">
        <td class="px-2 py-2 text-center">
          <input
            type="checkbox"
            class="form-check-input mt-0 rowCheckbox js-selectFamily"
            data-family-id="${l(i.id)}"
            aria-label="Familyを選択"
            ${n?"checked":""}
          >
        </td>

        <td class="px-3 py-2 text-nowrap">
          <code>${l(i.code)}</code>
        </td>

        <td class="px-3 py-2">
          <div class="familyNames d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-1 gap-lg-2">
            <div class="familyPrimary">
              <code class="inlineCodeMobile">${l(i.code)}</code>
              <span class="fw-semibold text-dark lh-sm">
                ${l(i.familyJa)}
              </span>
            </div>

            <span class="d-none d-lg-inline text-body-tertiary">·</span>

            <span class="text-body-secondary fst-italic small lh-sm familyLatin">
              ${l(i.family)}
            </span>
          </div>
        </td>

        <td class="px-3 py-2 text-nowrap">
          <span class="badge ${s?"text-bg-success":"text-bg-secondary"}">
            ${l(w(i.status))}
          </span>
        </td>

        <td class="px-3 py-2 text-end">
          <div class="actionIcons">
            <a
              href="${k}/species?family_id=${l(i.id)}"
              class="actionButton text-primary js-lowerCategory"
              data-family-id="${l(i.id)}"
              title="下位分類"
              aria-label="下位分類"
            >
              <i class="bi bi-diagram-3"></i>
              <span class="actionLabel">下位分類</span>
            </a>

            <button
              type="button"
              class="actionButton text-secondary js-editFamily"
              data-family-id="${l(i.id)}"
              title="編集"
              aria-label="編集"
            >
              <i class="bi bi-pencil"></i>
              <span class="actionLabel">編集</span>
            </button>

            <button
              type="button"
              class="actionButton ${u} js-toggleFamily"
              data-family-id="${l(i.id)}"
              data-next-status="${s?0:1}"
              title="${o}"
              aria-label="${o}"
            >
              <i class="bi ${d}"></i>
              <span class="actionLabel">${o}</span>
            </button>
          </div>
        </td>
      </tr>
    `}).join(""),Y(),f(),y()}function T(e){return r.families.find(t=>t.id===String(e))??null}function g(){a.familyEditErrorBox.classList.add("d-none"),a.familyEditErrorBox.textContent=""}async function S(){const e=await fetch(U,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const t=await e.json();r.orderOptions=Array.isArray(t==null?void 0:t.data)?t.data:Array.isArray(t)?t:[]}async function N(){if(!c){alert("order_id が指定されていません。");return}if(!m){alert("Bootstrap の modal が利用できません。");return}try{r.upperTaxa.orderId||await h(),r.editingFamilyId=null,g(),a.familyCreateAndEditModalLabel.textContent="Familyを追加",a.editFamilyId.value="",a.editFamilyCode.value="",a.editFamilyLatin.value="",a.editFamilyJa.value="",a.editFamilyStatus.value="1",await S(),E(r.upperTaxa.orderId||c||""),m.show()}catch(e){alert(`初期データの取得に失敗しました: ${e.message}`)}}async function V(e){const t=T(e);if(!t){alert("対象の Family が見つかりません。");return}if(!m){alert("Bootstrap の modal が利用できません。");return}try{r.upperTaxa.orderId||await h(),r.editingFamilyId=t.id,g(),a.familyCreateAndEditModalLabel.textContent="Familyを編集",a.editFamilyId.value=t.id,a.editFamilyCode.value=t.code??"",a.editFamilyLatin.value=t.family??"",a.editFamilyJa.value=t.familyJa??"",a.editFamilyStatus.value=String(t.status??1),await S(),E(t.orderId||r.upperTaxa.orderId||c||""),m.show()}catch(i){alert(`初期データの取得に失敗しました: ${i.message}`)}}function Y(){document.querySelectorAll(".js-selectFamily").forEach(e=>{e.addEventListener("change",t=>{const{familyId:i}=t.currentTarget.dataset;t.currentTarget.checked?r.selectedFamilyIds.add(i):r.selectedFamilyIds.delete(i),f(),y()})}),document.querySelectorAll(".js-editFamily").forEach(e=>{e.addEventListener("click",t=>{const{familyId:i}=t.currentTarget.dataset;V(i)})}),document.querySelectorAll(".js-toggleFamily").forEach(e=>{e.addEventListener("click",async t=>{const{familyId:i,nextStatus:s}=t.currentTarget.dataset;await W(i,s)})})}async function W(e,t){const i=T(e);if(!i){alert("対象の Family が見つかりません。");return}try{await x(P,{id:e,status:Number(t)}),B({...i,status:Number(t)}),p()}catch(s){alert(`状態変更に失敗しました: ${s.message}`)}}async function X(e){if(!e)return;if(!c){alert("order_id が指定されていません。");return}const t=new FormData;t.append("csv_file",e),t.append("order_id",c),a.csvImportButton.disabled=!0;try{const i=await fetch(O,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":b(),Accept:"application/json"},body:t});if(!i.ok){let n=`HTTP ${i.status}`;try{n=(await i.json()).message??n}catch{}throw new Error(n)}const s=await i.json();await F(),alert(["CSV取込が完了しました。",`追加: ${s.createdCount??0}件`,`更新: ${s.updatedCount??0}件`,`削除: ${s.deletedCount??0}件`,`スキップ: ${s.skippedCount??0}件`].join(`
`))}catch(i){alert(`CSV取込に失敗しました: ${i.message}`)}finally{a.csvImportButton.disabled=!1,a.csvImportInput.value=""}}function q(){const e=new Date,t=i=>String(i).padStart(2,"0");return`families_${e.getFullYear()}${t(e.getMonth()+1)}${t(e.getDate())}_${t(e.getHours())}${t(e.getMinutes())}${t(e.getSeconds())}.csv`}function G(){const e=r.families.filter(u=>r.selectedFamilyIds.has(u.id));if(a.csvDownloadButton.disabled)return;const t=["code","family_ja","family","status"],i=e.map(u=>[u.code,u.familyJa,u.family,w(u.status)]),s=[t,...i].map(u=>u.map(j).join(",")).join(`\r
`),n=new Blob([s],{type:"text/csv;charset=utf-8;"}),o=URL.createObjectURL(n),d=document.createElement("a");d.href=o,d.download=q(),document.body.appendChild(d),d.click(),d.remove(),URL.revokeObjectURL(o)}async function F(){if(r.loaded=!1,y(),a.loadingBox.classList.remove("d-none"),a.errorBox.classList.add("d-none"),a.errorBox.textContent="",a.emptyBox.classList.add("d-none"),a.tableWrap.classList.add("d-none"),!c){a.errorBox.textContent="order_id が指定されていません。URL に ?order_id=5 のように付与してください。",a.errorBox.classList.remove("d-none"),a.loadingBox.classList.add("d-none"),f(),y();return}try{const e=await fetch(`${A}?order_id=${encodeURIComponent(c)}`,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const t=await e.json();if(!Array.isArray(t))throw new Error("一覧データの形式が正しくありません。");r.families=t.map(I),r.loaded=!0;const i=new Set(r.families.map(s=>s.id));r.selectedFamilyIds=new Set([...r.selectedFamilyIds].filter(s=>i.has(s))),p()}catch(e){a.errorBox.textContent=`Families の取得に失敗しました: ${e.message}`,a.errorBox.classList.remove("d-none"),f(),y()}finally{a.loadingBox.classList.add("d-none")}}async function h(){if(!c){a.currentOrderLabel.textContent="order_id が指定されていません >> 登録済みの Families 一覧";return}try{const e=await fetch(`${D}?order_id=${encodeURIComponent(c)}`,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const t=await e.json(),i=(t==null?void 0:t.order)??{},s=i.order_ja??"",n=i.order??"";r.upperTaxa.orderId=String(i.id??i.order_id??c??""),r.upperTaxa.orderLabel=[s,n].filter(Boolean).join("/"),a.currentOrderLabel.textContent=`${r.upperTaxa.orderLabel||"不明"} >> 登録済みの Families 一覧`}catch(e){a.currentOrderLabel.textContent="取得失敗 >> 登録済みの Families 一覧",console.error("upper taxa の取得に失敗しました:",e)}}function v(){r.keyword=a.keywordInput.value,r.statusFilter=a.statusFilter.value,p()}function K(){return a.editFamilyCode.value.trim()===""?"code は必須です。":a.editFamilyLatin.value.trim()===""?"family は必須です。":a.editFamilyJa.value.trim()===""?"family_ja は必須です。":a.editOrderId.value.trim()===""?"order_id は必須です。":["0","1"].includes(a.editFamilyStatus.value)?"":"status が不正です。"}function z(e){r.families=[e,...r.families]}function B(e){r.families=r.families.map(t=>t.id!==e.id?t:{...t,code:e.code,family:e.family,familyJa:e.familyJa,status:L(e.status),orderId:String(e.orderId??e.order_id??t.orderId??"")})}async function _(){const e=K();if(e){a.familyEditErrorBox.textContent=e,a.familyEditErrorBox.classList.remove("d-none");return}if(!c){a.familyEditErrorBox.textContent="order_id が指定されていません。",a.familyEditErrorBox.classList.remove("d-none");return}g(),a.saveFamilyButton.disabled=!0;const t=r.editingFamilyId===null,i={code:a.editFamilyCode.value.trim(),family:a.editFamilyLatin.value.trim(),family_ja:a.editFamilyJa.value.trim(),order_id:a.editOrderId.value.trim(),status:Number(a.editFamilyStatus.value)};t||(i.id=r.editingFamilyId);try{const s=await x(t?R:M,i),n=s!=null&&s.data?I(s.data):{id:String(t?(s==null?void 0:s.id)??"":i.id),code:i.code,family:i.family,familyJa:i.family_ja,status:i.status,orderId:String(i.order_id??"")};t?n.id?(z(n),p()):await F():(B(n),p()),await F(),m==null||m.hide()}catch(s){a.familyEditErrorBox.textContent=`保存に失敗しました: ${s.message}`,a.familyEditErrorBox.classList.remove("d-none")}finally{a.saveFamilyButton.disabled=!1}}a.selectAllFamilies.addEventListener("change",e=>{const t=$();e.currentTarget.checked?t.forEach(i=>r.selectedFamilyIds.add(i)):t.forEach(i=>r.selectedFamilyIds.delete(i)),p()});a.searchButton.addEventListener("click",v);a.reloadButton.addEventListener("click",F);a.csvDownloadButton.addEventListener("click",G);a.csvImportButton.addEventListener("click",()=>{a.csvImportInput.click()});a.csvImportInput.addEventListener("change",async e=>{var i;const t=((i=e.target.files)==null?void 0:i[0])??null;await X(t)});a.keywordInput.addEventListener("keydown",e=>{e.key==="Enter"&&v()});a.statusFilter.addEventListener("change",v);a.addFamilyButton.addEventListener("click",N);a.saveFamilyButton.addEventListener("click",_);a.familyCreateAndEditForm.addEventListener("submit",e=>{e.preventDefault(),_()});y();f();h();F();
