import{D as n,e as c,L as X,l as Y,m as J,o as Q,a as Z,c as ee}from"./utils-BJXMky3_.js";const te=new Set(["mountain","urban"]),D={mountain:"▲",urban:"◎"};function F(e){return te.has(e)?e:"mountain"}function ne(e){return D[F(e)]}function R(e){if(!e||typeof e!="object")return!1;const{bounds:t,svg:a}=e;if(!t||!a)return!1;const{north:r,south:d,east:o,west:l}=t;if(![r,d,o,l].every(m=>typeof m=="number"&&Number.isFinite(m))||r<=d||o<=l||typeof a.width!="number"||typeof a.height!="number"||a.width<=0||a.height<=0)return!1;const{mapRect:i}=e;if(i!==void 0){const{x:m,y:h,width:L,height:g}=i;if(![m,h,L,g].every(p=>typeof p=="number"&&Number.isFinite(p))||L<=0||g<=0)return!1}return!0}function ae(e){const{mapRect:t,svg:a}=e;return t&&typeof t.x=="number"&&typeof t.y=="number"&&typeof t.width=="number"&&typeof t.height=="number"&&t.width>0&&t.height>0?t:{x:0,y:0,width:a.width,height:a.height}}function j(e,t,a){const{bounds:r}=a;if(e<r.south||e>r.north||t<r.west||t>r.east)return null;const d=ae(a),o=d.x+(t-r.west)/(r.east-r.west)*d.width,l=d.y+(r.north-e)/(r.north-r.south)*d.height;return{x:o,y:l}}function re(e){const t=e.match(/viewBox="([^"]+)"/);if(!t)return null;const a=t[1].trim().split(/\s+/).map(Number);return a.length!==4||a.some(r=>!Number.isFinite(r))?null:{width:a[2],height:a[3]}}async function se(e){if(!(e!=null&&e.map_file_stem)||!(e!=null&&e.map_shapes_id))return null;const t=typeof e.maps_url=="string"&&e.maps_url.length>0?e.maps_url:"./maps",a=await fetch(`${t}/${e.map_file_stem}.svg`);if(!a.ok)return null;const r=await a.text(),o=new DOMParser().parseFromString(r,"image/svg+xml");let l=o.getElementById(e.map_shapes_id);if(l||(l=o.querySelector('g[id$="-map-shapes"]')),!l)return null;const i=re(r);return{shapeMarkup:new XMLSerializer().serializeToString(l),viewWidth:(i==null?void 0:i.width)??null,viewHeight:(i==null?void 0:i.height)??null}}function de({shapeMarkup:e,georef:t,viewWidth:a,viewHeight:r,lat:d,lon:o,pattern:l,label:i}){if(!e||!R(t))return null;const m=a??t.svg.width,h=r??t.svg.height,L=F(l),g=D[L],p=j(d,o,t);let $="";if(p){const A=p.x.toFixed(2),W=p.y.toFixed(2),M=String(i??"").trim(),q=-32;$=`
      <text class="landmark-preview-marker landmark-preview-marker-${L}" x="${A}" y="${W}" text-anchor="middle" dominant-baseline="central">${g}</text>
    `,M&&($+=`
        <text class="landmark-preview-label" x="${A}" y="${(p.y+q).toFixed(2)}" text-anchor="middle">${oe(M)}</text>
      `)}return`
    <style>
      .landmark-preview-map { stroke: #333; stroke-width: 2; fill: #eeeeee; }
      .landmark-preview-marker { font-family: sans-serif; fill: #c0392b; stroke: #fff; stroke-width: 3; paint-order: stroke fill; }
      .landmark-preview-marker-mountain { font-size: 28px; }
      .landmark-preview-marker-urban { font-size: 34px; }
      .landmark-preview-label { font-family: sans-serif; font-size: 16px; fill: #333; }
    </style>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${m} ${h}" width="100%" height="100%" preserveAspectRatio="xMidYMid meet">
      <g class="landmark-preview-map">${e}</g>
      ${$}
    </svg>
  `}function oe(e){return String(e).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;")}const k={mapAssets:null,mapAssetsPromise:null};function ie(){return globalThis.landmarkMapConfig??null}function le(){return globalThis.landmarkGeoref??null}async function ce(){if(k.mapAssets)return k.mapAssets;if(!k.mapAssetsPromise){const e=ie();k.mapAssetsPromise=se(e).then(t=>(k.mapAssets=t,t))}return k.mapAssetsPromise}async function ue(e,{lat:t,lon:a,pattern:r,label:d}){if(!e)return;const o=le();if(!R(o)){e.innerHTML='<div class="text-body-secondary small p-3">地図データを読み込めません。</div>';return}const l=await ce();if(!(l!=null&&l.shapeMarkup)){e.innerHTML='<div class="text-body-secondary small p-3">地図SVGを読み込めません。</div>';return}if(!Number.isFinite(t)||!Number.isFinite(a)){e.innerHTML=`
      <div class="landmark-map-preview-canvas text-body-secondary small p-3">緯度・経度を入力するとプレビューが表示されます。</div>
    `;return}const i=de({shapeMarkup:l.shapeMarkup,georef:o,viewWidth:l.viewWidth,viewHeight:l.viewHeight,lat:t,lon:a,pattern:r,label:d});if(!i){e.innerHTML='<div class="text-body-secondary small p-3">プレビューを生成できません。</div>';return}const h=j(t,a,o)===null?'<div class="text-danger small px-2 py-1 border-top">入力座標が地図範囲外のため、アイコンは表示されません。</div>':"";e.innerHTML=`
    <div class="landmark-map-preview-canvas">${i}</div>
    ${h}
  `}const f=globalThis.landmarkGeorefBounds??null,w=globalThis.landmarkCanManage===!0;let b=null;const s={landmarks:[],loaded:!1,keyword:"",selectedIds:new Set,editingId:null},u=typeof bootstrap<"u"?new bootstrap.Modal(n.landmarkCreateAndEditModalElement):null;function O(){return document.getElementById("deleteLandmarkButton")}function E(){const e=O();e&&(e.hidden=!s.editingId)}function S(){const e=!!s.editingId;n.editLandmarkCode.disabled=e;const t=document.getElementById("landmarkCodeHint");t&&(t.textContent=e?"":"半角16文字まで",t.hidden=e);const a=n.editLandmarkCode.closest(".landmark-field-code");a&&(e?a.setAttribute("title","コードは登録後に変更できません。"):a.removeAttribute("title"))}function me(){return document.getElementById("landmarkMapPreview")}function pe(){const e=Number(n.editLandmarkLat.value),t=Number(n.editLandmarkLon.value);return{lat:Number.isFinite(e)?e:NaN,lon:Number.isFinite(t)?t:NaN,pattern:n.editLandmarkPattern.value,label:n.editLandmarkLabel.value.trim()}}function T(){b&&clearTimeout(b),b=setTimeout(()=>{b=null,H()},150)}async function H(){const e=me();e&&await ue(e,pe())}function fe(){[n.editLandmarkLat,n.editLandmarkLon,n.editLandmarkLabel,n.editLandmarkPattern].forEach(t=>{t==null||t.addEventListener("input",T),t==null||t.addEventListener("change",T)})}function ke(){const e=n.landmarkBoundsHint;if(!f){e.textContent="地図表示範囲が未設定のため、緯度・経度は手入力で確認してください。";return}const{north:t,south:a,east:r,west:d}=f;n.editLandmarkLat.min=String(a),n.editLandmarkLat.max=String(t),n.editLandmarkLon.min=String(d),n.editLandmarkLon.max=String(r),e.textContent=`参考範囲 — 緯度 ${a} 〜 ${t} / 経度 ${d} 〜 ${r}（地図プレビューで位置を確認できます）`}function U(e,t){return f?e<f.south||e>f.north||t<f.west||t>f.east:!1}async function G(e,t){const a=new FormData;Object.entries(t).forEach(([d,o])=>{a.append(d,o??"")});const r=await fetch(e,{method:"POST",credentials:"same-origin",headers:{"X-CSRF-TOKEN":ee(),Accept:"application/json"},body:a});if(!r.ok){if((r.headers.get("content-type")??"").includes("application/json")){const l=await r.json().catch(()=>null),i=new Error(`HTTP ${r.status}`);throw i.data=l,i}const o=await r.text().catch(()=>"");throw new Error(`HTTP ${r.status}${o?`: ${o}`:""}`)}return r.json().catch(()=>({}))}function he(e){n.landmarkEditErrorBox.textContent=e,n.landmarkEditErrorBox.classList.remove("d-none")}function I(){n.landmarkEditErrorBox.textContent="",n.landmarkEditErrorBox.classList.add("d-none")}function Le(e){if(!e||typeof e!="object")return"";const t=[];return Object.entries(e).forEach(([a,r])=>{(Array.isArray(r)?r:[String(r)]).forEach(o=>t.push(`${a}: ${o}`))}),t.join(`
`)}function ve(e){return{id:String(e.id??""),code:String(e.code??""),label:String(e.label??""),lat:Number(e.lat??0),lon:Number(e.lon??0),pattern:String(e.pattern??"mountain"),sortOrder:Number(e.sort_order??0)}}function K(){const e=s.keyword.trim().toLowerCase();return s.landmarks.filter(t=>e===""?!0:t.code.toLowerCase().includes(e)||t.label.toLowerCase().includes(e))}function z(){return K().map(e=>e.id)}function y(){const e=z();if(e.length===0){n.selectAllLandmarks.checked=!1,n.selectAllLandmarks.indeterminate=!1,n.selectAllLandmarks.disabled=!0;return}n.selectAllLandmarks.disabled=!1;const t=e.filter(a=>s.selectedIds.has(a)).length;n.selectAllLandmarks.checked=t===e.length,n.selectAllLandmarks.indeterminate=t>0&&t<e.length}function v(){const e=s.selectedIds.size;n.csvDownloadButton.disabled=!s.loaded||s.landmarks.length>0&&e===0,n.csvDownloadButton.textContent=e===0?"CSVダウンロード":`CSVダウンロード（${e}件）`}function we(e){const t=Number.isFinite(e.lat)?e.lat.toFixed(6):"—",a=Number.isFinite(e.lon)?e.lon.toFixed(6):"—",d=U(e.lat,e.lon)?'<div class="text-danger small">範囲外の可能性</div>':"";return`
    <div class="small font-monospace">${c(t)}<br>${c(a)}</div>
    ${d}
  `}function B(){const e=K();if(n.countPill.textContent=`${e.length} records`,e.length===0){n.landmarkTableBody.innerHTML="",n.tableWrap.classList.add("d-none"),n.emptyBox.classList.remove("d-none"),y(),v();return}n.emptyBox.classList.add("d-none"),n.tableWrap.classList.remove("d-none"),n.landmarkTableBody.innerHTML=e.map(t=>{const a=s.selectedIds.has(t.id),r=ne(t.pattern);return`
      <tr>
        <td class="px-2 py-2 text-center">
          <input
            type="checkbox"
            class="form-check-input mt-0 rowCheckbox js-selectLandmark"
            data-landmark-id="${c(t.id)}"
            aria-label="地点を選択"
            ${a?"checked":""}>
        </td>

        <td class="px-3 py-2 text-nowrap">
          <code>${c(t.code)}</code>
        </td>

        <td class="px-3 py-2">
          <span class="fw-semibold">${c(t.label)}</span>
        </td>

        <td class="px-3 py-2 text-nowrap">
          ${we(t)}
        </td>

        <td class="px-3 py-2 text-nowrap text-center fs-5">
          ${c(r)}
        </td>

        <td class="px-3 py-2 text-nowrap">
          ${c(String(t.sortOrder))}
        </td>

        <td class="px-3 py-2 text-end">
          ${w?`
          <div class="actionIcons">
            <button
              type="button"
              class="actionButton text-secondary js-editLandmark"
              data-landmark-id="${c(t.id)}"
              title="編集"
            >
              <i class="bi bi-pencil"></i>
              <span class="actionLabel">編集</span>
            </button>
            <button
              type="button"
              class="actionButton text-danger js-deleteLandmark"
              data-landmark-id="${c(t.id)}"
              title="削除"
            >
              <i class="bi bi-trash"></i>
              <span class="actionLabel">削除</span>
            </button>
          </div>`:""}
        </td>
      </tr>
    `}).join(""),ge(),y(),v()}function ge(){document.querySelectorAll(".js-selectLandmark").forEach(e=>{e.addEventListener("change",t=>{const a=t.currentTarget.dataset.landmarkId;t.currentTarget.checked?s.selectedIds.add(a):s.selectedIds.delete(a),y(),v()})}),document.querySelectorAll(".js-editLandmark").forEach(e=>{e.addEventListener("click",t=>{be(t.currentTarget.dataset.landmarkId)})}),document.querySelectorAll(".js-deleteLandmark").forEach(e=>{e.addEventListener("click",t=>{const a=t.currentTarget.dataset.landmarkId;a&&V(a)})})}async function V(e){if(!w)return;const t=s.landmarks.find(d=>d.id===e),a=t?`（${t.label}）`:"";if(window.confirm(`この地点を削除しますか？${a}`))try{await G(`${Q}/${encodeURIComponent(e)}`,{}),s.selectedIds.delete(String(e)),await x(),s.editingId===e&&(s.editingId=null,u==null||u.hide())}catch(d){alert(`削除に失敗しました（${String((d==null?void 0:d.message)??d)}）`)}}async function x(){s.loaded=!1,v(),n.loadingBox.classList.remove("d-none"),n.errorBox.classList.add("d-none"),n.errorBox.textContent="";try{const t=await fetch(X,{headers:{Accept:"application/json"}});if(!t.ok){const r=await t.text().catch(()=>"");throw new Error(`HTTP ${t.status}${r?`: ${r}`:""}`)}const a=await t.json();if(!Array.isArray(a))throw new Error("一覧データの形式が正しくありません。");s.landmarks=a.map(ve),s.loaded=!0}catch(t){s.landmarks=[],n.errorBox.textContent=`地点一覧の取得に失敗しました（${c(String((t==null?void 0:t.message)??t))}）`,n.errorBox.classList.remove("d-none")}const e=new Set(s.landmarks.map(t=>t.id));s.selectedIds=new Set([...s.selectedIds].filter(t=>e.has(t))),B(),n.loadingBox.classList.add("d-none")}function be(e){const t=s.landmarks.find(a=>a.id===e);if(!t){alert("対象の地点が見つかりません。");return}if(!u){alert("Bootstrap の modal が利用できません。");return}s.editingId=e,I(),n.landmarkCreateAndEditModalLabel.textContent="地点の編集",n.editLandmarkId.value=t.id,n.editLandmarkCode.value=t.code,n.editLandmarkLabel.value=t.label,n.editLandmarkLat.value=String(t.lat),n.editLandmarkLon.value=String(t.lon),n.editLandmarkPattern.value=t.pattern,n.editLandmarkSortOrder.value=String(t.sortOrder),E(),S(),u.show()}async function ye(){var d;if(!w)return;const e=Number(n.editLandmarkLat.value),t=Number(n.editLandmarkLon.value);if(U(e,t)&&!window.confirm(`入力した緯度・経度が地図の参考表示範囲外です。
このまま保存しますか？`))return;const a={label:n.editLandmarkLabel.value.trim(),lat:n.editLandmarkLat.value,lon:n.editLandmarkLon.value,pattern:n.editLandmarkPattern.value,sort_order:n.editLandmarkSortOrder.value};s.editingId||(a.code=n.editLandmarkCode.value.trim());const r=s.editingId?`${Y}/${encodeURIComponent(s.editingId)}`:J;I();try{await G(r,a),await x(),u==null||u.hide()}catch(o){const l=(d=o==null?void 0:o.data)!=null&&d.errors?Le(o.data.errors):"",i=String((o==null?void 0:o.message)??o);he(l||`保存に失敗しました（${i}）`)}}function xe(){const e=new Date,t=a=>String(a).padStart(2,"0");return`landmarks_${e.getFullYear()}${t(e.getMonth()+1)}${t(e.getDate())}_${t(e.getHours())}${t(e.getMinutes())}${t(e.getSeconds())}.csv`}function $e(){const e=s.landmarks.filter(i=>s.selectedIds.has(i.id));if(n.csvDownloadButton.disabled)return;const t=["code","label","lat","lon","pattern","sort_order"],a=e.map(i=>[i.code,i.label,i.lat,i.lon,i.pattern,i.sortOrder]),r=[t,...a].map(i=>i.map(Z).join(",")).join(`\r
`),d=new Blob([r],{type:"text/csv;charset=utf-8;"}),o=URL.createObjectURL(d),l=document.createElement("a");l.href=o,l.download=xe(),document.body.appendChild(l),l.click(),l.remove(),URL.revokeObjectURL(o)}n.searchButton.addEventListener("click",()=>{s.keyword=n.keywordInput.value,B()});n.reloadButton.addEventListener("click",x);n.addLandmarkButton.addEventListener("click",()=>{if(w){if(!u){alert("Bootstrap の modal が利用できません。");return}s.editingId=null,I(),n.landmarkCreateAndEditModalLabel.textContent="地点を追加",n.editLandmarkId.value="",n.editLandmarkCode.value="",n.editLandmarkLabel.value="",n.editLandmarkLat.value="",n.editLandmarkLon.value="",n.editLandmarkPattern.value="mountain",n.editLandmarkSortOrder.value="",E(),S(),u.show()}});n.saveLandmarkButton.addEventListener("click",ye);var C;(C=O())==null||C.addEventListener("click",()=>{s.editingId&&V(s.editingId)});var N;(N=n.landmarkCreateAndEditModalElement)==null||N.addEventListener("shown.bs.modal",()=>{E(),S(),H()});n.selectAllLandmarks.addEventListener("change",e=>{const t=z();e.currentTarget.checked?t.forEach(a=>s.selectedIds.add(a)):t.forEach(a=>s.selectedIds.delete(a)),B()});n.csvDownloadButton.addEventListener("click",$e);var P;(P=n.csvImportButton)==null||P.addEventListener("click",e=>{e.preventDefault(),alert("CSV取込は未対応です。")});var _;(_=n.csvImportInput)==null||_.addEventListener("click",e=>{e.preventDefault()});!w&&n.addLandmarkButton&&(n.addLandmarkButton.hidden=!0);ke();fe();v();y();x();
