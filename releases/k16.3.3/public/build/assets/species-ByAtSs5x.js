import{D as s,e as l,g as x,S as R,a as D,F as E,t as P,u as U,v as M,c as b,U as H,n as L,O as J,w as N}from"./utils-BJXMky3_.js";const V=new URLSearchParams(window.location.search),p=V.get("family_id"),r={species:[],loaded:!1,keyword:"",statusFilter:"all",selectedSpeciesIds:new Set,editingSpeciesId:null,upperTaxa:{orderId:"",orderLabel:"",familyLabel:""},orderOptions:[],familyOptions:[]};async function C(e,t){const a=new FormData;Object.entries(t).forEach(([n,c])=>{a.append(n,c??"")});const i=await fetch(e,{method:"POST",mode:"cors",cache:"no-cache",credentials:"same-origin",headers:{"X-CSRF-TOKEN":b(),Accept:"application/json"},redirect:"follow",referrerPolicy:"no-referrer",body:a});if(!i.ok){let n=`HTTP ${i.status}`;try{n=(await i.json()).message??n}catch{}throw new Error(n)}return(i.headers.get("content-type")??"").includes("application/json")?await i.json():null}const u=typeof bootstrap<"u"?new bootstrap.Modal(s.speciesCreateAndEditModalElement):null;function T(e,t){return[e,t].filter(Boolean).join(" / ")}function $(e=""){s.editOrderId.innerHTML=['<option value="">選択してください</option>',...r.orderOptions.map(t=>`
        <option value="${l(t.id)}" ${String(t.id)===String(e)?"selected":""}>
          ${l(T(t.order_ja,t.order))}
        </option>
      `)].join("")}function g(e=""){s.editFamilyId.innerHTML=['<option value="">選択してください</option>',...r.familyOptions.map(t=>`
        <option value="${l(t.id)}" ${String(t.id)===String(e)?"selected":""}>
          ${l(T(t.family_ja,t.family))}
        </option>
      `)].join("")}function _(e){return{id:String(e.id??""),speciesJa:e.species_ja??"",species:e.species??"",code:e.code??"",status:L(e.status),orderId:String(e.order_id??""),familyId:String(e.family_id??"")}}function B(){const e=r.keyword.trim().toLowerCase();return r.species.filter(t=>{const a=r.statusFilter==="all"||String(t.status)===r.statusFilter,i=e===""||String(t.code).toLowerCase().includes(e)||String(t.speciesJa).toLowerCase().includes(e)||String(t.species).toLowerCase().includes(e);return a&&i})}function j(){return B().map(e=>e.id)}function f(){const e=r.species.filter(t=>r.selectedSpeciesIds.has(t.id)).length;s.csvDownloadButton.disabled=!r.loaded||r.species.length>0&&e===0,s.csvDownloadButton.textContent=e===0?"CSVダウンロード":`CSVダウンロード（${e}件）`}function S(){const e=j();if(e.length===0){s.selectAllSpecies.checked=!1,s.selectAllSpecies.indeterminate=!1,s.selectAllSpecies.disabled=!0;return}s.selectAllSpecies.disabled=!1;const t=e.filter(a=>r.selectedSpeciesIds.has(a)).length;s.selectAllSpecies.checked=t===e.length,s.selectAllSpecies.indeterminate=t>0&&t<e.length}function y(){const e=B(),t=e.filter(a=>Number(a.status)===0).length;if(s.countPill.textContent=`${e.length} records / 無効 ${t}件`,e.length===0){s.speciesTableBody.innerHTML="",s.tableWrap.classList.add("d-none"),s.emptyBox.classList.remove("d-none"),S(),f();return}s.emptyBox.classList.add("d-none"),s.tableWrap.classList.remove("d-none"),s.speciesTableBody.innerHTML=e.map(a=>{const i=Number(a.status)===1,o=r.selectedSpeciesIds.has(a.id),n=i?"無効化":"再有効化",c=i?"bi-slash-circle":"bi-arrow-clockwise",d=i?"text-danger":"text-success";return`
        <tr class="${i?"":"table-secondary"}">
          <td class="px-2 py-2 text-center">
            <input
              type="checkbox"
              class="form-check-input mt-0 rowCheckbox js-selectSpecies"
              data-species-id="${l(a.id)}"
              aria-label="Speciesを選択"
              ${o?"checked":""}
            >
          </td>

          <td class="px-3 py-2 text-nowrap">
            <code>${l(a.code)}</code>
          </td>

          <td class="px-3 py-2">
            <div class="speciesNames d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-1 gap-lg-2">
              <div class="speciesPrimary">
                <code class="inlineCodeMobile">${l(a.code)}</code>
                <span class="fw-semibold text-dark lh-sm">
                  ${l(a.speciesJa)}
                </span>
              </div>

              <span class="d-none d-lg-inline text-body-tertiary">·</span>

              <span class="text-body-secondary fst-italic small lh-sm speciesLatin">
                ${l(a.species)}
              </span>
            </div>
          </td>

          <td class="px-3 py-2 text-nowrap">
            <span class="badge ${i?"text-bg-success":"text-bg-secondary"}">
              ${l(x(a.status))}
            </span>
          </td>

          <td class="px-3 py-2 text-end">
            <div class="actionIcons">
              <button
                type="button"
                class="actionButton text-secondary js-editSpecies"
                data-species-id="${l(a.id)}"
                title="編集"
                aria-label="編集"
              >
                <i class="bi bi-pencil"></i>
                <span class="actionLabel">編集</span>
              </button>

              <button
                type="button"
                class="actionButton ${d} js-toggleSpecies"
                data-species-id="${l(a.id)}"
                data-next-status="${i?0:1}"
                title="${n}"
                aria-label="${n}"
              >
                <i class="bi ${c}"></i>
                <span class="actionLabel">${n}</span>
              </button>
            </div>
          </td>
        </tr>
      `}).join(""),q(),S(),f()}function k(e){return r.species.find(t=>t.id===String(e))??null}function v(){s.speciesEditErrorBox.classList.add("d-none"),s.speciesEditErrorBox.textContent=""}async function A(){const e=await fetch(J,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const t=await e.json();r.orderOptions=Array.isArray(t==null?void 0:t.data)?t.data:Array.isArray(t)?t:[]}async function h(e=""){const t=e?`${E}?order_id=${encodeURIComponent(e)}`:E,a=await fetch(t,{method:"GET",headers:{Accept:"application/json"}});if(!a.ok)throw new Error(`HTTP ${a.status}`);const i=await a.json();r.familyOptions=Array.isArray(i==null?void 0:i.data)?i.data:Array.isArray(i)?i:[]}async function W(){if(!p){alert("family_id が指定されていません。");return}if(!u){alert("Bootstrap の modal が利用できません。");return}try{r.upperTaxa.orderId||await w(),r.editingSpeciesId=null,v(),s.speciesCreateAndEditModalLabel.textContent="Speciesを追加",s.editSpeciesId.value="",s.editSpeciesCode.value="",s.editSpeciesLatin.value="",s.editSpeciesJa.value="",s.editSpeciesStatus.value="1",await A(),$(r.upperTaxa.orderId),await h(r.upperTaxa.orderId),g(p),u.show()}catch(e){alert(`初期データの取得に失敗しました: ${e.message}`)}}async function G(e){const t=k(e);if(!t){alert("対象の Species が見つかりません。");return}if(!u){alert("Bootstrap の modal が利用できません。");return}try{r.upperTaxa.orderId||await w(),r.editingSpeciesId=t.id,v(),s.speciesCreateAndEditModalLabel.textContent="Speciesを編集",s.editSpeciesId.value=t.id,s.editSpeciesCode.value=t.code??"",s.editSpeciesLatin.value=t.species??"",s.editSpeciesJa.value=t.speciesJa??"",s.editSpeciesStatus.value=String(t.status??1),await A(),$(t.orderId||r.upperTaxa.orderId||""),await h(t.orderId||r.upperTaxa.orderId||""),g(t.familyId||p||""),u.show()}catch(a){alert(`初期データの取得に失敗しました: ${a.message}`)}}function q(){document.querySelectorAll(".js-selectSpecies").forEach(e=>{e.addEventListener("change",t=>{const{speciesId:a}=t.currentTarget.dataset;t.currentTarget.checked?r.selectedSpeciesIds.add(a):r.selectedSpeciesIds.delete(a),S(),f()})}),document.querySelectorAll(".js-editSpecies").forEach(e=>{e.addEventListener("click",t=>{const{speciesId:a}=t.currentTarget.dataset;G(a)})}),document.querySelectorAll(".js-toggleSpecies").forEach(e=>{e.addEventListener("click",async t=>{const{speciesId:a,nextStatus:i}=t.currentTarget.dataset;await K(a,i)})})}async function K(e,t){const a=k(e);if(!a){alert("対象の Species が見つかりません。");return}try{await C(N,{id:e,status:Number(t)}),O({...a,status:Number(t)}),y()}catch(i){alert(`状態変更に失敗しました: ${i.message}`)}}async function X(e){if(!e)return;if(!p){alert("family_id が指定されていません。");return}const t=new FormData;t.append("csv_file",e),t.append("family_id",p),s.csvImportButton.disabled=!0;try{const a=await fetch(M,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":b(),Accept:"application/json"},body:t});if(!a.ok){let o=`HTTP ${a.status}`;try{o=(await a.json()).message??o}catch{}throw new Error(o)}const i=await a.json();await m(),alert(["CSV取込が完了しました。",`追加: ${i.createdCount??0}件`,`更新: ${i.updatedCount??0}件`,`削除: ${i.deletedCount??0}件`,`スキップ: ${i.skippedCount??0}件`].join(`
`))}catch(a){alert(`CSV取込に失敗しました: ${a.message}`)}finally{s.csvImportButton.disabled=!1,s.csvImportInput.value=""}}function Y(){const e=new Date,t=a=>String(a).padStart(2,"0");return`species_${e.getFullYear()}${t(e.getMonth()+1)}${t(e.getDate())}_${t(e.getHours())}${t(e.getMinutes())}${t(e.getSeconds())}.csv`}function z(){const e=r.species.filter(d=>r.selectedSpeciesIds.has(d.id));if(s.csvDownloadButton.disabled)return;const t=["code","species_ja","species","status"],a=e.map(d=>[d.code,d.speciesJa,d.species,x(d.status)]),i=[t,...a].map(d=>d.map(D).join(",")).join(`\r
`),o=new Blob([i],{type:"text/csv;charset=utf-8;"}),n=URL.createObjectURL(o),c=document.createElement("a");c.href=n,c.download=Y(),document.body.appendChild(c),c.click(),c.remove(),URL.revokeObjectURL(n)}async function m(){if(r.loaded=!1,f(),s.loadingBox.classList.remove("d-none"),s.errorBox.classList.add("d-none"),s.errorBox.textContent="",s.emptyBox.classList.add("d-none"),s.tableWrap.classList.add("d-none"),!p){s.errorBox.textContent="family_id が指定されていません。URL に ?family_id=5 のように付与してください。",s.errorBox.classList.remove("d-none"),s.loadingBox.classList.add("d-none"),S(),f();return}try{const e=await fetch(`${R}?family_id=${encodeURIComponent(p)}`,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const t=await e.json();if(!Array.isArray(t))throw new Error("一覧データの形式が正しくありません。");r.species=t.map(_),r.loaded=!0;const a=new Set(r.species.map(i=>i.id));r.selectedSpeciesIds=new Set([...r.selectedSpeciesIds].filter(i=>a.has(i))),y()}catch(e){s.errorBox.textContent=`Species の取得に失敗しました: ${e.message}`,s.errorBox.classList.remove("d-none"),S(),f()}finally{s.loadingBox.classList.add("d-none")}}async function w(){if(!p){s.currentTaxonomyLabel.textContent="family_id が指定されていません >> 登録済みの Species 一覧";return}try{const e=await fetch(`${H}?family_id=${encodeURIComponent(p)}`,{method:"GET",headers:{Accept:"application/json"}});if(!e.ok)throw new Error(`HTTP ${e.status}`);const t=await e.json(),a=(t==null?void 0:t.order)??{},i=(t==null?void 0:t.family)??{},o=a.order_ja??"",n=a.order??"",c=i.family_ja??"",d=i.family??"";r.upperTaxa.orderId=String(a.id??a.order_id??""),r.upperTaxa.orderLabel=[o,n].filter(Boolean).join("/"),r.upperTaxa.familyLabel=[c,d].filter(Boolean).join("/"),s.currentTaxonomyLabel.textContent=`${r.upperTaxa.orderLabel||"不明"} >> ${r.upperTaxa.familyLabel||"不明"} >> 登録済みの Species 一覧`}catch(e){s.currentTaxonomyLabel.textContent="取得失敗 >> 取得失敗 >> 登録済みの Species 一覧",console.error("upper taxa の取得に失敗しました:",e)}}function I(){r.keyword=s.keywordInput.value,r.statusFilter=s.statusFilter.value,y()}function Q(){return s.editSpeciesCode.value.trim()===""?"code は必須です。":s.editSpeciesLatin.value.trim()===""?"species は必須です。":s.editSpeciesJa.value.trim()===""?"species_ja は必須です。":s.editOrderId.value.trim()===""?"order_id は必須です。":s.editFamilyId.value.trim()===""?"family_id は必須です。":["0","1"].includes(s.editSpeciesStatus.value)?"":"status が不正です。"}function Z(e){r.species=[e,...r.species]}function O(e){r.species=r.species.map(t=>t.id!==e.id?t:{...t,code:e.code,species:e.species,speciesJa:e.speciesJa,status:L(e.status),orderId:String(e.orderId??e.order_id??t.orderId??""),familyId:String(e.familyId??e.family_id??t.familyId??p??"")})}async function F(){const e=Q();if(e){s.speciesEditErrorBox.textContent=e,s.speciesEditErrorBox.classList.remove("d-none");return}if(!p){s.speciesEditErrorBox.textContent="family_id が指定されていません。",s.speciesEditErrorBox.classList.remove("d-none");return}v(),s.saveSpeciesButton.disabled=!0;const t=r.editingSpeciesId===null,a={code:s.editSpeciesCode.value.trim(),species:s.editSpeciesLatin.value.trim(),species_ja:s.editSpeciesJa.value.trim(),order_id:s.editOrderId.value.trim(),family_id:s.editFamilyId.value.trim(),status:Number(s.editSpeciesStatus.value)};t?a.family_id=s.editFamilyId.value.trim():a.id=r.editingSpeciesId;try{const i=await C(t?P:U,a),o=i!=null&&i.data?_(i.data):{id:String(t?(i==null?void 0:i.id)??"":a.id),code:a.code,species:a.species,speciesJa:a.species_ja,status:a.status,orderId:String(a.order_id??""),familyId:String(a.family_id??"")};t?o.id?(Z(o),y()):await m():(O(o),y()),await m(),u==null||u.hide()}catch(i){s.speciesEditErrorBox.textContent=`保存に失敗しました: ${i.message}`,s.speciesEditErrorBox.classList.remove("d-none")}finally{s.saveSpeciesButton.disabled=!1}}s.selectAllSpecies.addEventListener("change",e=>{const t=j();e.currentTarget.checked?t.forEach(a=>r.selectedSpeciesIds.add(a)):t.forEach(a=>r.selectedSpeciesIds.delete(a)),y()});s.searchButton.addEventListener("click",I);s.reloadButton.addEventListener("click",m);s.csvDownloadButton.addEventListener("click",z);s.keywordInput.addEventListener("keydown",e=>{e.key==="Enter"&&I()});s.statusFilter.addEventListener("change",I);s.editOrderId.addEventListener("change",async()=>{const e=s.editOrderId.value;try{await h(e),g(""),s.editFamilyId.value=""}catch(t){s.speciesEditErrorBox.textContent=`family 一覧の取得に失敗しました: ${t.message}`,s.speciesEditErrorBox.classList.remove("d-none")}});s.addSpeciesButton.addEventListener("click",W);s.saveSpeciesButton.addEventListener("click",F);s.speciesCreateAndEditForm.addEventListener("submit",e=>{e.preventDefault(),F()});s.csvImportButton.addEventListener("click",()=>{s.csvImportInput.click()});s.csvImportInput.addEventListener("change",async e=>{var a;const t=((a=e.target.files)==null?void 0:a[0])??null;await X(t)});f();S();m();w();
