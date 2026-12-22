import{D as a,J as E,i as $,e as u,g as f,j as L,c as m,a as C,n as S,k as B}from"./utils-BJXMky3_.js";const r={journals:[],loaded:!1,keyword:"",statusFilter:"all",selectedJournalIds:new Set,editingJournalId:null},i=typeof bootstrap<"u"?new bootstrap.Modal(a.journalCreateAndEditModalElement):null;async function b(e,t){const n=new FormData;Object.entries(t).forEach(([l,d])=>{n.append(l,d??"")});const o=await fetch(e,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":m(),Accept:"application/json"},body:n});if(!o.ok){if((o.headers.get("content-type")??"").includes("application/json")){const c=await o.json().catch(()=>null),s=new Error(`HTTP ${o.status}`);throw s.data=c,s}const d=await o.text().catch(()=>"");throw new Error(`HTTP ${o.status}${d?`: ${d}`:""}`)}return o.json()}function k(e){a.journalEditErrorBox.textContent=e,a.journalEditErrorBox.classList.remove("d-none")}function J(){a.journalEditErrorBox.textContent="",a.journalEditErrorBox.classList.add("d-none")}function w(e){if(!e||typeof e!="object")return"";const t=[];return Object.entries(e).forEach(([n,o])=>{(Array.isArray(o)?o:[String(o)]).forEach(d=>t.push(`${n}: ${d}`))}),t.join(`
`)}function I(e){return{id:String(e.id??""),code:String(e.journal_code??""),nameJa:e.journal_name_ja??"",nameEn:e.journal_name_en??"",category:Number(e.category??0),publisher:String(e.publisher??""),url:String(e.url??""),providedBy:String(e.provided_by??""),status:S(e.status)}}function v(e){return String(e??"").replace(/&/g,"&amp;").replace(/"/g,"&quot;").replace(/</g,"&lt;")}function _(e){const t=String(e??"").trim();if(!t)return'<span class="text-body-tertiary">—</span>';const n=u(t);return/^https?:\/\//i.test(t)?`<a href="${v(t)}" target="_blank" rel="noopener noreferrer" class="text-truncate d-inline-block w-100" title="${v(t)}">${n}</a>`:`<span class="text-truncate d-inline-block w-100" title="${v(t)}">${n}</span>`}function A(e){const t=_(e.url),n=e.providedBy?`<span class="d-inline-block text-truncate w-100" title="${v(e.providedBy)}">${u(e.providedBy)}</span>`:'<span class="text-body-tertiary">—</span>';return`
    <div class="d-flex flex-column gap-1 small journalUrlProvidedCol" style="max-width: 12rem">
      <div style="min-width:0">${t}</div>
      <div class="text-body-secondary" style="min-width:0">${n}</div>
    </div>
  `}function j(){const e=r.keyword.trim().toLowerCase();return r.journals.filter(t=>{const n=r.statusFilter==="all"||String(t.status)===r.statusFilter,o=e===""||t.code.toLowerCase().includes(e)||t.nameJa.toLowerCase().includes(e)||t.nameEn.toLowerCase().includes(e)||String(t.category).includes(e)||t.publisher.toLowerCase().includes(e)||t.url.toLowerCase().includes(e)||t.providedBy.toLowerCase().includes(e);return n&&o})}function x(){return j().map(e=>e.id)}function p(){const e=r.journals.filter(t=>r.selectedJournalIds.has(t.id)).length;a.csvDownloadButton.disabled=!r.loaded||r.journals.length>0&&e===0,a.csvDownloadButton.textContent=e===0?"CSVダウンロード":`CSVダウンロード（${e}件）`}function g(){const e=x();if(e.length===0){a.selectAllJournals.checked=!1,a.selectAllJournals.indeterminate=!1,a.selectAllJournals.disabled=!0;return}a.selectAllJournals.disabled=!1;const t=e.filter(n=>r.selectedJournalIds.has(n)).length;a.selectAllJournals.checked=t===e.length,a.selectAllJournals.indeterminate=t>0&&t<e.length}function y(){const e=j(),t=e.filter(n=>n.status===0).length;if(a.countPill.textContent=`${e.length} records / 無効 ${t}件`,e.length===0){a.journalTableBody.innerHTML="",a.tableWrap.classList.add("d-none"),a.emptyBox.classList.remove("d-none"),g(),p();return}a.emptyBox.classList.add("d-none"),a.tableWrap.classList.remove("d-none"),a.journalTableBody.innerHTML=e.map(n=>{const o=n.status===1,l=r.selectedJournalIds.has(n.id),d=o?"無効化":"再有効化",c=o?"bi-slash-circle":"bi-arrow-clockwise",s=o?"text-danger":"text-success";return`
      <tr class="${o?"":"table-secondary"}">
        <td class="px-2 py-2 text-center">
          <input type="checkbox"
            class="form-check-input mt-0 rowCheckbox js-selectJournal"
            data-journal-id="${u(n.id)}"
            aria-label="雑誌を選択"
            ${l?"checked":""}>
        </td>

        <td class="px-3 py-2 text-nowrap">
          <code>${u(n.code)}</code>
        </td>

        <td class="px-3 py-2">
          <div class="d-flex flex-column">
            <span class="fw-semibold">
              ${u(n.nameJa)}${n.publisher?`（${u(n.publisher)}）`:""}
            </span>
            <span class="text-muted small fst-italic">
              ${u(n.nameEn)}
            </span>
          </div>
        </td>

        <td class="px-3 py-2 small journal-col-urlprov">
          ${A(n)}
        </td>

        <td class="px-3 py-2 text-nowrap">
          <span class="badge ${o?"text-bg-success":"text-bg-secondary"}">
            ${u(f(n.status))}
          </span>
        </td>

        <td class="px-3 py-2 text-end">
          <div class="actionIcons">

            <button
              type="button"
              class="actionButton text-secondary js-editJournal"
              data-journal-id="${u(n.id)}"
              title="編集"
            >
              <i class="bi bi-pencil"></i>
              <span class="actionLabel">編集</span>
            </button>

            <button
              type="button"
              class="actionButton ${s} js-toggleJournal"
              data-journal-id="${u(n.id)}"
              data-next-status="${o?0:1}"
              title="${d}"
            >
              <i class="bi ${c}"></i>
              <span class="actionLabel">${d}</span>
            </button>

          </div>
        </td>
      </tr>
    `}).join(""),T(),g(),p()}function T(){document.querySelectorAll(".js-selectJournal").forEach(e=>{e.addEventListener("change",t=>{const n=t.currentTarget.dataset.journalId;t.currentTarget.checked?r.selectedJournalIds.add(n):r.selectedJournalIds.delete(n),g(),p()})}),document.querySelectorAll(".js-editJournal").forEach(e=>{e.addEventListener("click",t=>{const n=t.currentTarget.dataset.journalId;R(n)})}),document.querySelectorAll(".js-toggleJournal").forEach(e=>{e.addEventListener("click",async t=>{const n=t.currentTarget.dataset.journalId,o=t.currentTarget.dataset.nextStatus;await U(n,o)})})}async function U(e,t){var n;try{await b(B,{id:e,status:Number(t)}),await h()}catch(o){const l=(n=o==null?void 0:o.data)!=null&&n.errors?w(o.data.errors):String((o==null?void 0:o.message)??o);alert(`ステータス更新に失敗しました。
${l}`)}}function R(e){const t=r.journals.find(n=>n.id===e);if(!t){alert("対象の Journal が見つかりません。");return}if(!i){alert("Bootstrap の modal が利用できません。");return}r.editingJournalId=e,J(),a.journalCreateAndEditModalLabel.textContent="雑誌の編集",a.editJournalId.value=t.id,a.editJournalCode.value=t.code,a.editJournalEn.value=t.nameEn,a.editJournalJa.value=t.nameJa,a.editJournalCategory.value=String(t.category),a.editJournalPublisher.value=t.publisher,a.editJournalUrl.value=t.url,a.editJournalProvidedBy.value=t.providedBy,a.editJournalStatus.value=t.status,i.show()}async function h(){r.loaded=!1,p(),a.loadingBox.classList.remove("d-none"),a.errorBox.classList.add("d-none"),a.errorBox.textContent="";try{const t=await fetch(L,{headers:{Accept:"application/json"}});if(!t.ok){const o=await t.text().catch(()=>"");throw new Error(`HTTP ${t.status}${o?`: ${o}`:""}`)}const n=await t.json();if(!Array.isArray(n))throw new Error("一覧データの形式が正しくありません。");r.journals=n.map(I),r.loaded=!0}catch(t){r.journals=[],a.errorBox.textContent=`雑誌一覧の取得に失敗しました（${u(String((t==null?void 0:t.message)??t))}）`,a.errorBox.classList.remove("d-none")}const e=new Set(r.journals.map(t=>t.id));r.selectedJournalIds=new Set([...r.selectedJournalIds].filter(t=>e.has(t))),y(),a.loadingBox.classList.add("d-none")}a.searchButton.addEventListener("click",()=>{r.keyword=a.keywordInput.value,r.statusFilter=a.statusFilter.value,y()});a.reloadButton.addEventListener("click",h);a.addJournalButton.addEventListener("click",()=>{if(!i){alert("Bootstrap の modal が利用できません。");return}r.editingJournalId=null,J(),a.journalCreateAndEditModalLabel.textContent="雑誌を追加",a.editJournalId.value="",a.editJournalCode.value="",a.editJournalEn.value="",a.editJournalJa.value="",a.editJournalCategory.value="0",a.editJournalPublisher.value="",a.editJournalUrl.value="",a.editJournalProvidedBy.value="",a.editJournalStatus.value="1",i.show()});a.saveJournalButton.addEventListener("click",async()=>{var o;const e=Number(a.editJournalCategory.value),t={journal_code:a.editJournalCode.value,journal_name_en:a.editJournalEn.value,journal_name_ja:a.editJournalJa.value,category:Number.isFinite(e)?e:0,publisher:a.editJournalPublisher.value,url:a.editJournalUrl.value,provided_by:a.editJournalProvidedBy.value,status:Number(a.editJournalStatus.value)},n=r.editingJournalId?`${E}/${encodeURIComponent(r.editingJournalId)}`:$;J();try{await b(n,t),await h(),i==null||i.hide()}catch(l){const d=(o=l==null?void 0:l.data)!=null&&o.errors?w(l.data.errors):"",c=String((l==null?void 0:l.message)??l);k(d||`保存に失敗しました（${c}）`)}});a.selectAllJournals.addEventListener("change",e=>{const t=x();e.currentTarget.checked?t.forEach(n=>r.selectedJournalIds.add(n)):t.forEach(n=>r.selectedJournalIds.delete(n)),y()});function M(){const e=new Date,t=n=>String(n).padStart(2,"0");return`journals_${e.getFullYear()}${t(e.getMonth()+1)}${t(e.getDate())}_${t(e.getHours())}${t(e.getMinutes())}${t(e.getSeconds())}.csv`}function P(){const e=r.journals.filter(s=>r.selectedJournalIds.has(s.id));if(a.csvDownloadButton.disabled)return;const t=["journal_code","journal_name_ja","journal_name_en","category","publisher","url","provided_by","status"],n=e.map(s=>[s.code,s.nameJa,s.nameEn,s.category,s.publisher,s.url,s.providedBy,f(s.status)]),o=[t,...n].map(s=>s.map(C).join(",")).join(`\r
`),l=new Blob([o],{type:"text/csv;charset=utf-8;"}),d=URL.createObjectURL(l),c=document.createElement("a");c.href=d,c.download=M(),document.body.appendChild(c),c.click(),c.remove(),URL.revokeObjectURL(d)}a.csvDownloadButton.addEventListener("click",P);p();g();h();
