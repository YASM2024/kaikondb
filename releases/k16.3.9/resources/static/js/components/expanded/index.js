const byId = id => document.getElementById(id);
const form = byId('pageImport');
const tbody = byId('pageRows');
const keyword = byId('keywordInput');
const status = byId('statusFilter');
const pageType = byId('pageTypeFilter');
status.options[1].text = '公開のみ';
status.options[2].text = '非公開のみ';
tbody.append(byId('pageTemplate').content);
byId('loadingBox').classList.add('d-none');

function search() {
    const query = keyword.value.trim().toLowerCase();
    let count = 0;
    let closed = 0;
    for (const row of tbody.rows) {
        row.hidden = !row.cells[1].textContent.toLowerCase().includes(query)
            || (pageType.value !== 'all' && row.dataset.pageType !== pageType.value
                && !(row.dataset.pageType === 'both' && ['notice', 'expanded_page'].includes(pageType.value)))
            || (status.value !== 'all' && row.dataset.open !== status.value);
        if (!row.hidden) {
            count++;
            if (row.dataset.open === '0') closed++;
        }
    }
    byId('tableWrap').classList.toggle('d-none', !count);
    byId('emptyBox').classList.toggle('d-none', !!count);
    byId('csvDownloadButton').disabled = count === 0;
    byId('countPill').textContent = count + '件 / 非公開 ' + closed + '件';
}
search();
byId('searchButton').onclick = search;
keyword.onkeydown = event => { if (event.key === 'Enter' && !event.isComposing) search(); };
status.onchange = search;
pageType.onchange = search;
byId('reloadButton').onclick = () => location.reload();
byId('addPageButton').onclick = () => location.assign(form.dataset.create);
byId('csvDownloadButton').onclick = () => {
    const ids = Array.from(tbody.rows).filter(row => !row.hidden).map(row => row.dataset.id);
    if (!ids.length) return;
    const download = byId('pageExport');
    download.elements.ids.value = ids.join(',');
    download.requestSubmit();
};
const input = byId('csvImportInput');
input.name = 'csv';
input.setAttribute('form', form.id);
input.onchange = () => {
    if (!input.files.length) return;
    if (confirm('同じルート名のページは本文・ページ設定を含めて上書きし、新しいページは追加します。CSVにないページは残し、表示順を振り直します。信頼できるCSVを取り込みますか？')) {
        form.requestSubmit();
    } else input.value = '';
};

tbody.onclick = event => {
    const button = event.target.closest('button[data-id]');
    if (button) updatePage(button);
};
tbody.onchange = event => {
    if (event.target.matches('input[data-type]')) updatePage(event.target);
};

async function updatePage(control) {
    const row = control.closest('tr');
    const controls = row.querySelectorAll('[data-id]');
    controls.forEach(item => item.disabled = true);
    const payload = {id: control.dataset.id};
    const type = control.dataset.type;
    if (type) {
        const current = row.dataset.pageType;
        const other = type === 'notice' ? 'expanded_page' : 'notice';
        payload.page_type = {both: other, none: type, [type]: 'none', [other]: 'both'}[current];
    } else {
        payload.open = row.dataset.open === '1' ? '0' : '1';
    }
    try {
        const response = await fetch(form.dataset.update, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value},
            body: JSON.stringify(payload)
        });
        if (!response.ok || (await response.json()).res !== 0) throw new Error();
        location.reload();
    } catch {
        if (type) control.checked = !control.checked;
        controls.forEach(item => item.disabled = false);
        alert('公開状態を変更できませんでした。');
    }
}
