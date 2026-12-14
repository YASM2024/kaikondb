import { initAdminUsersPage } from './app.js?v=20261214';

const root = document.getElementById('admin-users-app');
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
        const name = row.querySelector('input[name="name"]')?.value ?? '';
        row.hidden = !(row.textContent + name).toLowerCase().includes(query)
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
