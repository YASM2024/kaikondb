import { DOM, initDOM } from './dom.js';
import { SearchModule } from './search.js?v=20261216-2';
import { ModalModule } from './modal.js';

// Bladeから渡された値を参照
const home_url = window.home_url;
const authenticated = window.authenticated;

// DOM初期化
initDOM(authenticated);

function init() {
  DOM.form.addEventListener('submit', event => {
    event.preventDefault();
    SearchModule.generateQuery();
    SearchModule.searchPage();
  });
  ModalModule.init();
}

init();

// グローバルに公開したい場合
window.searchPage = SearchModule.searchPage.bind(SearchModule);
