<x-kaikon::app-layout>
    @slot('header')
    {{ __('messages.Literatures') }}
    @endslot
  <style>

    #component-search-literatures .literature_title {
      font-size: 1.1rem;
      font-weight: 600;
      line-height: 1.6;
    }
    #component-search-literatures .literature_title:hover {
      text-decoration: underline;
      text-underline-offset: .2em;
    }
    #component-search-literatures #app { overflow-wrap: anywhere; }
  </style>
  <div id="component-search-literatures" class="container py-4">
    <h1 class="h3 mb-2">{{ __('messages.Literatures') }}</h1>
    <p class="text-body-secondary mb-4">学術出版物、商業誌、同好会誌のほか、図鑑などの単行本も検索できます。</p>
    <noscript>
      <p class="text-danger fw-bold">検索機能を利用するには、ブラウザーで JavaScript を有効にしてください。</p>
    </noscript>

    @include('kaikon::components.search-post-tabs', ['createRoute' => 'literature.create'])

    <div class="tab-content mb-4" id="searchPostTabsContent">
      <div class="tab-pane fade show active" id="pane-search" role="tabpanel" aria-labelledby="tab-search">
        <form id="form" name="search" class="border-bottom pb-3 pb-md-4" method="get">
          <div class="row g-3">
            <div class="col-12 col-md-8">
                <label class="form-label small fw-semibold" for="keyword">キーワード</label>
                <input id="keyword" name="keyword" type="text" class="form-control" placeholder="論文の表題、種名、地名など">
            </div>

    <div class="mb-3">
      <!-- Tabs -->
      <div class="card-header p-0">
        <ul class="nav nav-tabs" id="searchPostTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active px-3" id="tab-search"
                    data-bs-toggle="tab" data-bs-target="#pane-search"
                    type="button" role="tab" aria-controls="pane-search" aria-selected="true">
              検索
            </button>
          </li>
          @if (Auth::check() && Auth::user()->canModerate())
          <li class="nav-item" role="presentation">
            <a class="nav-link px-3" id="tab-post" href="{{ route('literature.create') }}">
              登録
            </a>
          </li>
          @endif
          @if (config('kaikon.SupportFormUrl'))
          <li class="nav-item" role="presentation">
            <a class="nav-link px-3" href="{{ config('kaikon.SupportFormUrl') }}" target="_blank" rel="noopener">
              情報提供 <i class="bi bi-box-arrow-up-right small"></i>
            </a>
          </li>
          @endif
        </ul>
      </div>

            </div>

            <div class="col-12 col-md-5">
                <label class="form-label small fw-semibold" for="journal_code">{{__('messages.JournalName')}}</label>
                <select id="journal_code" name="journal_code" class="form-select">
                  <option value="">{{ session('locale') == 'en' ? 'select journal...' : '雑誌名を選択...' }}</option>
                  @foreach ( $journals as $journal )
                  <option value="{{ $journal->journal_code }}">{{ session('locale') == 'en' ? $journal->journal_name_en : $journal->journal_name_ja }}</option>
                  @endforeach
                </select>
            </div>

            <div class="col-5 col-md-3">
                <label class="form-label small fw-semibold" for="search-year">{{__('messages.PublishedAt')}}</label>
                <input id="search-year" name="year" type="text" class="form-control" inputmode="numeric" placeholder="例：2025">
            </div>

            <div class="col-7 col-md-4">
                <label class="form-label small fw-semibold" for="search-author">{{__('messages.Author')}}</label>
                <input id="search-author" name="author" type="text" class="form-control" placeholder="例：山梨太郎">
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4">
            <a id="cancelBtn" class="btn btn-outline-secondary px-3" href="">
              <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>{{ __('kaikon::messages.LiteratureReset') }}
            </a>
            <button id="searchBtn" class="btn btn-primary px-4" type="submit">
              <i class="bi bi-search me-1" aria-hidden="true"></i>{{ __('kaikon::messages.LiteratureSearch') }}
            </button>
          </div>
        </form>
      </div>
    </div>


    <div id="search-results">
    <form class="d-none">
      <label for="httpquery">httpquery</label><input name="httpquery" id="httpquery"></input>
    </form>
    <div id="app" style="text-align: start;"></div>
    <div id="number_of_show"></div>
    <div id="next_page_loader"></div>
    </div>
  </div>

  @slot('modal')
  <div class="modal fade" id="ModalItemDetail" tabindex="-1" aria-labelledby="ModalLiterature" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg z-3">
      <div class="modal-content">

        <div class="modal-header">
          <h5 class="modal-title">
            <span id="title">題名</span>
            @if (Auth::check())
            <a id="editLiteratureBtn"
              class="ms-3 text-primary"
              target="_blank"
              rel="noopener"
              href="">
              <i class="bi bi-pencil-square text-primary"></i>
            </a>
            @endif
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="閉じる"></button>
        </div>
          
        <div class="modal-body">
          <div class="mb-3">
            <table class="table mb-0">
              <tbody>
                <tr><th colspan="2">詳細情報</th></tr>
                <tr><td style="width:5em !important;">{{__('messages.Author')}}</td><td id="author" class="text-break"></td></tr>
                <tr><td>{{__('messages.PublishedAt')}}</td><td id="year"></td></tr>
                <tr><td>{{__('messages.JournalName')}}</td><td id="journal_name" class="text-break"></td></tr>
                <tr><td>{{__('messages.VolumeNumber')}}</td><td id="volno"></td></tr>
                <tr><td>{{__('messages.Page')}}</td><td id="page"></td></tr>
                <tr><td>カテゴリ</td><td id="category" class="text-break"></td></tr>
                <tr><td>{{__('messages.Link')}}</td><td id="link" class="text-break"></td></tr>
                <tr><td>{{__('messages.Comment')}}</td><td id="comment" class="text-break"></td></tr>
                @if (Auth::check())
                <tr><td>ファイル</td>
                  <td class="break-word"><span id="fileInfo"></span></td>
                </tr>
                <tr>
                  <td>種データ</td>
                  <td class="break-word">
                    <div class="text-left">
                      <div class="d-inline row" style="margin-left: 12px; margin-right: 12px;">
                        <a id="openSpeciesListBtn" class="col btn btn-secondary d-inline" target="_blank" rel="noopener">リスト</a>
                        <div id="inputLockBtn" class="col btn btn-danger d-inline">完了</div>
                        <div id="unLockBtn" class="col btn btn-danger d-inline">ロック解除</div>
                      </div>
                    </div>
                  </td>
                </tr>
                @endif

              </tbody>
            </table>
            <div class="text-end">
              <small>登録日：<span id="created_at">[yyyy/mm/dd]</span>　</small>
              @if (Auth::check())
              <small>登録者：<span id="username">[username]</span></small>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endslot

  
  @slot('scripts')
    <script src="{{ \App\Support\Distribution::url('js/components/registration-tabs.js') }}"></script>
    <script src ="{{ \App\Support\Distribution::url('js/paginationMessage.js') }}"></script>
    <script src ="{{ \App\Support\Distribution::url('js/nextPageLoader.js') }}"></script>
    <script>
      window.home_url = `{{url('/')}}`;
      window.authenticated = {{ Auth::check() ? 'true' : 'false' }};
      window.searchResult = `{{ __('messages.SearchResult') }}`;
    </script>
    <script type="module" src="{{ \App\Support\Distribution::url('js/components/literatures/main.js') }}"></script>
  @endslot
  
</x-kaikon::app-layout>
