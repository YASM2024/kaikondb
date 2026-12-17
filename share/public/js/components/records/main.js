// js/components/records/main.js
import { drawMapFromJson } from './drawMap.js';
import { handleSpeciesPhotoAdmin, resetSpeciesPhotoAdmin } from './species-photo-link.js';
import { renderSpeciesPhotoViewer } from './species-photo-render.js';

const formatter = new Intl.NumberFormat('ja-JP');

// DOM 要素をまとめる
export const DOM = {
  modal: document.getElementById('ModalItemDetail'),
  keyword: document.getElementById('keyword'),
};

const orderList = document.getElementById('order-list');
const results = document.getElementById('app');
const heading = document.getElementById('inventory-heading');
const status = document.getElementById('inventory-status');
let pending;

function resetSearch() {
  pending?.abort();
  heading.textContent = '分類から探す';
  status.textContent = '';
  orderList.hidden = false;
  results.hidden = true;
}

function pathButton(label, action) {
  const button = document.createElement('button');
  button.type = 'button';
  button.className = 'btn btn-link btn-sm p-0 text-decoration-none';
  button.textContent = label;
  button.addEventListener('click', action);
  return button;
}

function renderResults(json, query) {
  const { order, family, keyword, data, total } = json;
  const families = query.category === 'order';
  const orderName = order.order_ja || order.order;
  const familyName = family.family_ja || family.family;
  heading.textContent = keyword ? '検索結果' : families ? orderName + 'の科一覧' : familyName + 'の種一覧';

  const path = document.getElementById('inventory-path');
  path.replaceChildren(pathButton('目一覧', () => DOM.keyword.form.reset()), '›');
  if (keyword) {
    path.append('「' + keyword + '」' + (total ? 'で' + formatter.format(total) + '件がヒットしました。' : 'に一致する種はありませんでした。'));
  } else if (families) {
    path.append(orderName);
  } else {
    path.append(pathButton(orderName, () => searchPage({ category: 'order', code: order.id })), '›', familyName);
  }

  const list = document.getElementById('taxon-list');
  list.classList.toggle('species-list', !families);
  list.hidden = !data.length;
  list.innerHTML = `
    <div class="taxon-row taxon-head">
      <div class="taxon-names">${families ? '科<span>Family</span>' : '和名<span>学名</span>'}</div>
      ${families ? '<span class="text-end">種数</span>' : ''}
    </div>`;
  for (const item of data) {
    const row = document.createElement('button');
    row.type = 'button';
    row.className = 'taxon-row';
    row.innerHTML = `
      <span class="taxon-names">
        <strong class="text-primary"></strong>
        <span class="text-secondary"></span>
      </span>
      ${families ? '<span class="text-end"></span>' : ''}
      <i class="bi bi-chevron-right text-secondary small" aria-hidden="true"></i>`;
    row.querySelector('strong').textContent = (families ? item.family_ja : item.species_ja) || '—';
    const latin = row.querySelector('.taxon-names span');
    latin.textContent = families ? item.family : item.species;
    if (families) {
      row.querySelector('.text-end').textContent = formatter.format(item.count);
      row.addEventListener('click', () => searchPage({ category: 'family', code: item.code }));
    } else {
      latin.classList.add('fst-italic');
      row.dataset.bsToggle = 'modal';
      row.dataset.bsTarget = '#ModalItemDetail';
      row.dataset.bsWhatever = item.random_key;
    }
    list.append(row);
  }

  if (families) {
    // The order total includes families on every page.
    const orderRow = orderList.querySelector(`[data-order-id="${order.id}"]`);
    if (orderRow) {
      list.insertAdjacentHTML('beforeend', `
        <div class="taxon-row fw-semibold"><span>合計</span>
          <span class="text-end">${formatter.format(orderRow.dataset.count)}</span>
        </div>`);
    }
  }
  const pagination = new Pagination(json);
  pagination.onPageChange = page => searchPage(query, page);
  pagination.renderLinks();
  pagination.renderMessage();
  document.getElementById('number_of_show').hidden = json.last_page <= 1;
  orderList.hidden = true;
  results.hidden = false;
}

async function searchPage(query, page = 1) {
  pending?.abort();
  const request = new AbortController();
  pending = request;
  status.textContent = '検索中…';
  try {
    const params = new URLSearchParams({ ...query, page });
    const response = await fetch(window.homeUrl + '/species/search?' + params, { signal: request.signal });
    if (!response.ok) throw new Error('HTTP ' + response.status);
    const json = await response.json();
    if (request.signal.aborted) return;
    renderResults(json, query);
    status.textContent = '';
  } catch (error) {
    if (request.signal.aborted) return;
    status.textContent = '検索できませんでした。もう一度お試しください。';
    console.error(error);
  }
}

// 関数
export function formatPlaceNames(namesArray) {
  return namesArray.join(', ');
}

const UNKNOWN_MUNICIPALITY_CODE = '199900';
/** モーダル分布情報での表示名（DB の「詳細不明」等はここに正規化） */
const UNKNOWN_MUNICIPALITY_DISPLAY = '地点不明';
const UNKNOWN_MUNICIPALITY_ALIASES = new Set(['詳細不明', '地名不明', UNKNOWN_MUNICIPALITY_DISPLAY]);

function splitPlaces(raw) {
  return (raw || '').split(/[;；]/).map(s => s.trim()).filter(Boolean);
}

function normalizePlaceName(name) {
  if (!name) return '';
  return UNKNOWN_MUNICIPALITY_ALIASES.has(name) ? UNKNOWN_MUNICIPALITY_DISPLAY : name;
}

function isUnknownPlaceName(name) {
  return name === UNKNOWN_MUNICIPALITY_DISPLAY;
}

/** names / codes を index で対応づけた { name, code } の配列 */
function placePairsFromRecord(namesRaw, codesRaw) {
  const names = splitPlaces(namesRaw);
  const codes = splitPlaces(codesRaw);
  const len = Math.max(names.length, codes.length);
  const pairs = [];

  for (let i = 0; i < len; i++) {
    let name = normalizePlaceName(names[i] || '');
    const code = codes[i];
    if (!name && code === UNKNOWN_MUNICIPALITY_CODE) {
      name = UNKNOWN_MUNICIPALITY_DISPLAY;
    }
    if (name || code) {
      pairs.push({ name, code });
    }
  }

  codes.forEach(code => {
    if (code === UNKNOWN_MUNICIPALITY_CODE && !pairs.some(p => isUnknownPlaceName(p.name))) {
      pairs.push({ name: UNKNOWN_MUNICIPALITY_DISPLAY, code });
    }
  });

  return pairs;
}

function placeNamesFromRecord(namesRaw, codesRaw) {
  return placePairsFromRecord(namesRaw, codesRaw)
    .map(p => p.name)
    .filter(Boolean);
}

// イベント登録
DOM.modal?.addEventListener('show.bs.modal', event => {
    const button1 = event.relatedTarget;
    if (!button1) {
      return;
    }

    renderSpeciesPhotoViewer([], '');
    resetSpeciesPhotoAdmin();

    const speciesKey = button1.getAttribute('data-bs-whatever');
    if (!speciesKey) {
      return;
    }

    const url2 = `./species/${encodeURIComponent(speciesKey)}/show`;
    fetch(url2)
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        return response.json();
      })
      .then(function (data) {
          let edit_icon = ''
          if( window.authenticated ) {
              edit_icon = '<i class="bi bi-pencil-square text-primary"></i>';
          }
          
          const species_id = data.species.species_id;
          species_ja.innerHTML = data.species.species_ja;
          species_en.innerText = data.species.species;

          if (!handleSpeciesPhotoAdmin(data)) {
            renderSpeciesPhotoViewer(data.photos, data.species.species_ja);
          }

          // 1-1. 全体の collections の names と codes を収集
          const allCollectionNames = new Set();
          const allCollectionCodes = new Set();

          data.literatures.forEach(literature => {
            const namesRaw = literature.records?.collections?.names || '';
            const codesRaw = literature.records?.collections?.codes || '';

            placeNamesFromRecord(namesRaw, codesRaw).forEach(n => allCollectionNames.add(n));
            splitPlaces(codesRaw).forEach(c => allCollectionCodes.add(c));
          });

          // 1-2. 各 literature の observations から collections に含まれるものを除去
          data.literatures = data.literatures.map(literature => {
            
            const obsNamesRaw = literature.records?.observations?.names || '';
            const obsCodesRaw = literature.records?.observations?.codes || '';

            const filteredObsPairs = placePairsFromRecord(obsNamesRaw, obsCodesRaw).filter(({ name, code }) => {
              if (name && allCollectionNames.has(name)) return false;
              if (code && allCollectionCodes.has(code)) return false;
              return true;
            });

            literature.records.observations.names = filteredObsPairs
              .map(p => p.name)
              .filter(Boolean)
              .join(';');
            literature.records.observations.codes = filteredObsPairs
              .map(p => p.code)
              .filter(Boolean)
              .join(';');

            return literature;
          })
          // 1-3. collections と observations の両方が空なら除外
          .filter(literature => {
            const obsEmpty = placePairsFromRecord(
              literature.records?.observations?.names,
              literature.records?.observations?.codes
            ).length === 0;
            const colEmpty = placePairsFromRecord(
              literature.records?.collections?.names,
              literature.records?.collections?.codes
            ).length === 0;
            return !(obsEmpty && colEmpty);
          });


          // 2. 分布情報の生成
          const placeToIndices = new Map(); // 地名 → [literature番号]

          data.literatures.forEach((literature, index) => {
            const literatureIndex = index + 1; // 1-based

            const allNames = [
              ...placeNamesFromRecord(
                literature.records?.collections?.names,
                literature.records?.collections?.codes
              ),
              ...placeNamesFromRecord(
                literature.records?.observations?.names,
                literature.records?.observations?.codes
              ),
            ];

            allNames.forEach(name => {
              if (!placeToIndices.has(name)) {
                placeToIndices.set(name, []);
              }
              if (!placeToIndices.get(name).includes(literatureIndex)) {
                placeToIndices.get(name).push(literatureIndex);
              }
            });
          });

          // 表示用地名を生成（sup付き）
          const formattedPlaceMap = new Map();
          for (const [place, indices] of placeToIndices.entries()) {
            const indexText = indices.map(i => `${i})`).join('');
            formattedPlaceMap.set(place, `${place}<sup>${indexText}</sup>`);
          }

          // collections と observations を分けて表示
          const collectionNamesRaw = data.literatures.flatMap(literature =>
            placeNamesFromRecord(
              literature.records?.collections?.names,
              literature.records?.collections?.codes
            )
          );

          const observationNamesRaw = data.literatures.flatMap(literature =>
            placeNamesFromRecord(
              literature.records?.observations?.names,
              literature.records?.observations?.codes
            )
          );

          const formatPlaceLabel = (name, formattedPlaceMap) =>
            formattedPlaceMap.get(name) ?? name;

          const collectionSet = new Set(collectionNamesRaw);
          const filteredObservations = observationNamesRaw.filter(n => n && !collectionSet.has(n));

          // 重複を除いて表示用に整形
          const collectionText = Array.from(new Set(collectionNamesRaw))
            .map(name => formatPlaceLabel(name, formattedPlaceMap))
            .filter(Boolean)
            .join(';');

          const observationsText = filteredObservations.length > 0
            ? `（参考：${Array.from(new Set(filteredObservations))
                .map(name => formatPlaceLabel(name, formattedPlaceMap))
                .filter(Boolean)
                .join(';')}）`
            : '';

          const distributionMemo = document.getElementById('distribution_memo');
          if (distributionMemo) {
            distributionMemo.style.display = observationsText ? 'block' : 'none';
          }

          const combinedText = [collectionText, observationsText].filter(t => t).join(' ').trim();
          document.getElementById('distribution_info').innerHTML = combinedText || 'データがありません';



          // 3. 関連文献の生成
          // literature.id が無いケースがあるため、collapse の id は必ずユニークに生成する
          const literatures_info = document.getElementById('literatures_info');
          const literaturesText = data.literatures.reduce((str, literature, idx) => {
            const rawKey = (literature?.id ?? literature?.code ?? idx);
            const safeKey = String(rawKey).replace(/[^a-zA-Z0-9_-]/g, '_');
            const collapseId = `literature_${safeKey}_${idx}`;

            const shortSummary = literature?.short_summary ?? '';
            const fullSummary = literature?.full_summary ?? '';
            const editHref = `./records/${literature.code}_${data.species.species_id}/edit`;

            return str
              + '<li>'
              +   '<span class="ms-4">'
              +     `<a class="text-decoration-none text-dark" data-bs-toggle="collapse" href="#${collapseId}" role="button" aria-expanded="false" aria-controls="${collapseId}">${shortSummary}</a>`
              +   '</span>'
              +   `<span class="collapse" id="${collapseId}"> ${fullSummary}</span>`
              +   `<a class="text-dark" href="${editHref}">${edit_icon}</a>`
              + '</li>';
          }, '');

          literatures_info.innerHTML = literaturesText.trim() || '関連する文献はありません';


          // 4. 備考の設定
          const memo = document.getElementById('memo');
          memo.innerText = data.memo !== undefined ? data.memo : '';



          // 5. 地図の描画
          const obsSet = new Set();
          const colSet = new Set();

          data.literatures.forEach(literature => {
            const obsCodes = literature.records?.observations?.codes || '';
            const colCodes = literature.records?.collections?.codes || '';

            obsCodes.split(/[;；]/).map(c => c.trim()).filter(c => c).forEach(c => obsSet.add(c));
            colCodes.split(/[;；]/).map(c => c.trim()).filter(c => c).forEach(c => colSet.add(c));
          });

          const mapdata = {
            observations: Array.from(obsSet).sort(),
            collections: Array.from(colSet).sort()
          };

          async function renderMap(map) {
            const svg = await drawMapFromJson(mapdata, window.kaikonPrefectureMap);
            map.innerHTML = svg;
          }

          const map = document.getElementById('map');
          renderMap(map);

          // 6. 登録者の設定
          const userNamesSet = new Set();
          data.literatures.forEach(literature => {
            if (literature.user_name) {
              userNamesSet.add(literature.user_name);
            }
          });
          const userNamesArray = Array.from(userNamesSet);
          const usernames = userNamesArray.join('; ');
          const usernamesElement = document.getElementById('usernames');
          if (usernamesElement) {
            usernamesElement.innerText = usernames || '';
          }

          return true;
      })
      .catch(() => {
        renderSpeciesPhotoViewer([], '');
        resetSpeciesPhotoAdmin();
      });
});

DOM.modal?.addEventListener('hidden.bs.modal', () => {
  resetSpeciesPhotoAdmin();
});
orderList?.addEventListener('click', event => {
  const order = event.target.closest('[data-order-id]');
  if (order) searchPage({ category: 'order', code: order.dataset.orderId });
});
DOM.keyword?.form?.addEventListener('reset', resetSearch);
DOM.keyword?.form?.addEventListener('submit', event => {
  event.preventDefault();
  const keyword = DOM.keyword.value.trim();
  if (keyword) searchPage({ keyword });
  else resetSearch();
});
