import { initAdminUsersPage } from './app.js?v=20261215';

const root = document.getElementById('admin-users-app');
const tagButton = root?.querySelector('[data-tag-url]');
if (tagButton) {
    const modal = document.getElementById('createModal');
    const form = modal.querySelector('form');
    const createUrl = form.action;
    modal.addEventListener('show.bs.modal', event => {
        if (!event.relatedTarget) return;
        const { tagUrl, tagName } = event.relatedTarget.dataset;
        form.action = tagUrl || createUrl;
        form.querySelector('.modal-title').textContent = tagUrl ? 'タグを編集' : 'タグを追加';
        form.querySelector('[type="submit"]').textContent = tagUrl ? '保存' : '追加する';
        const input = form.elements.namedItem('name');
        input.value = tagName ?? '';
        input.classList.remove('is-invalid');
    });
}
const invalidForm = document.querySelector('#createModal[data-reopen]');
if (invalidForm) {
    bootstrap.Modal.getOrCreateInstance(invalidForm).show();
}
if (root) {
    initAdminUsersPage(root);
}

const rows = document.querySelectorAll('#managementRows tr');
const keyword = document.getElementById('keywordInput');
const status = document.getElementById('statusFilter');
status?.add(new Option('未認証のみ', 'pending'));

function search() {
    const query = keyword.value.trim().toLowerCase();
    let count = 0;
    for (const row of rows) {
        row.hidden = !row.textContent.toLowerCase().includes(query)
            || Boolean(status && status.value !== 'all' && row.dataset.status !== status.value);
        if (!row.hidden) count++;
    }
    document.getElementById('countPill').textContent = count + '件';
    document.getElementById('emptyBox').hidden = count > 0;
}
document.getElementById('searchButton').onclick = search;
keyword.onkeydown = event => { if (event.key === 'Enter' && !event.isComposing) search(); };
status?.addEventListener('change', search);
root.addEventListener('statusUpdated', search);
search();
