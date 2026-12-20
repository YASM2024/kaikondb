<style>
    #searchPostTabs {
      --bs-nav-tabs-link-hover-border-color: transparent;
    }
    #searchPostTabs .nav-item {
      display: flex;
    }
    #searchPostTabs .nav-link:focus {
      box-shadow: none;
    }
    #searchPostTabs .nav-link:focus-visible {
      outline: 2px solid var(--bs-primary);
      outline-offset: -5px;
    }
    #searchPostTabs .nav-link:not(.active):hover {
      background-color: var(--bs-secondary-bg);
    }
</style>
<ul class="nav nav-tabs mb-3" id="searchPostTabs" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active px-3" id="tab-search"
            data-bs-toggle="tab" data-bs-target="#pane-search"
            type="button" role="tab" aria-controls="pane-search" aria-selected="true">
      検索
    </button>
  </li>
  @if (Auth::check() && Auth::user()->isModerator())
  <li class="nav-item" role="presentation">
    <a class="nav-link px-3" id="tab-post" href="{{ route($createRoute) }}">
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
