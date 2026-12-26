<header>
  <nav class="navbar navbar-expand-lg fixed-top bg-body-secondary shadow-sm" data-bs-theme="dark">
    <div class="container-fluid px-lg-4 px-xl-5">
      <a class="h6 mt-2 mt-lg-0 mb-lg-0 fw-bold navbar-brand" href="{{ route('home') }}">{{ __('settings.ProjectTitle') }}</a>
      <button class="navbar-toggler collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#navbar-header" aria-controls="navbar-header" aria-expanded="false" aria-label="ナビゲーションの切替">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="navbar-collapse collapse" id="navbar-header" style="">
        <hr class="border-light d-lg-none">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
          @if(config('kaikon.LITERATURES')==1)
          <li class="nav-item fs-6">
            <a class="nav-link active" aria-current="page" href="{{ url('literatures') }}">{{ __('messages.Literatures') }}</a>
          </li>
          @endif
          @if(config('kaikon.SPECIMENS')==1)
          <li class="nav-item fs-6">
            <a class="nav-link active" aria-current="page" href="{{ url('specimens') }}">{{ __('messages.Specimens') }}</a>
          </li>
          @endif
          @if(config('kaikon.INVENTORY')==1)
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="{{ url('species') }}">{{ __('messages.Inventory') }}</a>
          </li>
          @endif
          @if(config('kaikon.PHOTOS')==1)
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="
            @if(Auth::check())
            {{ url('photos').'?user_id='.\Illuminate\Support\Facades\Auth::user()->id }}
            @else
            {{ url('photos') }}
            @endif
            ">{{ __('messages.Photos') }}</a>
          </li>
          @endif
          <hr class="border-light d-lg-none">
          <li class="nav-item dropdown">
            <a class="ps-md-4 ps-lg-3 py-0 nav-link dropdown-toggle d-lg-flex align-items-lg-center gap-lg-2" href="#" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              @if (Auth::check() && isset(\Illuminate\Support\Facades\Auth::user()->profile->icon))
              <img src="{{ url('storage/profile/'.\Illuminate\Support\Facades\Auth::user()->profile->icon) }}" alt="" class="round img-fluid object-fit-cover" style="width:3em; height:3em; border-radius:50%;">
              @else
              <i class="bi bi-person-circle" aria-hidden="true" style="font-size: 3em; line-height: 1; vertical-align: middle;"></i>
              @endif
              <span class="d-inline d-md-none d-lg-inline" style="vertical-align: baseline;">
                @if (Auth::check())
                {{ \Illuminate\Support\Facades\Auth::user()->name }}
                @else
                Guest
                @endif
              </span>
            </a>
            <ul class="dropdown-menu dropdown-menu-lg-end shadow-sm">
            <li><h2 class="dropdown-header">言語 / Language</h2></li>
            @foreach (['ja' => '日本語', 'en' => 'English'] as $locale => $label)
              @php($selected = session('locale', config('app.locale')) === $locale)
              <li>
                <a class="dropdown-item d-flex justify-content-between align-items-center gap-3 {{ $selected ? 'fw-semibold' : '' }}"
                   href="{{ route('lang.switch', ['lang' => $locale]) }}" lang="{{ $locale }}" @if($selected) aria-current="true" @endif>
                  {{ $label }}
                  @if($selected)<i class="bi bi-check-lg" aria-hidden="true"></i>@endif
                </a>
              </li>
            @endforeach
            <li><hr class="dropdown-divider"></li>
              @if (Auth::check())
              <li><a class="dropdown-item" href="{{ route('dashboard') }}">管理者メニュー</a></li>
              <li><a class="dropdown-item" href="{{ route('profile.edit') }}">マイページ</a></li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <form action="{{ route('logout') }}" method="post">
                  @csrf
                  <button class="dropdown-item">ログアウト</button>
                </form>
              </li>
              @else
              <li><a class="dropdown-item" href="{{ url('register') }}">利用者登録</a></li>
              <li><a class="dropdown-item" href="{{ url('login') }}">ログイン</a></li>
              @endif
            </ul>
          </li>
        </ul>
      </div>
    </div>
  </nav>
</header>

<script>
    document.addEventListener("click", (event) => {
        const nav = document.querySelector("#navbar-header");
        const threeBar = document.querySelector(".navbar-toggler");
        if (nav.contains(event.target)) return;
        if (nav.classList.contains("show")) {
            threeBar.click();
        }
    });

</script>
