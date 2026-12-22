const n={get orderList(){return document.getElementById("orderList")},get familyList(){return document.getElementById("familyList")},get speciesList(){return document.getElementById("speciesList")},get KeywordSearchBtn(){return document.getElementById("keyword_search_btn")},get selectOrder(){return document.getElementById("select_order_id")},get selectFamily(){return document.getElementById("select_family_id")},get selectSpecies(){return document.getElementById("select_species_id")},get inputOrder(){return document.getElementById("input_order_id")},get inputFamily(){return document.getElementById("input_family_id")},get inputSpecies(){return document.getElementById("input_species_id")},get sepOrderFamily(){return document.getElementById("sep_order_family")},get sepFamilySpecies(){return document.getElementById("sep_family_species")},get keyword(){return document.getElementById("keyword")}};function N(e){return new Promise(t=>{const i=document.getElementById(e);if(i)return t(i);const a=new MutationObserver(()=>{const m=document.getElementById(e);m&&(a.disconnect(),t(m))});a.observe(document.body,{childList:!0,subtree:!0})})}const S={getOrders(){return fetch("../master/order/show_enabled").then(e=>e.json())},getFamilies(e){return fetch(`../master/family/show?order_id=${e}`).then(t=>t.json())},getSpeciesByFamily(e){return fetch(`../master/species/show?family_id=${e}`).then(t=>t.json())},getSpeciesByKeyword(e){return fetch(`../master/species/show?keyword=${encodeURIComponent(e)}`).then(t=>t.json())}};function F(e){n.selectSpecies.innerText="",n.selectSpecies.dataset.speciesId="",n.inputSpecies.value="",n.speciesList.innerHTML="",n.selectSpecies.hidden=!0,S.getSpeciesByFamily(e).then(k)}function j(e){if(!e){n.speciesList.innerHTML="",alert("キーワードを入力してください。");return}C(),S.getSpeciesByKeyword(e).then(k)}function H(e,t,i,a){const m=n.speciesList;n.selectSpecies.dataset.speciesId=e,m.innerHTML="",n.selectSpecies.innerText=`${t}　${i}`,n.inputSpecies.value=e,n.selectSpecies.hidden=!1,n.selectSpecies.classList.toggle("text-danger",!a)}function k(e){n.speciesList.innerHTML=e.map(t=>`
    <div class="col-6 col-md-4">
      <div class="p-1 rounded-2 text-bg-secondary speciesBtn"
           data-id="${t.id}"
           data-ja="${t.species_ja}"
           data-en="${t.species}"
           data-exists="${t.exists_in_records}">
        ${t.species_ja}<br>${t.species}
      </div>
    </div>
  `).join("")}function C(){n.orderList.innerHTML="",n.familyList.innerHTML=""}function A(e){n.selectFamily.innerText="",n.selectFamily.dataset.familyId="",n.inputFamily.value="",n.selectSpecies.innerText="",n.selectSpecies.dataset.speciesId="",n.inputSpecies.value="",n.familyList.innerHTML="",n.speciesList.innerHTML="",n.selectFamily.hidden=!0,n.selectSpecies.hidden=!0,S.getFamilies(e).then(t=>{n.familyList.innerHTML=t.map(i=>`
      <div class="col-6 col-md-4">
        <div class="p-1 rounded-2 text-bg-secondary familyBtn"
             data-id="${i.id}"
             data-ja="${i.family_ja}"
             data-en="${i.family}">
          ${i.family_ja}<br>${i.family}
        </div>
      </div>
    `).join("")})}function q(e,t,i){n.selectFamily.innerText=`${t}　${i}`,n.selectFamily.dataset.familyId=e,n.selectFamily.dataset.familyJa=t,n.selectFamily.dataset.familyEn=i,n.inputFamily.value=e,n.selectFamily.hidden=!1,n.selectSpecies.hidden=!0;const a=n.familyList;a.innerHTML="",F(e)}const M="199900",T=new Set(["詳細不明","地名不明","地点不明"]);function $(e){const t=String((e==null?void 0:e.municipality_code)??""),i=(e==null?void 0:e.municipality_ja)??"";return t===M||T.has(i)}function O(e,t){t.forEach(i=>{i!==e&&(i.checked=!1)})}function R(e){const t=document.createElement("div");return t.innerHTML=`
    <hr>
    <div class="d-flex flex-wrap align-items-center gap-3">
      <div class="form-check">
        <input class="form-check-input"
              type="radio"
              name="is_collected"
              id="recordRadio"
              value="1"
              form="registerRecord"
              ${e===1?"checked":""}>
        <label class="form-check-label" for="recordRadio">採集記録</label>
      </div>
      <div class="form-check">
        <input class="form-check-input"
              type="radio"
              name="is_collected"
              id="otherRadio"
              value="0"
              form="registerRecord"
              ${e===0?"checked":""}>
        <label class="form-check-label" for="otherRadio">その他</label>
      </div>
      <div class="flex-grow-1">
        <input class="form-control"
              type="text"
              id="additionalInput"
              placeholder="その他の詳細">
      </div>
    </div>
  `,t}function U(e={}){var _;const{defaultOnlySelected:t=!1}=e,i=document.getElementById("municipalities_input");if(!i)return;const a=JSON.parse(i.dataset.municipalities||"[]"),m=JSON.parse(i.dataset.recorded||"[]"),s=new Set(m.map(String)),g=JSON.parse(i.dataset.isCollected||"null");i.innerHTML="",i.classList.add("municipalitiesRoot");const p=document.createElement("div");p.className="municipalitiesToolbar d-flex flex-wrap align-items-center gap-2 mb-2",p.innerHTML=`
    <input
      type="search"
      class="form-control form-control-sm"
      id="municipalitySearch"
      placeholder="市町村を検索"
      style="max-width: 260px;"
    >
    <div class="form-check ms-1">
      <input class="form-check-input" type="checkbox" id="municipalityOnlySelected">
      <label class="form-check-label small" for="municipalityOnlySelected">選択中のみ</label>
    </div>
    <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" id="municipalityClearAll">
      全解除
    </button>
  `;const l=document.createElement("div");l.id="municipalityList",l.className="municipalitiesList";const y=document.createDocumentFragment();a.forEach(c=>{const f=$(c),E=`btn-check-${c.municipality_code}`,r=document.createElement("span");r.className="municipalityItem";const u=document.createElement("input");u.type="checkbox",u.className="btn-check",u.id=E,u.name="municipality_ids_array[]",u.value=c.municipality_code,u.autocomplete="off",u.setAttribute("form","registerRecord"),f&&(u.dataset.unknown="true"),s.has(String(c.municipality_code))&&(u.checked=!0);const h=document.createElement("label");h.className="btn btn-outline-primary btn-sm municipalityLabel",h.htmlFor=E,h.style.letterSpacing="0",h.textContent=c.municipality_ja,r.dataset.label=c.municipality_ja,r.dataset.labelEn=c.municipality_en??"",r.dataset.code=String(c.municipality_code??""),r.appendChild(u),r.appendChild(h),y.appendChild(r)});const L=R(g);if(l.appendChild(y),i.appendChild(p),i.appendChild(l),i.appendChild(L),!document.getElementById("municipalitiesStyle")){const c=document.createElement("style");c.id="municipalitiesStyle",c.textContent=`
      .municipalitiesList{
        display:grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: .4rem .4rem;
        padding: .25rem;
        border-radius: .25rem;
      }
      /* 検索中だけスクロール枠にする */
      .municipalitiesRoot.isSearching .municipalitiesList{
        max-height: 320px;
        overflow:auto;
      }
      .municipalityItem{ display:block; }
      .municipalityLabel{
        width: 100%;
        text-align: left;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }
    `,document.head.appendChild(c)}const d=document.getElementById("municipalitySearch"),o=document.getElementById("municipalityOnlySelected");function b(){const f=((d==null?void 0:d.value)??"").trim().toLowerCase(),E=!!(o!=null&&o.checked);i.classList.toggle("isSearching",f!==""),i.querySelectorAll(".municipalityItem").forEach(r=>{const u=(r.dataset.label??"").toLowerCase(),h=(r.dataset.labelEn??"").toLowerCase(),w=(r.dataset.code??"").toLowerCase(),v=r.querySelector('input[type="checkbox"]'),B=!!(v!=null&&v.checked),I=f===""||u.startsWith(f)||h.startsWith(f)||w.startsWith(f),x=!E||B;r.style.display=I&&x?"":"none"})}d==null||d.addEventListener("input",b),o==null||o.addEventListener("change",b),t&&o&&(o.checked=!0),(_=document.getElementById("municipalityClearAll"))==null||_.addEventListener("click",()=>{i.querySelectorAll('input[name="municipality_ids_array[]"]').forEach(c=>{c.checked=!1,c.dispatchEvent(new Event("change",{bubbles:!0}))}),b()}),b()}function D({unknownSelector:e='input[data-unknown="true"]',checkboxName:t="municipality_ids_array[]",recordRadioId:i="recordRadio",otherRadioId:a="otherRadio",additionalInputId:m="additionalInput"}={}){const s=document.querySelector(e),g=document.querySelectorAll(`input[name="${t}"]`),p=document.getElementById(i),l=document.getElementById(a),y=document.getElementById(m);if(!p||!l||!y){console.warn("[setupMunicipalityCheckboxBehavior] 採集記録ラジオ等が見つかりません");return}function L(){p.disabled=!0,l.disabled=!1,l.checked=!0,y.disabled=!1}function d(){if(l.checked){y.disabled=!1;return}y.disabled=!0,y.value=""}!p.checked&&!l.checked&&(p.checked=!0),d(),s&&s.addEventListener("change",()=>{s.checked&&(O(s,g),L(),d())}),g.forEach(o=>{s&&o===s||o.addEventListener("change",()=>{o.checked&&(s&&(s.checked=!1),p.disabled=!1,l.disabled=!1,d())})}),p.addEventListener("change",()=>{p.checked&&d()}),l.addEventListener("change",()=>{l.checked&&d()})}function K(){const e=document.getElementById("registerRecord"),t=document.getElementById("submitBtn"),i=document.getElementById("deleteBtn");if(!e||!t||!i){console.warn("[setupRecordForm] フォーム要素が見つかりません");return}t.addEventListener("click",a=>{if(a.preventDefault(),!n.inputSpecies.value)return;const m=document.getElementById("literature_id"),s=document.getElementById("literaturePickerError");if(m&&!m.value){s&&(s.hidden=!1);return}typeof window.municipality_ids_array<"u"&&window.municipality_ids_array.length>=1||(e.action="",e.submit())}),i.addEventListener("click",a=>{a.preventDefault(),confirm("本当に削除しますか？")&&n.inputSpecies.value&&(e.action="delete",alert("削除しました。"),e.submit())})}export{n as D,K as a,q as b,H as c,A as d,S as e,F as f,U as i,j as o,D as s,N as w};
