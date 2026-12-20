// Keep the original create link usable without JavaScript or in a new tab.
(() => {
    const post = document.getElementById('tab-post');
    if (!post || !window.bootstrap?.Tab) return;

    const results = document.getElementById('search-results');
    const pane = document.createElement('div');
    pane.id = 'pane-post';
    pane.className = 'tab-pane';
    pane.setAttribute('role', 'tabpanel');
    pane.setAttribute('aria-labelledby', post.id);
    document.getElementById('searchPostTabsContent').append(pane);
    post.dataset.bsTarget = '#pane-post';
    post.dataset.bsToggle = 'tab';
    post.setAttribute('role', 'tab');
    post.setAttribute('aria-controls', pane.id);
    post.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) event.stopPropagation();
    });

    document.getElementById('tab-search').addEventListener('shown.bs.tab', () => {
        results.hidden = false;
    });
    post.addEventListener('shown.bs.tab', () => {
        results.hidden = true;
        if (pane.childElementCount) return;

        // Separate documents keep form IDs, styles and DOMContentLoaded handlers local.
        const frame = document.createElement('iframe');
        frame.title = document.title + ' 登録';
        frame.className = 'd-block border-0 w-100 invisible';
        const status = document.createElement('div');
        status.className = 'p-3';
        status.setAttribute('role', 'status');
        status.textContent = '登録フォームを読み込んでいます…';
        frame.addEventListener('load', () => {
            const doc = frame.contentDocument;
            const main = doc?.querySelector('main');
            const form = main?.querySelector('form[method="post" i]');
            if (!form || doc.URL !== post.href) {
                frame.remove();
                const link = document.createElement('a');
                link.href = post.href;
                link.textContent = '登録ページを開く';
                status.replaceChildren('フォームを読み込めませんでした。', link);
                return;
            }

            // Confirmations and validation redirects still use full pages.
            form.target = '_top';
            main.querySelectorAll('a[href]:not([target])').forEach(link => {
                if (!link.getAttribute('href').startsWith('#')) link.target = '_top';
            });
            const style = doc.createElement('style');
            style.textContent = `
                body > :not(main, .modal, .modal-backdrop), main > hr:first-child { display: none !important; }
                main { display: flow-root; }
                main > .container { margin-top: 0 !important; }
            `;
            doc.head.append(style);
            const resize = () => {
                if (main.offsetHeight) frame.style.height = main.offsetHeight + 'px';
            };
            new ResizeObserver(resize).observe(main);
            resize();
            doc.addEventListener('shown.bs.modal', () => frame.scrollIntoView({ block: 'center' }));
            status.remove();
            frame.classList.remove('invisible');
        }, { once: true });
        frame.src = post.href;
        pane.append(status, frame);
    });
})();
