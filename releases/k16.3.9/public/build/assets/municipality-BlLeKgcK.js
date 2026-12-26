import{D as a,e as d,g as v,M as C,p as E,q as L,a as $,r as T,c as M,n as S,s as j}from"./utils-BJXMky3_.js";const s={municipalities:[],loaded:!1,keyword:"",statusFilter:"all",selectedIds:new Set,editingId:null},u=typeof bootstrap<"u"?new bootstrap.Modal(a.municipalityCreateAndEditModalElement):null;async function x(t,e){const n=new FormData;Object.entries(e).forEach(([c,o])=>{n.append(c,o??"")});const i=await fetch(t,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":M(),Accept:"application/json"},body:n});if(!i.ok){if((i.headers.get("content-type")??"").includes("application/json")){const r=await i.json().catch(()=>null),l=new Error(`HTTP ${i.status}`);throw l.data=r,l}const o=await i.text().catch(()=>"");throw new Error(`HTTP ${i.status}${o?`: ${o}`:""}`)}return i.json().catch(()=>({}))}function k(t){a.municipalityEditErrorBox.textContent=t,a.municipalityEditErrorBox.classList.remove("d-none")}function h(){a.municipalityEditErrorBox.textContent="",a.municipalityEditErrorBox.classList.add("d-none")}function m(t){if(!t||typeof t!="object")return"";const e=[];return Object.entries(t).forEach(([n,i])=>{(Array.isArray(i)?i:[String(i)]).forEach(o=>e.push(`${n}: ${o}`))}),e.join(`
`)}function B(t){return{id:String(t.id??""),code:String(t.municipality_code??""),ja:String(t.municipality_ja??""),en:String(t.municipality_en??""),status:S(t.status)}}function b(){const t=s.keyword.trim().toLowerCase();return s.municipalities.filter(e=>{const n=s.statusFilter==="all"||String(e.status)===s.statusFilter,i=t===""||e.code.toLowerCase().includes(t)||e.ja.toLowerCase().includes(t)||e.en.toLowerCase().includes(t);return n&&i})}function I(){return b().map(t=>t.id)}function f(){const t=I();if(t.length===0){a.selectAllMunicipalities.checked=!1,a.selectAllMunicipalities.indeterminate=!1,a.selectAllMunicipalities.disabled=!0;return}a.selectAllMunicipalities.disabled=!1;const e=t.filter(n=>s.selectedIds.has(n)).length;a.selectAllMunicipalities.checked=e===t.length,a.selectAllMunicipalities.indeterminate=e>0&&e<t.length}function p(){const t=s.selectedIds.size;a.csvDownloadButton.disabled=!s.loaded||s.municipalities.length>0&&t===0,a.csvDownloadButton.textContent=t===0?"CSVダウンロード":`CSVダウンロード（${t}件）`}function g(){const t=b(),e=t.filter(n=>n.status===0).length;if(a.countPill.textContent=`${t.length} records / 無効 ${e}件`,t.length===0){a.municipalityTableBody.innerHTML="",a.tableWrap.classList.add("d-none"),a.emptyBox.classList.remove("d-none"),f(),p();return}a.emptyBox.classList.add("d-none"),a.tableWrap.classList.remove("d-none"),a.municipalityTableBody.innerHTML=t.map(n=>{const i=s.selectedIds.has(n.id),c=n.status===1,o=c?"無効化":"再有効化",r=c?"bi-slash-circle":"bi-arrow-clockwise",l=c?"text-danger":"text-success";return`
      <tr class="${c?"":"table-secondary"}">
        <td class="px-2 py-2 text-center">
          <input
            type="checkbox"
            class="form-check-input mt-0 rowCheckbox js-selectMunicipality"
            data-municipality-id="${d(n.id)}"
            aria-label="市町村を選択"
            ${i?"checked":""}>
        </td>

        <td class="px-3 py-2 text-nowrap">
          <code>${d(n.code)}</code>
        </td>

        <td class="px-3 py-2">
          <div class="d-flex flex-column">
            <span class="fw-semibold">${d(n.ja)}</span>
            <span class="text-muted small fst-italic">${d(n.en)}</span>
          </div>
        </td>

        <td class="px-3 py-2 text-nowrap">
          <span class="badge ${c?"text-bg-success":"text-bg-secondary"}">
            ${d(v(n.status))}
          </span>
        </td>

        <td class="px-3 py-2 text-end">
          <div class="actionIcons">
            <button
              type="button"
              class="actionButton text-secondary js-editMunicipality"
              data-municipality-id="${d(n.id)}"
              title="編集"
            >
              <i class="bi bi-pencil"></i>
              <span class="actionLabel">編集</span>
            </button>

            <button
              type="button"
              class="actionButton ${l} js-toggleMunicipality"
              data-municipality-id="${d(n.id)}"
              data-next-status="${c?0:1}"
              title="${o}"
            >
              <i class="bi ${r}"></i>
              <span class="actionLabel">${o}</span>
            </button>
          </div>
        </td>
      </tr>
    `}).join(""),A(),f(),p()}function A(){document.querySelectorAll(".js-selectMunicipality").forEach(t=>{t.addEventListener("change",e=>{const n=e.currentTarget.dataset.municipalityId;e.currentTarget.checked?s.selectedIds.add(n):s.selectedIds.delete(n),f(),p()})}),document.querySelectorAll(".js-editMunicipality").forEach(t=>{t.addEventListener("click",e=>{const n=e.currentTarget.dataset.municipalityId;_(n)})}),document.querySelectorAll(".js-toggleMunicipality").forEach(t=>{t.addEventListener("click",async e=>{const n=e.currentTarget.dataset.municipalityId,i=e.currentTarget.dataset.nextStatus;await R(n,i)})})}async function y(){s.loaded=!1,p(),a.loadingBox.classList.remove("d-none"),a.errorBox.classList.add("d-none"),a.errorBox.textContent="";try{const e=await fetch(C,{headers:{Accept:"application/json"}});if(!e.ok){const i=await e.text().catch(()=>"");throw new Error(`HTTP ${e.status}${i?`: ${i}`:""}`)}const n=await e.json();if(!Array.isArray(n))throw new Error("一覧データの形式が正しくありません。");s.municipalities=n.map(B),s.loaded=!0}catch(e){s.municipalities=[],a.errorBox.textContent=`市町村一覧の取得に失敗しました（${d(String((e==null?void 0:e.message)??e))}）`,a.errorBox.classList.remove("d-none")}const t=new Set(s.municipalities.map(e=>e.id));s.selectedIds=new Set([...s.selectedIds].filter(e=>t.has(e))),g(),a.loadingBox.classList.add("d-none")}function _(t){const e=s.municipalities.find(n=>n.id===t);if(!e){alert("対象の市町村が見つかりません。");return}if(!u){alert("Bootstrap の modal が利用できません。");return}s.editingId=t,h(),a.municipalityCreateAndEditModalLabel.textContent="市町村の編集",a.editMunicipalityId.value=e.id,a.editMunicipalityCode.value=e.code,a.editMunicipalityJa.value=e.ja,a.editMunicipalityEn.value=e.en,a.editMunicipalityStatus.value=String(e.status),u.show()}async function U(){var n;const t={municipality_code:a.editMunicipalityCode.value,municipality_ja:a.editMunicipalityJa.value,municipality_en:a.editMunicipalityEn.value,status:Number(a.editMunicipalityStatus.value)},e=s.editingId?`${E}/${encodeURIComponent(s.editingId)}`:L;h();try{await x(e,t),await y(),u==null||u.hide()}catch(i){const c=(n=i==null?void 0:i.data)!=null&&n.errors?m(i.data.errors):"",o=String((i==null?void 0:i.message)??i);k(c||`保存に失敗しました（${o}）`)}}async function R(t,e){var n;try{await x(j,{id:t,status:Number(e)}),await y()}catch(i){const c=(n=i==null?void 0:i.data)!=null&&n.errors?m(i.data.errors):String((i==null?void 0:i.message)??i);alert(`ステータス更新に失敗しました。
${c}`)}}function F(){const t=new Date,e=n=>String(n).padStart(2,"0");return`municipalities_${t.getFullYear()}${e(t.getMonth()+1)}${e(t.getDate())}_${e(t.getHours())}${e(t.getMinutes())}${e(t.getSeconds())}.csv`}function P(){const t=s.municipalities.filter(l=>s.selectedIds.has(l.id));if(a.csvDownloadButton.disabled)return;const e=["municipality_code","municipality_ja","municipality_en","status","delete_flg"],n=t.map(l=>[l.code,l.ja,l.en,v(l.status),0]),i=[e,...n].map(l=>l.map($).join(",")).join(`\r
`),c=new Blob([i],{type:"text/csv;charset=utf-8;"}),o=URL.createObjectURL(c),r=document.createElement("a");r.href=o,r.download=F(),document.body.appendChild(r),r.click(),r.remove(),URL.revokeObjectURL(o)}a.searchButton.addEventListener("click",()=>{s.keyword=a.keywordInput.value,s.statusFilter=a.statusFilter.value,g()});a.reloadButton.addEventListener("click",y);a.addMunicipalityButton.addEventListener("click",()=>{if(!u){alert("Bootstrap の modal が利用できません。");return}s.editingId=null,h(),a.municipalityCreateAndEditModalLabel.textContent="市町村を追加",a.editMunicipalityId.value="",a.editMunicipalityCode.value="",a.editMunicipalityJa.value="",a.editMunicipalityEn.value="",a.editMunicipalityStatus.value="1",u.show()});a.saveMunicipalityButton.addEventListener("click",U);a.selectAllMunicipalities.addEventListener("change",t=>{const e=I();t.currentTarget.checked?e.forEach(n=>s.selectedIds.add(n)):e.forEach(n=>s.selectedIds.delete(n)),g()});a.csvDownloadButton.addEventListener("click",P);async function D(t){var n;if(!t)return;const e=new FormData;e.append("csv_file",t),a.errorBox.classList.add("d-none"),a.errorBox.textContent="";try{const i=await fetch(T,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":M(),Accept:"application/json"},body:e});if(!i.ok){if((i.headers.get("content-type")??"").includes("application/json")){const l=await i.json().catch(()=>null),w=new Error(`HTTP ${i.status}`);throw w.data=l,w}const r=await i.text().catch(()=>"");throw new Error(`HTTP ${i.status}${r?`: ${r}`:""}`)}const c=await i.json().catch(()=>({}));alert(`CSV取込が完了しました。
作成:${c.createdCount??0} 更新:${c.updatedCount??0} 無効化:${c.disabledCount??0}`),await y()}catch(i){const c=(n=i==null?void 0:i.data)!=null&&n.errors?m(i.data.errors):String((i==null?void 0:i.message)??i);a.errorBox.textContent=`CSV取込に失敗しました。
${c}`,a.errorBox.classList.remove("d-none")}finally{a.csvImportInput.value=""}}a.csvImportInput.addEventListener("change",async t=>{var n;const e=(n=t.currentTarget.files)==null?void 0:n[0];await D(e)});p();f();y();
