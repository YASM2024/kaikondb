describe('literature search rendering', () => {
    beforeEach(() => {
        vi.resetModules();
        vi.stubGlobal('window', { home_url: 'http://localhost', searchResult: '検索結果' });
        vi.stubGlobal('httpquery', { value: 'journal_code=1' });
        vi.stubGlobal('app', { innerHTML: '', insertAdjacentHTML: vi.fn() });
        vi.stubGlobal('number_of_show', { innerText: '' });
        vi.stubGlobal('next_page_loader', { innerHTML: '' });
        vi.stubGlobal('NextPageLoader', class {
            printBtn() { return false; }
            printMsg() {}
        });
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('renders only the latest search when responses arrive out of order', async () => {
        const responses = [];
        vi.stubGlobal('fetch', vi.fn(() => new Promise(resolve => responses.push(resolve))));
        const { SearchModule } = await import('../../../../share/public/js/components/literatures/search.js');

        const oldSearch = SearchModule.searchPage();
        httpquery.value = 'journal_code=2';
        const newSearch = SearchModule.searchPage();

        responses[1](searchResponse('New title'));
        await newSearch;
        responses[0](searchResponse('Old title'));
        await oldSearch;

        const html = app.insertAdjacentHTML.mock.calls.map(([, content]) => content).join('');
        expect(html.match(/<h4 /g)).toHaveLength(1);
        expect(html).toContain('New title');
        expect(html).not.toContain('Old title');
    });

    it('appends the next page without repeating the search heading', async () => {
        vi.stubGlobal('fetch', vi.fn()
            .mockResolvedValueOnce(searchResponse('First page'))
            .mockResolvedValueOnce(searchResponse('Second page')));
        const { SearchModule } = await import('../../../../share/public/js/components/literatures/search.js');

        await SearchModule.searchPage();
        await SearchModule.searchPage(2);

        const html = app.insertAdjacentHTML.mock.calls.map(([, content]) => content).join('');
        expect(html.match(/<h4 /g)).toHaveLength(1);
        expect(html).toContain('First page');
        expect(html).toContain('Second page');
    });
});

function searchResponse(title) {
    return {
        json: async () => ({
            total: 1,
            search_option: {},
            data: [{ title, random_id: title, summary: '' }],
        }),
    };
}
