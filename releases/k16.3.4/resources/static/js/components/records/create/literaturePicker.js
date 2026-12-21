// js/components/records/create/literaturePicker.js

const SEARCH_URL = '../literatures/search';

export function setupLiteraturePicker() {
  const openBtn = document.getElementById('literatureSearchOpenBtn');
  const clearBtn = document.getElementById('literatureClearBtn');
  const summaryEl = document.getElementById('literatureSummary');
  const idInput = document.getElementById('literature_id');
  const errorEl = document.getElementById('literaturePickerError');
  const modalEl = document.getElementById('literatureSearchModal');
  const form = document.getElementById('literatureSearchForm');
  const statusEl = document.getElementById('literatureSearchStatus');
  const resultsEl = document.getElementById('literatureSearchResults');
  const moreEl = document.getElementById('literatureSearchMore');
  const searchBtn = document.getElementById('literatureSearchBtn');

  if (!openBtn || !clearBtn || !summaryEl || !idInput || !modalEl || !form) {
    return;
  }

  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  let searching = false;

  openBtn.addEventListener('click', () => modal.show());
  clearBtn.addEventListener('click', clearSelected);
  form.addEventListener('submit', event => {
    event.preventDefault();
    search(1, false);
  });
  resultsEl.addEventListener('click', event => {
    const item = event.target.closest('.literature-pick-item');
    if (!item || !item.dataset.id) return;
    const label = [item.dataset.title, item.dataset.summary].filter(Boolean).join('　')
      || `文献ID ${item.dataset.id}`;
    setSelected(item.dataset.id, label);
    modal.hide();
  });
  modalEl.addEventListener('shown.bs.modal', () => {
    document.getElementById('literatureKeyword')?.focus();
  });

  function setSelected(id, label) {
    idInput.value = id;
    summaryEl.textContent = label;
    summaryEl.classList.remove('text-body-secondary');
    openBtn.textContent = '変更';
    clearBtn.hidden = false;
    if (errorEl) errorEl.hidden = true;
  }

  function clearSelected() {
    idInput.value = '';
    summaryEl.textContent = '未選択';
    summaryEl.classList.add('text-body-secondary');
    openBtn.textContent = '検索';
    clearBtn.hidden = true;
  }

  async function search(page, append) {
    if (searching) return;

    const keyword = document.getElementById('literatureKeyword').value.trim();
    const author = document.getElementById('literatureAuthor').value.trim();
    const year = document.getElementById('literatureYear').value.trim();

    if (!keyword && !author && !year) {
      statusEl.textContent = 'キーワード、著者、発行年のいずれかを入力してください。';
      return;
    }
    if (!isValidYear(year)) {
      statusEl.textContent = '発行年は西暦4桁（1000〜2050）で入力してください。';
      return;
    }

    const params = new URLSearchParams();
    if (keyword) params.set('keyword', keyword);
    if (author) params.set('author', author);
    if (year) params.set('year', year);
    params.set('page', String(page));

    searching = true;
    searchBtn.disabled = true;
    moreEl.querySelector('button')?.setAttribute('disabled', '');
    statusEl.textContent = '検索しています…';
    if (!append) {
      resultsEl.replaceChildren();
      moreEl.replaceChildren();
    }

    try {
      const response = await fetch(`${SEARCH_URL}?${params.toString()}`);
      if (!response.ok) {
        statusEl.textContent = '検索に失敗しました。';
        return;
      }
      render(await response.json(), append);
    } catch (error) {
      statusEl.textContent = '検索に失敗しました。';
    } finally {
      searching = false;
      searchBtn.disabled = false;
      moreEl.querySelector('button')?.removeAttribute('disabled');
    }
  }

  function render(json, append) {
    if (json.error) {
      statusEl.textContent = '検索条件を確認してください。';
      resultsEl.replaceChildren();
      moreEl.replaceChildren();
      return;
    }
    if (json.too_many) {
      statusEl.textContent = 'ヒット件数が100件を超えました。検索条件をご確認ください。';
      resultsEl.replaceChildren();
      moreEl.replaceChildren();
      return;
    }

    const total = Number(json.total) || 0;
    statusEl.textContent = total === 0
      ? '該当はありませんでした。'
      : `${total}件がヒットしました。`;

    const data = Array.isArray(json.data) ? json.data : [];
    appendItems(data, append);
    renderMore(json);
  }

  function appendItems(data, append) {
    let group = resultsEl.querySelector('.list-group');
    if (!append || !group) {
      resultsEl.replaceChildren();
      if (data.length === 0) return;
      group = document.createElement('div');
      group.className = 'list-group';
      resultsEl.appendChild(group);
    }

    data.forEach(item => {
      if (item.id == null || item.id === '') return;

      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'literature-pick-item list-group-item list-group-item-action text-start';
      button.dataset.id = String(item.id);
      button.dataset.title = item.title || '';
      button.dataset.summary = item.summary || '';

      const titleEl = document.createElement('div');
      titleEl.className = 'fw-semibold';
      titleEl.textContent = item.title || '';

      const itemSummary = document.createElement('div');
      itemSummary.className = 'small text-body-secondary';
      itemSummary.textContent = item.summary || '';

      button.append(titleEl, itemSummary);
      group.appendChild(button);
    });
  }

  function renderMore(json) {
    moreEl.replaceChildren();
    const current = Number(json.current_page) || 1;
    const last = Number(json.last_page) || 1;
    if (current >= last) return;

    const moreBtn = document.createElement('button');
    moreBtn.type = 'button';
    moreBtn.className = 'btn btn-outline-secondary w-100';
    moreBtn.textContent = '続きを表示する';
    moreBtn.addEventListener('click', () => search(current + 1, true));
    moreEl.appendChild(moreBtn);
  }
}

function isValidYear(year) {
  if (!year) return true;
  if (!/^\d{4}$/.test(year)) return false;
  const value = Number(year);
  return value >= 1000 && value <= 2050;
}
